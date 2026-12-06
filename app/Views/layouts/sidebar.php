<aside class="sidebar">
    <a class="brand" href="index.php?page=dashboard">PTUD · Quản lý bán hàng</a>
    <div class="nav-section-label">TỔNG QUAN</div>
    <nav class="sidebar-nav" aria-label="Điều hướng chính">
        <a href="index.php?page=dashboard">Tổng quan</a>
        <a href="index.php?page=sales-order">Lập đơn hàng bán</a>
        <a href="index.php?page=sales-order-search">Tìm kiếm đơn hàng</a>
        <a href="index.php?page=payment-reconciliation">Phiếu thu / đối soát</a>
        <a href="index.php?page=stock-transfer">Chuyển kho</a>
        <a href="index.php?page=stock-receipt">Nhập kho</a>
        <a href="index.php?page=sales-report">Báo cáo doanh số</a>
        <a href="index.php?page=role-permission">Phân quyền tài khoản</a>
        <a href="index.php?page=login"><?= isset($_SESSION['tai_khoan_id']) ? 'Tài khoản / Đăng xuất' : 'Đăng nhập' ?></a>
    </nav>
    <div class="sidebar-note">Bản khung phát triển · Chức năng đang được xây dựng</div>
</aside>
