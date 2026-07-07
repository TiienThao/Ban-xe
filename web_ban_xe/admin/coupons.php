<?php
require_once 'check_admin.php';
require_once '../config/database.php';

// Bảo vệ trang: Chỉ Super Admin và Marketing mới được vào
if (!hasPermission(['marketing'])) {
    die("Bản không có quyền truy cập khu vực khuyến mãi!");
}

$msg = '';

// Xử lý Thêm mã mới
if (isset($_POST['add_coupon'])) {
    $code = strtoupper(trim($_POST['code']));
    $discount = $_POST['discount_percent'];
    $expiry = $_POST['expiry_date'];
    
    try {
        $stmt = $conn->prepare("INSERT INTO coupons (code, discount_percent, expiry_date) VALUES (?, ?, ?)");
        $stmt->execute([$code, $discount, $expiry]);
        $msg = "Thêm mã giảm giá thành công!";
    } catch (PDOException $e) {
        $msg = "Lỗi: Mã này đã tồn tại hoặc dữ liệu sai!";
    }
}

// Xử lý Xóa mã
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
    header("Location: coupons.php");
}

// Lấy danh sách mã
$coupons = $conn->query("SELECT * FROM coupons ORDER BY expiry_date DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Khuyến mãi | Cars Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { display: flex; margin: 0; background: #f8f9fa; font-family: sans-serif; }
        .main-content { flex: 1; margin-left: 260px; padding: 30px; }
        .card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        input, select { padding: 10px; margin-right: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn-add { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        .badge { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .active { background: #e8f5e9; color: #2e7d32; }
        .expired { background: #ffebe6; color: #e74c3c; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h1>🎁 Chương trình khuyến mãi</h1>
        
        <?php if($msg): ?>
            <p style="color: green; font-weight: bold;"><?= $msg ?></p>
        <?php endif; ?>

        <div class="card">
            <h3>Tạo mã Voucher mới</h3>
            <form method="POST" style="margin-top: 15px;">
                <input type="text" name="code" placeholder="Ví dụ: GIAM20K" required>
                <input type="number" name="discount_percent" placeholder="% Giảm (1-100)" min="1" max="100" required>
                <input type="date" name="expiry_date" required title="Ngày hết hạn">
                <button type="submit" name="add_coupon" class="btn-add">Kích hoạt mã</button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách Voucher đang chạy</h3>
            <table>
                <thead>
                    <tr>
                        <th>MÃ CODE</th>
                        <th>MỨC GIẢM</th>
                        <th>HẠN DÙNG</th>
                        <th>TRẠNG THÁI</th>
                        <th>THAO TÁC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($coupons as $c): 
                        $is_expired = strtotime($c['expiry_date']) < time();
                    ?>
                    <tr>
                        <td><b style="color: #2980b9;"><?= $c['code'] ?></b></td>
                        <td><?= $c['discount_percent'] ?>%</td>
                        <td><?= date('d/m/Y', strtotime($c['expiry_date'])) ?></td>
                        <td>
                            <?php if($is_expired): ?>
                                <span class="badge expired">Hết hạn</span>
                            <?php else: ?>
                                <span class="badge active">Đang chạy</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Xóa mã này?')" style="color: #e74c3c;"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>