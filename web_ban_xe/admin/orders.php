<?php
require_once '../includes/header.php';

// Truy vấn danh sách đơn hàng mới nhất lên đầu 
try {
    $sql = "SELECT o.*, u.fullname as customer_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC";
    $stmt = $conn->query($sql);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $sql = "SELECT * FROM orders ORDER BY created_at DESC";
    $stmt = $conn->query($sql);
    $orders = $stmt->fetchAll();
}

// Hàm bổ trợ để lấy style cho trạng thái
function getStatusLabel($status) {
    switch($status) {
        case 1: 
            return ['text' => 'Đang giao hàng', 'bg' => '#d1ecf1', 'color' => '#0c5460', 'border' => '#bee5eb'];
        case 2: 
            return ['text' => 'Hoàn thành', 'bg' => '#d4edda', 'color' => '#155724', 'border' => '#c3e6cb'];
        case 3: 
            return ['text' => 'Đã hủy đơn', 'bg' => '#f8d7da', 'color' => '#721c24', 'border' => '#f5c6cb'];
        default: // Trường hợp bằng 0
            return ['text' => 'Chờ xử lý', 'bg' => '#fff3cd', 'color' => '#856404', 'border' => '#ffeeba'];
    }
}
?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px;">
    
    <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="index.php" style="text-decoration: none; background: #34495e; color: white; padding: 10px 18px; border-radius: 6px; font-weight: bold; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); transition: 0.2s;" onmouseover="this.style.background='#2c3e50'" onmouseout="this.style.background='#34495e'">
                🏠 Quay lại Trang chủ
            </a>
            <h2 style="font-weight: 800; color: #333; margin: 0; font-family: 'Segoe UI', sans-serif;">QUẢN LÝ ĐƠN HÀNG</h2>
        </div>
        <span style="color: #888; font-family: 'Segoe UI', sans-serif;">Tổng số: <strong><?= count($orders) ?></strong> đơn hàng</span>
    </div>

    <div style="background: #fff; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #eee;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-family: 'Segoe UI', sans-serif;">
            <thead style="background: #1a1a1a; color: #fff;">
                <tr>
                    <th style="padding: 18px;">Mã ĐH</th>
                    <th style="padding: 18px;">Khách hàng</th>
                    <th style="padding: 18px;">Tổng tiền</th>
                    <th style="padding: 18px;">Ngày đặt</th>
                    <th style="padding: 18px;">Trạng thái</th>
                    <th style="padding: 18px; text-align: center;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $row): 
                        $st = getStatusLabel($row['status']); 
                    ?>
                    <tr style="border-bottom: 1px solid #eee; transition: 0.3s;" onmouseover="this.style.background='#fcfcfc'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 18px; font-weight: bold;">#<?= $row['id'] ?></td>
                        <td style="padding: 18px; color: #555;">
                            <?php 
                                if (!empty($row['customer_name'])) {
                                    echo htmlspecialchars($row['customer_name']);
                                } elseif (!empty($row['user_id'])) {
                                    echo "Thành viên (ID: ".$row['user_id'].")";
                                } else {
                                    echo "Khách vãng lai";
                                }
                            ?>
                        </td>
                        <td style="padding: 18px; color: #e74c3c; font-weight: 700;">
                            <?= number_format($row['total_price'], 0, ',', '.') ?> đ
                        </td>
                        <td style="padding: 18px; font-size: 0.85rem; color: #666;">
                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                        </td>
                        <td style="padding: 18px;">
                            <span style="background: <?= $st['bg'] ?>; color: <?= $st['color'] ?>; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; border: 1px solid <?= $st['border'] ?>;">
                                <?= $st['text'] ?>
                            </span>
                        </td>
                        <td style="padding: 18px; text-align: center;">
                            <a href="order_detail.php?id=<?= $row['id'] ?>" 
                               style="display: inline-block; padding: 8px 16px; background: #ffcc00; color: #333; text-decoration: none; border-radius: 6px; font-size: 0.85rem; font-weight: bold; transition: 0.2s;"
                               onmouseover="this.style.background='#e6b800'" onmouseout="this.style.background='#ffcc00'">
                                Xem chi tiết
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="padding: 50px; text-align: center; color: #999;">Chưa có đơn hàng nào trong hệ thống.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<?php 
// Giữ nguyên phần phân quyền ở cuối file của bạn
require_once 'check_admin.php'; 
if (!hasPermission(['sales'])) {
    die("Lỗi: Tài khoản của bạn không có quyền xử lý Đơn hàng!");
}
?>