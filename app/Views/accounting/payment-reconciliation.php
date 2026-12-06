<?php

$customers          = $customers ?? [];
$unpaidInvoices     = $unpaidInvoices ?? [];
$receipts           = $receipts ?? [];
$debts              = $debts ?? [];
$unbilledDeliveries = $unbilledDeliveries ?? [];
$allInvoices        = $allInvoices ?? [];
$supplierDebts      = $supplierDebts ?? [];
$editReceipt        = $editReceipt ?? null;
$tongCongNo         = (float)($tongCongNo ?? 0);
$tongDaThu          = (float)($tongDaThu ?? 0);
$unpaidCount        = (int)($unpaidCount ?? 0);
$activeTab          = (string)($activeTab ?? 'receipt');
$flashMessage       = $flashMessage ?? null;
$flashType          = (string)($flashType ?? 'success');
$filters            = $filters ?? [
    'tu_ngay'    => date('Y-01-01'),
    'den_ngay'   => date('Y-12-31'),
    'ma_kh'      => '',
    'ten_kh'     => '',
    'trang_thai' => 'tat_ca',
];

$formatMoney = static fn ($value): string =>
    number_format((float)$value, 0, ',', '.') . ' đ';

$escape = static fn ($value): string =>
    htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

?>

<section class="page-header">
    <div>
        <p class="eyebrow">ACCOUNTING</p>
        <h1>Phiếu thu và đối soát công nợ</h1>
        <p class="page-description">
            Quản lý hóa đơn, phiếu thu và công nợ.
        </p>
    </div>
</section>

<style>
.accounting-tabs{
    display:flex;
    gap:0;
    border-bottom:1px solid #dbe2ea;
    margin-bottom:20px;
}

.tab-button{
    background:none;
    border:none;
    padding:14px 24px;
    cursor:pointer;
    font-weight:600;
    color:#64748b;
    border-bottom:3px solid transparent;
}

.tab-button:hover{
    background:#f8fafc;
}

.tab-button.active{
    color:#2563eb;
    border-bottom:3px solid #2563eb;
}

.tab-content{
    display:none;
}

.tab-content.active{
    display:block;
}
.tab-content {
    display: none;
    max-width: 100%;
    box-sizing: border-box;
}
.accounting-form > div {
    min-width: 0;
}
.accounting-form select,
.accounting-form input {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}
.print-only-block {
    display: none;
}

@media print {
    /* Ẩn toàn bộ phần lập phiếu chi, lịch sử phiếu chi, bộ lọc và cột Thao tác */
    .no-print,
    .tabs-nav,
    header,
    nav,
    aside {
        display: none !important;
    }

    .print-area-ncc {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .print-area-ncc h2 {
        text-align: center;
        text-transform: uppercase;
        font-size: 18px;
        margin-bottom: 4px;
    }

    .print-only-block {
        display: block !important;
    }
}


@media print {
    /* 1. Ẩn tiêu đề trang web, sidebar, tab, KPI, bộ lọc, nút bấm và cột Thao tác */
    .page-header, aside, nav, .sidebar, .accounting-tabs, .stats-grid,
    form, .accounting-actions, button, a.button,
    #customer-debt-table th:last-child,
#customer-debt-table td:last-child {
    display: none !important;
}


    /* 2. Hiện kỳ báo cáo và chữ ký kế toán khi in */
    .print-only {
        display: block !important;
    }

    /* 3. Căn chỉnh trang in sạch sẽ */
    body, .main-content, .panel {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
    }

    div[style*="overflow-x"] {
        overflow: visible !important;
    }

    .accounting-table {
        width: 100% !important;
        font-size: 11px !important;
        border-collapse: collapse !important;
    }

    .accounting-table th,
    .accounting-table td {
        border: 1px solid #94a3b8 !important;
        padding: 6px 8px !important;
    }

    @page {
        size: A4 landscape;
        margin: 12mm;
    }
}


</style>

<!-- KPI -->
<div class="stats-grid">
    <div class="stat-card">
        <h3>Công nợ khách hàng</h3>
        <div class="value">
            <?= $formatMoney($tongCongNo) ?>
        </div>
    </div>

    <div class="stat-card">
        <h3>Phiếu thu đã xác nhận</h3>
        <div class="value">
            <?= $formatMoney($tongDaThu) ?>
        </div>
    </div>

    <div class="stat-card">
        <h3>Tổng phiếu thu</h3>
        <div class="value">
            <?= count($receipts) ?>
        </div>
    </div>

    <div class="stat-card">
        <h3>Hóa đơn chờ thu</h3>
        <div class="value">
            <?= $unpaidCount ?>
        </div>
    </div>
</div>

<!-- THANH TAB ĐIỀU HƯỚNG -->
<section class="panel">
    <div class="accounting-tabs">
        <button type="button"
                class="tab-button <?= $activeTab === 'receipt' ? 'active' : '' ?>"
                data-tab="receipt">
            Phiếu thu
        </button>

        <button type="button"
                class="tab-button <?= $activeTab === 'invoice' ? 'active' : '' ?>"
                data-tab="invoice">
            Hóa đơn
        </button>

        <button type="button"
                class="tab-button <?= $activeTab === 'customer-debt' ? 'active' : '' ?>"
                data-tab="customer-debt">
            Công nợ KH
        </button>

        <button type="button"
                class="tab-button <?= $activeTab === 'supplier-debt' ? 'active' : '' ?>"
                data-tab="supplier-debt">
            Công nợ NCC
        </button>
    </div>
</section>

<!-- THÔNG BÁO NGAY DƯỚI THANH TAB -->
<?php if (!empty($flashMessage)): ?>
    <section class="panel">
        <strong><?= $flashType === 'danger' ? 'Lỗi:' : 'Thông báo:' ?></strong>
        <?= $escape($flashMessage) ?>
    </section>
<?php endif; ?>

<!-- =====================================================================
     TAB 1: PHIẾU THU (LẬP PHIẾU THU + DANH SÁCH CHỨNG TỪ)
