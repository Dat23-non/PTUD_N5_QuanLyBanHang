<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use DateTimeImmutable;
use Throwable;

final class EmployeeService
{
    private Employee $employees;

    public function __construct(?Employee $employees = null)
    {
        $this->employees = $employees ?? new Employee();
    }

    // Kiểm tra và chuẩn hóa dữ liệu form.
    // Trả về ['errors' => [field => message], 'data' => [...đã làm sạch]].
    public function validate(array $input): array
    {
        $errors = [];

        $fullName = $this->text($input, 'ho_ten');
        $fullName = (string) preg_replace('/\s+/u', ' ', $fullName);
        $address = $this->text($input, 'dia_chi');
        $phone = (string) preg_replace('/[\s.\-]/', '', $this->text($input, 'dien_thoai'));
        $email = $this->text($input, 'email');
        $joinDate = $this->text($input, 'ngay_vao_lam');

        if ($fullName === '') {
            $errors['ho_ten'] = 'Vui lòng nhập họ tên.';
        } elseif (
            mb_strlen($fullName) > 150
            || !preg_match('/^\p{L}[\p{L}\s.\'\-]*$/u', $fullName)
        ) {
            $errors['ho_ten'] = 'Họ tên không hợp lệ.';
        }

        if ($phone === '') {
            $errors['dien_thoai'] = 'Vui lòng nhập số điện thoại.';
        } elseif (!preg_match('/^0\d{9}$/', $phone)) {
            $errors['dien_thoai'] = 'Số điện thoại không hợp lệ (gồm 10 chữ số, bắt đầu bằng 0).';
        }

        if (mb_strlen($address) > 255) {
            $errors['dia_chi'] = 'Địa chỉ tối đa 255 ký tự.';
        }

        if ($email !== '' && (
            mb_strlen($email) > 150
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        )) {
            $errors['email'] = 'Email không hợp lệ.';
        }

        if ($joinDate !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $joinDate);

            if ($date === false || $date->format('Y-m-d') !== $joinDate) {
                $errors['ngay_vao_lam'] = 'Ngày vào làm không hợp lệ.';
            }
        }

        return [
            'errors' => $errors,
            'data' => [
                'ho_ten' => $fullName,
                'dia_chi' => $address === '' ? null : $address,
                'dien_thoai' => $phone,
                'email' => $email === '' ? null : $email,
                'ngay_vao_lam' => $joinDate === '' ? null : $joinDate,
            ],
        ];
    }

    // Use case: Thêm nhân viên.
    public function create(int $distributorId, array $input): array
    {
        ['errors' => $errors, 'data' => $data] = $this->validate($input);

        if ($errors !== []) {
            return $this->fail($data, $errors, null);
        }

        if ($this->employees->isDuplicate($distributorId, $data['ho_ten'], $data['dien_thoai'])) {
            return $this->fail($data, [], 'Nhân viên đã tồn tại trong hệ thống');
        }

        $id = $this->employees->create($distributorId, $data);

        return [
            'ok' => true,
            'errors' => [],
            'data' => $data,
            'message' => 'Thêm nhân viên thành công',
            'id' => $id,
        ];
    }

    // Use case: Sửa nhân viên.
    public function update(int $distributorId, int $employeeId, array $input): array
    {
        if ($this->employees->find($distributorId, $employeeId) === null) {
            return $this->fail([], [], 'Thông tin nhân viên không tồn tại', true);
        }

        ['errors' => $errors, 'data' => $data] = $this->validate($input);

        if ($errors !== []) {
            return $this->fail($data, $errors, null);
        }

        if ($this->employees->isDuplicate(
            $distributorId,
            $data['ho_ten'],
            $data['dien_thoai'],
            $employeeId
        )) {
            return $this->fail($data, [], 'Nhân viên đã tồn tại trong hệ thống');
        }

        $this->employees->update($distributorId, $employeeId, $data);

        return [
            'ok' => true,
            'errors' => [],
            'data' => $data,
            'message' => 'Cập nhật thông tin nhân viên thành công',
        ];
    }

    // Use case: Xóa nhân viên = chuyển sang trạng thái ngừng hoạt động.
    public function deactivate(int $distributorId, int $employeeId): array
    {
        $pdo = \App\Core\Database::connection();
        $pdo->beginTransaction();

        try {
            $employee = $this->employees->find($distributorId, $employeeId, true);

            if ($employee === null) {
                $pdo->rollBack();
                return $this->fail([], [], 'Thông tin nhân viên không tồn tại', true);
            }

            if ($employee['trang_thai'] === 'DA_NGHI_VIEC') {
                $pdo->rollBack();
                return $this->fail([], [], 'Nhân viên đã ngừng hoạt động, không thể xóa lại');
            }

            if ($this->employees->countUnfinishedOrders($employeeId) > 0) {
                $pdo->rollBack();
                return $this->fail(
                    [],
                    [],
                    'Nhân viên đang có nghiệp vụ chưa hoàn thành, không thể xóa'
                );
            }

            $this->employees->setStatus($distributorId, $employeeId, 'DA_NGHI_VIEC');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return [
            'ok' => true,
            'errors' => [],
            'data' => [],
            'message' => 'Xóa nhân viên thành công',
        ];
    }

    private function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function fail(
        array $data,
        array $errors,
        ?string $message,
        bool $notFound = false
    ): array {
        return [
            'ok' => false,
            'errors' => $errors,
            'data' => $data,
            'message' => $message,
            'not_found' => $notFound,
        ];
    }
}
