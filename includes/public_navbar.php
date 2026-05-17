<?php
/**
 * public_navbar.php — Thanh điều hướng dùng chung cho trang công khai
 *
 * Yêu cầu các biến sau được khai báo trước khi include:
 *   $isLoggedIn (bool)
 *   $userName   (string)
 *   $unreadCount (int, tùy chọn — mặc định 0)
 *   $navBase    (string) — đường dẫn gốc tương đối, ví dụ '' cho index.php, '../' cho public/*.php
 *   $activePage (string) — 'home' | 'categories' | 'search'
 */

if (!isset($unreadCount)) $unreadCount = 0;
if (!isset($navBase))     $navBase = '';
if (!isset($activePage))  $activePage = '';

// Hàm tạo class cho nav link (active hay không)
function navClass(string $page, string $active): string {
    $base = 'font-medium transition-colors duration-200 hover:text-primary pb-1';
    if ($page === $active) {
        return $base . ' text-primary border-b-2 border-primary';
    }
    return $base . ' text-on-surface-variant';
}
?>
<!-- ======== SHARED PUBLIC NAVBAR ======== -->
<header class="sticky top-0 z-50 w-full bg-white shadow-header border-b border-border">
    <div class="flex items-center justify-between max-w-7xl mx-auto px-6 md:px-12 py-4">

        <!-- Logo -->
        <a href="<?= $navBase ?>index.php" class="text-2xl font-extrabold tracking-tight text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-3xl">auto_stories</span>
            Thư Viện
        </a>

        <!-- Nav links -->
        <nav class="hidden md:flex items-center gap-10">
            <a href="<?= $navBase ?>index.php"
               class="font-bold text-sm transition-all <?= $activePage === 'home' ? 'text-primary' : 'text-text-main hover:text-primary' ?>">TRANG CHỦ</a>
            <a href="<?= $navBase ?>public/categories.php"
               class="font-bold text-sm transition-all <?= $activePage === 'categories' ? 'text-primary' : 'text-text-main hover:text-primary' ?>">DANH MỤC</a>
            <a href="<?= $navBase ?>public/search.php"
               class="font-bold text-sm transition-all <?= $activePage === 'search' ? 'text-primary' : 'text-text-main hover:text-primary' ?>">TÌM KIẾM</a>
        </nav>

        <!-- Actions -->
        <div class="flex items-center gap-4">

            <?php if ($isLoggedIn): ?>
            <!-- Chuông thông báo -->
            <div class="relative" id="notification-container">
                <button id="notification-button"
                        class="relative p-2.5 text-text-sub hover:text-primary hover:bg-blue-50 rounded-xl transition-all">
                    <span class="material-symbols-outlined text-2xl">notifications</span>
                    <span id="notif-badge"
                          class="absolute top-1.5 right-1.5 bg-red-500 text-white text-[9px] font-black w-4 h-4 flex items-center justify-center rounded-full <?= $unreadCount > 0 ? '' : 'hidden' ?>">
                        <?= $unreadCount ?>
                    </span>
                </button>
                <!-- Dropdown thông báo -->
                <div id="notification-dropdown"
                     class="hidden absolute right-0 mt-3 w-80 bg-white rounded-2xl shadow-card-hover border border-border overflow-hidden z-[110]">
                    <div class="px-5 py-4 bg-slate-50 border-b border-border flex justify-between items-center">
                        <p class="text-[11px] font-black text-primary uppercase tracking-widest">Thông báo</p>
                        <button onclick="markAllAsRead()"
                                class="text-[10px] text-primary hover:underline font-bold uppercase">
                            Đã đọc tất cả
                        </button>
                    </div>
                    <div id="notification-list" class="max-h-[400px] overflow-y-auto divide-y divide-border">
                        <div class="p-8 text-center text-text-sub italic text-sm">Đang tải...</div>
                    </div>
                    <div class="px-5 py-3 bg-slate-50 border-t border-border text-center">
                        <a href="<?= $navBase ?>reader/notifications.php" class="text-[10px] text-primary font-black uppercase tracking-widest hover:underline">Xem tất cả thông báo</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Giỏ hàng -->
            <a href="<?= $navBase ?>reader/checkout.php"
               class="relative p-2.5 text-text-sub hover:text-primary hover:bg-blue-50 rounded-xl transition-all group">
                <span class="material-symbols-outlined text-2xl">shopping_cart</span>
                <span id="cart-badge"
                      class="absolute top-1.5 right-1.5 bg-primary text-white text-[9px] font-black w-4 h-4 flex items-center justify-center rounded-full hidden">0</span>
            </a>

            <?php if ($isLoggedIn): ?>
            <!-- Menu người dùng -->
            <div class="relative" id="user-menu-container">
                <button id="user-menu-button"
                        class="flex items-center gap-3 pl-3 pr-2 py-1.5 bg-slate-50 border border-border hover:border-primary rounded-2xl transition-all group">
                    <span class="text-sm font-bold text-text-main"><?= htmlspecialchars($userName) ?></span>
                    <div class="w-8 h-8 bg-primary rounded-xl flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-lg">person</span>
                    </div>
                </button>
                <!-- Dropdown -->
                <div id="user-dropdown"
                     class="hidden absolute right-0 mt-3 w-64 bg-white rounded-2xl shadow-card-hover border border-border overflow-hidden z-[100] p-2">
                    <a href="<?= $navBase ?>reader/profile.php"
                       class="flex items-center gap-3 px-4 py-3 text-text-main hover:bg-blue-50 hover:text-primary rounded-xl transition-colors">
                        <span class="material-symbols-outlined text-[20px]">account_circle</span>
                        <span class="font-bold text-sm">Hồ sơ cá nhân</span>
                    </a>
                    <a href="<?= $navBase ?>reader/history.php"
                       class="flex items-center gap-3 px-4 py-3 text-text-main hover:bg-blue-50 hover:text-primary rounded-xl transition-colors">
                        <span class="material-symbols-outlined text-[20px]">history</span>
                        <span class="font-bold text-sm">Lịch sử mượn sách</span>
                    </a>
                    <div class="h-px bg-border my-1"></div>
                    <a href="<?= $navBase ?>auth/logout.php"
                       class="flex items-center gap-3 px-4 py-3 text-red-600 font-bold hover:bg-red-50 rounded-xl transition-colors">
                        <span class="material-symbols-outlined text-[20px]">logout</span>
                        <span class="text-sm font-black">Đăng xuất</span>
                    </a>
                </div>
            </div>

            <?php else: ?>
            <a href="<?= $navBase ?>auth/login.php"
               class="px-5 py-2.5 text-text-main font-bold hover:text-primary transition-all text-sm">Đăng Nhập</a>
            <a href="<?= $navBase ?>auth/register.php"
               class="px-6 py-2.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-hover shadow-lg shadow-primary/20 transition-all text-sm">Đăng Ký</a>
            <?php endif; ?>

        </div>
    </div>
</header>
