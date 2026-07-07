<?php
require_once 'config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Lấy thông tin từ Session và Form
    $user_id = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : 0;
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $user_name = isset($_POST['user_name']) ? strip_tags(trim($_POST['user_name'])) : '';
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 5;
    $comment = isset($_POST['comment']) ? strip_tags(trim($_POST['comment'])) : '';
    $image_name = null;

    // --- BƯỚC CHỐT CHẶN: KIỂM TRA ĐIỀU KIỆN MUA HÀNG ---
    if ($user_id == 0) {
        $_SESSION['error'] = "Bạn cần đăng nhập để thực hiện chức năng này.";
        header("Location: login.php");
        exit();
    }

    $check_sql = "SELECT o.id FROM orders o 
                  JOIN order_items oi ON o.id = oi.order_id 
                  WHERE o.user_id = :uid 
                  AND oi.product_id = :pid 
                  AND o.status = 'delivered' 
                  LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->execute(['uid' => $user_id, 'pid' => $product_id]);

    if (!$check_stmt->fetch()) {
        $_SESSION['error'] = "Hành động không hợp lệ! Bạn chưa nhận sản phẩm này.";
        header("Location: product_detail.php?id=" . $product_id);
        exit();
    }
    // --- KẾT THÚC KIỂM TRA ---

    // 2. Xử lý Upload ảnh
    if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] == 0) {
        $target_dir = "assets/images/reviews/";
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES["review_image"]["name"], PATHINFO_EXTENSION);
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array(strtolower($file_extension), $allowed_types)) {
            $image_name = time() . '_' . uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $image_name;

            if (!move_uploaded_file($_FILES["review_image"]["tmp_name"], $target_file)) {
                $image_name = null;
            }
        }
    }

    // 3. Lưu vào Database
    if ($product_id > 0 && !empty($user_name) && !empty($comment)) {
        try {
            // Thêm user_id vào bảng để quản lý tốt hơn nếu cần
            $sql = "INSERT INTO product_reviews (product_id, user_id, user_name, rating, comment, image, created_at) 
                    VALUES (:pid, :uid, :uname, :rate, :cmt, :img, NOW())";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'pid'   => $product_id,
                'uid'   => $user_id,
                'uname' => $user_name,
                'rate'  => $rating,
                'cmt'   => $comment,
                'img'   => $image_name
            ]);

            $_SESSION['msg'] = "Cảm ơn bạn đã đánh giá sản phẩm!";
        } catch (PDOException $e) {
            error_log("Lỗi lưu bình luận: " . $e->getMessage());
            $_SESSION['error'] = "Lỗi hệ thống, vui lòng thử lại sau.";
        }
    }

    // 4. Quay lại trang chi tiết kèm theo thông báo
    header("Location: product_detail.php?id=" . $product_id . "&msg=success");
    exit();
} else {
    header("Location: index.php");
    exit();
}