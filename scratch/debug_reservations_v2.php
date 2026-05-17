<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

echo "--- CHẠY CLEANUP TRƯỚC ---\n";
cleanupExpiredReservations($pdo);

echo "\n--- DANH SÁCH QUYỂN SÁCH ĐANG Ở TRẠNG THÁI RESERVED ---\n";
try {
    $stmt = $pdo->query("
        SELECT bc.barcode, b.title, bc.status as copy_status, r.id as reservation_id, u.full_name as reader_name, r.status as reservation_status, r.expire_date
        FROM book_copies bc
        JOIN books b ON bc.book_id = b.id
        LEFT JOIN reservations r ON bc.id = r.book_copy_id AND r.status IN ('PENDING', 'READY')
        LEFT JOIN users u ON r.reader_id = u.id
        WHERE bc.status = 'RESERVED'
    ");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($results)) {
        echo "Không tìm thấy quyển sách nào có trạng thái RESERVED trong bảng book_copies.\n";
    } else {
        foreach ($results as $row) {
            echo "Mã vạch: " . $row['barcode'] . "\n";
            echo "Tên sách: " . $row['title'] . "\n";
            echo "Độc giả đặt: " . ($row['reader_name'] ?? "Không rõ") . "\n";
            echo "Hết hạn lúc: " . ($row['expire_date'] ?? "N/A") . "\n";
            echo "-----------------------------------\n";
        }
    }

} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
