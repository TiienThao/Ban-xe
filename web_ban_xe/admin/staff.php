<?php
// Bật hiển thị lỗi để debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';

// Xử lý Xóa
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    if ($del_id === 1) {
        // ĐÃ SỬA: Điều hướng về đúng trang staff.php thay vì employee_manager.php
        echo "<script>alert('Không thể xóa tài khoản Admin gốc!'); window.location.href='staff.php';</script>";
        exit();
    } else {
        $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$del_id]);
        // ĐÃ SỬA: Điều hướng về đúng trang staff.php thay vì employee_manager.php
        header("Location: staff.php");
        exit();
    }
}

$admins = $conn->query("SELECT * FROM admins ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý nhân viên</title>
    <style>
        body { font-family: 'Segoe UI', Arial; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        .header-actions { display: flex; gap: 10px; align-items: center; } /* Thêm style quản lý khoảng cách cụm nút hành động */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #1a1a1a; color: white; }
        .btn-home { background: #7f8c8d; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; } /* Style nút trang chủ admin */
        .btn-home:hover { background: #95a5a6; }
        .btn-add { background: #27ae60; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; }
        .btn-add:hover { background: #2ecc71; }
        .btn-edit { color: #2980b9; text-decoration: none; font-weight: bold; }
        .btn-delete { color: #c0392b; text-decoration: none; font-weight: bold; margin-left: 10px; }
        .role-badge { background: #f1c40f; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🛠️ QUẢN LÝ NHÂN VIÊN</h2>
            <div class="header-actions">
                <a href="index.php" class="btn-home">🏠 TRANG CHỦ</a>
                <a href="employee_add.php" class="btn-add">+ THÊM MỚI</a>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Vai trò</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($admins as $a): ?>
                <tr>
                    <td>#<?= $a['id'] ?></td>
                    <td><strong><?= htmlspecialchars($a['username']) ?></strong></td>
                    <td><span class="role-badge"><?= strtoupper($a['role']) ?></span></td>
                    <td>
                        <a href="employee_edit.php?id=<?= $a['id'] ?>" class="btn-edit">Sửa</a>
                        <a href="?delete_id=<?= $a['id'] ?>" class="btn-delete" onclick="return confirm('Chắc chắn muốn xóa nhân viên này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>