<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * CƠ CHẾ BẢO VỆ ADMIN RIÊNG BIỆT - GIỮ NGUYÊN CẤU TRÚC GỐC
 */
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    echo "<script>
        alert('Cảnh báo: Khu vực hạn chế! Vui lòng đăng nhập tài khoản Quản trị.');
        window.location.href = 'login.php';
    </script>";
    exit;
}

// Lấy role hiện tại (Hỗ trợ cả dạng số và dạng chuỗi từ Database)
$current_role = $_SESSION['admin_role'] ?? '';

/**
 * HÀM KIỂM TRA QUYỀN TRUY CẬP (ĐÃ TỐI ƯU)
 * Giúp Admin thường và Super Admin vào được các trang Danh sách xe/Thêm xe
 */
function hasPermission($allowed_roles) {
    global $current_role;

    // 1. QUYỀN TỐI THƯỢNG: Super Admin (role = 2 hoặc 'super_admin') 
    // Luôn trả về true để không bị chặn ở bất cứ đâu
    if ($current_role == '2' || $current_role === 'super_admin') {
        return true;
    }

    // 2. QUYỀN ADMIN THƯỜNG (role = 1 hoặc 'admin')
    // Nếu trang yêu cầu quyền 'admin' hoặc '1', cho phép truy cập
    $roles_array = (array)$allowed_roles;
    if ($current_role == '1' || $current_role === 'admin') {
        // Tự động thêm 'admin' và '1' vào danh sách cho phép để tránh sót quyền
        if (in_array('admin', $roles_array) || in_array('1', $roles_array)) {
            return true;
        }
    }
    
    // 3. KIỂM TRA CÁC ROLE KHÁC (sales, warehouse...)
    return in_array($current_role, $roles_array);
}

// Biến global hỗ trợ hiển thị giao diện bắt mắt/nâng cao cho Super Admin
$is_super_power = ($current_role == '2' || $current_role === 'super_admin');
?>