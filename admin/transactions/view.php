<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    // 1. Get Transaction main info
    $stmt = $pdo->prepare("
        SELECT t.*, 
               u.full_name as reader_name, u.reader_code, u.email as reader_email, u.phone as reader_phone,
               s.full_name as staff_name
        FROM borrow_transactions t
        JOIN users u ON t.reader_id = u.id
        LEFT JOIN users s ON t.borrowed_by = s.id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        $_SESSION['flash_error'] = "Không tìm thấy giao dịch này.";
        header("Location: index.php");
        exit;
    }

    // 2. Get Transaction details (books)
    $stmtDetails = $pdo->prepare("
        SELECT d.*, b.title, b.book_code, b.cover_image, bc.barcode
        FROM borrow_transaction_details d
        JOIN book_copies bc ON d.book_copy_id = bc.id
        JOIN books b ON bc.book_id = b.id
        WHERE d.transaction_id = ?
    ");
    $stmtDetails->execute([$id]);
    $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi hệ thống: " . $e->getMessage());
}

// Map status to badges
$statusMap = [
    'BORROWING' => ['label' => 'Đang mượn', 'class' => 'bg-primary/10 text-primary border-primary/20'],
    'PARTIAL_RETURNED' => ['label' => 'Trả một phần', 'class' => 'bg-amber-100 text-amber-700 border-amber-200'],
    'RETURNED' => ['label' => 'Đã trả đủ', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
    'OVERDUE' => ['label' => 'Quá hạn', 'class' => 'bg-error-container text-on-error-container border-error/20']
];
$st = $statusMap[$transaction['status']] ?? ['label' => $transaction['status'], 'class' => 'bg-surface-container text-on-surface-variant'];

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
    <title>Chi tiết giao dịch #<?= $id ?> - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">

<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>

<main class="ml-[260px] mt-16 p-stack-lg min-h-[calc(100vh-64px)] bg-background">
    <div class="mb-6 flex items-center justify-between">
        <a href="index.php" class="flex items-center gap-2 text-primary hover:underline font-label-md">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span> Quay lại danh sách
        </a>
        <div class="flex gap-3">
            <button onclick="window.print()" class="flex items-center gap-2 px-4 py-2 border border-outline-variant rounded-xl font-label-md hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined text-[20px]">print</span> In phiếu
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Books List -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant overflow-hidden">
                <div class="p-6 border-b border-outline-variant flex justify-between items-center">
                    <h3 class="font-title-md font-bold flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">book_2</span> Danh sách sách mượn
                    </h3>
                    <span class="font-body-sm text-on-surface-variant"><?= count($details) ?> cuốn sách</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-lowest">
                            <tr>
                                <th class="px-6 py-3 font-label-sm text-label-sm text-on-surface-variant uppercase">Sách</th>
                                <th class="px-6 py-3 font-label-sm text-label-sm text-on-surface-variant uppercase">Barcode</th>
                                <th class="px-6 py-3 font-label-sm text-label-sm text-on-surface-variant uppercase">Hạn trả</th>
                                <th class="px-6 py-3 font-label-sm text-label-sm text-on-surface-variant uppercase text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30">
                            <?php foreach ($details as $d): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-14 bg-surface-container rounded overflow-hidden flex-shrink-0">
                                            <?php if ($d['cover_image']): ?>
                                                <img src="<?= htmlspecialchars(strpos($d['cover_image'], 'http') === 0 ? $d['cover_image'] : '../../assets/uploads/'.$d['cover_image']) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center text-on-surface-variant">
                                                    <span class="material-symbols-outlined">menu_book</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-label-md font-bold text-on-surface"><?= htmlspecialchars($d['title']) ?></p>
                                            <p class="text-xs text-on-surface-variant"><?= htmlspecialchars($d['book_code']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-body-md text-on-surface"><?= htmlspecialchars($d['barcode']) ?></td>
                                <td class="px-6 py-4 font-body-md <?= ($d['status'] === 'BORROWING' && strtotime($d['due_date']) < time()) ? 'text-error font-bold' : '' ?>">
                                    <?= date('d/m/Y', strtotime($d['due_date'])) ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if ($d['status'] === 'RETURNED'): ?>
                                        <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold">Đã trả</span>
                                        <p class="text-[10px] text-on-surface-variant mt-1"><?= date('d/m/Y', strtotime($d['return_date'])) ?></p>
                                    <?php elseif ($d['status'] === 'LOST'): ?>
                                        <span class="px-3 py-1 bg-error-container text-on-error-container rounded-full text-xs font-bold">Mất sách</span>
                                    <?php else: ?>
                                        <?php if (strtotime($d['due_date']) < time()): ?>
                                            <span class="px-3 py-1 bg-error/10 text-error rounded-full text-xs font-bold">Quá hạn</span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 bg-primary/10 text-primary rounded-full text-xs font-bold">Đang mượn</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Note/Activity log (Optional) -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <h3 class="font-title-md font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">history</span> Ghi chú & Hoạt động
                </h3>
                <p class="text-sm text-on-surface-variant italic">
                    <?= $transaction['note'] ?: 'Không có ghi chú nào cho giao dịch này.' ?>
                </p>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-6">
            <!-- Status Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <p class="text-xs font-bold text-on-surface-variant uppercase mb-2">Trạng thái giao dịch</p>
                <div class="flex items-center justify-between">
                    <span class="px-4 py-1.5 rounded-full text-sm font-bold border <?= $st['class'] ?>">
                        <?= $st['label'] ?>
                    </span>
                    <p class="text-xs text-on-surface-variant">ID: #<?= $id ?></p>
                </div>
                <hr class="my-4 border-outline-variant/30">
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-on-surface-variant">Ngày mượn:</span>
                        <span class="font-bold"><?= date('d/m/Y H:i', strtotime($transaction['borrow_date'])) ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-on-surface-variant">Cán bộ xử lý:</span>
                        <span class="font-bold text-primary"><?= htmlspecialchars($transaction['staff_name'] ?: 'N/A') ?></span>
                    </div>
                </div>
            </div>

            <!-- Reader Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <h3 class="font-title-md font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_circle</span> Thông tin độc giả
                </h3>
                <div class="flex items-center gap-4 mb-4">
                    <div class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-2xl">
                        <?= strtoupper(substr($transaction['reader_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="font-label-lg font-bold text-on-surface"><?= htmlspecialchars($transaction['reader_name']) ?></p>
                        <p class="text-sm text-on-surface-variant"><?= htmlspecialchars($transaction['reader_code']) ?></p>
                    </div>
                </div>
                <div class="space-y-3 pt-4 border-t border-outline-variant/30">
                    <div class="flex items-center gap-3 text-sm">
                        <span class="material-symbols-outlined text-on-surface-variant text-[20px]">mail</span>
                        <span class="text-on-surface truncate"><?= htmlspecialchars($transaction['reader_email'] ?: 'Chưa cập nhật') ?></span>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="material-symbols-outlined text-on-surface-variant text-[20px]">call</span>
                        <span class="text-on-surface"><?= htmlspecialchars($transaction['reader_phone'] ?: 'Chưa cập nhật') ?></span>
                    </div>
                </div>
                <a href="../users/view.php?id=<?= $transaction['reader_id'] ?>" class="mt-6 w-full py-2 bg-surface-container border border-outline-variant rounded-xl text-center text-sm font-bold hover:bg-surface-container-high transition-colors block">
                    Hồ sơ độc giả
                </a>
            </div>
        </div>
    </div>
</main>

</body>
</html>
