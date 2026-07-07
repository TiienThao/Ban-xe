<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $conn->beginTransaction();
    $sql = "INSERT INTO orders (user_id, fullname, phone, address, note, total_price, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_SESSION['user']['id'], $_POST['fullname'], $_POST['phone'], $_POST['address'], $_POST['note'] ?? '', $_POST['total_amount']]);
    $order_id = $conn->lastInsertId();

    foreach ($_SESSION['cart'] as $id => $item) {
        $conn->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)")->execute([$order_id, $id, $item['quantity'], $item['price']]);
        $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$item['quantity'], $id]);
    }

    $conn->commit();
    unset($_SESSION['cart']);

    if ($_POST['payment_method'] === 'momo') {
        echo json_encode(['status' => 'redirect', 'url' => 'payment_qr.php?id='.$order_id.'&amount='.$_POST['total_amount']]);
    } else {
        echo json_encode(['status' => 'success', 'order_id' => $order_id]);
    }
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}