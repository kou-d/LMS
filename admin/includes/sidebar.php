<?php
/**
 * Admin Sidebar Template
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// Define base URL for links
if (!isset($baseUrl)) {
    $baseUrl = getBaseUrl(); 
}

// Determine active state
function isActive($page, $dir = null) {
    global $currentPage, $currentDir;
    if ($dir) {
        return $currentDir === $dir ? 'bg-surface-container-high text-primary font-bold border-r-4 border-primary' : '';
    }
    return $currentPage === $page ? 'bg-surface-container-high text-primary font-bold border-r-4 border-primary' : '';
}
?>
<aside class="fixed left-0 top-0 h-full w-[280px] bg-white shadow-[1px_0_0_0_rgba(0,0,0,0.05)] flex flex-col z-50">
    <div class="p-8 mb-6 border-b border-slate-50">
        <div class="flex items-center gap-3 mb-1">
            <div class="w-10 h-10 bg-primary text-white rounded-xl flex items-center justify-center shadow-lg shadow-primary/20">
                <span class="material-symbols-outlined text-2xl">auto_stories</span>
            </div>
            <h1 class="text-xl font-black text-text-main tracking-tight uppercase">Admin Panel</h1>
        </div>
        <p class="text-[10px] font-black text-text-sub uppercase tracking-widest pl-1">Hệ thống quản trị thư viện</p>
    </div>
    
    <nav class="flex-grow flex flex-col px-4 gap-1 overflow-y-auto custom-scrollbar">
        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('index.php', 'admin') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('index.php', 'admin')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/index.php">
            <span class="material-symbols-outlined text-2xl">dashboard</span>
            <span class="font-black text-xs uppercase tracking-widest">Dashboard</span>
        </a>

        <div class="my-4 px-4">
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em]">Quản lý kho</p>
        </div>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('', 'books') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('', 'books')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/books/index.php">
            <span class="material-symbols-outlined text-2xl">menu_book</span>
            <span class="font-black text-xs uppercase tracking-widest">Sách & Bản sao</span>
        </a>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('', 'categories') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('', 'categories')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/categories/index.php">
            <span class="material-symbols-outlined text-2xl">category</span>
            <span class="font-black text-xs uppercase tracking-widest">Danh mục</span>
        </a>

        <div class="my-4 px-4">
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em]">Vận hành</p>
        </div>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('', 'transactions') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('', 'transactions')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/transactions/index.php">
            <span class="material-symbols-outlined text-2xl">swap_horiz</span>
            <div class="flex-grow flex items-center justify-between">
                <span class="font-black text-xs uppercase tracking-widest">Giao dịch</span>
                <?php 
                $pendingCount = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'PENDING'")->fetchColumn();
                if ($pendingCount > 0): 
                ?>
                <span class="w-5 h-5 bg-red-500 text-white text-[9px] flex items-center justify-center rounded-full font-black shadow-sm"><?php echo $pendingCount; ?></span>
                <?php endif; ?>
            </div>
        </a>

        <div class="my-4 px-4">
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em]">Người dùng</p>
        </div>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('index.php', 'users') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('index.php', 'users')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/users/index.php">
            <span class="material-symbols-outlined text-2xl">group</span>
            <span class="font-black text-xs uppercase tracking-widest">Độc giả & Team</span>
        </a>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('cards.php', 'users') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('cards.php', 'users')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/users/cards.php">
            <span class="material-symbols-outlined text-2xl">id_card</span>
            <span class="font-black text-xs uppercase tracking-widest">Thẻ thư viện</span>
        </a>

        <div class="my-4 px-4">
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em]">Dữ liệu</p>
        </div>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('', 'reports') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('', 'reports')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/reports/index.php">
            <span class="material-symbols-outlined text-2xl">analytics</span>
            <span class="font-black text-xs uppercase tracking-widest">Báo cáo & Thống kê</span>
        </a>

        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl transition-all duration-300 group <?php echo isActive('', 'activities') ?: 'text-text-sub hover:bg-slate-50 hover:text-primary'; ?> <?php if(isActive('', 'activities')) echo 'bg-primary text-white shadow-lg shadow-primary/20'; ?>" href="<?php echo $baseUrl; ?>/admin/activities/index.php">
            <span class="material-symbols-outlined text-2xl">history</span>
            <span class="font-black text-xs uppercase tracking-widest">Nhật ký</span>
        </a>
    </nav>

    <div class="p-4 border-t border-slate-50">
        <a class="flex items-center gap-4 px-4 py-3.5 rounded-xl text-red-500 hover:bg-red-50 transition-all group" href="<?php echo $baseUrl; ?>/auth/logout.php">
            <span class="material-symbols-outlined text-2xl">logout</span>
            <span class="font-black text-xs uppercase tracking-widest">Đăng xuất</span>
        </a>
    </div>
</aside>
