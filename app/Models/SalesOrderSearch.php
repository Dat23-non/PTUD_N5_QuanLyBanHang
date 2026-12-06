<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SalesOrderSearch
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Lấy danh sách khách hàng phục vụ bộ lọc.
     */
    public function getCustomers(): array
    {
        $sql = "
            SELECT
                khach_hang_id,
                ma_khach_hang,
                ten_khach_hang
            FROM khach_hang
            ORDER BY ten_khach_hang
        ";

        return $this->pdo
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm kiếm đơn hàng theo điều kiện.
     */
    public function searchOrders(
        array $filters = [],
        int $page = 1,
        int $perPage = 10
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 100));

        $where = [];
        $params = [];

        // Tìm theo số đơn hàng.
        $orderNo = trim(
            (string) ($filters['so_don_hang'] ?? '')
        );

        if ($orderNo !== '') {
            $where[] = "dh.so_don_hang LIKE :so_don_hang";
            $params['so_don_hang'] = '%' . $orderNo . '%';
        }

        // Lọc theo khách hàng.
        $customerId = filter_var(
            $filters['khach_hang_id'] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($customerId !== false) {
            $where[] = "dh.khach_hang_id = :khach_hang_id";
            $params['khach_hang_id'] = $customerId;
        }

        // Lọc theo loại thanh toán.
        $paymentType = $filters['loai_thanh_toan'] ?? '';

        if (in_array(
            $paymentType,
            ['THU_NGAY', 'CONG_NO'],
            true
        )) {
            $where[] = "dh.loai_thanh_toan = :loai_thanh_toan";
            $params['loai_thanh_toan'] = $paymentType;
        }

        // Lọc từ ngày.
        $fromDate = $filters['tu_ngay'] ?? '';

        if (
            is_string($fromDate)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)
        ) {
            $where[] = "dh.ngay_lap >= :tu_ngay";
            $params['tu_ngay'] = $fromDate . ' 00:00:00';
        }

        // Lọc đến ngày.
        $toDate = $filters['den_ngay'] ?? '';

        if (
            is_string($toDate)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)
        ) {
            $where[] = "dh.ngay_lap < :den_ngay";
            $params['den_ngay'] = date(
                'Y-m-d',
                strtotime($toDate . ' +1 day')
            ) . ' 00:00:00';
        }

        $whereSql = $where
            ? ' WHERE ' . implode(' AND ', $where)
            : '';

        // Đếm tổng số đơn hàng.
        $countSql = "
            SELECT COUNT(*)
            FROM don_ban_hang AS dh
            INNER JOIN khach_hang AS kh
                ON kh.khach_hang_id = dh.khach_hang_id
            {$whereSql}
        ";

        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);

        $totalRecords = (int) $countStmt->fetchColumn();

        $totalPages = max(
            1,
            (int) ceil($totalRecords / $perPage)
        );

        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        // Lấy danh sách đơn hàng.
        $sql = "
            SELECT
                dh.don_ban_hang_id,
                dh.so_don_hang,
                dh.ngay_lap,
                dh.khach_hang_id,
                kh.ma_khach_hang,
                kh.ten_khach_hang,
                dh.loai_thanh_toan,
                dh.trang_thai,

                COALESCE(
                    SUM(
                        ctdh.so_luong_dat
                        * ctdh.don_gia_du_kien
                        - ctdh.chiet_khau_du_kien
                    ),
                    0
                ) AS tong_tien_du_kien

            FROM don_ban_hang AS dh

            INNER JOIN khach_hang AS kh
                ON kh.khach_hang_id = dh.khach_hang_id

            LEFT JOIN chi_tiet_don_ban_hang AS ctdh
                ON ctdh.don_ban_hang_id = dh.don_ban_hang_id

            {$whereSql}

            GROUP BY
                dh.don_ban_hang_id,
                dh.so_don_hang,
                dh.ngay_lap,
                dh.khach_hang_id,
                kh.ma_khach_hang,
                kh.ten_khach_hang,
                dh.loai_thanh_toan,
                dh.trang_thai

            ORDER BY dh.ngay_lap DESC,
                     dh.don_ban_hang_id DESC

            LIMIT {$perPage}
            OFFSET {$offset}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'orders' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_records' => $totalRecords,
            'total_pages' => $totalPages,
            'current_page' => $page,
            'per_page' => $perPage,
        ];
    }
}
