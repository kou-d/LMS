<?php
namespace Admin\Qltv\Controllers;

use Admin\Qltv\Mailer;

class UserController {
    /**
     * Xử lý sau khi người dùng đăng ký thành công
     * 
     * @param array $userData Thông tin người dùng (email, full_name, ...)
     */
    public function afterRegistration($userData) {
        if (!empty($userData['email'])) {
            // Gửi email chào mừng tự động
            Mailer::sendWelcomeEmail($userData['email'], $userData['full_name']);
        }
    }
}
