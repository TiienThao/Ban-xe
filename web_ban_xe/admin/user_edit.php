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

// 2. LẤY THÔNG TIN KHÁCH HÀNG (Đổi từ accounts sang users)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    die("<script>alert('Khách hàng không tồn tại!'); window.location.href='users.php';</script>");
}

// 3. XỬ LÝ KHI NHẤN NÚT CẬP NHẬT
if (isset($_POST['btn_update'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Nếu không nhập mật khẩu mới thì chỉ cập nhật email, giữ nguyên mật khẩu cũ
    if (empty($password)) {
        // Đã sửa: Đổi sang bảng users
        $sql = "UPDATE users SET email = ? WHERE id = ?";
        $conn->prepare($sql)->execute([$email, $id]);
    } else {
        // Đã sửa: Đổi sang bảng users
        $sql = "UPDATE users SET email = ?, password = ? WHERE id = ?";
        $conn->prepare($sql)->execute([$email, $password, $id]);
    }

    echo "<script>alert('Cập nhật khách hàng thành công!'); window.location.href='users.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa khách hàng</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: white; padding: 35px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #2c3e50; margin-top: 0; margin-bottom: 25px; }
        label { font-size: 14px; font-weight: bold; color: #555; display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 12px; margin-bottom: 20px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; font-size: 15px; }
        .btn-submit { width: 100%; padding: 12px; background: #2ecc71; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 16px; transition: 0.3s; }
        .btn-submit:hover { background: #27ae60; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>📝 CẬP NHẬT KHÁCH HÀNG</h2>
        <form method="POST">
            <label>Tên tài khoản (Không thể sửa)</label>
            <input type="text" value="<?= htmlspecialchars($customer['username']) ?>" disabled style="background: #e9ecef; color: #6c757d;">
            
            <label>Địa chỉ Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($customer['email']) ?>" required placeholder="Nhập email...">
            
            <label>Mật khẩu mới (Để trống nếu không đổi)</label>
            <input type="text" name="password" placeholder="Nhập mật khẩu mới...">
            
            <button type="submit" name="btn_update" class="btn-submit">LƯU THÔNG TIN</button>
            <a href="users.php" class="back-link">← Quay lại danh sách</a>
        </form>
    </div>
</body>
</html>