<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
header('Content-Type: application/json');

// SỬA Ở ĐÂY: Kiểm tra đúng cấu trúc mảng 'user' -> 'id'
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['status' => 'login_required']);
    exit();
}

$user_id = $_SESSION['user']['id']; // Lấy ID từ mảng user
$product_id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

if ($action == 'add' && $product_id > 0) {
    try {
        $check = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $check->execute([$user_id, $product_id]);
        
        if ($check->rowCount() == 0) {
            $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $product_id]);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'exists']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error']);
    }
} else {
    echo json_encode(['status' => 'invalid']);
}