<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ─── GET: Lấy dữ liệu người dùng ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']); exit; }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) { echo json_encode(['success' => false, 'message' => 'Không tìm thấy người dùng']); exit; }
    
    // Xóa hash mật khẩu trước khi gửi về client
    unset($user['password_hash']);

    echo json_encode(['success' => true, 'user' => $user]);
    exit;
}

// ─── POST: Cập nhật người dùng ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $id        = (int)($_POST['id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $status    = $_POST['card_status'] ?? 'ACTIVE';
    $expiry    = $_POST['card_expiry_date'] ?? null;
    $username  = trim($_POST['username'] ?? '');

    if (!$id || empty($full_name) || empty($username)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ họ tên và tên đăng nhập.']);
        exit;
    }

    try {
        // Cập nhật thông tin cơ bản
        $stmt = $pdo->prepare("
            UPDATE users SET 
                full_name = ?, 
                email = ?, 
                phone = ?, 
                card_status = ?, 
                card_expiry_date = ?,
                username = ?
            WHERE id = ?
        ");
        $stmt->execute([$full_name, $email, $phone, $status, $expiry ?: null, $username, $id]);

        echo json_encode(['success' => true, 'message' => 'Cập nhật thông tin thành công!']);
    } catch (\PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
    exit;
}

// ─── POST: Xóa người dùng ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']); exit; }

    try {
        // Kiểm tra xem độc giả có đang mượn sách không
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_transactions WHERE reader_id = ? AND status IN ('BORROWING', 'OVERDUE')");
        $stmt->execute([$id]);
        $borrowCount = $stmt->fetchColumn();

        if ($borrowCount > 0) {
            echo json_encode(['success' => false, 'message' => "Không thể xóa: Độc giả này đang mượn $borrowCount cuốn sách chưa trả."]);
            exit;
        }

        // Thực hiện xóa
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Xóa người dùng thành công!']);
    } catch (\PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