====================================================================== -->
<div id="receipt"
     class="tab-content <?= $activeTab === 'receipt' ? 'active' : '' ?>"
     <?= $activeTab !== 'receipt' ? 'hidden' : '' ?>>

    <section class="panel">
        <h2><?= $editReceipt ? 'Cập nhật phiếu thu: ' . $escape($editReceipt['so_phieu_thu']) : 'Lập phiếu thu tiền' ?></h2>

        <form method="POST" action="?page=payment-reconciliation&tab=receipt">
            <input type="hidden" name="action" value="save_receipt">
            <input type="hidden" name="phieu_thu_id" value="<?= (int)($editReceipt['phieu_thu_id'] ?? 0) ?>">

            <div class="accounting-form">
                                <div>
                    <label for="khach_hang_search">Khách hàng (Gõ mã KH hoặc tên để tìm)</label>
                    <?php
                    $selectedCustomerLabel = '';
                    $selectedCustomerId    = (int)($editReceipt['khach_hang_id'] ?? 0);
                    foreach ($customers as $c) {
                        if ((int)$c['khach_hang_id'] === $selectedCustomerId) {
                            $selectedCustomerLabel = $c['ma_khach_hang'] . ' - ' . $c['ten_khach_hang'];
                            break;
                        }
                    }
                    ?>
                                        <input type="text"
                           id="khach_hang_search"
                           name="khach_hang_label"
                           list="customer_datalist"
                           value="<?= $escape($selectedCustomerLabel) ?>"
                           placeholder="Nhập mã KH (VD: KH001) hoặc tên công ty..."
                           autocomplete="off"
                           required>
                    <input type="hidden" id="khach_hang_id" name="khach_hang_id" value="<?= $selectedCustomerId > 0 ? $selectedCustomerId : '' ?>">

                    <datalist id="customer_datalist">
                        <?php foreach ($customers as $customer): ?>
                            <option data-id="<?= (int)$customer['khach_hang_id'] ?>"
                                    value="<?= $escape($customer['ma_khach_hang'] . ' - ' . $customer['ten_khach_hang']) ?>">
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label for="nguon_thu">Nguồn thu</label>
                    <select id="nguon_thu" name="nguon_thu">
                        <option value="KHACH_HANG" <?= ($editReceipt['nguon_thu'] ?? '') === 'KHACH_HANG' ? 'selected' : '' ?>>
                            Khách hàng thanh toán trực tiếp
                        </option>
                        <option value="NVBH_NOP_TIEN" <?= ($editReceipt['nguon_thu'] ?? '') === 'NVBH_NOP_TIEN' ? 'selected' : '' ?>>
                            Nhân viên bán hàng thu hộ nộp tiền
                        </option>
                    </select>
                </div>

                <div id="sales_staff_wrapper" style="display:none;">
                    <label for="nhan_vien_ban_hang_id">Nhân viên thu hộ</label>
                    <select id="nhan_vien_ban_hang_id" name="nhan_vien_ban_hang_id">
                        <option value="">-- Chọn nhân viên bán hàng --</option>
                        <?php foreach ($salesStaff ?? [] as $nv): ?>
                            <option value="<?= (int)$nv['nhan_vien_id'] ?>"
                                <?= (int)($editReceipt['nhan_vien_ban_hang_id'] ?? 0) === (int)$nv['nhan_vien_id'] ? 'selected' : '' ?>>
                                <?= $escape($nv['ma_nhan_vien'] . ' - ' . $nv['ho_ten']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>


                <div>
                    <label for="hoa_don_ban_id">Hóa đơn thanh toán</label>
                    <select id="hoa_don_ban_id" name="hoa_don_ban_id">
                        <option value="-1">Trừ công nợ tự động (Hóa đơn cũ nhất trước)</option>
                        <?php foreach ($unpaidInvoices as $inv): ?>
                            <option value="<?= (int)$inv['hoa_don_ban_id'] ?>"
                                    data-khach-hang="<?= (int)$inv['khach_hang_id'] ?>"
                                    data-con-no="<?= (float)$inv['con_no'] ?>"
                                    <?= (int)($editReceipt['hoa_don_ban_id'] ?? 0) === (int)$inv['hoa_don_ban_id'] ? 'selected' : '' ?>>
                                <?= $escape($inv['so_hoa_don'] . ' — Còn nợ: ' . number_format((float)$inv['con_no'], 0, ',', '.') . ' đ') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                

                <div>
                    <label for="ngay_thu">Ngày thu</label>
                    <?php
                    $defaultDate = !empty($editReceipt['ngay_thu'])
                        ? date('Y-m-d\TH:i', strtotime($editReceipt['ngay_thu']))
                        : date('Y-m-d\TH:i');
                    ?>
                    <input type="datetime-local" id="ngay_thu" name="ngay_thu" value="<?= $escape($defaultDate) ?>" required>
                </div>

                <div>
                    <label for="so_tien_thu">Số tiền thu (VNĐ)</label>
                    <?php
                    $formattedAmount = !empty($editReceipt['so_tien_thu'])
                        ? number_format((float)$editReceipt['so_tien_thu'], 0, ',', '.')
                        : '';
                    ?>
                    <input type="text" id="so_tien_thu" name="so_tien_thu" inputmode="numeric"
                           value="<?= $escape($formattedAmount) ?>" placeholder="VD: 10.000.000" required>
                </div>

                <div>
                    <label for="phuong_thuc">Phương thức</label>
                    <select id="phuong_thuc" name="phuong_thuc">
                        <option value="TIEN_MAT" <?= ($editReceipt['phuong_thuc'] ?? '') === 'TIEN_MAT' ? 'selected' : '' ?>>Tiền mặt</option>
                        <option value="CHUYEN_KHOAN" <?= ($editReceipt['phuong_thuc'] ?? '') === 'CHUYEN_KHOAN' ? 'selected' : '' ?>>Chuyển khoản</option>
                    </select>
                </div>

                <div>
                    <label for="ghi_chu">Ghi chú</label>
                    <input type="text" id="ghi_chu" name="ghi_chu" value="<?= $escape($editReceipt['ghi_chu'] ?? '') ?>">
                </div>
            </div>

            <div class="accounting-actions">
                <button type="submit" name="submit_status" value="NHAP" class="button">
                    LƯU NHÁP
                </button>
                <button type="submit" name="submit_status" value="DA_XAC_NHAN" class="button button-primary">
                    LẬP &amp; XÁC NHẬN
                </button>
                <?php if ($editReceipt): ?>
                    <a href="?page=payment-reconciliation&tab=receipt" class="button">Hủy sửa</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

            <section class="panel">
        <h2>Danh sách phiếu thu</h2>

        <!-- Thanh bộ lọc nhanh danh sách phiếu thu -->
        <div class="accounting-form" style="margin-bottom: 16px;">
            <div>
                <label for="filter_receipt_keyword">Tìm kiếm nhanh</label>
                <input type="text" id="filter_receipt_keyword" placeholder="Nhập mã phiếu (PT...) hoặc tên khách hàng...">
            </div>
            <div>
                <label for="filter_receipt_status">Lọc theo trạng thái</label>
                <select id="filter_receipt_status">
                    <option value="">Tất cả trạng thái</option>
                    <option value="NHAP">Lưu nháp (Chờ duyệt)</option>
                    <option value="DA_XAC_NHAN">Đã xác nhận</option>
                    <option value="HUY">Đã hủy</option>
                </select>
            </div>
        </div>

        <div style="overflow-x: auto; width: 100%;">
            <table class="accounting-table" id="receipts-table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th style="min-width: 180px;">Khách hàng</th>
                        <th>Ngày thu</th>
                        <th>Phương thức</th>

                        <th>Hóa đơn phân bổ</th>
                        <th>Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($receipts)): ?>
                        <tr>
                            <td colspan="8">Chưa có phiếu thu nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $statusLabels = [
                            'NHAP'        => 'Lưu nháp',
                            'DA_XAC_NHAN' => 'Đã xác nhận',
                            'HUY'         => 'Đã hủy',
                        ];
                        $methodLabels = [
                            'TIEN_MAT'     => 'Tiền mặt',
                            'CHUYEN_KHOAN' => 'Chuyển khoản',
                        ];
                        ?>
                                                <?php foreach ($receipts as $receipt): ?>
                            <tr data-status="<?= $escape($receipt['trang_thai']) ?>"
                                data-search="<?= $escape(mb_strtolower($receipt['so_phieu_thu'] . ' ' . $receipt['ten_khach_hang'])) ?>">
                                <td style="white-space:nowrap;"><strong><?= $escape($receipt['so_phieu_thu']) ?></strong></td>
                                <td><?= $escape($receipt['ten_khach_hang']) ?></td>
                                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime((string)$receipt['ngay_thu'])) ?></td>
                                <td>
                                    <?= $escape($methodLabels[$receipt['phuong_thuc']] ?? $receipt['phuong_thuc']) ?><br>
                                    <small style="color:#64748b;">
                                        <?= ($receipt['nguon_thu'] ?? '') === 'NVBH_NOP_TIEN'
                                            ? 'NV thu hộ: ' . $escape($receipt['ten_nhan_vien'] ?? '—')
                                            : 'Khách trả trực tiếp' ?>
                                    </small>
                                </td>
                                <td>
                                    <?= !empty($receipt['hoa_don_lien_ket']) ? $escape($receipt['hoa_don_lien_ket']) : 'Thu chung' ?>
                                </td>
                                <!-- Các cột Số tiền, Trạng thái, Thao tác phía dưới giữ nguyên -->

                                <td style="white-space:nowrap;"><strong><?= $formatMoney($receipt['so_tien_thu']) ?></strong></td>
                                <td style="white-space:nowrap;"><?= $escape($statusLabels[$receipt['trang_thai']] ?? $receipt['trang_thai']) ?></td>
                                <td style="white-space:nowrap;">
                                    <?php if ($receipt['trang_thai'] === 'NHAP'): ?>
                                        <a href="?page=payment-reconciliation&tab=receipt&edit_id=<?= (int)$receipt['phieu_thu_id'] ?>" class="button">
                                            Sửa
                                        </a>
                                        <form method="POST" action="?page=payment-reconciliation&tab=receipt" style="display:inline;"
                                              onsubmit="return confirm('Xác nhận ghi sổ phiếu thu này? Sau khi xác nhận sẽ trừ công nợ và khóa chỉnh sửa.');">
                                            <input type="hidden" name="action" value="confirm_receipt">
                                            <input type="hidden" name="phieu_thu_id" value="<?= (int)$receipt['phieu_thu_id'] ?>">
                                            <button type="submit" class="button button-primary">Xác nhận</button>
                                        </form>
                                        <form method="POST" action="?page=payment-reconciliation&tab=receipt" style="display:inline;"
                                              onsubmit="return confirm('Bạn chắc chắn muốn hủy phiếu thu nháp này?');">
                                            <input type="hidden" name="action" value="cancel_receipt">
                                            <input type="hidden" name="phieu_thu_id" value="<?= (int)$receipt['phieu_thu_id'] ?>">
                                            <button type="submit" class="button">Hủy</button>
                                        </form>
                                    <?php else: ?>
                                        Đã khóa sổ
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>



