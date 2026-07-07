<?php
require_once 'config/database.php';
require_once 'config/config.php'; // Để lấy BASE_URL cho hình ảnh

if (isset($_POST['keyword']) && !empty(trim($_POST['keyword']))) {
    $keyword = "%" . trim($_POST['keyword']) . "%";
    
    try {
        // Tìm kiếm xe theo tên hoặc mô tả
        $stmt = $conn->prepare("SELECT id, name, price, image FROM products WHERE name LIKE ? OR description LIKE ? LIMIT 6");
        $stmt->execute([$keyword, $keyword]);
        $results = $stmt->fetchAll();

        if ($results) {
            foreach ($results as $row) {
                // Tạo đường dẫn ảnh chuẩn
                $image_path = BASE_URL . 'assets/images/' . $row['image'];
                $product_url = BASE_URL . 'product_detail.php?id=' . $row['id'];
                
                echo '
                <a href="'.$product_url.'" class="search-item-ajax" style="display: flex; align-items: center; padding: 12px; text-decoration: none; border-bottom: 1px solid #eee; gap: 15px; transition: 0.2s;">
                    <img src="'.$image_path.'" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                    <div style="flex: 1;">
                        <div style="color: #333; font-weight: 700; font-size: 0.9rem; margin-bottom: 2px;">'.$row['name'].'</div>
                        <div style="color: #e74c3c; font-size: 0.85rem; font-weight: 600;">'.number_format($row['price']).'đ</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #ccc; font-size: 0.7rem;"></i>
                </a>';
            }
            // Thêm dòng "Xem tất cả" nếu muốn chuyên nghiệp hơn
            echo '<div style="padding: 10px; text-align: center; background: #f9f9f9;">
                    <small style="color: #666;">Nhấn Enter để xem tất cả kết quả</small>
                  </div>';
        } else {
            echo '<div style="padding: 20px; text-align: center; color: #888;">
                    <i class="fas fa-search-minus" style="font-size: 1.5rem; display: block; margin-bottom: 10px;"></i>
                    Không tìm thấy mẫu xe nào phù hợp.
                  </div>';
        }
    } catch (Exception $e) {
        echo '<div style="padding: 10px; color: red;">Lỗi hệ thống: ' . $e->getMessage() . '</div>';
    }
}
?>