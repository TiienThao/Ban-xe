<?php 
// 1. Khởi động cấu hình và kết nối
require_once 'config/database.php'; 
require_once 'includes/header.php'; 

// 2. Lấy ID danh mục từ URL và ép kiểu số nguyên để bảo mật
$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 3. Lấy thông tin danh mục để hiển thị tiêu đề
$sql_cat = "SELECT name FROM categories WHERE id = :id";
$stmt_cat = $conn->prepare($sql_cat);
$stmt_cat->execute(['id' => $cat_id]);
$category = $stmt_cat->fetch();

// 4. Lấy tất cả sản phẩm thuộc danh mục này
$sql_prod = "SELECT * FROM products WHERE category_id = :id ORDER BY id DESC";
$stmt_prod = $conn->prepare($sql_prod);
$stmt_prod->execute(['id' => $cat_id]);
$products = $stmt_prod->fetchAll();
?>

<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div class="section-header" style="text-align: center; margin-bottom: 50px; margin-top: 20px;">
        <h2 style="font-size: 2.2rem; color: #1a1a1a; margin-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
            <?php echo $category ? 'HÃNG XE: ' . $category['name'] : 'DANH MỤC KHÔNG TỒN TẠI'; ?>
        </h2>
        <div style="width: 70px; height: 4px; background: #ffcc00; margin: 0 auto; border-radius: 2px;"></div>
    </div>

    <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; padding-bottom: 80px;">
        <?php if($products): ?>
            <?php foreach($products as $item): ?>
                <div class="product-card">
                    <div class="product-image-wrapper">
                        <img src="<?php echo BASE_URL; ?>assets/images/<?php echo $item['image']; ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>">
                        
                        <div class="view-overlay">
                            <a href="product_detail.php?id=<?php echo $item['id']; ?>" class="btn-overlay">XEM CHI TIẾT</a>
                        </div>
                    </div>

                    <div class="product-info">
                        <h3 class="product-title">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </h3>
                        
                        <div class="product-price-box">
                            <span class="price-value">
                                <?php echo number_format($item['price'], 0, ',', '.'); ?> 
                                <small>VNĐ</small>
                            </span>
                        </div>

                        <div class="product-actions">
                            <a href="product_detail.php?id=<?php echo $item['id']; ?>" class="btn-info">
                                Chi tiết
                            </a>
                            <a href="cart.php?action=add&id=<?php echo $item['id']; ?>" class="btn-cart">
                                <i class="fas fa-shopping-cart"></i> Mua ngay
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 100px 20px; background: #f9f9f9; border-radius: 15px;">
                <i class="fas fa-car-crash" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                <p style="color: #666; font-size: 1.2rem; font-style: italic;">Hiện chưa có mẫu xe nào trong danh mục này.</p>
                <a href="index.php" style="display: inline-block; margin-top: 20px; color: #1a1a1a; background: #ffcc00; padding: 10px 25px; border-radius: 30px; text-decoration: none; font-weight: bold; transition: 0.3s;">
                    ← Quay lại trang chủ
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    /* CSS Nâng cao cho giao diện chuyên nghiệp */
    .product-card {
        background: #fff;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 1px solid #f0f0f0;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-12px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        border-color: #ffcc00;
    }

    .product-image-wrapper {
        height: 220px;
        overflow: hidden;
        position: relative;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .product-image-wrapper img {
        width: 90%;
        height: 90%;
        object-fit: contain;
        transition: 0.6s ease;
    }

    .product-card:hover img {
        transform: scale(1.1) rotate(2deg);
    }

    /* Lớp phủ khi hover */
    .view-overlay {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.4);
        display: flex;
        justify-content: center;
        align-items: center;
        opacity: 0;
        transition: 0.3s;
    }

    .product-card:hover .view-overlay { opacity: 1; }

    .btn-overlay {
        color: white;
        border: 2px solid #ffcc00;
        padding: 10px 20px;
        text-decoration: none;
        border-radius: 25px;
        font-weight: 700;
        font-size: 0.75rem;
        background: rgba(0,0,0,0.2);
    }

    .btn-overlay:hover { background: #ffcc00; color: #000; }

    /* Thông tin sản phẩm */
    .product-info { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }

    .product-title {
        font-size: 1rem;
        font-weight: 700;
        color: #222;
        margin-bottom: 15px;
        height: 40px;
        line-height: 1.4;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .price-value { color: #e74c3c; font-size: 1.4rem; font-weight: 800; }
    .price-value small { font-size: 0.8rem; color: #999; margin-left: 2px; }

    .product-actions { display: flex; gap: 10px; margin-top: auto; padding-top: 15px; }

    .btn-info, .btn-cart {
        flex: 1;
        text-align: center;
        padding: 12px 5px;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.85rem;
        transition: 0.3s;
    }

    .btn-info { background: #f8f8f8; color: #555; border: 1px solid #eee; }
    .btn-info:hover { background: #eee; color: #000; }

    .btn-cart { background: #1a1a1a; color: #ffcc00; }
    .btn-cart:hover { background: #ffcc00; color: #1a1a1a; }
</style>

<?php require_once 'includes/footer.php'; ?>