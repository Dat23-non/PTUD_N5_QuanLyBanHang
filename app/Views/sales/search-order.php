<?php
declare(strict_types=1);

// Du lieu do Controller truyen vao.
$filters = is_array($filters ?? null) ? $filters : [];
$result = is_array($result ?? null) ? $result : [];
$customers = is_array($customers ?? null) ? $customers : [];
$loadError = $loadError ?? null;

$orders = is_array($result['orders'] ?? null)
    ? $result['orders']
    : [];

$totalRecords = (int) ($result['total_records'] ?? 0);
$totalPages = (int) ($result['total_pages'] ?? 1);
$currentPage = (int) ($result['current_page'] ?? 1);

$escape = static fn($value): string =>
    htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$money = static fn($value): string =>
    number_format((float) ($value ?? 0), 0, ',', '.');

// Dinh dang ngay hien thi.
$formatDate = static function ($value): string {
    if (empty($value)) {
        return '--';
    }

    try {
        return (new DateTime((string) $value))->format('d/m/Y H:i');
    } catch (Throwable) {
        return (string) $value;
    }
};

// Hien thi trang thai bang nhan mau.
$statusInfo = static function ($status): array {
    $statuses = [
        'CHO_DUYET' => ['Chờ duyệt', 'pending'],
        'DA_DUYET' => ['Đã duyệt', 'approved'],
        'HOAN_THANH' => ['Hoàn thành', 'completed'],
        'DA_HUY' => ['Đã hủy', 'cancelled'],
        'TU_CHOI' => ['Từ chối', 'cancelled'],
    ];

    $status = (string) ($status ?? '');

    return $statuses[$status] ?? [$status ?: 'Chưa xác định', 'default'];
};

$baseUrl = 'index.php?page=sales-order-search';

$queryFilters = array_filter(
    $filters,
    static fn($value): bool =>
        is_scalar($value) && (string) $value !== ''
);

?>

