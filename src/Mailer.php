<?php
namespace Admin\Qltv;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Nạp file cấu hình
require_once __DIR__ . '/../config.php';

class Mailer {
    /**
     * Gửi email
     * 
     * @param string $to Địa chỉ người nhận
     * @param string $subject Tiêu đề email
     * @param string $body Nội dung email
     * @param bool $isHtml Có phải định dạng HTML không
     * @return bool Trạng thái gửi
     */
    public static function send($to, $subject, $body, $isHtml = true) {
        $mail = new PHPMailer(true);

        try {
            // Cấu hình Server
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            // Người gửi và người nhận
            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $mail->addAddress($to);

            // Nội dung
            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Gửi email nhắc nhở hết hạn thẻ
     * 
     * @param string $to Email người nhận
     * @param string $fullName Tên người nhận
     * @param string $expiryDate Ngày hết hạn
     * @return bool
     */
    public static function sendExpiryReminder($to, $fullName, $expiryDate) {
        $subject = "⚠️ Thông báo: Thẻ thư viện của bạn sắp hết hạn";
        $formattedDate = date('d/m/Y', strtotime($expiryDate));
        $body = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden;'>
                <div style='background-color: #00236f; color: #ffffff; padding: 20px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 24px;'>Nhắc nhở hết hạn thẻ</h1>
                </div>
                <div style='padding: 30px;'>
                    <h2 style='color: #00236f;'>Xin chào, {$fullName}!</h2>
                    <p>Hệ thống Thư viện xin thông báo: Thẻ thư viện của bạn sẽ hết hạn vào ngày <strong>{$formattedDate}</strong> (trong 3 ngày tới).</p>
                    <p>Để không làm gián đoạn việc mượn sách và sử dụng các dịch vụ của thư viện, vui lòng đến quầy thủ thư để thực hiện gia hạn thẻ sớm nhất có thể.</p>
                    <div style='background-color: #fff8e1; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;'>
                        <p style='margin: 0; color: #856404;'><strong>Lưu ý:</strong> Sau khi hết hạn, bạn sẽ không thể thực hiện các giao dịch mượn sách mới cho đến khi thẻ được gia hạn thành công.</p>
                    </div>
                    <p>Nếu bạn đã thực hiện gia hạn, vui lòng bỏ qua email này.</p>
                    <p>Trân trọng,<br><strong>Ban quản trị Thư viện</strong></p>
                </div>
                <div style='background-color: #f5f5f5; color: #777; padding: 15px; text-align: center; font-size: 12px;'>
                    Đây là email tự động, vui lòng không trả lời email này.
                </div>
            </div>
        ";
        return self::send($to, $subject, $body);
    }
}
