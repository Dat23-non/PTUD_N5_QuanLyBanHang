<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AreaAssignment;
use App\Services\AreaAssignmentService;

final class AreaAssignmentController extends Controller
{
    private const LIST_URL = 'index.php?page=area-assignments';
    private const REQUIRED_ROLE = 'MANAGER';

    private AreaAssignment $model;
    private AreaAssignmentService $service;

    public function __construct()
    {
        $this->model = new AreaAssignment();
        $this->service = new AreaAssignmentService($this->model);
    }

    // Danh sách nhân viên bán hàng đang hoạt động và khu vực đang phụ trách.
    public function index(): void
    {
        $context = $this->accessContext();

        $this->view('area-assignment/index.php', [
            'pageTitle' => 'Phân công khu vực bán hàng',
            'staff' => $this->model->listSalesStaff($context['npp']),
            'flash' => $this->pullFlash(),
        ]);
    }

    // Phân công khu vực: GET hiện form, POST lưu (có bước xác nhận khi đổi khu vực).
    public function assign(): void
    {
        $context = $this->accessContext();
        $distributorId = $context['npp'];

        $employeeId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $staff = $employeeId === false ? null : $this->model->findStaff($distributorId, $employeeId);
        $staffError = $this->service->checkStaff($staff);

        if ($staffError !== null) {
            $this->flash('error', $staffError);
            $this->redirect(self::LIST_URL);
        }

        $current = $this->model->currentAssignment($employeeId);
        $currentAreaId = $current === null ? null : (int) $current['khu_vuc_id'];
        $areas = $this->model->assignableAreas($distributorId, $currentAreaId);

        if ($areas === []) {
            $this->flash('error', AreaAssignmentService::MSG_NO_AREA);
            $this->redirect(self::LIST_URL);
        }

        $selected = '';
        $message = null;
        $confirmArea = null;

        if ($this->isPost()) {
            $this->assertCsrf();

            $selected = is_string($_POST['khu_vuc_id'] ?? null) ? $_POST['khu_vuc_id'] : '';
            $confirmed = ($_POST['confirm'] ?? '') === '1';

            $result = $this->service->assign(
                $distributorId,
                $context['account'],
                $employeeId,
                $selected,
                $confirmed
            );

            if ($result['ok']) {
                $this->flash('success', $result['message']);
                $this->redirect(self::LIST_URL);
            }

            if ($result['not_found']) {
                $this->flash('error', $result['message']);
                $this->redirect(self::LIST_URL);
            }

            if ($result['needs_confirm']) {
                $confirmArea = $this->model->findArea($distributorId, (int) $selected);
            } else {
                $message = $result['message'];
            }
        }

        $this->view('area-assignment/assign.php', [
            'pageTitle' => 'Phân công khu vực bán hàng',
            'staff' => $staff,
            'current' => $current,
            'areas' => $areas,
            'selected' => $selected,
            'message' => $message,
            'confirmArea' => $confirmArea,
            'formAction' => 'index.php?page=area-assign&id=' . $employeeId,
            'listUrl' => self::LIST_URL,
            'csrf' => $this->csrfToken(),
        ]);
    }

    // ---- Hỗ trợ nội bộ ----

    // Kiểm tra quyền ở server: phải đăng nhập và thuộc nhóm MANAGER (Chủ NPP).
    // Chưa đăng nhập -> trang đăng nhập; sai nhóm quyền -> 403.
    private function accessContext(): array
    {
        $accountId = filter_var(
            $_SESSION['tai_khoan_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $context = $accountId === false ? null : $this->model->getAccessContext($accountId);

        if ($context === null) {
            $this->redirect('index.php?page=login');
        }

        if ($context['ma_nhom_quyen'] !== self::REQUIRED_ROLE) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Bạn không có quyền truy cập chức năng phân công khu vực bán hàng.');
        }

        return ['npp' => $context['nha_phan_phoi_id'], 'account' => $accountId];
    }

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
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
        $_SESSION['area_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['area_flash'] ?? null;
        unset($_SESSION['area_flash']);

        return is_array($flash) ? $flash : null;
    }
}
