<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class StockReceipt
{
    public function __construct(private PDO $db)
    {
    }

    public function distributor(int $accountId, bool $lock = false): ?int
    {
        // Dùng lại quy tắc nhận diện thủ kho của module kho hiện có.
        $actor = (new StockTransfer($this->db))->actor($accountId, $lock);
        return $actor ? (int) $actor['nha_phan_phoi_id'] : null;
    }

    public function mainWarehouses(int $distributorId, bool $lock = false): array
    {
        return (new StockTransfer($this->db))->sourceWarehouses($distributorId, $lock);
    }

    public function listForDistributor(int $distributorId, string $status, array $filters = []): array
    {
        [$where, $params] = $this->filter($filters, $distributorId, $status);
        return $this->rows("SELECT p.phieu_nhap_kho_id, p.so_phieu_nhap, p.ngay_nhap, p.trang_thai,
                k.ten_kho, d.so_don_nhap, n.ten_ncc
            FROM phieu_nhap_kho p
            JOIN kho k ON k.kho_id = p.kho_nhan_id
            LEFT JOIN don_nhap_hang d ON d.don_nhap_hang_id = p.don_nhap_hang_id
            LEFT JOIN nha_cung_cap n ON n.nha_cung_cap_id = d.nha_cung_cap_id
            WHERE $where ORDER BY p.ngay_nhap DESC, p.phieu_nhap_kho_id DESC", $params);
    }

    private function filter(array $filters, int $distributorId, string $status): array
    {
        $where = "k.nha_phan_phoi_id = ? AND k.loai_kho = 'KHO_TONG' AND p.loai_nhap = 'MUA_HANG'";
        $params = [$distributorId];
        foreach (['status' => 'p.trang_thai = ?', 'number' => 'LOCATE(?, p.so_phieu_nhap) > 0',
            'from' => 'p.ngay_nhap >= ?', 'to' => 'DATE(p.ngay_nhap) <= ?',
            'supplier' => 'd.nha_cung_cap_id = ?', 'product' => 'c.hang_hoa_id = ?'] as $key => $condition) {
            $value = $key === 'status' ? $status : ($filters[$key] ?? '');
            if ($value !== '') {
                $where .= " AND $condition";
                $params[] = $value;
            }
        }
        return [$where, $params];
    }

    public function report(int $distributorId, array $filters): array
    {
        [$where, $params] = $this->filter($filters, $distributorId, 'DA_XAC_NHAN');
        return $this->rows("SELECT h.ma_hang, h.ten_hang, u.ten_don_vi,
                SUM(c.so_luong_thuc_nhap) AS bought, SUM(c.so_luong_khuyen_mai) AS bonus,
                SUM(c.so_luong_thuc_nhap + c.so_luong_khuyen_mai) AS received
            FROM phieu_nhap_kho p JOIN kho k ON k.kho_id = p.kho_nhan_id
            JOIN don_nhap_hang d ON d.don_nhap_hang_id = p.don_nhap_hang_id
            JOIN chi_tiet_phieu_nhap_kho c ON c.phieu_nhap_kho_id = p.phieu_nhap_kho_id
            JOIN hang_hoa h ON h.hang_hoa_id = c.hang_hoa_id
            JOIN don_vi_tinh u ON u.don_vi_tinh_id = c.don_vi_tinh_id
            WHERE $where GROUP BY h.hang_hoa_id,h.ma_hang,h.ten_hang,u.don_vi_tinh_id,u.ten_don_vi
            ORDER BY h.ma_hang,u.ten_don_vi", $params);
    }

    public function reportOptions(int $distributorId): array
    {
        $suppliers = $this->rows("SELECT DISTINCT n.nha_cung_cap_id AS id, n.ten_ncc AS label
            FROM phieu_nhap_kho p JOIN kho k ON k.kho_id = p.kho_nhan_id
            JOIN don_nhap_hang d ON d.don_nhap_hang_id = p.don_nhap_hang_id
            JOIN nha_cung_cap n ON n.nha_cung_cap_id = d.nha_cung_cap_id
            WHERE k.nha_phan_phoi_id = ? AND k.loai_kho = 'KHO_TONG' AND p.loai_nhap = 'MUA_HANG'
            ORDER BY label", [$distributorId]);
        $products = $this->rows("SELECT DISTINCT h.hang_hoa_id AS id, CONCAT(h.ma_hang, ' · ', h.ten_hang) AS label
            FROM phieu_nhap_kho p JOIN kho k ON k.kho_id = p.kho_nhan_id
            JOIN chi_tiet_phieu_nhap_kho c ON c.phieu_nhap_kho_id = p.phieu_nhap_kho_id
            JOIN hang_hoa h ON h.hang_hoa_id = c.hang_hoa_id
            WHERE k.nha_phan_phoi_id = ? AND k.loai_kho = 'KHO_TONG' AND p.loai_nhap = 'MUA_HANG'
            ORDER BY label", [$distributorId]);
        return ['supplier' => $suppliers, 'product' => $products];
    }

    public function reference(string $number, int $distributorId, bool $lock = false, bool $local = false): ?array
    {
        if ($local && $number !== '' && strncasecmp($number, 'DEVKHO-', 7) !== 0) {
            $number = 'DEVKHO-' . $number;
        }
        return $this->rows("SELECT d.don_nhap_hang_id, d.so_don_nhap, d.ngay_lap, n.ten_ncc
            FROM don_nhap_hang d JOIN nha_cung_cap n ON n.nha_cung_cap_id = d.nha_cung_cap_id
            JOIN tai_khoan a ON a.tai_khoan_id = d.nguoi_lap_tai_khoan_id
            JOIN nhan_vien v ON v.nhan_vien_id = a.nhan_vien_id
            WHERE d.so_don_nhap = ? AND v.nha_phan_phoi_id = ? AND d.trang_thai = 'DA_GHI_NHAN'"
            . ($lock ? ' FOR UPDATE' : ''), [$number, $distributorId])[0] ?? null;
    }

    public function references(int $distributorId, bool $local = false): array
    {
        return $this->rows("SELECT d.so_don_nhap, d.ngay_lap, n.ten_ncc
            FROM don_nhap_hang d JOIN nha_cung_cap n ON n.nha_cung_cap_id = d.nha_cung_cap_id
            JOIN tai_khoan t ON t.tai_khoan_id = d.nguoi_lap_tai_khoan_id
            JOIN nhan_vien v ON v.nhan_vien_id = t.nhan_vien_id
            WHERE v.nha_phan_phoi_id = ? AND d.trang_thai = 'DA_GHI_NHAN'"
            . ($local ? " AND d.so_don_nhap LIKE 'DEVKHO-%'" : '')
            . ' ORDER BY d.ngay_lap DESC, d.don_nhap_hang_id DESC', [$distributorId]);
    }

    public function referenceLines(int $orderId, bool $lock = false): array
    {
        return $this->rows('SELECT d.*, h.ma_hang, h.ten_hang, u.ten_don_vi FROM chi_tiet_don_nhap_hang d
            JOIN hang_hoa h ON h.hang_hoa_id = d.hang_hoa_id JOIN don_vi_tinh u ON u.don_vi_tinh_id = d.don_vi_tinh_id
            WHERE d.don_nhap_hang_id = ? ORDER BY d.chi_tiet_don_nhap_hang_id'
            . ($lock ? ' FOR UPDATE' : ''), [$orderId]);
    }

    public function createDraft(string $number, int $warehouse, int $order, string $date, string $note, int $actor): int
    {
        $this->execute("INSERT INTO phieu_nhap_kho
            (so_phieu_nhap,kho_nhan_id,loai_nhap,don_nhap_hang_id,ngay_nhap,trang_thai,ghi_chu,nguoi_lap_tai_khoan_id)
            VALUES (?,?,'MUA_HANG',?,?,'NHAP',?,?)", [$number,$warehouse,$order,$date,$note,$actor]);
        return (int) $this->db->lastInsertId();
    }

    public function updateDraft(int $id, string $date, string $note): void
    {
        $this->execute("UPDATE phieu_nhap_kho SET ngay_nhap = ?, ghi_chu = ?
            WHERE phieu_nhap_kho_id = ? AND trang_thai = 'NHAP'", [$date,$note,$id]);
        $this->execute('DELETE FROM chi_tiet_phieu_nhap_kho WHERE phieu_nhap_kho_id = ?', [$id]);
    }

    public function addDraftLine(int $id, array $line): void
    {
        $this->execute('INSERT INTO chi_tiet_phieu_nhap_kho
            (phieu_nhap_kho_id,hang_hoa_id,chi_tiet_don_nhap_hang_id,don_vi_tinh_id,he_so_quy_doi,
             so_luong_thuc_nhap,so_luong_khuyen_mai,don_gia_ghi_nhan,thanh_tien,ghi_chu)
            VALUES (?,?,?,?,?,?,?,?,ROUND(CAST(? AS DECIMAL(15,3)) * CAST(? AS DECIMAL(15,2)),2),?)', [$id,$line['hang_hoa_id'],$line['chi_tiet_don_nhap_hang_id'],
            $line['don_vi_tinh_id'],$line['he_so_quy_doi'],$line['bought'],$line['bonus'],$line['gia_nhap'],
            $line['bought'],$line['gia_nhap'],$line['note']]);
    }

    public function auditEdit(int $id, int $actor, array $before, array $after): void
    {
        $this->execute("INSERT INTO nhat_ky_he_thong (tai_khoan_id,hanh_dong,ten_bang,ma_ban_ghi,gia_tri_truoc,gia_tri_sau)
            VALUES (?,'CAP_NHAT','phieu_nhap_kho',?,?,?)", [$actor,$id,
            json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            json_encode($after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }

    public function header(int $id, int $distributorId, bool $lock = false): ?array
    {
        // Chỉ khóa ghi dòng phiếu. Các bảng tham chiếu có thể đang được đọc bởi phiên khác.
        if ($lock) {
            $this->rows('SELECT phieu_nhap_kho_id FROM phieu_nhap_kho WHERE phieu_nhap_kho_id = ? FOR UPDATE', [$id]);
        }
        return $this->rows("SELECT p.*, k.ten_kho, k.trang_thai AS kho_trang_thai,
                d.so_don_nhap, d.trang_thai AS don_trang_thai, n.ten_ncc,
                nv.nha_phan_phoi_id AS don_npp, confirmer.ho_ten AS nguoi_xac_nhan
            FROM phieu_nhap_kho p
            JOIN kho k ON k.kho_id = p.kho_nhan_id
            LEFT JOIN don_nhap_hang d ON d.don_nhap_hang_id = p.don_nhap_hang_id
            LEFT JOIN nha_cung_cap n ON n.nha_cung_cap_id = d.nha_cung_cap_id
            LEFT JOIN tai_khoan t ON t.tai_khoan_id = d.nguoi_lap_tai_khoan_id
            LEFT JOIN nhan_vien nv ON nv.nhan_vien_id = t.nhan_vien_id
            LEFT JOIN tai_khoan a ON a.tai_khoan_id = p.nguoi_xac_nhan_tai_khoan_id
            LEFT JOIN nhan_vien confirmer ON confirmer.nhan_vien_id = a.nhan_vien_id
            WHERE p.phieu_nhap_kho_id = ? AND k.nha_phan_phoi_id = ? AND k.loai_kho = 'KHO_TONG'
              AND p.loai_nhap = 'MUA_HANG'" . ($lock ? ' LOCK IN SHARE MODE' : ''), [$id, $distributorId])[0] ?? null;
    }

    public function lines(int $id, bool $lock = false): array
    {
        return $this->rows("SELECT c.*, h.ma_hang, h.ten_hang, u.ten_don_vi,
                d.don_nhap_hang_id AS dong_don_id, d.hang_hoa_id AS dong_hang_id,
                d.don_vi_tinh_id AS dong_don_dvt, d.he_so_quy_doi AS dong_don_he_so,
                (c.so_luong_thuc_nhap + c.so_luong_khuyen_mai) * c.he_so_quy_doi AS so_luong_co_so
            FROM chi_tiet_phieu_nhap_kho c
            JOIN hang_hoa h ON h.hang_hoa_id = c.hang_hoa_id
            JOIN don_vi_tinh u ON u.don_vi_tinh_id = c.don_vi_tinh_id
            LEFT JOIN chi_tiet_don_nhap_hang d ON d.chi_tiet_don_nhap_hang_id = c.chi_tiet_don_nhap_hang_id
            WHERE c.phieu_nhap_kho_id = ? ORDER BY c.hang_hoa_id, c.chi_tiet_phieu_nhap_kho_id"
            . ($lock ? ' FOR UPDATE' : ''), [$id]);
    }

    public function increaseStock(int $warehouseId, int $productId, string $baseQuantity): void
    {
        $affected = $this->execute('INSERT INTO ton_kho (kho_id, hang_hoa_id, so_luong_ton) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE so_luong_ton = IF(so_luong_ton + VALUES(so_luong_ton) <= 999999999999.999,
                so_luong_ton + VALUES(so_luong_ton), so_luong_ton)',
            [$warehouseId, $productId, $baseQuantity])->rowCount();
        if ($affected === 0) {
            throw new \DomainException('Tồn sau nhập vượt giới hạn lưu trữ.');
        }
    }

    public function markConfirmed(int $id, int $accountId): bool
    {
        return $this->execute("UPDATE phieu_nhap_kho SET trang_thai = 'DA_XAC_NHAN',
            nguoi_xac_nhan_tai_khoan_id = ?, xac_nhan_luc = CURRENT_TIMESTAMP
            WHERE phieu_nhap_kho_id = ? AND trang_thai = 'NHAP'", [$accountId, $id])->rowCount() === 1;
    }

    private function rows(string $sql, array $params): array
    {
        return $this->execute($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function execute(string $sql, array $params): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
