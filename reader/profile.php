<?php
// reader/profile.php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$userId = getCurrentUserId();
$userName = getCurrentUserFullName();
$error = '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// Lấy thông tin user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $gender = $_POST['gender'] ?? null;
    $password = $_POST['password'] ?? '';

    if (empty($full_name)) {
        $error = 'Vui lòng điền họ tên.';
    } else {
        try {
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=?, date_of_birth=?, gender=?, password_hash=? WHERE id=?");
                $stmtUpdate->execute([$full_name, $email, $phone, $address, $date_of_birth, $gender, $password_hash, $userId]);
            } else {
                $stmtUpdate = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=?, date_of_birth=?, gender=? WHERE id=?");
                $stmtUpdate->execute([$full_name, $email, $phone, $address, $date_of_birth, $gender, $userId]);
            }
            
            $_SESSION['full_name'] = $full_name; 
            $_SESSION['flash_success'] = 'Cập nhật hồ sơ thành công.';
            header("Location: profile.php");
            exit();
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
    <title>Hồ Sơ Cá Nhân - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .input-group:focus-within { border-color: #2563EB; ring: 2px; ring-color: #2563EB20; }
    </style>
</head>
<body class="bg-background text-text-main min-h-screen">

<?php 
$navBase = '../';
$activePage = 'profile';
include_once __DIR__ . '/../includes/public_navbar.php'; 
?>

<main class="max-w-4xl mx-auto px-6 py-12">
    <div class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl font-black text-text-main tracking-tight mb-2">Hồ Sơ Cá Nhân</h1>
            <p class="text-text-sub text-lg font-medium">Cập nhật thông tin cá nhân và bảo mật tài khoản.</p>
        </div>
        <div class="bg-white px-5 py-3 rounded-2xl shadow-sm border border-border flex items-center gap-3">
            <div class="w-10 h-10 bg-primary/10 text-primary rounded-xl flex items-center justify-center">
                <span class="material-symbols-outlined">badge</span>
            </div>
            <div>
                <p class="text-[10px] font-black text-text-sub uppercase tracking-widest">Mã Độc Giả</p>
                <p class="font-black text-primary"><?php echo htmlspecialchars($user['reader_code'] ?? 'CHƯA CẤP'); ?></p>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="mb-8 p-5 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl flex items-center gap-4 animate-in shadow-sm">
            <span class="material-symbols-outlined text-emerald-500">check_circle</span>
            <span class="font-bold"><?php echo $success; ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-8 p-5 bg-red-50 border border-red-100 text-red-700 rounded-2xl flex items-center gap-4 animate-in shadow-sm">
            <span class="material-symbols-outlined text-red-500">error</span>
            <span class="font-bold"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="profile.php" class="space-y-8">
        <!-- Thông tin chung -->
        <div class="bg-white rounded-card shadow-header border border-border overflow-hidden">
            <div class="px-8 py-5 bg-slate-50 border-b border-border">
                <h3 class="font-black text-sm uppercase tracking-widest text-text-main">Thông Tin Cơ Bản</h3>
            </div>
            <div class="p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Tên đăng nhập</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">alternate_email</span>
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled class="w-full pl-12 pr-4 py-3.5 bg-slate-100 border border-border rounded-xl text-text-sub font-bold cursor-not-allowed">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Họ và tên <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">person</span>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Email</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">mail</span>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Số điện thoại</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">call</span>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Ngày sinh</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">calendar_today</span>
                            <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Giới tính</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">wc</span>
                            <select name="gender" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold appearance-none focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                                <option value="">-- Chọn giới tính --</option>
                                <option value="MALE" <?php echo ($user['gender'] === 'MALE') ? 'selected' : ''; ?>>Nam</option>
                                <option value="FEMALE" <?php echo ($user['gender'] === 'FEMALE') ? 'selected' : ''; ?>>Nữ</option>
                                <option value="OTHER" <?php echo ($user['gender'] === 'OTHER') ? 'selected' : ''; ?>>Khác</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Địa chỉ</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">location_on</span>
                        <textarea name="address" rows="2" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảo mật -->
        <div class="bg-white rounded-card shadow-header border border-border overflow-hidden">
            <div class="px-8 py-5 bg-slate-50 border-b border-border flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-xl">lock</span>
                <h3 class="font-black text-sm uppercase tracking-widest text-text-main">Bảo Mật & Mật Khẩu</h3>
            </div>
            <div class="p-8">
                <div>
                    <label class="block text-xs font-black text-text-sub uppercase tracking-wider mb-2">Mật khẩu mới (Tùy chọn)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub text-xl">key</span>
                        <input type="password" name="password" placeholder="Để trống nếu không muốn thay đổi" class="w-full pl-12 pr-4 py-3.5 bg-white border border-border rounded-xl text-text-main font-bold focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
                    </div>
                    <p class="mt-2 text-[11px] text-text-sub italic">Lưu ý: Bạn nên sử dụng mật khẩu mạnh bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-4 pt-4">
            <a href="../index.php" class="px-8 py-4 text-text-sub font-black hover:text-text-main transition-colors uppercase text-xs tracking-widest">Hủy Bỏ</a>
            <button type="submit" class="px-10 py-4 bg-gradient-to-tr from-primary to-blue-500 text-white font-black rounded-2xl shadow-xl shadow-primary/30 hover:scale-105 transition-all uppercase text-xs tracking-widest flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">save</span>
                Lưu Thay Đổi
            </button>
        </div>
    </form>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
</body>
</html>
