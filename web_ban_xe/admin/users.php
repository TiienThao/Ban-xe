<?php
// 1. Bật hiển thị lỗi để dễ kiểm tra
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once '../config/database.php';
} catch (Exception $e) {
    die("<p style='color:red;'>Lỗi kết nối database: " . $e->getMessage() . "</p>");
}

// 2. Xử lý tìm kiếm khách hàng
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $conn->prepare("SELECT * FROM users ORDER BY id DESC");
    $stmt->execute();
}
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý khách hàng</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f1f1; padding-bottom: 15px; margin-bottom: 20px; }
        .header-left { display: flex; align-items: center; gap: 15px; } /* Căn chỉnh tiêu đề và badge tổng số lượng */
        .header-actions { display: flex; gap: 10px; align-items: center; } /* Quản lý cụm nút hành động bên phải */
        h2 { margin: 0; color: #2c3e50; }
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; }
        .search-box input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        .search-box button { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 14px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #2c3e50; color: white; }
        tr:hover { background: #f9f9f9; }
        .btn-home { background: #7f8c8d; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; } /* Style nút trang chủ */
        .btn-home:hover { background: #95a5a6; }
        .btn-edit { color: #3498db; text-decoration: none; font-weight: bold; margin-right: 12px; }
        .btn-delete { color: #e74c3c; text-decoration: none; font-weight: bold; }
        .no-data { text-align: center; color: #888; padding: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h2>👥 QUẢN LÝ KHÁCH HÀNG</h2>
                <span style="background: #2ecc71; color: white; padding: 5px 12px; border-radius: 20px; font-size: 13px; font-weight: bold;">
                    Tổng: <?= count($customers) ?> khách hàng
                </span>
            </div>
            <div class="header-actions">
                <a href="index.php" class="btn-home">🏠 TRANG CHỦ</a>
            </div>
        </div>

        <form method="GET" class="search-box">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm theo tên tài khoản hoặc email...">
            <button type="submit">Tìm kiếm</button>
            <?php if (!empty($search)): ?>
                <a href="users.php" style="padding: 10px; color: #666; text-decoration: none;">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên tài khoản</th>
                    <th>Email</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($customers) > 0): ?>
                    <?php foreach($customers as $c): ?>
                    <tr>
                        <td>#<?= $c['id'] ?></td>
                        <td><strong><?= htmlspecialchars($c['username']) ?></strong></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td>
                            <a href="user_edit.php?id=<?= $c['id'] ?>" class="btn-edit">Sửa</a>
                            <a href="user_delete.php?id=<?= $c['id'] ?>" class="btn-delete" onclick="return confirm('Bạn có chắc chắn muốn xóa khách hàng này?')">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="no-data">Không tìm thấy khách hàng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>