<?php
// forgot_password.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Admin\Qltv\Mailer;

// Nếu đã đăng nhập thì chuyển hướng
if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Reset session nếu được yêu cầu (từ link login hoặc nút bắt đầu lại)
if (isset($_GET['clean'])) {
    unset($_SESSION['reset_step']);
    unset($_SESSION['reset_email']);
    header("Location: forgot_password.php");
    exit();
}

$error = '';
$success = '';
$step = $_SESSION['reset_step'] ?? 1; // 1: Nhập email, 2: Nhập mã, 3: Mật khẩu mới

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_code'])) {
        // BƯỚC 1: NHẬN EMAIL VÀ GỬI MÃ
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $error = 'Vui lòng nhập email của bạn.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Tạo mã ngẫu nhiên 6 số
                $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

                // Lưu vào DB
                $update = $pdo->prepare("UPDATE users SET reset_code = ?, reset_expiry = ? WHERE id = ?");
                $update->execute([$code, $expiry, $user['id']]);

                // Gửi email
                $subject = "Mã xác nhận khôi phục mật khẩu";
                $body = "
                    <div style='font-family: sans-serif; line-height: 1.5;'>
                        <h2>Xin chào {$user['full_name']},</h2>
                        <p>Bạn đã yêu cầu khôi phục mật khẩu. Mã xác nhận của bạn là:</p>
                        <h1 style='color: #00236f; letter-spacing: 5px;'>{$code}</h1>
                        <p>Mã này có hiệu lực trong 15 phút. Nếu bạn không yêu cầu, vui lòng bỏ qua email này.</p>
                    </div>
                ";
                
                if (Mailer::send($email, $subject, $body)) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_step'] = 2;
                    $step = 2;
                    $success = 'Mã xác nhận đã được gửi đến email của bạn.';
                } else {
                    $error = 'Không thể gửi email. Vui lòng thử lại sau.';
                }
            } else {
                $error = 'Địa chỉ email không tồn tại trong hệ thống.';
            }
        }
    } elseif (isset($_POST['verify_code'])) {
        // BƯỚC 2: XÁC MINH MÃ
        $code = trim($_POST['code'] ?? '');
        $email = $_SESSION['reset_email'] ?? '';

        if (empty($code)) {
            $error = 'Vui lòng nhập mã xác nhận.';
        } else {
            // Lấy thông tin từ DB để kiểm tra
            $stmt = $pdo->prepare("SELECT id, reset_expiry FROM users WHERE email = ? AND reset_code = ?");
            $stmt->execute([$email, $code]);
            $user = $stmt->fetch();

            if ($user) {
                // Kiểm tra thời hạn mã (15 phút) bằng thời gian PHP để chính xác tuyệt đối
                $expiry = strtotime($user['reset_expiry']);
                if ($expiry > time()) {
                    $_SESSION['reset_step'] = 3;
                    $step = 3;
                    $success = 'Mã xác nhận chính xác! Vui lòng thiết lập mật khẩu mới.';
                } else {
                    $error = 'Mã xác nhận này đã hết hạn (15 phút). Vui lòng yêu cầu mã mới.';
                }
            } else {
                $error = 'Mã xác nhận không chính xác. Vui lòng kiểm tra lại.';
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        // BƯỚC 3: ĐẶT MẬT KHẨU MỚI
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';
        $email = $_SESSION['reset_email'] ?? '';

        if (empty($newPass) || strlen($newPass) < 6) {
            $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($newPass !== $confirmPass) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_code = NULL, reset_expiry = NULL WHERE email = ?");
            if ($stmt->execute([$hash, $email])) {
                // Xóa session reset
                unset($_SESSION['reset_step']);
                unset($_SESSION['reset_email']);
                $_SESSION['flash_success'] = 'Mật khẩu đã được thay đổi thành công. Vui lòng đăng nhập lại.';
                header("Location: login.php");
                exit();
            } else {
                $error = 'Có lỗi xảy ra. Vui lòng thử lại.';
            }
        }
    }
}

// Quay lại bước trước
if (isset($_GET['back'])) {
    if ($step > 1) {
        $step--;
        $_SESSION['reset_step'] = $step;
    } else {
        header("Location: login.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Khôi phục mật khẩu - Thư Viện</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "primary": "#00236f",
                    "on-primary": "#ffffff",
                    "surface-container": "#eeedf4",
                    "surface-container-low": "#f4f3fa",
                    "on-surface": "#1a1b21",
                    "on-surface-variant": "#444651",
                    "outline-variant": "#c5c5d3"
            }
          }
        }
      }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #faf8ff; }
        /* Đảm bảo nút bấm luôn nổi bật */
        .btn-primary {
            background-color: #00236f !important;
            color: white !important;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-surface-variant/30 overflow-hidden">
        <div class="p-8">
            <div class="mb-8 text-center">
                <div class="w-16 h-16 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-3xl">lock_reset</span>
                </div>
                <h2 class="text-2xl font-bold text-on-surface">Khôi phục mật khẩu</h2>
                <p class="text-on-surface-variant text-sm mt-2">
                    <?php 
                        if ($step == 1) echo "Nhập email liên kết với tài khoản của bạn.";
                        elseif ($step == 2) echo "Nhập mã xác nhận đã được gửi đến email của bạn.";
                        else echo "Thiết lập mật khẩu mới cho tài khoản.";
                    ?>
                </p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 text-sm flex items-center gap-3">
                    <span class="material-symbols-outlined">error</span>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 text-sm flex items-center gap-3">
                    <span class="material-symbols-outlined">check_circle</span>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                
                <?php if ($step == 1): ?>
                    <!-- Bước 1: Nhập Email -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-on-surface" for="email">Địa chỉ Email</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-xl">mail</span>
                            <input class="w-full pl-11 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl focus:ring-2 focus:ring-primary outline-none transition-all" 
                                   id="email" name="email" type="email" placeholder="example@gmail.com" required autofocus />
                        </div>
                    </div>
                    <button type="submit" name="send_code" class="btn-primary w-full py-3 bg-primary text-white rounded-xl font-bold hover:opacity-90 transition-all flex items-center justify-center gap-2">
                        Xác nhận & Gửi mã
                        <span class="material-symbols-outlined">send</span>
                    </button>

                <?php elseif ($step == 2): ?>
                    <!-- Bước 2: Nhập Mã -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-on-surface" for="code">Mã xác nhận (6 chữ số)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-xl">key</span>
                            <input class="w-full pl-11 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl focus:ring-2 focus:ring-primary outline-none transition-all text-center tracking-[1em] font-bold" 
                                   id="code" name="code" type="text" maxlength="6" placeholder="000000" required autofocus />
                        </div>
                        <p class="text-[10px] text-on-surface-variant text-center">Gửi mã cho: <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong></p>
                    </div>
                    <button type="submit" name="verify_code" class="btn-primary w-full py-3 bg-primary text-white rounded-xl font-bold hover:opacity-90 transition-all">
                        Xác nhận mã
                    </button>

                <?php elseif ($step == 3): ?>
                    <!-- Bước 3: Mật khẩu mới -->
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-on-surface" for="new_password">Mật khẩu mới</label>
                            <input class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl focus:ring-2 focus:ring-primary outline-none transition-all" 
                                   id="new_password" name="new_password" type="password" placeholder="••••••••" required autofocus />
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-on-surface" for="confirm_password">Xác nhận mật khẩu</label>
                            <input class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl focus:ring-2 focus:ring-primary outline-none transition-all" 
                                   id="confirm_password" name="confirm_password" type="password" placeholder="••••••••" required />
                        </div>
                    </div>
                    <button type="submit" name="reset_password" class="btn-primary w-full py-3 bg-primary text-white rounded-xl font-bold hover:opacity-90 transition-all">
                        Đổi mật khẩu
                    </button>
                <?php endif; ?>

            </form>

            <div class="mt-8 pt-6 border-t border-outline-variant/30 flex justify-between items-center">
                <a href="?back=1" class="text-sm font-medium text-on-surface-variant hover:text-primary flex items-center gap-1 transition-colors">
                    <span class="material-symbols-outlined text-lg">arrow_back</span>
                    Quay lại
                </a>
                <a href="forgot_password.php?clean=1" class="text-sm font-medium text-on-surface-variant hover:text-error flex items-center gap-1 transition-colors">
                    <span class="material-symbols-outlined text-lg">restart_alt</span>
                    Bắt đầu lại
                </a>
                <a href="login.php" class="text-sm font-bold text-primary hover:underline">Đăng nhập</a>
            </div>
        </div>
    </div>

</body>
</html>
