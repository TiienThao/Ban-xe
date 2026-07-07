<?php
session_start();
if(isset($_POST['add_to_cart'])) {
    $id = $_POST['product_id'];
    $qty = $_POST['quantity'];
    
    // Nếu giỏ hàng chưa có sản phẩm này, thêm mới. Nếu có rồi, tăng số lượng.
    if(isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] += $qty;
    } else {
        $_SESSION['cart'][$id] = $qty;
    }
    header("Location: cart.php");
}
?>