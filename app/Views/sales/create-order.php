<?php

declare(strict_types=1);

/*
 * UC-NVBH06 - Lap don hang ban
 *
 * View chi hien thi du lieu duoc Controller truyen vao.
 * Khong truy van CSDL truc tiep trong file nay.
 * Phan tinh tien JavaScript chi la xem truoc; may chu phai tinh lai
 * va kiem tra ton kho, cong no truoc khi luu don hang that.
 */

$customers = is_array($customers ?? null) ? $customers : [];
$warehouses = is_array($warehouses ?? null) ? $warehouses : [];
$products = is_array($products ?? null) ? $products : [];
$loadError = is_string($loadError ?? null) ? $loadError : null;
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$flashMessage = is_array($flashMessage ?? null) ? $flashMessage : null;

$selectedWarehouseId = isset($selectedWarehouseId)
    ? (int) $selectedWarehouseId
    : null;

$salesEscape = static fn(mixed $value): string =>
    htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$salesFormatMoney = static fn(mixed $value): string =>
    number_format((float) ($value ?? 0), 0, ',', '.');

$salesFormatQuantity = static function (mixed $value): string {
    $formatted = number_format((float) ($value ?? 0), 3, ',', '.');

    return rtrim(rtrim($formatted, '0'), ',');
};

$selectedWarehouseName = 'Chưa xác định';

foreach ($warehouses as $warehouse) {
    if (
        (int) ($warehouse['kho_id'] ?? 0)
        === $selectedWarehouseId
    ) {
        $selectedWarehouseName = (string) $warehouse['ten_kho'];
        break;
    }
}
?>