<section class="search-order-page">

    <!-- TIEU DE -->
    <div class="search-order-breadcrumb">
        <span>Quản lý đơn hàng</span>
        <span class="breadcrumb-separator">/</span>
        <strong>Tìm kiếm đơn hàng</strong>
    </div>

    <div class="search-order-heading">
        <div>
            <div class="search-order-heading-icon">⌕</div>
            <div>
                <h2 class="search-order-title">Tìm kiếm đơn hàng</h2>
                <p class="search-order-subtitle">
                    Tra cứu và lọc danh sách đơn hàng bán trong hệ thống.
                </p>
            </div>
        </div>
    </div>

    <?php if ($loadError): ?>
        <div class="search-order-error">
            <?= $escape($loadError) ?>
        </div>
    <?php endif; ?>

    <!-- BO LOC -->
    <form method="GET" action="index.php"
          class="search-order-filter">

        <input type="hidden" name="page"
               value="sales-order-search">

        <div class="filter-heading">
            <div>
                <span class="filter-icon">☷</span>
                <strong>Bộ lọc tìm kiếm</strong>
            </div>
            <span class="filter-description">
                Nhập thông tin để tìm đơn hàng
            </span>
        </div>

        <div class="search-order-fields">

            <div class="search-order-field">
                <label for="so_don_hang">Số đơn hàng</label>
                <input
                    id="so_don_hang"
                    type="text"
                    name="so_don_hang"
                    placeholder="Nhập số đơn hàng..."
                    value="<?= $escape($filters['so_don_hang'] ?? '') ?>"
                >
            </div>

            <div class="search-order-field">
                <label for="khach_hang_id">Khách hàng</label>
                <select id="khach_hang_id" name="khach_hang_id">
                    <option value="">Tất cả khách hàng</option>

                    <?php foreach ($customers as $customer): ?>
                        <option
                            value="<?= (int) ($customer['khach_hang_id'] ?? 0) ?>"
                            <?= (string) ($filters['khach_hang_id'] ?? '')
                                === (string) ($customer['khach_hang_id'] ?? '')
                                ? 'selected' : '' ?>
                        >
                            <?= $escape($customer['ten_khach_hang'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="search-order-field">
                <label for="loai_thanh_toan">Loại thanh toán</label>
                <select id="loai_thanh_toan" name="loai_thanh_toan">
                    <option value="">Tất cả phương thức</option>

                    <option value="THU_NGAY"
                        <?= ($filters['loai_thanh_toan'] ?? '') === 'THU_NGAY'
                            ? 'selected' : '' ?>>
                        Thu ngay
                    </option>

                    <option value="CONG_NO"
                        <?= ($filters['loai_thanh_toan'] ?? '') === 'CONG_NO'
                            ? 'selected' : '' ?>>
                        Công nợ
                    </option>
                </select>
            </div>

            <div class="search-order-field">
                <label for="tu_ngay">Từ ngày</label>
                <input
                    id="tu_ngay"
                    type="date"
                    name="tu_ngay"
                    value="<?= $escape($filters['tu_ngay'] ?? '') ?>"
                >
            </div>

            <div class="search-order-field">
                <label for="den_ngay">Đến ngày</label>
                <input
                    id="den_ngay"
                    type="date"
                    name="den_ngay"
                    value="<?= $escape($filters['den_ngay'] ?? '') ?>"
                >
            </div>

            <div class="search-order-actions">
                <button type="submit" name="search" value="1" class="search-order-btn">
                    <span>⌕</span> Tìm kiếm
                </button>

                <a href="<?= $escape($baseUrl) ?>"
                   class="search-order-reset">
                    ↺ Xóa lọc
                </a>
            </div>

        </div>
    </form>

    <!-- KET QUA -->
    <?php if (!empty($hasSearched)): ?>

    <div class="search-order-result">

        <div class="search-order-result-heading">
            <div>
                <h3>Danh sách đơn hàng</h3>
                <p>Thông tin các đơn hàng được tìm thấy</p>
            </div>

            <div class="search-order-count">
                <span class="count-icon">▤</span>
                <div>
                    <strong><?= $totalRecords ?></strong>
                    <small>Đơn hàng</small>
                </div>
            </div>
        </div>

        <div class="search-order-table-wrapper">
            <table class="search-order-table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Số đơn hàng</th>
                        <th>Ngày lập</th>
                        <th>Khách hàng</th>
                        <th>Loại thanh toán</th>
                        <th>Tổng tiền dự kiến</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="search-order-empty">
                                <div class="empty-icon">⌕</div>
                                <strong>Không tìm thấy đơn hàng</strong>
                                <p>Vui lòng thay đổi điều kiện tìm kiếm.</p>
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($orders as $index => $order): ?>
                            <?php
                                [$statusLabel, $statusClass] =
                                    $statusInfo($order['trang_thai'] ?? '');
                            ?>

                            <tr>
                                <td class="order-index">
                                    <?= (($currentPage - 1) * 10) + $index + 1 ?>
                                </td>

                                <td class="order-code">
                                    <?= $escape($order['so_don_hang'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $escape($formatDate($order['ngay_lap'] ?? '')) ?>
                                </td>

                                <td class="order-customer">
                                    <?= $escape($order['ten_khach_hang'] ?? '') ?>
                                </td>

                                <td>
                                    <?php if (($order['loai_thanh_toan'] ?? '') === 'CONG_NO'): ?>
                                        <span class="payment-badge debt">
                                            Công nợ
                                        </span>
                                    <?php else: ?>
                                        <span class="payment-badge cash">
                                            Thu ngay
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="order-money">
                                    <?= $money($order['tong_tien_du_kien'] ?? 0) ?>
                                    <span>đ</span>
                                </td>

                                <td>
                                    <span class="status-badge <?= $escape($statusClass) ?>">
                                        <?= $escape($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="search-order-footer">
            <p>
                Dữ liệu được truy xuất trực tiếp từ cơ sở dữ liệu.
            </p>

            <!-- PHAN TRANG -->
            <?php if ($totalPages > 1): ?>

                <div class="search-order-pagination">

                    <?php if ($currentPage > 1): ?>
                        <a href="<?= $escape($baseUrl . '&' . http_build_query(array_merge($queryFilters, ['page' => $currentPage - 1]))) ?>">
                            ‹ Trước
                        </a>
                    <?php else: ?>
                        <span class="disabled">‹ Trước</span>
                    <?php endif; ?>

                    <span class="pagination-current">
                        Trang <?= $currentPage ?> / <?= $totalPages ?>
                    </span>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= $escape($baseUrl . '&' . http_build_query(array_merge($queryFilters, ['page' => $currentPage + 1]))) ?>">
                            Sau ›
                        </a>
                    <?php else: ?>
                        <span class="disabled">Sau ›</span>
                    <?php endif; ?>

                </div>

            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

</section>

<style>
.search-order-page {
    padding: 18px 28px 30px;
    color: #263244;
    font-family: inherit;
}

.search-order-breadcrumb {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #8a94a3;
    font-size: 13px;
    margin-bottom: 25px;
}

.search-order-breadcrumb strong {
    color: #263244;
    font-weight: 600;
}

.breadcrumb-separator {
    color: #b6bec9;
}

.search-order-heading {
    margin-bottom: 22px;
}

.search-order-heading > div {
    display: flex;
    align-items: center;
    gap: 13px;
}

.search-order-heading-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e8efff;
    color: #2864dc;
    font-size: 27px;
    border-radius: 10px;
}

.search-order-title {
    font-size: 21px;
    font-weight: 750;
    margin: 0 0 5px;
    color: #202b40;
    text-transform: uppercase;
}

.search-order-subtitle {
    color: #8490a0;
    font-size: 13px;
    margin: 0;
}

/* BO LOC */

.search-order-filter {
    background: #fff;
    border: 1px solid #e0e5ec;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(31, 45, 70, .04);
}

.filter-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 19px;
}

.filter-heading > div {
    display: flex;
    align-items: center;
    gap: 9px;
}

.filter-heading strong {
    font-size: 15px;
    color: #263244;
}

.filter-icon {
    color: #2864dc;
    font-size: 20px;
}

.filter-description {
    font-size: 12px;
    color: #939cab;
}

.search-order-fields {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px 18px;
    align-items: end;
}

.search-order-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.search-order-field label {
    font-size: 13px;
    font-weight: 650;
    color: #344054;
}

.search-order-field input,
.search-order-field select {
    width: 100%;
    height: 40px;
    padding: 8px 11px;
    border: 1px solid #d5dce5;
    border-radius: 6px;
    background: #fff;
    color: #344054;
    font-family: inherit;
    font-size: 13px;
    box-sizing: border-box;
    transition: border-color .2s, box-shadow .2s;
}

.search-order-field input:focus,
.search-order-field select:focus {
    outline: none;
    border-color: #3975e8;
    box-shadow: 0 0 0 3px rgba(57, 117, 232, .12);
}

.search-order-actions {
    display: flex;
    gap: 9px;
    align-items: center;
}

.search-order-btn,
.search-order-reset {
    height: 40px;
    padding: 0 17px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    text-decoration: none;
    white-space: nowrap;
    transition: all .2s;
}

.search-order-btn {
    background: #2864dc;
    border: 1px solid #2864dc;
    color: white;
}

.search-order-btn:hover {
    background: #1d50b8;
    box-shadow: 0 3px 8px rgba(40, 100, 220, .2);
}

.search-order-reset {
    background: white;
    border: 1px solid #d5dce5;
    color: #475467;
}

.search-order-reset:hover {
    background: #f4f6f9;
    border-color: #aab4c2;
}

/* KET QUA */

.search-order-result {
    background: #fff;
    border: 1px solid #e0e5ec;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 3px 12px rgba(31, 45, 70, .04);
}

.search-order-result-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.search-order-result-heading h3 {
    font-size: 16px;
    color: #202b40;
    margin: 0 0 5px;
}

.search-order-result-heading p {
    font-size: 12px;
    color: #939cab;
    margin: 0;
}

.search-order-count {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #edf3ff;
    border: 1px solid #dce7ff;
    border-radius: 8px;
    padding: 9px 14px;
}

.count-icon {
    font-size: 23px;
    color: #2864dc;
}

.search-order-count strong {
    display: block;
    font-size: 17px;
    color: #245ac5;
}

.search-order-count small {
    font-size: 11px;
    color: #7185a7;
}

/* BANG DU LIEU */

.search-order-table-wrapper {
    overflow-x: auto;
    border: 1px solid #e0e5ec;
    border-radius: 7px;
}

.search-order-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    white-space: nowrap;
}

.search-order-table th {
    background: #202b40;
    color: #fff;
    padding: 13px 11px;
    font-weight: 650;
    text-align: center;
}

.search-order-table td {
    border-bottom: 1px solid #e9edf2;
    padding: 13px 11px;
    text-align: center;
    color: #475467;
}

.search-order-table tbody tr {
    transition: background .18s;
}

.search-order-table tbody tr:nth-child(even) {
    background: #f8faff;
}

.search-order-table tbody tr:hover {
    background: #edf3ff;
}

.search-order-table tbody tr:last-child td {
    border-bottom: none;
}

.order-index {
    color: #98a2b3 !important;
}

.order-code {
    color: #2864dc !important;
    font-weight: 650;
}

.order-customer {
    font-weight: 550;
    color: #344054 !important;
}

.order-money {
    font-weight: 700;
    color: #263244 !important;
    text-align: right !important;
}

.order-money span {
    color: #8490a0;
    font-weight: 400;
    font-size: 11px;
}

/* NHAN */

.payment-badge,
.status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 650;
}

.payment-badge.cash {
    background: #e7f7ed;
    color: #21834b;
}

.payment-badge.debt {
    background: #fff4df;
    color: #a66b0a;
}

.status-badge.pending {
    background: #fff3dc;
    color: #a66b0a;
}

.status-badge.approved {
    background: #e8efff;
    color: #2864dc;
}

.status-badge.completed {
    background: #e4f6eb;
    color: #21834b;
}

.status-badge.cancelled {
    background: #feecec;
    color: #c33d3d;
}

.status-badge.default {
    background: #eef0f3;
    color: #596579;
}

/* KHONG CO DU LIEU */

.search-order-empty {
    padding: 40px 15px !important;
    text-align: center;
    color: #8490a0;
    white-space: normal;
}

.empty-icon {
    font-size: 32px;
    color: #aab5c5;
    margin-bottom: 8px;
}

.search-order-empty strong {
    display: block;
    font-size: 14px;
    color: #475467;
}

.search-order-empty p {
    font-size: 12px;
    margin: 6px 0 0;
}

/* CHAN TRANG */

.search-order-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 17px;
}

