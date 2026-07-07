<?php 
// 1. Khởi tạo bộ đệm và session ngay đầu file để tránh lỗi Header
ob_start(); 
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}

// 2. Xử lý đường dẫn và gọi file cấu hình
$root_path = dirname(__DIR__);
require_once $root_path . '/config/config.php';
require_once $root_path . '/config/database.php';

// 3. Lấy danh mục cho menu động
try {
    $stmt_nav = $conn->query("SELECT * FROM categories WHERE status = 1");
    $nav_categories = $stmt_nav->fetchAll();
} catch (Exception $e) {
    $nav_categories = [];
}

// 4. Tính số lượng sản phẩm trong giỏ hàng
$cart_count = 0;
if(isset($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CARS STORE - Thế giới mô hình xe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        /* Hiệu ứng Menu */
        .nav-link { position: relative; padding-bottom: 5px; transition: 0.3s; color: #ccc; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .nav-link::after {
            content: ''; position: absolute; width: 0; height: 2px;
            bottom: 0; left: 0; background-color: #ffcc00;
            transition: width 0.3s ease;
        }
        .nav-link:hover { color: #ffcc00 !important; }
        .nav-link:hover::after { width: 100%; }
        
        .cart-badge {
            background: #e74c3c; color: white; font-size: 0.7rem;
            padding: 2px 6px; border-radius: 50%; position: absolute;
            top: -8px; right: -12px; font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        /* Thanh tìm kiếm thông minh */
        .search-container { position: relative; flex: 1; max-width: 400px; margin: 0 30px; }
        .search-box { display: flex; background: #333; border-radius: 20px; padding: 5px 15px; align-items: center; border: 1px solid #444; }
        .search-box input { background: transparent; border: none; color: #fff; padding: 8px; width: 100%; outline: none; font-size: 0.9rem; }
        .search-box i { color: #888; }
        
        #search-results {
            position: absolute; top: 110%; left: 0; right: 0;
            background: #fff; z-index: 1001; border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            max-height: 450px; overflow-y: auto; display: none;
        }
    </style>
</head>
<body>

<header style="background: #1a1a1a; padding: 15px 0; box-shadow: 0 4px 20px rgba(0,0,0,0.4); position: sticky; top: 0; z-index: 1000; border-bottom: 1px solid #333;">
    <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px;">
        
        <a href="<?php echo BASE_URL; ?>index.php" style="color: #ffcc00; font-size: 1.6rem; font-weight: 800; text-decoration: none; text-transform: uppercase; letter-spacing: 1.5px; flex-shrink: 0;">
            <i class="fas fa-car-side"></i> CARS STORE
        </a>

        <div class="search-container">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="search-input" placeholder="Tìm kiếm mẫu xe..." autocomplete="off">
            </div>
            <div id="search-results"></div>
        </div>

        <nav>
            <ul style="display: flex; gap: 20px; list-style: none; margin: 0; padding: 0; align-items: center;">
                <li><a href="<?php echo BASE_URL; ?>index.php" class="nav-link" style="color: #fff;">Trang chủ</a></li>
                
                <?php foreach($nav_categories as $cat): ?>
                    <li>
                        <a href="<?php echo BASE_URL; ?>category.php?id=<?= $cat['id'] ?>" class="nav-link">
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <?php if(isset($_SESSION['user'])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>wishlist_view.php" class="nav-link">
                        <i class="fas fa-heart" style="color: #ff4d4d;"></i> Yêu thích
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>my_orders.php" class="nav-link">
                        <i class="fas fa-history"></i> Đơn hàng
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div style="display: flex; align-items: center; gap: 20px; flex-shrink: 0;">
            <a href="<?php echo BASE_URL; ?>cart.php" style="color: #fff; text-decoration: none; display: flex; align-items: center; gap: 8px; position: relative; font-weight: 500;">
                <i class="fas fa-shopping-cart" style="color: #ffcc00; font-size: 1.1rem;"></i> 
                <?php if($cart_count > 0): ?>
                    <span class="cart-badge"><?= $cart_count ?></span>
                <?php endif; ?>
            </a>

            <?php if(isset($_SESSION['user'])): ?>
                <div style="display: flex; align-items: center; gap: 15px; border-left: 1px solid #444; padding-left: 15px;">
                    <div style="display: flex; flex-direction: column; align-items: flex-end;">
                        <span style="color:#ffcc00; font-weight: 700; font-size: 0.8rem;">Hi, <?= htmlspecialchars($_SESSION['user']['username']) ?></span>
                        <?php if(isset($_SESSION['user']['role']) && $_SESSION['user']['role'] == 'admin'): ?>
                            <a href="<?php echo BASE_URL; ?>admin/index.php" style="color: #2ecc71; text-decoration: none; font-size: 0.65rem; text-transform: uppercase; font-weight: 800;">Quản trị</a>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo BASE_URL; ?>logout.php" style="color: #ff4d4d;" title="Đăng xuất"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>login.php" style="color: #1a1a1a; text-decoration: none; background: #ffcc00; padding: 6px 15px; border-radius: 6px; font-weight: 800; font-size: 0.8rem;">LOGIN</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const resultsBox = document.getElementById('search-results');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            let keyword = this.value.trim();
            if (keyword.length > 1) {
                resultsBox.style.display = 'block';
                resultsBox.innerHTML = '<div style="padding: 15px; color: #666;"><i class="fas fa-spinner fa-spin"></i> Đang tìm...</div>';

                fetch('<?php echo BASE_URL; ?>ajax_search.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'keyword=' + encodeURIComponent(keyword)
                })
                .then(response => response.text())
                .then(data => { resultsBox.innerHTML = data; });
            } else {
                resultsBox.style.display = 'none';
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (searchInput && !searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
            resultsBox.style.display = 'none';
        }
    });
});
</script>

<div class="main-content" style="max-width: 1200px; margin: 0 auto; padding: 20px; min-height: 70vh;">