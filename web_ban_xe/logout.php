<?php
// 1. Khởi tạo session để PHP biết đang làm việc với phiên nào
session_start();

// 2. Xóa toàn bộ các biến trong session (user_id, username, role...)
$_SESSION = array();

// 3. Nếu sử dụng cookie để lưu session ID, hãy xóa nó đi (tùy chọn nhưng nên làm)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Hủy bỏ hoàn toàn session trên server
session_destroy();

// 5. Chuyển hướng người dùng về trang đăng nhập hoặc trang chủ
header("Location: login.php");
exit;
?>