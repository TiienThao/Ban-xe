<?php
// Tránh việc file này bị include nhiều lần gây lỗi
if (isset($conn)) return; 

$host = "localhost";
$db_name = "website_ban_xe"; 
$username = "root"; 
$password = ""; 

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Nếu là AJAX, trả về JSON thay vì echo text để tránh hỏng dữ liệu
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối database']);
        exit;
    }
    die("Kết nối thất bại: " . $e->getMessage());
}

// CẤU HÌNH ĐƯỜNG DẪN
if (!defined('BASE_URL')) {
    // Thêm http:// để trình duyệt hiểu là một đường dẫn đầy đủ
    define('BASE_URL', 'http://localhost/web_ban_xe/'); 
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', str_replace('\\', '/', dirname(__DIR__)) . '/');
}
?>