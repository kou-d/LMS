<?php
/**
 * Script gửi email nhắc nhở hết hạn thẻ độc giả (chạy định kỳ)
 * Cách dùng: Chạy trực tiếp từ trình duyệt hoặc thiết lập Cron Job chạy mỗi ngày 1 lần.
 */

// 1. Load dependencies
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../src/Mailer.php';

use Admin\Qltv\Mailer;

// Chỉ cho phép chạy từ CLI hoặc nếu đã đăng nhập (để bảo mật)
if (php_sapi_name() !== 'cli' && !isLoggedIn()) {
    die("Access denied.");
}

echo "--- BẮT ĐẦU QUY TRÌNH GỬI THÔNG BÁO HẾT HẠN THẺ (3 NGÀY TRƯỚC) ---\n";
echo "Ngày chạy: " . date('d/m/Y H:i:s') . "\n\n";

try {
    // 2. Tìm các độc giả có thẻ hết hạn đúng sau 3 ngày nữa
    // Chỉ lấy các thẻ đang ACTIVE
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, card_expiry_date, reader_code 
        FROM users 
        WHERE role = 'READER' 
          AND card_status = 'ACTIVE' 
          AND card_expiry_date = DATE_ADD(CURDATE(), INTERVAL 3 DAY)
          AND email IS NOT NULL AND email != ''
    ");
    $stmt->execute();
    $readers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = count($readers);
    echo "Tìm thấy: $count độc giả thỏa mãn điều kiện.\n";

    $successCount = 0;
    foreach ($readers as $reader) {
        echo "- Đang gửi cho: {$reader['full_name']} ({$reader['email']})... ";
        
        $sent = Mailer::sendExpiryReminder(
            $reader['email'], 
            $reader['full_name'], 
            $reader['card_expiry_date']
        );

        if ($sent) {
            echo "THÀNH CÔNG.\n";
            $successCount++;
            
            // Log hoạt động (nếu có bảng logs)
            // logActivity($pdo, "Gửi email nhắc nhở hết hạn thẻ cho độc giả ID: " . $reader['id']);
        } else {
            echo "THẤT BẠI.\n";
        }
    }

    echo "\n--- HOÀN TẤT ---\n";
    echo "Tổng số email đã gửi thành công: $successCount/$count\n";

} catch (PDOException $e) {
    echo "LỖI DATABASE: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "LỖI HỆ THỐNG: " . $e->getMessage() . "\n";
}
