<?php require __DIR__ . '/_styles.php'; ?>

<section class="page-header">
    <div>
        <p class="eyebrow">CHỦ NHÀ PHÂN PHỐI</p>
        <h1>Chi tiết nhân viên</h1>
    </div>
</section>

<section class="panel">
    <dl class="emp-detail">
        <dt>Mã nhân viên</dt>
        <dd><?= e($employee['ma_nhan_vien']) ?></dd>

        <dt>Họ tên</dt>
        <dd><?= e($employee['ho_ten']) ?></dd>

        <dt>Địa chỉ</dt>
        <dd><?= e($employee['dia_chi'] ?? '') ?></dd>

        <dt>Số điện thoại</dt>
        <dd><?= e($employee['dien_thoai'] ?? '') ?></dd>

        <dt>Email</dt>
        <dd><?= e($employee['email'] ?? '') ?></dd>

        <dt>Ngày vào làm</dt>
        <dd><?= e($employee['ngay_vao_lam'] ?? '') ?></dd>

        <dt>Trạng thái</dt>
        <dd>
            <span class="status-pill">
                <?= e($statusLabels[$employee['trang_thai']] ?? $employee['trang_thai']) ?>
            </span>
        </dd>
    </dl>

    <div class="emp-actions">
        <a class="button button-primary"
           href="index.php?page=employee-edit&id=<?= (int) $employee['nhan_vien_id'] ?>">Sửa</a>
        <?php if ($employee['trang_thai'] !== 'DA_NGHI_VIEC'): ?>
            <a class="button emp-btn-danger"
               href="index.php?page=employee-delete&id=<?= (int) $employee['nhan_vien_id'] ?>">Xóa</a>
        <?php endif; ?>
        <a class="button emp-btn-secondary" href="index.php?page=employees">Quay lại danh sách</a>
    </div>
</section>
