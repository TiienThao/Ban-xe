<?php
// 1. Kiểm tra quyền và nhúng file hệ thống ngay đầu trang
require_once 'check_admin.php';
// Mở rộng quyền cho cả warehouse và admin/super_admin
if (!hasPermission(['warehouse', 'admin'])) {
    die("<script>alert('Lỗi: Bạn không có quyền truy cập!'); window.location.href='index.php';</script>");
}

require_once '../config/database.php'; 

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Lấy dữ liệu cũ và KIỂM TRA TÊN CỘT ẢNH thực tế trong DB
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "<script>alert('Sản phẩm không tồn tại!'); window.location.href='products.php';</script>";
    exit;
}

// Xác định tên cột ảnh (img hay image) để tránh lỗi Fatal Error
$column_img = array_key_exists('image', $product) ? 'image' : 'img';

$categories = $conn->query("SELECT * FROM categories")->fetchAll();

// 3. XỬ LÝ CẬP NHẬT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;
    
    // Thông số mô hình
    $scale = $_POST['scale'];
    $material = $_POST['material'];
    $brand_name = $_POST['brand_name'];
    $dimensions = $_POST['dimensions'];
    $features = $_POST['features'];

    // Xử lý ảnh an toàn
    $image_name = $product[$column_img]; 
    if (isset($_FILES['image']) && $_FILES['image']['name'] != "") {
        $image_name = time() . '_' . $_FILES['image']['name']; // Thêm time() để tránh trùng tên
        move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/" . $image_name);
    }

    try {
        // CẬP NHẬT DATABASE - Sử dụng biến $column_img đã xác định ở trên
        $sql = "UPDATE products SET 
                name=?, category_id=?, price=?, description=?, $column_img=?, is_best_seller=?, 
                scale=?, material=?, brand_name=?, dimensions=?, features=? 
                WHERE id=?";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $name, $category_id, $price, $description, $image_name, $is_best_seller, 
            $scale, $material, $brand_name, $dimensions, $features, $id
        ]);

        echo "<script>alert('Cập nhật thành công!'); window.location.href='products.php';</script>";
        exit;
    } catch (PDOException $e) {
        die("Lỗi Database: " . $e->getMessage());
    }
}

require_once '../includes/header.php'; // Đưa header xuống sau logic xử lý redirect
?>

<div class="container" style="margin-top: 40px; max-width: 850px; margin-bottom: 50px; font-family: 'Segoe UI', sans-serif;">
    <div style="background: #fff; padding: 35px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
        <h3 style="margin-bottom: 25px; border-bottom: 2px solid #eee; padding-bottom: 15px; color: #1a1a1a;">
            <i class="fas fa-edit"></i> SỬA THÔNG TIN XE
        </h3>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label style="font-weight: bold;">Tên xe:</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-top: 8px;">
                </div>
                <div>
                    <label style="font-weight: bold;">Hãng xe:</label>
                    <select name="category_id" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-top: 8px; background: white;">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label style="font-weight: bold;">Giá bán (VNĐ):</label>
                    <input type="number" name="price" value="<?= $product['price'] ?>" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-top: 8px;">
                </div>
                <div style="display: flex; align-items: flex-end;">
                    <label style="width: 100%; padding: 12px; background: #fff9e6; border-radius: 8px; border: 1px solid #ffeaa7; cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: bold;">
                        <input type="checkbox" name="is_best_seller" value="1" <?= ($product['is_best_seller'] == 1) ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                        Sản phẩm bán chạy ⭐
                    </label>
                </div>
            </div>

            <div style="background: #f9f9f9; padding: 25px; border-radius: 12px; border: 1px solid #eee; margin-bottom: 25px;">
                <h4 style="margin-top: 0; color: #d35400; text-transform: uppercase; font-size: 0.9rem; margin-bottom: 15px;">
                    <i class="fas fa-tools"></i> Thông số mô hình chi tiết
                </h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label style="font-size: 0.85rem;">Tỷ lệ:</label>
                        <input type="text" name="scale" value="<?= htmlspecialchars($product['scale'] ?? '1:18') ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-top: 5px;">
                    </div>
                    <div>
                        <label style="font-size: 0.85rem;">Hãng sản xuất mô hình:</label>
                        <input type="text" name="brand_name" value="<?= htmlspecialchars($product['brand_name'] ?? '') ?>" placeholder="VD: Bburago, Autoart..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-top: 5px;">
                    </div>
                    <div>
                        <label style="font-size: 0.85rem;">Chất liệu:</label>
                        <input type="text" name="material" value="<?= htmlspecialchars($product['material'] ?? 'Kim loại nguyên khối') ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-top: 5px;">
                    </div>
                    <div>
                        <label style="font-size: 0.85rem;">Kích thước (DxRxC):</label>
                        <input type="text" name="dimensions" value="<?= htmlspecialchars($product['dimensions'] ?? '') ?>" placeholder="VD: 25cm x 10cm..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-top: 5px;">
                    </div>
                </div>
            </div>

            <div style="margin-bottom: 25px; display: flex; gap: 25px; align-items: center; background: #fafafa; padding: 20px; border-radius: 12px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: bold;">Ảnh hiện tại:</label>
                    <?php 
                        $display_img = basename($product[$column_img] ?? '');
                        $img_path = (!empty($display_img)) ? "../uploads/" . $display_img : "../uploads/no-image.png";
                    ?>
                    <img src="<?= $img_path ?>" style="width: 120px; height: 80px; object-fit: cover; border-radius: 8px; border: 2px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);" onerror="this.src='https://via.placeholder.com/120x80?text=No+Image'">
                </div>
                <div style="flex: 1;">
                    <label style="font-weight: bold;">Thay đổi ảnh mới:</label>
                    <input type="file" name="image" style="width: 100%; margin-top: 10px; cursor: pointer;">
                    <small style="color: #888; display: block; margin-top: 5px;">Hỗ trợ: JPG, PNG, WEBP</small>
                </div>
            </div>

            <div style="margin-bottom: 30px;">
                <label style="font-weight: bold;">Mô tả chi tiết:</label>
                <textarea name="description" rows="5" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-top: 8px; resize: vertical;"><?= htmlspecialchars($product['description']) ?></textarea>
            </div>

            <div style="display: flex; gap: 15px;">
                <a href="products.php" style="flex: 1; text-align: center; padding: 15px; background: #f5f5f5; text-decoration: none; color: #666; border-radius: 10px; font-weight: bold; transition: 0.3s;">HỦY</a>
                <button type="submit" style="flex: 2; padding: 15px; background: #1a1a1a; color: #ffcc00; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; font-size: 1rem; transition: 0.3s;">
                    LƯU THAY ĐỔI
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>