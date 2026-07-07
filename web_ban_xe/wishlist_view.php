<?php
ob_start();
session_start();
require_once 'config/database.php';

// 1. Kiểm tra đăng nhập TRƯỚC KHI load header để tránh lỗi header already sent
if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit();
}

// 2. Load Header sau khi đã xác thực người dùng thành công
require_once 'includes/header.php';

$user_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT p.* FROM products p 
                        JOIN wishlist w ON p.id = w.product_id 
                        WHERE w.user_id = ?");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .wishlist-container { max-width: 1000px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .wishlist-header { border-bottom: 2px solid #ffcc00; padding-bottom: 15px; margin-bottom: 25px; color: #1a1a1a; font-weight: 800; }
    
    .wish-item { display: flex; align-items: center; padding: 15px; border-bottom: 1px solid #f0f0f0; transition: 0.3s; }
    .wish-item:hover { background: #fdfdfd; }
    
    /* Khung chứa ảnh để xử lý ảnh không bị méo tỷ lệ khi hiển thị mô hình xe */
    .wish-img-wrapper { width: 100px; height: 75px; margin-right: 20px; display: flex; align-items: center; justify-content: center; background: #f5f5f5; border-radius: 6px; overflow: hidden; border: 1px solid #eee; }
    .wish-img { width: 100%; height: 100%; object-fit: cover; }
    
    .wish-info { flex: 1; }
    .wish-name { font-weight: 600; font-size: 16px; color: #222; }
    .wish-price { color: #e74c3c; font-weight: bold; margin-top: 5px; font-size: 15px; }
    
    .wish-actions { display: flex; align-items: center; gap: 10px; }
    .btn-remove { color: #7f8c8d; text-decoration: none; font-size: 14px; padding: 8px 15px; border: 1px solid #ccc; border-radius: 6px; transition: 0.3s; font-weight: 600; }
    .btn-remove:hover { background: #raw; color: #c0392b; border-color: #c0392b; background: #fff5f5; }
    .btn-buy { background: #1a1a1a; color: #ffcc00; padding: 8px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; transition: 0.2s; border: 1px solid #1a1a1a; }
    .btn-buy:hover { opacity: 0.9; background: #ffcc00; color: #1a1a1a; }
</style>

<div class="container wishlist-container">
    <h2 class="wishlist-header">❤️ DANH SÁCH XE YÊU THÍCH</h2>
    
    <?php if(empty($items)): ?>
        <div style="text-align: center; padding: 50px 20px;">
            <p style="color: #666; font-size: 16px; margin-bottom: 15px;">Bạn chưa có mô hình xe nào trong danh sách yêu thích.</p>
            <a href="index.php" style="color:#ffcc00; background: #1a1a1a; padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: bold;">Tiếp tục xem xe</a>
        </div>
    <?php else: ?>
        <?php foreach($items as $p): 
            // 🛠️ XỬ LÝ ĐƯỜNG DẪN ẢNH THÔNG MINH
            // Kiểm tra xem file ảnh tồn tại ở đâu (ở assets/images hay ở uploads của admin)
            $image_src = '';
            
            if (!empty($p['image'])) {
                if (file_exists('uploads/' . $p['image'])) {
                    $image_src = 'uploads/' . $p['image'];
                } elseif (file_exists('admin/uploads/' . $p['image'])) {
                    $image_src = 'admin/uploads/' . $p['image'];
                } elseif (file_exists('assets/images/' . $p['image'])) {
                    $image_src = 'assets/images/' . $p['image'];
                }
            }
        ?>
            <div class="wish-item">
                <div class="wish-img-wrapper">
                    <?php if (!empty($image_src)): ?>
                        <img src="<?= $image_src ?>" class="wish-img" alt="<?= htmlspecialchars($p['name']) ?>">
                    <?php else: ?>
                        <svg width="50" height="50" viewBox="0 0 100 100" style="fill: #ccc;">
                            <path d="M15 70 L30 40 L70 40 L85 70 Z" fill="none" stroke="#aaa" stroke-width="4"/>
                            <circle cx="32" cy="70" r="8" fill="#aaa"/>
                            <circle cx="68" cy="70" r="8" fill="#aaa"/>
                        </svg>
                    <?php endif; ?>
                </div>
                
                <div class="wish-info">
                    <div class="wish-name"><?= htmlspecialchars($p['name']) ?></div>
                    <div class="wish-price"><?= number_format($p['price'], 0, ',', '.') ?>đ</div>
                </div>
                
                <div class="wish-actions">
                    <a href="wishlist_remove.php?id=<?= $p['id'] ?>" class="btn-remove">Xóa</a>
                    <a href="cart.php?action=add&id=<?= $p['id'] ?>" class="btn-buy">Mua ngay</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php 
require_once 'includes/header.php'; // Đảm bảo đóng footer đầy đủ
ob_end_flush(); 
?>