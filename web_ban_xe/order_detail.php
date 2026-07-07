<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user']['id'] ?? 0;

// 1. Lấy thông tin đơn hàng
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "<div class='container' style='margin-top:50px;'><h3>Đơn hàng không tồn tại!</h3></div>";
    require_once 'includes/footer.php';
    exit;
}

// 2. Logic kiểm tra thời gian 24h
$order_time = strtotime($order['created_at']);
$current_time = time();
$diff_hours = ($current_time - $order_time) / 3600;

$can_edit = ($order['status'] == 0 && $diff_hours <= 24);

// 3. Update info
$msg = "";
if (isset($_POST['update_info']) && $can_edit) {
    $new_fullname = htmlspecialchars($_POST['fullname']);
    $new_phone = htmlspecialchars($_POST['phone']);
    $new_address = htmlspecialchars($_POST['address']);

    $update_stmt = $conn->prepare("UPDATE orders SET fullname=?, phone=?, address=? WHERE id=? AND user_id=?");
    if ($update_stmt->execute([$new_fullname, $new_phone, $new_address, $order_id, $user_id])) {
        $msg = "<div style='padding:15px;background:#d4edda;color:#155724;border-radius:8px;margin-bottom:20px;'>✓ Cập nhật thành công!</div>";

        $order['fullname'] = $new_fullname;
        $order['phone'] = $new_phone;
        $order['address'] = $new_address;
    }
}

// 4. Lấy sản phẩm
$stmt_items = $conn->prepare("
    SELECT od.*, p.name, p.image 
    FROM order_details od 
    JOIN products p ON od.product_id = p.id 
    WHERE od.order_id = ?
");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();
?>

<div class="container" style="max-width: 1000px; margin: 40px auto;">
<div style="background:#fff;padding:30px;border-radius:15px;">

<!-- HEADER -->
<div style="display:flex;justify-content:space-between;align-items:center;">
    <div>
        <h2>Đơn hàng #<?= $order['id'] ?></h2>

        <!-- NÚT HỦY -->
        <?php if ($order['status'] == 0): ?>
            <button onclick="openCancelModal(<?= $order['id'] ?>)" 
                style="margin-top:10px;background:red;color:#fff;border:none;padding:8px 15px;border-radius:6px;">
                Hủy đơn hàng
            </button>
        <?php endif; ?>

    </div>
    <a href="my_orders.php">← Quay lại</a>
</div>

<?= $msg ?>

<hr>

<!-- DANH SÁCH SẢN PHẨM -->
<?php foreach ($items as $item): ?>
<div style="display:flex;margin-bottom:10px;">
    <img src="assets/images/<?= $item['image'] ?>" width="80">
    <div style="flex:1;margin-left:10px;">
        <b><?= $item['name'] ?></b><br>
        SL: <?= $item['quantity'] ?>
    </div>
    <div><?= number_format($item['price'] * $item['quantity']) ?>đ</div>
</div>
<?php endforeach; ?>

<hr>

<!-- TỔNG -->
<div style="text-align:right;font-weight:bold;">
    Tổng: <?= number_format($order['total_price']) ?>đ
</div>

<hr>

<!-- THÔNG TIN -->
<?php if ($can_edit): ?>
<form method="POST">
    <input name="fullname" value="<?= $order['fullname'] ?>"><br>
    <input name="phone" value="<?= $order['phone'] ?>"><br>
    <textarea name="address"><?= $order['address'] ?></textarea><br>
    <button name="update_info">Lưu</button>
</form>
<?php else: ?>
<p><?= $order['fullname'] ?></p>
<p><?= $order['phone'] ?></p>
<p><?= $order['address'] ?></p>
<?php endif; ?>

</div>
</div>

<!-- ================= MODAL HỦY ================= -->
<div id="cancelModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;">
    <div style="background:#fff;padding:20px;border-radius:10px;width:400px;">
        <h3>Hủy đơn</h3>
        <textarea id="reason" style="width:100%;height:100px;"></textarea>
        <br><br>
        <button onclick="closeCancelModal()">Đóng</button>
        <button onclick="submitCancel()" style="background:red;color:white;">Xác nhận</button>
    </div>
</div>

<!-- ================= JS ================= -->
<script>
let orderId = 0;

function openCancelModal(id){
    orderId = id;
    document.getElementById("cancelModal").style.display = "flex";
}

function closeCancelModal(){
    document.getElementById("cancelModal").style.display = "none";
}

function submitCancel(){
    let reason = document.getElementById("reason").value;

    fetch("cancel_order.php?order_id=" + orderId + "&reason=" + encodeURIComponent(reason))
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if(data.status === "success"){
            location.reload();
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>