<?php 
// 1. Khởi động và kết nối
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php'; 

// --- LOGIC QUAN TRỌNG: ĐỒNG BỘ GIÁ MỚI TỪ DATABASE ---
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $item) {
        $stmt_check = $conn->prepare("SELECT price, name, image FROM products WHERE id = ?");
        $stmt_check->execute([$id]);
        $db_product = $stmt_check->fetch();
        
        if ($db_product) {
            // Cập nhật lại giá và tên mới nhất từ Admin vào giỏ hàng
            $_SESSION['cart'][$id]['price'] = $db_product['price'];
            $_SESSION['cart'][$id]['name'] = $db_product['name'];
        } else {
            // Nếu sản phẩm không còn tồn tại trong DB thì xóa khỏi giỏ
            unset($_SESSION['cart'][$id]);
        }
    }
}
// ----------------------------------------------------

require_once 'includes/header.php'; 

/**
 * 2. XỬ LÝ CÁC HÀNH ĐỘNG (Thêm, Xóa, Sửa)
 */

// Thêm vào giỏ / Mua ngay
if (isset($_GET['action']) && $_GET['action'] == 'add') {
    $id = (int)$_GET['id'];
    $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        $img_col = isset($product['image']) ? $product['image'] : ($product['img'] ?? '');
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$id] = [
                'name'     => $product['name'],
                'price'    => $product['price'],
                'image'    => $img_col, 
                'quantity' => $quantity
            ];
        }
    }

    if (isset($_GET['buy_now'])) {
        echo "<script>window.location.href='checkout.php';</script>";
    } else {
        echo "<script>window.location.href='cart.php';</script>";
    }
    exit();
}

// Xóa sản phẩm
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = (int)$_GET['id'];
    unset($_SESSION['cart'][$id]);
    echo "<script>window.location.href='cart.php';</script>";
    exit();
}

// Cập nhật số lượng
if (isset($_POST['update_cart'])) {
    if (isset($_POST['qty'])) {
        foreach ($_POST['qty'] as $id => $qty) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id]['quantity'] = (int)$qty;
            }
        }
    }
    echo "<script>window.location.href='cart.php';</script>";
    exit();
}
?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px; max-width: 1200px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
    <h2 style="margin-bottom: 30px; font-weight: 800; color: #333; text-transform: uppercase; letter-spacing: 1px;">
        <i class="fas fa-shopping-cart"></i> Giỏ hàng của bạn
    </h2>

    <?php if (!empty($_SESSION['cart'])): ?>
        <form action="cart.php" method="POST">
            <div style="display: grid; grid-template-columns: 2.5fr 1fr; gap: 30px;">
                
                <div style="background: #fff; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                            <tr>
                                <th style="padding: 20px; text-align: left; color: #666;">Sản phẩm</th>
                                <th style="padding: 20px; color: #666;">Giá</th>
                                <th style="padding: 20px; width: 100px; color: #666;">Số lượng</th>
                                <th style="padding: 20px; color: #666;">Thành tiền</th>
                                <th style="padding: 20px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_bill = 0;
                            foreach ($_SESSION['cart'] as $id => $item): 
                                $subtotal = $item['price'] * $item['quantity'];
                                $total_bill += $subtotal;
                            ?>
                            <tr style="border-bottom: 1px solid #f1f1f1; transition: 0.3s;">
                                <td style="padding: 20px; display: flex; align-items: center; gap: 20px;">
                                    <img src="assets/images/<?php echo $item['image']; ?>" 
                                         onerror="this.src='https://via.placeholder.com/100x70?text=Car'"
                                         style="width: 90px; height: 60px; object-fit: cover; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                    <div>
                                        <div style="font-weight: 700; color: #2d3436; font-size: 1.05rem;"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <small style="color: #999;">ID: #<?php echo $id; ?></small>
                                    </div>
                                </td>
                                <td style="padding: 20px; text-align: center; font-weight: 600; color: #2d3436;">
                                    <?php echo number_format($item['price'], 0, ',', '.'); ?>đ
                                </td>
                                <td style="padding: 20px;">
                                    <input type="number" name="qty[<?php echo $id; ?>]" value="<?php echo $item['quantity']; ?>" 
                                           min="1" style="width: 65px; padding: 8px; border: 1px solid #dfe6e9; border-radius: 6px; text-align: center; font-weight: bold;">
                                </td>
                                <td style="padding: 20px; font-weight: 800; color: #d63031; text-align: center; font-size: 1.1rem;">
                                    <?php echo number_format($subtotal, 0, ',', '.'); ?>đ
                                </td>
                                <td style="padding: 20px; text-align: center;">
                                    <a href="cart.php?action=delete&id=<?php echo $id; ?>" style="color: #fab1a0; transition: 0.3s;" onmouseover="this.style.color='#d63031'" onmouseout="this.style.color='#fab1a0'" onclick="return confirm('Xóa sản phẩm này khỏi giỏ hàng?')">
                                        <i class="fas fa-trash-alt" style="font-size: 1.2rem;"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="padding: 20px; background: #fff; border-top: 1px solid #eee;">
                        <button type="submit" name="update_cart" style="background: white; border: 2px solid #2d3436; color: #2d3436; padding: 10px 25px; border-radius: 8px; cursor: pointer; font-weight: 700; transition: 0.3s;">
                            <i class="fas fa-sync-alt"></i> Cập nhật giỏ hàng
                        </button>
                    </div>
                </div>

                <div style="background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); height: fit-content; border: 1px solid #f1f1f1;">
                    <h4 style="margin-top: 0; margin-bottom: 20px; color: #636e72; font-size: 0.9rem; text-transform: uppercase;">Chi tiết thanh toán</h4>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                        <span style="color: #636e72;">Tạm tính:</span>
                        <span style="font-weight: 600; color: #2d3436;"><?php echo number_format($total_bill, 0, ',', '.'); ?>đ</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 25px; padding-top: 20px; border-top: 2px dashed #eee;">
                        <span style="font-weight: 800; color: #2d3436;">TỔNG CỘNG:</span>
                        <span style="color: #d63031; font-size: 1.8rem; font-weight: 900;"><?php echo number_format($total_bill, 0, ',', '.'); ?>đ</span>
                    </div>
                    
                    <a href="checkout.php" style="display: block; width: 100%; padding: 18px; background: #2d3436; color: #ffcc00; text-align: center; text-decoration: none; border-radius: 10px; font-weight: 800; font-size: 1.1rem; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: 0.3s;">
                        THANH TOÁN NGAY <i class="fas fa-chevron-right" style="margin-left: 10px;"></i>
                    </a>
                    
                    <a href="index.php" style="display: block; text-align: center; color: #b2bec3; text-decoration: none; font-size: 0.9rem; margin-top: 20px; font-weight: 600;">
                        <i class="fas fa-arrow-left"></i> Tiếp tục chọn xe
                    </a>
                </div>

            </div>
        </form>
    <?php else: ?>
        <div style="text-align: center; padding: 100px 20px; background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
            <div style="font-size: 4rem; color: #dfe6e9; margin-bottom: 20px;"><i class="fas fa-shopping-basket"></i></div>
            <p style="color: #b2bec3; font-size: 1.2rem; font-weight: 500;">Giỏ hàng của bạn đang trống.</p>
            <a href="index.php" style="display: inline-block; margin-top: 30px; background: #2d3436; color: #ffcc00; padding: 15px 50px; border-radius: 10px; font-weight: 800; text-decoration: none; transition: 0.3s; box-shadow: 0 5px 15px rgba(0,0,0,0.1);"> 
                XEM DANH SÁCH XE
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>