<?php
require_once __DIR__ . '/../config/database.php';

echo "--- DANH SÁCH QUYỂN SÁCH ĐANG Ở TRẠNG THÁI RESERVED ---\n";
try {
    $stmt = $pdo->query("
        SELECT bc.book_copy_code, b.title, bc.status as copy_status, r.id as reservation_id, u.full_name as reader_name, r.status as reservation_status
        FROM book_copies bc
        JOIN books b ON bc.book_id = b.id
        LEFT JOIN reservations r ON bc.id = r.book_copy_id AND r.status IN ('APPROVED', 'RESERVED')
        LEFT JOIN users u ON r.user_id = u.id
        WHERE bc.status = 'RESERVED'
    ");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($results)) {
        echo "Không tìm thấy quyển sách nào có trạng thái RESERVED trong bảng book_copies.\n";
    } else {
        foreach ($results as $row) {
            echo "Mã quyển: " . $row['book_copy_code'] . "\n";
            echo "Tên sách: " . $row['title'] . "\n";
            echo "Độc giả đặt: " . ($row['reader_name'] ?? "Không rõ (Có thể do lỗi dữ liệu)") . "\n";
            echo "ID yêu cầu: " . ($row['reservation_id'] ?? "Không có yêu cầu liên kết") . "\n";
            echo "Trạng thái yêu cầu: " . ($row['reservation_status'] ?? "N/A") . "\n";
            echo "-----------------------------------\n";
        }
    }

    echo "\n--- CÁC YÊU CẦU ĐẶT CHỖ CHƯA HOÀN TẤT TRONG BẢNG RESERVATIONS ---\n";
    $stmt2 = $pdo->query("
        SELECT r.id, b.title, u.full_name, r.status, r.created_at
        FROM reservations r
        JOIN books b ON r.book_id = b.id
        JOIN users u ON r.user_id = u.id
        WHERE r.status NOT IN ('COMPLETED', 'CANCELLED', 'EXPIRED')
    ");
    $reservations = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    if (empty($reservations)) {
        echo "Không có yêu cầu đặt chỗ nào đang hoạt động.\n";
    } else {
        foreach ($reservations as $res) {
            echo "ID: " . $res['id'] . " | Sách: " . $res['title'] . " | Độc giả: " . $res['full_name'] . " | Trạng thái: " . $res['status'] . "\n";
        }
    }

} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
