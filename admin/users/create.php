<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = $_POST['role'] ?? 'READER';
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $expiry    = $_POST['card_expiry_date'] ?? null;

    if (empty($username) || empty($password) || empty($full_name)) {
        $error = 'Vui lòng điền các trường bắt buộc (*).';
    } else {
        // Kiểm tra xem username đã tồn tại chưa
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmtCheck->execute([$username]);
        if ($stmtCheck->fetch()) {
            $error = 'Tên đăng nhập đã tồn tại.';
        } else {
            // Tự động tạo mã thẻ độc giả nếu là READER
            $reader_code = null;
            if ($role === 'READER') {
                $reader_code = 'RD-' . strtoupper(substr(uniqid(), -6));
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password_hash, role, full_name, email, phone, reader_code, card_status, card_issued_date, card_expiry_date) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'ACTIVE', NOW(), ?)
                ");
                $stmt->execute([$username, $password_hash, $role, $full_name, $email, $phone, $reader_code, $expiry ?: null]);
                
                $_SESSION['flash_success'] = 'Đã thêm người dùng thành công.';
                header("Location: index.php");
                exit();
            } catch (\PDOException $e) {
                $error = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }
}

// Default expiry: 1 year from now
$default_expiry = date('Y-m-d', strtotime('+1 year'));
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Thêm Độc giả mới - Thư Viện Admin</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              primary: "#00236f",
              "on-primary": "#ffffff",
              background: "#faf8ff",
              surface: "#faf8ff",
              "surface-container": "#eeedf4",
              "surface-container-low": "#f4f3fa",
              "outline-variant": "#c5c5d3",
              "on-surface": "#1a1b21",
              "on-surface-variant": "#444651",
              error: "#ba1a1a"
            }
          }
        }
      }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background text-on-background min-h-screen">

<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>
<main class="ml-[260px] mt-16 p-8">
        <div class="max-w-3xl mx-auto">
            <div class="mb-6 flex items-center justify-between">
                <a href="index.php" class="flex items-center gap-2 text-primary hover:underline text-sm font-medium">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Quay lại danh sách
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant overflow-hidden">
                <div class="p-6 border-b border-outline-variant bg-surface-container-low">
                    <h3 class="font-bold text-lg text-on-surface">Thông tin người dùng</h3>
                    <p class="text-sm text-on-surface-variant">Điền đầy đủ các thông tin bắt buộc để tạo tài khoản mới.</p>
                </div>

                <form method="POST" class="p-6 space-y-6">
                    <?php if ($error): ?>
                        <div class="p-4 bg-error/10 text-error rounded-xl text-sm flex items-center gap-3">
                            <span class="material-symbols-outlined">error</span>
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="username">Tên đăng nhập <span class="text-error">*</span></label>
                            <input type="text" id="username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="password">Mật khẩu <span class="text-error">*</span></label>
                            <input type="password" id="password" name="password" required
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-semibold text-on-surface-variant" for="full_name">Họ và tên <span class="text-error">*</span></label>
                        <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                            class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all" placeholder="VD: Nguyễn Văn A">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all" placeholder="example@gmail.com">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="phone">Số điện thoại</label>
                            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="role">Vai trò <span class="text-error">*</span></label>
                            <select id="role" name="role" required onchange="toggleReaderFields(this.value)"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                                <option value="READER" <?= (isset($_POST['role']) && $_POST['role'] === 'READER') ? 'selected' : '' ?>>Độc giả (Reader)</option>
                                <option value="LIBRARIAN" <?= (isset($_POST['role']) && $_POST['role'] === 'LIBRARIAN') ? 'selected' : '' ?>>Thủ thư (Librarian)</option>
                                <option value="ADMIN" <?= (isset($_POST['role']) && $_POST['role'] === 'ADMIN') ? 'selected' : '' ?>>Quản trị viên (Admin)</option>
                            </select>
                        </div>
                        <div id="expiry_container" class="space-y-1.5">
                            <label class="block text-sm font-semibold text-on-surface-variant" for="card_expiry_date">Hạn sử dụng thẻ</label>
                            <input type="date" id="card_expiry_date" name="card_expiry_date" value="<?= $_POST['card_expiry_date'] ?? $default_expiry ?>"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-outline-variant flex items-center justify-end gap-3">
                        <button type="reset" class="px-6 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-semibold text-sm hover:bg-surface-container-high transition-colors">Làm lại</button>
                        <button type="submit" class="px-8 py-2.5 bg-primary text-on-primary rounded-xl font-semibold text-sm hover:brightness-110 shadow-md active:scale-[0.98] transition-all flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">save</span> Lưu người dùng
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    function toggleReaderFields(role) {
        const expiryContainer = document.getElementById('expiry_container');
        if (role === 'READER') {
            expiryContainer.style.opacity = '1';
            expiryContainer.style.pointerEvents = 'auto';
        } else {
            expiryContainer.style.opacity = '0.5';
            expiryContainer.style.pointerEvents = 'none';
        }
    }
    // Init
    toggleReaderFields(document.getElementById('role').value);
</script>
</body>
</html>
