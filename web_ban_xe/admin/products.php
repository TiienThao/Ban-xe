<?php
// 1. Kiểm tra quyền truy cập ngay đầu file
require_once 'check_admin.php'; 

// Chỉ cho phép Warehouse hoặc Super Admin (hoặc role 1, 2) truy cập
if (!hasPermission(['warehouse', 'admin', 'super_admin'])) {
    echo "<script>alert('Bạn không có quyền truy cập khu vực quản lý sản phẩm!'); window.location.href='index.php';</script>";
    exit;
}

// 2. Nhúng cấu hình database
require_once '../config/database.php'; 

// 3. Xử lý cập nhật số lượng nhanh
if (isset($_POST['update_stock'])) {
    $p_id = $_POST['product_id'];
    $new_stock = (int)$_POST['stock_value'];
    $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->execute([$new_stock, $p_id]);
    header("Location: products.php?status=updated");
    exit();
}

// 4. Xử lý thay đổi trạng thái Sản phẩm bán chạy
if (isset($_GET['action']) && $_GET['action'] == 'toggle_best') {
    $id = $_GET['id'];
    $current_status = $_GET['status'];
    $new_status = ($current_status == 1) ? 0 : 1;

    $stmt = $conn->prepare("UPDATE products SET is_best_seller = ? WHERE id = ?");
    $stmt->execute([$new_status, $id]);
    header("Location: products.php?status=updated");
    exit();
}

// 5. Xử lý Tìm kiếm và Lấy danh sách sản phẩm
$search = $_GET['search'] ?? '';
$sql = "SELECT p.*, c.name as cat_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id";

