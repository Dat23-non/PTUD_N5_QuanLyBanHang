<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AreaAssignment;
use Throwable;

final class AreaAssignmentService
{
    public const MSG_NOT_FOUND = 'Thông tin nhân viên bán hàng không tồn tại';
    public const MSG_NOT_SALES = 'Nhân viên không phải nhân viên bán hàng';
    public const MSG_INACTIVE = 'Nhân viên bán hàng không ở trạng thái hoạt động';
    public const MSG_BAD_AREA = 'Khu vực bán hàng không phù hợp để phân công';
    public const MSG_NO_AREA = 'Không có khu vực bán hàng phù hợp để phân công';

    public function __construct(private AreaAssignment $model)
    {
    }

    // Kiểm tra nhân viên có được phân công không. Trả về thông báo lỗi hoặc null nếu hợp lệ.
    public function checkStaff(?array $staff): ?string
    {
        if ($staff === null) {
            return self::MSG_NOT_FOUND;
        }

        if (!$staff['la_nvbh']) {
            return self::MSG_NOT_SALES;
        }

        if ($staff['trang_thai'] !== 'DANG_LAM_VIEC') {
            return self::MSG_INACTIVE;
        }

        return null;
    }

    /**
     * Phân công (hoặc đổi) khu vực cho nhân viên bán hàng.
     * Trả về: ok, message, needs_confirm, not_found.
     */
    public function assign(
        int $distributorId,
        int $accountId,
        int $employeeId,
        mixed $rawAreaId,
        bool $confirmed
    ): array {
        $areaId = filter_var($rawAreaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($areaId === false) {
            return $this->fail('Vui lòng chọn khu vực bán hàng');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            // Khóa dòng nhân viên để hai lần phân công cùng lúc không chồng nhau.
            $staff = $this->model->findStaff($distributorId, $employeeId, true);
            $staffError = $this->checkStaff($staff);

            if ($staffError !== null) {
                $pdo->rollBack();

                return $this->fail($staffError, $staff === null);
            }

            $area = $this->model->findArea($distributorId, $areaId);

            if ($area === null || $area['trang_thai'] !== 'HOAT_DONG') {
                $pdo->rollBack();

                return $this->fail(self::MSG_BAD_AREA);
            }

            $current = $this->model->currentAssignment($employeeId);

            if ($current !== null && (int) $current['khu_vuc_id'] === $areaId) {
                $pdo->rollBack();

                return $this->fail('Nhân viên đang phụ trách khu vực này');
            }

            if ($current !== null && !$confirmed) {
                $pdo->rollBack();

                return [
                    'ok' => false,
                    'message' => 'Xác nhận thay đổi khu vực bán hàng?',
                    'needs_confirm' => true,
                    'not_found' => false,
                ];
            }

            if ($current === null) {
                $this->model->createAssignment($employeeId, $areaId, $accountId);
            } elseif ($current['bat_dau_hom_nay']) {
                $this->model->changeAreaOfAssignment(
                    (int) $current['phan_cong_khu_vuc_id'],
                    $areaId,
                    $accountId
                );
            } else {
                $this->model->endAssignment((int) $current['phan_cong_khu_vuc_id']);
                $this->model->createAssignment($employeeId, $areaId, $accountId);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return [
            'ok' => true,
            'message' => $current === null
                ? 'Phân công khu vực bán hàng thành công'
                : 'Cập nhật phân công khu vực bán hàng thành công',
            'needs_confirm' => false,
            'not_found' => false,
        ];
    }

    private function fail(string $message, bool $notFound = false): array
    {
        return [
            'ok' => false,
            'message' => $message,
            'needs_confirm' => false,
            'not_found' => $notFound,
        ];
    }
}
