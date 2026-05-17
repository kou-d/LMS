<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header("Location: index.php");
    exit;
}

// 1. Fetch User Info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'READER'");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Không tìm thấy thông tin độc giả.");
}

// 2. Stats for this reader
$borrowingCount = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details d JOIN borrow_transactions t ON d.transaction_id = t.id WHERE t.reader_id = ? AND d.status = 'BORROWING'");
$borrowingCount->execute([$id]);
$borrowingCount = $borrowingCount->fetchColumn();

$returnedCount = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details d JOIN borrow_transactions t ON d.transaction_id = t.id WHERE t.reader_id = ? AND d.status = 'RETURNED'");
$returnedCount->execute([$id]);
$returnedCount = $returnedCount->fetchColumn();

$overdueCount = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details d JOIN borrow_transactions t ON d.transaction_id = t.id WHERE t.reader_id = ? AND d.status = 'BORROWING' AND d.due_date < NOW()");
$overdueCount->execute([$id]);
$overdueCount = $overdueCount->fetchColumn();

// 3. Borrowing History
$stmt = $pdo->prepare("
    SELECT t.id as trans_id, t.borrow_date, d.due_date, d.return_date, d.status, b.title, c.barcode
    FROM borrow_transactions t
    JOIN borrow_transaction_details d ON t.id = d.transaction_id
    JOIN book_copies c ON d.book_copy_id = c.id
    JOIN books b ON c.book_id = b.id
    WHERE t.reader_id = ?
    ORDER BY t.borrow_date DESC
");
$stmt->execute([$id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
    <title>Hồ sơ độc giả: <?= htmlspecialchars($user['full_name']) ?> - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">
    <?php 
    include_once __DIR__ . '/../includes/sidebar.php';
    include_once __DIR__ . '/../includes/topbar.php';
    ?>
    <main class="ml-[280px] pt-32 p-container-padding">
        <!-- Breadcrumb & Actions -->
        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-2 text-sm text-on-surface-variant">
                <a href="index.php" class="hover:text-primary">Độc giả</a>
                <span class="material-symbols-outlined text-sm">chevron_right</span>
                <span class="font-bold text-on-surface">Chi tiết hồ sơ</span>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="history.back()" class="flex items-center gap-2 px-4 py-2 border border-outline-variant rounded-lg font-label-md text-label-md hover:bg-surface-container-low transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                    Quay lại
                </button>
                <a href="cards.php?q=<?= urlencode($user['reader_code']) ?>" class="flex items-center gap-2 px-4 py-2 bg-primary text-on-primary rounded-lg font-label-md text-label-md hover:brightness-110 shadow-sm transition-all">
                    <span class="material-symbols-outlined text-[20px]">credit_card</span>
                    Quản lý thẻ
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: User Card -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-2xl border border-outline-variant shadow-sm overflow-hidden">
                    <div class="h-24 bg-primary relative">
                        <div class="absolute -bottom-12 left-6">
                            <?php $avatar = !empty($user['avatar']) ? "../../assets/img/uploads/" . htmlspecialchars($user['avatar']) : "https://ui-avatars.com/api/?name=" . urlencode($user['full_name']) . "&size=128&background=random"; ?>
                            <img src="<?= $avatar ?>" class="w-24 h-24 rounded-2xl border-4 border-white shadow-md object-cover bg-white" alt="Avatar">
                        </div>
                    </div>
                    <div class="pt-16 p-6">
                        <h2 class="font-headline-md text-headline-md text-on-surface"><?= htmlspecialchars($user['full_name']) ?></h2>
                        <p class="text-on-surface-variant text-sm mt-1"><?= htmlspecialchars($user['email']) ?></p>
                        
                        <div class="mt-6 space-y-4">
                            <div class="flex items-center justify-between p-3 bg-surface-container-lowest border border-outline-variant/30 rounded-xl">
                                <span class="text-xs text-on-surface-variant">Mã độc giả</span>
                                <span class="font-bold text-sm"><?= htmlspecialchars($user['reader_code'] ?? 'N/A') ?></span>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-surface-container-lowest border border-outline-variant/30 rounded-xl">
                                <span class="text-xs text-on-surface-variant">Trạng thái thẻ</span>
                                <?php 
                                $statusClass = $user['card_status'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-error-container text-on-error-container';
                                $statusText = $user['card_status'] === 'ACTIVE' ? 'Hoạt động' : 'Bị khóa';
                                ?>
                                <span class="px-2.5 py-0.5 rounded-full <?= $statusClass ?> font-label-sm text-[11px] font-bold"><?= $statusText ?></span>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-surface-container-lowest border border-outline-variant/30 rounded-xl">
                                <span class="text-xs text-on-surface-variant">Số điện thoại</span>
                                <span class="text-sm font-medium"><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Small stats -->
                <div class="grid grid-cols-1 gap-4">
                    <div class="bg-emerald-50 p-4 rounded-2xl border border-emerald-100 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Đang mượn</p>
                            <h3 class="text-2xl font-black text-emerald-800 mt-1"><?= $borrowingCount ?></h3>
                        </div>
                        <span class="material-symbols-outlined text-emerald-300 text-4xl">book</span>
                    </div>
                    <div class="bg-error-container/20 p-4 rounded-2xl border border-error/10 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-error font-bold uppercase tracking-wider">Quá hạn</p>
                            <h3 class="text-2xl font-black text-error mt-1"><?= $overdueCount ?></h3>
                        </div>
                        <span class="material-symbols-outlined text-error/30 text-4xl">history_toggle_off</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: History -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl border border-outline-variant shadow-sm overflow-hidden flex flex-col h-full">
                    <div class="px-6 py-5 border-b border-outline-variant flex items-center justify-between bg-surface-container-low">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-2">
                            <span class="material-symbols-outlined">history</span>
                            Lịch sử Mượn & Trả
                        </h3>
                    </div>
                    <div class="flex-1 overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low/50 text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider">
                                    <th class="px-6 py-4">Sách / Barcode</th>
                                    <th class="px-6 py-4">Ngày mượn</th>
                                    <th class="px-6 py-4">Hạn trả</th>
                                    <th class="px-6 py-4">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30">
                                <?php foreach ($history as $h): 
                                    $hStatusClass = 'bg-gray-100 text-gray-800';
                                    $hStatusText = $h['status'];
                                    if ($h['status'] === 'BORROWING') {
                                        $hStatusClass = strtotime($h['due_date']) < time() ? 'bg-error-container text-error' : 'bg-primary/10 text-primary';
                                        $hStatusText = strtotime($h['due_date']) < time() ? 'Quá hạn' : 'Đang mượn';
                                    } elseif ($h['status'] === 'RETURNED') {
                                        $hStatusClass = 'bg-emerald-100 text-emerald-700';
                                        $hStatusText = 'Đã trả';
                                    }
                                ?>
                                <tr class="hover:bg-surface-container-low/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($h['title']) ?></p>
                                        <p class="text-[11px] text-outline font-mono">BC: <?= htmlspecialchars($h['barcode']) ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-sm"><?= date('d/m/Y', strtotime($h['borrow_date'])) ?></td>
                                    <td class="px-6 py-4 text-sm font-medium <?= (strtotime($h['due_date']) < time() && $h['status'] === 'BORROWING') ? 'text-error' : '' ?>">
                                        <?= date('d/m/Y', strtotime($h['due_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-0.5 rounded-full <?= $hStatusClass ?> text-[10px] font-black uppercase tracking-wider">
                                            <?= $hStatusText ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-on-surface-variant italic">
                                        <div class="flex flex-col items-center gap-2 opacity-40">
                                            <span class="material-symbols-outlined text-5xl">folder_off</span>
                                            <p>Chưa có lịch sử giao dịch nào.</p>
                                        </div>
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
</body>
</html>
