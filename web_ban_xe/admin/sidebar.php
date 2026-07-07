<?php
// Đảm bảo file check_admin.php đã được gọi ở trang chính để có biến $role
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_role'])) {
    header("Location: login.php");
    exit();
}
$role = $_SESSION['admin_role'];
$user_name = isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : 'Admin';

// Lấy tên file hiện tại để xử lý active menu
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar" style="background: #1a1a1a; color: #fff; min-height: 100vh; padding: 20px; width: 250px; box-sizing: border-box; flex-shrink: 0;">
    <div class="admin-info" style="text-align: center; padding-bottom: 20px; border-bottom: 1px solid #333; margin-bottom: 20px;">
        <div style="width: 60px; height: 60px; background: #ffcc00; border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; color: #000; font-weight: bold; font-size: 24px; text-transform: uppercase;">
            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
        </div>
        <p style="margin: 0; font-size: 14px; color: #888;">Xin chào,</p>
        <b style="color: #ffcc00; font-size: 16px;"><?php echo htmlspecialchars($user_name); ?></b>
        <p style="margin: 5px 0 0; font-size: 11px; background: #333; display: inline-block; padding: 2px 8px; border-radius: 10px; text-transform: uppercase;">
            <?php echo str_replace('_', ' ', $role); ?>
        </p>
    </div>

    <ul style="list-style: none; padding: 0; margin: 0;">
        <li style="margin-bottom: 10px;">
            <a href="index.php" style="color: #fff; text-decoration: none; display: block; padding: 10px; border-radius: 5px; background: <?= $current_page == 'index.php' ? '#ffcc00; color: #000; font-weight: bold;' : '#333;' ?>">📊 Bảng điều khiển</a>
        </li>

        <?php if ($role == 'super_admin' || $role == 'warehouse'): ?>
            <li style="color: #666; font-size: 12px; margin: 20px 0 10px 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Kho hàng</li>
            <li><a href="products.php" class="nav-sub-link <?= $current_page == 'products.php' ? 'active' : '' ?>">🏎️ Danh sách xe</a></li>
            <li><a href="product_add.php" class="nav-sub-link <?= $current_page == 'product_add.php' ? 'active' : '' ?>">➕ Thêm xe mới</a></li>
            <li><a href="categories.php" class="nav-sub-link <?= $current_page == 'categories.php' ? 'active' : '' ?>">📂 Hãng xe</a></li>
        <?php endif; ?>

        <?php if ($role == 'super_admin' || $role == 'sales'): ?>
            <li style="color: #666; font-size: 12px; margin: 20px 0 10px 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Kinh doanh</li>
            <li><a href="orders.php" class="nav-sub-link <?= $current_page == 'orders.php' ? 'active' : '' ?>">📦 Đơn hàng</a></li>
            <li><a href="statistics.php" class="nav-sub-link <?= $current_page == 'statistics.php' ? 'active' : '' ?>">📈 Thống kê doanh số</a></li>
        <?php endif; ?>

        <?php if ($role == 'super_admin' || $role == 'marketing'): ?>
            <li style="color: #666; font-size: 12px; margin: 20px 0 10px 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Marketing</li>
            <li><a href="banners.php" class="nav-sub-link <?= $current_page == 'banners.php' ? 'active' : '' ?>">🖼️ Cấu hình Banner</a></li>
        <?php endif; ?>

        <?php if ($role == 'super_admin'): ?>
            <li style="color: #666; font-size: 12px; margin: 20px 0 10px 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Hệ thống</li>
            <li><a href="users.php" class="nav-sub-link <?= $current_page == 'users.php' ? 'active' : '' ?>">👥 Khách hàng</a></li>
            <li><a href="staff.php" class="nav-sub-link <?= $current_page == 'staff.php' ? 'active' : '' ?>">🛡️ Nhân viên</a></li>
        <?php endif; ?>

        <li style="margin-top: 30px; border-top: 1px solid #333; padding-top: 20px;">
            <a href="logout.php" style="color: #ff4444; text-decoration: none; display: block; padding: 10px; font-weight: bold; border-radius: 5px;" class="logout-link">🚪 Đăng xuất</a>
        </li>
    </ul>
</div>

<style>
    /* CSS chuẩn cho các mục menu con */
    .nav-sub-link {
        color: #ccc;
        text-decoration: none;
        display: block;
        padding: 8px 10px;
        border-radius: 4px;
        transition: 0.2s;
        font-size: 14px;
    }
    .nav-sub-link:hover {
        background: #222;
        color: #ffcc00 !important;
    }
    .nav-sub-link.active {
        background: #292929;
        color: #ffcc00 !important;
        font-weight: bold;
        border-left: 3px solid #ffcc00;
    }
    .logout-link:hover {
        background: #ff4444;
        color: #fff !important;
        transition: 0.3s;
    }
</style>