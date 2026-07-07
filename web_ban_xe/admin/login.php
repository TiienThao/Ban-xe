<?php
session_start();
// Điều hướng nếu đã đăng nhập rồi
if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    header("Location: index.php");
    exit;
}

// Nhúng file kết nối (lùi 1 cấp thư mục để vào config)
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = isset($_POST['username']) ? trim($_POST['username']) : '';
    $p = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($u) && !empty($p)) {
        try {
            // 1. Truy vấn bảng admins (sử dụng PDO để chống SQL Injection)
            $sql = "SELECT * FROM admins WHERE username = :username LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['username' => $u]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin) {
                // 2. Kiểm tra mật khẩu (Hỗ trợ cả 123456 và password_hash)
                $auth = false;
                if ($p === $admin['password']) {
                    $auth = true; 
                } elseif (password_verify($p, $admin['password'])) {
                    $auth = true;
                }

                if ($auth) {
                    // 3. Đăng nhập thành công -> Thiết lập Session Quản trị
                    $_SESSION['admin_logged'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_user'] = $admin['username'];
                    $_SESSION['admin_role'] = $admin['role']; // super_admin, sales, warehouse

                    // 4. Điều hướng vào Dashboard
                    header("Location: index.php");
                    exit;
                } else {
                    $error = "Mật khẩu quản trị không đúng!";
                }
            } else {
                $error = "Tài khoản không tồn tại trong hệ thống quản trị!";
            }
        } catch (PDOException $e) {
            $error = "Lỗi hệ thống: " . $e->getMessage();
        }
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - Cars Store Control Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 400px; border-top: 5px solid #ffcc00; }
        .login-box h2 { text-align: center; color: #1a1a1a; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 2px; }
        .login-box p { text-align: center; color: #666; font-size: 14px; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; transition: 0.3s; }
        .form-group input:focus { border-color: #ffcc00; outline: none; box-shadow: 0 0 8px rgba(255,204,0,0.2); }
        .btn-login { width: 100%; padding: 14px; background: #1a1a1a; color: #ffcc00; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; text-transform: uppercase; transition: 0.3s; }
        .btn-login:hover { background: #333; transform: translateY(-2px); }
        .error-msg { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid #f5c6cb; }
        .back-home { display: block; text-align: center; margin-top: 20px; text-decoration: none; color: #888; font-size: 13px; }
        .back-home:hover { color: #333; }
    </style>
</head>
<body>

<div class="login-box">
    <h2>Admin Panel</h2>
    <p>Hệ thống quản lý mô hình xe Cars Store</p>

    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="form-group">
            <label>Tên đăng nhập Quản trị:</label>
            <input type="text" name="username" placeholder="Nhập username..." required autofocus>
        </div>

        <div class="form-group">
            <label>Mật khẩu:</label>
            <input type="password" name="password" placeholder="Nhập mật khẩu..." required>
        </div>

        <button type="submit" class="btn-login">Đăng nhập hệ thống</button>
    </form>

    <a href="../index.php" class="back-home">← Quay lại trang chủ khách hàng</a>
</div>

</body>
</html>