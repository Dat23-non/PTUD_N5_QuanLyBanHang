<?php
/** @var array $staff */
/** @var array|null $current */
/** @var array $areas */
/** @var string $selected */
/** @var string|null $message */
/** @var array|null $confirmArea */
/** @var string $formAction */
/** @var string $listUrl */
/** @var string $csrf */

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

    <div class="asg-card">
        <div class="asg-info">
            <strong><?= e($staff['ma_nhan_vien']) ?> - <?= e($staff['ho_ten']) ?></strong><br>
            Khu vực đang phụ trách:
            <?php if ($current !== null): ?>
                <?= e($current['ten_khu_vuc']) ?> (từ <?= e($current['ngay_bat_dau']) ?>)
            <?php else: ?>
                <span class="asg-muted">Chưa phân công</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($message)): ?>
            <div class="asg-alert asg-alert-error"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if ($confirmArea !== null): ?>
            <h2>Xác nhận thay đổi khu vực bán hàng?</h2>
            <p>
                Chuyển <strong><?= e($staff['ho_ten']) ?></strong> từ
                <strong><?= e($current['ten_khu_vuc'] ?? '') ?></strong> sang
                <strong><?= e($confirmArea['ten_khu_vuc']) ?></strong>.
            </p>
            <form method="post" action="<?= e($formAction) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="khu_vuc_id" value="<?= (int) $confirmArea['khu_vuc_id'] ?>">
                <input type="hidden" name="confirm" value="1">
                <div class="asg-actions">
                    <button type="submit" class="asg-btn">Xác nhận</button>
                    <a class="asg-btn asg-btn-light" href="<?= e($listUrl) ?>">Hủy</a>
                </div>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e($formAction) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div class="asg-field">
                    <label for="khu-vuc">Khu vực bán hàng</label>
                    <select id="khu-vuc" name="khu_vuc_id" required>
                        <option value="">-- Chọn khu vực --</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?= (int) $area['khu_vuc_id'] ?>"
                                <?= (string) $area['khu_vuc_id'] === $selected ? 'selected' : '' ?>>
                                <?= e($area['ma_khu_vuc']) ?> - <?= e($area['ten_khu_vuc']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="asg-actions">
                    <button type="submit" class="asg-btn">Xác nhận phân công</button>
                    <a class="asg-btn asg-btn-light" href="<?= e($listUrl) ?>">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
