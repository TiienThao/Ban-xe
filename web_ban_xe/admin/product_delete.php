<?php
require_once 'check_admin.php';
require_once '../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    try {
        // 1. Lấy tên ảnh cũ để xóa file trong thư mục assets/images
        $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            $image_path = "../assets/images/" . $product['image'];
            if (file_exists($image_path)) {
                unlink($image_path); // Xóa file ảnh vật lý
            }

            // 2. Xóa dòng dữ liệu trong database
            $sql = "DELETE FROM products WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
        }
    } catch (PDOException $e) {
        die("Lỗi xóa: " . $e->getMessage());
    }
}

header('Location: products.php');
exit;
?>
<?php 
require_once 'check_admin.php'; 
if (!hasPermission(['warehouse'])) {
    die("Lỗi: Tài khoản của bạn không có quyền quản lý Kho hàng!");
}
?>