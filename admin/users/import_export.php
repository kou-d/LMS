<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/SimpleXLSXGen.php';

use Shuchkin\SimpleXLSXGen;

$action = $_GET['action'] ?? '';

// ─── EXPORT TO XLSX ────────────────────────────────────────────────────────
if ($action === 'export') {
    $search = $_GET['q'] ?? '';
    $where = "role = 'READER'";
    $params = [];
    if ($search) {
        $where .= " AND (full_name LIKE ? OR reader_code LIKE ? OR email LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }

    $stmt = $pdo->prepare("SELECT reader_code, full_name, email, phone, card_status, card_expiry_date, created_at FROM users WHERE $where ORDER BY created_at DESC");
    $stmt->execute($params);
    $readers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [
        ['Mã thẻ', 'Họ tên', 'Email', 'Số điện thoại', 'Trạng thái', 'Hạn dùng thẻ', 'Ngày đăng ký']
    ];

    foreach ($readers as $r) {
        $status = $r['card_status'] === 'ACTIVE' ? 'Hoạt động' : ($r['card_status'] === 'LOCKED' ? 'Bị khóa' : 'Hết hạn');
        $data[] = [
            $r['reader_code'],
            $r['full_name'],
            $r['email'],
            $r['phone'],
            $status,
            $r['card_expiry_date'],
            $r['created_at']
        ];
    }

    $xlsx = SimpleXLSXGen::fromArray($data);
    $filename = 'Danh_sach_doc_gia_' . date('Ymd_His') . '.xlsx';
    $xlsx->downloadAs($filename);
    exit;
}

header("Location: index.php");
exit;
