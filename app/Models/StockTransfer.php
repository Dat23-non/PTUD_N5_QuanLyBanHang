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