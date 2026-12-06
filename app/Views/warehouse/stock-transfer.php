<?php
$money = static fn ($value): string => number_format((float) $value, 2, ',', '.');
$quantityText = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
$base = 'index.php?page=stock-transfer';
$url = static fn (array $params): string => $base . '&' . http_build_query($params);
$tabs = ['create'=>'Lập phiếu', 'search'=>'Tìm kiếm', 'edit'=>'Sửa phiếu', 'confirm'=>'Xác nhận', 'report'=>'Báo cáo'];
$titles = ['create'=>'Lập phiếu chuyển kho', 'search'=>'Tìm kiếm phiếu chuyển kho', 'edit'=>'Sửa phiếu chuyển kho',
    'confirm'=>'Xác nhận chuyển kho', 'report'=>'Báo cáo tổng hợp chuyển kho'];
$states = ['NHAP'=>'Nháp', 'DA_XAC_NHAN'=>'Đã xác nhận', 'HUY'=>'Đã hủy'];
$editing = $editing ?? false;
$renderLine = static function (array $line, string $index) use ($products): void {
    ?>
    <tr class="st-line">
        <td><label class="st-sr-only" for="st-product-<?= e($index) ?>">Mặt hàng</label>
            <select id="st-product-<?= e($index) ?>" name="lines[<?= e($index) ?>][product_id]" class="st-product" required>
                <option value="">Chọn mặt hàng</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= e($product['hang_hoa_id']) ?>"
                        data-unit="<?= e($product['ten_don_vi']) ?>" data-stock="<?= e($product['so_luong_ton']) ?>"
                        <?= (string) $line['product_id'] === (string) $product['hang_hoa_id'] ? 'selected' : '' ?>>
                        <?= e($product['ma_hang'] . ' · ' . $product['ten_hang']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="st-unit">—</td><td class="st-stock st-number">—</td>
        <td><label class="st-sr-only" for="st-quantity-<?= e($index) ?>">Số lượng chuyển</label>
            <input id="st-quantity-<?= e($index) ?>" class="st-quantity" name="lines[<?= e($index) ?>][quantity]"
                type="number" min="1" max="999999999999" step="1" value="<?= e($line['quantity']) ?>" required></td>
        <td><label class="st-sr-only" for="st-price-<?= e($index) ?>">Đơn giá ghi nhận</label>
            <input id="st-price-<?= e($index) ?>" class="st-price" name="lines[<?= e($index) ?>][unit_price]"
                type="number" min="0" max="9999999999999.99" step="0.01" value="<?= e($line['unit_price']) ?>" required></td>
        <td class="st-amount st-number">0,00</td>
        <td><button class="st-remove button warehouse-secondary" type="button" aria-label="Bỏ dòng hàng">Bỏ</button></td>
    </tr>
    <?php
};
?>
<link rel="stylesheet" href="assets/css/warehouse.css">
<link rel="stylesheet" href="assets/css/stock-transfer.css">
<div class="warehouse-page st-page">
    <p class="warehouse-breadcrumb">Kho hàng <span aria-hidden="true">›</span> Phiếu chuyển kho <span aria-hidden="true">›</span> <?= e($tabs[$screen]) ?></p>
    <header class="warehouse-heading">
        <h1><?= e($titles[$screen]) ?></h1>
        <?php if ($transfer): ?><span class="warehouse-pill" data-state="<?= e($transfer['trang_thai']) ?>"><?= e($states[$transfer['trang_thai']]) ?></span><?php endif; ?>
        <?php if ($screen === 'report' && $reportRows && !$error): ?>
            <div class="warehouse-actions">
                <button type="button" class="button warehouse-secondary" data-st-print>In / Lưu PDF</button>
                <a class="button warehouse-secondary" href="<?= e($url(['view'=>'report','export'=>'csv'] + $filters)) ?>">Tải CSV (Excel)</a>
            </div>
        <?php endif; ?>
    </header>
    <nav class="warehouse-tabs" aria-label="Chức năng chuyển kho">
        <?php foreach ($tabs as $tab => $label): ?>
            <a href="<?= e($url(['view'=>$tab])) ?>" <?= $screen === $tab ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($error): ?><div class="notice st-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (isset($message)): ?><div class="notice st-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php $searchLayout = $actor && $screen === 'search'; ?>
    <div class="<?= $searchLayout ? 'warehouse-layout' : '' ?>">
    <?php if ($actor && in_array($screen, ['search','report'], true)): ?>
        <section class="warehouse-card warehouse-filters">
            <h2><?= $screen === 'report' ? 'Bộ lọc báo cáo' : 'Bộ lọc tìm kiếm' ?></h2>
            <form method="get" action="index.php">
                <input type="hidden" name="page" value="stock-transfer">
                <input type="hidden" name="view" value="<?= e($screen) ?>">
                <?php if ($screen === 'report'): ?><input type="hidden" name="run" value="1"><?php endif; ?>
                <div class="<?= $searchLayout ? 'warehouse-filter' : 'warehouse-fields' ?>">
                    <?php if ($screen === 'search'): ?>
                        <div><label for="st-filter-number">Số phiếu chuyển</label><input id="st-filter-number" name="number" maxlength="30" placeholder="Nhập số phiếu" value="<?= e($filters['number']) ?>"></div>
                        <div><label for="st-filter-status">Trạng thái</label><select id="st-filter-status" name="status">
                            <option value="">Tất cả</option>
                            <?php foreach ($states as $value=>$label): ?><option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select></div>
                    <?php endif; ?>
                    <?php foreach (['from'=>'Từ ngày','to'=>'Đến ngày'] as $key=>$label): ?>
                        <div><label for="st-filter-<?= e($key) ?>"><?= e($label) ?></label><input id="st-filter-<?= e($key) ?>" name="<?= e($key) ?>" type="date" value="<?= e($filters[$key]) ?>" <?= $screen === 'report' ? 'required' : '' ?>></div>
                    <?php endforeach; ?>
                    <?php if ($screen === 'report'): foreach (['source'=>'Kho gửi','destination'=>'Kho nhận'] as $key=>$label): ?>
                        <div><label for="st-filter-<?= e($key) ?>"><?= e($label) ?></label><select id="st-filter-<?= e($key) ?>" name="<?= e($key) ?>">
                            <option value="">Tất cả các kho</option>
                            <?php foreach ($sources as $warehouse): ?><option value="<?= e($warehouse['kho_id']) ?>" <?= $filters[$key] === (string) $warehouse['kho_id'] ? 'selected' : '' ?>><?= e($warehouse['ten_kho']) ?></option><?php endforeach; ?>
                        </select></div>
                    <?php endforeach; endif; ?>
                </div>
                <div class="warehouse-actions"><a href="<?= e($url(['view'=>$screen])) ?>">Xóa bộ lọc</a><button class="button warehouse-primary"><?= $screen === 'report' ? 'Xem báo cáo' : 'Tìm kiếm' ?></button></div>
            </form>
        </section>
    <?php endif; ?>
    <div class="warehouse-content">
    <?php if ($actor && ($screen === 'search' || (in_array($screen, ['edit','confirm'], true) && !$transfer))): ?>
        <section class="warehouse-card">
            <h2><?= $screen === 'search' ? 'Danh sách kết quả' : 'Chọn phiếu Nháp' ?></h2>
            <?php if ($matches): ?><p class="muted"><?= count($matches) ?> phiếu chuyển kho</p><?php endif; ?>
            <?php if (!$matches): ?><p>Không có phiếu phù hợp.</p><?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu chuyển kho"><table>
                    <thead><tr><th>Mã phiếu</th><th>Ngày chuyển</th><th>Kho gửi</th><th>Kho nhận</th><th>Trạng thái</th></tr></thead>
                    <tbody><?php foreach ($matches as $item): ?><tr>
                        <td><a href="<?= e($url(['view'=>$screen,'id'=>$item['phieu_chuyen_kho_id']] + $filters)) ?>#st-detail" <?= $transfer && $transfer['phieu_chuyen_kho_id'] === $item['phieu_chuyen_kho_id'] ? 'aria-current="true"' : '' ?>><?= e($item['ma_chuyen_kho']) ?></a></td>
                        <td><?= e(substr($item['ngay_chuyen'], 0, 10)) ?></td><td><?= e($item['kho_xuat']) ?></td>
                        <td><?= e($item['kho_nhap']) ?></td><td><span class="warehouse-pill" data-state="<?= e($item['trang_thai']) ?>"><?= e($states[$item['trang_thai']]) ?></span></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($actor && $screen === 'report' && $reportRequested && !$error): ?>
        <section class="warehouse-card">
            <h2>Kết quả tổng hợp</h2>
            <p class="muted">Phiếu đã xác nhận từ <?= e($filters['from']) ?> đến <?= e($filters['to']) ?>.</p>
            <?php if (!$reportRows): ?><p>Không có dữ liệu theo bộ lọc.</p><?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu chuyển kho"><table>
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th>Số lượng chuyển</th><th>Giá trị tham chiếu (đ)</th></tr></thead>
                    <tbody><?php foreach ($reportRows as $row): ?><tr>
                        <td><?= e($row['ma_hang']) ?></td><td><?= e($row['ten_hang']) ?></td><td><?= e($row['ten_don_vi']) ?></td>
                        <td><?= e($quantityText($row['so_luong'])) ?></td><td><?= e($money($row['tong_gia_tri'])) ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($transfer && !$editing): ?>
        <section class="warehouse-card" id="st-detail">
            <div class="warehouse-heading"><h2><?= e($transfer['ma_chuyen_kho']) ?></h2><a class="button warehouse-secondary" href="index.php?page=stock-transfer">Lập phiếu mới</a></div>
            <dl class="st-details">
                <div><dt>Kho xuất</dt><dd><?= e($transfer['kho_xuat']) ?></dd></div>
                <div><dt>Kho nhận</dt><dd><?= e($transfer['kho_nhap']) ?></dd></div>
                <div><dt>Ngày chuyển</dt><dd><?= e(date('d/m/Y', strtotime($transfer['ngay_chuyen']))) ?></dd></div>
                <div><dt>Người lập</dt><dd><?= e($transfer['nguoi_lap']) ?></dd></div>
                <?php if ($transfer['xac_nhan_luc']): ?><div><dt>Xác nhận bởi</dt><dd><?= e($transfer['nguoi_xac_nhan'] ?? '—') ?> · <?= e($transfer['xac_nhan_luc']) ?></dd></div><?php endif; ?>
            </dl>
            <p class="st-note"><strong>Ghi chú:</strong> <?= e($transfer['ghi_chu'] ?: 'Không có') ?></p>
        </section>
        <section class="warehouse-card">
            <h2>Chi tiết hàng chuyển</h2>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu chuyển kho"><table>
                <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Đơn vị</th><th class="st-number">Số lượng</th><th class="st-number">Đơn giá (đ)</th><th class="st-number">Thành tiền (đ)</th></tr></thead>
                <tbody><?php foreach ($transfer['lines'] as $line): ?><tr>
                    <td><?= e($line['ma_hang']) ?></td><td><?= e($line['ten_hang']) ?></td><td><?= e($line['ten_don_vi']) ?></td>
                    <td class="st-number"><?= e($quantityText($line['so_luong'])) ?></td>
                    <td class="st-number"><?= e($money($line['don_gia_ghi_nhan'])) ?></td><td class="st-number"><?= e($money($line['thanh_tien'])) ?></td>
                </tr><?php endforeach; ?></tbody>
            </table></div>
            <div class="st-summary"><span><?= count($transfer['lines']) ?> mặt hàng</span><div>Tổng giá trị tham chiếu <strong><?= e($money($transfer['tong_gia_tri'])) ?> đ</strong></div></div>
            <?php if ($transfer['trang_thai'] === 'NHAP'): ?>
                <?php $detailId = (int) $transfer['phieu_chuyen_kho_id']; ?>
                <?php if ($screen === 'confirm'): ?>
                    <form method="post" action="<?= e($url(['view'=>'confirm','id'=>$detailId])) ?>" class="st-confirm">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="reviewed_version" value="<?= e(\App\Services\StockTransferService::reviewVersion($transfer)) ?>">
                        <label><input type="checkbox" name="confirm" value="yes" required> Tôi đã đối chiếu hàng chuyển. Xác nhận sẽ trừ kho gửi, cộng kho nhận và khóa sửa phiếu.</label>
                        <div class="warehouse-actions"><a href="<?= e($url(['view'=>'confirm'])) ?>">Về danh sách</a><button class="button warehouse-primary">Xác nhận chuyển kho</button></div>
                    </form>
                <?php else: ?>
                    <div class="warehouse-actions"><a class="button warehouse-secondary" href="<?= e($url(['view'=>'edit','id'=>$detailId])) ?>">Sửa phiếu</a>
                        <?php if ($screen !== 'confirm'): ?><a class="button warehouse-primary" href="<?= e($url(['view'=>'confirm','id'=>$detailId])) ?>">Đối chiếu và xác nhận</a><?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php elseif ($actor && $sources && ($screen === 'create' || $editing)): ?>
        <form id="st-form" method="post" action="<?= e($editing ? $url(['view'=>'edit','id'=>$transfer['phieu_chuyen_kho_id']]) : $base) ?>" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">
            <input type="hidden" name="operation" value="save-draft">
            <section class="warehouse-card">
                <div class="warehouse-heading"><h2>Thông tin phiếu chuyển</h2><span class="muted">Người lập: <?= e($editing ? $transfer['nguoi_lap'] : $actor['ho_ten']) ?></span></div>
                <div class="warehouse-fields">
                    <?php if ($editing): ?>
                    <div><label>Kho gửi<input readonly value="<?= e($transfer['kho_xuat']) ?>"></label><input type="hidden" name="source_id" value="<?= e($form['source_id']) ?>"></div>
                    <div><label>Kho nhận<input readonly value="<?= e($transfer['kho_nhap']) ?>"></label><input type="hidden" name="destination_id" value="<?= e($form['destination_id']) ?>"></div>
                    <?php else: ?>
                    <div><label for="st-source">Kho gửi</label>
                        <select id="st-source" name="source_id" required>
                            <?php if (!$source): ?><option value="">Chọn kho gửi</option><?php endif; ?>
                            <?php foreach ($sources as $warehouse): ?>
                                <option value="<?= e($warehouse['kho_id']) ?>" <?= (string) $warehouse['kho_id'] === $form['source_id'] ? 'selected' : '' ?>><?= e($warehouse['ten_kho']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div><label for="st-destination">Kho nhận <span class="st-required">*</span></label>
                        <select id="st-destination" name="destination_id" required><option value="">Chọn kho NVBH nhận hàng</option>
                            <?php foreach ($destinations as $destination): ?><option value="<?= e($destination['kho_id']) ?>" <?= (string) $form['destination_id'] === (string) $destination['kho_id'] ? 'selected' : '' ?>><?= e($destination['ten_kho'] . ' · ' . $destination['ho_ten'] . ' · ' . implode(', ', $destination['regions'])) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div><label for="st-date">Ngày chuyển <span class="st-required">*</span></label><input id="st-date" type="date" min="1000-01-01" max="9999-12-31" name="transfer_date" value="<?= e($form['transfer_date']) ?>" required></div>
                    <div class="warehouse-full"><button class="button warehouse-secondary" type="submit" name="reload_warehouses" value="1" formnovalidate>Cập nhật kho và hàng</button> <small class="muted">Bấm sau khi đổi kho gửi hoặc ngày chuyển.</small></div>
                    <div class="warehouse-full"><label for="st-note">Ghi chú</label><textarea id="st-note" name="note" rows="2" maxlength="1000" placeholder="Nội dung điều chuyển, lưu ý giao nhận…"><?= e($form['note']) ?></textarea></div>
                </div>
            </section>
            <section class="warehouse-card">
                <div class="warehouse-heading"><h2>Danh sách hàng hóa</h2><button id="st-add" class="button warehouse-secondary" type="button">+ Thêm mặt hàng</button></div>
                <p class="muted">Nhập số lượng nguyên theo đơn vị cơ sở và đơn giá tham chiếu.</p>
                <div id="st-client-error" class="notice st-error" role="alert" hidden></div>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu chuyển kho"><table class="st-lines-table">
                    <thead><tr><th>Mặt hàng <span class="st-required">*</span></th><th>Đơn vị</th><th class="st-number">Tồn kho gửi</th><th>Số lượng <span class="st-required">*</span></th><th>Đơn giá (đ) <span class="st-required">*</span></th><th class="st-number">Thành tiền (đ)</th><th></th></tr></thead>
                    <tbody id="st-lines"><?php foreach ($form['lines'] as $index => $line) { $renderLine($line, (string) $index); } ?></tbody>
                </table></div>
                <?php if (!$destinations): ?><div class="notice st-error">Chưa có kho NVBH khác kho gửi với phân công khu vực hiệu lực vào ngày chuyển.</div><?php endif; ?>
                <?php if (!$products): ?><div class="notice st-error">Chưa có hàng hóa và dữ liệu tồn tại kho gửi.</div><?php endif; ?>
                <div class="st-summary"><span id="st-count" aria-live="polite">0 mặt hàng</span><div>Tổng giá trị tham chiếu <strong id="st-total" aria-live="polite">0,00 đ</strong></div></div>
            </section>
            <div class="st-actions"><p class="muted">Lưu nháp chưa trừ kho xuất và chưa cộng kho nhận.</p><div><a id="st-exit" class="button warehouse-secondary" href="<?= e($url(['view'=>'search'])) ?>">Thoát</a><button id="st-save" class="button warehouse-primary" type="submit" <?= !$products || (!$editing && !$destinations) ? 'disabled' : '' ?>><?= $editing ? 'Lưu thay đổi' : 'Lưu nháp' ?></button></div></div>
        </form>
        <template id="st-row-template"><?php $renderLine(['product_id' => '', 'quantity' => '', 'unit_price' => ''], '__INDEX__'); ?></template>
        <noscript><div class="notice notice-info">Bật JavaScript để thêm nhiều dòng hàng và xem tổng tiền trước khi lưu. Server vẫn kiểm tra dữ liệu và tính tiền khi lưu.</div></noscript>
    <?php elseif (!$actor || $screen === 'create'): ?>
        <section class="warehouse-card"><h2>Chưa thể lập phiếu</h2><p class="muted">Cần tài khoản thủ kho hợp lệ và dữ liệu kho, hàng hóa được thiết lập trước khi lập phiếu.</p><a class="button warehouse-primary" href="index.php?page=login">Đăng nhập</a></section>
    <?php endif; ?>
    </div>
    </div>
</div>
<script src="assets/js/stock-transfer.js" defer></script>
