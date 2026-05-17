<?php
// admin/index.php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../config/database.php';
cleanupExpiredReservations($pdo);

// Lấy thống kê
try {
    // 1. Tổng số sách (Thực tế trong kho)
    $stmt1 = $pdo->query("SELECT COUNT(*) as total FROM book_copies");
    $totalBooks = $stmt1->fetch()['total'] ?? 0;

    // 2. Mượn trong ngày
    $stmt2 = $pdo->query("SELECT COUNT(*) as today_borrows FROM borrow_transactions WHERE DATE(borrow_date) = CURDATE()");
    $todayBorrows = $stmt2->fetch()['today_borrows'] ?? 0;

    // 3. Quá hạn
    $stmt3 = $pdo->query("SELECT COUNT(*) as overdue FROM borrow_transaction_details WHERE status = 'BORROWING' AND due_date < NOW()");
    $overdueBooks = $stmt3->fetch()['overdue'] ?? 0;

    // 4. Thành viên mới (Tháng này)
    $stmt4 = $pdo->query("SELECT COUNT(*) as new_members FROM users WHERE role = 'READER' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $newMembers = $stmt4->fetch()['new_members'] ?? 0;

    $revenue = $pdo->query("SELECT SUM(total_amount) FROM sales_transactions")->fetchColumn() ?: 0;
    $booksSold = $pdo->query("SELECT SUM(quantity) FROM sales_transaction_details")->fetchColumn() ?: 0;

    // 5.1 Đặt chỗ chờ duyệt
    $pendingReservations = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'PENDING'")->fetchColumn() ?: 0;

    // 6. Hoạt động gần đây (5 giao dịch mới nhất)
    $stmt5 = $pdo->query("
        SELECT t.borrow_date, t.status as trans_status, u.full_name as reader_name, b.title as book_title, d.status as detail_status
        FROM borrow_transactions t
        JOIN users u ON t.reader_id = u.id
        JOIN borrow_transaction_details d ON d.transaction_id = t.id
        JOIN book_copies c ON d.book_copy_id = c.id
        JOIN books b ON c.book_id = b.id
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $recentActivities = $stmt5->fetchAll();

    // Extra stats
    $totalReaders = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER'")->fetchColumn();
    $availableBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status = 'AVAILABLE'")->fetchColumn();
    $borrowedBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status = 'BORROWED'")->fetchColumn();
    $reservedBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status = 'RESERVED'")->fetchColumn();
    $returnedThisMonth = $pdo->query("SELECT COUNT(*) FROM borrow_transactions WHERE status = 'RETURNED' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
    
    // Top 5 most borrowed books
    $topBooks = $pdo->query("
        SELECT b.title, COUNT(d.id) as borrow_count
        FROM borrow_transaction_details d
        JOIN book_copies bc ON d.book_copy_id = bc.id
        JOIN books b ON bc.book_id = b.id
        GROUP BY b.id ORDER BY borrow_count DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // 7. Xu hướng mượn sách (7 ngày qua)
    $stmt6 = $pdo->query("
        SELECT DATE(borrow_date) as borrow_day, COUNT(*) as borrow_count 
        FROM borrow_transactions 
        WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(borrow_day)
        ORDER BY DATE(borrow_day) ASC
    ");
    $trendDataRaw = $stmt6->fetchAll(PDO::FETCH_ASSOC);
    
    // Chuẩn bị mảng 7 ngày gần nhất
    $trendData = [];
    $maxBorrow = 0;
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayOfWeek = date('N', strtotime($date)); // 1 (Mon) - 7 (Sun)
        
        $mapDays = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
        $label = $mapDays[$dayOfWeek];
        
        $count = 0;
        foreach ($trendDataRaw as $row) {
            if ($row['borrow_day'] === $date) {
                $count = (int)$row['borrow_count'];
                break;
            }
        }
        
        if ($count > $maxBorrow) {
            $maxBorrow = $count;
        }
        
        $trendData[] = [
            'date' => $date,
            'label' => $label,
            'count' => $count
        ];
    }
    
} catch (\PDOException $e) {
    die("Lỗi truy vấn: " . $e->getMessage());
}

$baseUrl = getBaseUrl();
$currentUserName = getCurrentUserFullName();
$currentUserRole = getCurrentUserRole();
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
<?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
<title>Dashboard - Thư Viện Admin</title>
</head>

<body class="bg-background text-text-main min-h-screen">

<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/includes/sidebar.php';
include_once __DIR__ . '/includes/topbar.php';
?>

<!-- Main Content Area -->
<main class="ml-[280px] pt-24 p-8 md:p-12 transition-all duration-300">
    <!-- Statistics Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
        <!-- Revenue Card -->
        <div class="bg-white p-8 rounded-card shadow-header border border-border group hover:shadow-card-hover transition-all duration-500 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-50 rounded-full -mr-16 -mt-16 group-hover:scale-110 transition-transform duration-700"></div>
            <div class="relative z-10">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-2xl">payments</span>
                </div>
                <p class="text-[10px] font-black text-text-sub uppercase tracking-widest mb-1">Doanh thu tổng</p>
                <h2 class="text-3xl font-black text-text-main tracking-tight"><?php echo number_format($revenue); ?>đ</h2>
                <div class="mt-4 flex items-center gap-2 text-emerald-600">
                    <span class="material-symbols-outlined text-sm">trending_up</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Bán sách online</span>
                </div>
            </div>
        </div>

        <!-- Books Sold Card -->
        <div class="bg-white p-8 rounded-card shadow-header border border-border group hover:shadow-card-hover transition-all duration-500 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-blue-50 rounded-full -mr-16 -mt-16 group-hover:scale-110 transition-transform duration-700"></div>
            <div class="relative z-10">
                <div class="w-12 h-12 bg-blue-100 text-primary rounded-xl flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-2xl">shopping_cart</span>
                </div>
                <p class="text-[10px] font-black text-text-sub uppercase tracking-widest mb-1">Sách đã bán</p>
                <h2 class="text-3xl font-black text-text-main tracking-tight"><?php echo number_format($booksSold); ?></h2>
                <div class="mt-4 flex items-center gap-2 text-primary">
                    <span class="material-symbols-outlined text-sm">auto_stories</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Quyển sách đã bán</span>
                </div>
            </div>
        </div>

        <!-- Today's Borrows Card -->
        <div class="bg-white p-8 rounded-card shadow-header border border-border group hover:shadow-card-hover transition-all duration-500 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-amber-50 rounded-full -mr-16 -mt-16 group-hover:scale-110 transition-transform duration-700"></div>
            <div class="relative z-10">
                <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-2xl">swap_horiz</span>
                </div>
                <p class="text-[10px] font-black text-text-sub uppercase tracking-widest mb-1">Mượn trong ngày</p>
                <h2 class="text-3xl font-black text-text-main tracking-tight"><?php echo number_format($todayBorrows); ?></h2>
                <div class="mt-4 flex items-center gap-2 text-amber-600">
                    <span class="material-symbols-outlined text-sm">schedule</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Giao dịch hôm nay</span>
                </div>
            </div>
        </div>

        <!-- Overdue Books Card -->
        <div class="bg-white p-8 rounded-card shadow-header border border-border group hover:shadow-card-hover transition-all duration-500 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-red-50 rounded-full -mr-16 -mt-16 group-hover:scale-110 transition-transform duration-700"></div>
            <div class="relative z-10">
                <div class="w-12 h-12 bg-red-100 text-red-600 rounded-xl flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-2xl">report_problem</span>
                </div>
                <p class="text-[10px] font-black text-text-sub uppercase tracking-widest mb-1">Sách quá hạn</p>
                <h2 class="text-3xl font-black text-red-600 tracking-tight"><?php echo number_format($overdueBooks); ?></h2>
                <div class="mt-4 flex items-center gap-2 text-red-600">
                    <span class="material-symbols-outlined text-sm">priority_high</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Cần xử lý gấp</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Stats & Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Left: Activity Chart Placeholder -->
        <div class="lg:col-span-2 bg-white p-10 rounded-card shadow-header border border-border">
            <div class="flex items-center justify-between mb-10">
                <div>
                    <h3 class="text-xl font-black text-text-main tracking-tight">Xu Hướng Hoạt Động</h3>
                    <p class="text-text-sub text-xs font-bold uppercase tracking-widest mt-1">7 ngày gần nhất</p>
                </div>
                <div class="px-4 py-2 bg-slate-50 border border-border rounded-xl text-[10px] font-black text-text-sub uppercase tracking-widest">Tần suất mượn</div>
            </div>
            
            <div class="h-[300px] flex items-end justify-between px-4 gap-6">
                <?php foreach ($trendData as $data): 
                    $height = $maxBorrow > 0 ? ($data['count'] / $maxBorrow) * 100 : 0;
                    $height = max(8, $height);
                ?>
                <div class="flex-1 flex flex-col items-center justify-end gap-4 group relative h-full">
                    <div class="absolute top-0 opacity-0 group-hover:opacity-100 transition-all bg-text-main text-white px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest pointer-events-none shadow-xl transform -translate-y-2 group-hover:translate-y-0 z-10">
                        <?= $data['count'] ?> lượt
                    </div>
                    <div class="w-full bg-slate-50 rounded-2xl group-hover:bg-blue-50 transition-all cursor-pointer relative overflow-hidden mt-auto" style="height: <?= $height ?>%">
                        <div class="absolute bottom-0 left-0 w-full bg-primary/20 transition-all duration-700 h-full"></div>
                        <div class="absolute bottom-0 left-0 w-full bg-primary transition-all duration-1000" style="height: 100%"></div>
                    </div>
                    <span class="text-[10px] font-black text-text-sub uppercase tracking-widest group-hover:text-primary transition-colors"><?= $data['label'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right: Top Borrowed -->
        <div class="bg-white p-10 rounded-card shadow-header border border-border">
            <h3 class="text-xl font-black text-text-main tracking-tight mb-8">Sách Mượn Nhiều</h3>
            <div class="space-y-6">
                <?php foreach ($topBooks as $i => $book): ?>
                <div class="flex items-center gap-4 group cursor-pointer">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 text-text-sub flex items-center justify-center font-black text-xs transition-all group-hover:bg-primary group-hover:text-white group-hover:shadow-lg group-hover:shadow-primary/20">
                        0<?= $i + 1 ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-black text-text-main truncate group-hover:text-primary transition-colors"><?= htmlspecialchars($book['title']) ?></p>
                        <p class="text-[10px] font-black text-text-sub uppercase tracking-widest"><?= number_format($book['borrow_count']) ?> lượt mượn</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="reports/index.php" class="mt-10 w-full py-4 border border-border text-text-sub font-black text-[10px] uppercase tracking-widest rounded-xl hover:bg-slate-50 hover:text-primary transition-all flex items-center justify-center gap-2">
                Xem chi tiết báo cáo
                <span class="material-symbols-outlined text-sm">arrow_forward</span>
            </a>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="bg-white rounded-card shadow-header border border-border overflow-hidden">
        <div class="p-8 md:p-10 border-b border-slate-50 flex justify-between items-center">
            <h3 class="text-2xl font-black text-text-main tracking-tight">Giao Dịch Gần Đây</h3>
            <a href="transactions/index.php" class="px-6 py-2.5 bg-slate-50 border border-border text-text-sub font-black text-[10px] uppercase tracking-widest rounded-xl hover:bg-primary hover:text-white transition-all shadow-sm">Xem tất cả</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 text-text-sub font-black text-[10px] uppercase tracking-widest">
                        <th class="px-10 py-5">Thời gian</th>
                        <th class="px-10 py-5">Độc giả</th>
                        <th class="px-10 py-5">Tên sách</th>
                        <th class="px-10 py-5 text-right">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php foreach ($recentActivities as $act): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-10 py-6 text-sm font-bold text-text-sub"><?php echo date('d/m/Y H:i', strtotime($act['borrow_date'])); ?></td>
                        <td class="px-10 py-6">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-text-sub">
                                    <span class="material-symbols-outlined text-sm">person</span>
                                </div>
                                <span class="font-black text-text-main text-sm"><?php echo htmlspecialchars($act['reader_name']); ?></span>
                            </div>
                        </td>
                        <td class="px-10 py-6 text-sm font-bold text-text-main max-w-xs truncate"><?php echo htmlspecialchars($act['book_title']); ?></td>
                        <td class="px-10 py-6 text-right">
                            <?php if ($act['detail_status'] === 'BORROWING'): ?>
                                <span class="px-4 py-1.5 rounded-lg bg-blue-50 text-primary text-[9px] font-black uppercase tracking-widest border border-blue-100">Đang mượn</span>
                            <?php elseif ($act['detail_status'] === 'RETURNED'): ?>
                                <span class="px-4 py-1.5 rounded-lg bg-emerald-50 text-emerald-600 text-[9px] font-black uppercase tracking-widest border border-emerald-100">Đã trả</span>
                            <?php else: ?>
                                <span class="px-4 py-1.5 rounded-lg bg-slate-100 text-text-sub text-[9px] font-black uppercase tracking-widest"><?php echo $act['detail_status']; ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

</body>
</html>
