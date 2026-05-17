<?php
// reader/history.php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$userId = getCurrentUserId();
$userName = getCurrentUserFullName();

// Xử lý Trả sách (Nếu được phép trả online)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'return_book') {
    $detailId = (int)($_POST['detail_id'] ?? 0);
    if ($detailId > 0) {
        try {
            $pdo->beginTransaction();
            // Kiểm tra xem cuốn sách này có đúng là của user này đang mượn không
            $stmtCheck = $pdo->prepare("
                SELECT d.*, t.reader_id 
                FROM borrow_transaction_details d
                JOIN borrow_transactions t ON d.transaction_id = t.id
                WHERE d.id = ? AND t.reader_id = ? AND d.status = 'BORROWING'
                FOR UPDATE
            ");
            $stmtCheck->execute([$detailId, $userId]);
            $detail = $stmtCheck->fetch();

            if ($detail) {
                // 1. Cập nhật trạng thái chi tiết thành RETURNED
                $pdo->prepare("UPDATE borrow_transaction_details SET status = 'RETURNED', return_date = NOW() WHERE id = ?")
                    ->execute([$detailId]);

                // 2. Cập nhật trạng thái bản sao sách thành AVAILABLE
                $pdo->prepare("UPDATE book_copies SET status = 'AVAILABLE' WHERE id = ?")
                    ->execute([$detail['book_copy_id']]);

                // 3. Cập nhật trạng thái phiếu mượn (nếu tất cả đã trả)
                $stmtRemaining = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details WHERE transaction_id = ? AND status = 'BORROWING'");
                $stmtRemaining->execute([$detail['transaction_id']]);
                $remaining = $stmtRemaining->fetchColumn();

                $newStatus = ($remaining == 0) ? 'RETURNED' : 'PARTIAL_RETURNED';
                $pdo->prepare("UPDATE borrow_transactions SET status = ? WHERE id = ?")
                    ->execute([$newStatus, $detail['transaction_id']]);

                // --- Thông báo cho người đăng ký ---
                $stmtBookId = $pdo->prepare("SELECT book_id FROM book_copies WHERE id = ?");
                $stmtBookId->execute([$detail['book_copy_id']]);
                $bookId = $stmtBookId->fetchColumn();
                if ($bookId) {
                    notifySubscribers($pdo, $bookId);
                }

                $pdo->commit();
                $_SESSION['flash_success'] = "Đã trả sách thành công!";
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = "Không tìm thấy thông tin sách hoặc bạn không có quyền trả cuốn sách này.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Lỗi hệ thống: " . $e->getMessage();
        }
        header("Location: history.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Lịch Sử Hoạt Động - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .animate-in { animation: animate-in 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        @keyframes animate-in { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-background text-text-main min-h-screen">

<!-- Header Shell -->
<header class="bg-white shadow-header border-b border-border sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-6 md:px-12 py-4 flex justify-between items-center">
        <a href="../index.php" class="flex items-center gap-2 text-primary font-black text-2xl tracking-tight">
            <span class="material-symbols-outlined text-3xl">auto_stories</span>
            Thư Viện
        </a>
        <div class="flex items-center gap-6">
            <span class="text-text-sub font-semibold hidden md:block">Chào, <?php echo htmlspecialchars($userName); ?></span>
            <a href="../index.php" class="px-5 py-2.5 bg-slate-50 text-primary border border-border rounded-xl font-bold hover:bg-white transition-all flex items-center gap-2 shadow-sm text-sm">
                <span class="material-symbols-outlined text-lg">home</span>
                Về trang chủ
            </a>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 md:px-12 py-12">
    <div class="mb-12">
        <h1 class="text-4xl font-black text-text-main mb-3 tracking-tight">Lịch Sử Hoạt Động</h1>
        <p class="text-text-sub text-lg">Quản lý và xem lại tất cả giao dịch, yêu cầu của bạn.</p>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="mb-8 p-5 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl flex items-center gap-4 animate-in shadow-sm">
            <span class="material-symbols-outlined text-emerald-500">check_circle</span>
            <span class="font-bold"><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="mb-8 p-5 bg-red-50 border border-red-100 text-red-700 rounded-2xl flex items-center gap-4 animate-in shadow-sm">
            <span class="material-symbols-outlined text-red-500">error</span>
            <span class="font-bold"><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Tabs Container -->
    <div class="bg-white rounded-card shadow-header border border-border overflow-hidden">
        <div class="flex border-b border-border p-2 bg-slate-50/50">
            <button onclick="switchTab('sales')" id="tab-sales" class="flex-1 py-4 text-center rounded-xl font-black transition-all duration-300 flex items-center justify-center gap-3 bg-gradient-to-tr from-primary to-blue-500 text-white shadow-lg shadow-primary/20">
                <span class="material-symbols-outlined">shopping_bag</span>
                Sách đã mua
            </button>
            <button onclick="switchTab('borrow')" id="tab-borrow" class="flex-1 py-4 text-center rounded-xl font-bold transition-all duration-300 flex items-center justify-center gap-3 text-text-sub hover:bg-white hover:text-primary">
                <span class="material-symbols-outlined">menu_book</span>
                                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50 text-text-sub text-[11px] uppercase tracking-widest font-black border-b border-border">
                                <th class="px-8 py-5">Mã đơn hàng</th>
                                <th class="px-8 py-5">Ngày mua</th>
                                <th class="px-8 py-5">Tổng tiền</th>
                                <th class="px-8 py-5">Trạng thái</th>
                                <th class="px-8 py-5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php
                            $stmtSales = $pdo->prepare("SELECT * FROM sales_transactions WHERE reader_id = ? ORDER BY sale_date DESC");
                            $stmtSales->execute([$userId]);
                            $sales = $stmtSales->fetchAll();

                            if (count($sales) > 0):
                                foreach ($sales as $sale): ?>
                                    <tr class="hover:bg-blue-50/30 transition-colors group border-b border-border">
                                        <td class="px-8 py-6 font-black text-primary">#SALE-<?php echo $sale['id']; ?></td>
                                        <td class="px-8 py-6 text-text-sub font-medium"><?php echo date('d/m/Y H:i', strtotime($sale['sale_date'])); ?></td>
                                        <td class="px-8 py-6 font-black text-emerald-600 text-lg"><?php echo number_format($sale['total_amount']); ?>đ</td>
                                        <td class="px-8 py-6">
                                            <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black uppercase tracking-wider">
                                                Hoàn tất
                                            </span>
                                        </td>
                                        <td class="px-8 py-6 text-right">
                                            <button onclick="toggleDetail('sale-<?php echo $sale['id']; ?>')" class="px-4 py-2 bg-slate-100 text-text-main rounded-xl font-bold hover:bg-primary hover:text-white transition-all inline-flex items-center gap-2 text-xs border border-border">
                                                Xem đơn
                                                <span class="material-symbols-outlined text-sm">expand_more</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr id="detail-sale-<?php echo $sale['id']; ?>" class="hidden bg-slate-50/50">
                                        <td colspan="5" class="px-12 py-8">
                                            <div class="bg-white rounded-2xl border border-border shadow-sm overflow-hidden animate-in">
                                                <table class="w-full text-left">
                                                    <thead>
                                                        <tr class="text-[10px] text-text-sub font-black uppercase tracking-widest bg-slate-50/50 border-b border-border">
                                                            <th class="px-6 py-4">Tên sách</th>
                                                            <th class="px-6 py-4 text-center">Số lượng</th>
                                                            <th class="px-6 py-4 text-right">Đơn giá</th>
                                                            <th class="px-6 py-4 text-right">Thành tiền</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-border/50">
                                                        <?php
                                                        $stmtSD = $pdo->prepare("SELECT sd.*, b.title FROM sales_transaction_details sd JOIN books b ON sd.book_id = b.id WHERE sd.transaction_id = ?");
                                                        $stmtSD->execute([$sale['id']]);
                                                        while ($detail = $stmtSD->fetch()): ?>
                                                            <tr>
                                                                <td class="px-6 py-4 font-bold text-text-main"><?php echo htmlspecialchars($detail['title']); ?></td>
                                                                <td class="px-6 py-4 text-center font-black text-primary"><?php echo $detail['quantity']; ?></td>
                                                                <td class="px-6 py-4 text-right text-text-sub font-medium"><?php echo number_format($detail['unit_price']); ?>đ</td>
                                                                <td class="px-6 py-4 text-right font-black text-primary"><?php echo number_format($detail['subtotal']); ?>đ</td>
                                                            </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach;
                            else: ?>
                                <tr>
                                    <td colspan="5" class="px-8 py-20 text-center text-text-sub opacity-50">
                                        <span class="material-symbols-outlined text-6xl mb-4">shopping_cart_off</span>
                                        <p class="text-lg font-bold">Bạn chưa mua cuốn sách nào.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Borrow Content -->
            <div id="content-borrow" class="hidden animate-in">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50 text-text-sub text-[11px] uppercase tracking-widest font-black border-b border-border">
                                <th class="px-8 py-5">Mã phiếu</th>
                                <th class="px-8 py-5">Ngày mượn</th>
                                <th class="px-8 py-5">Trạng thái</th>
                                <th class="px-8 py-5 text-right">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php
                            $stmtBorrow = $pdo->prepare("SELECT * FROM borrow_transactions WHERE reader_id = ? ORDER BY created_at DESC");
                            $stmtBorrow->execute([$userId]);
                            $transactions = $stmtBorrow->fetchAll();

                            if (count($transactions) > 0):
                                foreach ($transactions as $trans):
                                    $statusClass = "bg-primary text-white";
                                    if ($trans['status'] === 'RETURNED') $statusClass = "bg-emerald-100 text-emerald-700";
                                    if ($trans['status'] === 'OVERDUE') $statusClass = "bg-red-100 text-red-700";
                                    if ($trans['status'] === 'PARTIAL_RETURNED') $statusClass = "bg-amber-100 text-amber-700";
                                    ?>
                                    <tr class="hover:bg-blue-50/30 transition-colors group border-b border-border">
                                        <td class="px-8 py-6 font-black text-primary">#BOR-<?php echo $trans['id']; ?></td>
                                        <td class="px-8 py-6 text-text-sub font-medium"><?php echo formatDateTime($trans['borrow_date']); ?></td>
                                        <td class="px-8 py-6">
                                            <span class="px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider <?php echo $statusClass; ?>">
                                                <?php echo $trans['status']; ?>
                                            </span>
                                        </td>
                                        <td class="px-8 py-6 text-right">
                                            <button onclick="toggleDetail('borrow-<?php echo $trans['id']; ?>')" class="px-4 py-2 bg-slate-100 text-text-main rounded-xl font-bold hover:bg-primary hover:text-white transition-all inline-flex items-center gap-2 text-xs border border-border">
                                                Chi tiết
                                                <span class="material-symbols-outlined text-sm">expand_more</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr id="detail-borrow-<?php echo $trans['id']; ?>" class="hidden bg-slate-50/50">
                                        <td colspan="4" class="px-12 py-8">
                                            <div class="bg-white rounded-2xl border border-border shadow-sm overflow-hidden animate-in">
                                                <table class="w-full text-left">
                                                    <thead>
                                                        <tr class="text-[10px] text-text-sub font-black uppercase tracking-widest bg-slate-50/50 border-b border-border">
                                                            <th class="px-6 py-4">Sách</th>
                                                            <th class="px-6 py-4">Mã vạch</th>
                                                            <th class="px-6 py-4">Hạn trả</th>
                                                            <th class="px-6 py-4">Trạng thái</th>
                                                            <th class="px-6 py-4 text-right">Thao tác</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-border/50">
                                                        <?php
                                                        $stmtBD = $pdo->prepare("SELECT d.*, c.barcode, b.title FROM borrow_transaction_details d JOIN book_copies c ON d.book_copy_id = c.id JOIN books b ON c.book_id = b.id WHERE d.transaction_id = ?");
                                                        $stmtBD->execute([$trans['id']]);
                                                        while ($detail = $stmtBD->fetch()):
                                                            $dStatusColor = "text-primary";
                                                            if ($detail['status'] === 'RETURNED') $dStatusColor = "text-emerald-600";
                                                            if ($detail['status'] === 'LOST') $dStatusColor = "text-red-600";
                                                            ?>
                                                            <tr>
                                                                <td class="px-6 py-4 font-bold text-text-main"><?php echo htmlspecialchars($detail['title']); ?></td>
                                                                <td class="px-6 py-4 text-[11px] font-mono text-text-sub"><?php echo htmlspecialchars($detail['barcode']); ?></td>
                                                                <td class="px-6 py-4 text-xs font-bold text-text-sub"><?php echo formatDateTime($detail['due_date']); ?></td>
                                                                <td class="px-6 py-4 font-black text-[11px] uppercase tracking-wide <?php echo $dStatusColor; ?>"><?php echo $detail['status']; ?></td>
                                                                <td class="px-6 py-4 text-right">
                                                                    <?php if ($detail['status'] === 'BORROWING'): ?>
                                                                        <div class="flex items-center justify-end gap-2">
                                                                            <form method="POST" class="inline" onsubmit="return confirm('Xác nhận trả sách này?')">
                                                                                <input type="hidden" name="action" value="return_book">
                                                                                <input type="hidden" name="detail_id" value="<?php echo $detail['id']; ?>">
                                                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black hover:bg-emerald-700 transition-all shadow-md shadow-emerald-500/20 uppercase">
                                                                                    Trả sách
                                                                                </button>
                                                                            </form>
                                                                            <button onclick="requestExtension(<?php echo $detail['id']; ?>, '<?php echo addslashes($detail['title']); ?>')" class="px-3 py-1.5 bg-amber-500 text-white rounded-lg text-[10px] font-black hover:bg-amber-600 transition-all shadow-md shadow-amber-500/20 uppercase">
                                                                                Gia hạn
                                                                            </button>
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <span class="text-[10px] text-text-sub/40 font-bold uppercase">Hoàn tất</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach;
                            else: ?>
                                <tr>
                                    <td colspan="4" class="px-8 py-20 text-center text-text-sub opacity-50">
                                        <span class="material-symbols-outlined text-6xl mb-4">book_off</span>
                                        <p class="text-lg font-bold">Bạn chưa mượn cuốn sách nào.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
    <script src="../assets/js/history.js"></script>
    <script>
        function requestExtension(detailId, title) {
            const reason = prompt(`Lý do bạn muốn gia hạn cuốn sách "${title}":`, "Tôi cần thêm thời gian để đọc xong.");
            if (reason === null) return; // User cancelled

            const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '..') + '/api/api_extend.php';
            $.post(url, {
                detail_id: detailId,
                reason: reason
            })
            .done(function(data) {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            })
            .fail(function() {
                alert('Đã có lỗi xảy ra khi gửi yêu cầu gia hạn.');
            });
        }
    </script>
</body>
</html>
