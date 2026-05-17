<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'list_all') {
    $stmt = $pdo->query("SELECT id, full_name, email, phone, reader_code, card_number, card_expiry_date, card_status FROM users WHERE role = 'READER' ORDER BY full_name ASC");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}

try {
    if ($action === 'list') {
        $q = $_GET['q'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $params = [];
        $where = "WHERE role = 'READER'";
        if ($q) {
            $where .= " AND (full_name LIKE ? OR reader_code LIKE ? OR card_number LIKE ?)";
            $params = ["%$q%", "%$q%", "%$q%"];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT id, full_name, reader_code, card_number, avatar, card_status, card_expiry_date 
            FROM users 
            $where 
            ORDER BY created_at DESC 
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true, 
            'results' => $results, 
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ]
        ]);
        exit;
    }

    if ($action === 'search') {
        $q = $_GET['q'] ?? '';
        if (strlen($q) < 2) {
            echo json_encode(['success' => true, 'results' => []]);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT id, full_name, reader_code, card_number, avatar, card_status 
            FROM users 
            WHERE role = 'READER' 
            AND (full_name LIKE ? OR reader_code LIKE ? OR card_number LIKE ?) 
            LIMIT 5
        ");
        $term = "%$q%";
        $stmt->execute([$term, $term, $term]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'results' => $results]);
        exit;
    }

    if ($action === 'details') {
        $id = $_GET['id'] ?? 0;
        
        // Basic info
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'READER'");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy độc giả.']);
            exit;
        }

        // History
        $stmtHistory = $pdo->prepare("
            SELECT t.borrow_date, t.status as trans_status, b.title, d.due_date, d.return_date, d.status as detail_status
            FROM borrow_transactions t
            JOIN borrow_transaction_details d ON t.id = d.transaction_id
            JOIN book_copies c ON d.book_copy_id = c.id
            JOIN books b ON c.book_id = b.id
            WHERE t.reader_id = ?
            ORDER BY t.borrow_date DESC
            LIMIT 10
        ");
        $stmtHistory->execute([$id]);
        $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true, 
            'user' => $user,
            'history' => $history
        ]);
        exit;
    }

    if ($action === 'card_action') {
        $id = $_POST['id'] ?? 0;
        $type = $_POST['type'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'READER'");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy độc giả.']);
            exit;
        }

        $newStatus = $user['card_status'];
        $newExpiry = $user['card_expiry_date'];
        $newIssued = $user['card_issued_date'];

        switch ($type) {
            case 'RENEW':
                // Extend 1 year from now or from current expiry if not expired
                $currentExpiry = $user['card_expiry_date'] ? strtotime($user['card_expiry_date']) : time();
                $baseDate = ($currentExpiry > time()) ? $currentExpiry : time();
                $newExpiry = date('Y-m-d', strtotime('+1 year', $baseDate));
                $newStatus = 'ACTIVE';
                $msg = "Gia hạn thẻ thành công đến $newExpiry.";
                break;
            case 'LOCK':
                $newStatus = 'LOCKED';
                $msg = "Đã khóa thẻ độc giả.";
                break;
            case 'UNLOCK':
                $newStatus = 'ACTIVE';
                $msg = "Đã mở khóa thẻ độc giả.";
                break;
            case 'CANCEL':
                $newStatus = 'CANCELLED';
                $msg = "Đã hủy thẻ độc giả.";
                break;
            case 'ISSUE':
                $newIssued = date('Y-m-d');
                $newExpiry = date('Y-m-d', strtotime('+1 year'));
                $newStatus = 'ACTIVE';
                
                // Auto generate reader_code if missing
                $readerCode = $user['reader_code'];
                if (!$readerCode || $readerCode === 'N/A' || $readerCode === 'RD-NEW') {
                    $readerCode = 'RD-' . strtoupper(substr(uniqid(), -6));
                }
                
                // Auto generate card_number if missing (10 digits)
                $cardNumber = $user['card_number'];
                if (!$cardNumber) {
                    $cardNumber = mt_rand(1000000000, 9999999999);
                }

                $stmtUpdate = $pdo->prepare("
                    UPDATE users 
                    SET reader_code = ?, card_number = ?, card_status = ?, card_expiry_date = ?, card_issued_date = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmtUpdate->execute([$readerCode, $cardNumber, $newStatus, $newExpiry, $newIssued, $id]);
                
                echo json_encode(['success' => true, 'message' => "Đã cấp thẻ mới. Mã: $readerCode. Hạn dùng đến $newExpiry."]);
                exit;
            default:
                echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ.']);
                exit;
        }

        $stmtUpdate = $pdo->prepare("
            UPDATE users 
            SET card_status = ?, card_expiry_date = ?, card_issued_date = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmtUpdate->execute([$newStatus, $newExpiry, $newIssued, $id]);

        // Log activity if exists
        // logActivity($pdo, $_SESSION['user_id'], 'CARD_MANAGE', "Action $type on user $id");

        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
