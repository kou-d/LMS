<?php
// logout.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (isLoggedIn()) {
    // Ghi log hoạt động
    try {
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
        $logStmt->execute([
            $_SESSION['user_id'],
            'LOGOUT',
            'Auth',
            'Người dùng đăng xuất',
            $_SERVER['REMOTE_ADDR']
        ]);
    } catch (\PDOException $e) {
        // Bỏ qua lỗi log
    }

    // Xóa tất cả các biến session
    $_SESSION = array();

    // Hủy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Hủy session
    session_destroy();
}

// Chuyển hướng về trang chủ
header("Location: " . getBaseUrl() . "/index.php");
exit();
?>
