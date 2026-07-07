<?php
$order_id = $_GET['id'];
$amount   = $_GET['amount'];
$qr_url   = "https://img.vietqr.io/image/970422-0912345678-compact2.png?amount={$amount}&addInfo=ORDER{$order_id}";
?>
<div style="text-align:center; padding:50px;">
    <h2>QUÉT MÃ ĐỂ THANH TOÁN</h2>
    <img src="<?= $qr_url ?>" style="width:250px; border:10px solid #f8f8f8; border-radius:15px;">
    <p>Số tiền: <b><?= number_format($amount) ?>đ</b></p>
    <button onclick="window.location.href='order_detail.php?id=<?= $order_id ?>'" style="padding:10px 20px; background:#27ae60; color:white; border:none; border-radius:5px;">Tôi đã thanh toán xong</button>
</div>