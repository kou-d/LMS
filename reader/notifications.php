<?php
// reader/notifications.php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['READER']);
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];
$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();

// Mark all as read if requested
if (isset($_GET['action']) && $_GET['action'] === 'mark_all_read') {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$userId]);
    header("Location: notifications.php");
    exit();
}

// Fetch notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

// Get unread count for navbar
$unreadCount = getUnreadNotificationCount($pdo, $userId);
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Thông Báo - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background text-text-main min-h-screen">

<?php 
$navBase = '../';
$activePage = 'notifications';
include_once __DIR__ . '/../includes/public_navbar.php'; 
?>

<main class="max-w-4xl mx-auto px-6 md:px-12 py-12">
    <div class="flex items-center justify-between mb-10">
        <div>
            <h1 class="text-4xl font-black text-text-main tracking-tight mb-2">Thông Báo</h1>
            <p class="text-text-sub text-lg font-medium">Cập nhật những tin tức và trạng thái mới nhất từ thư viện.</p>
        </div>
        <a href="?action=mark_all_read" class="px-6 py-3 bg-white border border-border text-primary font-black text-xs uppercase tracking-widest rounded-xl hover:bg-primary hover:text-white transition-all shadow-sm">
            Đánh dấu đã đọc tất cả
        </a>
    </div>

    <div class="bg-white rounded-card shadow-header border border-border overflow-hidden">
        <?php if (empty($notifications)): ?>
            <div class="p-20 text-center">
                <div class="w-20 h-20 bg-slate-50 text-slate-200 rounded-full flex items-center justify-center mx-auto mb-6">
                    <span class="material-symbols-outlined text-5xl">notifications_off</span>
                </div>
                <h3 class="text-xl font-black text-text-main mb-2">Bạn chưa có thông báo nào</h3>
                <p class="text-text-sub font-medium">Các thông báo về mượn sách, trả sách và hệ thống sẽ xuất hiện tại đây.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-50">
                <?php foreach ($notifications as $n): ?>
                    <div class="p-6 md:p-8 flex gap-6 hover:bg-slate-50/50 transition-colors <?= $n['is_read'] == 0 ? 'bg-blue-50/30' : '' ?>">
                        <div class="shrink-0">
                            <?php 
                            $icon = 'notifications';
                            $color = 'text-primary bg-blue-100';
                            if ($n['type'] === 'RESERVATION') { $icon = 'bookmark'; $color = 'text-amber-600 bg-amber-100'; }
                            if ($n['type'] === 'SYSTEM') { $icon = 'info'; $color = 'text-emerald-600 bg-emerald-100'; }
                            ?>
                            <div class="w-12 h-12 rounded-xl <?= $color ?> flex items-center justify-center">
                                <span class="material-symbols-outlined"><?= $icon ?></span>
                            </div>
                        </div>
                        <div class="flex-grow">
                            <div class="flex items-center justify-between mb-1">
                                <h4 class="font-black text-text-main text-lg"><?= htmlspecialchars($n['title']) ?></h4>
                                <span class="text-[10px] font-black text-text-sub uppercase tracking-widest"><?= date('H:i - d/m/Y', strtotime($n['created_at'])) ?></span>
                            </div>
                            <p class="text-text-sub font-medium leading-relaxed mb-4"><?= htmlspecialchars($n['content']) ?></p>
                            <?php if ($n['is_read'] == 0): ?>
                                <span class="inline-block px-2.5 py-1 bg-primary text-white text-[9px] font-black uppercase tracking-widest rounded-lg">Mới</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-12 text-center">
        <a href="../index.php" class="inline-flex items-center gap-2 text-xs font-black text-text-sub hover:text-primary transition-colors uppercase tracking-widest">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Quay lại trang chủ
        </a>
    </div>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
</body>
</html>