.search-order-footer > p {
    color: #98a2b3;
    font-size: 12px;
    margin: 0;
}

.search-order-pagination {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 12px;
}

.search-order-pagination a,
.search-order-pagination span.disabled {
    padding: 8px 13px;
    border: 1px solid #d5dce5;
    border-radius: 6px;
    text-decoration: none;
    color: #475467;
    background: white;
}

.search-order-pagination a:hover {
    background: #edf3ff;
    color: #2864dc;
    border-color: #b9ceff;
}

.search-order-pagination .disabled {
    opacity: .45;
}

.pagination-current {
    color: #475467;
    font-weight: 600;
}

.search-order-error {
    padding: 12px 15px;
    margin-bottom: 17px;
    background: #fff0f0;
    color: #b42318;
    border: 1px solid #efb3b3;
    border-radius: 7px;
    font-size: 13px;
}

/* RESPONSIVE */

@media (max-width: 1000px) {
    .search-order-fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .search-order-page {
        padding: 14px;
    }

    .search-order-filter,
    .search-order-result {
        padding: 14px;
    }

    .search-order-fields {
        grid-template-columns: 1fr;
    }

    .filter-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 6px;
    }

    .search-order-actions {
        flex-wrap: wrap;
    }

    .search-order-result-heading {
        align-items: flex-start;
        gap: 10px;
    }

    .search-order-footer {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
