<?php
$base = 'index.php?page=stock-receipt';
$link = static fn (array $query = []): string => $base . ($query ? '&' . http_build_query($query) : '');
$tabs = ['create'=>'Lập phiếu','search'=>'Tìm kiếm','edit'=>'Sửa phiếu','confirm'=>'Xác nhận','report'=>'Báo cáo'];
$titles = ['create'=>'Lập phiếu nhập kho','search'=>'Tìm kiếm phiếu nhập kho','edit'=>'Sửa phiếu nhập kho',
    'confirm'=>'Xác nhận nhập kho','report'=>'Báo cáo tổng hợp nhập kho'];
$states = ['NHAP'=>'Nháp','DA_XAC_NHAN'=>'Hoàn tất','HUY'=>'Đã hủy'];
$shortNumber = static fn (string $number): string => str_starts_with($number, 'DEVKHO-') ? substr($number, 7) : $number;
$quantity = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
$isolated = in_array($screen, ['edit','confirm'], true);
$editable = $canWrite && (!$localPreview || !$receipt || (str_starts_with($receipt['so_phieu_nhap'], 'DEVKHO-')
    && str_starts_with($receipt['so_don_nhap'] ?? '', 'DEVKHO-')));
$showForm = $screen === 'create' || ($screen === 'edit' && $receipt && $receipt['trang_thai'] === 'NHAP');
$hrefReceipt = static function (array $item) use ($link, $screen, $filters): string {
    return $link(['view'=>$screen, 'id'=>$item['phieu_nhap_kho_id']] + $filters) . '#receipt-detail';
};
?>
<link rel="stylesheet" href="assets/css/warehouse.css">
<link rel="stylesheet" href="assets/css/stock-receipt.css">
<div class="warehouse-page receipt-page">
    <p class="warehouse-breadcrumb">Kho hàng <span aria-hidden="true">›</span> Phiếu nhập kho <span aria-hidden="true">›</span> <?= e($tabs[$screen]) ?></p>
    <header class="warehouse-heading">
        <div><h1><?= e($titles[$screen]) ?></h1><?php if ($receipt): ?><span class="warehouse-pill"><?= e($receipt['ten_kho']) ?></span><?php endif; ?></div>
        <?php if ($screen === 'report' && $reportRows): ?>
            <div class="warehouse-actions">
                <button class="button warehouse-secondary" type="button" data-receipt-print>In / Lưu PDF</button>
                <a class="button warehouse-secondary" href="<?= e($link(['view'=>'report','export'=>'csv'] + $filters)) ?>">Tải CSV (Excel)</a>
            </div>
        <?php endif; ?>
    </header>
    <nav class="warehouse-tabs" aria-label="Chức năng nhập kho">
        <?php foreach ($tabs as $key=>$label): ?>
            <a href="<?= e($link(['view'=>$key])) ?>" <?= $key === $screen ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($localPreview && $actorReady): ?><p class="warehouse-message">Chế độ phát triển localhost. <?= $canWrite ? 'Chỉ ghi các chứng từ có mã DEVKHO-.' : 'Chế độ xem dữ liệu.' ?></p><?php endif; ?>
    <?php if ($error): ?><p class="warehouse-message warehouse-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="warehouse-message warehouse-success" role="status"><?= e($success) ?></p><?php endif; ?>
    <?php if ($actorReady): ?>
    <div class="<?= $screen === 'search' || $isolated ? 'warehouse-layout' : '' ?>">
        <?php if ($screen === 'search' || $isolated): ?>
            <aside class="warehouse-card receipt-side">
                <h2><?= $screen === 'search' ? 'Bộ lọc tìm kiếm' : 'Danh sách phiếu' ?></h2>
                <form method="get" class="warehouse-filter">
                    <input type="hidden" name="page" value="stock-receipt">
                    <input type="hidden" name="view" value="<?= e($screen) ?>">
                    <label>Số phiếu nhập<input name="number" maxlength="30" value="<?= e($filters['number']) ?>" placeholder="Nhập số phiếu"></label>
                    <?php if ($screen === 'search'): ?>
                        <label>Từ ngày<input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
                        <label>Đến ngày<input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
                    <?php endif; ?>
                    <?php if ($screen !== 'edit'): ?>
                        <label>Trạng thái<select name="status">
                            <?php foreach (($screen === 'search' ? [''=>'Tất cả'] + $states : array_intersect_key($states, ['NHAP'=>1, 'DA_XAC_NHAN'=>1])) as $key=>$label): ?>
                                <option value="<?= e($key) ?>" <?= $key === $filters['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <?php endif; ?>
                    <div class="warehouse-actions"><a href="<?= e($link(['view'=>$screen])) ?>">Xóa bộ lọc</a><button class="button warehouse-primary">Tìm kiếm</button></div>
                </form>
                <?php if ($isolated): ?>
                    <?php if (!$receipts): ?><p class="muted">Chưa có phiếu phù hợp.</p><?php endif; ?>
                    <div class="receipt-queue">
                    <?php foreach ($receipts as $item): ?>
                        <a href="<?= e($hrefReceipt($item)) ?>" <?= $id === (int) $item['phieu_nhap_kho_id'] ? 'aria-current="true"' : '' ?>>
                            <strong title="<?= e($item['so_phieu_nhap']) ?>"><?= e($shortNumber($item['so_phieu_nhap'])) ?></strong><small><?= e($item['ten_ncc'] ?? '—') ?></small>
                            <small><?= e(substr($item['ngay_nhap'], 0, 10)) ?> · <?= e($states[$item['trang_thai']]) ?></small>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </aside>
        <?php endif; ?>
        <div class="warehouse-content">
        <?php if ($screen === 'search'): ?>
            <section class="warehouse-card">
                <h2>Danh sách kết quả</h2><p class="muted"><?= count($receipts) ?> phiếu nhập kho</p>
                <?php if (!$receipts): ?><p>Không có phiếu nhập kho phù hợp.</p><?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu nhập kho"><table>
                    <thead><tr><th>Số phiếu</th><th>Ngày nhập</th><th>Chứng từ</th><th>Nhà cung cấp</th><th>Kho nhận</th><th>Trạng thái</th></tr></thead>
                    <tbody><?php foreach ($receipts as $item): ?>
                        <tr><td><a href="<?= e($hrefReceipt($item)) ?>" title="<?= e($item['so_phieu_nhap']) ?>" <?= $id === (int) $item['phieu_nhap_kho_id'] ? 'aria-current="true"' : '' ?>><?= e($shortNumber($item['so_phieu_nhap'])) ?></a></td>
                            <td><?= e(substr($item['ngay_nhap'], 0, 10)) ?></td><td title="<?= e($item['so_don_nhap'] ?? '') ?>"><?= e($shortNumber($item['so_don_nhap'] ?? '—')) ?></td>
                            <td><?= e($item['ten_ncc'] ?? '—') ?></td><td><?= e($item['ten_kho']) ?></td><td><span class="warehouse-pill" data-state="<?= e($item['trang_thai']) ?>"><?= e($states[$item['trang_thai']]) ?></span></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div><?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($screen === 'report'): ?>
            <section class="warehouse-card warehouse-filters">
                <h2>Bộ lọc báo cáo</h2>
                <form method="get" class="warehouse-fields">
                    <input type="hidden" name="page" value="stock-receipt">
                    <input type="hidden" name="view" value="report">
                    <input type="hidden" name="run" value="1">
                    <label>Từ ngày<input type="date" name="from" required value="<?= e($filters['from']) ?>"></label>
                    <label>Đến ngày<input type="date" name="to" required value="<?= e($filters['to']) ?>"></label>
                    <?php foreach (['supplier'=>'Nhà cung cấp','product'=>'Mặt hàng'] as $key=>$label): ?>
                        <label><?= e($label) ?><select name="<?= e($key) ?>"><option value="">Tất cả</option>
                            <?php foreach ($options[$key] ?? [] as $option): ?><option value="<?= e($option['id']) ?>" <?= (string) $option['id'] === $filters[$key] ? 'selected' : '' ?>><?= e($option['label']) ?></option><?php endforeach; ?>
                        </select></label>
                    <?php endforeach; ?>
                    <div class="warehouse-actions"><a href="<?= e($link(['view'=>'report'])) ?>">Xóa bộ lọc</a><button class="button warehouse-primary">Xem báo cáo</button></div>
                </form>
            </section>
            <?php if ($reportRequested && !$error): ?>
            <section class="warehouse-card">
                <h2>Kết quả tổng hợp</h2>
                <p class="muted">Phiếu Hoàn tất tại Kho Tổng từ <?= e($filters['from']) ?> đến <?= e($filters['to']) ?>.</p>
                <?php if (!$reportRows): ?><p>Không có dữ liệu nhập kho hoàn tất theo bộ lọc.</p><?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu nhập kho"><table><thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th>SL mua</th><th>SL khuyến mãi</th><th>Tổng nhập</th></tr></thead>
                    <tbody><?php foreach ($reportRows as $row): ?><tr>
                        <td><?= e($row['ma_hang']) ?></td><td><?= e($row['ten_hang']) ?></td><td><?= e($row['ten_don_vi']) ?></td>
                        <td><?= e($quantity($row['bought'])) ?></td><td><?= e($quantity($row['bonus'])) ?></td>
                        <td class="warehouse-total"><?= e($quantity($row['received'])) ?></td>
                    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            </section>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($showForm): ?>
            <?php if ($screen === 'create' && !$reference): ?>
            <section class="warehouse-card">
                <h2>Thông tin phiếu nhập</h2>
                <form method="get" class="warehouse-fields">
                    <input type="hidden" name="page" value="stock-receipt"><input type="hidden" name="view" value="create">
                    <label>Số phiếu nhập<input name="number" required maxlength="30" value="<?= e($form['number']) ?>" placeholder="VD: PN-04"></label>
                    <label>Ngày nhập kho<input type="date" name="date" value="<?= e($form['date']) ?>"></label>
                    <label>Kho nhận<input readonly value="<?= e($warehouse['ten_kho'] ?? 'Chưa có Kho Tổng hợp lệ') ?>"></label>
                    <div class="receipt-order-picker" data-order-picker>
                        <label for="receipt-order">Đơn nhập hàng</label>
                        <div class="receipt-order-control">
                            <input id="receipt-order" name="order" required maxlength="30" value="<?= e($form['order']) ?>"
                                autocomplete="off" placeholder="Nhập số đơn">
                            <?php if ($orders): ?>
                            <button class="receipt-order-toggle" type="button" aria-controls="receipt-orders"
                                aria-expanded="false" data-order-toggle hidden>Chọn đơn <span aria-hidden="true">⌄</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="receipt-order-list" id="receipt-orders" role="group" aria-label="Đơn nhập hàng đã ghi nhận" hidden>
                        <?php foreach ($orders as $order): ?>
                            <?php $orderCode = $localPreview ? $shortNumber($order['so_don_nhap']) : $order['so_don_nhap']; ?>
                            <button type="button" class="receipt-order-option" data-order-code="<?= e($orderCode) ?>"
                                data-order-search="<?= e($order['so_don_nhap'] . ' ' . $order['ten_ncc']) ?>">
                                <strong><?= e($orderCode) ?></strong>
                                <span><?= e($order['ten_ncc']) ?></span>
                                <time datetime="<?= e($order['ngay_lap']) ?>"><?= e($order['ngay_lap']) ?></time>
                            </button>
                        <?php endforeach; ?>
                            <p class="receipt-order-empty" role="status" data-order-empty hidden>Không có đơn khớp. Bạn có thể nhập mã trực tiếp.</p>
                        </div>
                    </div>
                    <button class="button warehouse-primary" <?= !$warehouse ? 'disabled' : '' ?>>Lấy hàng từ đơn</button>
                    <?php if (!$orders): ?><p>Chưa có đơn nhập hàng đã ghi nhận.</p><?php endif; ?>
                </form>
            </section>
            <?php endif; ?>
            <?php if ($reference): ?>
            <form method="post" id="receipt-detail" action="<?= e($link(['view'=>$screen])) ?>" class="receipt-draft" data-receipt-form>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= e($id ?? '') ?>">
                <input type="hidden" name="order" value="<?= e($form['order']) ?>">
                <div class="receipt-reference-layout">
                    <section class="warehouse-card">
                        <h2><?= $screen === 'edit' ? 'Thông tin chung' : 'Thông tin phiếu nhập' ?></h2>
                        <div class="warehouse-fields">
                            <?php if ($receipt): ?>
                                <label>Số phiếu<input readonly title="<?= e($receipt['so_phieu_nhap']) ?>" value="<?= e($shortNumber($receipt['so_phieu_nhap'])) ?>"></label>
                            <?php else: ?>
                                <label>Số phiếu<input name="number" required maxlength="30" value="<?= e($form['number']) ?>" placeholder="VD: PN-04"></label>
                            <?php endif; ?>
                            <label>Ngày nhập<input type="date" name="date" required value="<?= e($form['date']) ?>"></label>
                        </div>
                        <label>Ghi chú phiếu<textarea name="note" rows="3" maxlength="1000"><?= e($form['note']) ?></textarea></label>
                    </section>
                    <aside class="warehouse-card">
                        <h2>Chi tiết tham chiếu</h2>
                        <dl class="receipt-metadata"><dt>Nhà cung cấp</dt><dd><?= e($reference['ten_ncc']) ?></dd>
                            <dt>Đơn nhập hàng</dt><dd title="<?= e($reference['so_don_nhap']) ?>"><?= e($shortNumber($reference['so_don_nhap'])) ?></dd>
                            <dt>Ngày chứng từ</dt><dd><?= e($reference['ngay_lap']) ?></dd>
                            <dt>Kho nhận</dt><dd><?= e($receipt['ten_kho'] ?? $warehouse['ten_kho'] ?? '—') ?></dd></dl>
                        <?php if ($screen === 'create'): ?>
                            <a data-receipt-discard href="<?= e($link(['view'=>'create','number'=>$form['number'],'date'=>$form['date']])) ?>">Đổi chứng từ tham chiếu</a>
                        <?php endif; ?>
                    </aside>
                </div>
                <section class="warehouse-card">
                    <h2>Danh sách hàng hóa</h2>
                    <?php if (!$orderLines): ?><p>Đơn tham chiếu chưa có dòng hàng.</p><?php else: ?>
                    <p class="muted">Đối chiếu số trên đơn, chọn hàng đã nhận và nhập số lượng thực tế.</p>
                    <?php if ($demoOrder ?? false): ?>
                        <button type="button" class="button warehouse-secondary" data-fill-demo hidden>Dùng số lượng trên đơn demo</button>
                    <?php endif; ?>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu nhập kho"><table>
                        <thead><tr><th>Chọn</th><th>Mặt hàng</th><th>ĐVT</th><th>Trên đơn<br><small>Mua + KM</small></th><th>Mua thực nhận</th><th>KM thực nhận</th><th>Tổng thực nhận</th><th>Ghi chú</th></tr></thead>
                        <tbody><?php foreach ($orderLines as $line):
                            $lineId = (int) $line['chi_tiet_don_nhap_hang_id'];
                            $entry = $form['lines'][$lineId] ?? [];
                            $bought = $entry['bought'] ?? '';
                            $bonus = $entry['bonus'] ?? '';
                            $selected = ($entry['selected'] ?? '') === '1';
                        ?><tr data-receipt-line data-ordered-bought="<?= e($line['so_luong']) ?>" data-ordered-bonus="<?= e($line['so_luong_khuyen_mai']) ?>">
                            <td><input type="checkbox" name="lines[<?= $lineId ?>][selected]" value="1" aria-label="<?= e('Chọn ' . $line['ma_hang']) ?>" <?= $selected ? 'checked' : '' ?>></td>
                            <td><strong><?= e($line['ten_hang']) ?></strong><small><?= e($line['ma_hang']) ?></small></td><td><?= e($line['ten_don_vi']) ?></td>
                            <td><?= e($quantity($line['so_luong'])) ?> + <?= e($quantity($line['so_luong_khuyen_mai'])) ?></td>
                            <td><input type="number" name="lines[<?= $lineId ?>][bought]" min="0" step="0.001" aria-label="<?= e('Mua thực nhận ' . $line['ma_hang']) ?>" value="<?= e($bought) ?>"></td>
                            <td><input type="number" name="lines[<?= $lineId ?>][bonus]" min="0" step="0.001" aria-label="<?= e('Khuyến mãi thực nhận ' . $line['ma_hang']) ?>" value="<?= e($bonus) ?>"></td>
                            <td><output class="warehouse-total"><?= e($quantity($selected ? (float) $bought + (float) $bonus : 0)) ?></output></td>
                            <td><input name="lines[<?= $lineId ?>][note]" aria-label="Ghi chú hàng" maxlength="255" value="<?= e($entry['note'] ?? '') ?>"></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <div class="warehouse-actions"><a data-receipt-discard href="<?= e($link(['view'=>$screen])) ?>">Thoát</a>
                        <?php if ($editable && ($receipt || $warehouse)): ?><button class="button warehouse-primary"><?= $receipt ? 'Lưu thay đổi' : 'Lưu nháp' ?></button><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </section>
            </form>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($receipt && !$showForm): ?>
            <section class="warehouse-card" id="receipt-detail">
                <div class="warehouse-heading"><h2>Thông tin chứng từ</h2><span class="warehouse-pill" data-state="<?= e($receipt['trang_thai']) ?>"><?= e($states[$receipt['trang_thai']]) ?></span></div>
                <dl class="receipt-metadata">
                    <dt>Số phiếu</dt><dd title="<?= e($receipt['so_phieu_nhap']) ?>"><?= e($shortNumber($receipt['so_phieu_nhap'])) ?></dd>
                    <dt>Ngày nhập</dt><dd><?= e($receipt['ngay_nhap']) ?></dd>
                    <dt>Chứng từ tham chiếu</dt><dd title="<?= e($receipt['so_don_nhap'] ?? '') ?>"><?= e($shortNumber($receipt['so_don_nhap'] ?? '—')) ?></dd>
                    <dt>Nhà cung cấp</dt><dd><?= e($receipt['ten_ncc'] ?? '—') ?></dd>
                    <dt>Kho nhận</dt><dd><?= e($receipt['ten_kho']) ?></dd>
                    <dt>Ghi chú</dt><dd><?= e($receipt['ghi_chu'] ?: '—') ?></dd>
                    <?php if ($receipt['xac_nhan_luc']): ?><dt>Người xác nhận</dt><dd><?= e($receipt['nguoi_xac_nhan'] ?? '—') ?> · <?= e($receipt['xac_nhan_luc']) ?></dd><?php endif; ?>
                </dl>
            </section>
            <section class="warehouse-card">
                <h2>Chi tiết dòng hàng</h2>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Bảng dữ liệu nhập kho"><table>
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th>Mua thực nhận</th><th>KM thực nhận</th><th>Tổng thực nhận</th></tr></thead>
                    <tbody><?php foreach ($lines as $line): ?><tr>
                        <td><?= e($line['ma_hang']) ?></td><td><?= e($line['ten_hang']) ?></td><td><?= e($line['ten_don_vi']) ?></td>
                        <td><?= e($quantity($line['so_luong_thuc_nhap'])) ?></td><td><?= e($quantity($line['so_luong_khuyen_mai'])) ?></td>
                        <td class="warehouse-total"><?= e($quantity((float) $line['so_luong_thuc_nhap'] + (float) $line['so_luong_khuyen_mai'])) ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
                <?php if ($receipt['trang_thai'] === 'NHAP' && $screen === 'search'): ?>
                    <div class="warehouse-actions"><a href="<?= e($link(['view'=>'edit','id'=>$id])) ?>">Sửa phiếu</a>
                        <a class="button warehouse-primary" href="<?= e($link(['view'=>'confirm','id'=>$id])) ?>">Đối chiếu và xác nhận</a></div>
                <?php elseif ($receipt['trang_thai'] === 'NHAP' && $screen === 'confirm' && $editable && $lines): ?>
                    <form method="post" action="<?= e($link(['view'=>'confirm'])) ?>" class="receipt-confirm">
                        <input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <label><input type="checkbox" name="confirm" value="yes" required> Tôi đã đối chiếu hàng thực nhận. Khi xác nhận, hàng sẽ được cộng tồn và phiếu được khóa sửa.</label>
                        <div class="warehouse-actions"><a href="<?= e($link(['view'=>'confirm'])) ?>">Đóng</a><button class="button warehouse-primary">Xác nhận nhập kho</button></div>
                    </form>
                <?php endif; ?>
            </section>
        <?php elseif ($isolated && !$showForm && !$error): ?>
            <section class="warehouse-card"><h2>Chọn một phiếu</h2><p class="muted">Chọn ở danh sách bên cạnh để <?= $screen === 'edit' ? 'sửa phiếu nháp' : 'đối chiếu chứng từ và các dòng hàng' ?>.</p></section>
        <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="assets/js/stock-receipt.js" defer></script>
