<?php 
require_once 'config/database.php'; 
require_once 'includes/header.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. LẤY DỮ LIỆU
$banners = []; $categories = []; $best_sellers = [];
try {
    // Lấy banner
    $stmt_bn = $conn->query("SELECT * FROM banners WHERE status = 1 ORDER BY id DESC");
    if ($stmt_bn) $banners = $stmt_bn->fetchAll(PDO::FETCH_ASSOC);

    // Lấy sản phẩm bán chạy
    $stmt_best = $conn->query("SELECT * FROM products WHERE is_best_seller = 1 ORDER BY id DESC LIMIT 8");
    if ($stmt_best) $best_sellers = $stmt_best->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    error_log("Lỗi truy vấn: " . $e->getMessage()); 
}
?>

<style>
    /* --- THEME & LAYOUT --- */
    :root { 
        --shopee-orange: #ee4d2d; 
        --bg-light: #f5f5f5; 
        --shadow-sm: 0 1px 1px rgba(0,0,0,0.05);
    }
    body { background-color: var(--bg-light); }
    .container { max-width: 1200px; margin: 0 auto; padding: 0 15px; }

    /* --- BANNER SECTION (FIXED) --- */
    .shopee-promo-section { padding: 20px 0; }
    .hero-wrapper { display: flex; gap: 10px; height: 310px; }
    
    .main-slider { 
        flex: 2; 
        position: relative; 
        border-radius: 4px; 
        overflow: hidden; 
        background: #e0e0e0; /* Nền xám khi chưa load được ảnh */
    }
    
    .slide { 
        display: none; /* Mặc định ẩn để JS điều khiển */
        width: 100%; 
        height: 100%; 
    }
    
    /* Hiển thị cưỡng bức slide đầu tiên để tránh lỗi trắng trang */
    .slide:first-child { display: block; } 
    
    .slide.active { display: block; animation: fade 0.8s ease-in-out; }
    .slide img { width: 100%; height: 100%; object-fit: cover; }

    .sub-banners { flex: 1; display: flex; flex-direction: column; gap: 10px; }
    .sub-item { flex: 1; border-radius: 4px; overflow: hidden; }
    .sub-item img { width: 100%; height: 100%; object-fit: cover; transition: 0.3s; }
    .sub-item img:hover { transform: scale(1.03); }

    /* --- PRODUCT GRID --- */
    .product-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); 
        gap: 15px; 
        margin-top: 20px;
    }
    .p-card { 
        background: #fff; 
        border: 1px solid transparent; 
        transition: 0.3s; 
        position: relative;
        box-shadow: var(--shadow-sm);
    }
    .p-card:hover { 
        border-color: var(--shopee-orange); 
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .p-img { height: 190px; padding: 10px; display: flex; align-items: center; justify-content: center; }
    .p-img img { max-width: 100%; max-height: 100%; object-fit: contain; }
    
    .p-info { padding: 12px; }
    .p-name { font-size: 14px; height: 40px; overflow: hidden; margin-bottom: 8px; }
    .p-price { color: var(--shopee-orange); font-size: 16px; font-weight: 600; }

    /* Badge & Wishlist */
    .badge-hot { 
        position: absolute; top: 10px; left: 10px; background: #ee4d2d; 
        color: #fff; padding: 2px 8px; font-size: 11px; font-weight: bold; z-index: 2;
    }
    .wishlist-btn { 
        position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,0.9);
        border: none; width: 32px; height: 32px; border-radius: 50%; 
        cursor: pointer; z-index: 3; transition: 0.3s;
    }
    .wishlist-btn.active { color: var(--shopee-orange); }

    @keyframes fade { from { opacity: 0.4; } to { opacity: 1; } }
</style>

<div class="container">
    <div style="text-align: right; padding: 15px 0;">
        <a href="wishlist_view.php" style="color: var(--shopee-orange); text-decoration: none; font-weight: bold;">
            <i class="fas fa-heart"></i> Danh sách yêu thích của bạn
        </a>
    </div>

    <section class="shopee-promo-section">
        <div class="hero-wrapper">
            <div class="main-slider" id="slider-container">
                <?php if(!empty($banners)): ?>
                    <?php foreach($banners as $index => $bn): ?>
                        <div class="slide <?= $index === 0 ? 'active' : '' ?>">
                            <img src="assets/images/banners/<?= htmlspecialchars($bn['image_url']) ?>" 
                                 onerror="this.src='https://via.placeholder.com/800x310?text=Banner+Lỗi'">
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="slide active">
                        <img src="https://via.placeholder.com/800x310?text=Chưa+Có+Banner+Trong+DB">
                    </div>
                <?php endif; ?>
            </div>

            <div class="sub-banners">
                <div class="sub-item"><img src="https://via.placeholder.com/400x150?text=Khuyến+Mãi+1"></div>
                <div class="sub-item"><img src="https://via.placeholder.com/400x150?text=Khuyến+Mãi+2"></div>
            </div>
        </div>
    </section>

    <section>
        <h2 style="margin: 30px 0 15px; font-size: 20px;">🔥 BÁN CHẠY NHẤT</h2>
        <div class="product-grid">
            <?php foreach($best_sellers as $p): 
                $is_liked = false;
                if(isset($_SESSION['user']['id'])) {
                    $st = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
                    $st->execute([$_SESSION['user']['id'], $p['id']]);
                    $is_liked = ($st->rowCount() > 0);
                }
            ?>
            <div class="p-card">
                <span class="badge-hot">HOT</span>
                <button class="wishlist-btn <?= $is_liked ? 'active' : '' ?>" onclick="handleWishlist(<?= $p['id'] ?>, this)">
                    <i class="<?= $is_liked ? 'fas' : 'far' ?> fa-heart"></i>
                </button>
                <a href="product_detail.php?id=<?= $p['id'] ?>" style="text-decoration:none; color:inherit;">
                    <div class="p-img">
                        <img src="assets/images/<?= htmlspecialchars($p['img'] ?? 'no-image.png') ?>" 
                             onerror="this.src='assets/images/no-image.png'">
                    </div>
                    <div class="p-info">
                        <div class="p-name"><?= htmlspecialchars($p['name']) ?></div>
                        <div class="p-price"><?= number_format($p['price'], 0, ',', '.') ?>đ</div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Logic Slider
let slideIndex = 0;
function showSlides() {
    const slides = document.querySelectorAll(".slide");
    if (slides.length <= 1) return;
    
    slides.forEach(s => {
        s.style.display = "none";
        s.classList.remove("active");
    });
    
    slideIndex++;
    if (slideIndex >= slides.length) slideIndex = 0;
    
    slides[slideIndex].style.display = "block";
    slides[slideIndex].classList.add("active");
    
    setTimeout(showSlides, 4000);
}
// Chạy slider sau khi trang load xong
window.onload = function() {
    if(document.querySelectorAll(".slide").length > 1) {
        setTimeout(showSlides, 4000);
    }
};

// Logic Wishlist
function handleWishlist(pId, btn) {
    fetch('wishlist.php?action=add&id=' + pId)
    .then(r => r.json())
    .then(data => {
        if(data.status === 'success') {
            btn.classList.add('active');
            btn.innerHTML = '<i class="fas fa-heart"></i>';
            alert('Đã thêm vào yêu thích!');
        } else if(data.status === 'exists') {
            alert('Sản phẩm đã có trong danh sách!');
        } else {
            window.location.href = 'login.php';
        }
    })
    .catch(() => { window.location.href = 'login.php'; });
}
</script>