</div>
<!-- KẾT THÚC TAB 1: PHIẾU THU -->


<!-- =====================================================================
     TAB 2: HÓA ĐƠN (PHÁT HÀNH HÓA ĐƠN TỪ PHIẾU XUẤT KHO + THEO DÕI NỢ)
====================================================================== -->
<div id="invoice"
     class="tab-content <?= $activeTab === 'invoice' ? 'active' : '' ?>"
     <?= $activeTab !== 'invoice' ? 'hidden' : '' ?>>

        <section class="panel">
        <h2>Phát hành hóa đơn bán</h2>

        <form method="POST" action="?page=payment-reconciliation&tab=invoice"
              onsubmit="return confirm('Xác nhận phát hành hóa đơn bán từ phiếu xuất kho này?');">
            <input type="hidden" name="action" value="create_invoice">

            <div class="accounting-form">
                <div>
                    <label for="phieu_xuat_kho_id">Phiếu xuất kho chờ lập hóa đơn</label>
                    <select id="phieu_xuat_kho_id" name="phieu_xuat_kho_id" required>
                        <option value="">-- Chọn phiếu xuất kho --</option>
                        <?php foreach ($unbilledDeliveries as $pxk): ?>
                            <?php
                            $tienHang = (float)$pxk['tong_tien_hang'];
                            $tienThue = (float)$pxk['tong_tien_thue'];
                            $tongCong = $tienHang + $tienThue;
                            ?>
                            <option value="<?= (int)$pxk['phieu_xuat_kho_id'] ?>"
                                    data-khach-hang="<?= $escape(($pxk['ma_khach_hang'] ?? '') . ' - ' . $pxk['ten_khach_hang']) ?>"
                                    data-don-hang="<?= $escape($pxk['so_don_hang']) ?>"
                                    data-tien-hang="<?= $tienHang ?>"
                                    data-tien-thue="<?= $tienThue ?>"
                                    data-tong-cong="<?= $tongCong ?>">
                                <?= $escape($pxk['so_phieu_xuat'] . ' - ' . $pxk['ten_khach_hang'] . ' (' . number_format($tongCong, 0, ',', '.') . ' đ)') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="ngay_phat_hanh">Ngày phát hành</label>
                    <input type="datetime-local" id="ngay_phat_hanh" name="ngay_phat_hanh" value="<?= date('Y-m-d\TH:i') ?>" required>
                </div>
            </div>

            <!-- Khung xem trước thông tin hóa đơn trước khi phát hành -->
            <div id="invoice-preview-box" style="display:none; background:#f8fafc; border:1px solid #dbe2ea; border-radius:8px; padding:12px 16px; margin-bottom:16px;">
                <strong>Thông tin hóa đơn dự kiến:</strong>
                <div style="margin-top:6px; line-height:1.6;">
                    Khách hàng: <strong id="preview-inv-khach">—</strong> |
                    Đơn bán hàng: <strong id="preview-inv-dh">—</strong><br>
                    Tiền hàng trước thuế: <strong id="preview-inv-hang">0 đ</strong> |
                    Thuế VAT: <strong id="preview-inv-thue">0 đ</strong> |
                    Tổng thanh toán: <strong id="preview-inv-tong" style="color:#2563eb;">0 đ</strong>
                </div>
            </div>

            <div class="accounting-actions">
                <button type="submit" class="button button-primary">Phát hành hóa đơn</button>
            </div>
        </form>
    </section>


        <section class="panel">
        <h2>Danh sách hóa đơn bán</h2>

        <div style="overflow-x: auto; width: 100%;">
            <table class="accounting-table" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th>Số HĐ</th>
                        <th>Phiếu xuất</th>
                        <th style="min-width: 150px;">Khách hàng</th>
                        <th>Ngày lập</th>
                        <th>Tổng tiền</th>
                        <th>Đã thu</th>
                        <th>Còn nợ</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $invoiceList  = $allInvoices ?? $unpaidInvoices;
                    $invoiceItems = $invoiceItems ?? [];
                    ?>
                    <?php if (empty($invoiceList)): ?>
                        <tr>
                            <td colspan="9">Chưa có hóa đơn bán nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoiceList as $inv): ?>
                            <?php
                            $invId    = (int)$inv['hoa_don_ban_id'];
                            $tongTien = (float)$inv['tong_thanh_toan'];
                            $daThu    = (float)$inv['da_thu'];
                            $conNo    = max(0.0, $tongTien - $daThu);
                            $items    = $invoiceItems[$invId] ?? [];

                            if ($conNo <= 0 && $tongTien > 0) {
                                $statusText = 'Đã thu đủ';
                            } elseif ($daThu > 0) {
                                $statusText = 'Thu một phần';
                            } else {
                                $statusText = 'Chưa thu';
                            }
                            ?>
                            <tr>
                                <td style="white-space:nowrap;"><strong><?= $escape($inv['so_hoa_don']) ?></strong></td>
                                <td style="white-space:nowrap;"><?= $escape($inv['so_phieu_xuat'] ?? '—') ?></td>
                                <td><?= $escape($inv['ten_khach_hang'] ?? '—') ?></td>
                                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime((string)$inv['ngay_phat_hanh'])) ?></td>
                                <td style="white-space:nowrap;"><strong><?= $formatMoney($tongTien) ?></strong></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($daThu) ?></td>
                                <td style="white-space:nowrap;"><strong><?= $formatMoney($conNo) ?></strong></td>
                                <td style="white-space:nowrap;"><?= $statusText ?></td>
                                <td style="white-space:nowrap;">
                                    <button type="button" class="button"
                                            onclick="const d = document.getElementById('inv-detail-<?= $invId ?>'); d.hidden = !d.hidden; this.textContent = d.hidden ? 'Chi tiết' : 'Ẩn';">
                                        Chi tiết
                                    </button>
                                    <?php if ($conNo > 0): ?>
                                        <button type="button" class="button button-primary"
                                                onclick="quickCollectInvoice(<?= $invId ?>, '<?= $escape($inv['ten_khach_hang'] ?? '') ?>')">
                                            Thu tiền
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <!-- Dòng chi tiết hàng hóa trên hóa đơn -->
                            <tr id="inv-detail-<?= $invId ?>" hidden>
                                <td colspan="9" style="background:#f8fafc;">
                                    <strong>Chi tiết hàng hóa trên hóa đơn <?= $escape($inv['so_hoa_don']) ?>:</strong>
                                    <?php if (empty($items)): ?>
                                        Chưa có dòng hàng hóa chi tiết.
                                    <?php else: ?>
                                        <ul style="margin: 6px 0 0 18px;">
                                            <?php foreach ($items as $item): ?>
                                                <li>
                                                    <?= $escape(($item['ma_hang'] ?? 'SP') . ' - ' . ($item['ten_hang'] ?? 'Hàng hóa')) ?>:
                                                    SL <strong><?= (int)$item['so_luong_thuc_xuat'] ?></strong> <?= $escape($item['don_vi_tinh'] ?? '') ?>
                                                    × <?= $formatMoney($item['don_gia_du_kien']) ?>
                                                    = <strong><?= $formatMoney($item['thanh_tien']) ?></strong>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>


