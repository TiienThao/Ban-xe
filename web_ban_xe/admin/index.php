<?php
// 1. Kiểm tra quyền và kết nối DB
require_once 'check_admin.php'; 
require_once '../config/database.php';

try {
    // --- PHẦN LOGIC THỐNG KÊ (GIỮ NGUYÊN CỦA BẠN) ---
    $revenue = ['total' => 0];
    $monthly_revenue = 0; $yearly_revenue = 0;

    if (hasPermission(['sales'])) {
        $stmt_revenue = $conn->query("SELECT SUM(total_price) as total FROM orders");
        $revenue = $stmt_revenue->fetch();
        $stmt_month = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
        $monthly_revenue = $stmt_month->fetch()['total'] ?? 0;
        $stmt_year = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE YEAR(created_at) = YEAR(NOW())");
        $yearly_revenue = $stmt_year->fetch()['total'] ?? 0;
    }

    $order_count = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch();
    $stock_data = $conn->query("SELECT SUM(stock) as total_stock, COUNT(*) as total_models FROM products")->fetch();
    $alert_count = $conn->query("SELECT COUNT(*) FROM products WHERE stock < 5")->fetchColumn();
    $low_stock_list = $conn->query("SELECT name, stock FROM products WHERE stock < 5 ORDER BY stock ASC LIMIT 5")->fetchAll();
    $recent_orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();

    // --- PHẦN LOGIC MARKETING (MỚI) ---
    // Lấy banner slider từ DB
    $stmt_banners = $conn->query("SELECT * FROM banners WHERE status = 1 ORDER BY id DESC");
    $banners = $stmt_banners->fetchAll();

} catch (PDOException $e) {
    die("Lỗi hệ thống: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bảng Điều Khiển | Cars Store Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #ffcc00; --dark: #1a1a1a; --light: #f8f9fa; --danger: #e74c3c; --success: #2ecc71; --blue: #3498db; --shopee-orange: #ee4d2d; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background-color: var(--light); min-height: 100vh; }
        
        /* Layout Sidebar & Main */
        .main-content { flex: 1; margin-left: 260px; padding: 30px; transition: 0.3s; width: calc(100% - 260px); }

        /* --- CSS QUẢNG CÁO PHONG CÁCH SHOPEE --- */
        .shopee-promo-section { margin-bottom: 30px; }
        .promo-wrapper { display: flex; gap: 10px; height: 300px; }
        
        /* Slider chính bên trái */
        .main-slider { flex: 2; position: relative; border-radius: 4px; overflow: hidden; background: #ddd; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .slide { display: none; width: 100%; height: 100%; }
        .slide.active { display: block; animation: fade 0.8s; }
        .slide img { width: 100%; height: 100%; object-fit: cover; }

        /* Nút điều hướng slider */
        .prev, .next { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.2); color: white; border: none; padding: 15px 10px; cursor: pointer; z-index: 5; transition: 0.3s; }
        .prev:hover, .next:hover { background: rgba(0,0,0,0.6); }
        .next { right: 0; }

        /* Banner phụ bên phải */
        .sub-banners { flex: 1; display: flex; flex-direction: column; gap: 10px; }
        .sub-item { flex: 1; border-radius: 4px; overflow: hidden; background: #ddd; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .sub-item img { width: 100%; height: 100%; object-fit: cover; transition: 0.3s; cursor: pointer; }
        .sub-item img:hover { transform: scale(1.03); }

        /* --- CSS DASHBOARD (CŨ) --- */
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .icon-box { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; }
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .data-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { text-align: left; padding: 12px; color: #888; border-bottom: 2px solid #f4f4f4; font-size: 0.8rem; }
        td { padding: 15px 12px; border-bottom: 1px solid #f9f9f9; font-size: 0.9rem; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; }
        .badge-danger { background: #ffebeb; color: var(--danger); }
        .btn-add { background: var(--primary); color: var(--dark); padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; }
        
        @keyframes fade { from {opacity: 0.5} to {opacity: 1} }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1>Hệ Thống Quản Trị</h1>
                <p style="color: #888;">Chào mừng <b><?= $_SESSION['admin_user'] ?></b> (<?= strtoupper($_SESSION['admin_role']) ?>)</p>
            </div>
            <?php if(hasPermission(['warehouse'])): ?>
                <a href="product_add.php" class="btn-add"><i class="fas fa-plus"></i> Thêm xe mới</a>
            <?php endif; ?>
        </div>

        <div class="shopee-promo-section">
            <div class="promo-wrapper">
                <div class="main-slider">
                    <?php if (count($banners) > 0): ?>
                        <?php foreach($banners as $index => $bn): ?>
                            <div class="slide <?= $index === 0 ? 'active' : '' ?>">
                                <a href="<?= htmlspecialchars($bn['link_url']) ?>">
                                    <img src="../assets/images/banners/<?= $bn['image_url'] ?>" 
                                         onerror="this.src='https://via.placeholder.com/800x300?text=Cars+Store+Promotion'" alt="Banner">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="slide active">
                            <img src="https://via.placeholder.com/800x300?text=Chào+Mừng+Đến+Với+Cars+Store" alt="Default">
                        </div>
                    <?php endif; ?>
                    
                    <button class="prev" onclick="changeSlide(-1)">&#10094;</button>
                    <button class="next" onclick="changeSlide(1)">&#10095;</button>
                </div>

                <div class="sub-banners">
                    <div class="sub-item">
                        <img src="../assets/images/banners/sub-1.jpg" 
                             onerror="this.src='https://via.placeholder.com/400x145?text=Deal+Hot+Mỗi+Ngày'" alt="Sub 1">
                    </div>
                    <div class="sub-item">
                        <img src="../assets/images/banners/sub-2.jpg" 
                             onerror="this.src='https://via.placeholder.com/400x145?text=Siêu+Khuyến+Mãi'" alt="Sub 2">
                    </div>
                </div>
            </div>
        </div>

        <?php if(hasPermission(['sales'])): ?>
        <div class="stats-container">
            <div class="stat-card" style="border-bottom: 3px solid var(--blue);">
                <div class="icon-box" style="background: #e3f2fd; color: var(--blue);"><i class="fas fa-calendar-day"></i></div>
                <p style="color: #888; font-size: 0.7rem; font-weight: bold;">DOANH THU THÁNG</p>
                <h3 style="color: var(--blue);"><?= number_format($monthly_revenue, 0, ',', '.') ?>đ</h3>
            </div>
            <div class="stat-card" style="border-bottom: 3px solid #e67e22;">
                <div class="icon-box" style="background: #fff3e0; color: #e67e22;"><i class="fas fa-chart-line"></i></div>
                <p style="color: #888; font-size: 0.7rem; font-weight: bold;">DOANH THU NĂM</p>
                <h3 style="color: #e67e22;"><?= number_format($yearly_revenue, 0, ',', '.') ?>đ</h3>
            </div>
            <div class="stat-card" style="border-bottom: 3px solid var(--success);">
                <div class="icon-box" style="background: #e8f5e9; color: var(--success);"><i class="fas fa-coins"></i></div>
                <p style="color: #888; font-size: 0.7rem; font-weight: bold;">TỔNG DOANH THU</p>
                <h3 style="color: var(--success);"><?= number_format($revenue['total'] ?? 0, 0, ',', '.') ?>đ</h3>
            </div>
            <div class="stat-card" style="border-bottom: 3px solid #9b59b6;">
                <div class="icon-box" style="background: #f3e5f5; color: #9b59b6;"><i class="fas fa-shopping-cart"></i></div>
                <p style="color: #888; font-size: 0.7rem; font-weight: bold;">TỔNG ĐƠN HÀNG</p>
                <h3><?= $order_count['count'] ?> đơn</h3>
            </div>
        </div>
        <?php endif; ?>

        <div class="content-grid">
            <div class="data-card">
                <h3><i class="fas fa-history" style="color: var(--blue);"></i> Đơn hàng mới nhất</h3>
                <table>
                    <thead>
                        <tr><th>MÃ</th><th>NGÀY ĐẶT</th><th>TỔNG TIỀN</th><th>XEM</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_orders as $order): ?>
                        <tr>
                            <td><strong>#<?= $order['id'] ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($order['created_at'])) ?></td>
                            <td style="color: var(--danger); font-weight: bold;"><?= number_format($order['total_price'], 0, ',', '.') ?>đ</td>
                            <td><a href="order_detail.php?id=<?= $order['id'] ?>"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="data-card">
                <h3 style="color: var(--danger);"><i class="fas fa-exclamation-triangle"></i> Sắp hết hàng</h3>
                <div style="margin-top: 15px;">
                    <?php if($alert_count > 0): ?>
                        <?php foreach($low_stock_list as $item): ?>
                        <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #eee;">
                            <span style="font-size: 0.85rem;"><?= $item['name'] ?></span>
                            <span class="badge badge-danger">Còn <?= $item['stock'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--success); font-size: 0.9rem;">Kho hàng ổn định.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        let slideIndex = 0;
        const slides = document.querySelectorAll(".slide");

        function showSlide(n) {
            if (slides.length === 0) return;
            slides.forEach(s => s.classList.remove("active"));
            slideIndex = (n + slides.length) % slides.length;
            slides[slideIndex].classList.add("active");
        }

        function changeSlide(n) {
            showSlide(slideIndex + n);
        }

        // Tự động chuyển slide sau mỗi 5 giây
        if (slides.length > 0) {
            setInterval(() => changeSlide(1), 5000);
        }
    </script>
</body>
</html>