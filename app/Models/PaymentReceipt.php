<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

final class PaymentReceipt
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getCustomers(): array
    {
        $sql = "SELECT khach_hang_id, ma_khach_hang, ten_khach_hang, so_ngay_no, han_muc_no
                FROM khach_hang
                ORDER BY ten_khach_hang ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

     public function getSalesStaff(): array
    {
        $sql = "SELECT 
                    nhan_vien_id,
                    CONCAT('NV', LPAD(nhan_vien_id, 3, '0')) AS ma_nhan_vien,
                    COALESCE(NULLIF(ghi_chu, ''), CONCAT('Nhân viên bán hàng #', nhan_vien_id)) AS ho_ten
                FROM nhan_vien_ban_hang
                ORDER BY nhan_vien_id ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

        public function getUnpaidInvoices(): array
    {
        $sql = "SELECT 
                    hd.hoa_don_ban_id,
                    hd.so_hoa_don,
                    hd.ngay_phat_hanh,
                    hd.tong_thanh_toan,
                    dbh.khach_hang_id,
                    IFNULL(da_thu.tong_phan_bo, 0) AS da_thu,
                    (hd.tong_thanh_toan - IFNULL(da_thu.tong_phan_bo, 0)) AS con_no
                FROM hoa_don_ban hd
                JOIN phieu_xuat_kho pxk ON hd.phieu_xuat_kho_id = pxk.phieu_xuat_kho_id
                JOIN don_ban_hang dbh ON pxk.don_ban_hang_id = dbh.don_ban_hang_id
                LEFT JOIN (
                    SELECT ct.hoa_don_ban_id, SUM(ct.so_tien_phan_bo) AS tong_phan_bo
                    FROM chi_tiet_phieu_thu ct
                    JOIN phieu_thu pt ON ct.phieu_thu_id = pt.phieu_thu_id
                    WHERE pt.trang_thai = 'DA_XAC_NHAN'
                    GROUP BY ct.hoa_don_ban_id
                ) da_thu ON da_thu.hoa_don_ban_id = hd.hoa_don_ban_id
                WHERE hd.trang_thai = 'DA_PHAT_HANH'
                HAVING con_no > 0
                ORDER BY hd.ngay_phat_hanh ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getReceipts(): array
    {
        $sql = "SELECT 
                    pt.phieu_thu_id,
                    pt.so_phieu_thu,
                    pt.khach_hang_id,
                    pt.nguon_thu,
                    pt.nhan_vien_ban_hang_id,
                    pt.ngay_thu,
                    pt.so_tien_thu,
                    pt.phuong_thuc,
                    pt.trang_thai,
                    pt.ghi_chu,
                    kh.ma_khach_hang,
                    kh.ten_khach_hang,
                    CASE 
                        WHEN nv.nhan_vien_id IS NOT NULL THEN CONCAT('NV', LPAD(nv.nhan_vien_id, 3, '0'), ' - ', COALESCE(NULLIF(nv.ghi_chu, ''), CONCAT('Nhân viên #', nv.nhan_vien_id)))
                        ELSE NULL
                    END AS ten_nhan_vien,
                    GROUP_CONCAT(CONCAT(hd.so_hoa_don, ' (', REPLACE(FORMAT(ct.so_tien_phan_bo, 0), ',', '.'), 'đ)') SEPARATOR ', ') AS hoa_don_lien_ket
                FROM phieu_thu pt
                JOIN khach_hang kh ON pt.khach_hang_id = kh.khach_hang_id
                LEFT JOIN nhan_vien_ban_hang nv ON pt.nhan_vien_ban_hang_id = nv.nhan_vien_id
                LEFT JOIN chi_tiet_phieu_thu ct ON pt.phieu_thu_id = ct.phieu_thu_id
                LEFT JOIN hoa_don_ban hd ON ct.hoa_don_ban_id = hd.hoa_don_ban_id
                GROUP BY 
                    pt.phieu_thu_id, pt.so_phieu_thu, pt.khach_hang_id, pt.nguon_thu,
                    pt.nhan_vien_ban_hang_id, pt.ngay_thu, pt.so_tien_thu, pt.phuong_thuc,
                    pt.trang_thai, pt.ghi_chu, kh.ma_khach_hang, kh.ten_khach_hang,
                    nv.nhan_vien_id, nv.ghi_chu
                ORDER BY pt.ngay_thu DESC, pt.phieu_thu_id DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReceiptById(int $id): ?array
    {
        $sql = "SELECT pt.*, ct.hoa_don_ban_id
                FROM phieu_thu pt
                LEFT JOIN chi_tiet_phieu_thu ct ON pt.phieu_thu_id = ct.phieu_thu_id
                WHERE pt.phieu_thu_id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function generateNextReceiptCode(): string
    {
        $prefix = 'PT' . date('Y') . '_';
        $stmt = $this->db->prepare("SELECT so_phieu_thu FROM phieu_thu WHERE so_phieu_thu LIKE :prefix ORDER BY phieu_thu_id DESC LIMIT 1");
        $stmt->execute([':prefix' => $prefix . '%']);
        $lastCode = (string)$stmt->fetchColumn();

        $nextNum = 1;
        if ($lastCode !== '' && preg_match('/_(\d+)$/', $lastCode, $matches)) {
            $nextNum = (int)$matches[1] + 1;
        }
        return $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
    }

    public function saveReceipt(array $data): void
    {
        $this->db->beginTransaction();
        try {
            $id          = (int)($data['phieu_thu_id'] ?? 0);
            $khachHangId = (int)($data['khach_hang_id'] ?? 0);
            $hoaDonId    = (int)($data['hoa_don_ban_id'] ?? 0);
            $nguonThu    = in_array($data['nguon_thu'] ?? '', ['KHACH_HANG', 'NVBH_NOP_TIEN'], true)
                ? $data['nguon_thu']
                : 'KHACH_HANG';
            $nhanVienId  = ($nguonThu === 'NVBH_NOP_TIEN' && !empty($data['nhan_vien_ban_hang_id']))
                ? (int)$data['nhan_vien_ban_hang_id']
                : null;
            $ngayThu     = $data['ngay_thu'] ?: date('Y-m-d H:i:s');
            $soTienThu   = (float)($data['so_tien_thu'] ?? 0);
            $phuongThuc  = $data['phuong_thuc'] ?: 'TIEN_MAT';
            $trangThai   = $data['trang_thai'] ?: 'NHAP';
            $ghiChu      = trim((string)($data['ghi_chu'] ?? ''));

            if ($khachHangId <= 0 || $soTienThu <= 0) {
                throw new \RuntimeException('Vui lòng chọn khách hàng và nhập số tiền thu hợp lệ (> 0).');
            }
            if ($nguonThu === 'NVBH_NOP_TIEN' && $nhanVienId === null) {
                throw new \RuntimeException('Vui lòng chọn nhân viên bán hàng thu hộ.');
            }

            $sqlUnpaid = "SELECT 
                            hd.hoa_don_ban_id,
                            hd.so_hoa_don,
                            (hd.tong_thanh_toan - IFNULL(da_thu.tong_phan_bo, 0)) AS con_no
                          FROM hoa_don_ban hd
                          JOIN phieu_xuat_kho pxk ON hd.phieu_xuat_kho_id = pxk.phieu_xuat_kho_id
                          JOIN don_ban_hang dbh ON pxk.don_ban_hang_id = dbh.don_ban_hang_id
                          LEFT JOIN (
                              SELECT ct.hoa_don_ban_id, SUM(ct.so_tien_phan_bo) AS tong_phan_bo
                              FROM chi_tiet_phieu_thu ct
                              JOIN phieu_thu pt ON ct.phieu_thu_id = pt.phieu_thu_id
                              WHERE pt.trang_thai != 'HUY' AND pt.phieu_thu_id != :exclude_pt_id
                              GROUP BY ct.hoa_don_ban_id
                          ) da_thu ON da_thu.hoa_don_ban_id = hd.hoa_don_ban_id
                          WHERE hd.trang_thai = 'DA_PHAT_HANH' AND dbh.khach_hang_id = :kh_id
                          HAVING con_no > 0
                          ORDER BY hd.ngay_phat_hanh ASC, hd.hoa_don_ban_id ASC";
            $stmtInv = $this->db->prepare($sqlUnpaid);
            $stmtInv->execute([
                ':exclude_pt_id' => $id,
                ':kh_id'         => $khachHangId,
            ]);
            $unpaidList = $stmtInv->fetchAll(PDO::FETCH_ASSOC);

            if ($hoaDonId > 0) {
                $targetInv = null;
                foreach ($unpaidList as $inv) {
                    if ((int)$inv['hoa_don_ban_id'] === $hoaDonId) {
                        $targetInv = $inv;
                        break;
                    }
                }
                if ($targetInv === null) {
                    throw new \RuntimeException('Hóa đơn được chọn đã thanh toán đủ hoặc không thuộc khách hàng này.');
                }
                if ($soTienThu > (float)$targetInv['con_no']) {
                    throw new \RuntimeException(
                        'Số tiền thu (' . number_format($soTienThu, 0, ',', '.') . ' đ) vượt quá số nợ còn lại của hóa đơn '
                        . $targetInv['so_hoa_don'] . ' (' . number_format((float)$targetInv['con_no'], 0, ',', '.') . ' đ).'
                    );
                }
            } elseif ($hoaDonId === -1) {
                $tongNoTatCa = array_sum(array_column($unpaidList, 'con_no'));
                if ($tongNoTatCa <= 0) {
                    throw new \RuntimeException('Khách hàng này hiện không còn hóa đơn nào đang nợ để phân bổ FIFO.');
                }
                if ($soTienThu > $tongNoTatCa) {
                    throw new \RuntimeException(
                        'Số tiền thu vượt quá tổng công nợ hiện tại của khách hàng (' . number_format($tongNoTatCa, 0, ',', '.') . ' đ).'
                    );
                }
            }

            if ($id > 0) {
                $sql = "UPDATE phieu_thu 
                        SET khach_hang_id = :kh_id, nguon_thu = :nguon_thu, nhan_vien_ban_hang_id = :nv_id,
                            ngay_thu = :ngay_thu, so_tien_thu = :so_tien,
                            phuong_thuc = :phuong_thuc, trang_thai = :trang_thai, ghi_chu = :ghi_chu,
                            nguoi_xac_nhan_tai_khoan_id = :nguoi_xac_nhan
                        WHERE phieu_thu_id = :id AND trang_thai = 'NHAP'";
                                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':kh_id'          => $khachHangId,
                    ':nguon_thu'      => $nguonThu,
                    ':nv_id'          => $nhanVienId,
                    ':ngay_thu'       => $ngayThu,
                    ':so_tien'        => $soTienThu,
                    ':phuong_thuc'    => $phuongThuc,
                    ':trang_thai'     => $trangThai,
                    ':ghi_chu'        => $ghiChu,
                    ':nguoi_xac_nhan' => $trangThai === 'DA_XAC_NHAN' ? 1 : null,
                    ':id'             => $id,
                ]);

                $this->db->prepare("DELETE FROM chi_tiet_phieu_thu WHERE phieu_thu_id = :id")->execute([':id' => $id]);
            } else {
                $soPhieu = $this->generateNextReceiptCode();
                $sql = "INSERT INTO phieu_thu 
                            (so_phieu_thu, khach_hang_id, nhan_vien_ban_hang_id, nguon_thu, ngay_thu, so_tien_thu, phuong_thuc, trang_thai, ghi_chu, nguoi_lap_tai_khoan_id, nguoi_xac_nhan_tai_khoan_id)
                        VALUES 
                            (:so_phieu, :kh_id, :nv_id, :nguon_thu, :ngay_thu, :so_tien, :phuong_thuc, :trang_thai, :ghi_chu, 1, :nguoi_xac_nhan)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':so_phieu'       => $soPhieu,
                    ':kh_id'          => $khachHangId,
                    ':nv_id'          => $nhanVienId,
                    ':nguon_thu'      => $nguonThu,
                    ':ngay_thu'       => $ngayThu,
                    ':so_tien'        => $soTienThu,
                    ':phuong_thuc'    => $phuongThuc,
                    ':trang_thai'     => $trangThai,
                    ':ghi_chu'        => $ghiChu,
                    ':nguoi_xac_nhan' => $trangThai === 'DA_XAC_NHAN' ? 1 : null,
                ]);
                $id = (int)$this->db->lastInsertId();
            }

            $stmtDetail = $this->db->prepare(
                "INSERT INTO chi_tiet_phieu_thu (phieu_thu_id, hoa_don_ban_id, so_tien_phan_bo) VALUES (:pt_id, :hd_id, :so_tien)"
            );

            if ($hoaDonId > 0) {
                $stmtDetail->execute([
                    ':pt_id'   => $id,
                    ':hd_id'   => $hoaDonId,
                    ':so_tien' => $soTienThu,
                ]);
            } elseif ($hoaDonId === -1) {
                $tienConLai = $soTienThu;
                foreach ($unpaidList as $inv) {
                    if ($tienConLai <= 0) {
                        break;
                    }
                    $conNoHd     = (float)$inv['con_no'];
                    $soTienGach  = min($tienConLai, $conNoHd);
                    $tienConLai -= $soTienGach;

                    $stmtDetail->execute([
                        ':pt_id'   => $id,
                        ':hd_id'   => (int)$inv['hoa_don_ban_id'],
                        ':so_tien' => $soTienGach,
                    ]);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateReceiptStatus(int $id, string $newStatus): void
    {
        if (!in_array($newStatus, ['DA_XAC_NHAN', 'HUY'], true)) {
            return;
        }
        $sql = "UPDATE phieu_thu 
                SET trang_thai = :status,
                    nguoi_xac_nhan_tai_khoan_id = CASE WHEN :status_check = 'DA_XAC_NHAN' THEN 1 ELSE nguoi_xac_nhan_tai_khoan_id END
                WHERE phieu_thu_id = :id AND trang_thai = 'NHAP'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'       => $newStatus,
            ':status_check' => $newStatus,
            ':id'           => $id,
        ]);
    }

        public function getCustomerDebts(
        string $tuNgay,
        string $denNgay,
        string $maKH = '',
        string $tenKH = '',
        string $trangThai = 'tat_ca'
    ): array {
        if ($tuNgay !== '' && $denNgay !== '' && strtotime($tuNgay) > strtotime($denNgay)) {
            throw new \RuntimeException('Khoảng thời gian không hợp lệ. Ngày bắt đầu phải nhỏ hơn hoặc bằng ngày kết thúc!');
        }

        $sql = "SELECT 
                    kh.khach_hang_id,
                    kh.ma_khach_hang AS ma_kh,
                    kh.ten_khach_hang AS ten_kh,
                    kh.so_ngay_no,
                    IFNULL(kh.han_muc_no, 0) AS han_muc_no,
                    IFNULL(hd_all.hd_truoc_ky, 0) AS hd_truoc_ky,
                    IFNULL(pt_all.pt_truoc_ky, 0) AS pt_truoc_ky,
                    IFNULL(hd_all.phat_sinh, 0) AS phat_sinh,
                    IFNULL(pt_all.da_thu, 0) AS da_thu,
                    hd_all.ngay_hoa_don_gan_nhat,
                    IFNULL(hd_all.tong_hoa_don, 0) AS tong_hoa_don,
                    pt_all.ngay_thu_gan_nhat
                FROM khach_hang kh
                LEFT JOIN (
                    SELECT 
                        dbh.khach_hang_id,
                        SUM(CASE WHEN DATE(hd.ngay_phat_hanh) < :tu_ngay_hd1 THEN hd.tong_thanh_toan ELSE 0 END) AS hd_truoc_ky,
                        SUM(CASE WHEN DATE(hd.ngay_phat_hanh) BETWEEN :tu_ngay_hd2 AND :den_ngay_hd THEN hd.tong_thanh_toan ELSE 0 END) AS phat_sinh,
                        MAX(CASE WHEN DATE(hd.ngay_phat_hanh) <= :den_ngay_hd2 THEN hd.ngay_phat_hanh ELSE NULL END) AS ngay_hoa_don_gan_nhat,
                        SUM(CASE WHEN DATE(hd.ngay_phat_hanh) BETWEEN :tu_ngay_hd3 AND :den_ngay_hd3 THEN 1 ELSE 0 END) AS tong_hoa_don
                    FROM hoa_don_ban hd
                    JOIN phieu_xuat_kho pxk ON hd.phieu_xuat_kho_id = pxk.phieu_xuat_kho_id
                    JOIN don_ban_hang dbh ON pxk.don_ban_hang_id = dbh.don_ban_hang_id
                    WHERE hd.trang_thai = 'DA_PHAT_HANH'
                    GROUP BY dbh.khach_hang_id
                ) hd_all ON hd_all.khach_hang_id = kh.khach_hang_id
                LEFT JOIN (
                    SELECT 
                        khach_hang_id,
                        SUM(CASE WHEN DATE(ngay_thu) < :tu_ngay_pt1 THEN so_tien_thu ELSE 0 END) AS pt_truoc_ky,
                        SUM(CASE WHEN DATE(ngay_thu) BETWEEN :tu_ngay_pt2 AND :den_ngay_pt THEN so_tien_thu ELSE 0 END) AS da_thu,
                        MAX(CASE WHEN DATE(ngay_thu) <= :den_ngay_pt2 THEN ngay_thu ELSE NULL END) AS ngay_thu_gan_nhat
                    FROM phieu_thu
                    WHERE trang_thai = 'DA_XAC_NHAN'
                    GROUP BY khach_hang_id
                ) pt_all ON pt_all.khach_hang_id = kh.khach_hang_id
                WHERE 1=1";

        $params = [
            ':tu_ngay_hd1'  => $tuNgay,
            ':tu_ngay_hd2'  => $tuNgay,
            ':den_ngay_hd'  => $denNgay,
            ':den_ngay_hd2' => $denNgay,
            ':tu_ngay_hd3'  => $tuNgay,
            ':den_ngay_hd3' => $denNgay,
            ':tu_ngay_pt1'  => $tuNgay,
            ':tu_ngay_pt2'  => $tuNgay,
            ':den_ngay_pt'  => $denNgay,
            ':den_ngay_pt2' => $denNgay,
        ];

        if ($maKH !== '') {
            $sql .= " AND kh.ma_khach_hang LIKE :ma_kh";
            $params[':ma_kh'] = '%' . $maKH . '%';
        }

        if ($tenKH !== '') {
            $sql .= " AND kh.ten_khach_hang LIKE :ten_kh";
            $params[':ten_kh'] = '%' . $tenKH . '%';
        }

        $sql .= " ORDER BY kh.ma_khach_hang ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $today = strtotime(date('Y-m-d'));
        $results = [];

        foreach ($rows as $row) {
            $hanMucNo = (float)$row['han_muc_no'];
            $noDauKy  = max(0.0, (float)$row['hd_truoc_ky'] - (float)$row['pt_truoc_ky']);
            $phatSinh = (float)$row['phat_sinh'];
            $daThu    = (float)$row['da_thu'];
            $noCuoiKy = max(0.0, $noDauKy + $phatSinh - $daThu);

            $ngayDenHan = null;
            $soNgayTre  = 0;

            if (!empty($row['ngay_hoa_don_gan_nhat'])) {
                $ngayDenHan = date('Y-m-d', strtotime($row['ngay_hoa_don_gan_nhat'] . ' + ' . (int)$row['so_ngay_no'] . ' days'));
                if ($noCuoiKy > 0) {
                    $soNgayTre = max(0, (int)floor(($today - strtotime($ngayDenHan)) / 86400));
                }
            }

            $status = $soNgayTre > 0 ? 'qua_han' : 'trong_han';
            if ($trangThai !== 'tat_ca' && $status !== $trangThai) {
                continue;
            }

            $row['han_muc_no']   = $hanMucNo;
            $row['no_dau_ky']    = $noDauKy;
            $row['phat_sinh']    = $phatSinh;
            $row['da_thu']       = $daThu;
            $row['no_cuoi_ky']   = $noCuoiKy;
            $row['vuot_han_muc'] = $hanMucNo > 0 && $noCuoiKy > $hanMucNo;
            $row['ngay_den_han'] = $ngayDenHan;
            $row['so_ngay_tre']  = $soNgayTre;
            $row['trang_thai']   = $status;

            $results[] = $row;
        }

        return $results;
    }

    public function getUnbilledDeliveries(): array
    {
        $sql = "SELECT 
                    pxk.phieu_xuat_kho_id,
                    pxk.so_phieu_xuat,
                    pxk.ngay_lap,
                    dbh.so_don_hang,
                    kh.ten_khach_hang,
                    IFNULL(SUM(ct.so_luong_thuc_xuat * ct_dh.don_gia_du_kien), 0) AS tong_tien_hang,
                    IFNULL(SUM(ct.so_luong_thuc_xuat * ct_dh.don_gia_du_kien * IFNULL(hh.thue_suat, 0)), 0) AS tong_tien_thue
                FROM phieu_xuat_kho pxk
                JOIN don_ban_hang dbh ON pxk.don_ban_hang_id = dbh.don_ban_hang_id
                JOIN khach_hang kh ON dbh.khach_hang_id = kh.khach_hang_id
                LEFT JOIN chi_tiet_phieu_xuat_kho ct ON pxk.phieu_xuat_kho_id = ct.phieu_xuat_kho_id
                LEFT JOIN chi_tiet_don_ban_hang ct_dh ON ct.chi_tiet_don_ban_hang_id = ct_dh.chi_tiet_don_ban_hang_id
                LEFT JOIN hang_hoa hh ON ct_dh.hang_hoa_id = hh.hang_hoa_id
                LEFT JOIN hoa_don_ban hd ON hd.phieu_xuat_kho_id = pxk.phieu_xuat_kho_id AND hd.trang_thai != 'DA_HUY'
                WHERE pxk.trang_thai = 'DA_XAC_NHAN' AND hd.hoa_don_ban_id IS NULL
                GROUP BY 
                    pxk.phieu_xuat_kho_id, pxk.so_phieu_xuat, pxk.ngay_lap, 
                    dbh.so_don_hang, kh.ten_khach_hang
                ORDER BY pxk.ngay_lap DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

        public function getAllSalesInvoices(): array
    {
        $sql = "SELECT 
                    hd.hoa_don_ban_id,
                    hd.so_hoa_don,
                    hd.ngay_phat_hanh,
                    hd.tien_chiet_khau,
                    hd.tien_thue,
                    hd.tong_thanh_toan,
                    hd.trang_thai,
                    pxk.so_phieu_xuat,
                    kh.ten_khach_hang,
                    IFNULL(thu.da_thu, 0) AS da_thu
                FROM hoa_don_ban hd
                JOIN phieu_xuat_kho pxk ON hd.phieu_xuat_kho_id = pxk.phieu_xuat_kho_id
                JOIN don_ban_hang dbh ON pxk.don_ban_hang_id = dbh.don_ban_hang_id
                JOIN khach_hang kh ON dbh.khach_hang_id = kh.khach_hang_id
                LEFT JOIN (
                    SELECT ct.hoa_don_ban_id, SUM(ct.so_tien_phan_bo) AS da_thu
                    FROM chi_tiet_phieu_thu ct
                    JOIN phieu_thu pt ON ct.phieu_thu_id = pt.phieu_thu_id
                    WHERE pt.trang_thai = 'DA_XAC_NHAN'
                    GROUP BY ct.hoa_don_ban_id
                ) thu ON thu.hoa_don_ban_id = hd.hoa_don_ban_id
                ORDER BY hd.ngay_phat_hanh DESC, hd.hoa_don_ban_id DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
            public function getAllInvoiceItems(): array
    {
        $sql = "SELECT 
                    hd.hoa_don_ban_id,
                    hh.ma_hang,
                    hh.ten_hang,
                    '' AS don_vi_tinh,
                    ct.so_luong_thuc_xuat,
                    ct_dh.don_gia_du_kien,
                    (ct.so_luong_thuc_xuat * ct_dh.don_gia_du_kien) AS thanh_tien
                FROM hoa_don_ban hd
                JOIN chi_tiet_phieu_xuat_kho ct ON hd.phieu_xuat_kho_id = ct.phieu_xuat_kho_id
                JOIN chi_tiet_don_ban_hang ct_dh ON ct.chi_tiet_don_ban_hang_id = ct_dh.chi_tiet_don_ban_hang_id
                LEFT JOIN hang_hoa hh ON ct_dh.hang_hoa_id = hh.hang_hoa_id
                ORDER BY hd.hoa_don_ban_id DESC, ct.chi_tiet_phieu_xuat_kho_id ASC";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int)$r['hoa_don_ban_id']][] = $r;
        }
        return $grouped;
    }



    public function createSalesInvoice(int $phieuXuatKhoId, string $ngayPhatHanh): void
    {
                $stmtDup = $this->db->prepare("SELECT COUNT(*) FROM hoa_don_ban WHERE phieu_xuat_kho_id = :pxk_id");
        $stmtDup->execute([':pxk_id' => $phieuXuatKhoId]);
        if ((int)$stmtDup->fetchColumn() > 0) {
            throw new \RuntimeException('Phiếu xuất kho này đã được phát hành hóa đơn trước đó.');
        }

        $stmtInfo = $this->db->prepare(
            "SELECT 
                IFNULL(SUM(ct.so_luong_thuc_xuat * ct_dh.don_gia_du_kien), 0) AS tong_truoc_thue,
                IFNULL(SUM(ct.so_luong_thuc_xuat * ct_dh.don_gia_du_kien * IFNULL(hh.thue_suat, 0)), 0) AS tien_thue
             FROM chi_tiet_phieu_xuat_kho ct
             JOIN chi_tiet_don_ban_hang ct_dh ON ct.chi_tiet_don_ban_hang_id = ct_dh.chi_tiet_don_ban_hang_id
             LEFT JOIN hang_hoa hh ON ct_dh.hang_hoa_id = hh.hang_hoa_id
             WHERE ct.phieu_xuat_kho_id = :pxk_id"
        );
        $stmtInfo->execute([':pxk_id' => $phieuXuatKhoId]);
        $totals = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        $tongTruocThue = (float)($totals['tong_truoc_thue'] ?? 0);
        $tienThue      = (float)($totals['tien_thue'] ?? 0);
        $tongThanhToan = $tongTruocThue + $tienThue;

        $prefix = 'HDB' . date('Y') . '_';
        $stmtCode = $this->db->prepare("SELECT so_hoa_don FROM hoa_don_ban WHERE so_hoa_don LIKE :prefix ORDER BY hoa_don_ban_id DESC LIMIT 1");
        $stmtCode->execute([':prefix' => $prefix . '%']);
        $lastCode = (string)$stmtCode->fetchColumn();
        $nextNum  = ($lastCode !== '' && preg_match('/_(\d+)$/', $lastCode, $m)) ? ((int)$m[1] + 1) : 1;
        $soHoaDon = $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO hoa_don_ban 
                    (so_hoa_don, phieu_xuat_kho_id, ngay_phat_hanh, tien_chiet_khau, tien_thue, tong_thanh_toan, trang_thai, nguoi_lap_tai_khoan_id)
                VALUES 
                    (:so_hd, :pxk_id, :ngay_ph, 0, :thue, :tong, 'DA_PHAT_HANH', 1)";
        $this->db->prepare($sql)->execute([
            ':so_hd'   => $soHoaDon,
            ':pxk_id'  => $phieuXuatKhoId,
            ':ngay_ph' => $ngayPhatHanh ?: date('Y-m-d H:i:s'),
            ':thue'    => $tienThue,
            ':tong'    => $tongThanhToan,
        ]);
    }

            public function getSupplierDebts(string $tuNgay = '', string $denNgay = ''): array
    {
        $tuNgay  = $tuNgay  !== '' ? $tuNgay  : date('Y-01-01');
        $denNgay = $denNgay !== '' ? $denNgay : date('Y-12-31');

        if (strtotime($tuNgay) > strtotime($denNgay)) {
            throw new \RuntimeException('Khoảng thời gian không hợp lệ. Ngày bắt đầu phải nhỏ hơn hoặc bằng ngày kết thúc!');
        }

        $sql = "SELECT 
                    ncc.nha_cung_cap_id,
                    ncc.ma_ncc,
                    ncc.ten_ncc,
                    IFNULL(ncc.han_muc_no, 0) AS han_muc_no,
                    IFNULL(nhap.nhap_truoc_ky, 0) AS nhap_truoc_ky,
                    IFNULL(pc.chi_truoc_ky, 0) AS chi_truoc_ky,
                    IFNULL(nhap.phat_sinh, 0) AS phat_sinh,
                    IFNULL(nhap.tong_don_nhap, 0) AS tong_don_nhap,
                    nhap.ngay_nhap_gan_nhat,
                    IFNULL(pc.da_chi, 0) AS da_chi,
                    pc.ngay_chi_gan_nhat
                FROM nha_cung_cap ncc
                LEFT JOIN (
                    SELECT 
                        nha_cung_cap_id,
                        SUM(CASE WHEN DATE(ngay_lap) < :tu_ngay_nhap1 THEN tong_thanh_toan ELSE 0 END) AS nhap_truoc_ky,
                        SUM(CASE WHEN DATE(ngay_lap) BETWEEN :tu_ngay_nhap2 AND :den_ngay_nhap1 THEN tong_thanh_toan ELSE 0 END) AS phat_sinh,
                        SUM(CASE WHEN DATE(ngay_lap) BETWEEN :tu_ngay_nhap3 AND :den_ngay_nhap2 THEN 1 ELSE 0 END) AS tong_don_nhap,
                        MAX(CASE WHEN DATE(ngay_lap) <= :den_ngay_nhap3 THEN ngay_lap ELSE NULL END) AS ngay_nhap_gan_nhat
                    FROM don_nhap_hang
                    WHERE trang_thai = 'DA_GHI_NHAN'
                    GROUP BY nha_cung_cap_id
                ) nhap ON nhap.nha_cung_cap_id = ncc.nha_cung_cap_id
                LEFT JOIN (
                    SELECT 
                        nha_cung_cap_id,
                        SUM(CASE WHEN DATE(ngay_chi) < :tu_ngay_chi1 THEN so_tien_chi ELSE 0 END) AS chi_truoc_ky,
                        SUM(CASE WHEN DATE(ngay_chi) BETWEEN :tu_ngay_chi2 AND :den_ngay_chi1 THEN so_tien_chi ELSE 0 END) AS da_chi,
                        MAX(CASE WHEN DATE(ngay_chi) <= :den_ngay_chi2 THEN ngay_chi ELSE NULL END) AS ngay_chi_gan_nhat
                    FROM phieu_chi
                    WHERE trang_thai = 'DA_XAC_NHAN'
                    GROUP BY nha_cung_cap_id
                ) pc ON pc.nha_cung_cap_id = ncc.nha_cung_cap_id
                ORDER BY ncc.ma_ncc ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tu_ngay_nhap1'  => $tuNgay,
            ':tu_ngay_nhap2'  => $tuNgay,
            ':den_ngay_nhap1' => $denNgay,
            ':tu_ngay_nhap3'  => $tuNgay,
            ':den_ngay_nhap2' => $denNgay,
            ':den_ngay_nhap3' => $denNgay,
            ':tu_ngay_chi1'   => $tuNgay,
            ':tu_ngay_chi2'   => $tuNgay,
            ':den_ngay_chi1'  => $denNgay,
            ':den_ngay_chi2'  => $denNgay,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $today = strtotime(date('Y-m-d'));

        foreach ($rows as &$row) {
            $hanMucNo = (float)$row['han_muc_no'];
            $noDauKy  = max(0.0, (float)$row['nhap_truoc_ky'] - (float)$row['chi_truoc_ky']);
            $phatSinh = (float)$row['phat_sinh'];
            $daChi    = (float)$row['da_chi'];
            $noCuoiKy = max(0.0, $noDauKy + $phatSinh - $daChi);

            // Mặc định kỳ hạn thanh toán NCC là 30 ngày kể từ đơn nhập gần nhất trong kỳ
            $ngayDenHan = null;
            $soNgayTre  = 0;
            if (!empty($row['ngay_nhap_gan_nhat'])) {
                $ngayDenHan = date('Y-m-d', strtotime($row['ngay_nhap_gan_nhat'] . ' + 30 days'));
                if ($noCuoiKy > 0) {
                    $soNgayTre = max(0, (int)floor(($today - strtotime($ngayDenHan)) / 86400));
                }
            }

            $row['han_muc_no']   = $hanMucNo;
            $row['no_dau_ky']    = $noDauKy;
            $row['phat_sinh']    = $phatSinh;
            $row['da_chi']       = $daChi;
            $row['no_cuoi_ky']   = $noCuoiKy;
            $row['vuot_han_muc'] = $hanMucNo > 0 && $noCuoiKy > $hanMucNo;
            $row['ngay_den_han'] = $ngayDenHan;
            $row['so_ngay_tre']  = $soNgayTre;
            $row['trang_thai']   = $soNgayTre > 0 ? 'qua_han' : 'trong_han';
        }
        unset($row);

        return $rows;
    }


        public function getSupplierPayments(): array
    {
        $sql = "SELECT 
                    pc.phieu_chi_id,
                    pc.so_phieu_chi,
                    pc.ngay_chi,
                    pc.so_tien_chi,
                    pc.phuong_thuc,
                    pc.trang_thai,
                    pc.ghi_chu,
                    ncc.ma_ncc,
                    ncc.ten_ncc
                FROM phieu_chi pc
                JOIN nha_cung_cap ncc ON pc.nha_cung_cap_id = ncc.nha_cung_cap_id
                ORDER BY pc.ngay_chi DESC, pc.phieu_chi_id DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }


        public function createSupplierPayment(int $nccId, string $ngayChi, float $soTienChi, string $phuongThuc, string $ghiChu): void
    {
        if ($nccId <= 0 || $soTienChi <= 0) {
            throw new \RuntimeException('Vui lòng chọn nhà cung cấp và nhập số tiền chi hợp lệ (> 0).');
        }

        // Kiểm tra số nợ hiện tại của nhà cung cấp
        $stmtDebt = $this->db->prepare(
            "SELECT 
                IFNULL((SELECT SUM(tong_thanh_toan) FROM don_nhap_hang WHERE nha_cung_cap_id = :ncc1 AND trang_thai = 'DA_GHI_NHAN'), 0)
                - IFNULL((SELECT SUM(so_tien_chi) FROM phieu_chi WHERE nha_cung_cap_id = :ncc2 AND trang_thai = 'DA_XAC_NHAN'), 0) AS con_no"
        );
        $stmtDebt->execute([':ncc1' => $nccId, ':ncc2' => $nccId]);
        $conNo = max(0.0, (float)$stmtDebt->fetchColumn());

        if ($conNo <= 0) {
            throw new \RuntimeException('Nhà cung cấp này hiện không còn công nợ phải trả.');
        }
        if ($soTienChi > $conNo) {
            throw new \RuntimeException(
                'Số tiền chi (' . number_format($soTienChi, 0, ',', '.') . ' đ) vượt quá công nợ hiện tại của nhà cung cấp (' . number_format($conNo, 0, ',', '.') . ' đ).'
            );
        }

        $prefix = 'PC' . date('Y') . '_';
        $stmtCode = $this->db->prepare("SELECT so_phieu_chi FROM phieu_chi WHERE so_phieu_chi LIKE :prefix ORDER BY phieu_chi_id DESC LIMIT 1");
        $stmtCode->execute([':prefix' => $prefix . '%']);
        $lastCode = (string)$stmtCode->fetchColumn();
        $nextNum  = ($lastCode !== '' && preg_match('/_(\d+)$/', $lastCode, $m)) ? ((int)$m[1] + 1) : 1;
        $soPhieu  = $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        $sql = "INSERT INTO phieu_chi 
                    (so_phieu_chi, loai_chi, nha_cung_cap_id, ngay_chi, so_tien_chi, phuong_thuc, trang_thai, ghi_chu, nguoi_lap_tai_khoan_id, nguoi_xac_nhan_tai_khoan_id)
                VALUES 
                    (:so_pc, 'THANH_TOAN_NCC', :ncc_id, :ngay_chi, :so_tien, :phuong_thuc, 'DA_XAC_NHAN', :ghi_chu, 1, 1)";
        $this->db->prepare($sql)->execute([
            ':so_pc'       => $soPhieu,
            ':ncc_id'      => $nccId,
            ':ngay_chi'    => $ngayChi ?: date('Y-m-d H:i:s'),
            ':so_tien'     => $soTienChi,
            ':phuong_thuc' => $phuongThuc ?: 'CHUYEN_KHOAN',
            ':ghi_chu'     => trim($ghiChu),
        ]);
    }

}
