<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user']['id']) && isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user']['id'], $_GET['id']]);
}
header('Location: wishlist_view.php');
?>