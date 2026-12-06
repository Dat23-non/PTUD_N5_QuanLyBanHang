<?php require __DIR__ . '/_styles.php'; ?>

<section class="page-header">
    <div>
        <p class="eyebrow">CHỦ NHÀ PHÂN PHỐI</p>
        <h1>Xóa nhân viên</h1>
    </div>
</section>

<section class="panel emp-form-panel">
    <dl class="emp-detail">
        <dt>Mã nhân viên</dt>
        <dd><?= e($employee['ma_nhan_vien']) ?></dd>

        <dt>Họ tên</dt>
        <dd><?= e($employee['ho_ten']) ?></dd>

        <dt>Số điện thoại</dt>
        <dd><?= e($employee['dien_thoai'] ?? '') ?></dd>

        <dt>Trạng thái</dt>
        <dd>
            <span class="status-pill">
                <?= e($statusLabels[$employee['trang_thai']] ?? $employee['trang_thai']) ?>
            </span>
        </dd>
    </dl>

    <?php if ($employee['trang_thai'] === 'DA_NGHI_VIEC'): ?>
        <div class="notice emp-notice-error">
            Nhân viên đã ngừng hoạt động, không thể xóa lại.
        </div>
        <a class="button emp-btn-secondary" href="index.php?page=employees">Quay lại danh sách</a>
    <?php else: ?>
        <div class="notice notice-info">
            Xác nhận xóa nhân viên? Nhân viên sẽ chuyển sang trạng thái
            "Ngừng hoạt động", dữ liệu lịch sử vẫn được giữ lại.
        </div>

        <form method="POST"
              action="index.php?page=employee-delete&id=<?= (int) $employee['nhan_vien_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="emp-actions">
                <button class="button emp-btn-danger" type="submit">Xác nhận</button>
                <a class="button emp-btn-secondary" href="index.php?page=employees">Hủy</a>
            </div>
        </form>
    <?php endif; ?>
</section>
