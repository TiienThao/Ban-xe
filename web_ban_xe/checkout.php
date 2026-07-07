<?php
session_start();
require_once 'config/database.php';
require_once 'includes/header.php';

// Kiểm tra giỏ hàng
if (empty($_SESSION['cart'])) { 
    header("Location: index.php"); 
    exit; 
}

/**
 * LOGIC CẬP NHẬT GIÁ MỚI NHẤT TRƯỚC KHI HIỂN THỊ
 */
$total_price = 0;
foreach ($_SESSION['cart'] as $id => $item) {
    // Truy vấn lấy giá mới nhất của sản phẩm (Porsche 911, v.v.)
    // Kiểm tra cả cột price và sale_price (ưu tiên sale_price nếu có)
    $stmt = $conn->prepare("SELECT price, sale_price FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product_db = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product_db) {
        // Nếu có giá khuyến mãi (>0) thì lấy sale_price, không thì lấy price
        $real_price = ($product_db['sale_price'] > 0) ? $product_db['sale_price'] : $product_db['price'];
        
        // Cập nhật lại vào Session để trang xử lý đơn hàng (order_process.php) cũng nhận giá đúng
        $_SESSION['cart'][$id]['price'] = $real_price;
        
        // Cộng dồn vào tổng tiền
        $total_price += $real_price * $item['quantity'];
    } else {
        // Trường hợp sản phẩm bị xóa khỏi DB, xóa luôn khỏi giỏ hàng
        unset($_SESSION['cart'][$id]);
    }
}

$shipping_fee = 30000; // Phí vận chuyển cố định
$final_total = $total_price + $shipping_fee;
?>

<div class="checkout-container" style="max-width: 1000px; margin: 40px auto; font-family: 'Segoe UI', Tahoma, sans-serif; background: #f4f4f4; padding: 20px; border-radius: 15px;">
    <h2 style="text-align: center; color: #333; margin-bottom: 30px; font-weight: 800;">XÁC NHẬN ĐƠN HÀNG</h2>
    
    <form id="checkoutForm">
        <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 25px;">
            
            <div style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                <h4 style="border-bottom: 2px solid #ee4d2d; padding-bottom: 10px; margin-bottom: 20px;">1. THÔNG TIN GIAO HÀNG</h4>
                <div style="margin-bottom: 15px;">
                    <input type="text" name="fullname" placeholder="Họ và tên người nhận" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <input type="tel" name="phone" placeholder="Số điện thoại" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <textarea name="address" placeholder="Địa chỉ giao hàng chi tiết" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:6px; height:80px;"></textarea>
                </div>
                
                <h4 style="border-bottom: 2px solid #ee4d2d; padding-bottom: 10px; margin-top: 30px; margin-bottom: 20px;">2. PHƯƠNG THỨC THANH TOÁN</h4>
                <label style="display: block; margin-bottom: 10px; cursor: pointer;">
                    <input type="radio" name="payment_method" value="cod" checked> Thanh toán khi nhận hàng (COD)
                </label>
                <label style="display: block; cursor: pointer;">
                    <input type="radio" name="payment_method" value="momo"> Thanh toán qua ví Momo
                </label>
            </div>

            <div style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: fit-content;">
                <h4 style="border-bottom: 2px solid #ee4d2d; padding-bottom: 10px; margin-bottom: 20px;">3. TỔNG CỘNG</h4>
                
                <div style="margin-bottom: 20px;">
                    <?php foreach($_SESSION['cart'] as $item): ?>
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 10px; color: #555;">
                            <span><?= htmlspecialchars($item['name']) ?> (x<?= $item['quantity'] ?>)</span>
                            <span><?= number_format($item['price'], 0, ',', '.') ?>đ</span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #666;">
                    <span>Tạm tính:</span>
                    <span><?= number_format($total_price, 0, ',', '.') ?>đ</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #666;">
                    <span>Phí giao hàng:</span>
                    <span><?= number_format($shipping_fee, 0, ',', '.') ?>đ</span>
                </div>
                
                <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0;">
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <span style="font-weight: bold;">TỔNG THANH TOÁN:</span>
                    <span style="color: #ee4d2d; font-size: 1.6rem; font-weight: 800;"><?= number_format($final_total, 0, ',', '.') ?>đ</span>
                </div>

                <input type="hidden" name="total_amount" value="<?= $final_total ?>">
                
                <button type="submit" id="btnSubmit" style="width: 100%; padding: 15px; background: #ee4d2d; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 1.1rem; text-transform: uppercase;">
                    ĐẶT HÀNG NGAY
                </button>
                
                <a href="cart.php" style="display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; font-size: 0.9rem;">
                    <i class="fas fa-chevron-left"></i> Quay lại giỏ hàng
                </a>
            </div>
        </div>
    </form>
</div>

<script>
document.getElementById('checkoutForm').onsubmit = async (e) => {
    e.preventDefault();
    if(!confirm('Xác nhận đặt hàng với số tiền: <?= number_format($final_total, 0, ',', '.') ?>đ?')) return;

    const btn = document.getElementById('btnSubmit');
    btn.disabled = true; 
    btn.innerText = 'ĐANG XỬ LÝ...';
    btn.style.background = '#ccc';
    
    try {
        const formData = new FormData(e.target);
        const res = await fetch('order_process.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if(data.status === 'success') {
            window.location.href = 'order_detail.php?id=' + data.order_id;
        } else if(data.status === 'redirect') {
            window.location.href = data.url;
        } else { 
            alert('Lỗi: ' + data.message); 
            btn.disabled = false; 
            btn.innerText = 'ĐẶT HÀNG NGAY'; 
            btn.style.background = '#ee4d2d';
        }
    } catch (err) {
        alert('Không thể kết nối máy chủ!');
        btn.disabled = false;
        btn.innerText = 'ĐẶT HÀNG NGAY';
    }
};
</script>

<?php require_once 'includes/footer.php'; ?>