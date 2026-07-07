<?php
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = trim($_POST['username']);
    $p = trim($_POST['password']); // Trong DB của bạn đang dùng 123456 (không mã hóa)
    $e = trim($_POST['email']);

    if (!empty($u) && !empty($p)) {
        try {
            // Kiểm tra username tồn tại
            $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$u]);
            
            if ($check->rowCount() > 0) {
                $error = "Tên đăng nhập đã tồn tại!";
            } else {
                // INSERT bỏ full_name vì DB không có
                $sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'user')";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$u, $p, $e]);
                
                echo "<script>alert('Đăng ký thành công!'); window.location.href='login.php';</script>";
                exit;
            }
        } catch (PDOException $ex) {
            $error = "Lỗi hệ thống: " . $ex->getMessage();
        }
    }
}
?>

<div class="container" style="max-width: 400px; margin: 50px auto;">
    <form action="" method="POST" style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1);">
        <h2 style="text-align: center;">ĐĂNG KÝ</h2>
        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
        
        <label>Email:</label>
        <input type="email" name="email" required style="width:100%; padding:10px; margin:10px 0;">
        
        <label>Tên đăng nhập:</label>
        <input type="text" name="username" required style="width:100%; padding:10px; margin:10px 0;">
        
        <label>Mật khẩu:</label>
        <input type="password" name="password" required style="width:100%; padding:10px; margin:10px 0;">
        
        <button type="submit" style="width:100%; padding:15px; background:#ffcc00; font-weight:bold; border:none; cursor:pointer;">ĐĂNG KÝ</button>
    </form>
</div>