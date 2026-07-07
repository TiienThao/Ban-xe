<?php
require_once 'config/database.php';
require_once 'includes/header.php';

// Giả sử lấy đơn hàng theo User ID đã đăng nhập hoặc Email trong Session
$user_id = $_SESSION['user']['id'] ?? 0; 

try {
    // Lấy danh sách đơn hàng của người dùng này
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
}

// Hàm hỗ trợ hiển thị trạng thái
function getStatusLabel($status) {
    switch ($status) {
        case 0: return '<span class="status-badge pending">Chờ xác nhận</span>';
        case 1: return '<span class="status-badge shipping">Đang giao hàng</span>';
        case 2: return '<span class="status-badge delivered">Đã giao</span>';
        case 3: return '<span class="status-badge cancelled">Đã hủy</span>';
        default: return 'Không xác định';
    }
}
?>

<style>
    .order-container { max-width: 900px; margin: 40px auto; padding: 20px; }
    .order-card { background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; border: 1px solid #eee; overflow: hidden; }
    .order-header { padding: 15px 20px; background: #fdfdfd; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
    .order-body { padding: 20px; }
    .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
    .pending { background: #fff3cd; color: #856404; }
    .shipping { background: #cfe2ff; color: #084298; }
    .delivered { background: #d1e7dd; color: #0f5132; }
    .cancelled { background: #f8d7da; color: #842029; }
    .price-total { color: #ee4d2d; font-weight: bold; font-size: 1.1rem; }
</style>

<div class="order-container">
    <h2 style="margin-bottom: 30px;"><i class="fas fa-box"></i> Đơn hàng của tôi</h2>

    <?php if (empty($orders)): ?>
        <div style="text-align: center; padding: 50px; background: #fff; border-radius: 8px;">
            <p style="color: #888;">Bạn chưa có đơn hàng nào.</p>
            <a href="index.php" style="color: #ee4d2d; text-decoration: none; font-weight: bold;">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-header">
                    <span>Mã đơn hàng: <b>#<?= $order['id'] ?></b></span>
                    <?= getStatusLabel($order['status']) ?>
                </div>
                <div class="order-body">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <p style="margin: 0; color: #666; font-size: 0.9rem;">Ngày đặt: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
                            <p style="margin: 5px 0 0; font-size: 0.95rem;">Người nhận: <?= htmlspecialchars($order['fullname'] ?? 'Khách hàng') ?></p>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 0.9rem; color: #888;">Tổng thanh toán:</span><br>
                            <span class="price-total"><?= number_format($order['total_price']) ?>đ</span>
                        </div>
                    </div>
                    <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0;">
                    <div style="display: flex; gap: 10px;">
                        <a href="order_detail.php?id=<?= $order['id'] ?>" style="font-size: 0.9rem; color: #007bff; text-decoration: none;">Xem chi tiết</a>
                        <?php if ($order['status'] == 0): ?>
                            <a href="cancel_order.php?id=<?= $order['id'] ?>" style="font-size: 0.9rem; color: #dc3545; text-decoration: none;" onclick="return confirm('Bạn có chắc muốn hủy đơn này?')">Hủy đơn</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>