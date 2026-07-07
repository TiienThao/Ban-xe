<?php
// 1. ĐƯA LÊN ĐẦU: Kiểm tra quyền truy cập trước khi chạy bất kỳ đoạn code nào khác để bảo mật dữ liệu
require_once 'check_admin.php'; 
if (!hasPermission(['sales'])) {
    die("Lỗi: Tài khoản của bạn không có quyền xử lý Đơn hàng!");
}

require_once '../config/database.php';
require_once '../includes/header.php';

// 2. Lấy và kiểm tra ID từ URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo "<script>alert('Lỗi: Không tìm thấy mã đơn hàng!'); window.location.href='orders.php';</script>";
    exit;
}

// 3. Xử lý cập nhật trạng thái khi Admin bấm nút
if (isset($_POST['update_status'])) {
    $new_status = (int)$_POST['status'];
    $stmt_update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt_update->execute([$new_status, $id]);
    echo "<script>alert('Cập nhật trạng thái thành công!'); window.location.href='order_detail.php?id=$id';</script>";
    exit;
}

// 4. Truy vấn thông tin đơn hàng và danh sách sản phẩm
try {
    // Lấy thông tin đơn hàng chính
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if (!$order) {
        echo "<script>alert('Đơn hàng #$id không tồn tại!'); window.location.href='orders.php';</script>";
        exit;
    }

    // ĐÃ SỬA: p.img -> p.image để khớp với database của bạn
    $sql_items = "SELECT oi.*, p.name as product_name, p.image 
                  FROM order_items oi 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id = ?";
    $stmt_items = $conn->prepare($sql_items);
    $stmt_items->execute([$id]);
    $items = $stmt_items->fetchAll();

} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}

// Hàm hiển thị nhãn trạng thái
function getStatusInfo($status) {
    switch($status) {
        case 1: return ['label' => 'Đang giao hàng', 'color' => '#3498db'];
        case 2: return ['label' => 'Hoàn thành', 'color' => '#27ae60'];
        case 3: return ['label' => 'Đã hủy đơn', 'color' => '#e74c3c'];
        default: return ['label' => 'Đang chờ xử lý', 'color' => '#f39c12'];
    }
}
$status_info = getStatusInfo($order['status']);
?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px; font-family: 'Segoe UI', sans-serif;">
    <div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
        <a href="orders.php" style="text-decoration: none; color: #666; font-weight: 600;">← Quay lại danh sách đơn hàng</a>
        
        <a href="invoice.php?order_id=<?= $order['id'] ?>" target="_blank" 
           style="text-decoration: none; background: #2ecc71; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: bold; color: white; display: inline-flex; align-items: center; gap: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            🖨️ Xuất hóa đơn tính thuế
        </a>
    </div>

    <div style="background: #fff; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #eee;">
        <div style="background: #1a1a1a; padding: 25px; color: #fff; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="margin: 0; font-weight: 800; color: #ffcc00;">CHI TIẾT ĐƠN HÀNG #<?= $order['id'] ?></h2>
                <p style="margin: 5px 0 0 0; color: #aaa; font-size: 0.9rem;">Ngày đặt: <?= date('d/m/Y - H:i', strtotime($order['created_at'])) ?></p>
            </div>
            <div style="text-align: right;">
                <span style="display: block; font-size: 0.8rem; color: #aaa; text-transform: uppercase;">Trạng thái hiện tại</span>
                <span style="font-size: 1.2rem; font-weight: bold; color: <?= $status_info['color'] ?>;">
                    ● <?= $status_info['label'] ?>
                </span>
            </div>
        </div>

        <div style="padding: 30px;">
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                
                <div>
                    <h4 style="border-left: 4px solid #ffcc00; padding-left: 15px; margin-bottom: 20px; color: #333;">DANH SÁCH MÔ HÌNH</h4>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; border-bottom: 2px solid #eee; color: #888; font-size: 0.9rem;">
                                <th style="padding: 10px;">Ảnh</th>
                                <th style="padding: 10px;">Sản phẩm</th>
                                <th style="padding: 10px;">Số lượng</th>
                                <th style="padding: 10px; text-align: right;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $item): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 10px;">
                                    <img src="../assets/images/<?= htmlspecialchars($item['image']) ?>" style="width: 70px; height: 45px; object-fit: cover; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                                </td>
                                <td style="padding: 10px;">
                                    <strong style="display: block; color: #333;"><?= htmlspecialchars($item['product_name']) ?></strong>
                                    <small style="color: #999;">Đơn giá: <?= number_format($item['price']) ?> đ</small>
                                </td>
                                <td style="padding: 10px;">x<?= $item['quantity'] ?></td>
                                <td style="padding: 10px; text-align: right; font-weight: 700; color: #333;">
                                    <?= number_format($item['price'] * $item['quantity']) ?> đ
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right; padding: 25px 10px; font-weight: bold; font-size: 1.1rem; color: #555;">TỔNG CỘNG:</td>
                                <td style="text-align: right; padding: 25px 10px; font-size: 1.6rem; font-weight: 800; color: #d35400;">
                                    <?= number_format($order['total_price']) ?> <small style="font-size: 0.9rem;">VNĐ</small>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div>
                    <div style="background: #fdfdfd; border: 1px solid #eee; padding: 20px; border-radius: 12px; margin-bottom: 25px;">
                        <h4 style="margin-top: 0; font-size: 0.85rem; color: #888; letter-spacing: 1px;">THÔNG TIN GIAO HÀNG</h4>
                        <p style="margin: 12px 0; color: #333;"><strong>Khách:</strong> <?= htmlspecialchars($order['fullname'] ?? ($order['user_id'] ? "Thành viên ID: ".$order['user_id'] : "Khách vãng lai")) ?></p>
                        <p style="margin: 12px 0; color: #333;"><strong>SĐT:</strong> <?= htmlspecialchars($order['phone'] ?? 'Chưa có') ?></p>
                        <p style="margin: 12px 0; color: #333;"><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['address'] ?? 'Tại cửa hàng') ?></p>
                    </div>

                    <div style="background: #fff9e6; border: 1px solid #ffeaa7; padding: 20px; border-radius: 12px;">
                        <h4 style="margin-top: 0; font-size: 0.85rem; color: #856404; letter-spacing: 1px;">QUẢN LÝ TIẾN ĐỘ</h4>
                        <form method="POST">
                            <select name="status" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 15px; font-weight: bold; cursor: pointer;">
                                <option value="0" <?= $order['status'] == 0 ? 'selected' : '' ?>>🕒 Đang chờ xử lý</option>
                                <option value="1" <?= $order['status'] == 1 ? 'selected' : '' ?>>🚚 Đang giao hàng</option>
                                <option value="2" <?= $order['status'] == 2 ? 'selected' : '' ?>>✅ Hoàn thành</option>
                                <option value="3" <?= $order['status'] == 3 ? 'selected' : '' ?>>❌ Đã hủy đơn</option>
                            </select>
                            <button type="submit" name="update_status" style="width: 100%; padding: 12px; background: #333; color: #ffcc00; border: none; border-radius: 8px; font-weight: 800; cursor: pointer; transition: 0.3s;" onmouseover="this.style.background='#000'" onmouseout="this.style.background='#333'">
                                XÁC NHẬN CẬP NHẬT
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>