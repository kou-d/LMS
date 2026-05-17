<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

// Stats
$totalReaders = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER'")->fetchColumn();
$activeCards = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER' AND card_status = 'ACTIVE'")->fetchColumn();
$activePercentage = $totalReaders > 0 ? round(($activeCards / $totalReaders) * 100, 1) : 0;
$overdueReaders = $pdo->query("SELECT COUNT(DISTINCT reader_id) FROM borrow_transactions WHERE status = 'OVERDUE'")->fetchColumn();
$expiringCards = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'READER' AND card_status = 'ACTIVE' AND card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();

// Expiring list (Optimized with ID)
$expiringUsers = $pdo->query("
    SELECT id, full_name, DATEDIFF(card_expiry_date, CURDATE()) as days_left
    FROM users
    WHERE role = 'READER' AND card_status = 'ACTIVE'
    AND card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

// Registration trend (6 months)
$regTrend = [];
$maxReg = 0;
for ($i = 5; $i >= 0; $i--) {
    $monthStart = date('Y-m-01', strtotime("-$i months"));
    $monthEnd = date('Y-m-t', strtotime("-$i months"));
    $label = $i === 0 ? 'Hiện tại' : 'Thg ' . date('n', strtotime("-$i months"));
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'READER' AND created_at BETWEEN ? AND ?");
    $cnt->execute([$monthStart, $monthEnd . ' 23:59:59']);
    $val = (int)$cnt->fetchColumn();
    if ($val > $maxReg) $maxReg = $val;
    $regTrend[] = ['label' => $label, 'count' => $val];
}

// List
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['q'] ?? '';

$where = "role = 'READER'";
$params = [];
if ($search) {
    $where .= " AND (full_name LIKE ? OR reader_code LIKE ? OR email LIKE ?)";
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if (!empty($_GET['status'])) {
    $where .= " AND card_status = ?";
    $params[] = $_GET['status'];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$stmt->execute($params);
$filteredTotal = $stmt->fetchColumn();

$query = "SELECT u.*,
        (SELECT COUNT(*) FROM borrow_transactions bt WHERE bt.reader_id = u.id AND bt.status IN ('BORROWING', 'PARTIAL_RETURNED', 'OVERDUE')) as borrowing_count
    FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$readers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPages = ceil($filteredTotal / $limit);
?>
<!DOCTYPE html>

<html class="light" lang="vi"><head>
<?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
<title>Quản lý Độc giả - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">
<!-- SideNavBar -->
<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>
<!-- Main Content Area -->
<div class="ml-[280px]">
<!-- Page Content -->
<main class="pt-32 p-stack-lg min-h-[calc(100vh-80px)]">
<!-- Page Header Section -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-stack-lg">
<div>
<h2 class="font-display text-display text-on-surface mb-1">Quản lý Độc giả</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Quản lý thông tin hồ sơ, thẻ thành viên và lịch sử mượn trả của độc giả trong toàn hệ thống.</p>
</div>
<div class="flex items-center gap-3">
<a href="../reports/index.php#export-section" class="flex items-center gap-2 px-5 py-2.5 border border-outline text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-low transition-colors">
<span class="material-symbols-outlined text-[20px]" data-icon="download">download</span>
                        Trung tâm Xuất báo cáo
                    </a>
<a href="create.php" class="flex items-center gap-2 px-5 py-2.5 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:brightness-110 shadow-sm active:scale-[0.98] transition-all">
<span class="material-symbols-outlined text-[20px]" data-icon="person_add">person_add</span>
                        Thêm Độc giả mới
                    </a>
</div>
</div>
<!-- Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
<div class="bg-white p-6 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant/30">
<div class="flex items-center justify-between mb-4">
<div class="h-10 w-10 rounded-lg bg-primary/10 flex items-center justify-center text-primary">
<span class="material-symbols-outlined" data-icon="group">group</span>
</div>
<span class="font-label-sm text-label-sm text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">+4%</span>
</div>
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Tổng số độc giả</p>
<h3 class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($totalReaders) ?></h3>
</div>
<div class="bg-white p-6 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant/30">
<div class="flex items-center justify-between mb-4">
<div class="h-10 w-10 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-700">
<span class="material-symbols-outlined" data-icon="check_circle">check_circle</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant"><?= $activePercentage ?>%</span>
</div>
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Thẻ đang hoạt động</p>
<h3 class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($activeCards) ?></h3>
</div>
<div class="bg-white p-6 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant/30">
<div class="flex items-center justify-between mb-4">
<div class="h-10 w-10 rounded-lg bg-error-container flex items-center justify-center text-error">
<span class="material-symbols-outlined" data-icon="history_edu">history_edu</span>
</div>
<span class="font-label-sm text-label-sm text-error bg-error/5 px-2 py-0.5 rounded-full">+8</span>
</div>
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Độc giả quá hạn mượn</p>
<h3 class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($overdueReaders) ?></h3>
</div>
<div class="bg-white p-6 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant/30">
<div class="flex items-center justify-between mb-4">
<div class="h-10 w-10 rounded-lg bg-tertiary-fixed flex items-center justify-center text-tertiary">
<span class="material-symbols-outlined" data-icon="notification_important">notification_important</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Cần xử lý</span>
</div>
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Thẻ sắp hết hạn</p>
<h3 class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($expiringCards) ?></h3>
</div>
</div>
<!-- Filters & Data Table Container -->
<div class="bg-white rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant/30 overflow-hidden">
<!-- Filter Bar -->
<div class="p-4 border-b border-outline-variant/50 flex flex-wrap items-center justify-between gap-4">
    <form method="GET" action="index.php" class="flex flex-wrap items-center gap-3 flex-1">
        <div class="relative min-w-[300px] flex-1 max-w-md">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm tên, mã thẻ, email độc giả..." class="w-full pl-10 pr-4 py-2 bg-surface-container-low border border-outline-variant rounded-lg font-body-sm text-body-sm focus:ring-1 focus:ring-primary outline-none transition-all">
        </div>
        <div class="relative min-w-[180px]">
            <select name="status" onchange="this.form.submit()" class="appearance-none w-full pl-4 pr-10 py-2 bg-surface-container-lowest border border-outline-variant rounded-lg font-body-sm text-body-sm focus:ring-1 focus:ring-primary outline-none cursor-pointer">
                <option value="">Tất cả trạng thái</option>
                <option value="ACTIVE" <?= ($_GET['status'] ?? '') === 'ACTIVE' ? 'selected' : '' ?>>Đang hoạt động</option>
                <option value="LOCKED" <?= ($_GET['status'] ?? '') === 'LOCKED' ? 'selected' : '' ?>>Bị khóa</option>
                <option value="EXPIRED" <?= ($_GET['status'] ?? '') === 'EXPIRED' ? 'selected' : '' ?>>Hết hạn</option>
            </select>
            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant" data-icon="expand_more">expand_more</span>
        </div>
        <?php if($search || !empty($_GET['status'])): ?>
            <a href="index.php" class="px-4 py-2 text-error font-label-md text-label-md hover:bg-error/5 rounded-lg transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-[18px]">close</span> Xóa bộ lọc
            </a>
        <?php endif; ?>
    </form>
    <div class="flex items-center gap-2 text-on-surface-variant font-body-sm text-body-sm whitespace-nowrap">
        <span>Hiển thị 10 trong <strong><?= number_format($filteredTotal) ?></strong> kết quả</span>
    </div>
</div>
</div>
<!-- Table -->
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead class="bg-surface-container-low">
<tr>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Mã thẻ</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Họ tên</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Loại độc giả</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Ngày đăng ký</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Hạn sử dụng</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Sách đang mượn</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30">Trạng thái</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant border-b border-outline-variant/30 text-right">Hành động</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/30">
<?php foreach ($readers as $reader): 
    $avatar = !empty($reader['avatar']) ? "../../assets/img/uploads/" . htmlspecialchars($reader['avatar']) : "https://ui-avatars.com/api/?name=" . urlencode($reader['full_name']) . "&background=random";
    $statusClass = $reader['card_status'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : ($reader['card_status'] === 'LOCKED' ? 'bg-error-container text-on-error-container' : 'bg-surface-container-high text-on-surface-variant');
    $statusDot = $reader['card_status'] === 'ACTIVE' ? 'bg-emerald-600' : ($reader['card_status'] === 'LOCKED' ? 'bg-error' : 'bg-outline');
    $statusText = $reader['card_status'] === 'ACTIVE' ? 'Hoạt động' : ($reader['card_status'] === 'LOCKED' ? 'Bị khóa' : 'Hết hạn');
?>
<tr class="hover:bg-surface-container-low/30 transition-colors group">
    <td class="px-6 py-4 font-body-sm text-body-sm font-semibold"><?= htmlspecialchars($reader['reader_code'] ?? 'N/A') ?></td>
    <td class="px-6 py-4">
        <div class="flex items-center gap-3">
            <img class="h-9 w-9 rounded-full object-cover border border-outline-variant/50" src="<?= $avatar ?>" alt="Avatar"/>
            <div>
                <p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($reader['full_name']) ?></p>
                <p class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($reader['email']) ?></p>
            </div>
        </div>
    </td>
    <td class="px-6 py-4">
        <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">Độc giả</span>
    </td>
    <td class="px-6 py-4 font-body-sm text-body-sm"><?= date('d/m/Y', strtotime($reader['card_issued_date'] ?? $reader['created_at'])) ?></td>
    <td class="px-6 py-4 font-body-sm text-body-sm <?= (!empty($reader['card_expiry_date']) && strtotime($reader['card_expiry_date']) < time()) ? 'text-error' : '' ?>">
        <?= !empty($reader['card_expiry_date']) ? date('d/m/Y', strtotime($reader['card_expiry_date'])) : 'N/A' ?>
    </td>
    <td class="px-6 py-4 font-body-sm text-body-sm text-center"><?= $reader['borrowing_count'] ?></td>
    <td class="px-6 py-4">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full <?= $statusClass ?> font-label-sm text-label-sm">
            <span class="w-1.5 h-1.5 rounded-full <?= $statusDot ?>"></span>
            <?= $statusText ?>
        </span>
    </td>
    <td class="px-6 py-4 text-right">
        <div class="flex items-center justify-end gap-2">
            <a href="view.php?id=<?= $reader['id'] ?>" class="p-2 text-on-surface-variant hover:text-primary hover:bg-primary/5 rounded-lg transition-all" title="Xem chi tiết"><span class="material-symbols-outlined text-[20px]">visibility</span></a>
            <button onclick="openEditModal(<?= $reader['id'] ?>)" class="p-2 text-on-surface-variant hover:text-primary hover:bg-primary/5 rounded-lg transition-all" title="Chỉnh sửa"><span class="material-symbols-outlined text-[20px]">edit</span></button>
            <button onclick="openDeleteModal(<?= $reader['id'] ?>, '<?= htmlspecialchars($reader['full_name']) ?>')" class="p-2 text-on-surface-variant hover:text-error hover:bg-error/5 rounded-lg transition-all" title="Xóa"><span class="material-symbols-outlined text-[20px]">delete</span></button>
        </div>
    </td>
</tr>
<?php endforeach; ?>
<?php if(empty($readers)): ?>
<tr>
    <td colspan="8" class="text-center py-8 text-on-surface-variant">Không tìm thấy độc giả nào.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Pagination -->
<div class="px-6 py-4 bg-surface-container-lowest border-t border-outline-variant/30 flex items-center justify-between">
<div class="flex items-center gap-2">
<?php if ($page > 1): ?>
<a href="?page=<?= $page - 1 ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="px-3 py-1 text-on-surface-variant hover:bg-surface-container-low border border-outline-variant rounded font-label-sm text-label-sm transition-colors">Trang trước</a>
<?php else: ?>
<span class="px-3 py-1 text-on-surface-variant border border-outline-variant rounded font-label-sm text-label-sm opacity-50">Trang trước</span>
<?php endif; ?>
<div class="flex items-center gap-1">
<?php
$startP = max(1, $page - 2);
$endP = min($totalPages, $page + 2);
for ($p = $startP; $p <= $endP; $p++):
?>
<a href="?page=<?= $p ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="w-8 h-8 flex items-center justify-center rounded font-label-sm text-label-sm <?= $p === $page ? 'bg-primary text-on-primary' : 'hover:bg-surface-container-low text-on-surface-variant' ?>"><?= $p ?></a>
<?php endfor; ?>
<?php if ($endP < $totalPages): ?>
<span class="px-2">...</span>
<a href="?page=<?= $totalPages ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="w-8 h-8 flex items-center justify-center hover:bg-surface-container-low rounded font-label-sm text-label-sm"><?= $totalPages ?></a>
<?php endif; ?>
</div>
<?php if ($page < $totalPages): ?>
<a href="?page=<?= $page + 1 ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="px-3 py-1 text-on-surface-variant hover:bg-surface-container-low border border-outline-variant rounded font-label-sm text-label-sm transition-colors">Trang sau</a>
<?php else: ?>
<span class="px-3 py-1 text-on-surface-variant border border-outline-variant rounded font-label-sm text-label-sm opacity-50">Trang sau</span>
<?php endif; ?>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Trang <?= $page ?> / <?= $totalPages ?> (<?= number_format($filteredTotal) ?> độc giả)</p>
</div>
</div>
<!-- Bento-style Insights Section (Bonus UI Pattern) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter mt-stack-lg">
<div class="lg:col-span-2 bg-white p-6 rounded-xl border border-outline-variant/30 shadow-[0_1px_3px_rgba(0,0,0,0.05)]">
<div class="flex items-center justify-between mb-6">
<h4 class="font-headline-md text-headline-md text-on-surface">Xu hướng đăng ký độc giả mới</h4>
<button class="text-primary font-label-md text-label-md flex items-center gap-1">
                            Xem báo cáo
                            <span class="material-symbols-outlined text-[18px]" data-icon="chevron_right">chevron_right</span>
</button>
</div>
                        <div class="h-[200px] w-full flex items-end gap-3 px-2">
                            <?php foreach ($regTrend as $i => $rt):
                                $pct = $maxReg > 0 ? max(8, round(($rt['count'] / $maxReg) * 100)) : 8;
                                $isLast = ($i === count($regTrend) - 1);
                            ?>
                            <div class="flex-1 flex flex-col items-center justify-end h-full">
                                <div class="w-full <?= $isLast ? 'bg-primary' : 'bg-primary/20' ?> rounded-t-lg transition-all hover:brightness-110 relative group" style="height: <?= $pct ?>%">
                                    <div class="absolute -top-7 left-1/2 -translate-x-1/2 bg-on-surface text-surface text-[10px] px-1.5 py-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                        <?= $rt['count'] ?>
                                    </div>
                                </div>
                                <span class="mt-3 text-[10px] font-medium text-on-surface-variant"><?= $rt['label'] ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
<div class="bg-primary text-on-primary p-6 rounded-xl shadow-lg relative overflow-hidden flex flex-col h-full">
<div class="relative z-10 flex flex-col h-full">
<h4 class="font-headline-md text-headline-md mb-2">Thẻ sắp hết hạn</h4>
<p class="font-body-sm text-body-sm opacity-80 mb-6">Có <?= $expiringCards ?> độc giả cần gia hạn thẻ trong tuần này.</p>
<div class="space-y-3 flex-1">
<?php foreach($expiringUsers as $eu): ?>
    <div onclick="openEditModal(<?= $eu['id'] ?>)" class="flex items-center justify-between p-3 bg-white/10 rounded-lg backdrop-blur-sm border border-white/10 hover:bg-white/20 transition-all cursor-pointer group">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] group-hover:scale-110 transition-transform">alarm</span>
            <span class="font-label-md text-label-md"><?= htmlspecialchars($eu['full_name']) ?></span>
        </div>
        <span class="font-label-sm text-label-sm bg-white/20 px-2 py-0.5 rounded">Còn <?= max(0, $eu['days_left']) ?> ngày</span>
    </div>
<?php endforeach; ?>
<?php if(empty($expiringUsers)): ?>
    <div class="flex flex-col items-center justify-center py-4 opacity-60">
        <span class="material-symbols-outlined text-4xl mb-2">verified_user</span>
        <p class="text-sm">Không có thẻ sắp hết hạn</p>
    </div>
<?php endif; ?>
</div>
<button onclick="sendReminders()" class="w-full mt-6 py-2.5 bg-white text-[#00236f] rounded-lg font-bold text-label-md hover:bg-primary-fixed transition-all active:scale-[0.98] shadow-md flex items-center justify-center gap-2">
    <span class="material-symbols-outlined text-[20px]">send</span>
    Gửi thông báo nhắc nhở
</button>
</div>
<div class="absolute -bottom-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
</div>
</div>
<!-- ═══════════════════════════ EDIT MODAL ═══════════════════════════ -->
<div id="editModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeEditModal()"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="flex items-center justify-between px-6 py-4 border-b border-outline-variant bg-surface-container-low">
      <h3 class="font-headline-md text-headline-md text-on-surface">Chỉnh sửa thông tin</h3>
      <button onclick="closeEditModal()" class="p-1.5 hover:bg-surface-container rounded-lg transition-colors">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <!-- Body -->
    <form id="editForm" class="p-6 space-y-4">
      <input type="hidden" id="edit_id" name="id">
      
      <div>
        <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_full_name">Họ và tên</label>
        <input type="text" id="edit_full_name" name="full_name" required
          class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_username">Tên đăng nhập</label>
          <input type="text" id="edit_username" name="username" required
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_email">Email</label>
          <input type="email" id="edit_email" name="email"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_phone">Số điện thoại</label>
          <input type="text" id="edit_phone" name="phone"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_card_status">Trạng thái thẻ</label>
          <select id="edit_card_status" name="card_status"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
            <option value="ACTIVE">Hoạt động</option>
            <option value="LOCKED">Bị khóa</option>
            <option value="EXPIRED">Hết hạn</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_card_expiry_date">Hạn sử dụng thẻ</label>
        <input type="date" id="edit_card_expiry_date" name="card_expiry_date"
          class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
      </div>

      <div id="editToast" class="hidden"></div>
    </form>

    <!-- Footer -->
    <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-outline-variant bg-surface-container-low">
      <button onclick="closeEditModal()" class="px-5 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
      <button onclick="saveEdit()" id="saveBtn" class="px-5 py-2.5 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:brightness-110 shadow-sm transition-all active:scale-[0.98]">Lưu thay đổi</button>
    </div>
  </div>
</div>

<!-- ═══════════════════════════ DELETE MODAL ═══════════════════════════ -->
<div id="deleteModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 text-center">
    <div class="w-16 h-16 bg-error/10 text-error rounded-full flex items-center justify-center mx-auto mb-4">
      <span class="material-symbols-outlined text-4xl">delete_forever</span>
    </div>
    <h3 class="font-headline-md text-headline-md text-on-surface mb-2">Xác nhận xóa</h3>
    <p class="font-body-sm text-body-sm text-on-surface-variant mb-6" id="deleteText"></p>
    <div class="flex gap-3">
      <button onclick="closeDeleteModal()" class="flex-1 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
      <button id="confirmDeleteBtn" class="flex-1 py-2.5 bg-error text-on-error rounded-xl font-label-md text-label-md hover:brightness-110 transition-all active:scale-[0.98]">Xóa ngay</button>
    </div>
  </div>
</div>

<script>
let _deleteId = null;

function openEditModal(userId) {
  document.getElementById('editModal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
  document.getElementById('editToast').className = 'hidden';

  fetch('edit.php?action=get&id=' + userId)
    .then(r => r.json())
    .then(data => {
      if(data.success) {
        const u = data.user;
        document.getElementById('edit_id').value = u.id;
        document.getElementById('edit_full_name').value = u.full_name;
        document.getElementById('edit_username').value = u.username;
        document.getElementById('edit_email').value = u.email || '';
        document.getElementById('edit_phone').value = u.phone || '';
        document.getElementById('edit_card_status').value = u.card_status;
        document.getElementById('edit_card_expiry_date').value = u.card_expiry_date ? u.card_expiry_date.split(' ')[0] : '';
      } else {
        alert(data.message);
        closeEditModal();
      }
    });
}

function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
  document.body.style.overflow = '';
}

function saveEdit() {
  const btn = document.getElementById('saveBtn');
  btn.disabled = true;
  btn.textContent = 'Đang lưu...';

  const formData = new FormData(document.getElementById('editForm'));
  formData.append('action', 'update');

  fetch('edit.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if(data.success) {
        window.location.reload();
      } else {
        const toast = document.getElementById('editToast');
        toast.className = 'p-3 bg-error/10 text-error rounded-lg text-sm';
        toast.textContent = data.message;
        btn.disabled = false;
        btn.textContent = 'Lưu thay đổi';
      }
    });
}

function openDeleteModal(id, name) {
  _deleteId = id;
  document.getElementById('deleteText').textContent = 'Bạn có chắc chắn muốn xóa độc giả "' + name + '"? Thao tác này không thể hoàn tác.';
  document.getElementById('deleteModal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
  document.getElementById('deleteModal').classList.add('hidden');
  document.body.style.overflow = '';
}

document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
  this.disabled = true;
  this.textContent = 'Đang xóa...';

  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', _deleteId);

  fetch('edit.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if(data.success) {
        window.location.reload();
      } else {
        alert(data.message);
        this.disabled = false;
        this.textContent = 'Xóa ngay';
      }
    });
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeEditModal(); closeDeleteModal(); }
});

function sendReminders() {
    const btn = event.currentTarget;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-[20px]">refresh</span> Đang gửi...';

    fetch('cron_card_expiry_reminder.php')
        .then(r => r.text())
        .then(data => {
            alert('Đã chạy quy trình gửi thông báo. Kiểm tra nhật ký để biết chi tiết.');
            btn.disabled = false;
            btn.innerHTML = originalText;
        })
        .catch(err => {
            alert('Lỗi khi gửi thông báo: ' + err);
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
}
</script>
</main>
</div>
</body></html>
