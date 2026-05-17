<?php
// admin/transactions/api_search.php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$type = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');

if (empty($type) || empty($q)) {
    echo json_encode([]);
    exit;
}

try {
    if ($type === 'user') {
        $stmt = $pdo->prepare("
            SELECT id, full_name, reader_code, email, phone
            FROM users 
            WHERE role = 'READER' AND card_status = 'ACTIVE' 
              AND (full_name LIKE ? OR reader_code LIKE ? OR email LIKE ?)
            LIMIT 10
        ");
        $likeQ = "%{$q}%";
        $stmt->execute([$likeQ, $likeQ, $likeQ]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($users);
    } elseif ($type === 'book') {

        // Let's return individual copies so they can choose specific copies if they have barcodes on them.
        $stmt_copies = $pdo->prepare("
            SELECT b.id as book_id, b.title, b.book_code, b.cover_image,
                   bc.id as copy_id, bc.barcode, bc.status
            FROM book_copies bc
            JOIN books b ON bc.book_id = b.id
            WHERE bc.status = 'AVAILABLE' 
              AND (b.title LIKE ? OR b.book_code LIKE ? OR bc.barcode LIKE ?)
            LIMIT 20
        ");
        $likeQ = "%{$q}%";
        $stmt_copies->execute([$likeQ, $likeQ, $likeQ]);
        $copies = $stmt_copies->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($copies);
    } else {
        echo json_encode([]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