</div>
<!-- KẾT THÚC TAB 2: HÓA ĐƠN -->


<!-- =====================================================================
     TAB 3: CÔNG NỢ KHÁCH HÀNG (LỌC + ĐỐI SOÁT + CẢNH BÁO HẠN MỨC)
====================================================================== -->
<div id="customer-debt"
     class="tab-content <?= $activeTab === 'customer-debt' ? 'active' : '' ?>"
     <?= $activeTab !== 'customer-debt' ? 'hidden' : '' ?>>

    <section class="panel">
        <h2>Báo cáo công nợ khách hàng</h2>
        <p class="print-only" style="display:none; margin: 4px 0 14px; font-style:italic;">
            Kỳ báo cáo: Từ ngày <strong><?= date('d/m/Y', strtotime($filters['tu_ngay'])) ?></strong>
            đến ngày <strong><?= date('d/m/Y', strtotime($filters['den_ngay'])) ?></strong>
        </p>

        <form method="GET" action="">
            <input type="hidden" name="page" value="payment-reconciliation">
            <input type="hidden" name="tab" value="customer-debt">

                        <div class="accounting-form" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 14px;">
                <div>
                    <label for="tu_ngay">Từ ngày</label>
                    <input type="date" id="tu_ngay" name="tu_ngay" value="<?= $escape($filters['tu_ngay']) ?>">
                </div>
                <div>
                    <label for="den_ngay">Đến ngày</label>
                    <input type="date" id="den_ngay" name="den_ngay" value="<?= $escape($filters['den_ngay']) ?>">
                </div>
                <div>
                    <label for="ma_kh">Mã KH</label>
                    <input type="text" id="ma_kh" name="ma_kh" list="filter_ma_kh_list" autocomplete="off"
                           value="<?= $escape($filters['ma_kh']) ?>" placeholder="VD: KH001">
                    <datalist id="filter_ma_kh_list">
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $escape($c['ma_khach_hang']) ?>"><?= $escape($c['ten_khach_hang']) ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label for="ten_kh">Tên khách hàng</label>
                    <input type="text" id="ten_kh" name="ten_kh" list="filter_ten_kh_list" autocomplete="off"
                           value="<?= $escape($filters['ten_kh']) ?>" placeholder="Nhập tên khách hàng...">
                    <datalist id="filter_ten_kh_list">
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $escape($c['ten_khach_hang']) ?>"><?= $escape($c['ma_khach_hang']) ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label for="trang_thai">Trạng thái</label>
                    <select id="trang_thai" name="trang_thai">
                        <option value="tat_ca" <?= $filters['trang_thai'] === 'tat_ca' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="trong_han" <?= $filters['trang_thai'] === 'trong_han' ? 'selected' : '' ?>>Trong hạn</option>
                        <option value="qua_han" <?= $filters['trang_thai'] === 'qua_han' ? 'selected' : '' ?>>Quá hạn</option>
                    </select>
                </div>
            </div>


                        <div class="accounting-actions">
                <button type="submit" class="button button-primary">Lọc công nợ</button>
                <a href="?page=payment-reconciliation&tab=customer-debt" class="button">Đặt lại</a>
                <button type="button" class="button" onclick="window.print()">In báo cáo</button>
                <button type="button" class="button" onclick="exportCustomerDebtCSV()">Xuất Excel</button>
            </div>

        </form>

        <div style="overflow-x: auto; width: 100%;">
            <table class="accounting-table" id="customer-debt-table">

                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã KH</th>
                        <th style="min-width: 200px;">Tên khách hàng</th>
                        <th>Hạn mức nợ</th>
                        <th>Nợ đầu kỳ</th>
                        <th>Phát sinh</th>
                        <th>Đã thu</th>
                        <th>Nợ cuối kỳ</th>
                        <th>Hạn thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($debts)): ?>
                        <tr>
                            <td colspan="10">Không có dữ liệu công nợ khách hàng.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($debts as $index => $debt): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td style="white-space:nowrap;"><strong><?= $escape($debt['ma_kh']) ?></strong></td>
                                <td><?= $escape($debt['ten_kh']) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($debt['han_muc_no']) ?></td>
                                <td><?= $formatMoney($debt['no_dau_ky'] ?? 0) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($debt['phat_sinh']) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($debt['da_thu']) ?></td>
                                <td style="white-space:nowrap;">
                                    <strong><?= $formatMoney($debt['no_cuoi_ky']) ?></strong>
                                    <?php if (!empty($debt['vuot_han_muc'])): ?>
                                        <br><small style="color:#dc2626; font-weight:600;">Vượt hạn mức</small>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;"><?= !empty($debt['ngay_den_han']) ? date('d/m/Y', strtotime($debt['ngay_den_han'])) : '—' ?></td>
                                <td style="white-space:nowrap;">
                                    <?php if ($debt['trang_thai'] === 'qua_han'): ?>
                                        <span style="color:#dc2626; font-weight:600;">Quá hạn (<?= (int)$debt['so_ngay_tre'] ?> ngày)</span>
                                    <?php else: ?>
                                        Trong hạn
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <button type="button" class="button" onclick="const r = document.getElementById('debt-detail-<?= $index ?>'); r.hidden = !r.hidden; this.textContent = r.hidden ? 'Chi tiết' : 'Ẩn';">
                                        Chi tiết
                                    </button>
                                    <?php if ((float)$debt['no_cuoi_ky'] > 0): ?>
                                        <button type="button" class="button button-primary"
                                                onclick="quickCollectDebt('<?= $escape($debt['ma_kh'] . ' - ' . $debt['ten_kh']) ?>')">
                                            Thu nợ
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                                                    <tr id="debt-detail-<?= $index ?>" hidden>
                            <td colspan="11" style="background:#f8fafc;">
                                <strong>Chi tiết đối soát (<?= $escape($debt['ma_kh']) ?> - <?= $escape($debt['ten_kh']) ?>):</strong><br>
                                <?php if ((float)$debt['phat_sinh'] <= 0 && (float)$debt['da_thu'] <= 0): ?>
                                    <span style="color:#64748b;">Không có dữ liệu chi tiết phát sinh trong khoảng thời gian đã chọn.</span>
                                <?php else: ?>
                                    Thời hạn nợ chuẩn: <strong><?= (int)$debt['so_ngay_no'] ?> ngày</strong> |
                                    Số hóa đơn trong kỳ: <strong><?= (int)$debt['tong_hoa_don'] ?></strong> |
                                    Hóa đơn gần nhất: <strong><?= !empty($debt['ngay_hoa_don_gan_nhat']) ? date('d/m/Y', strtotime($debt['ngay_hoa_don_gan_nhat'])) : '—' ?></strong> |
                                    Ngày thu gần nhất: <strong><?= !empty($debt['ngay_thu_gan_nhat']) ? date('d/m/Y', strtotime($debt['ngay_thu_gan_nhat'])) : '—' ?></strong> |
                                    Công thức: <em>Nợ cuối kỳ = Nợ đầu kỳ (<?= $formatMoney($debt['no_dau_ky']) ?>) + Phát sinh (<?= $formatMoney($debt['phat_sinh']) ?>) − Đã thu (<?= $formatMoney($debt['da_thu']) ?>) = <strong><?= $formatMoney($debt['no_cuoi_ky']) ?></strong></em>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                                    <?php if (!empty($debts)): ?>
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:700;">
                            <td colspan="4" style="text-align:right;">TỔNG CỘNG:</td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($debts, 'no_dau_ky'))) ?></td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($debts, 'phat_sinh'))) ?></td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($debts, 'da_thu'))) ?></td>
                            <td style="white-space:nowrap; color:#2563eb;"><?= $formatMoney(array_sum(array_column($debts, 'no_cuoi_ky'))) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>



            </table>
                </div>

        <div class="print-only" style="display:none; margin-top: 28px; width: 100%;">
            <table style="width: 100%; border: none; text-align: center;">
                <tr>
                    <td style="width: 50%; border: none;">
                        <strong>Người lập biểu</strong><br>
                        <em>(Ký, họ tên)</em>
                    </td>
                    <td style="width: 50%; border: none;">
                        <em>Ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></em><br>
                        <strong>Kế toán trưởng</strong><br>
                        <em>(Ký, họ tên)</em>
                    </td>
                </tr>
            </table>
        </div>
    </section>

