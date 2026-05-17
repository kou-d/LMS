<?php
// api_reserve.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

// 1. Kiểm tra đăng nhập
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện đặt mượn sách.']);
    exit;
}

$bookId = intval($_POST['book_id'] ?? 0);
$userId = getCurrentUserId();

if ($bookId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID sách không hợp lệ.']);
    exit;
}

try {
    // 1.5 Lấy thông tin sách
    $stmtBook = $pdo->prepare("SELECT title FROM books WHERE id = ?");
    $stmtBook->execute([$bookId]);
    $bookInfo = $stmtBook->fetch();
    if (!$bookInfo) {
        echo json_encode(['success' => false, 'message' => 'Sách không tồn tại.']);
        exit;
    }
    $bookTitle = $bookInfo['title'];

    // 2. Kiểm tra sách còn sẵn không
    $stmtAvailable = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = ? AND status = 'AVAILABLE' LIMIT 1");
    $stmtAvailable->execute([$bookId]);
    $copy = $stmtAvailable->fetch();

    if (!$copy) {
        echo json_encode(['success' => false, 'message' => 'Hiện tại không còn bản sao nào sẵn có để đặt mượn.']);
        exit;
    }

    // 3. Kiểm tra xem user đã đặt cuốn này chưa (PENDING hoặc READY)
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE reader_id = ? AND book_id = ? AND status IN ('PENDING', 'READY')");
    $stmtCheck->execute([$userId, $bookId]);
    if ($stmtCheck->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Bạn đã có một yêu cầu đặt mượn cuốn sách này đang chờ xử lý.']);
        exit;
    }

    // 4. Bắt đầu giao dịch để đảm bảo tính nhất quán
    $pdo->beginTransaction();

    // Tự động chuyển 1 bản sao sang trạng thái RESERVED để giữ chỗ
    $stmtLock = $pdo->prepare("UPDATE book_copies SET status = 'RESERVED' WHERE id = ?");
    $stmtLock->execute([$copy['id']]);

    // Tạo bản ghi đặt chỗ
    $expireDate = date('Y-m-d H:i:s', strtotime('+30 minutes'));
    $stmtInsert = $pdo->prepare("INSERT INTO reservations (reader_id, book_id, book_copy_id, reservation_date, expire_date, status, note) VALUES (?, ?, ?, NOW(), ?, 'PENDING', ?)");
    $stmtInsert->execute([$userId, $bookId, $copy['id'], $expireDate, "Đặt mượn online bản sao ID: " . $copy['id']]);

    // Thêm thông báo cho người dùng
    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'RESERVATION')");
    $stmtNotif->execute([
        $userId, 
        'Đặt sách thành công', 
        'Yêu cầu đặt mượn cuốn sách "' . $bookTitle . '" đã được tiếp nhận. Vui lòng đến thư viện trước ' . date('H:i d/m/Y', strtotime($expireDate)) . ' để nhận sách.'
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Đặt mượn thành công! Bản sao đã được giữ chỗ cho bạn. Vui lòng đến thư viện trước ' . date('H:i d/m/Y', strtotime($expireDate)) . ' để làm thủ tục nhận sách.'
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
