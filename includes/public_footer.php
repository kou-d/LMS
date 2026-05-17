<?php
/**
 * public_footer.php — Chân trang dùng chung cho các trang công khai
 */
if (!isset($navBase)) $navBase = '';
?>
<!-- ======== SHARED PUBLIC FOOTER ======== -->
<footer class="bg-white border-t border-border mt-20 relative overflow-hidden">
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-7xl h-px bg-gradient-to-r from-transparent via-border to-transparent"></div>
    
    <div class="max-w-7xl mx-auto px-6 md:px-12 py-20">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-16">
            <!-- Brand -->
            <div class="col-span-1 md:col-span-1">
                <a href="<?= $navBase ?>index.php" class="text-2xl font-black text-primary flex items-center gap-2 mb-8 uppercase tracking-tight">
                    <span class="material-symbols-outlined text-4xl">auto_stories</span>
                    Thư Viện
                </a>
                <p class="text-text-sub font-medium leading-relaxed mb-8 text-sm">
                    Hệ thống quản lý thư viện hiện đại bậc nhất, nơi tri thức và công nghệ hội tụ để mang đến trải nghiệm đọc sách tuyệt vời cho mọi độc giả.
                </p>
                <div class="flex gap-4">
                    <a href="#" class="w-11 h-11 rounded-2xl bg-slate-50 text-text-sub flex items-center justify-center hover:bg-primary hover:text-white hover:shadow-lg hover:shadow-primary/20 transition-all duration-300">
                        <span class="material-symbols-outlined text-xl">facebook</span>
                    </a>
                    <a href="#" class="w-11 h-11 rounded-2xl bg-slate-50 text-text-sub flex items-center justify-center hover:bg-primary hover:text-white hover:shadow-lg hover:shadow-primary/20 transition-all duration-300">
                        <span class="material-symbols-outlined text-xl">share</span>
                    </a>
                </div>
            </div>

            <!-- Links -->
            <div>
                <h4 class="text-[10px] font-black text-text-main uppercase tracking-[0.2em] mb-8">Khám Phá</h4>
                <ul class="space-y-4">
                    <li><a href="<?= $navBase ?>public/categories.php" class="text-sm font-bold text-text-sub hover:text-primary transition-colors flex items-center gap-2 group">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-200 group-hover:bg-primary transition-colors"></span>
                        Danh Mục Sách
                    </a></li>
                    <li><a href="<?= $navBase ?>public/search.php" class="text-sm font-bold text-text-sub hover:text-primary transition-colors flex items-center gap-2 group">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-200 group-hover:bg-primary transition-colors"></span>
                        Tìm Kiếm Sách
                    </a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h4 class="text-[10px] font-black text-text-main uppercase tracking-[0.2em] mb-8">Liên Hệ</h4>
                <ul class="space-y-6">
                    <li class="flex items-start gap-4">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">location_on</span>
                        </div>
                        <span class="text-sm font-bold text-text-sub leading-relaxed">64 Trần Chiên, Cái Răng, Cần Thơ</span>
                    </li>
                    <li class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">mail</span>
                        </div>
                        <span class="text-sm font-bold text-text-sub">tdkhoii.018@gmail.com</span>
                    </li>
                </ul>
            </div>

            <!-- Help -->
            <div>
                <h4 class="text-[10px] font-black text-text-main uppercase tracking-[0.2em] mb-8">Hỗ Trợ</h4>
                <ul class="space-y-4">
                    <li><a href="#" class="text-sm font-bold text-text-sub hover:text-primary transition-colors">Trung tâm hỗ trợ</a></li>
                    <li><a href="#" class="text-sm font-bold text-text-sub hover:text-primary transition-colors">Chính sách bảo mật</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-20 pt-10 border-t border-slate-50 flex flex-col md:flex-row justify-between items-center gap-6">
            <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em] text-center md:text-left">
                © <?= date('Y') ?> <span class="text-text-sub">Library OS</span>. Crafted with Passion.
            </p>
            <div class="flex items-center gap-8">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Hệ thống đang chạy</span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- ======== SCRIPTS ======== -->
<script src="<?= $navBase ?>assets/js/main.js"></script>
<script src="<?= $navBase ?>assets/js/cart.js"></script>
<script>
    $(document).ready(function() {
        const $notifBtn = $('#notification-button');
        const $notifDropdown = $('#notification-dropdown');
        const $notifList = $('#notification-list');
        const $notifBadge = $('#notif-badge');

        async function loadNotifications() {
            try {
                const url = '<?= $navBase ?>api/api_notifications.php?action=list';
                const response = await fetch(url);
                const data = await response.json();
                if (data.success) {
                    renderNotifications(data.notifications);
                    updateNotifBadge(data.unread_count);
                }
            } catch (error) { console.error('Error loading notifications:', error); }
        }

        function renderNotifications(notifs) {
            if (!$notifList.length) return;
            if (notifs.length === 0) {
                $notifList.html('<div class="p-8 text-center text-text-sub italic text-sm">Không có thông báo nào.</div>');
                return;
            }
            $notifList.html(notifs.map(n => `
                <div class="px-5 py-4 hover:bg-slate-50 transition-colors cursor-pointer ${n.is_read == 0 ? 'bg-blue-50/30 border-l-2 border-primary' : ''}" onclick="markAsRead(${n.id})">
                    <p class="text-sm font-bold text-text-main mb-0.5">${n.title}</p>
                    <p class="text-xs text-text-sub line-clamp-2 mb-1">${n.content}</p>
                    <p class="text-[9px] font-black text-slate-300 uppercase tracking-widest">${new Date(n.created_at).toLocaleString('vi-VN')}</p>
                </div>
            `).join(''));
        }

        function updateNotifBadge(count) {
            if ($notifBadge.length) {
                if (count > 0) { $notifBadge.text(count).removeClass('hidden'); }
                else { $notifBadge.addClass('hidden'); }
            }
        }

        window.markAsRead = async function(id) {
            try {
                const url = '<?= $navBase ?>api/api_notifications.php?action=mark_read';
                const formData = new FormData();
                formData.append('id', id);
                await fetch(url, { method: 'POST', body: formData });
                loadNotifications();
            } catch (error) { console.error('Error marking read:', error); }
        };

        window.markAllAsRead = async function() {
            try {
                const url = '<?= $navBase ?>api/api_notifications.php?action=mark_read';
                await fetch(url, { method: 'POST' });
                loadNotifications();
            } catch (error) { console.error('Error marking all read:', error); }
        };

        if ($notifBtn.length) {
            $notifBtn.on('click', function(e) {
                e.stopPropagation();
                $notifDropdown.toggleClass('hidden');
                if (!$notifDropdown.hasClass('hidden')) loadNotifications();
            });
        }
    });
</script>
