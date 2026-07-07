<?php
require_once '../config/database.php';

$edit_id = $_GET['edit_id'] ?? null;
$data = null;

if ($edit_id) {
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$edit_id]);
    $data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $role = $_POST['role'];

    if ($edit_id) {
        $conn->prepare("UPDATE admins SET username=?, password=?, role=? WHERE id=?")->execute([$user, $pass, $role, $edit_id]);
    } else {
        $conn->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, ?)")->execute([$user, $pass, $role]);
    }
    header("Location: employee_manager.php");
}
?>

<div style="max-width:400px; margin:50px auto; border:1px solid #ccc; padding:20px; border-radius:10px;">
    <h3><?= $edit_id ? "CẬP NHẬT NHÂN VIÊN" : "THÊM NHÂN VIÊN MỚI" ?></h3>
    <form method="POST">
        <label>Tên đăng nhập:</label><br>
        <input type="text" name="username" value="<?= $data['username'] ?? '' ?>" required style="width:100%; padding:8px; margin:10px 0;">
        
        <label>Mật khẩu:</label><br>
        <input type="text" name="password" value="<?= $data['password'] ?? '' ?>" required style="width:100%; padding:8px; margin:10px 0;">
        
        <label>Vai trò:</label><br>
        <select name="role" style="width:100%; padding:8px; margin:10px 0;">
            <option value="admin" <?= (isset($data) && $data['role']=='admin')?'selected':'' ?>>Admin</option>
            <option value="sales" <?= (isset($data) && $data['role']=='sales')?'selected':'' ?>>Bán hàng</option>
            <option value="warehouse" <?= (isset($data) && $data['role']=='warehouse')?'selected':'' ?>>Kho hàng</option>
        </select><br><br>
        
        <button type="submit" style="background:green; color:white; border:none; padding:10px 20px; cursor:pointer;">LƯU THÔNG TIN</button>
        <a href="employee_manager.php">Hủy bỏ</a>
    </form>
</div>