<style>
    .sales-order-page {
        max-width: 1250px;
    }

    .sales-order-page .sales-steps {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 9px;
        padding: 0;
        margin: 0 0 20px;
        list-style: none;
    }

    .sales-order-page .sales-steps li {
        margin: 0;
        padding: 9px 5px;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #f1f5f9;
        color: #64748b;
        text-align: center;
        font-size: 12px;
    }

    .sales-order-page .sales-steps .active {
        border-color: #2864ed;
        background: #2864ed;
        color: #fff;
    }

    .sales-order-page .customer-panel {
        padding: 14px;
        border: 1px solid #6b98ff;
        background: #dceaff;
        box-shadow: none;
    }

    .sales-order-page .section-kicker {
        margin-bottom: 9px;
        color: #2864ed;
        font-size: 12px;
        font-weight: 700;
    }

    .sales-order-page .customer-grid {
        display: grid;
        grid-template-columns: minmax(240px, 2.2fr)
            repeat(3, minmax(100px, 1fr));
        align-items: center;
        gap: 16px;
    }

    .sales-order-page .customer-grid label,
    .sales-order-page .customer-grid .info-label {
        display: block;
        margin: 0 0 4px;
        color: #64748b;
        font-size: 12px;
        font-weight: 400;
    }

    .sales-order-page .customer-grid strong {
        font-size: 13px;
        font-weight: 500;
    }

    .sales-order-page .customer-grid select {
        min-height: 36px;
        padding: 6px 9px;
        background: #fff;
    }
    .sales-order-page .customer-picker { margin: 8px 0 12px; }
    .sales-order-page .customer-picker-panel { display:none; margin-top:10px; padding:12px; border:1px solid #cbd5e1; border-radius:7px; background:#f8fafc; }
    .sales-order-page .customer-picker-panel.open { display:block; }
    .sales-order-page .customer-search { width:100%; min-height:40px; padding:8px 11px; border:1px solid #94a3b8; border-radius:6px; background:#fff; }
    .sales-order-page .customer-search-results { display:grid; gap:7px; max-height:250px; overflow:auto; margin-top:9px; }
    .sales-order-page .customer-result { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; color:#1e293b; text-align:left; cursor:pointer; }
    .sales-order-page .customer-result:hover { border-color:#2864ed; background:#eff6ff; }
    .sales-order-page .customer-result small { display:block; color:#64748b; }
    .sales-order-page .customer-selected { margin-top:8px; padding:9px 11px; border-radius:6px; background:#dcfce7; color:#166534; }
    .sales-order-page .customer-picker-empty { padding:10px; text-align:center; color:#64748b; }
    .sales-order-page .customer-mode-options { display:flex; flex-wrap:wrap; gap:10px; margin:10px 0 14px; }
    .sales-order-page .customer-mode-card { display:flex; align-items:center; gap:8px; padding:11px 14px; border:1px solid #cbd5e1; border-radius:7px; background:#fff; cursor:pointer; }
    .sales-order-page .customer-mode-card:has(input:checked) { border-color:#2864ed; background:#eff6ff; color:#1d4ed8; }
    .sales-order-page .customer-mode-card input { margin:0; }
    .sales-order-page .customer-mode-panel { display:none; padding:12px; border:1px solid #cbd5e1; border-radius:7px; background:#f8fafc; }
    .sales-order-page .customer-mode-panel.active { display:block; }
    .sales-order-page .new-customer-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .sales-order-page .new-customer-grid label { display:block; margin-bottom:5px; font-size:13px; font-weight:600; }
    .sales-order-page .new-customer-grid input, .sales-order-page .new-customer-grid textarea { width:100%; min-height:38px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:5px; background:#fff; }
    .sales-order-page .new-customer-grid .full-width { grid-column:1/-1; }
    .sales-order-page .customer-backend-note { margin-top:10px; padding:9px 11px; background:#fff7ed; border:1px solid #fdba74; border-radius:6px; color:#9a3412; font-size:12px; }
    @media(max-width:700px){ .sales-order-page .new-customer-grid { grid-template-columns:1fr; } .sales-order-page .new-customer-grid .full-width { grid-column:auto; } }

    .sales-order-page .section-heading {
        margin: 20px 0 8px;
        font-size: 14px;
        font-weight: 700;
    }

    .sales-order-page .table-wrap {
        overflow-x: auto;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
    }

    .sales-order-page .sales-table {
        min-width: 900px;
        font-size: 12px;
    }

    .sales-order-page .sales-table th {
        padding: 8px 7px;
        background: #1e293b;
        color: #fff;
        text-transform: none;
        white-space: nowrap;
    }

    .sales-order-page .sales-table td {
        padding: 7px;
        border: 1px solid #cbd5e1;
        text-align: center;
        vertical-align: middle;
    }

    .sales-order-page .sales-table .text-left {
        text-align: left;
    }

    .sales-order-page .sales-table input {
        width: 78px;
        min-width: 65px;
        min-height: 32px;
        padding: 4px 6px;
    }

    .sales-order-page .sales-table .stock-warning {
        background: #fee2e2;
    }

    .sales-order-page .line-total {
        white-space: nowrap;
        font-weight: 600;
    }

    .sales-order-page .stock-notice {
        margin-top: 7px;
        padding: 9px 11px;
        border: 1px solid #f59e0b;
        border-radius: 6px;
        background: #fff4ce;
        color: #92400e;
        font-size: 12px;
    }

    .sales-order-page .button-outline {
        margin-top: 8px;
        border: 1px solid #2864ed;
        background: #fff;
        color: #2864ed;
    }

    .sales-order-page .order-bottom {
        display: grid;
        grid-template-columns: minmax(280px, 1fr)
            minmax(280px, 1fr);
        gap: 14px;
        margin-top: 14px;
    }

    .sales-order-page .payment-panel,
    .sales-order-page .total-panel {
        padding: 12px;
        border: 1px solid #b6c4d8;
        border-radius: 5px;
    }

    .sales-order-page .payment-title {
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .sales-order-page .payment-option {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 8px 0;
        font-size: 13px;
    }

    .sales-order-page .payment-option input {
        width: 14px;
        min-height: auto;
        height: 14px;
        margin: 0;
    }

    .sales-order-page .payment-amount {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
    }

    .sales-order-page .payment-amount input {
        width: 160px;
        min-height: 32px;
        padding: 5px 8px;
    }

    .sales-order-page .payment-amount span {
        color: #64748b;
        font-size: 12px;
    }

    .sales-order-page .total-panel {
        border-color: #6b98ff;
        background: #dceaff;
    }

    .sales-order-page .total-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin: 0 0 7px;
        font-size: 13px;
    }

    .sales-order-page .total-row:last-child {
        margin-bottom: 0;
    }

    .sales-order-page .total-amount {
        color: #2864ed;
        font-size: 15px;
        font-weight: 700;
    }

    .sales-order-page .debt-amount {
        color: #dc2626;
        font-size: 15px;
        font-weight: 700;
    }

    .sales-order-page .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 14px;
    }

    .sales-order-page .cancel-button {
        min-width: 100px;
        border: 1px solid #94a3b8;
        background: #fff;
        color: #334155;
    }

    .sales-order-page .create-button {
        min-width: 175px;
    }

    .sales-order-page .small-note {
        margin-top: 10px;
        color: #64748b;
        font-size: 12px;
    }

    .sales-order-page .empty-row {
        padding: 24px 12px;
        color: #64748b;
        text-align: center;
    }

    .sales-order-page .validation-error {
        color: #b91c1c;
        font-weight: 700;
    }

    .sales-order-page .product-picker {
        display: none;
        margin: 12px 0 16px;
        padding: 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #f8fafc;
    }

    .sales-order-page .product-picker.open { display: block; }
    .sales-order-page .picker-search-label { display:block; margin-bottom:6px; font-weight:600; }
    .sales-order-page .picker-search { width:100%; min-height:42px; padding:8px 12px; border:1px solid #94a3b8; border-radius:6px; }
    .sales-order-page .picker-help { margin:6px 0 10px; color:#64748b; font-size:12px; }
    .sales-order-page .picker-results { display:grid; gap:7px; max-height:280px; overflow:auto; }
    .sales-order-page .picker-result { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; color:#1e293b; text-align:left; cursor:pointer; }
    .sales-order-page .picker-result:hover { border-color:#2864ed; background:#eff6ff; }
    .sales-order-page .picker-result small { display:block; color:#64748b; }
    .sales-order-page .picker-empty { padding:12px; color:#64748b; text-align:center; }
    .sales-order-page .selected-count { margin:12px 0; padding:9px 11px; background:#dcfce7; color:#166534; border-radius:6px; font-size:13px; }
    .sales-order-page .remove-product { padding:5px 9px; border:1px solid #ef4444; border-radius:5px; color:#b91c1c; background:#fff; cursor:pointer; }
    .sales-order-page .sales-table .remove-cell { min-width:75px; }

    @media (max-width: 800px) {
        .sales-order-page .sales-steps {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .sales-order-page .customer-grid,
        .sales-order-page .order-bottom {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="page-header">
    <div>
        <p class="eyebrow">SALES</p>
        <h1>Lập đơn hàng bán</h1>
        <p class="page-description">
            Lập đơn hàng theo yêu cầu của khách hàng.
        </p>
    </div>
</section>

<div class="sales-order-page">

    <?php if ($loadError !== null): ?>
        <div class="notice notice-info" role="alert">
            <?= $salesEscape($loadError) ?>
        </div>
    <?php endif; ?>

    <?php if (
        $flashMessage !== null
        && isset($flashMessage['message'])
        && is_string($flashMessage['message'])
    ): ?>
        <div class="notice <?= ($flashMessage['type'] ?? '') === 'success' ? 'notice-success' : 'notice-info' ?>" role="alert">
            <?= $salesEscape($flashMessage['message']) ?>
        </div>
    <?php endif; ?>

    <div class="notice notice-info">
        Kho đang xem:
        <strong><?= $salesEscape($selectedWarehouseName) ?></strong>
    </div>

    <form method="post" action="index.php?page=sales-order-save"
          id="sales-order-form" accept-charset="UTF-8">
        <input type="hidden" name="csrf_token" value="<?= $salesEscape($csrfToken) ?>">
        <input type="hidden" name="warehouse_id" value="<?= (int) ($selectedWarehouseId ?? 0) ?>">

    <ol class="sales-steps" aria-label="Các bước lập đơn hàng">
        <li class="active">1. Chọn khách hàng</li>
        <li class="active">2. Chọn hàng</li>
        <li class="active">3. Tính tiền</li>
        <li>4. Thanh toán</li>
        <li>5. Xác nhận</li>
    </ol>

    <!-- THONG TIN KHACH HANG -->
    <section class="panel customer-panel">
        <div class="section-kicker">KHÁCH HÀNG</div>

        <div class="customer-mode-options" role="radiogroup" aria-label="Cách thêm khách hàng">
            <label class="customer-mode-card">
                <input type="radio" name="customer_type" value="existing" checked>
                <span>1. Khách hàng hiện có</span>
            </label>
            <label class="customer-mode-card">
                <input type="radio" name="customer_type" value="external">
                <span>2. Thêm khách hàng mới</span>
            </label>
        </div>

        <div class="customer-mode-panel active" id="existing-customer-panel">
            <div class="customer-picker">
                <input type="hidden" id="customer_id" name="customer_id" value="">
                <button type="button" class="button button-outline" id="customer-picker-toggle" aria-expanded="false" aria-controls="customer-picker-panel">+ Tìm khách hàng nội bộ</button>
                <div class="customer-selected" id="customer-selected" hidden></div>
                <div class="customer-picker-panel" id="customer-picker-panel" aria-label="Tìm và chọn khách hàng">
                    <label class="picker-search-label" for="customer-search">Tìm theo mã hoặc tên</label>
                    <input type="search" id="customer-search" class="customer-search" autocomplete="off" placeholder="Nhập mã hoặc tên khách hàng...">
                    <p class="picker-help">Bấm vào kết quả để sử dụng khách hàng cho đơn hàng.</p>
                    <div class="customer-search-results" id="customer-search-results" aria-live="polite"></div>
                </div>
                <?php if ($customers === []): ?>
                    <small class="muted">Chưa có khách hàng nội bộ trong dữ liệu.</small>
                <?php endif; ?>
            </div>
        </div>

        <div class="customer-mode-panel" id="new-customer-panel">
            <p class="picker-help">Nhập thông tin khách hàng mới. Các trường có dấu * là bắt buộc.</p>
            <div class="new-customer-grid">
                <div>
                    <label for="new_customer_name">Tên khách hàng *</label>
                    <input id="new_customer_name" name="external_customer[ten_khach_hang]" type="text" maxlength="150" autocomplete="organization" placeholder="Tên khách hàng / doanh nghiệp">
                </div>
                <div>
                    <label for="new_customer_phone">Số điện thoại *</label>
                    <input id="new_customer_phone" name="external_customer[dien_thoai]" type="tel" maxlength="30" autocomplete="tel" placeholder="Số điện thoại liên hệ">
                </div>
                <div>
                    <label for="new_customer_email">Email</label>
                    <input id="new_customer_email" name="external_customer[email]" type="email" maxlength="150" autocomplete="email" placeholder="email@example.com">
                </div>
                <div class="full-width">
                    <label for="new_customer_address">Địa chỉ</label>
                    <textarea id="new_customer_address" name="external_customer[dia_chi]" rows="2" maxlength="500" placeholder="Địa chỉ khách hàng"></textarea>
                </div>
                <div>
                    <label for="new_customer_credit_limit">Hạn mức nợ (VNĐ)</label>
                    <input id="new_customer_credit_limit" name="external_customer[han_muc_no]" type="number" min="0" step="1" value="0">
                </div>
                <div>
                    <label for="new_customer_credit_days">Số ngày nợ</label>
                    <input id="new_customer_credit_days" name="external_customer[so_ngay_no]" type="number" min="0" max="365" step="1" value="0">
                </div>
            </div>
            <div class="customer-backend-note">Thông tin khách hàng mới được gửi đến máy chủ. Máy chủ sẽ tạo khách hàng và đơn hàng trong cùng giao dịch database; nếu tạo đơn thất bại, giao dịch sẽ được hoàn tác.</div>
        </div>

        <div class="customer-grid" style="margin-top:14px">
            <div><span class="info-label">Hạn nợ</span><strong id="customer-credit-days">—</strong></div>
            <div><span class="info-label">Công nợ hiện tại</span><strong id="customer-current-debt">Chưa tính</strong></div>
            <div><span class="info-label">Hạn mức nợ</span><strong id="customer-credit-limit">—</strong></div>
        </div>
    </section>

    <!-- CHI TIET HANG BAN -->
    <h2 class="section-heading">CHI TIẾT HÀNG BÁN</h2>

    <button type="button" class="button button-outline" id="add-product-button" aria-expanded="false" aria-controls="product-picker">
        + Thêm mặt hàng
    </button>

    <section class="product-picker" id="product-picker" aria-label="Tìm và thêm mặt hàng">
        <label class="picker-search-label" for="product-search">Tìm mặt hàng theo mã hoặc tên</label>
        <input type="search" id="product-search" class="picker-search" autocomplete="off" placeholder="Nhập mã hàng hoặc tên hàng...">
        <p class="picker-help">Nhập từ khóa, sau đó bấm vào mặt hàng trong kết quả để thêm vào đơn.</p>
        <div id="product-search-results" class="picker-results" aria-live="polite"></div>
    </section>

    <div class="selected-count" id="selected-product-count">Đã chọn: 0 mặt hàng</div>

    <div class="table-wrap">
        <table class="sales-table">
            <thead>
                <tr>
                    <th>STT</th><th>Mã hàng</th><th>Tên hàng</th><th>Tồn khả dụng</th>
                    <th>SL bán</th><th>Đơn giá</th><th>CK%</th><th>Thuế</th><th>Thành tiền</th><th>Bỏ chọn</th>
                </tr>
            </thead>
            <tbody id="sales-order-items">
                <?php if ($products === []): ?>
                    <tr><td colspan="10" class="empty-row">Chưa có hàng hóa tại kho này.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $index => $product): ?>
                        <?php
                        $productId = (int) ($product['hang_hoa_id'] ?? 0);
                        $productCode = (string) ($product['ma_hang'] ?? '');
                        $productName = (string) ($product['ten_hang'] ?? '');
                        $availableStock = (float) ($product['so_luong_kha_dung'] ?? 0);
                        $unitPrice = (float) ($product['gia_le'] ?? 0);
                        $taxRate = (float) ($product['thue_suat'] ?? 0);
                        ?>
                        <tr data-product-row data-selected="false" hidden
                            data-product-id="<?= $productId ?>"
                            data-code="<?= $salesEscape($productCode) ?>"
                            data-name="<?= $salesEscape($productName) ?>"
                            data-stock="<?= $salesEscape($availableStock) ?>"
                            data-price="<?= $salesEscape($unitPrice) ?>"
                            data-tax-rate="<?= $salesEscape($taxRate) ?>">
                            <td class="js-row-number">—</td>
                            <td><?= $salesEscape($productCode) ?></td>
                            <td class="text-left">
                                <?= $salesEscape($productName) ?>
                                <?php if (!empty($product['don_vi_nho'])): ?>
                                    <div class="muted">ĐVT: <?= $salesEscape($product['don_vi_nho']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $salesFormatQuantity($availableStock) ?></td>
                            <td><input type="number" class="js-quantity" name="items[<?= $productId ?>][so_luong]" min="0" max="<?= $salesEscape($availableStock) ?>" step="0.001" value="0" aria-label="Số lượng bán"></td>
                            <td><?= $salesFormatMoney($unitPrice) ?></td>
                            <td><input type="number" class="js-discount" name="items[<?= $productId ?>][chiet_khau_phan_tram]" min="0" max="100" step="0.01" value="0" aria-label="Chiết khấu phần trăm"></td>
                            <td><?= number_format($taxRate * 100, 2, ',', '.') ?>%</td>
                            <td><span class="line-total">—</span><div class="validation-error js-row-error" hidden></div></td>
                            <td class="remove-cell"><button type="button" class="remove-product js-remove-product" aria-label="Bỏ chọn <?= $salesEscape($productName) ?>">Bỏ chọn</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="stock-notice" id="stock-notice" role="alert" hidden>
        Số lượng yêu cầu vượt tồn khả dụng tại kho. Vui lòng điều chỉnh.
    </div>

    <!-- THANH TOAN VA TONG TIEN -->
    <div class="order-bottom">
        <section class="payment-panel">
            <div class="payment-title">
                PHƯƠNG THỨC THANH TOÁN
            </div>

            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="full"
                >
                Thanh toán toàn bộ
            </label>

            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="partial"
                    checked
                >
                Thanh toán một phần
            </label>

            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="debt"
                >
                Bán nợ hoàn toàn
            </label>

            <div class="payment-amount">
                <label for="receipt_method">Hình thức nhận tiền</label>
                <select id="receipt_method" name="receipt_method">
                    <option value="TIEN_MAT">Tiền mặt</option>
                    <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                    <option value="KHAC">Khác</option>
                </select>
            </div>

            <div class="payment-amount">
                <input
                    type="number"
                    id="payment_amount"
                    name="payment_amount"
                    min="0"
                    step="1"
                    value="0"
                    aria-label="Số tiền khách thanh toán"
                >
                <span>đ thanh toán</span>
            </div>

            <div
                id="payment-warning"
                class="validation-error"
                role="alert"
                hidden
            >
                Số tiền thanh toán không được vượt tổng tiền đơn hàng.
            </div>

            <p class="small-note">
                Công nợ hiện tại và hạn mức nợ phải được kiểm tra
                lại ở phía máy chủ trước khi xác nhận đơn hàng.
            </p>
        </section>

        <section class="total-panel">
            <div class="total-row">
                <span>Tiền hàng:</span>
                <span id="total-goods">0 đ</span>
            </div>

            <div class="total-row">
                <span>Chiết khấu:</span>
                <span id="total-discount">0 đ</span>
            </div>

            <div class="total-row">
                <span>Tiền thuế:</span>
                <span id="total-tax">0 đ</span>
            </div>

            <div class="total-row">
                <span>TỔNG TIỀN:</span>
                <strong class="total-amount" id="grand-total">
                    0 đ
                </strong>
            </div>

            <div class="total-row">
                <span>Còn phải thu của đơn này:</span>
                <strong class="debt-amount" id="order-balance">
                    0 đ
                </strong>
            </div>
        </section>
    </div>

    <div class="actions">
        <button
            type="button"
            class="button cancel-button"
            id="cancel-order-button"
        >
            HỦY
        </button>

        <button
            type="submit"
            class="button button-primary create-button"
            id="create-order-button"
        >
            LẬP ĐƠN HÀNG
        </button>
    </div>

    <p class="small-note">
        Tổng tiền trên màn hình chỉ là giá trị xem trước ở trình duyệt.
        Máy chủ sẽ tự tính lại giá, thuế, chiết khấu, tồn kho và công nợ
        trước khi ghi đơn hàng vào CSDL.
    </p>
    </form>
</div>

<script>
(() => {
    'use strict';

    const customerSelect = document.getElementById('customer_id');
    const customerData = <?= json_encode(array_values(array_map(static fn(array $customer): array => [
        'id' => (int) ($customer['khach_hang_id'] ?? 0),
        'code' => (string) ($customer['ma_khach_hang'] ?? ''),
        'name' => (string) ($customer['ten_khach_hang'] ?? ''),
        'creditLimit' => (float) ($customer['han_muc_no'] ?? 0),
        'creditDays' => (int) ($customer['so_ngay_no'] ?? 0),
    ], $customers)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const customerPickerPanel = document.getElementById('customer-picker-panel');
    const customerPickerToggle = document.getElementById('customer-picker-toggle');
    const customerSearch = document.getElementById('customer-search');
    const customerResults = document.getElementById('customer-search-results');
    const customerSelected = document.getElementById('customer-selected');
    let selectedCustomer = null;
    const customerModeInputs = document.querySelectorAll('input[name="customer_type"]');
    const existingCustomerPanel = document.getElementById('existing-customer-panel');
    const newCustomerPanel = document.getElementById('new-customer-panel');
    const newCustomerName = document.getElementById('new_customer_name');
    const newCustomerPhone = document.getElementById('new_customer_phone');
    const newCustomerCreditLimit = document.getElementById('new_customer_credit_limit');
    const newCustomerCreditDays = document.getElementById('new_customer_credit_days');
    let customerMode = 'existing';

    const creditDays = document.getElementById(
        'customer-credit-days'
    );

    const currentDebt = document.getElementById(
        'customer-current-debt'
    );

    const creditLimit = document.getElementById(
        'customer-credit-limit'
    );

    const paymentInput = document.getElementById('payment_amount');

    const paymentWarning = document.getElementById(
        'payment-warning'
    );

    const stockNotice = document.getElementById('stock-notice');

    const formatMoney = (value) => {
        return new Intl.NumberFormat('vi-VN', {
            maximumFractionDigits: 0
        }).format(Math.round(value)) + ' đ';
    };

    function updateCustomerInfo() {
        if (customerMode === 'external') {
            const name = newCustomerName.value.trim();
            creditDays.textContent = `${Number(newCustomerCreditDays.value || 0)} ngày`;
            currentDebt.textContent = 'Khách hàng mới';
            creditLimit.textContent = formatMoney(Number(newCustomerCreditLimit.value || 0));
            customerSelected.hidden = !name;
            customerSelected.textContent = name ? `Khách hàng mới đang nhập: ${name}` : 'Đang nhập khách hàng mới';
            customerPickerToggle.textContent = '+ Tìm khách hàng nội bộ';
            return;
        }
        if (!selectedCustomer) {
            creditDays.textContent = '—';
            currentDebt.textContent = 'Chưa tính';
            creditLimit.textContent = '—';
            customerSelected.hidden = true;
            customerSelected.textContent = 'Chưa chọn khách hàng.';
            customerPickerToggle.textContent = '+ Chọn khách hàng';
            return;
        }
        creditDays.textContent = Number(selectedCustomer.creditDays || 0) + ' ngày';
        currentDebt.textContent = 'Chưa tính';
        creditLimit.textContent = formatMoney(Number(selectedCustomer.creditLimit || 0));
        customerSelected.hidden = false;
        customerSelected.textContent = `Đã chọn: ${selectedCustomer.name} (${selectedCustomer.code})`;
        customerPickerToggle.textContent = '↻ Đổi khách hàng';
    }

    function renderCustomerResults() {
        const keyword = customerSearch.value.trim().toLocaleLowerCase('vi');
        const candidates = customerData.filter(customer => {
            if (selectedCustomer && Number(selectedCustomer.id) === Number(customer.id)) return false;
            const haystack = `${customer.code} ${customer.name}`.toLocaleLowerCase('vi');
            return !keyword || haystack.includes(keyword);
        }).slice(0, 100);
        customerResults.replaceChildren();
        if (!candidates.length) {
            const empty = document.createElement('div');
            empty.className = 'customer-picker-empty';
            empty.textContent = customerData.length ? 'Không tìm thấy khách hàng phù hợp.' : 'Chưa có khách hàng để chọn.';
            customerResults.appendChild(empty);
            return;
        }
        candidates.forEach(customer => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'customer-result';
            const label = document.createElement('span');
            label.textContent = `${customer.code} — ${customer.name}`;
            const detail = document.createElement('small');
            detail.textContent = `Hạn mức nợ: ${formatMoney(customer.creditLimit)} | Hạn nợ: ${customer.creditDays} ngày`;
            label.appendChild(detail);
            const action = document.createElement('strong');
            action.textContent = 'Chọn';
            button.append(label, action);
            button.addEventListener('click', () => {
                selectedCustomer = customer;
                customerSelect.value = String(customer.id);
                customerPickerPanel.classList.remove('open');
                customerPickerToggle.setAttribute('aria-expanded', 'false');
                updateCustomerInfo();
                renderCustomerResults();
            });
            customerResults.appendChild(button);
        });
    }

    customerPickerToggle.addEventListener('click', () => {
        const isOpen = customerPickerPanel.classList.toggle('open');
        customerPickerToggle.setAttribute('aria-expanded', String(isOpen));
        if (isOpen) {
            renderCustomerResults();
            customerSearch.focus();
        }
    });
    customerSearch.addEventListener('input', renderCustomerResults);
    customerModeInputs.forEach(input => input.addEventListener('change', () => {
        customerMode = input.value;
        const isNew = customerMode === 'external';
        existingCustomerPanel.classList.toggle('active', !isNew);
        newCustomerPanel.classList.toggle('active', isNew);
        customerSelect.value = '';
        selectedCustomer = null;
        customerPickerPanel.classList.remove('open');
        customerPickerToggle.setAttribute('aria-expanded', 'false');
        if (isNew) {
            newCustomerName.required = true;
            newCustomerPhone.required = true;
        } else {
            newCustomerName.required = false;
            newCustomerPhone.required = false;
        }
        updateCustomerInfo();
    }));
    [newCustomerName, newCustomerPhone, newCustomerCreditLimit, newCustomerCreditDays].forEach(el => {
        el.addEventListener('input', updateCustomerInfo);
    });

    function calculatePreview() {
        const rows = document.querySelectorAll('[data-product-row][data-selected="true"]');

        let goodsTotal = 0;
        let discountTotal = 0;
        let taxTotal = 0;
        let grandTotal = 0;
        let stockError = false;

        rows.forEach((row) => {
            const quantityInput = row.querySelector('.js-quantity');
            const discountInput = row.querySelector('.js-discount');

            const quantity = Math.max(
                Number(quantityInput.value || 0),
                0
            );

            const discountRate = Math.min(
                Math.max(Number(discountInput.value || 0), 0),
                100
            );

            const stock = Number(row.dataset.stock || 0);
            const price = Number(row.dataset.price || 0);
            const taxRate = Number(row.dataset.taxRate || 0);

            const rowError = row.querySelector('.js-row-error');
            const lineTotalElement = row.querySelector('.line-total');

            const quantityInvalid =
                quantity > stock ||
                Number(quantityInput.value || 0) < 0;

            row.classList.toggle('stock-warning', quantityInvalid);

            if (quantityInvalid) {
                stockError = true;
                rowError.hidden = false;
                rowError.textContent = 'Vượt tồn';
                lineTotalElement.textContent = 'Không hợp lệ';

                quantityInput.setCustomValidity(
                    'Số lượng vượt tồn khả dụng.'
                );
            } else {
                rowError.hidden = true;
                rowError.textContent = '';

                quantityInput.setCustomValidity('');
            }

            const lineGoods = quantity * price;
            const lineDiscount = lineGoods * discountRate / 100;
            const taxableAmount = Math.max(
                lineGoods - lineDiscount,
                0
            );

            const lineTax = taxableAmount * taxRate;
            const lineGrandTotal = taxableAmount + lineTax;

            goodsTotal += lineGoods;
            discountTotal += lineDiscount;
            taxTotal += lineTax;
            grandTotal += lineGrandTotal;

            if (!quantityInvalid && quantity > 0) {
                lineTotalElement.textContent =
                    formatMoney(lineGrandTotal);
            } else if (!quantityInvalid) {
                lineTotalElement.textContent = '—';
            }
        });

        document.getElementById('total-goods').textContent =
            formatMoney(goodsTotal);

        document.getElementById('total-discount').textContent =
            formatMoney(discountTotal);

        document.getElementById('total-tax').textContent =
            formatMoney(taxTotal);

        document.getElementById('grand-total').textContent =
            formatMoney(grandTotal);

        stockNotice.hidden = !stockError;

        const paymentMethod = document.querySelector(
            'input[name="payment_method"]:checked'
        )?.value || 'partial';

        if (paymentMethod === 'full') {
            paymentInput.value = String(Math.round(grandTotal));
            paymentInput.disabled = true;
        } else if (paymentMethod === 'debt') {
            paymentInput.value = '0';
            paymentInput.disabled = true;
        } else {
            paymentInput.disabled = false;
        }

        const paymentValue = Math.max(
            Number(paymentInput.value || 0),
            0
        );

        const paymentInvalid = paymentValue > grandTotal;

        paymentWarning.hidden = !paymentInvalid;

        const actualPaymentForPreview = Math.min(
            paymentValue,
            grandTotal
        );

        const orderBalance = Math.max(
            grandTotal - actualPaymentForPreview,
            0
        );

        document.getElementById('order-balance').textContent =
            formatMoney(orderBalance);
    }


    document.querySelectorAll(
        '.js-quantity, .js-discount'
    ).forEach((input) => {
        input.addEventListener('input', calculatePreview);
        input.addEventListener('change', calculatePreview);
    });

    document.querySelectorAll(
        'input[name="payment_method"]'
    ).forEach((input) => {
        input.addEventListener('change', calculatePreview);
    });

    paymentInput.addEventListener('input', calculatePreview);

    const picker = document.getElementById('product-picker');
    const pickerToggle = document.getElementById('add-product-button');
    const searchInput = document.getElementById('product-search');
    const resultsBox = document.getElementById('product-search-results');
    const allProductRows = Array.from(document.querySelectorAll('[data-product-row]'));
    const selectedCount = document.getElementById('selected-product-count');

    function updateSelectedRows() {
        const selectedRows = allProductRows.filter(row => row.dataset.selected === 'true');
        selectedRows.forEach((row, index) => {
            row.hidden = false;
            row.querySelector('.js-row-number').textContent = String(index + 1);
        });
        allProductRows.filter(row => row.dataset.selected !== 'true').forEach(row => row.hidden = true);
        selectedCount.textContent = `Đã chọn: ${selectedRows.length} mặt hàng`;
        renderSearchResults();
        calculatePreview();
    }

    function renderSearchResults() {
        const keyword = searchInput.value.trim().toLocaleLowerCase('vi');
        const candidates = allProductRows.filter(row => {
            if (row.dataset.selected === 'true') return false;
            const haystack = `${row.dataset.code || ''} ${row.dataset.name || ''}`.toLocaleLowerCase('vi');
            return !keyword || haystack.includes(keyword);
        }).slice(0, 100);

        resultsBox.replaceChildren();
        if (!candidates.length) {
            const empty = document.createElement('div');
            empty.className = 'picker-empty';
            empty.textContent = allProductRows.length === 0
                ? 'Kho chưa có mặt hàng để chọn.'
                : 'Không tìm thấy mặt hàng phù hợp hoặc các kết quả đã được chọn.';
            resultsBox.appendChild(empty);
            return;
        }

        candidates.forEach(row => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'picker-result';
            const label = document.createElement('span');
            label.textContent = `${row.dataset.code} — ${row.dataset.name}`;
            const detail = document.createElement('small');
            detail.textContent = `Tồn: ${row.dataset.stock} | Giá: ${formatMoney(Number(row.dataset.price || 0))}`;
            label.appendChild(detail);
            const action = document.createElement('strong');
            action.textContent = '+ Chọn';
            button.append(label, action);
            button.addEventListener('click', () => {
                row.dataset.selected = 'true';
                const quantity = row.querySelector('.js-quantity');
                quantity.value = Number(row.dataset.stock || 0) >= 1 ? '1' : String(row.dataset.stock || '0');
                row.querySelector('.js-discount').value = '0';
                updateSelectedRows();
                searchInput.focus();
            });
            resultsBox.appendChild(button);
        });
    }

    pickerToggle.addEventListener('click', () => {
        const isOpen = picker.classList.toggle('open');
        pickerToggle.setAttribute('aria-expanded', String(isOpen));
        pickerToggle.textContent = isOpen ? '− Đóng tìm mặt hàng' : '+ Thêm mặt hàng';
        if (isOpen) {
            renderSearchResults();
            searchInput.focus();
        }
    });
    searchInput.addEventListener('input', renderSearchResults);

    allProductRows.forEach(row => {
        row.querySelector('.js-remove-product').addEventListener('click', () => {
            row.dataset.selected = 'false';
            row.querySelector('.js-quantity').value = '0';
            row.querySelector('.js-discount').value = '0';
            updateSelectedRows();
        });
        row.querySelectorAll('.js-quantity, .js-discount').forEach(input => {
            input.addEventListener('input', calculatePreview);
            input.addEventListener('change', calculatePreview);
        });
    });
    renderSearchResults();
    updateSelectedRows();

    document.getElementById('cancel-order-button')
        .addEventListener('click', () => {
            if (!confirm('Bạn có muốn xóa các thông tin đang nhập?')) {
                return;
            }

            customerSelect.value = '';
            selectedCustomer = null;
            customerSearch.value = '';
            customerMode = 'existing';
            document.querySelector('input[name="customer_type"][value="existing"]').checked = true;
            existingCustomerPanel.classList.add('active');
            newCustomerPanel.classList.remove('active');
            [newCustomerName, newCustomerPhone].forEach(el => { el.value = ''; el.required = false; });
            document.getElementById('new_customer_email').value = '';
            document.getElementById('new_customer_address').value = '';
            newCustomerCreditLimit.value = '0';
            newCustomerCreditDays.value = '0';
            updateCustomerInfo();
            allProductRows.forEach(row => { row.dataset.selected = 'false'; row.hidden = true; });
            updateSelectedRows();

            document.querySelectorAll('.js-quantity').forEach((input) => {
                input.value = '0';
            });

            document.querySelectorAll('.js-discount').forEach((input) => {
                input.value = '0';
            });

            document.querySelector(
                'input[name="payment_method"][value="partial"]'
            ).checked = true;

            paymentInput.value = '0';

            updateCustomerInfo();
            calculatePreview();
        });

    document.getElementById('create-order-button')
        .addEventListener('click', (event) => {
            if (customerMode === 'existing' && !customerSelect.value) {
                alert('Vui lòng chọn một khách hàng nội bộ.');
                customerPickerPanel.classList.add('open');
                customerPickerToggle.setAttribute('aria-expanded', 'true');
                customerSearch.focus();
                event.preventDefault();
                return;
            }
            if (customerMode === 'external') {
                if (!newCustomerName.value.trim() || !newCustomerPhone.value.trim()) {
                    alert('Vui lòng nhập tên và số điện thoại khách hàng mới.');
                    (!newCustomerName.value.trim() ? newCustomerName : newCustomerPhone).focus();
                    event.preventDefault();
                return;
                }
                if (!newCustomerCreditLimit.checkValidity() || !newCustomerCreditDays.checkValidity()) {
                    alert('Hạn mức nợ hoặc số ngày nợ không hợp lệ.');
                    event.preventDefault();
                return;
                }
            }

            const selectedItems = Array.from(
                document.querySelectorAll('[data-product-row][data-selected="true"] .js-quantity')
            ).filter((input) => Number(input.value || 0) > 0);

            if (selectedItems.length === 0) {
                alert('Vui lòng nhập số lượng cho ít nhất một mặt hàng.');
                event.preventDefault();
                return;
            }

            const invalidQuantity = selectedItems.some((input) => {
                const quantity = Number(input.value || 0);
                const max = Number(input.max || 0);
                return !Number.isFinite(quantity) || quantity <= 0 || quantity > max;
            });

            if (invalidQuantity) {
                alert('Có mặt hàng có số lượng không hợp lệ hoặc vượt tồn khả dụng.');
                event.preventDefault();
                return;
            }

            const paymentMethod = document.querySelector(
                'input[name="payment_method"]:checked'
            )?.value || 'partial';
            const paymentValue = Number(paymentInput.value || 0);

            if (paymentMethod === 'partial' &&
                (!Number.isFinite(paymentValue) || paymentValue <= 0)) {
                alert('Thanh toán một phần phải lớn hơn 0.');
                paymentInput.focus();
                event.preventDefault();
                return;
            }

            if (paymentWarning.hidden === false) {
                alert('Số tiền thanh toán không được vượt tổng tiền đơn hàng.');
                paymentInput.focus();
                event.preventDefault();
                return;
            }
        });

    const orderForm = document.getElementById('sales-order-form');
    orderForm.addEventListener('submit', (event) => {
        if (!orderForm.checkValidity()) {
            event.preventDefault();
            orderForm.reportValidity();
            return;
        }

        const submitButton = document.getElementById('create-order-button');
        submitButton.disabled = true;
        submitButton.textContent = 'ĐANG GỬI...';
    });

    updateCustomerInfo();
    renderCustomerResults();
    calculatePreview();
})();
</script>
