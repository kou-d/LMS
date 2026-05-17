<?php
// register.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Admin\Qltv\Mailer;

// Nếu đã đăng nhập thì chuyển hướng
if (isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($fullName) || empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Vui lòng điền đầy đủ thông tin.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        try {
            $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmtCheck->execute([$username, $email]);
            if ($stmtCheck->fetch()) {
                $error = 'Tên đăng nhập hoặc email đã được sử dụng.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsert = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role, status) VALUES (?, ?, ?, ?, 'READER', 'ACTIVE')");
                $stmtInsert->execute([$username, $hashedPassword, $fullName, $email]);
                
                $_SESSION['flash_success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
                
                // Gửi email chào mừng tự động
                Mailer::sendWelcomeEmail($email, $fullName);

                $userId = $pdo->lastInsertId();
                $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
                $logStmt->execute([
                    $userId,
                    'REGISTER',
                    'Auth',
                    'Độc giả đăng ký tài khoản mới',
                    $_SERVER['REMOTE_ADDR']
                ]);

                header("Location: login.php");
                exit();
            }
        } catch (\PDOException $e) {
            $error = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Đăng ký - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .register-card { transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">

<div class="max-w-5xl w-full flex bg-white rounded-card shadow-header border border-border overflow-hidden register-card animate-in">
    <!-- Left: Branding -->
    <div class="hidden md:flex flex-col justify-between w-1/2 bg-primary p-12 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-20">
            <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?q=80&w=2000&auto=format&fit=crop" class="w-full h-full object-cover" alt="Library">
        </div>
        <div class="relative z-10">
            <div class="flex items-center gap-2 mb-8">
                <span class="material-symbols-outlined text-4xl">auto_stories</span>
                <span class="text-2xl font-black tracking-tight uppercase">Thư Viện</span>
            </div>
            <h1 class="text-4xl font-black leading-tight mb-6">Trở thành thành viên<br>của cộng đồng tri thức.</h1>
            <p class="text-blue-100 font-medium text-lg leading-relaxed max-w-sm">Khám phá hàng ngàn đầu sách hấp dẫn và tận hưởng dịch vụ mượn sách trực tuyến tiện lợi.</p>
        </div>
        <div class="relative z-10 pt-10 border-t border-white/10">
            <div class="flex items-center gap-4">
                <div class="flex -space-x-3">
                    <img class="w-10 h-10 rounded-full border-2 border-primary" src="https://i.pravatar.cc/100?u=1" alt="avatar">
                    <img class="w-10 h-10 rounded-full border-2 border-primary" src="https://i.pravatar.cc/100?u=2" alt="avatar">
                    <img class="w-10 h-10 rounded-full border-2 border-primary" src="https://i.pravatar.cc/100?u=3" alt="avatar">
                </div>
                <p class="text-xs font-bold text-blue-100">Hơn 2,000+ độc giả đã tham gia</p>
            </div>
        </div>
    </div>

    <!-- Right: Form -->
    <div class="w-full md:w-1/2 p-10 lg:p-14 overflow-y-auto max-h-[90vh]">
        <div class="mb-8">
            <h2 class="text-3xl font-black text-text-main mb-2 tracking-tight">Đăng Ký Tài Khoản</h2>
            <p class="text-text-sub font-medium">Bắt đầu hành trình chinh phục tri thức cùng chúng tôi.</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-100 text-red-700 rounded-xl flex items-center gap-3 animate-in shadow-sm">
                <span class="material-symbols-outlined text-red-500">error</span>
                <span class="font-bold text-sm"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-5">
            <div>
                <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Họ và tên</label>
                <div class="relative group">
                    <span class="absolute left-4 top-3 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">badge</span>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required autofocus 
                           class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                           placeholder="Nhập họ và tên đầy đủ">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Địa chỉ Email</label>
                <div class="relative group">
                    <span class="absolute left-4 top-3 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">mail</span>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required 
                           class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                           placeholder="example@email.com">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Tên đăng nhập</label>
                <div class="relative group">
                    <span class="absolute left-4 top-3 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">person</span>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required 
                           class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                           placeholder="Nhập tên đăng nhập">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Mật khẩu</label>
                    <div class="relative group">
                        <span class="absolute left-4 top-3 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">lock</span>
                        <input type="password" name="password" required 
                               class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                               placeholder="••••••••">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Xác nhận</label>
                    <div class="relative group">
                        <span class="absolute left-4 top-3 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">lock</span>
                        <input type="password" name="confirm_password" required 
                               class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                               placeholder="••••••••">
                    </div>
                </div>
            </div>

            <div class="pt-6">
                <button type="submit" class="w-full py-4 bg-gradient-to-tr from-primary to-blue-500 text-white font-black rounded-2xl shadow-xl shadow-primary/30 hover:scale-[1.02] transition-all uppercase text-xs tracking-widest">
                    Đăng Ký Thành Viên
                </button>
            </div>
        </form>

        <div class="mt-10 text-center">
            <p class="text-sm font-bold text-text-sub">
                Đã có tài khoản? 
                <a href="login.php" class="text-primary hover:text-primary-hover font-black uppercase tracking-widest ml-1 transition-colors">Đăng nhập ngay</a>
            </p>
        </div>

        <div class="mt-12 pt-8 border-t border-slate-50 flex items-center justify-between gap-4">
            <a href="../index.php" class="flex items-center gap-2 text-xs font-black text-text-sub hover:text-primary transition-colors uppercase tracking-widest">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Về Trang Chủ
            </a>
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-widest">&copy; <?php echo date('Y'); ?> Library OS</p>
        </div>
    </div>
</div>

</body>
</html>
