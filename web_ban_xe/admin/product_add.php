<?php 
// 1. Kiểm tra quyền truy cập PHẢI ĐẶT ĐẦU TIÊN
session_start();
require_once '../config/database.php'; 
require_once 'check_admin.php'; // Đảm bảo file này tồn tại trong cùng thư mục

if (!hasPermission(['warehouse', 'admin', 'super_admin'])) {
    die("<div style='color:red; text-align:center; margin-top:50px;'>
            <h2>Lỗi: Tài khoản của bạn không có quyền quản lý Kho hàng!</h2>
            <a href='index.php'>Quay lại bảng điều khiển</a>
         </div>");
}

// 2. Lấy danh sách hãng xe (Categories)
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// 3. Xử lý khi nhấn nút Xác nhận thêm
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $cat_id = $_POST['category_id'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $description = trim($_POST['description']);
    
    // Thông số mô hình
    $scale = $_POST['scale'] ?: '1:18';
    $material = $_POST['material'] ?: 'Kim loại nguyên khối (Diecast)';
    $brand_name = $_POST['brand_name'];
    $dimensions = $_POST['dimensions'];
    $features = $_POST['features'];

    // Xử lý ảnh sản phẩm
    $img_name = "no-image.png"; 
    if (!empty($_FILES['img_file']['name'])) {
        $ext = pathinfo($_FILES['img_file']['name'], PATHINFO_EXTENSION);
        $img_name = time() . "_" . str_replace(' ', '_', $name) . "." . $ext;
        $target_dir = "../assets/images/";
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        move_uploaded_file($_FILES['img_file']['tmp_name'], $target_dir . $img_name);
    }

    // 4. Thực hiện chèn vào database
    try {
        $sql = "INSERT INTO products (name, category_id, price, stock, img, description, scale, material, brand_name, dimensions, features) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $name, $cat_id, $price, $stock, $img_name, 
            $description, $scale, $material, $brand_name, $dimensions, $features
        ]);
        
        header("Location: products.php?status=added");
        exit();
    } catch (PDOException $e) {
        $error_msg = "Lỗi Database: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm xe mới | Admin Control Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-color: #ffcc00; --dark-bg: #1a1a1a; --text-gray: #666; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
        .card { max-width: 900px; margin: auto; padding: 40px; background: #fff; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); border-top: 6px solid var(--primary-color); }
        h3 { margin-top: 0; color: #111; font-size: 24px; margin-bottom: 30px; display: flex; align-items: center; gap: 12px; }
        
        .form-group { margin-bottom: 20px; }
        label { font-weight: 700; display: block; margin-bottom: 10px; color: #333; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        input, select, textarea { 
            width: 100%; padding: 14px; border: 2px solid #eee; border-radius: 10px; box-sizing: border-box; outline: none; transition: 0.3s; font-size: 15px;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--primary-color); background: #fffdf5; }
        
        .specs-section { background: #fafafa; border: 2px dashed #ddd; padding: 25px; border-radius: 15px; margin: 30px 0; position: relative; }
        .specs-title { position: absolute; top: -12px; left: 20px; background: #fff; padding: 0 15px; font-size: 12px; color: var(--text-gray); font-weight: 800; border-radius: 20px; border: 1px solid #ddd; }

        .btn-group { display: flex; gap: 15px; margin-top: 40px; }
        .btn-save { background: var(--dark-bg); color: var(--primary-color); border: none; padding: 16px; border-radius: 12px; cursor: pointer; flex: 2; font-weight: 800; font-size: 16px; text-transform: uppercase; transition: 0.3s; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .btn-save:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.3); background: #000; }
        .btn-back { background: #fff; color: #e74c3c; text-decoration: none; padding: 16px; border-radius: 12px; flex: 1; text-align: center; font-size: 16px; font-weight: 800; border: 2px solid #e74c3c; transition: 0.3s; }
        .btn-back:hover { background: #e74c3c; color: #fff; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .alert { padding: 15px; background: #fee; color: #c00; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>

<div class="card">
    <h3><i class="fas fa-plus-circle" style="color: var(--primary-color);"></i> THÊM SIÊU XE MỚI</h3>
    
    <?php if(isset($error_msg)): ?>
        <div class="alert"><i class="fas fa-exclamation-triangle"></i> <?= $error_msg ?></div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label><i class="fas fa-signature"></i> Tên mô hình sản phẩm:</label>
            <input type="text" name="name" placeholder="Ví dụ: Porsche 911 GT3 RS 2023" required>
        </div>
        
        <div class="grid-2">
            <div class="form-group">
                <label><i class="fas fa-industry"></i> Thương hiệu hãng xe:</label>
                <select name="category_id" required>
                    <option value="">-- Chọn hãng xe --</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-camera"></i> Hình ảnh (HD):</label>
                <input type="file" name="img_file" accept="image/*" required>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label><i class="fas fa-money-check-alt"></i> Giá niêm yết (VNĐ):</label>
                <input type="number" name="price" placeholder="Ví dụ: 2500000" required min="0">
            </div>
            <div class="form-group">
                <label><i class="fas fa-warehouse"></i> Số lượng nhập kho:</label>
                <input type="number" name="stock" placeholder="0" required min="0">
            </div>
        </div>

        <div class="specs-section">
            <div class="specs-title">THÔNG SỐ KỸ THUẬT MÔ HÌNH</div>
            
            <div class="grid-2">
                <div class="form-group">
                    <label>Tỷ lệ thu nhỏ:</label>
                    <input type="text" name="scale" placeholder="1:18, 1:24..." value="1:18">
                </div>
                <div class="form-group">
                    <label>Nhà sản xuất mô hình:</label>
                    <input type="text" name="brand_name" placeholder="Bburago, Maisto, Autoart...">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Vật liệu chế tạo:</label>
                    <input type="text" name="material" value="Kim loại nguyên khối (Diecast)">
                </div>
                <div class="form-group">
                    <label>Kích thước tổng thể:</label>
                    <input type="text" name="dimensions" placeholder="Dài x Rộng x Cao">
                </div>
            </div>

            <div class="form-group">
                <label>Các tính năng nổi bật:</label>
                <input type="text" name="features" placeholder="Ví dụ: Mở full cửa, vô lăng xoay, nội thất thảm cỏ...">
            </div>
        </div>

        <div class="form-group">
            <label><i class="fas fa-edit"></i> Nội dung mô tả & Giới thiệu:</label>
            <textarea name="description" rows="5" placeholder="Mô tả về lịch sử xe hoặc độ chi tiết của sản phẩm..."></textarea>
        </div>
        
        <div class="btn-group">
            <a href="products.php" class="btn-back">HỦY BỎ</a>
            <button type="submit" name="add_product" class="btn-save">LƯU VÀO HỆ THỐNG</button>
        </div>
    </form>
</div>

</body>
</html>