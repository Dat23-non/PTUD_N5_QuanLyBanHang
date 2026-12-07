<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class AreaAssignment
{
    // Điều kiện "phân công đang có hiệu lực hôm nay" cho bảng phan_cong_khu_vuc (alias pc).
    private const CURRENT = 'pc.ngay_bat_dau <= CURDATE()
        AND (pc.ngay_ket_thuc IS NULL OR pc.ngay_ket_thuc >= CURDATE())';

    // Lấy NPP và mã nhóm quyền của tài khoản đang đăng nhập; null nếu không hợp lệ.
    public function getAccessContext(int $accountId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT n.nha_phan_phoi_id, q.ma_nhom_quyen
             FROM tai_khoan t
             JOIN nhan_vien n ON n.nhan_vien_id = t.nhan_vien_id
             JOIN nhom_quyen q ON q.nhom_quyen_id = t.nhom_quyen_id
             WHERE t.tai_khoan_id = :id
               AND t.trang_thai = 'HOAT_DONG'
               AND n.trang_thai = 'DANG_LAM_VIEC'
               AND q.trang_thai = 'HOAT_DONG'
             LIMIT 1"
        );
        $stmt->execute([':id' => $accountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return [
            'nha_phan_phoi_id' => (int) $row['nha_phan_phoi_id'],
            'ma_nhom_quyen' => (string) $row['ma_nhom_quyen'],
        ];
    }

    // Danh sách nhân viên bán hàng đang hoạt động của NPP, kèm khu vực đang phụ trách (nếu có).
    public function listSalesStaff(int $distributorId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT n.nhan_vien_id, n.ma_nhan_vien, n.ho_ten, n.dien_thoai,
                    kv.ma_khu_vuc, kv.ten_khu_vuc, pc.ngay_bat_dau
             FROM nhan_vien n
             JOIN nhan_vien_ban_hang b ON b.nhan_vien_id = n.nhan_vien_id
             LEFT JOIN phan_cong_khu_vuc pc
                    ON pc.phan_cong_khu_vuc_id = (
                        SELECT MAX(pc.phan_cong_khu_vuc_id)
                        FROM phan_cong_khu_vuc pc
                        WHERE pc.nhan_vien_id = n.nhan_vien_id AND ' . self::CURRENT . '
                    )
             LEFT JOIN khu_vuc kv ON kv.khu_vuc_id = pc.khu_vuc_id
             WHERE n.nha_phan_phoi_id = :npp
               AND n.trang_thai = \'DANG_LAM_VIEC\'
             ORDER BY n.ho_ten ASC, n.nhan_vien_id ASC'
        );
        $stmt->execute([':npp' => $distributorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tìm nhân viên thuộc NPP; la_nvbh cho biết có phải nhân viên bán hàng không.
    public function findStaff(int $distributorId, int $employeeId, bool $lock = false): ?array
    {
        $sql = 'SELECT n.nhan_vien_id, n.ma_nhan_vien, n.ho_ten, n.dien_thoai, n.trang_thai,
                       (b.nhan_vien_id IS NOT NULL) AS la_nvbh
                FROM nhan_vien n
                LEFT JOIN nhan_vien_ban_hang b ON b.nhan_vien_id = n.nhan_vien_id
                WHERE n.nhan_vien_id = :id AND n.nha_phan_phoi_id = :npp
                LIMIT 1';

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([':id' => $employeeId, ':npp' => $distributorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $row['la_nvbh'] = (int) $row['la_nvbh'] === 1;

        return $row;
    }

    // Phân công đang có hiệu lực của nhân viên; null nếu chưa có.
    public function currentAssignment(int $employeeId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT pc.phan_cong_khu_vuc_id, pc.khu_vuc_id, pc.ngay_bat_dau,
                    (pc.ngay_bat_dau = CURDATE()) AS bat_dau_hom_nay,
                    kv.ma_khu_vuc, kv.ten_khu_vuc
             FROM phan_cong_khu_vuc pc
             JOIN khu_vuc kv ON kv.khu_vuc_id = pc.khu_vuc_id
             WHERE pc.nhan_vien_id = :id AND ' . self::CURRENT . '
             ORDER BY pc.phan_cong_khu_vuc_id DESC
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':id' => $employeeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $row['bat_dau_hom_nay'] = (int) $row['bat_dau_hom_nay'] === 1;

        return $row;
    }

    // Các khu vực của NPP có thể phân công (đang hoạt động), loại trừ khu vực hiện tại.
    public function assignableAreas(int $distributorId, ?int $excludeAreaId = null): array
    {
        $sql = "SELECT khu_vuc_id, ma_khu_vuc, ten_khu_vuc
                FROM khu_vuc
                WHERE nha_phan_phoi_id = :npp AND trang_thai = 'HOAT_DONG'";
        $params = [':npp' => $distributorId];

        if ($excludeAreaId !== null) {
            $sql .= ' AND khu_vuc_id <> :exclude';
            $params[':exclude'] = $excludeAreaId;
        }

        $stmt = Database::connection()->prepare($sql . ' ORDER BY ten_khu_vuc ASC');
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy khu vực thuộc NPP; null nếu không tồn tại hoặc thuộc NPP khác.
    public function findArea(int $distributorId, int $areaId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT khu_vuc_id, ma_khu_vuc, ten_khu_vuc, trang_thai
             FROM khu_vuc
             WHERE khu_vuc_id = :id AND nha_phan_phoi_id = :npp
             LIMIT 1'
        );
        $stmt->execute([':id' => $areaId, ':npp' => $distributorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    // Kết thúc phân công cũ vào hôm qua (chỉ dùng khi phân công cũ bắt đầu trước hôm nay).
    public function endAssignment(int $assignmentId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE phan_cong_khu_vuc
             SET ngay_ket_thuc = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
             WHERE phan_cong_khu_vuc_id = :id'
        );
        $stmt->execute([':id' => $assignmentId]);
    }

    // Phân công cũ vừa bắt đầu hôm nay: đổi thẳng khu vực, tránh dòng có thời hạn âm.
    public function changeAreaOfAssignment(int $assignmentId, int $areaId, int $accountId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE phan_cong_khu_vuc
             SET khu_vuc_id = :khu_vuc, nguoi_phan_cong_tai_khoan_id = :tai_khoan
             WHERE phan_cong_khu_vuc_id = :id'
        );
        $stmt->execute([
            ':khu_vuc' => $areaId,
            ':tai_khoan' => $accountId,
            ':id' => $assignmentId,
        ]);
    }

    public function createAssignment(int $employeeId, int $areaId, int $accountId): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO phan_cong_khu_vuc
                (nhan_vien_id, khu_vuc_id, ngay_bat_dau, ngay_ket_thuc, nguoi_phan_cong_tai_khoan_id)
             VALUES
                (:nhan_vien, :khu_vuc, CURDATE(), NULL, :tai_khoan)'
        );
        $stmt->execute([
            ':nhan_vien' => $employeeId,
            ':khu_vuc' => $areaId,
            ':tai_khoan' => $accountId,
        ]);
    }
}
