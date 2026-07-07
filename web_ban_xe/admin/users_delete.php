<?php
// 1. Bật hiển thị lỗi để dễ kiểm tra
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once '../config/database.php';
} catch (Exception $e) {
    die("<p style='color:red;'>Lỗi kết nối database: " . $e->getMessage() . "</p>");
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // ĐÃ SỬA: Thay đổi bảng 'accounts' thành bảng 'users'
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
}

// ĐÃ SỬA: Quay về trang danh sách users.php
header("Location: users.php");
exit();