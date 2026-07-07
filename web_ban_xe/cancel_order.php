<?php
session_start();
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');

$order_id = isset($_REQUEST['order_id']) ? (int)$_REQUEST['order_id'] : 0;
$user_id = $_SESSION['user']['id'] ?? 0;

if ($user_id == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn chưa đăng nhập']);
    exit;
}

try {
    $conn->beginTransaction();

    // 1. Kiểm tra đơn hàng thuộc về user và đang chờ xử lý
    $stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 0");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception("Đơn hàng không tồn tại hoặc đã được xác nhận (không thể xóa).");
    }

    // 2. Lấy danh sách sản phẩm để hoàn lại kho (Trước khi xóa đơn)
    $items_stmt = $conn->prepare("SELECT product_id, quantity FROM order_details WHERE order_id = ?");
    $items_stmt->execute([$order_id]);
    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $up_stock = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $up_stock->execute([$item['quantity'], $item['product_id']]);
    }

    // 3. XÓA chi tiết đơn hàng (Phải xóa bảng con trước để tránh lỗi khóa ngoại)
    $del_details = $conn->prepare("DELETE FROM order_details WHERE order_id = ?");
    $del_details->execute([$order_id]);

    // 4. XÓA đơn hàng chính
    $del_order = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $del_order->execute([$order_id]);

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Đã xóa đơn hàng thành công!']);

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>