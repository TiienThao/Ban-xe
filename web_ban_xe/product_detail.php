<?php 
require_once 'config/database.php'; 
require_once 'includes/header.php'; 

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$product = null;
if ($id > 0) {
    // p.* lấy toàn bộ các cột thực tế (id, name, category_id, price, stock, img,...)
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();
}

if (!$product) {
    echo "<script>alert('Mẫu xe này không tồn tại!'); window.location.href='index.php';</script>";
    exit;
}

$stmt_rev = $conn->prepare("SELECT * FROM product_reviews WHERE product_id = ? ORDER BY id DESC");
$stmt_rev->execute([$id]);
$reviews = $stmt_rev->fetchAll();

// LOGIC KIỂM TRA ĐIỀU KIỆN ĐÁNH GIÁ
$can_review = false;
$error_reason = "";
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
    $check_sql = "SELECT o.id FROM orders o 
                  JOIN order_items oi ON o.id = oi.order_id 
                  WHERE o.user_id = :uid AND oi.product_id = :pid AND o.status = 'delivered' LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->execute(['uid' => $user_id, 'pid' => $id]);
    if ($check_stmt->fetch()) { $can_review = true; } 
    else { $error_reason = "Bạn cần hoàn tất mua hàng để đánh giá."; }
} else {
    $error_reason = "Vui lòng đăng nhập để gửi đánh giá.";
}
?>

<style>
@keyframes shake {
    0% { transform: translateX(0); }
    25% { transform: translateX(-2px); }
    50% { transform: translateX(2px); }
    75% { transform: translateX(-2px); }
    100% { transform: translateX(0); }
}
.fomo-flash {
    animation: shake 0.5s infinite;
    display: inline-block;
}
</style>

