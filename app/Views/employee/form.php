<?php
require __DIR__ . '/_styles.php';

$isEdit = $mode === 'edit';
$fieldError = static function (array $errors, string $field): string {
    return isset($errors[$field])
        ? '<div class="emp-field-error">' . e($errors[$field]) . '</div>'
        : '';
};
?>

<section class="page-header">
    <div>
        <p class="eyebrow">CHỦ NHÀ PHÂN PHỐI</p>
        <h1><?= $isEdit ? 'Sửa nhân viên' : 'Thêm nhân viên' ?></h1>
    </div>
</section>

<section class="panel emp-form-panel">
    <?php if (!empty($message)): ?>
        <div class="notice emp-notice-error"><?= e($message) ?></div>
    <?php elseif (!empty($errors)): ?>
        <div class="notice emp-notice-error">Vui lòng kiểm tra lại các thông tin bên dưới.</div>
    <?php endif; ?>

    <form class="emp-form" method="POST" action="<?= e($formAction) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <?php if ($isEdit): ?>
            <div>
                <label>Mã nhân viên</label>
                <input type="text" value="<?= e($employee['ma_nhan_vien']) ?>" disabled>
            </div>
        <?php endif; ?>

        <div>
            <label for="ho-ten">Họ tên *</label>
            <input id="ho-ten" type="text" name="ho_ten" maxlength="150"
                   value="<?= e($values['ho_ten']) ?>">
            <?= $fieldError($errors, 'ho_ten') ?>
        </div>

        <div>
            <label for="dia-chi">Địa chỉ</label>
            <input id="dia-chi" type="text" name="dia_chi" maxlength="255"
                   value="<?= e($values['dia_chi']) ?>">
            <?= $fieldError($errors, 'dia_chi') ?>
        </div>

        <div>
            <label for="dien-thoai">Số điện thoại *</label>
            <input id="dien-thoai" type="text" name="dien_thoai" maxlength="30"
                   value="<?= e($values['dien_thoai']) ?>">
            <?= $fieldError($errors, 'dien_thoai') ?>
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" type="text" name="email" maxlength="150"
                   value="<?= e($values['email']) ?>">
            <?= $fieldError($errors, 'email') ?>
        </div>

        <div>
            <label for="ngay-vao-lam">Ngày vào làm</label>
            <input id="ngay-vao-lam" type="date" name="ngay_vao_lam"
                   value="<?= e($values['ngay_vao_lam']) ?>">
            <?= $fieldError($errors, 'ngay_vao_lam') ?>
        </div>

        <div class="emp-actions">
            <button class="button button-primary" type="submit">Lưu</button>
            <a class="button emp-btn-secondary" href="index.php?page=employees">Hủy</a>
        </div>
    </form>
</section>
