<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'check_admin.php'; 
require_once '../config/database.php';

// Chỉ cho phép Admin và Marketing truy cập
if (!hasPermission(['marketing'])) {
    die("Bạn không có quyền truy cập khu vực này!");
}

$msg = '';
$err = '';

// Lấy thông báo từ URL nếu có
if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

$edit_banner = null;

// 1. LẤY THÔNG TIN BANNER CẦN SỬA
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt_edit = $conn->prepare("SELECT * FROM banners WHERE id = ?");
    $stmt_edit->execute([$edit_id]);
    $edit_banner = $stmt_edit->fetch();
    
    if (!$edit_banner) {
        $err = "Không tìm thấy banner cần sửa!";
    }
}

// 2. XỬ LÝ THÊM HOẶC CẬP NHẬT BANNER (Khi bấm nút save_banner)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_banner'])) {
    $title = trim($_POST['title']);
    $link = trim($_POST['link_url']);
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $banner_id = isset($_POST['banner_id']) ? (int)$_POST['banner_id'] : 0;

    $image_url = '';

    // Xử lý upload ảnh nếu có file được chọn
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $file_name = $_FILES['image']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_ext, $allowed_ext)) {
            $image_url = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $file_name);
            $target_dir = "../assets/images/banners/";
            $target_file = $target_dir . $image_url;

            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $err = "Lỗi: Không thể lưu file ảnh lên máy chủ.";
            }
        } else {
            $err = "Lỗi: Chỉ chấp nhận ảnh định dạng JPG, JPEG, PNG, WEBP.";
        }
    }

    // Nếu không có lỗi, tiến hành lưu vào Database
    if (empty($err)) {
        if ($banner_id > 0) {
            // HÀNH ĐỘNG CẬP NHẬT (SỬA)
            if (!empty($image_url)) {
                // Xóa ảnh cũ trên server
                $stmt_old = $conn->prepare("SELECT image_url FROM banners WHERE id = ?");
                $stmt_old->execute([$banner_id]);
                $old_banner = $stmt_old->fetch();
                if ($old_banner && file_exists("../assets/images/banners/" . $old_banner['image_url'])) {
                    unlink("../assets/images/banners/" . $old_banner['image_url']);
                }

                $stmt = $conn->prepare("UPDATE banners SET title = ?, image_url = ?, link_url = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $image_url, $link, $status, $banner_id]);
            } else {
                // Giữ nguyên ảnh cũ
                $stmt = $conn->prepare("UPDATE banners SET title = ?, link_url = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $link, $status, $banner_id]);
            }
            $success_msg = "Đã cập nhật banner thành công!";
            echo "<script>window.location.href = 'banners.php?msg=" . urlencode($success_msg) . "';</script>";
            exit();
        } else {
            // HÀNH ĐỘNG THÊM MỚI
            if (!empty($image_url)) {
                $stmt = $conn->prepare("INSERT INTO banners (title, image_url, link_url, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$title, $image_url, $link, $status]);
                
                $success_msg = "Đã đăng banner mới thành công!";
                echo "<script>window.location.href = 'banners.php?msg=" . urlencode($success_msg) . "';</script>";
                exit();
            } else {
                $err = "Lỗi: Vui lòng chọn ảnh cho banner mới.";
            }
        }
    }
}

// 3. XỬ LÝ XÓA BANNER
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $stmt_img = $conn->prepare("SELECT image_url FROM banners WHERE id = ?");
    $stmt_img->execute([$id]);
    $banner = $stmt_img->fetch();
    
    if ($banner) {
        $file_to_delete = "../assets/images/banners/" . $banner['image_url'];
        if (file_exists($file_to_delete)) {
            unlink($file_to_delete);
        }
        $conn->prepare("DELETE FROM banners WHERE id = ?")->execute([$id]);
    }
    
    $delete_msg = "Đã xóa banner thành công!";
    echo "<script>window.location.href = 'banners.php?msg=" . urlencode($delete_msg) . "';</script>";
    exit();
}

// 4. LẤY DANH SÁCH BANNER
$banners = $conn->query("SELECT * FROM banners ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Quảng cáo | Cars Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin: 0; background: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 30px; box-sizing: border-box; overflow-y: auto; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 25px; max-width: 650px; }
        label { font-weight: 600; font-size: 14px; color: #333; display: block; margin-bottom: 6px; }
        input[type="text"], select, input[type="file"] { padding: 10px; margin-bottom: 18px; width: 100%; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { background: #2ecc71; color: white; border: none; padding: 12px 20px; cursor: pointer; border-radius: 4px; font-weight: bold; width: 100%; font-size: 15px; transition: background 0.2s; }
        .btn-submit:hover { background: #27ae60; }
        .btn-cancel { background: #95a5a6; color: white; border: none; padding: 12px 20px; cursor: pointer; border-radius: 4px; font-weight: bold; text-decoration: none; display: block; text-align: center; margin-top: 8px; font-size: 15px; }
        .btn-cancel:hover { background: #7f8c8d; }
        .banner-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .banner-item { background: white; border-radius: 8px; overflow: hidden; border: 1px solid #e1e8ed; box-shadow: 0 2px 6px rgba(0,0,0,0.03); display: flex; flex-direction: column; }
        .banner-item img { width: 100%; height: 160px; object-fit: cover; border-bottom: 1px solid #eee; }
        .banner-info { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .banner-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px solid #f0f0f0; padding-top: 12px; }
        .btn-edit { color: #3498db; text-decoration: none; font-weight: bold; font-size: 14px; }
        .btn-edit:hover { color: #2980b9; }
        .btn-delete { color: #e74c3c; text-decoration: none; font-weight: bold; font-size: 14px; }
        .btn-delete:hover { color: #c0392b; }
        .alert { padding: 12px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .status-badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; color: white; text-transform: uppercase; }
        .status-active { background: #2ecc71; }
        .status-hidden { background: #e74c3c; }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="main-content">
            <h1><i class="fas fa-images"></i> Quản lý Banner & Quảng cáo</h1>
            
            <?php if(!empty($msg)): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if(!empty($err)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <div class="card">
                <h3>
                    <i class="fas <?= $edit_banner ? 'fa-edit' : 'fa-plus-circle' ?>"></i> 
                    <?= $edit_banner ? 'Sửa chương trình quảng cáo' : 'Thêm chương trình mới' ?>
                </h3>
                
                <form method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
                    <input type="hidden" name="banner_id" value="<?= $edit_banner ? $edit_banner['id'] : '' ?>">
                    
                    <label>Tên chương trình / Tiêu đề:</label>
                    <input type="text" name="title" value="<?= $edit_banner ? htmlspecialchars($edit_banner['title']) : '' ?>" placeholder="VD: Khuyến mãi xe mùa hè" required>
                    
                    <label>Link khi click vào banner (URL):</label>
                    <input type="text" name="link_url" value="<?= $edit_banner ? htmlspecialchars($edit_banner['link_url']) : '' ?>" placeholder="VD: products.php?id=5">
                    
                    <label>Trạng thái hiển thị:</label>
                    <select name="status">
                        <option value="1" <?= ($edit_banner && $edit_banner['status'] == 1) ? 'selected' : '' ?>>Đang hoạt động (Hiển thị)</option>
                        <option value="0" <?= ($edit_banner && $edit_banner['status'] == 0) ? 'selected' : '' ?>>Tạm ẩn</option>
                    </select>

                    <label>Hình ảnh Banner <?= $edit_banner ? '(Chỉ chọn nếu muốn thay đổi ảnh)' : '(Nên dùng kích cỡ 800x300)' ?>:</label>
                    <input type="file" name="image" accept="image/*" <?= $edit_banner ? '' : 'required' ?>>
                    
                    <?php if ($edit_banner): ?>
                        <div style="margin-bottom: 15px;">
                            <span style="font-size: 12px; color:#666;">Ảnh hiện tại:</span><br>
                            <img src="../assets/images/banners/<?= $edit_banner['image_url'] ?>" style="width: 150px; border-radius: 4px; margin-top: 5px; border:1px solid #ddd;" alt="Current Banner">
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="save_banner" class="btn-submit">
                        <i class="fas fa-save"></i> <?= $edit_banner ? 'Cập nhật thay đổi' : 'Đăng quảng cáo mới' ?>
                    </button>

                    <?php if ($edit_banner): ?>
                        <a href="banners.php" class="btn-cancel"><i class="fas fa-times"></i> Hủy chỉnh sửa</a>
                    <?php endif; ?>
                </form>
            </div>

            <h3><i class="fas fa-list"></i> Các quảng cáo đang có</h3>
            <div class="banner-list">
                <?php if(count($banners) == 0): ?>
                    <p style="color: #666; font-style: italic;">Hệ thống chưa có banner nào được đăng tải.</p>
                <?php endif; ?>

                <?php foreach($banners as $b): ?>
                    <div class="banner-item">
                        <img src="../assets/images/banners/<?= htmlspecialchars($b['image_url']) ?>" alt="Banner">
                        <div class="banner-info">
                            <div>
                                <strong style="color:#2c3e50; font-size: 16px;"><?= htmlspecialchars($b['title']) ?></strong>
                                <p style="font-size: 12px; color: #7f8c8d; margin: 8px 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <i class="fas fa-link"></i> Link: <?= htmlspecialchars($b['link_url']) ?>
                                </p>
                                <span class="status-badge <?= $b['status'] == 1 ? 'status-active' : 'status-hidden' ?>">
                                    <?= $b['status'] == 1 ? 'Đang bật' : 'Đang tắt' ?>
                                </span>
                            </div>
                            <div class="banner-actions">
                                <a href="?edit=<?= $b['id'] ?>" class="btn-edit">
                                    <i class="fas fa-edit"></i> Sửa
                                </a>
                                <a href="?delete=<?= $b['id'] ?>" class="btn-delete" onclick="return confirm('Bạn có chắc chắn muốn gỡ bỏ hoàn toàn quảng cáo này?')">
                                    <i class="fas fa-trash-alt"></i> Gỡ bỏ
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>