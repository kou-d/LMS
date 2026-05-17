<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

// Stats for card management
$totalReaders = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER'")->fetchColumn();
$activeCards = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER' AND card_status = 'ACTIVE'")->fetchColumn();
$expiringCards = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER' AND card_status = 'ACTIVE' AND card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$lockedCards = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER' AND card_status = 'LOCKED'")->fetchColumn();

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
<?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
<title>Quản lý Thẻ Thư Viện - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">

<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>

<div class="ml-[280px]">

    <main class="pt-32 p-stack-lg min-h-[calc(100vh-80px)]">
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-gutter mb-stack-lg">
            <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
                <p class="text-label-md text-on-surface-variant mb-1">Tổng độc giả</p>
                <h3 class="text-headline-lg font-bold text-on-surface"><?= number_format($totalReaders) ?></h3>
            </div>
            <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
                <p class="text-label-md text-on-surface-variant mb-1">Thẻ hoạt động</p>
                <h3 class="text-headline-lg font-bold text-emerald-600"><?= number_format($activeCards) ?></h3>
            </div>
            <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
                <p class="text-label-md text-on-surface-variant mb-1">Sắp hết hạn (7 ngày)</p>
                <h3 class="text-headline-lg font-bold text-amber-600"><?= number_format($expiringCards) ?></h3>
            </div>
            <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-label-md text-on-surface-variant mb-1">Thẻ đang bị khóa</p>
                    <h3 class="text-headline-lg font-bold text-error"><?= number_format($lockedCards) ?></h3>
                </div>
                <button onclick="CardManager.runExpiryReminder(event)" class="mt-4 flex items-center justify-center gap-2 px-4 py-2 bg-primary/5 text-primary rounded-lg font-label-md text-label-md hover:bg-primary/10 transition-all">
                    <span class="material-symbols-outlined text-[18px]">forward_to_inbox</span>
                    Gửi nhắc nhở (3 ngày)
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">
            <!-- Left: Search & Detail -->
            <div class="lg:col-span-1 bg-white p-6 rounded-xl shadow-sm border border-surface-container-highest">
                <h3 class="font-headline-md text-headline-md text-on-surface mb-6">Tra cứu & Thực hiện nghiệp vụ</h3>
                <div class="relative mb-6">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant">person_search</span>
                    <input id="readerSearchInput" autocomplete="off" class="w-full pl-10 pr-4 py-2.5 bg-surface-container-low border border-outline-variant rounded-xl font-body-md text-body-md focus:ring-2 focus:ring-primary/20 placeholder:text-outline transition-all" placeholder="Tên hoặc mã thẻ độc giả..." type="text"/>
                    <div id="searchResults" class="absolute left-0 right-0 top-full mt-2 bg-white border border-outline-variant rounded-xl shadow-xl z-[60] hidden overflow-hidden"></div>
                </div>
                
                <div id="readerDetailContainer" class="hidden animate-in fade-in slide-in-from-bottom-4 duration-300">
                    <div class="flex flex-col items-center text-center p-4 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 mb-6">
                        <img id="readerAvatar" src="" class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-md mb-3"/>
                        <h4 id="readerName" class="font-headline-sm text-headline-sm text-on-surface mb-1 font-bold"></h4>
                        <span id="readerCode" class="font-label-md text-label-md text-primary font-bold px-4 py-1.5 bg-primary/10 rounded-full mb-2"></span>
                        <p id="readerEmail" class="text-sm text-on-surface-variant"></p>
                    </div>
                    
                    <div class="space-y-4 mb-8 bg-surface-container-low p-4 rounded-xl">
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant text-sm">Trạng thái thẻ:</span>
                            <span id="cardStatusBadge" class="px-2.5 py-0.5 rounded-full font-label-sm text-label-sm font-bold"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant text-sm">Ngày cấp thẻ:</span>
                            <span id="issuedDate" class="text-on-surface text-sm font-bold"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant text-sm">Ngày hết hạn:</span>
                            <span id="expiryDate" class="text-on-surface text-sm font-bold"></span>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="CardManager.cardAction('RENEW')" class="flex flex-col items-center justify-center gap-1 py-4 bg-primary/10 text-primary rounded-xl font-label-md text-label-md hover:bg-primary/20 transition-all group">
                            <span class="material-symbols-outlined text-[24px] group-hover:scale-110 transition-transform">event_repeat</span>
                            <span>Gia hạn thẻ</span>
                        </button>
                        <button id="lockUnlockBtn" onclick="CardManager.toggleLock()" class="flex flex-col items-center justify-center gap-1 py-4 bg-surface-container-high text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-highest transition-all group">
                            <span class="material-symbols-outlined text-[24px] group-hover:scale-110 transition-transform" id="lockIcon">lock</span>
                            <span id="lockText">Khóa thẻ</span>
                        </button>
                        <button onclick="CardManager.cardAction('ISSUE')" class="flex flex-col items-center justify-center gap-1 py-4 bg-secondary-container text-on-secondary-container rounded-xl font-label-md text-label-md hover:brightness-95 transition-all group">
                            <span class="material-symbols-outlined text-[24px] group-hover:scale-110 transition-transform">assignment_ind</span>
                            <span>Cấp mới/lại</span>
                        </button>
                        <button onclick="CardManager.cardAction('CANCEL')" class="flex flex-col items-center justify-center gap-1 py-4 bg-error/10 text-error rounded-xl font-label-md text-label-md hover:bg-error/20 transition-all group">
                            <span class="material-symbols-outlined text-[24px] group-hover:scale-110 transition-transform">cancel</span>
                            <span>Hủy thẻ</span>
                        </button>
                    </div>
                </div>
                
                <div id="noReaderSelected" class="flex flex-col items-center justify-center py-20 text-on-surface-variant opacity-40">
                    <span class="material-symbols-outlined text-8xl mb-4">badge</span>
                    <p class="text-lg font-medium">Tìm kiếm độc giả để bắt đầu</p>
                </div>
            </div>
            
            <!-- Right: Tabs for List & History -->
            <div class="lg:col-span-2 flex flex-col gap-gutter">
                <div class="bg-white rounded-xl shadow-sm border border-surface-container-highest overflow-hidden flex flex-col h-full">
                    <div class="flex items-center justify-between border-b border-surface-container-highest px-6 py-2 bg-surface-container-lowest">
                        <div class="flex gap-4">
                            <button onclick="switchTab('list')" id="tabBtnList" class="px-4 py-3 font-label-md text-label-md border-b-2 border-primary text-primary transition-all">
                                Danh sách thẻ thư viện
                            </button>
                            <button onclick="switchTab('history')" id="tabBtnHistory" class="px-4 py-3 font-label-md text-label-md border-b-2 border-transparent text-on-surface-variant hover:text-on-surface transition-all">
                                Lịch sử mượn - trả
                            </button>
                        </div>
                        <div id="listSearchWrapper" class="flex items-center gap-2">
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
                                <input id="cardListSearch" oninput="debouncedFetchCards()" type="text" placeholder="Tìm nhanh trong danh sách..." class="pl-10 pr-3 py-1.5 bg-surface-container-low border border-outline-variant rounded-lg text-xs focus:ring-1 focus:ring-primary/30 outline-none w-52"/>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card List Tab Content -->
                    <div id="tabContentList" class="p-0 flex flex-col flex-grow">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-surface-container-low border-b border-surface-container-highest">
                                    <tr>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Độc giả</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Mã thẻ</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Hạn dùng</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Trạng thái</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="cardListBody" class="divide-y divide-surface-container-highest">
                                    <!-- Dynamic rows -->
                                </tbody>
                            </table>
                        </div>
                        <div id="cardPagination" class="p-4 border-t border-surface-container-highest flex justify-between items-center bg-surface-container-lowest mt-auto">
                            <!-- Pagination -->
                        </div>
                    </div>

                    <!-- History Tab Content -->
                    <div id="tabContentHistory" class="hidden p-0 flex flex-col flex-grow">
                        <div class="p-6 bg-primary/5 border-b border-primary/10">
                            <h4 id="readerHistoryLabel" class="font-label-lg text-label-lg text-primary font-bold">Lịch sử mượn - trả chi tiết</h4>
                        </div>
                        <div class="overflow-x-auto min-h-[400px]">
                            <table class="w-full text-left">
                                <thead class="bg-surface-container-low border-b border-surface-container-highest">
                                    <tr>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Ngày mượn</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Tựa sách / Mã barcode</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Hạn trả</th>
                                        <th class="px-4 py-4 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody id="historyBody" class="divide-y divide-surface-container-highest">
                                    <tr>
                                        <td colspan="4" class="px-4 py-20 text-center text-on-surface-variant opacity-50 italic">Chọn một độc giả để xem toàn bộ lịch sử giao dịch tại đây</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
    <!-- External Scripts -->
    <script src="../../assets/js/utils.js"></script>
    <script src="../../assets/js/admin-cards.js"></script>
</body>
</html>
