<?php
/** @var array $staff */
/** @var array|null $flash */

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

require __DIR__ . '/_styles.php';
?>
<section>
    <p class="asg-muted">CHỦ NHÀ PHÂN PHỐI</p>
    <h1>Phân công khu vực bán hàng</h1>
    <p class="asg-muted">Chọn nhân viên bán hàng để phân công hoặc đổi khu vực phụ trách.</p>

    <?php if (!empty($flash)): ?>
        <div class="asg-alert asg-alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="asg-card">
        <h2>Nhân viên bán hàng đang hoạt động (<?= count($staff) ?>)</h2>

        <?php if ($staff === []): ?>
            <p class="asg-muted">Chưa có nhân viên bán hàng đang hoạt động.</p>
        <?php else: ?>
            <table class="asg-table">
                <thead>
                <tr>
                    <th>STT</th>
                    <th>Mã NV</th>
                    <th>Họ tên</th>
                    <th>Số điện thoại</th>
                    <th>Khu vực đang phụ trách</th>
                    <th>Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($staff as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($row['ma_nhan_vien']) ?></td>
                        <td><?= e($row['ho_ten']) ?></td>
                        <td><?= e($row['dien_thoai'] ?? '') ?></td>
                        <td>
                            <?php if ($row['ten_khu_vuc'] !== null): ?>
                                <?= e($row['ten_khu_vuc']) ?>
                                <span class="asg-muted">(từ <?= e($row['ngay_bat_dau']) ?>)</span>
                            <?php else: ?>
                                <span class="asg-muted">Chưa phân công</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?page=area-assign&amp;id=<?= (int) $row['nhan_vien_id'] ?>">
                                <?= $row['ten_khu_vuc'] !== null ? 'Đổi khu vực' : 'Phân công' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
