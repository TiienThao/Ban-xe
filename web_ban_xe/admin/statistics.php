<?php 
require_once '../config/database.php'; 
require_once '../includes/header.php'; 

// 1. Kiểm tra quyền Admin (Giữ nguyên cấu trúc logic phân quyền của bạn)
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    // header('Location: ../login.php'); 
}

try {
    /** 2. TRUY VẤN DỮ LIỆU THỐNG KÊ **/
    
    // Doanh thu Hôm nay
    $res_day = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch();

    // Doanh thu Tuần này
    $res_week = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)")->fetch();

    // Doanh thu Tháng này
    $res_month = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetch();

    // Tổng số đơn hàng & Tổng số sản phẩm xe
    $total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch();
    $total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch();

    // 5 Đơn hàng mới nhất
    $recent_orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();

} catch (PDOException $e) {
    die("Lỗi Database: " . $e->getMessage());
}
?>

<div class="admin-dashboard" style="max-width: 1300px; margin: 30px auto; padding: 0 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h2 style="font-weight: 800; color: #333; margin: 0; text-transform: uppercase; letter-spacing: 1px;">
            Hệ thống Quản trị Website
        </h2>
        <a href="../index.php" target="_blank" style="text-decoration: none; background: #3498db; color: white; padding: 10px 16px; border-radius: 8px; font-weight: bold; font-size: 0.9rem; transition: 0.2s;" onmouseover="this.style.background='#2980b9'" onmouseout="this.style.background='#3498db'">
            🌐 Xem trang Web bán xe
        </a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 40px;">
        
        <div style="background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); border-left: 6px solid #ffcc00;">
            <p style="color: #888; font-size: 0.9rem; font-weight: 600; margin: 0;">TỔNG DOANH THU THÁNG <?=date('m')?></p>
            <h2 style="font-size: 2.2rem; color: #e74c3c; margin: 10px 0;">
                <?= number_format($res_month['total'] ?? 0, 0, ',', '.') ?> <small style="font-size: 1rem;">đ</small>
            </h2>
            <p style="margin: 0; font-size: 0.85rem; color: #555;">
                Hôm nay: <strong style="color: #27ae60;">+<?= number_format($res_day['total'] ?? 0, 0, ',', '.') ?> đ</strong>
            </p>
        </div>

        <div style="background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); border-left: 6px solid #27ae60;">
            <p style="color: #888; font-size: 0.9rem; font-weight: 600; margin: 0;">ĐƠN HÀNG</p>
            <h2 style="font-size: 2.2rem; color: #333; margin: 10px 0;">
                <?= $total_orders['count'] ?> <small style="font-size: 1rem;">đơn</small>
            </h2>
            <p style="margin: 0; font-size: 0.85rem; color: #3498db;">Tổng đơn hệ thống: <strong><?= $total_orders['count'] ?></strong></p>
        </div>

        <div style="background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); border-left: 6px solid #3498db;">
            <p style="color: #888; font-size: 0.9rem; font-weight: 600; margin: 0;">SẢN PHẨM XE</p>
            <h2 style="font-size: 2.2rem; color: #333; margin: 10px 0;">
                <?= $total_products['count'] ?> <small style="font-size: 1rem;">mẫu</small>
            </h2>
            <p style="margin: 0; font-size: 0.85rem; color: #888;">Đang hiển thị trên web</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
        
        <div>
            <h3 style="margin-bottom: 20px; font-size: 1.1rem; color: #444; font-weight: bold;">LỐI TẮT QUẢN LÝ</h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <a href="products.php" style="background: #1a1a1a; color: #ffcc00; padding: 15px; text-decoration: none; border-radius: 8px; font-weight: 600; text-align: center; transition: 0.3s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                    📦 Quản lý Sản phẩm
                </a>
                <a href="orders.php" style="background: #1a1a1a; color: #ffcc00; padding: 15px; text-decoration: none; border-radius: 8px; font-weight: 600; text-align: center; transition: 0.3s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                    🛒 Quản lý Đơn hàng
                </a>
                <a href="product_add.php" style="background: #ffcc00; color: #1a1a1a; padding: 15px; text-decoration: none; border-radius: 8px; font-weight: bold; text-align: center; transition: 0.3s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                    + Thêm xe mới
                </a>
                <a href="logout.php" style="background: #eee; color: #d63031; padding: 15px; text-decoration: none; border-radius: 8px; font-weight: 600; text-align: center; margin-top: 10px; transition: 0.2s;" onmouseover="this.style.background='#ffeaea'" onmouseout="this.style.background='#eee'">
                    Đăng xuất tài khoản
                </a>
            </div>
        </div>

        <div style="background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0; margin-bottom: 25px; font-size: 1.1rem; color: #444; font-weight: bold;">ĐƠN HÀNG MỚI NHẤT</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; color: #888; border-bottom: 1px solid #eee; font-size: 0.9rem;">
                        <th style="padding: 12px;">Mã ĐH</th>
                        <th style="padding: 12px;">Số tiền</th>
                        <th style="padding: 12px;">Ngày đặt</th>
                        <th style="padding: 12px; text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                    <tr style="border-bottom: 1px solid #f9f9f9; transition: 0.2s;" onmouseover="this.style.background='#fdfdfd'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 15px; font-weight: bold;">#<?= $order['id'] ?></td>
                        <td style="padding: 15px; color: #e74c3c; font-weight: 600;"><?= number_format($order['total_price'], 0, ',', '.') ?> đ</td>
                        <td style="padding: 15px; color: #666; font-size: 0.9rem;"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                        <td style="padding: 15px; text-align: right;">
                            <a href="order_detail.php?id=<?= $order['id'] ?>" style="color: #3498db; text-decoration: none; font-weight: 600; font-size: 0.9rem; background: #eef7fe; padding: 6px 12px; border-radius: 4px; transition: 0.2s;" onmouseover="this.style.background='#3498db'; this.style.color='white'" onmouseout="this.style.background='#eef7fe'; this.style.color='#3498db'">Xem</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if(empty($recent_orders)): ?>
                <p style="text-align: center; color: #ccc; padding: 20px;">Chưa có đơn hàng nào đổ về.</p>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>