</div>

<!-- KẾT THÚC TAB 3: CÔNG NỢ KHÁCH HÀNG -->
<!-- =====================================================================
     TAB 4: CÔNG NỢ NHÀ CUNG CẤP (LẬP PHIẾU CHI + ĐỐI SOÁT CÔNG NỢ NCC)
====================================================================== -->
<div id="supplier-debt"
     class="tab-content <?= $activeTab === 'supplier-debt' ? 'active' : '' ?>"
     <?= $activeTab !== 'supplier-debt' ? 'hidden' : '' ?>>

    <section class="panel no-print">
        <h2>Lập phiếu chi thanh toán nhà cung cấp</h2>

        <form method="POST" action="?page=payment-reconciliation&tab=supplier-debt"
              onsubmit="return confirm('Xác nhận lập phiếu chi thanh toán cho nhà cung cấp này?');">
            <input type="hidden" name="action" value="create_supplier_payment">

            <div class="accounting-form" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-bottom: 14px;">
<div style="grid-column: span 2;">
    <label for="ncc_search_input">Nhà cung cấp</label>
    <input type="text"
           id="ncc_search_input"
           list="ncc_datalist"
           autocomplete="off"
           placeholder="-- Nhập mã, tên hoặc chọn nhà cung cấp --"
           required>
    <input type="hidden" id="ncc_id" name="nha_cung_cap_id" required>

    <datalist id="ncc_datalist">
        <?php foreach ($supplierDebts as $ncc): ?>
            <option value="<?= $escape($ncc['ma_ncc'] . ' - ' . $ncc['ten_ncc']) ?>"
                    data-id="<?= (int)$ncc['nha_cung_cap_id'] ?>"
                    data-no="<?= (float)$ncc['no_cuoi_ky'] ?>">
                Nợ hiện tại: <?= $formatMoney($ncc['no_cuoi_ky']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>



                <div>
                    <label for="ngay_chi">Ngày chi</label>
                    <input type="datetime-local" id="ngay_chi" name="ngay_chi" value="<?= date('Y-m-d\TH:i') ?>" required>
                </div>

                <div>
                    <label for="so_tien_chi">Số tiền chi (VNĐ)</label>
                    <input type="text" id="so_tien_chi" name="so_tien_chi" inputmode="numeric" placeholder="VD: 12.000.000" required>
                </div>

                <div>
                    <label for="phuong_thuc_chi">Phương thức</label>
                    <select id="phuong_thuc_chi" name="phuong_thuc">
                        <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                        <option value="TIEN_MAT">Tiền mặt</option>
                    </select>
                </div>

                <div style="grid-column: span 2;">
    <label for="ghi_chu_chi">Ghi chú</label>
                    <input type="text" id="ghi_chu_chi" name="ghi_chu" placeholder="Nội dung thanh toán NCC...">
                </div>
            </div>

            <div class="accounting-actions">
                <button type="submit" class="button button-primary">Lập phiếu chi</button>
            </div>
        </form>
    </section>

        <section class="panel print-area-ncc">
        <h2>Báo cáo công nợ nhà cung cấp</h2>

        <!-- Bộ lọc kỳ báo cáo + tìm kiếm công nợ nhà cung cấp -->
        <form method="GET" action="">
            <input type="hidden" name="page" value="payment-reconciliation">
            <input type="hidden" name="tab" value="supplier-debt">

            <div class="accounting-form" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 14px;">
                <div>
                    <label for="tu_ngay_ncc">Từ ngày</label>
                    <input type="date" id="tu_ngay_ncc" name="tu_ngay_ncc" value="<?= $escape($filters['tu_ngay_ncc'] ?? date('Y-01-01')) ?>">
                </div>
                <div>
                    <label for="den_ngay_ncc">Đến ngày</label>
                    <input type="date" id="den_ngay_ncc" name="den_ngay_ncc" value="<?= $escape($filters['den_ngay_ncc'] ?? date('Y-12-31')) ?>">
                </div>
                <div>
                    <label for="filter_ncc_keyword">Tìm nhà cung cấp</label>
                    <input type="text" id="filter_ncc_keyword" autocomplete="off"
                           placeholder="Nhập mã NCC hoặc tên nhà cung cấp...">
                </div>
                <div>
                    <label for="filter_ncc_status">Trạng thái công nợ</label>
                    <select id="filter_ncc_status">
                        <option value="">Tất cả trạng thái</option>
                        <option value="trong_han">Trong hạn</option>
                        <option value="qua_han">Quá hạn</option>
                    </select>
                </div>
            </div>

            <div class="accounting-actions" style="margin-bottom: 14px;">
    <button type="submit" class="button button-primary">Xem báo cáo</button>
    <a href="?page=payment-reconciliation&tab=supplier-debt" class="button">Đặt lại</a>
    <button type="button" class="button" onclick="exportSupplierDebtExcel()">Xuất Excel</button>
    <button type="button" class="button" onclick="window.print()">In báo cáo</button>
</div>

        </form>

        <div style="overflow-x: auto; width: 100%;">
            <table class="accounting-table" id="ncc-debt-table" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã NCC</th>
                        <th style="min-width: 150px;">Nhà cung cấp</th>
                        <th>Hạn mức nợ</th>
                        <th>Nợ đầu kỳ</th>
                        <th>Phát sinh nhập</th>
                        <th>Đã thanh toán</th>
                        <th>Nợ cuối kỳ</th>
                        <th>Trạng thái</th>
                        <th class="no-print">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($supplierDebts)): ?>
                        <tr>
                            <td colspan="10">Không có dữ liệu công nợ phù hợp với điều kiện đã chọn.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($supplierDebts as $idx => $ncc): ?>
                            <tr data-ncc-status="<?= $escape($ncc['trang_thai'] ?? 'trong_han') ?>"
                                data-ncc-search="<?= $escape(mb_strtolower($ncc['ma_ncc'] . ' ' . $ncc['ten_ncc'])) ?>"
                                data-ncc-detail-id="ncc-detail-<?= $idx ?>">
                                <td><?= $idx + 1 ?></td>
                                <td style="white-space:nowrap;"><strong><?= $escape($ncc['ma_ncc']) ?></strong></td>
                                <td><?= $escape($ncc['ten_ncc']) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($ncc['han_muc_no']) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($ncc['no_dau_ky'] ?? 0) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($ncc['phat_sinh']) ?></td>
                                <td style="white-space:nowrap;"><?= $formatMoney($ncc['da_chi']) ?></td>
                                <td style="white-space:nowrap;">
                                    <strong><?= $formatMoney($ncc['no_cuoi_ky']) ?></strong>
                                    <?php if (!empty($ncc['vuot_han_muc'])): ?>
                                        <br><small style="color:#dc2626; font-weight:600;">Vượt hạn mức</small>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?php if (($ncc['trang_thai'] ?? '') === 'qua_han'): ?>
                                        <span style="color:#dc2626; font-weight:600;">Quá hạn (<?= (int)$ncc['so_ngay_tre'] ?> ngày)</span>
                                    <?php else: ?>
                                        Trong hạn
                                    <?php endif; ?>
                                </td>
                                <td class="no-print" style="white-space:nowrap;">
    <button type="button" class="button"
            onclick="const r = document.getElementById('ncc-detail-<?= $idx ?>'); r.hidden = !r.hidden; this.textContent = r.hidden ? 'Chi tiết' : 'Ẩn';">
        Chi tiết
    </button>
    <?php if ((float)$ncc['no_cuoi_ky'] > 0): ?>
        <button type="button" class="button button-primary"
                onclick="quickPaySupplier(<?= (int)$ncc['nha_cung_cap_id'] ?>)">
            Thanh toán
        </button>
    <?php endif; ?>
