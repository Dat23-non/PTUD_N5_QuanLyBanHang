<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class Employee
{
    // Nhãn hiển thị cho cột nhan_vien.trang_thai.
    public const STATUS_LABELS = [
        'DANG_LAM_VIEC' => 'Hoạt động',
        'TAM_NGHI' => 'Tạm nghỉ',
        'DA_NGHI_VIEC' => 'Ngừng hoạt động',
    ];

    private const SELECT_COLUMNS = '
        nhan_vien_id, ma_nhan_vien, ho_ten, dia_chi,
        dien_thoai, email, ngay_vao_lam, trang_thai
    ';

    // Lấy nhà phân phối của tài khoản đang đăng nhập; null nếu tài khoản không hợp lệ.
    public function getDistributorIdByAccount(int $accountId): ?int
    {
        $stmt = Database::connection()->prepare(
            "SELECT n.nha_phan_phoi_id
             FROM tai_khoan t
             JOIN nhan_vien n ON n.nhan_vien_id = t.nhan_vien_id
             WHERE t.tai_khoan_id = :id
               AND t.trang_thai = 'HOAT_DONG'
               AND n.trang_thai = 'DANG_LAM_VIEC'
             LIMIT 1"
        );
        $stmt->execute([':id' => $accountId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    // Lấy NPP và mã nhóm quyền của tài khoản đang đăng nhập.
    // Trả null nếu tài khoản không tồn tại, bị khóa, nhóm quyền ngừng hoạt động
    // hoặc nhân viên gắn với tài khoản không còn làm việc.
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

    // Tìm kiếm nhân viên theo mã, họ tên, SĐT, trạng thái (kết hợp AND).
    public function search(int $distributorId, array $filters): array
    {
        $sql = 'SELECT ' . self::SELECT_COLUMNS . '
                FROM nhan_vien
                WHERE nha_phan_phoi_id = :npp';
        $params = [':npp' => $distributorId];

        if (($filters['ma'] ?? '') !== '') {
            $sql .= " AND ma_nhan_vien LIKE :ma ESCAPE '|'";
            $params[':ma'] = '%' . $this->escapeLike($filters['ma']) . '%';
        }

        if (($filters['ho_ten'] ?? '') !== '') {
            $sql .= " AND ho_ten LIKE :ho_ten ESCAPE '|'";
            $params[':ho_ten'] = '%' . $this->escapeLike($filters['ho_ten']) . '%';
        }

        if (($filters['dien_thoai'] ?? '') !== '') {
            $sql .= " AND dien_thoai LIKE :dien_thoai ESCAPE '|'";
            $params[':dien_thoai'] = '%' . $this->escapeLike($filters['dien_thoai']) . '%';
        }

        if (($filters['trang_thai'] ?? '') !== '') {
            $sql .= ' AND trang_thai = :trang_thai';
            $params[':trang_thai'] = $filters['trang_thai'];
        }

        $sql .= ' ORDER BY ho_ten ASC, nhan_vien_id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy 1 nhân viên thuộc NPP; null nếu không tồn tại hoặc thuộc NPP khác.
    public function find(int $distributorId, int $employeeId, bool $lock = false): ?array
    {
        $sql = 'SELECT ' . self::SELECT_COLUMNS . '
                FROM nhan_vien
                WHERE nhan_vien_id = :id AND nha_phan_phoi_id = :npp
                LIMIT 1';

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([':id' => $employeeId, ':npp' => $distributorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    // Kiểm tra trùng (cùng họ tên + SĐT trong cùng NPP).
    public function isDuplicate(
        int $distributorId,
        string $fullName,
        string $phone,
        ?int $excludeId = null
    ): bool {
        $sql = 'SELECT 1 FROM nhan_vien
                WHERE nha_phan_phoi_id = :npp
                  AND ho_ten = :ho_ten
                  AND dien_thoai = :dien_thoai';
        $params = [
            ':npp' => $distributorId,
            ':ho_ten' => $fullName,
            ':dien_thoai' => $phone,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND nhan_vien_id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = Database::connection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    // Thêm nhân viên mới, tự sinh mã NVxxx. Trả về nhan_vien_id.
    public function create(int $distributorId, array $data): int
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare(
            'INSERT INTO nhan_vien
                (nha_phan_phoi_id, ma_nhan_vien, ho_ten, dia_chi,
                 dien_thoai, email, ngay_vao_lam, trang_thai)
             VALUES
                (:npp, :ma, :ho_ten, :dia_chi,
                 :dien_thoai, :email, :ngay_vao_lam, :trang_thai)'
        );

        // Thử lại nếu 2 người cùng lúc sinh trùng mã (lỗi 1062).
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $stmt->execute([
                    ':npp' => $distributorId,
                    ':ma' => $this->nextCode($pdo),
                    ':ho_ten' => $data['ho_ten'],
                    ':dia_chi' => $data['dia_chi'],
                    ':dien_thoai' => $data['dien_thoai'],
                    ':email' => $data['email'],
                    ':ngay_vao_lam' => $data['ngay_vao_lam'],
                    ':trang_thai' => 'DANG_LAM_VIEC',
                ]);

                return (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062 || $attempt === 3) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Không thể sinh mã nhân viên.');
    }

    // Cập nhật thông tin nhân viên (không đổi mã và trạng thái).
    public function update(int $distributorId, int $employeeId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE nhan_vien
             SET ho_ten = :ho_ten,
                 dia_chi = :dia_chi,
                 dien_thoai = :dien_thoai,
                 email = :email,
                 ngay_vao_lam = :ngay_vao_lam
             WHERE nhan_vien_id = :id AND nha_phan_phoi_id = :npp'
        );

        $stmt->execute([
            ':ho_ten' => $data['ho_ten'],
            ':dia_chi' => $data['dia_chi'],
            ':dien_thoai' => $data['dien_thoai'],
            ':email' => $data['email'],
            ':ngay_vao_lam' => $data['ngay_vao_lam'],
            ':id' => $employeeId,
            ':npp' => $distributorId,
        ]);
    }

    public function setStatus(int $distributorId, int $employeeId, string $status): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE nhan_vien SET trang_thai = :trang_thai
             WHERE nhan_vien_id = :id AND nha_phan_phoi_id = :npp'
        );

        $stmt->execute([
            ':trang_thai' => $status,
            ':id' => $employeeId,
            ':npp' => $distributorId,
        ]);
    }

    // Đếm đơn bán hàng chưa hoàn tất của nhân viên.
    public function countUnfinishedOrders(int $employeeId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM don_ban_hang
             WHERE nhan_vien_ban_hang_id = :id
               AND trang_thai IN ('CHO_DUYET', 'DA_DUYET', 'DA_XUAT_KHO')"
        );
        $stmt->execute([':id' => $employeeId]);

        return (int) $stmt->fetchColumn();
    }

    // Sinh mã tiếp theo dạng NV001, NV002...
    private function nextCode(PDO $pdo): string
    {
        $max = $pdo->query(
            "SELECT MAX(CAST(SUBSTRING(ma_nhan_vien, 3) AS UNSIGNED))
             FROM nhan_vien
             WHERE ma_nhan_vien REGEXP '^NV[0-9]+$'"
        )->fetchColumn();

        return sprintf('NV%03d', ((int) $max) + 1);
    }

    // Escape ký tự đặc biệt của LIKE (dùng ESCAPE '|').
    private function escapeLike(string $keyword): string
    {
        return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $keyword);
    }
}
