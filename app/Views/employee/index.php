<?php require __DIR__ . '/_styles.php'; ?>

<section class="page-header">
    <div>
        <p class="eyebrow">CHỦ NHÀ PHÂN PHỐI</p>
        <h1>Quản lý nhân viên</h1>
        <p class="page-description">
            Tìm kiếm, thêm, sửa và ngừng hoạt động nhân viên thuộc nhà phân phối.
        </p>
    </div>
</section>

<section class="panel">
    <?php if (!empty($flash)): ?>
        <div class="notice emp-notice-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="panel-heading">
        <h2>Tìm kiếm nhân viên</h2>
        <a class="button button-primary" href="index.php?page=employee-create">
            + Thêm nhân viên
        </a>
    </div>

    <form class="filter-form" method="GET" action="index.php">
        <input type="hidden" name="page" value="employees">

        <div>
            <label for="f-ma">Mã nhân viên</label>
            <input id="f-ma" type="text" name="ma" value="<?= e($filters['ma']) ?>">
        </div>

        <div>
            <label for="f-ho-ten">Họ tên</label>
            <input id="f-ho-ten" type="text" name="ho_ten" value="<?= e($filters['ho_ten']) ?>">
        </div>

        <div>
            <label for="f-dien-thoai">Số điện thoại</label>
            <input id="f-dien-thoai" type="text" name="dien_thoai" value="<?= e($filters['dien_thoai']) ?>">
        </div>

        <div>
            <label for="f-trang-thai">Trạng thái</label>
            <select id="f-trang-thai" name="trang_thai">
                <option value="">Tất cả</option>
                <?php foreach ($statusLabels as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $filters['trang_thai'] === $code ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="button button-primary" type="submit">Tìm kiếm</button>
        <a class="button emp-btn-secondary" href="index.php?page=employees">Xóa bộ lọc</a>
    </form>
</section>

<section class="panel">
    <h2>Danh sách nhân viên (<?= count($employees) ?>)</h2>

    <?php if (empty($employees)): ?>
        <div class="empty-state">
            <?= $isSearching
                ? 'Không tìm thấy nhân viên phù hợp'
                : 'Chưa có nhân viên nào.' ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
                        <th>Số điện thoại</th>
                        <th>Email</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $index => $employee): ?>
                        <?php $id = (int) $employee['nhan_vien_id']; ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($employee['ma_nhan_vien']) ?></td>
                            <td><?= e($employee['ho_ten']) ?></td>
                            <td><?= e($employee['dien_thoai'] ?? '') ?></td>
                            <td><?= e($employee['email'] ?? '') ?></td>
                            <td>
                                <span class="status-pill">
                                    <?= e($statusLabels[$employee['trang_thai']] ?? $employee['trang_thai']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="emp-actions">
                                    <a href="index.php?page=employees&id=<?= $id ?>">Chi tiết</a>
                                    <a href="index.php?page=employee-edit&id=<?= $id ?>">Sửa</a>
                                    <?php if ($employee['trang_thai'] !== 'DA_NGHI_VIEC'): ?>
                                        <a href="index.php?page=employee-delete&id=<?= $id ?>">Xóa</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