</td>

                            </tr>

                            <tr id="ncc-detail-<?= $idx ?>" hidden>
    <td colspan="10" style="background:#f8fafc;">
        <?php if ((float)$ncc['phat_sinh'] == 0 && (float)$ncc['da_chi'] == 0): ?>
            <span>Không có giao dịch nhập hàng hoặc thanh toán mới phát sinh trong khoảng thời gian đã chọn.</span>
            <strong> Số dư công nợ tổng hợp: <?= $formatMoney($ncc['no_cuoi_ky']) ?></strong>
        <?php else: ?>
            <strong>Chi tiết đối soát (<?= $escape($ncc['ma_ncc'] . ' - ' . $ncc['ten_ncc']) ?>):</strong>
            Số đơn nhập hàng: <strong><?= (int)($ncc['tong_don_nhap'] ?? 0) ?></strong> |
            Đơn nhập gần nhất: <strong><?= !empty($ncc['ngay_nhap_gan_nhat']) ? date('d/m/Y', strtotime($ncc['ngay_nhap_gan_nhat'])) : '—' ?></strong> |
            Hạn thanh toán: <strong><?= !empty($ncc['ngay_den_han']) ? date('d/m/Y', strtotime($ncc['ngay_den_han'])) : '—' ?></strong> |
            Ngày chi gần nhất: <strong><?= !empty($ncc['ngay_chi_gan_nhat']) ? date('d/m/Y', strtotime($ncc['ngay_chi_gan_nhat'])) : '—' ?></strong> |
            Công thức: <em>Nợ cuối kỳ = Nợ đầu kỳ (<?= $formatMoney($ncc['no_dau_ky'] ?? 0) ?>) + Phát sinh nhập (<?= $formatMoney($ncc['phat_sinh']) ?>) − Đã thanh toán (<?= $formatMoney($ncc['da_chi']) ?>) = <strong><?= $formatMoney($ncc['no_cuoi_ky']) ?></strong></em>
        <?php endif; ?>
    </td>
</tr>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($supplierDebts)): ?>
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:700;">
                            <td colspan="4" style="text-align:right;">TỔNG CỘNG:</td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($supplierDebts, 'no_dau_ky'))) ?></td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($supplierDebts, 'phat_sinh'))) ?></td>
                            <td style="white-space:nowrap;"><?= $formatMoney(array_sum(array_column($supplierDebts, 'da_chi'))) ?></td>
                            <td style="white-space:nowrap; color:#2563eb;"><?= $formatMoney(array_sum(array_column($supplierDebts, 'no_cuoi_ky'))) ?></td>
                            <td></td>
<td class="no-print"></td>

                        </tr>
                    </tfoot>
                <?php endif; ?>
                        </table>
        </div>

        <!-- Phần Kỳ báo cáo & Chữ ký chỉ hiển thị khi In báo cáo -->
        <div class="print-only-block" style="margin-top: 16px;">
            <p style="margin: 0 0 24px; font-style: italic; text-align: center; font-size: 13px;">
                Kỳ báo cáo: Từ ngày <strong><?= date('d/m/Y', strtotime($filters['tu_ngay_ncc'] ?? date('Y-01-01'))) ?></strong>
                đến ngày <strong><?= date('d/m/Y', strtotime($filters['den_ngay_ncc'] ?? date('Y-12-31'))) ?></strong>
            </p>

            <div style="display: flex; justify-content: space-between; text-align: center; padding: 0 48px; font-size: 13px;">
                <div>
                    <p style="margin: 0;">&nbsp;</p>
                    <strong>Người lập biểu</strong><br>
                    <em>(Ký, họ tên)</em>
                </div>
                <div>
                    <p style="margin: 0 0 4px;"><em>Ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></em></p>
                    <strong>Kế toán trưởng</strong><br>
                    <em>(Ký, họ tên)</em>
                </div>
            </div>
        </div>
    </section>

    </section>


        <section class="panel no-print">
        <h2>Lịch sử phiếu chi nhà cung cấp</h2>


        <div style="overflow-x: auto; width: 100%;">
            <table class="accounting-table" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th>Mã phiếu chi</th>
                        <th style="min-width: 180px;">Nhà cung cấp</th>
                        <th>Ngày chi</th>
                        <th>Phương thức</th>
                        <th>Số tiền chi</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($supplierPayments)): ?>
                        <tr>
                            <td colspan="6">Chưa có phiếu chi nào.</td>
                        </tr>
                    <?php else: ?>
    <?php foreach ($supplierPayments as $pc): ?>
        <tr>
            <td style="white-space:nowrap;"><strong><?= $escape($pc['so_phieu_chi']) ?></strong></td>
            <td><?= $escape($pc['ma_ncc'] . ' - ' . $pc['ten_ncc']) ?></td>
            <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime((string)$pc['ngay_chi'])) ?></td>
            <td style="white-space:nowrap;"><?= ($pc['phuong_thuc'] ?? '') === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' ?></td>
            <td style="white-space:nowrap;"><strong><?= $formatMoney($pc['so_tien_chi']) ?></strong></td>
            <td><?= $escape($pc['ghi_chu'] ?: '—') ?></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>

                </tbody>
                        </table>
        </div>

        <div class="print-only-block">
            <p style="margin: 12px 0 16px; font-style: italic; text-align: center;">
                Kỳ báo cáo: Từ ngày <strong><?= date('d/m/Y', strtotime($filters['tu_ngay_ncc'] ?? date('Y-01-01'))) ?></strong>
                đến ngày <strong><?= date('d/m/Y', strtotime($filters['den_ngay_ncc'] ?? date('Y-12-31'))) ?></strong>
            </p>
            <div style="display: flex; justify-content: space-between; margin-top: 28px; text-align: center; padding: 0 40px;">
                <div>
                    <strong>Người lập biểu</strong><br>
                    <em>(Ký, họ tên)</em>
                </div>
                <div>
                    <em>Ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></em><br>
                    <strong>Kế toán trưởng</strong><br>
                    <em>(Ký, họ tên)</em>
                </div>
            </div>
        </div>
    </section>

</div>
<!-- KẾT THÚC TAB 4: CÔNG NỢ NHÀ CUNG CẤP -->

<script>
// 1. Định dạng số tiền tự động có dấu chấm hàng nghìn (VD: 10.000.000)
const formatCurrency = (val) => {
    const digits = String(val).replace(/\D/g, '');
    return digits ? Number(digits).toLocaleString('vi-VN') : '';
};

const amountInput = document.getElementById('so_tien_thu');
const expenseInput = document.getElementById('so_tien_chi');

[amountInput, expenseInput].forEach((input) => {
    if (!input) return;
    if (input.value) input.value = formatCurrency(input.value);
    input.addEventListener('input', () => {
        input.value = formatCurrency(input.value);
    });
});