if (!empty($search)) {
    $sql .= " WHERE p.name LIKE :search OR c.name LIKE :search";
}
$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->execute();
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sản phẩm | Hệ thống Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; box-sizing: border-box; }
        body { display: flex; background: #f4f7f6; min-height: 100vh; color: #444; }
        
        /* Sidebar */
        .sidebar { width: 260px; background: #1a1a1a; color: white; height: 100vh; position: fixed; padding: 25px; z-index: 100; }
        .sidebar h2 { color: #ffcc00; margin-bottom: 40px; text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; font-size: 20px; }
        .sidebar a { color: #adb5bd; text-decoration: none; display: flex; align-items: center; gap: 15px; padding: 12px 15px; border-radius: 8px; margin-bottom: 10px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #ffcc0022; color: #ffcc00; transform: translateX(5px); }
        
        /* Content */
        .main { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .search-container { position: relative; max-width: 400px; width: 100%; }
        .search-container input { width: 100%; padding: 12px 45px 12px 15px; border: 1px solid #ddd; border-radius: 10px; outline: none; }
        .search-container i { position: absolute; right: 15px; top: 15px; color: #aaa; }
        
        .btn { padding: 12px 22px; text-decoration: none; border-radius: 10px; font-weight: 600; font-size: 14px; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; }
        .btn-green { background: #2ecc71; color: white; }
        .btn-orange { background: #e67e22; color: white; }
        
        /* Table */
        .table-container { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; color: #888; font-weight: 600; text-transform: uppercase; font-size: 11px; padding: 20px 15px; text-align: left; border-bottom: 1px solid #f1f1f1; }
        td { padding: 15px; border-bottom: 1px solid #f1f1f1; vertical-align: middle; }
        
        .img-product { width: 80px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        .badge-cat { background: #f0f2f5; color: #555; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .price-text { color: #e74c3c; font-weight: bold; }
        .stock-input { width: 60px; padding: 8px; border: 1px solid #ddd; border-radius: 6px; text-align: center; }
        
        /* Thông báo */
        .alert { background: #2ecc71; color: white; padding: 15px 25px; border-radius: 10px; position: fixed; top: 20px; right: 20px; z-index: 1000; box-shadow: 0 5px 15px rgba(0,0,0,0.2); animation: fadeOut 3s forwards; }
        @keyframes fadeOut { 0% { opacity: 1; } 80% { opacity: 1; } 100% { opacity: 0; visibility: hidden; } }
        
        .low-stock { color: #e67e22; font-size: 11px; font-weight: bold; display: block; margin-top: 5px; }
        .badge-super { background: #e74c3c; color: white; padding: 2px 8px; border-radius: 4px; font-size: 10px; vertical-align: middle; margin-left: 10px; }
    </style>
</head>
<body>

    <?php if(isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
        <div class="alert"><i class="fas fa-check-circle"></i> Hệ thống đã cập nhật dữ liệu!</div>
    <?php endif; ?>

    <div class="sidebar">
        <h2>CAR ADMIN <?= $is_super_power ? '<br><span class="badge-super">SUPER POWER</span>' : '' ?></h2>
        <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="products.php" class="active"><i class="fas fa-car"></i> Sản phẩm</a>
        <a href="categories.php"><i class="fas fa-tags"></i> Hãng xe</a>
        <a href="orders.php"><i class="fas fa-shopping-cart"></i> Đơn hàng</a>
        <a href="../index.php" target="_blank" style="margin-top: 20px; border-top: 1px solid #333; padding-top: 20px;">
            <i class="fas fa-external-link-alt"></i> Xem Website
        </a>
    </div>

    <div class="main">
        <div class="header-actions">
            <div>
                <h1 style="color: #2c3e50;">Quản lý kho xe</h1>
                <form action="" method="GET" class="search-container" style="margin-top:15px;">
                    <input type="text" name="search" placeholder="Tìm tên xe hoặc hãng..." value="<?= htmlspecialchars($search) ?>">
                    <i class="fas fa-search"></i>
                </form>
            </div>
            
            <div style="display:flex; gap:12px;">
                <a href="product_add.php" class="btn btn-green">
                    <i class="fas fa-plus-circle"></i> Thêm xe mới
                </a>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Ảnh</th>
                        <th>Thông tin xe</th>
                        <th>Hãng</th>
                        <th style="text-align:center">Bán chạy</th>
                        <th>Giá bán</th>
                        <th>Số lượng kho</th>
                        <th style="text-align:right">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($products) > 0): ?>
                        <?php foreach($products as $row): ?>
                        <tr>
                            <td>
                                <?php 
                                $imgName = basename($row['img'] ?? $row['image'] ?? ''); 
                                $src = (!empty($imgName)) ? "../uploads/" . $imgName : "../uploads/no-image.png";
                                ?>
                                <img src="<?= $src ?>" class="img-product" onerror="this.src='https://via.placeholder.com/80x50?text=No+Img'">
                            </td>
                            <td>
                                <div style="font-weight: bold; color: #333;"><?= htmlspecialchars($row['name']) ?></div>
                                <small style="color:#aaa">Mã: #<?= $row['id'] ?></small>
                            </td>
                            <td><span class="badge-cat"><?= htmlspecialchars($row['cat_name'] ?? 'Trống') ?></span></td>
                            
                            <td style="text-align: center;">
                                <a href="?action=toggle_best&id=<?= $row['id'] ?>&status=<?= $row['is_best_seller'] ?? 0 ?>" style="font-size: 18px;">
                                    <i class="<?= ($row['is_best_seller'] ?? 0) == 1 ? 'fas fa-star' : 'far fa-star' ?>" 
                                       style="color: <?= ($row['is_best_seller'] ?? 0) == 1 ? '#f1c40f' : '#ccc' ?>"></i>
                                </a>
                            </td>

                            <td><span class="price-text"><?= number_format($row['price']) ?>₫</span></td>
                            
                            <td>
                                <form method="POST" style="display:flex; align-items:center; gap:5px">
                                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                    <input type="number" name="stock_value" value="<?= $row['stock'] ?>" class="stock-input">
                                    <button type="submit" name="update_stock" class="btn-update" style="background:#3498db; color:white; border:none; padding:5px 8px; border-radius:4px; cursor:pointer;">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </form>
                                <?php if($row['stock'] <= 3): ?>
                                    <span class="low-stock"><i class="fas fa-exclamation-triangle"></i> Sắp hết</span>
                                <?php endif; ?>
                            </td>

                            <td style="text-align:right">
                                <a href="product_edit.php?id=<?= $row['id'] ?>" style="color:#3498db; margin-right:15px;"><i class="fas fa-edit fa-lg"></i></a> 
                                <?php if($is_super_power): ?>
                                <a href="product_delete.php?id=<?= $row['id'] ?>" style="color:#e74c3c;" onclick="return confirm('Xác nhận xóa xe này?')"><i class="fas fa-trash-alt fa-lg"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:50px; color:#999;">Không có dữ liệu.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>