<?php
session_start();
header('Content-Type: application/json');

echo json_encode([
    'session_id' => session_id(),
    'user_id_trong_session' => $_SESSION['user_id'] ?? 'TRỐNG (Chưa đăng nhập)',
    'all_session' => $_SESSION,
    'cookie_nhan_duoc' => $_COOKIE
]);