// 2. Chuyển đổi giữa 4 tab: Phiếu thu, Hóa đơn, Công nợ KH, Công nợ NCC
document.querySelectorAll('[data-tab]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = button.getAttribute('data-tab');

        document.querySelectorAll('[data-tab]').forEach((btn) => btn.classList.remove('active'));
        button.classList.add('active');

        document.querySelectorAll('.tab-content').forEach((panel) => {
            const isMatch = panel.id === target;
            panel.classList.toggle('active', isMatch);
            panel.style.display = isMatch ? 'block' : 'none';
            panel.hidden = !isMatch;
        });
    });
});

// 3. Tìm kiếm khách hàng qua Datalist & tự động lọc hóa đơn nợ + gợi ý số tiền thu
const customerSearchInput = document.getElementById('khach_hang_search');
const customerHiddenId = document.getElementById('khach_hang_id');
const customerDataList = document.getElementById('customer_datalist');
const invoiceSelect = document.getElementById('hoa_don_ban_id');

if (customerSearchInput && customerHiddenId && invoiceSelect) {
    const updateSuggestedAmount = () => {
        const khId = customerHiddenId.value;
        const mode = invoiceSelect.value;
        if (!amountInput) return;

        if (khId === '') {
            amountInput.value = '';
            return;
        }

        if (mode === '-1') {
            let totalDebt = 0;
            Array.from(invoiceSelect.options).forEach((opt) => {
                if (opt.getAttribute('data-khach-hang') === khId) {
                    totalDebt += parseFloat(opt.getAttribute('data-con-no') || '0');
                }
            });
            amountInput.value = totalDebt > 0 ? formatCurrency(totalDebt) : '';
        } else {
            const selected = invoiceSelect.options[invoiceSelect.selectedIndex];
            const conNo = parseFloat(selected?.getAttribute('data-con-no') || '0');
            amountInput.value = conNo > 0 ? formatCurrency(conNo) : '';
        }
    };

    const syncCustomerAndFilterInvoices = () => {
        const typedVal = customerSearchInput.value.trim().toLowerCase();
        let matchedId = '';

        if (customerDataList && typedVal !== '') {
            const options = Array.from(customerDataList.options);
            const exact = options.find((opt) => opt.value.trim().toLowerCase() === typedVal);
            if (exact) {
                matchedId = exact.getAttribute('data-id') || '';
            } else {
                const byCode = options.find((opt) => {
                    const code = opt.value.split('-')[0].trim().toLowerCase();
                    return code === typedVal;
                });
                if (byCode) matchedId = byCode.getAttribute('data-id') || '';
            }
        }

        customerHiddenId.value = matchedId;

        Array.from(invoiceSelect.options).forEach((opt) => {
            if (opt.value === '-1') return;
            const match = matchedId !== '' && opt.getAttribute('data-khach-hang') === matchedId;
            opt.hidden = !match;
            if (!match && opt.selected) {
                invoiceSelect.value = '-1';
            }
        });

        updateSuggestedAmount();
    };

    customerSearchInput.addEventListener('input', syncCustomerAndFilterInvoices);
    customerSearchInput.addEventListener('change', syncCustomerAndFilterInvoices);
    customerSearchInput.addEventListener('blur', syncCustomerAndFilterInvoices);
    invoiceSelect.addEventListener('change', updateSuggestedAmount);
    syncCustomerAndFilterInvoices();
}

// 4. Bộ lọc nhanh Danh sách phiếu thu theo từ khóa và trạng thái
const receiptSearchInput = document.getElementById('filter_receipt_keyword');
const receiptStatusSelect = document.getElementById('filter_receipt_status');
const receiptRows = document.querySelectorAll('#receipts-table tbody tr[data-status]');

const filterReceiptTable = () => {
    const keyword = (receiptSearchInput?.value || '').trim().toLowerCase();
    const status = receiptStatusSelect?.value || '';

    receiptRows.forEach((row) => {
        const matchKeyword = !keyword || (row.getAttribute('data-search') || '').includes(keyword);
        const matchStatus = !status || row.getAttribute('data-status') === status;
        row.hidden = !(matchKeyword && matchStatus);
    });
};
// 5. Ẩn/hiện ô chọn Nhân viên thu hộ theo Nguồn thu
const sourceSelect = document.getElementById('nguon_thu');
const staffWrapper = document.getElementById('sales_staff_wrapper');
const staffSelect = document.getElementById('nhan_vien_ban_hang_id');

if (sourceSelect && staffWrapper) {
    const toggleSalesStaff = () => {
        const isStaffCollect = sourceSelect.value === 'NVBH_NOP_TIEN';
        staffWrapper.style.display = isStaffCollect ? 'block' : 'none';
        if (staffSelect) staffSelect.required = isStaffCollect;
    };
    sourceSelect.addEventListener('change', toggleSalesStaff);
    toggleSalesStaff();
}

window.quickCollectInvoice = (invoiceId, customerName) => {
    const receiptTabBtn = document.querySelector('[data-tab="receipt"]');
    if (receiptTabBtn) receiptTabBtn.click();
    if (customerSearchInput && customerDataList) {
        const matchOpt = Array.from(customerDataList.options).find((o) =>
            o.value.toLowerCase().includes(customerName.toLowerCase())
        );
        if (matchOpt) {
            customerSearchInput.value = matchOpt.value;
            customerSearchInput.dispatchEvent(new Event('input'));
        }
    }
    if (invoiceSelect) {
        invoiceSelect.value = String(invoiceId);
        invoiceSelect.dispatchEvent(new Event('change'));
    }
};
// 6. Xem trước thông tin hóa đơn khi chọn Phiếu xuất kho ở Tab 2
const pxkSelect = document.getElementById('phieu_xuat_kho_id');
const invPreviewBox = document.getElementById('invoice-preview-box');
if (pxkSelect && invPreviewBox) {
    pxkSelect.addEventListener('change', () => {
        const opt = pxkSelect.options[pxkSelect.selectedIndex];
        if (!opt || !opt.value) {
            invPreviewBox.style.display = 'none';
            return;
        }
        document.getElementById('preview-inv-khach').textContent = opt.getAttribute('data-khach-hang') || '—';
        document.getElementById('preview-inv-dh').textContent = opt.getAttribute('data-don-hang') || '—';
        document.getElementById('preview-inv-hang').textContent = Number(opt.getAttribute('data-tien-hang') || 0).toLocaleString('vi-VN') + ' đ';
        document.getElementById('preview-inv-thue').textContent = Number(opt.getAttribute('data-tien-thue') || 0).toLocaleString('vi-VN') + ' đ';
        document.getElementById('preview-inv-tong').textContent = Number(opt.getAttribute('data-tong-cong') || 0).toLocaleString('vi-VN') + ' đ';
        invPreviewBox.style.display = 'block';
    });
}

