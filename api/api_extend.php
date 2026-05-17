<?php
// api_extend.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thực hiện chức năng này.']);
    exit;
}

$userId = getCurrentUserId();
$detailId = intval($_POST['detail_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if ($detailId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Giao dịch không hợp lệ.']);
    exit;
}

try {
    // 1. Kiểm tra xem cuốn sách này có đang được mượn bởi user này không
    $stmtCheck = $pdo->prepare("
        SELECT d.*, b.title 
        FROM borrow_transaction_details d
        JOIN borrow_transactions t ON d.transaction_id = t.id
        JOIN book_copies c ON d.book_copy_id = c.id
        JOIN books b ON c.book_id = b.id
        WHERE d.id = ? AND t.reader_id = ? AND d.status = 'BORROWING'
    ");
    $stmtCheck->execute([$detailId, $userId]);
    $detail = $stmtCheck->fetch();

    if (!$detail) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy thông tin mượn sách hoặc bạn không có quyền gia hạn cuốn sách này.']);
        exit;
    }

    // 2. Kiểm tra xem đã có yêu cầu gia hạn nào đang chờ xử lý chưa
    $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM extension_requests WHERE transaction_detail_id = ? AND status = 'PENDING'");
    $stmtPending->execute([$detailId]);
    if ($stmtPending->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Bạn đã gửi yêu cầu gia hạn cho cuốn sách này rồi, vui lòng chờ thủ thư xử lý.']);
        exit;
    }

    // 3. Tạo yêu cầu gia hạn
    $stmtInsert = $pdo->prepare("INSERT INTO extension_requests (transaction_detail_id, reader_id, reason, status) VALUES (?, ?, ?, 'PENDING')");
    $stmtInsert->execute([$detailId, $userId, $reason]);

    // 4. Thông báo cho hệ thống (Admin/Thủ thư - có thể qua một bảng thông báo admin hoặc chỉ hiển thị trên dashboard)
    
    echo json_encode(['success' => true, 'message' => 'Yêu cầu gia hạn cho cuốn sách "' . $detail['title'] . '" đã được gửi thành công. Vui lòng chờ thủ thư phê duyệt.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
}
