<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/** SQL của chức năng chuyển kho; không cập nhật tồn khi lập nháp. */
final class StockTransfer
{
    public function __construct(private PDO $db)
    {
    }

    public function actor(int $id, bool $lock = false): ?array
    {
        return $this->one("SELECT t.tai_khoan_id, n.ho_ten, n.nha_phan_phoi_id
            FROM tai_khoan t
            JOIN nhan_vien n ON n.nhan_vien_id = t.nhan_vien_id
            JOIN nhom_quyen q ON q.nhom_quyen_id = t.nhom_quyen_id
            JOIN nha_phan_phoi p ON p.nha_phan_phoi_id = n.nha_phan_phoi_id
            WHERE t.tai_khoan_id = ? AND t.trang_thai = 'HOAT_DONG'
              AND n.trang_thai = 'DANG_LAM_VIEC' AND p.trang_thai = 'HOAT_DONG'
              AND q.ma_nhom_quyen = 'WAREHOUSE' AND q.trang_thai = 'HOAT_DONG'"
            . ($lock ? ' LOCK IN SHARE MODE' : ''), [$id]);
    }

    public function sourceWarehouses(int $distributorId, bool $lock = false): array
    {
        return $this->all("SELECT kho_id, ten_kho, ma_kho FROM kho
            WHERE nha_phan_phoi_id = ? AND loai_kho = 'KHO_TONG' AND trang_thai = 'HOAT_DONG'
            ORDER BY kho_id" . ($lock ? ' LOCK IN SHARE MODE' : ''), [$distributorId]);
    }

    public function transferSources(int $distributorId, bool $lock = false): array
    {
        return $this->all("SELECT kho_id, ten_kho, ma_kho, loai_kho FROM kho
            WHERE nha_phan_phoi_id = ? AND trang_thai = 'HOAT_DONG'
            ORDER BY (loai_kho = 'KHO_TONG') DESC, kho_id" . ($lock ? ' LOCK IN SHARE MODE' : ''), [$distributorId]);
    }

    public function destinations(int $distributorId, bool $lock = false, ?string $transferDate = null): array
    {
        $regionColumns = '';
        $regionJoin = '';
        $params = [];
        if ($transferDate !== null) {
            $regionColumns = ', v.ten_khu_vuc';
            $regionJoin = "JOIN phan_cong_khu_vuc p ON p.nhan_vien_id = b.nhan_vien_id
                JOIN khu_vuc v ON v.khu_vuc_id = p.khu_vuc_id AND v.nha_phan_phoi_id = k.nha_phan_phoi_id
                AND v.trang_thai = 'HOAT_DONG'
                AND p.ngay_bat_dau <= ? AND (p.ngay_ket_thuc IS NULL OR p.ngay_ket_thuc >= ?)";
            $params = [$transferDate, $transferDate];
        }
        $params[] = $distributorId;
        $rows = $this->all("SELECT k.kho_id, k.ten_kho, k.ma_kho, n.ho_ten$regionColumns
            FROM kho k JOIN nhan_vien_ban_hang b ON b.nhan_vien_id = k.nhan_vien_phu_trach_id
            JOIN nhan_vien n ON n.nhan_vien_id = b.nhan_vien_id
            $regionJoin
            WHERE k.nha_phan_phoi_id = ? AND n.nha_phan_phoi_id = k.nha_phan_phoi_id
              AND k.loai_kho = 'KHO_KY_GUI' AND k.trang_thai = 'HOAT_DONG'
              AND n.trang_thai = 'DANG_LAM_VIEC'
            ORDER BY k.kho_id" . ($lock ? ' LOCK IN SHARE MODE' : ''), $params);
        if ($transferDate === null) {
            return $rows;
        }
        $byWarehouse = [];
        foreach ($rows as $row) {
            $id = $row['kho_id'];
            $byWarehouse[$id] ??= $row + ['regions' => []];
            $byWarehouse[$id]['regions'][$row['ten_khu_vuc']] = $row['ten_khu_vuc'];
        }
        return array_values($byWarehouse);
    }

    public function products(int $sourceId, bool $lock = false): array
    {
        return $this->all("SELECT h.hang_hoa_id, h.ma_hang, h.ten_hang, h.don_vi_nho_id,
                d.ten_don_vi, t.so_luong_ton, t.so_luong_giu_cho
            FROM ton_kho t JOIN hang_hoa h ON h.hang_hoa_id = t.hang_hoa_id
            JOIN don_vi_tinh d ON d.don_vi_tinh_id = h.don_vi_nho_id
            WHERE t.kho_id = ? AND h.trang_thai <> 'NGUNG_KINH_DOANH'
            ORDER BY h.hang_hoa_id" . ($lock ? ' LOCK IN SHARE MODE' : ''), [$sourceId]);
    }

    public function insertDraft(array $header, array $lines): int
    {
        $stmt = $this->db->prepare("INSERT INTO phieu_chuyen_kho
            (ma_chuyen_kho, kho_xuat_id, kho_nhap_id, ngay_chuyen, tong_gia_tri,
             trang_thai, nguoi_lap_tai_khoan_id, ghi_chu)
            VALUES (?, ?, ?, ?, ?, 'NHAP', ?, ?)");
        $stmt->execute($header);
        $id = (int) $this->db->lastInsertId();
        $this->insertLines($id, $lines);
        return $id;
    }

    public function updateDraft(int $id, string $date, string $total, string $note, array $lines): void
    {
        $this->db->prepare("UPDATE phieu_chuyen_kho SET ngay_chuyen = ?, tong_gia_tri = ?, ghi_chu = ?
            WHERE phieu_chuyen_kho_id = ? AND trang_thai = 'NHAP'")->execute([$date, $total, $note, $id]);
        $this->db->prepare('DELETE FROM chi_tiet_phieu_chuyen_kho WHERE phieu_chuyen_kho_id = ?')->execute([$id]);
        $this->insertLines($id, $lines);
    }

    private function insertLines(int $id, array $lines): void
    {
        $detail = $this->db->prepare('INSERT INTO chi_tiet_phieu_chuyen_kho
            (phieu_chuyen_kho_id, hang_hoa_id, don_vi_tinh_id, so_luong, he_so_quy_doi,
             don_gia_ghi_nhan, thanh_tien) VALUES (?, ?, ?, ?, 1, ?, ?)');
        foreach ($lines as $line) {
            $detail->execute([$id, $line['product_id'], $line['unit_id'], $line['quantity'],
                $line['unit_price'], $line['amount']]);
        }
    }

    public function auditEdit(int $actor, array $before, array $after): void
    {
        $this->db->prepare("INSERT INTO nhat_ky_he_thong
            (tai_khoan_id,hanh_dong,ten_bang,ma_ban_ghi,gia_tri_truoc,gia_tri_sau)
            VALUES (?,'CAP_NHAT','phieu_chuyen_kho',?,?,?)")->execute([
            $actor, $before['phieu_chuyen_kho_id'], json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            json_encode($after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function find(int $id, int $distributorId, bool $lock = false): ?array
    {
        if ($lock) {
            $this->one('SELECT phieu_chuyen_kho_id FROM phieu_chuyen_kho WHERE phieu_chuyen_kho_id = ? FOR UPDATE', [$id]);
        }
        $transfer = $this->one('SELECT p.*, x.ten_kho AS kho_xuat, k.ten_kho AS kho_nhap, n.ho_ten AS nguoi_lap,
                xn.ho_ten AS nguoi_xac_nhan
            FROM phieu_chuyen_kho p JOIN kho x ON x.kho_id = p.kho_xuat_id
            JOIN kho k ON k.kho_id = p.kho_nhap_id
            JOIN tai_khoan t ON t.tai_khoan_id = p.nguoi_lap_tai_khoan_id
            JOIN nhan_vien n ON n.nhan_vien_id = t.nhan_vien_id
            LEFT JOIN tai_khoan a ON a.tai_khoan_id = p.nguoi_xac_nhan_tai_khoan_id
            LEFT JOIN nhan_vien xn ON xn.nhan_vien_id = a.nhan_vien_id
            WHERE p.phieu_chuyen_kho_id = ? AND x.nha_phan_phoi_id = ? AND k.nha_phan_phoi_id = ?'
            . ($lock ? ' LOCK IN SHARE MODE' : ''),
            [$id, $distributorId, $distributorId]);
        if ($transfer) {
            $transfer['lines'] = $this->all('SELECT c.*, h.ma_hang, h.ten_hang, d.ten_don_vi,
                    c.so_luong * c.he_so_quy_doi AS stock_quantity
                FROM chi_tiet_phieu_chuyen_kho c JOIN hang_hoa h ON h.hang_hoa_id = c.hang_hoa_id
                JOIN don_vi_tinh d ON d.don_vi_tinh_id = c.don_vi_tinh_id
                WHERE c.phieu_chuyen_kho_id = ? ORDER BY c.chi_tiet_phieu_chuyen_kho_id'
                . ($lock ? ' FOR UPDATE' : ''), [$id]);
        }
        return $transfer;
    }

    public function search(int $distributor, array $filters): array
    {
        [$where, $params] = $this->filter($distributor, $filters);
        return $this->all("SELECT p.phieu_chuyen_kho_id,p.ma_chuyen_kho,p.ngay_chuyen,p.trang_thai,
                x.ten_kho AS kho_xuat,k.ten_kho AS kho_nhap
            FROM phieu_chuyen_kho p JOIN kho x ON x.kho_id=p.kho_xuat_id
            JOIN kho k ON k.kho_id=p.kho_nhap_id WHERE $where
            ORDER BY p.ngay_chuyen DESC,p.phieu_chuyen_kho_id DESC LIMIT 200", $params);
    }

    public function report(int $distributor, array $filters): array
    {
        $filters['status'] = 'DA_XAC_NHAN';
        [$where, $params] = $this->filter($distributor, $filters);
        return $this->all("SELECT h.ma_hang,h.ten_hang,u.ten_don_vi,SUM(c.so_luong) AS so_luong,
                SUM(c.thanh_tien) AS tong_gia_tri
            FROM phieu_chuyen_kho p JOIN kho x ON x.kho_id=p.kho_xuat_id
            JOIN kho k ON k.kho_id=p.kho_nhap_id
            JOIN chi_tiet_phieu_chuyen_kho c ON c.phieu_chuyen_kho_id=p.phieu_chuyen_kho_id
            JOIN hang_hoa h ON h.hang_hoa_id=c.hang_hoa_id
            JOIN don_vi_tinh u ON u.don_vi_tinh_id=c.don_vi_tinh_id
            WHERE $where GROUP BY h.hang_hoa_id,h.ma_hang,h.ten_hang,u.don_vi_tinh_id,u.ten_don_vi
            ORDER BY h.ma_hang,u.ten_don_vi", $params);
    }

    private function filter(int $distributor, array $filters): array
    {
        $where = 'x.nha_phan_phoi_id = ? AND k.nha_phan_phoi_id = ?';
        $params = [$distributor, $distributor];
        foreach (['number'=>'LOCATE(?, p.ma_chuyen_kho) > 0', 'status'=>'p.trang_thai = ?',
            'from'=>'p.ngay_chuyen >= ?', 'to'=>'DATE(p.ngay_chuyen) <= ?',
            'source'=>'p.kho_xuat_id = ?', 'destination'=>'p.kho_nhap_id = ?'] as $key => $condition) {
            $value = $filters[$key] ?? '';
            if ($value !== '') {
                $where .= ' AND ' . $condition;
                $params[] = $value;
            }
        }
        return [$where, $params];
    }

    public function moveStock(int $source, int $destination, int $product, string $quantity): void
    {
        $subtract = $this->db->prepare('UPDATE ton_kho SET so_luong_ton = so_luong_ton - CAST(? AS DECIMAL(15,3))
            WHERE kho_id = ? AND hang_hoa_id = ? AND so_luong_ton - so_luong_giu_cho >= CAST(? AS DECIMAL(15,3))');
        $subtract->execute([$quantity, $source, $product, $quantity]);
        if ($subtract->rowCount() !== 1) {
            throw new \DomainException('Tồn khả dụng tại kho gửi không đủ. Hãy kiểm tra lại dòng hàng.');
        }
        $add = $this->db->prepare('INSERT INTO ton_kho (kho_id,hang_hoa_id,so_luong_ton) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE so_luong_ton = IF(so_luong_ton + VALUES(so_luong_ton) <= 999999999999.999,
                so_luong_ton + VALUES(so_luong_ton), so_luong_ton)');
        $add->execute([$destination, $product, $quantity]);
        if ($add->rowCount() === 0) {
            throw new \DomainException('Tồn tại kho nhận vượt giới hạn lưu trữ.');
        }
    }

    public function markConfirmed(int $id, int $actor): bool
    {
        $stmt = $this->db->prepare("UPDATE phieu_chuyen_kho SET trang_thai = 'DA_XAC_NHAN',
            nguoi_xac_nhan_tai_khoan_id = ?, xac_nhan_luc = CURRENT_TIMESTAMP
            WHERE phieu_chuyen_kho_id = ? AND trang_thai = 'NHAP'");
        $stmt->execute([$actor, $id]);
        return $stmt->rowCount() === 1;
    }

    private function all(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function one(string $sql, array $params): ?array
    {
        return $this->all($sql, $params)[0] ?? null;
    }
}
