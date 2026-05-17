<?php
// api_subscribe.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để đăng ký nhận thông báo.']);
    exit;
}

$userId = getCurrentUserId();
$bookId = intval($_POST['book_id'] ?? 0);

if ($bookId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Sách không hợp lệ.']);
    exit;
}

try {
    // 1. Kiểm tra xem sách có thực sự hết hàng không
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'AVAILABLE'");
    $stmtCount->execute([$bookId]);
    if ($stmtCount->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Sách này hiện đang có sẵn, bạn có thể đặt mượn ngay.']);
        exit;
    }

    // 2. Kiểm tra xem đã đăng ký chưa
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM book_subscriptions WHERE user_id = ? AND book_id = ? AND status = 'PENDING'");
    $stmtCheck->execute([$userId, $bookId]);
    if ($stmtCheck->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Bạn đã đăng ký nhận thông báo cho cuốn sách này rồi.']);
        exit;
    }

    // 3. Đăng ký
    $stmtInsert = $pdo->prepare("INSERT INTO book_subscriptions (user_id, book_id, status) VALUES (?, ?, 'PENDING')");
    $stmtInsert->execute([$userId, $bookId]);

    echo json_encode(['success' => true, 'message' => 'Đăng ký nhận thông báo thành công! Chúng tôi sẽ gửi thông báo cho bạn ngay khi có sách.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
