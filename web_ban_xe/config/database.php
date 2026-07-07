<?php
// 1. Cấu hình Kết nối Database
$host = "localhost";
$db_name = "website_ban_xe"; 
$username = "root";          
$password = "";              

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Kết nối cơ sở dữ liệu thất bại: " . $e->getMessage());
}

// 2. Cấu hình Đường dẫn (Dùng IF để tránh lỗi "Constant already defined")
// Đường dẫn URL cho trình duyệt (Dùng cho thẻ <img>, <a>)
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/web_ban_xe/');
}

if (!defined('UPLOAD_URL')) {
    define('UPLOAD_URL', BASE_URL . 'assets/images/');
}

// Đường dẫn vật lý trên ổ đĩa (Dùng cho PHP: move_uploaded_file, unlink)
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', BASE_PATH . 'assets/images/');
}
?>