<div class="container" style="max-width: 1200px; margin: 50px auto; padding: 0 20px; font-family: 'Segoe UI', sans-serif;">
    <div style="display: flex; gap: 50px; flex-wrap: wrap; background: #fff; padding: 40px; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.08);">
        
        <div style="flex: 1; min-width: 350px;">
            <div style="border-radius: 15px; overflow: hidden; border: 1px solid #eee; background: #fdfdfd; position: sticky; top: 100px;">
                <img src="assets/images/<?php echo $product['img']; ?>" 
                     onerror="this.src='assets/images/no-image.png'"
                     style="width: 100%; height: auto; display: block; transition: 0.5s;"
                     onmouseover="this.style.transform='scale(1.05)'"
                     onmouseout="this.style.transform='scale(1)'">
            </div>
        </div>

        <div style="flex: 1; min-width: 350px;">
            <p style="color: #ffcc00; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">
                <?php echo $product['category_name'] ? $product['category_name'] : 'Mô hình cao cấp'; ?>
            </p>
            
            <h1 style="margin: 0; font-size: 2.5rem; font-weight: 900; color: #1a1a1a; line-height: 1.2;">
                <?php echo htmlspecialchars($product['name']); ?>
            </h1>

            <div style="margin-top: 10px; color: #ffcc00; font-size: 0.9rem;">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                <span style="color: #888; margin-left: 8px;">(<?= count($reviews) ?> đánh giá khách hàng)</span>
            </div>
            
            <div style="margin: 20px 0;">
                <span style="font-size: 2.2rem; color: #e74c3c; font-weight: 900;">
                    <?php echo number_format($product['price'], 0, ',', '.'); ?> <small style="font-size: 1.1rem;">VNĐ</small>
                </span>
            </div>

            <div style="margin-bottom: 25px;">
                <?php if(isset($product['stock']) && $product['stock'] > 0): ?>
                    <?php if($product['stock'] <= 5): ?>
                        <div class="fomo-flash" style="background: #fff5f5; border: 1px solid #feb2b2; padding: 10px 15px; border-radius: 10px;">
                            <span style="color: #e53e3e; font-weight: bold; font-size: 0.9rem;">
                                <i class="fas fa-fire"></i> CHỈ CÒN <?= $product['stock'] ?> SẢN PHẨM - ĐẶT NGAY KẺO HẾT!
                            </span>
                        </div>
                    <?php else: ?>
                        <span style="color: #27ae60; font-weight: 600; font-size: 0.9rem;">
                            <i class="fas fa-check"></i> Còn hàng (Số lượng trong kho: <?= $product['stock'] ?> chiếc)
                        </span>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: #888; font-weight: 600; font-size: 0.9rem;">
                        <i class="fas fa-box-open"></i> Tạm hết hàng
                    </span>
                <?php endif; ?>
            </div>

            <div style="margin-bottom: 25px;">
                <div style="display: flex; border-bottom: 2px solid #eee; margin-bottom: 15px; overflow-x: auto;">
                    <button id="btn-desc" onclick="switchTab('tab-desc', this)" style="padding: 10px 15px; border: none; background: none; font-weight: bold; color: #1a1a1a; border-bottom: 3px solid #ffcc00; cursor: pointer; white-space: nowrap;">MÔ TẢ</button>
                    <button id="btn-specs" onclick="switchTab('tab-specs', this)" style="padding: 10px 15px; border: none; background: none; font-weight: bold; color: #888; border-bottom: 3px solid transparent; cursor: pointer; white-space: nowrap;">THÔNG SỐ</button>
                    <button id="btn-reviews" onclick="switchTab('tab-reviews', this)" style="padding: 10px 15px; border: none; background: none; font-weight: bold; color: #888; border-bottom: 3px solid transparent; cursor: pointer; white-space: nowrap;">ĐÁNH GIÁ (<?= count($reviews) ?>)</button>
                </div>

                <div id="tab-desc" class="product-tab-content" style="line-height: 1.6; color: #444; background: #f8f9fa; padding: 20px; border-radius: 12px;">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </div>

                <div id="tab-specs" class="product-tab-content" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 12px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 0.9rem;">
                        <div>Tỷ lệ: <strong><?php echo htmlspecialchars($product['scale'] ?? '1:18'); ?></strong></div>
                        <div>Chất liệu: <strong><?php echo htmlspecialchars($product['material'] ?? 'Hợp kim'); ?></strong></div>
                        <div>Thương hiệu: <strong><?php echo htmlspecialchars($product['brand_name'] ?? 'Ferrari'); ?></strong></div>
                        <div>Kích thước: <strong><?php echo htmlspecialchars($product['dimensions'] ?? 'Chưa rõ'); ?></strong></div>
                    </div>
                </div>

                <div id="tab-reviews" class="product-tab-content" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 12px;">
                    <?php if ($can_review): ?>
                        <form action="process_review.php" method="POST" enctype="multipart/form-data" style="margin-bottom: 25px; padding: 15px; background: #fff; border-radius: 10px;">
                            <input type="hidden" name="product_id" value="<?= $id ?>">
                            <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                                <input type="text" name="user_name" value="<?= $_SESSION['user']['username'] ?>" readonly style="flex: 1; padding: 8px; border: 1px solid #ddd; background: #f5f5f5;">
                                <select name="rating" style="padding: 8px; border: 1px solid #ddd;">
                                    <option value="5">⭐⭐⭐⭐⭐</option>
                                    <option value="4">⭐⭐⭐⭐</option>
                                    <option value="3">⭐⭐⭐</option>
                                </select>
                            </div>
                            <textarea name="comment" placeholder="Cảm nhận của bạn..." required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; height: 70px; margin-bottom: 10px;"></textarea>
                            <input type="file" name="review_image" accept="image/*" style="font-size: 0.8rem; margin-bottom: 10px;">
                            <button type="submit" style="background: #1a1a1a; color: #ffcc00; border: none; padding: 10px 20px; border-radius: 5px; width: 100%; font-weight: bold;">GỬI ĐÁNH GIÁ</button>
                        </form>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; background: #fff; border-radius: 10px; border: 1px dashed #ddd; margin-bottom: 25px;">
                            <p style="color: #666; font-size: 0.9rem;"><?= $error_reason ?></p>
                        </div>
                    <?php endif; ?>

                    <div style="max-height: 350px; overflow-y: auto;">
                        <?php foreach($reviews as $r): ?>
                            <div style="background: #fff; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                                <strong><i class="fas fa-check-circle" style="color: #27ae60;"></i> <?= htmlspecialchars($r['user_name']) ?></strong>
                                <span style="float: right; color: #ffcc00;"><?= str_repeat('⭐', $r['rating']) ?></span>
                                <p style="font-size: 0.9rem; margin: 8px 0;"><?= htmlspecialchars($r['comment']) ?></p>
                                
                                <?php 
                                $review_img = $r['review_image'] ?? ($r['image'] ?? ($r['image_url'] ?? ''));
                                if(!empty($review_img)): 
                                ?>
                                    <div style="margin-top: 10px;">
                                        <img src="assets/images/reviews/<?php echo $review_img; ?>" style="max-width: 120px; height: auto; border-radius: 5px; border: 1px solid #ddd;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if(isset($product['stock']) && $product['stock'] > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <form action="cart.php" method="GET" style="display: flex; gap: 10px;">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" style="width: 70px; text-align: center; border-radius: 10px; border: 2px solid #eee;">
                        <button type="submit" style="flex: 1; background: #1a1a1a; color: #ffcc00; border: none; border-radius: 10px; font-weight: 900; padding: 15px;">🛒 THÊM VÀO GIỎ</button>
                    </form>
                    <a href="cart.php?action=add&id=<?= $id ?>&buy_now=1" style="display: block; width: 100%; background: #e74c3c; color: #fff; text-align: center; padding: 15px; text-decoration: none; border-radius: 10px; font-weight: 900;">⚡ MUA NGAY</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function switchTab(tabId, btn) {
    document.querySelectorAll('.product-tab-content').forEach(tab => tab.style.display = 'none');
    document.getElementById(tabId).style.display = 'block';
    const buttons = btn.parentElement.querySelectorAll('button');
    buttons.forEach(b => { b.style.color = '#888'; b.style.borderBottomColor = 'transparent'; });
    btn.style.color = '#1a1a1a';
    btn.style.borderBottomColor = '#ffcc00';
}
</script>

<?php require_once 'includes/footer.php'; ?>