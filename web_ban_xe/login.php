<?php
require_once 'includes/header.php';
// Đảm bảo $conn đã được khởi tạo từ config/database.php bên trong header.php

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = isset($_POST['username']) ? trim($_POST['username']) : '';
    $p = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($u) && !empty($p)) {
        // 1. TRUY VẤN CHỈ Ở BẢNG USERS (Khách hàng)
        $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['username' => $u]);
        $user = $stmt->fetch();

        if ($user) {
            $db_pass = trim($user['password']);

            // 2. KIỂM TRA MẬT KHẨU
            $auth = false;
            if ($p === $db_pass) {
                $auth = true; // Khớp văn bản thuần (123456)
            } elseif (password_verify($p, $db_pass)) {
                $auth = true; // Khớp mã hóa hash
            }

            if ($auth) {
                // 3. ĐĂNG NHẬP THÀNH CÔNG -> Lưu Session Khách hàng
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => trim($user['username']),
                    'full_name' => isset($user['full_name']) ? $user['full_name'] : $user['username']
                ];

                // 4. ĐIỀU HƯỚNG VỀ TRANG CHỦ MUA XE
                echo "<script>window.location.href='index.php';</script>";
                exit;
            } else {
                $error = "Mật khẩu không chính xác!";
            }
        } else {
            $error = "Tài khoản khách hàng không tồn tại!";
        }
    }
}
?>

<div class="container" style="max-width: 400px; margin: 80px auto; padding: 20px;">
    <form action="" method="POST" style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); border: 1px solid #eee;">
        <h2 style="text-align: center; margin-bottom: 25px; font-weight: 800; color: #333;">ĐĂNG NHẬP</h2>
        
        <?php if(isset($error)): ?>
            <div style="color: #fff; background: #dc3545; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 20px;">
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-bottom: 15px;">
            <label style="font-weight: 600;">Tên đăng nhập:</label>
            <input type="text" name="username" required style="width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
        </div>
        
        <div style="margin-bottom: 25px;">
            <label style="font-weight: 600;">Mật khẩu:</label>
            <input type="password" name="password" required style="width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
        </div>
        
        <button type="submit" style="width: 100%; padding: 15px; background: #1a1a1a; color: #ffcc00; border: none; font-weight: bold; cursor: pointer; border-radius: 6px; text-transform: uppercase;">
            Vào mua xe
        </button>
        
        <p style="text-align: center; margin-top: 15px; font-size: 14px;">
            Chưa có tài khoản? <a href="register.php" style="color: #1a1a1a; font-weight: bold;">Đăng ký ngay</a>
        </p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>