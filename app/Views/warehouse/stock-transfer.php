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