// 7. Chuyển nhanh từ nút "Thu nợ" ở Tab 3 sang Form Lập phiếu thu ở Tab 1
window.quickCollectDebt = (customerLabel) => {
    const receiptTabBtn = document.querySelector('[data-tab="receipt"]');
    if (receiptTabBtn) receiptTabBtn.click();
    if (customerSearchInput) {
        customerSearchInput.value = customerLabel;
        customerSearchInput.dispatchEvent(new Event('input'));
        customerSearchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
};


window.exportCustomerDebtCSV = () => {
    const table = document.getElementById('customer-debt-table');
    if (!table) return;

    const bodyRows = Array.from(table.querySelectorAll('tbody tr')).filter((r) => !r.id.startsWith('debt-detail-'));
    const lines = [
        '"BÁO CÁO CÔNG NỢ KHÁCH HÀNG"',
        '"STT","Mã KH","Tên khách hàng","Hạn mức nợ","Nợ đầu kỳ","Phát sinh","Đã thu","Nợ cuối kỳ","Hạn thanh toán","Trạng thái"'
    ];

    bodyRows.forEach((tr) => {
        const tds = Array.from(tr.querySelectorAll('td'));
        if (tds.length < 10) return;
        const cols = tds.slice(0, 10).map((td) =>
            '"' + td.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"'
        );
        lines.push(cols.join(','));
    });

    // Thêm dòng TỔNG CỘNG từ tfoot nếu có
    const footRow = table.querySelector('tfoot tr');
    if (footRow) {
        const footTds = Array.from(footRow.querySelectorAll('td'));
        if (footTds.length >= 5) {
            const totalLine = [
                '""', '""', '"TỔNG CỘNG:"', '""',
                '"' + footTds[1].innerText.trim() + '"',
                '"' + footTds[2].innerText.trim() + '"',
                '"' + footTds[3].innerText.trim() + '"',
                '"' + footTds[4].innerText.trim() + '"',
                '""', '""'
            ];
            lines.push(totalLine.join(','));
        }
    }

    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'bao-cao-cong-no-khach-hang.csv';
    link.click();
};


// 8. Đồng bộ tự động 2 chiều giữa ô Mã KH và ô Tên khách hàng ở Tab 3
const filterMaKhInput = document.getElementById('ma_kh');
const filterTenKhInput = document.getElementById('ten_kh');
const filterMaKhList = document.getElementById('filter_ma_kh_list');

if (filterMaKhInput && filterTenKhInput && filterMaKhList) {
    const customerPairs = Array.from(filterMaKhList.options).map((opt) => ({
        code: opt.value.trim(),
        name: opt.textContent.trim(),
    }));

    filterMaKhInput.addEventListener('change', () => {
        const val = filterMaKhInput.value.trim().toLowerCase();
        if (!val) return;
        const found = customerPairs.find((c) => c.code.toLowerCase() === val);
        if (found) filterTenKhInput.value = found.name;
    });

    filterTenKhInput.addEventListener('change', () => {
        const val = filterTenKhInput.value.trim().toLowerCase();
        if (!val) return;
        const found = customerPairs.find((c) => c.name.toLowerCase() === val);
        if (found) filterMaKhInput.value = found.code;
    });
}
// 9. Giữ nguyên vị trí cuộn trang sau khi bấm nút submit hoặc đặt lại bộ lọc
const savedScrollY = sessionStorage.getItem('accounting_scroll_y');
if (savedScrollY !== null) {
    window.scrollTo({ top: parseInt(savedScrollY, 10), behavior: 'instant' });
    sessionStorage.removeItem('accounting_scroll_y');
}

document.querySelectorAll('form, a.button').forEach((el) => {
    const savePos = () => sessionStorage.setItem('accounting_scroll_y', String(window.scrollY));
    if (el.tagName === 'FORM') {
        el.addEventListener('submit', savePos);
    } else {
        el.addEventListener('click', savePos);
    }
});
// 10. Tự động điền số tiền đang nợ khi chọn Nhà cung cấp ở Tab 4
(function () {
    const visibleInput = document.getElementById('ncc_search_input');
    const hiddenId     = document.getElementById('ncc_id');
    const dataList     = document.getElementById('ncc_datalist');

    if (!visibleInput || !hiddenId || !dataList) return;

    const form = visibleInput.closest('form');
    // Tự động tìm ô nhập Số tiền chi bên trong cùng form (bất kể name là so_tien, so_tien_chi hay type="text"/"number")
    const amountInput = form
        ? form.querySelector('input[name*="tien"], input[id*="tien"], input[placeholder*="12.000.000"]')
        : null;

    function fillSupplierAmount(debt) {
        if (!amountInput) return;
        if (debt > 0) {
            // Nếu ô đang dùng type="number" thì điền số nguyên, nếu type="text" thì format dấu chấm phân cách hàng nghìn
            amountInput.value = amountInput.type === 'number'
                ? Math.round(debt)
                : Math.round(debt).toLocaleString('vi-VN');
            amountInput.dispatchEvent(new Event('input', { bubbles: true }));
        } else {
            amountInput.value = '';
        }
    }

    function syncSupplierFromText() {
        const val = visibleInput.value.trim();
        const options = Array.from(dataList.options);
        const matched = options.find(opt => opt.value === val);

        if (matched) {
            hiddenId.value = matched.dataset.id || '';
            const debt = parseFloat(matched.dataset.no || '0');
            fillSupplierAmount(debt);
        } else {
            hiddenId.value = '';
        }
    }

    visibleInput.addEventListener('input', syncSupplierFromText);
    visibleInput.addEventListener('change', syncSupplierFromText);

    if (form) {
        form.addEventListener('submit', function (e) {
            syncSupplierFromText();
            if (!hiddenId.value) {
                e.preventDefault();
                alert('Vui lòng chọn một nhà cung cấp hợp lệ từ danh sách gợi ý.');
                visibleInput.focus();
            }
        });
    }

    // Đồng bộ luôn khi bấm nút "Thanh toán" ở bảng công nợ bên dưới
    window.quickPaySupplier = function (nccId) {
        const options = Array.from(dataList.options);
        const matched = options.find(opt => String(opt.dataset.id) === String(nccId));
        if (matched) {
            visibleInput.value = matched.value;
            hiddenId.value = matched.dataset.id;
            const debt = parseFloat(matched.dataset.no || '0');
            fillSupplierAmount(debt);
            visibleInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            visibleInput.focus();
        }
    };
})();

// 11. Bộ lọc nhanh Báo cáo công nợ nhà cung cấp ở Tab 4
const nccSearchInput = document.getElementById('filter_ncc_keyword');
const nccStatusSelect = document.getElementById('filter_ncc_status');
const nccRows = document.querySelectorAll('#ncc-debt-table tbody tr[data-ncc-status]');

const filterNccTable = () => {
    const keyword = (nccSearchInput?.value || '').trim().toLowerCase();
    const status = nccStatusSelect?.value || '';

    nccRows.forEach((row) => {
        const matchKeyword = !keyword || (row.getAttribute('data-ncc-search') || '').includes(keyword);
        const matchStatus = !status || row.getAttribute('data-ncc-status') === status;
        const isVisible = matchKeyword && matchStatus;
        row.style.display = isVisible ? '' : 'none';

        const detailId = row.getAttribute('data-ncc-detail-id');
        if (!isVisible && detailId) {
            const detailRow = document.getElementById(detailId);
            if (detailRow) detailRow.hidden = true;
        }
    });
};

if (nccSearchInput) nccSearchInput.addEventListener('input', filterNccTable);
if (nccStatusSelect) nccStatusSelect.addEventListener('change', filterNccTable);

function exportSupplierDebtExcel() {
    try {
        const table = document.getElementById('ncc-debt-table');
        if (!table) throw new Error('Không tìm thấy bảng dữ liệu');

        // Clone bảng và bỏ cột Thao tác (cột cuối) + các dòng chi tiết ẩn
        const clone = table.cloneNode(true);
        clone.querySelectorAll('tr[hidden]').forEach(tr => tr.remove());
        clone.querySelectorAll('tr').forEach(tr => {
            if (tr.lastElementChild && tr.lastElementChild.getAttribute('colspan') !== '2') {
                tr.lastElementChild.remove();
            }
        });

        const html = '\uFEFF<html><head><meta charset="UTF-8"></head><body>' + clone.outerHTML + '</body></html>';
        const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'Bao_cao_cong_no_NCC_' + new Date().toISOString().slice(0, 10) + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    } catch (e) {
        alert('Không thể xuất báo cáo. Vui lòng thử lại sau.');
    }
}


if (receiptSearchInput) receiptSearchInput.addEventListener('input', filterReceiptTable);
if (receiptStatusSelect) receiptStatusSelect.addEventListener('change', filterReceiptTable);
</script>
