<?php
// includes/functions.php
session_start(); // Khởi tạo session ở file này để dùng chung
date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * Lấy URL gốc của ứng dụng (để tránh lỗi đường dẫn khi include)
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Nếu bạn biết chắc chắn thư mục gốc là /qltv, hãy giữ lại nó
    return $protocol . $host . '/qltv';
}

/**
 * Kiểm tra xem người dùng đã đăng nhập chưa
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Lấy ID người dùng đang đăng nhập
 */
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

/**
 * Lấy tên người dùng đang đăng nhập
 */
function getCurrentUserName() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

/**
 * Lấy họ tên người dùng đang đăng nhập
 */
function getCurrentUserFullName() {
    return isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;
}

/**
 * Lấy vai trò (role) của người dùng hiện tại
 */
function getCurrentUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

/**
 * Chặn truy cập nếu chưa đăng nhập
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $trace = debug_backtrace();
        $caller = $trace[1]['file'] ?? 'unknown';
        $line = $trace[1]['line'] ?? 'unknown';
        $target = getBaseUrl() . "/auth/login.php";
        file_put_contents(__DIR__ . '/../debug_redirect.log', "[" . date('Y-m-d H:i:s') . "] Redirect to $target from $caller line $line\n", FILE_APPEND);
        header("Location: " . $target);
        exit();
    }
}

/**
 * Kiểm tra quyền hạn, nếu không đủ quyền sẽ chuyển hướng
 */
function requireRole($roles = []) {
    requireLogin();
    $currentRole = getCurrentUserRole();
    if (!in_array($currentRole, (array)$roles)) {
        file_put_contents(__DIR__ . '/../debug_redirect.log', "[" . date('Y-m-d H:i:s') . "] Access denied for role $currentRole. Required: " . implode(',', (array)$roles) . " at " . $_SERVER['PHP_SELF'] . "\n", FILE_APPEND);
        header("Location: " . getBaseUrl() . "/index.php?error=access_denied");
        exit();
    }
}

/**
 * Hàm hỗ trợ định dạng ngày tháng sang dạng d/m/Y H:i
 */
function formatDateTime($dateTimeString) {
    if (empty($dateTimeString)) return '';
    $date = new DateTime($dateTimeString);
    return $date->format('d/m/Y H:i');
}

/**
 * Hàm hỗ trợ định dạng ngày tháng sang dạng d/m/Y
 */
function formatDate($dateString) {
    if (empty($dateString)) return '';
    $date = new DateTime($dateString);
    return $date->format('d/m/Y');
}

/**
 * Hiển thị thông báo (flash message)
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo $_SESSION['flash_success'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['flash_success']);
    }
    if (isset($_SESSION['flash_error'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo $_SESSION['flash_error'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['flash_error']);
    }
}

/**
 * Kiểm tra và gửi thông báo nếu thẻ sắp hết hạn (trong vòng 7 ngày)
 */
function checkCardExpiration($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT card_expiry_date, card_number FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['card_expiry_date']) {
            $expiry = strtotime($user['card_expiry_date']);
            $now = time();
            $diff = $expiry - $now;
            $days = floor($diff / (60 * 60 * 24));
            
            if ($days >= 0 && $days <= 7) {
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'REMINDER' AND title LIKE '%sắp hết hạn%' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
                $stmtCheck->execute([$userId]);
                if ($stmtCheck->fetchColumn() == 0) {
                    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'REMINDER')");
                    $stmtNotif->execute([
                        $userId,
                        'Thẻ thư viện sắp hết hạn',
                        'Thẻ thư viện của bạn (Số: ' . ($user['card_number'] ?? 'N/A') . ') sẽ hết hạn vào ngày ' . date('d/m/Y', $expiry) . '. Vui lòng đến thư viện để gia hạn.'
                    ]);
                }
            }
        }
    } catch (PDOException $e) {}
}

/**
 * Lấy số lượng thông báo chưa đọc
 */
function getUnreadNotificationCount($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
/**
 * Thông báo cho người dùng khi sách họ quan tâm đã có sẵn
 */
function notifySubscribers($pdo, $bookId) {
    try {
        // 1. Lấy tên sách
        $stmtBook = $pdo->prepare("SELECT title FROM books WHERE id = ?");
        $stmtBook->execute([$bookId]);
        $book = $stmtBook->fetch();
        if (!$book) return;
        $bookTitle = $book['title'];

        // 2. Lấy danh sách người đăng ký đang chờ
        $stmtSubs = $pdo->prepare("SELECT user_id FROM book_subscriptions WHERE book_id = ? AND status = 'PENDING'");
        $stmtSubs->execute([$bookId]);
        $subs = $stmtSubs->fetchAll();

        foreach ($subs as $sub) {
            // 3. Gửi thông báo
            $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'SYSTEM')");
            $stmtNotif->execute([
                $sub['user_id'],
                'Sách đã có sẵn!',
                'Cuốn sách "' . $bookTitle . '" mà bạn quan tâm hiện đã có sẵn tại thư viện. Hãy đến mượn ngay kẻo lỡ!'
            ]);

            // 4. Cập nhật trạng thái đăng ký
            $pdo->prepare("UPDATE book_subscriptions SET status = 'NOTIFIED' WHERE user_id = ? AND book_id = ? AND status = 'PENDING'")
                ->execute([$sub['user_id'], $bookId]);
        }
    } catch (PDOException $e) {
        error_log("Notify Error: " . $e->getMessage());
    }
}
/**
 * Tự động hủy các yêu cầu đặt chỗ đã hết hạn (30 phút)
 */
function cleanupExpiredReservations($pdo) {
    try {
        // 1. Tìm các yêu cầu READY hoặc PENDING đã quá hạn
        $stmt = $pdo->prepare("
            SELECT r.id, r.book_copy_id, r.reader_id, b.title 
            FROM reservations r
            JOIN books b ON r.book_id = b.id
            WHERE r.status IN ('PENDING', 'READY') AND r.expire_date < NOW()
        ");
        $stmt->execute();
        $expired = $stmt->fetchAll();

        foreach ($expired as $res) {
            $pdo->beginTransaction();
            try {
                // 2. Cập nhật trạng thái đặt chỗ sang CANCELLED
                $stmtCancel = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED', note = CONCAT(IFNULL(note, ''), ' | Tự động hủy do quá hạn 30p') WHERE id = ?");
                $stmtCancel->execute([$res['id']]);

                // 3. Trả trạng thái sách về AVAILABLE
                $stmtBook = $pdo->prepare("UPDATE book_copies SET status = 'AVAILABLE' WHERE id = ?");
                $stmtBook->execute([$res['book_copy_id']]);

                // 4. Gửi thông báo cho người dùng
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'RESERVATION')");
                $stmtNotif->execute([
                    $res['reader_id'],
                    'Đặt chỗ bị hủy do hết hạn',
                    'Yêu cầu đặt mượn cuốn sách "' . $res['title'] . '" đã bị tự động hủy vì bạn không đến nhận sách đúng hạn (sau 30 phút).'
                ]);

                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    } catch (PDOException $e) {
        error_log("Cleanup Error: " . $e->getMessage());
    }
}
?>
