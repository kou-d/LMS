<?php
/**
 * Admin TopBar Template
 */
?>
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-20 bg-white/80 backdrop-blur-md shadow-[0_1px_0_0_rgba(0,0,0,0.05)] z-40 flex justify-between items-center px-12">
    <div class="flex items-center flex-1 max-w-2xl">
        <form action="<?= $baseUrl ?>/admin/search.php" method="GET" class="relative w-full group">
            <span class="material-symbols-outlined absolute left-4 top-3.5 text-text-sub group-focus-within:text-primary transition-colors">search</span>
            <input name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="w-full pl-12 pr-6 py-3.5 bg-slate-50 border border-border rounded-2xl font-bold text-xs uppercase tracking-widest text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none placeholder:text-slate-300" placeholder="Tìm nhanh sách, độc giả, mã thẻ..." type="text"/>
        </form>
    </div>
    
    <div class="flex items-center gap-6 pl-10 border-l border-slate-50 ml-10">
        <div class="flex flex-col items-end">
            <span class="text-sm font-black text-text-main tracking-tight"><?php echo htmlspecialchars($currentUserName ?? $_SESSION['full_name'] ?? 'Quản trị viên'); ?></span>
            <span class="text-[10px] font-black text-primary uppercase tracking-[0.15em] mt-0.5"><?php echo htmlspecialchars($currentUserRole ?? $_SESSION['role'] ?? 'LIBRARIAN'); ?></span>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-border flex items-center justify-center text-primary font-black shadow-sm group hover:border-primary transition-all cursor-pointer">
            <span class="material-symbols-outlined text-2xl group-hover:scale-110 transition-transform">person_outline</span>
        </div>
    </div>
</header>
