<?php 
require_once '../config/database.php'; 

// 1. Xử lý THÊM hãng xe mới
if (isset($_POST['add_cat'])) {
    $name = trim($_POST['cat_name']);
    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
    }
    header("Location: categories.php?status=added");
    exit();
}

// 2. Xử lý XÓA hãng xe
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Lưu ý: Nếu xóa hãng, các sản phẩm thuộc hãng đó có thể bị lỗi link (tùy cài đặt DB)
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: categories.php?status=deleted");
    exit();
}

// 3. Xử lý CẬP NHẬT (SỬA) hãng xe
if (isset($_POST['edit_cat'])) {
    $id = $_POST['cat_id'];
    $name = trim($_POST['cat_name']);
    $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
    $stmt->execute([$name, $id]);
    header("Location: categories.php?status=updated");
    exit();
}

// Lấy danh sách hãng xe hiện có
$categories = $conn->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Hãng Xe | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 40px; color: #333; }
        .box { max-width: 700px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        h3 { margin-bottom: 20px; color: #2c3e50; border-left: 4px solid #e67e22; padding-left: 10px; }
        
        /* Form style */
        .form-add { display: flex; gap: 10px; margin-bottom: 30px; background: #f9f9f9; padding: 15px; border-radius: 8px; }
        input { flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 6px; outline: none; }
        input:focus { border-color: #e67e22; }
        button { padding: 12px 25px; background: #2ecc71; color: white; border: none; cursor: pointer; border-radius: 6px; font-weight: bold; transition: 0.3s; }
        button:hover { background: #27ae60; }

        /* Table style */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #f8f9fa; padding: 15px; text-align: left; font-size: 14px; color: #777; }
        td { padding: 15px; border-bottom: 1px solid #eee; }
        tr:hover { background: #fafafa; }

        /* Action buttons */
        .btn-edit { color: #3498db; text-decoration: none; margin-right: 10px; font-size: 14px; }
        .btn-delete { color: #e74c3c; text-decoration: none; font-size: 14px; }
        .btn-back { display: inline-block; margin-top: 20px; color: #7f8c8d; text-decoration: none; font-size: 14px; }
        .btn-back:hover { color: #2c3e50; text-decoration: underline; }
    </style>
</head>
<body>

    <div class="box">
        <h3><i class="fas fa-tags"></i> Quản lý danh mục hãng xe</h3>

        <form method="POST" class="form-add">
            <input type="text" name="cat_name" placeholder="Nhập tên hãng mới (VD: Porsche, McLaren...)" required>
            <button type="submit" name="add_cat"><i class="fas fa-plus"></i> Thêm</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th width="10%">ID</th>
                    <th>Tên hãng xe</th>
                    <th width="30%">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($categories as $c): ?>
                <tr>
                    <td>#<?= $c['id'] ?></td>
                    <td>
                        <form method="POST" style="display: flex; gap: 5px;">
                            <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                            <input type="text" name="cat_name" value="<?= htmlspecialchars($c['name']) ?>" style="padding: 5px; border-radius: 4px; border: 1px solid #eee; width: 100%;">
                            <button type="submit" name="edit_cat" style="padding: 5px 10px; background: #3498db; font-size: 12px;"><i class="fas fa-save"></i></button>
                        </form>
                    </td>
                    <td>
                        <a href="?delete=<?= $c['id'] ?>" class="btn-delete" onclick="return confirm('Cảnh báo: Nếu bạn xóa hãng này, các sản phẩm liên quan sẽ mất hãng. Bạn chắc chứ?')">
                            <i class="fas fa-trash-alt"></i> Xóa
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <a href="products.php" class="btn-back"><i class="fas fa-arrow-left"></i> Quay lại trang Quản lý sản phẩm</a>
    </div>

</body>
</html>