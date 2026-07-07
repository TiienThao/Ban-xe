<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once '../config/database.php';
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

if (isset($_POST['btn_add'])) {
    $u = $_POST['username'];
    $p = $_POST['password'];
    $r = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute([$u, $p, $r]);
    header("Location: employee_manager.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm nhân viên</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: white; padding: 35px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 380px; }
        h2 { text-align: center; margin-top: 0; color: #333; }
        label { font-size: 13px; font-weight: bold; color: #666; }
        input, select { width: 100%; padding: 12px; margin: 8px 0 20px 0; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #1a1a1a; color: #ffcc00; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
        .back { display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>➕ THÊM NHÂN VIÊN</h2>
        <?php if(isset($db_error)) echo "<p style='color:red'>Lỗi kết nối: $db_error</p>"; ?>
        <form method="POST">
            <label>Tên đăng nhập</label>
            <input type="text" name="username" required placeholder="Ví dụ: sales_01">
            
            <label>Mật khẩu</label>
            <input type="text" name="password" required placeholder="Nhập mật khẩu">
            
            <label>Quyền hạn</label>
            <select name="role">
                <option value="admin">Admin</option>
                <option value="sales">Sales (Bán hàng)</option>
                <option value="warehouse">Warehouse (Kho)</option>
            </select>
            
            <button type="submit" name="btn_add">XÁC NHẬN THÊM</button>
            <a href="employee_manager.php" class="back">← Quay lại danh sách</a>
        </form>
    </div>
</body>
</html>