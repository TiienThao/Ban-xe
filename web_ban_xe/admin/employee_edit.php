<?php
require_once '../config/database.php';

// Kiểm tra xem trên URL có tồn tại tham số id hay không
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Nếu không có ID, tự động đẩy người dùng về lại trang danh sách tổng staff.php
    header("Location: staff.php");
    exit();
}

$id = (int)$_GET['id'];
$success_msg = ""; // Biến lưu thông báo thành công

// XỬ LÝ LƯU THAY ĐỔI KHI SUBMIT FORM (ẤN NÚT LƯU)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'];
    $p = $_POST['password'];
    $r = $_POST['role'];

    // 1. Thực thi câu lệnh cập nhật thông tin vào cơ sở dữ liệu
    $conn->prepare("UPDATE admins SET username=?, password=?, role=? WHERE id=?")->execute([$u, $p, $r, $id]);
    
    // 2. Thiết lập thông báo thành công để hiển thị ra màn hình
    $success_msg = "Cập nhật thông tin nhân viên thành công!";
}

// LẤY DỮ LIỆU MỚI NHẤT TỪ DATABASE ĐỂ ĐỔ VÀO FORM
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$id]);
$admin = $stmt->fetch();

// Nếu tìm trong DB không thấy nhân viên này
if (!$admin) {
    echo "<script>alert('Nhân viên này không tồn tại trên hệ thống!'); window.location.href='staff.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa nhân viên</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: white; padding: 35px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 380px; position: relative; }
        input, select { width: 100%; padding: 12px; margin: 8px 0 20px 0; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #2980b9; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
        .alert-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
    <div class="box">
        <h2>📝 CẬP NHẬT NHÂN VIÊN</h2>
        
        <?php if(!empty($success_msg)): ?>
            <div class="alert-success">
                <?= $success_msg ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <label>Tên đăng nhập</label>
            <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" required>
            
            <label>Mật khẩu</label>
            <input type="text" name="password" value="<?= htmlspecialchars($admin['password']) ?>" required>
            
            <label>Quyền hạn</label>
            <select name="role">
                <option value="admin" <?= $admin['role']=='admin'?'selected':'' ?>>Admin</option>
                <option value="sales" <?= $admin['role']=='sales'?'selected':'' ?>>Sales</option>
                <option value="warehouse" <?= $admin['role']=='warehouse'?'selected':'' ?>>Warehouse</option>
                <option value="super_admin" <?= $admin['role']=='super_admin'?'selected':'' ?>>Super Admin</option>
            </select>
            
            <button type="submit" name="btn_edit">LƯU THAY ĐỔI</button>
            
            <a href="staff.php" style="display:block; text-align:center; margin-top:15px; color:#999; text-decoration:none;">Quay lại danh sách</a>
        </form>
    </div>
</body>
</html>