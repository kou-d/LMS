<?php
// login.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Nếu đã đăng nhập thì chuyển hướng tùy theo role
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'ADMIN' || $role === 'LIBRARIAN') {
        header("Location: ../admin/index.php"); 
    } else {
        header("Location: ../index.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, username, password_hash, role, full_name, status FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                if ($user['status'] === 'LOCKED') {
                    $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ thủ thư.';
                } else if (password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];

                    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
                    $logStmt->execute([
                        $user['id'],
                        'LOGIN',
                        'Auth',
                        'Người dùng đăng nhập thành công',
                        $_SERVER['REMOTE_ADDR']
                    ]);

                    $_SESSION['flash_success'] = 'Đăng nhập thành công! Chào mừng ' . htmlspecialchars($user['full_name']);

                    if ($user['role'] === 'ADMIN' || $user['role'] === 'LIBRARIAN') {
                        header("Location: ../admin/index.php");
                    } else {
                        header("Location: ../index.php");
                    }
                    exit();
                } else {
                    $error = 'Mật khẩu không chính xác.';
                }
            } else {
                $error = 'Tên đăng nhập không tồn tại.';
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
    <title>Đăng nhập - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .login-card { transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">

<div class="max-w-5xl w-full flex bg-white rounded-card shadow-header border border-border overflow-hidden login-card animate-in">
    <!-- Left: Branding -->
    <div class="hidden md:flex flex-col justify-between w-1/2 bg-primary p-12 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-20">
            <img src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?q=80&w=2000&auto=format&fit=crop" class="w-full h-full object-cover" alt="Library">
        </div>
        <div class="relative z-10">
            <div class="flex items-center gap-2 mb-8">
                <span class="material-symbols-outlined text-4xl">auto_stories</span>
                <span class="text-2xl font-black tracking-tight uppercase">Thư Viện</span>
            </div>
            <h1 class="text-4xl font-black leading-tight mb-6">Kiến tạo tri thức,<br>kết nối tương lai.</h1>
            <p class="text-blue-100 font-medium text-lg leading-relaxed max-w-sm">Chào mừng bạn trở lại với hệ thống quản lý thư viện hiện đại nhất.</p>
        </div>
        <div class="relative z-10 pt-10 border-t border-white/10 flex items-center gap-6">
            <div class="flex flex-col">
                <span class="text-xs font-black uppercase tracking-widest opacity-60 mb-1">Bảo mật</span>
                <span class="font-bold">AES-256 Bit</span>
            </div>
            <div class="flex flex-col">
                <span class="text-xs font-black uppercase tracking-widest opacity-60 mb-1">Tốc độ</span>
                <span class="font-bold">&lt; 100ms</span>
            </div>
        </div>
    </div>

    <!-- Right: Form -->
    <div class="w-full md:w-1/2 p-12 lg:p-16">
        <div class="mb-10">
            <h2 class="text-3xl font-black text-text-main mb-2 tracking-tight">Đăng Nhập</h2>
            <p class="text-text-sub font-medium">Vui lòng nhập thông tin tài khoản để tiếp tục.</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-100 text-red-700 rounded-xl flex items-center gap-3 animate-in shadow-sm">
                <span class="material-symbols-outlined text-red-500">error</span>
                <span class="font-bold text-sm"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl flex items-center gap-3 animate-in shadow-sm">
                <span class="material-symbols-outlined text-emerald-500">check_circle</span>
                <span class="font-bold text-sm"><?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-6">
            <div>
                <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Tên đăng nhập</label>
                <div class="relative group">
                    <span class="absolute left-4 top-3.5 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">person</span>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required autofocus 
                           class="w-full pl-12 pr-4 py-3.5 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                           placeholder="Nhập tên đăng nhập">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2">Mật khẩu</label>
                <div class="relative group">
                    <span class="absolute left-4 top-3.5 material-symbols-outlined text-text-sub group-focus-within:text-primary transition-colors">lock</span>
                    <input type="password" name="password" required 
                           class="w-full pl-12 pr-4 py-3.5 bg-slate-50 border border-border rounded-xl font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all" 
                           placeholder="••••••••">
                </div>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" class="w-4 h-4 rounded border-border text-primary focus:ring-primary cursor-pointer">
                    <span class="text-sm font-bold text-text-sub group-hover:text-text-main transition-colors">Ghi nhớ tôi</span>
                </label>
                <a href="forgot_password.php?clean=1" class="text-sm font-black text-primary hover:text-primary-hover transition-colors uppercase tracking-widest">Quên mật khẩu?</a>
            </div>

            <div class="pt-4 space-y-4">
                <button type="submit" class="w-full py-4 bg-gradient-to-tr from-primary to-blue-500 text-white font-black rounded-2xl shadow-xl shadow-primary/30 hover:scale-[1.02] transition-all uppercase text-xs tracking-widest">
                    Đăng Nhập Ngay
                </button>
                <a href="register.php" class="w-full flex items-center justify-center gap-2 py-4 border border-border text-text-main font-black rounded-2xl hover:bg-slate-50 transition-all uppercase text-xs tracking-widest">
                    <span class="material-symbols-outlined text-lg">person_add</span>
                    Tạo tài khoản mới
                </a>
            </div>
        </form>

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
