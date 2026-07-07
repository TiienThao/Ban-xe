<?php
session_start();

// 1. Xóa toàn bộ các biến session liên quan đến Admin
unset($_SESSION['admin_logged']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_user']);
unset($_SESSION['admin_role']);

// 2. Hủy hoàn toàn session
session_destroy();

// 3. Điều hướng về trang login của Admin kèm thông báo (nếu muốn)
header("Location: login.php?msg=logout_success");
exit();
?>