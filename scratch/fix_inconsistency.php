<?php
require_once __DIR__ . '/../config/database.php';

echo "--- KIỂM TRA QUYỂN SÁCH BK001-001 ---\n";
try {
    $stmt = $pdo->prepare("SELECT id, status FROM book_copies WHERE barcode = 'BK001-001'");
    $stmt->execute();
    $copy = $stmt->fetch();
    if ($copy) {
        echo "ID bản sao: " . $copy['id'] . "\n";
        echo "Trạng thái: " . $copy['status'] . "\n";

        echo "\n--- CÁC BẢN GHI ĐẶT CHỖ LIÊN QUAN ---\n";
        $stmtRes = $pdo->prepare("SELECT * FROM reservations WHERE book_copy_id = ? ORDER BY id DESC");
        $stmtRes->execute([$copy['id']]);
        $resList = $stmtRes->fetchAll();
        if (empty($resList)) {
            echo "Không có bản ghi nào trong bảng reservations cho bản sao này.\n";
            echo "=> Đang tiến hành sửa lỗi: Đưa sách về AVAILABLE...\n";
            $pdo->prepare("UPDATE book_copies SET status = 'AVAILABLE' WHERE id = ?")->execute([$copy['id']]);
            echo "=> Đã sửa thành công.\n";
        } else {
            foreach ($resList as $r) {
                echo "ID Res: " . $r['id'] . " | Status: " . $r['status'] . " | Expire: " . $r['expire_date'] . "\n";
            }
        }
    } else {
        echo "Không tìm thấy bản sao BK001-001.\n";
    }

} catch (Exception $e) {
    echo "Lỗi: " . $e->getMessage();
}
