<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Employee;
use App\Services\EmployeeService;

final class EmployeeController extends Controller
{
    private const LIST_URL = 'index.php?page=employees';
    private const REQUIRED_ROLE = 'MANAGER';

    private Employee $employees;
    private EmployeeService $service;

    public function __construct()
    {
        $this->employees = new Employee();
        $this->service = new EmployeeService($this->employees);
    }

    // Danh sách + tìm kiếm nhân viên; có ?id=... thì hiển thị chi tiết.
    public function index(): void
    {
        $distributorId = $this->distributorId();

        if (isset($_GET['id'])) {
            $employee = $this->findOrRedirect($distributorId, $_GET['id']);

            $this->view('employee/detail.php', [
                'pageTitle' => 'Chi tiết nhân viên',
                'employee' => $employee,
                'statusLabels' => Employee::STATUS_LABELS,
            ]);

            return;
        }

        $filters = [
            'ma' => $this->queryText('ma'),
            'ho_ten' => $this->queryText('ho_ten'),
            'dien_thoai' => $this->queryText('dien_thoai'),
            'trang_thai' => $this->queryText('trang_thai'),
        ];

        if (!isset(Employee::STATUS_LABELS[$filters['trang_thai']])) {
            $filters['trang_thai'] = '';
        }

        $this->view('employee/index.php', [
            'pageTitle' => 'Quản lý nhân viên',
            'filters' => $filters,
            'isSearching' => implode('', $filters) !== '',
            'employees' => $this->employees->search($distributorId, $filters),
            'statusLabels' => Employee::STATUS_LABELS,
            'flash' => $this->pullFlash(),
        ]);
    }

    // Thêm nhân viên: GET hiện form, POST lưu.
    public function create(): void
    {
        $distributorId = $this->distributorId();
        $values = $this->emptyValues();
        $errors = [];
        $message = null;

        if ($this->isPost()) {
            $this->assertCsrf();

            $result = $this->service->create($distributorId, $_POST);

            if ($result['ok']) {
                $this->flash('success', $result['message']);
                $this->redirect(self::LIST_URL);
            }

            $errors = $result['errors'];
            $message = $result['message'];
            $values = $this->toFormValues($result['data']);
        }

        $this->view('employee/form.php', [
            'pageTitle' => 'Thêm nhân viên',
            'mode' => 'create',
            'formAction' => 'index.php?page=employee-create',
            'values' => $values,
            'errors' => $errors,
            'message' => $message,
            'csrf' => $this->csrfToken(),
        ]);
    }

    // Sửa nhân viên: GET hiện form, POST lưu.
    public function edit(): void
    {
        $distributorId = $this->distributorId();
        $employee = $this->findOrRedirect($distributorId, $_GET['id'] ?? null);
        $employeeId = (int) $employee['nhan_vien_id'];

        $values = $this->toFormValues($employee);
        $errors = [];
        $message = null;

        if ($this->isPost()) {
            $this->assertCsrf();

            $result = $this->service->update($distributorId, $employeeId, $_POST);

            if ($result['ok']) {
                $this->flash('success', $result['message']);
                $this->redirect(self::LIST_URL);
            }

            if (!empty($result['not_found'])) {
                $this->flash('error', $result['message']);
                $this->redirect(self::LIST_URL);
            }

            $errors = $result['errors'];
            $message = $result['message'];
            $values = $this->toFormValues($result['data']);
        }

        $this->view('employee/form.php', [
            'pageTitle' => 'Sửa nhân viên',
            'mode' => 'edit',
            'formAction' => 'index.php?page=employee-edit&id=' . $employeeId,
            'employee' => $employee,
            'values' => $values,
            'errors' => $errors,
            'message' => $message,
            'csrf' => $this->csrfToken(),
        ]);
    }

    // Xóa nhân viên: GET hiện màn xác nhận, POST thực hiện (xóa mềm).
    public function delete(): void
    {
        $distributorId = $this->distributorId();
        $employee = $this->findOrRedirect($distributorId, $_GET['id'] ?? null);
        $employeeId = (int) $employee['nhan_vien_id'];

        if ($this->isPost()) {
            $this->assertCsrf();

            $result = $this->service->deactivate($distributorId, $employeeId);

            $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
            $this->redirect(self::LIST_URL);
        }

        $this->view('employee/delete.php', [
            'pageTitle' => 'Xóa nhân viên',
            'employee' => $employee,
            'statusLabels' => Employee::STATUS_LABELS,
            'csrf' => $this->csrfToken(),
        ]);
    }

    // ---- Hỗ trợ nội bộ ----

    // Kiểm tra quyền ở server: phải đăng nhập và thuộc nhóm MANAGER (Chủ NPP).
    // Chưa đăng nhập hoặc tài khoản không còn hợp lệ -> trang đăng nhập.
    // Đã đăng nhập nhưng sai nhóm quyền -> 403. Trả về NPP của tài khoản.
    private function distributorId(): int
    {
        $accountId = filter_var(
            $_SESSION['tai_khoan_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $context = $accountId === false
            ? null
            : $this->employees->getAccessContext($accountId);

        if ($context === null) {
            $this->redirect('index.php?page=login');
        }

        if ($context['ma_nhom_quyen'] !== self::REQUIRED_ROLE) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Bạn không có quyền truy cập chức năng quản lý nhân viên.');
        }

        return $context['nha_phan_phoi_id'];
    }

    // Lấy nhân viên theo id; sai/không tồn tại/khác NPP thì báo lỗi và về danh sách.
    private function findOrRedirect(int $distributorId, mixed $rawId): array
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $employee = $id === false ? null : $this->employees->find($distributorId, $id);

        if ($employee === null) {
            $this->flash('error', 'Thông tin nhân viên không tồn tại');
            $this->redirect(self::LIST_URL);
        }

        return $employee;
    }

    private function queryText(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function emptyValues(): array
    {
        return [
            'ho_ten' => '',
            'dia_chi' => '',
            'dien_thoai' => '',
            'email' => '',
            'ngay_vao_lam' => '',
        ];
    }

    // Chuyển dữ liệu (có thể null) thành chuỗi để điền lại vào form.
    private function toFormValues(array $data): array
    {
        $values = $this->emptyValues();

        foreach ($values as $key => $_) {
            $values[$key] = (string) ($data[$key] ?? '');
        }

        return $values;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function assertCsrf(): void
    {
        $sent = $_POST['csrf_token'] ?? '';
        $stored = $_SESSION['csrf_token'] ?? '';

        if (!is_string($sent) || !is_string($stored) || !hash_equals($stored, $sent)) {
            $this->flash('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại');
            $this->redirect(self::LIST_URL);
        }
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_array($flash) ? $flash : null;
    }
}
