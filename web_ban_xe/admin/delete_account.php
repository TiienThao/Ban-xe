<?php
require_once '../config/database.php';

// Lấy tham số từ URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';

if ($id > 0) {
    if ($type == 'admin') {
        // KIỂM TRA BẢO VỆ: Không cho phép xóa Super Admin (id=1)
        if ($id == 1) {
            echo "<script>alert('Lỗi: Tài khoản Sếp tổng không thể bị xóa!'); window.location.href='employee_manager.php';</script>";
            exit();
        }

        // Thực hiện xóa trong bảng admins
        $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: employee_manager.php"); // Quay lại trang nhân viên
        exit();

    } elseif ($type == 'customer') {
        // Thực hiện xóa trong bảng accounts
        $stmt = $conn->prepare("DELETE FROM accounts WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: customer_manager.php"); // Quay lại trang khách hàng
        exit();
    }
} else {
    echo "ID không hợp lệ!";
}
?>