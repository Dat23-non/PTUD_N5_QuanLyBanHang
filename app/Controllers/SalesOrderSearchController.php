<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\SalesOrderSearch;
use Throwable;

final class SalesOrderSearchController extends Controller
{
    public function index(): void
    {
        $hasSearched = isset($_GET['search']);

        $filters = [
            'so_don_hang' => trim(
                (string) ($_GET['so_don_hang'] ?? '')
            ),
            'khach_hang_id' => $_GET['khach_hang_id'] ?? '',
            'loai_thanh_toan' => $_GET['loai_thanh_toan'] ?? '',
            'tu_ngay' => $_GET['tu_ngay'] ?? '',
            'den_ngay' => $_GET['den_ngay'] ?? '',
        ];

        $result = [
            'orders' => [],
            'total_records' => 0,
            'total_pages' => 1,
            'current_page' => 1,
            'per_page' => 10,
        ];

        $customers = [];
        $loadError = null;

        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) ?: 1;

        try {
            $model = new SalesOrderSearch();

            // Chỉ tải danh sách khách hàng cho bộ lọc.
            $customers = $model->getCustomers();

            // Chỉ tìm kiếm khi người dùng nhấn nút.
            if ($hasSearched) {
                $result = $model->searchOrders(
                    $filters,
                    $page,
                    10
                );
            }

        } catch (Throwable $exception) {
            error_log(
                'SalesOrderSearchController::index - '
                . $exception->getMessage()
            );

            $loadError = 'Không thể tải dữ liệu. Vui lòng kiểm tra database.';
        }

        $this->view('sales/search-order.php', [
            'pageTitle' => 'Tìm kiếm đơn hàng',
            'filters' => $filters,
            'result' => $result,
            'customers' => $customers,
            'loadError' => $loadError,
            'hasSearched' => $hasSearched,
        ]);
    }
}
