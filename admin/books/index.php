<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

// Stats
$totalBooks = $pdo->query("SELECT COUNT(*) FROM book_copies")->fetchColumn();
$availableBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status = 'AVAILABLE'")->fetchColumn();
$borrowedBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status = 'BORROWED'")->fetchColumn();
$damagedBooks = $pdo->query("SELECT COUNT(*) FROM book_copies WHERE status IN ('LOST', 'DAMAGED')")->fetchColumn();

$availablePercentage = $totalBooks > 0 ? round(($availableBooks / $totalBooks) * 100, 1) : 0;
$borrowedPercentage = $totalBooks > 0 ? round(($borrowedBooks / $totalBooks) * 100, 1) : 0;
$damagedPercentage = $totalBooks > 0 ? round(($damagedBooks / $totalBooks) * 100, 1) : 0;

// List
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['q'] ?? '';
$cat_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$sort_by = $_GET['sort'] ?? 'newest';

$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR a.name LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($cat_filter) {
    $where .= " AND b.category_id = ?";
    $params[] = $cat_filter;
}

if ($status_filter) {
    if ($status_filter === 'available') {
        $where .= " AND EXISTS (SELECT 1 FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE')";
    } elseif ($status_filter === 'borrowed') {
        $where .= " AND EXISTS (SELECT 1 FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'BORROWED')";
    } elseif ($status_filter === 'damaged') {
        $where .= " AND EXISTS (SELECT 1 FROM book_copies bc WHERE bc.book_id = b.id AND bc.status IN ('LOST', 'DAMAGED'))";
    }
}

// Define ORDER BY clause
$orderBy = "b.created_at DESC";
if ($sort_by === 'title_az') {
    $orderBy = "b.title ASC";
} elseif ($sort_by === 'isbn') {
    $orderBy = "b.isbn ASC";
}

$countQuery = "SELECT COUNT(DISTINCT b.id) FROM books b LEFT JOIN book_authors ba ON b.id = ba.book_id LEFT JOIN authors a ON ba.author_id = a.id WHERE $where";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$filteredTotal = $stmt->fetchColumn();

$query = "
    SELECT b.*, c.name as category_name, p.name as publisher_name,
        (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = b.id) as author_names,
        (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count,
        (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'BORROWED') as borrowed_count,
        (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'LOST') as lost_count,
        (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'DAMAGED') as damaged_count
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN publishers p ON b.publisher_id = p.id
    LEFT JOIN book_authors ba ON b.id = ba.book_id
    LEFT JOIN authors a ON ba.author_id = a.id
    WHERE $where
    GROUP BY b.id
    ORDER BY $orderBy
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPages = ceil($filteredTotal / $limit);

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>

<html class="light" lang="vi"><head>
<?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
<title>Quản lý Sách - Thư Viện Admin</title>
</head>






<body class="bg-background text-on-background min-h-screen">
<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>
<!-- Main Content Canvas -->
<main class="ml-[280px] pt-32 p-container-padding">
<!-- Page Header -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-stack-md mb-stack-lg">
<div>
<h2 class="font-display text-display text-primary">Quản lý Sách & Bản sao</h2>
<p class="font-body-md text-body-md text-on-surface-variant mt-1">Theo dõi và cập nhật kho tài liệu của thư viện</p>
</div>
<div class="flex items-center gap-stack-md">
<button onclick="openImportModal()" class="flex items-center gap-2 px-4 py-2 bg-surface-container border border-outline-variant text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors">
<span class="material-symbols-outlined" data-icon="file_upload">file_upload</span>
                    Nhập dữ liệu
                </button>
<a href="../reports/index.php#export-section" class="flex items-center gap-2 px-4 py-2 bg-surface-container border border-outline-variant text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors">
<span class="material-symbols-outlined" data-icon="file_download">file_download</span>
                    Trung tâm Xuất báo cáo
                </a>
<a href="create.php" class="flex items-center gap-2 px-4 py-2 bg-primary text-on-primary rounded-lg font-label-md text-label-md hover:bg-primary-container transition-all shadow-sm">
<span class="material-symbols-outlined" data-icon="add">add</span>
                    Thêm sách mới
                </a>
</div>
</div>
<!-- Stats Cards Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
<div class="bg-white p-stack-md rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant">
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Tổng số sách</p>
<div class="flex items-baseline gap-2">
<span class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($totalBooks) ?></span>
<span class="font-label-sm text-label-sm text-primary"><?= number_format($filteredTotal) ?> đầu sách</span>
</div>
<div class="mt-4 w-full h-1 bg-surface-container rounded-full overflow-hidden">
<div class="bg-primary w-full h-full"></div>
</div>
</div>
<div class="bg-white p-stack-md rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant">
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Sẵn có</p>
<div class="flex items-baseline gap-2">
<span class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($availableBooks) ?></span>
<span class="font-label-sm text-label-sm text-secondary"><?= $availablePercentage ?>%</span>
</div>
<div class="mt-4 w-full h-1 bg-surface-container rounded-full overflow-hidden">
<div class="bg-primary-fixed-dim w-[<?= $availablePercentage ?>%] h-full"></div>
</div>
</div>
<div class="bg-white p-stack-md rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant">
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Đang cho mượn</p>
<div class="flex items-baseline gap-2">
<span class="font-headline-lg text-headline-lg text-on-surface"><?= number_format($borrowedBooks) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant">TB: 14 ngày</span>
</div>
<div class="mt-4 w-full h-1 bg-surface-container rounded-full overflow-hidden">
<div class="bg-tertiary-fixed-dim w-[<?= $borrowedPercentage ?>%] h-full"></div>
</div>
</div>
<div class="bg-white p-stack-md rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-outline-variant">
<p class="font-label-md text-label-md text-on-surface-variant mb-1">Hư hỏng/Mất</p>
<div class="flex items-baseline gap-2">
<span class="font-headline-lg text-headline-lg text-error"><?= number_format($damagedBooks) ?></span>
<span class="font-label-sm text-label-sm text-error">Cần xử lý</span>
</div>
<div class="mt-4 w-full h-1 bg-surface-container rounded-full overflow-hidden">
<div class="bg-error w-[<?= $damagedPercentage ?>%] h-full"></div>
</div>
</div>
</div>
<!-- Filter Bar -->
<div class="bg-white p-4 rounded-xl border border-outline-variant shadow-[0_1px_3px_rgba(0,0,0,0.05)] mb-stack-md">
<form method="GET" action="" id="filterForm" class="flex flex-wrap items-center gap-4">
<?php if ($search): ?>
<input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
<?php endif; ?>
<div class="flex-1 min-w-[200px]">
<label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Thể loại</label>
<select name="category" onchange="this.form.submit()" class="w-full bg-surface-container-low border-none rounded-lg py-2 pl-3 pr-8 font-body-sm text-body-sm appearance-none cursor-pointer hover:bg-surface-container transition-colors">
<option value="">Tất cả thể loại</option>
<?php foreach ($categories as $cat): ?>
<option value="<?= $cat['id'] ?>" <?= $cat_filter == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="flex-1 min-w-[200px]">
<label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Trạng thái</label>
<select name="status" onchange="this.form.submit()" class="w-full bg-surface-container-low border-none rounded-lg py-2 pl-3 pr-8 font-body-sm text-body-sm appearance-none cursor-pointer hover:bg-surface-container transition-colors">
<option value="">Tất cả trạng thái</option>
<option value="available" <?= $status_filter === 'available' ? 'selected' : '' ?>>Có sẵn (Available)</option>
<option value="borrowed" <?= $status_filter === 'borrowed' ? 'selected' : '' ?>>Đang mượn (Borrowed)</option>
<option value="damaged" <?= $status_filter === 'damaged' ? 'selected' : '' ?>>Hỏng/Mất (Damaged)</option>
</select>
</div>
<div class="flex-1 min-w-[200px]">
<label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Sắp xếp theo</label>
<select name="sort" onchange="this.form.submit()" class="w-full bg-surface-container-low border-none rounded-lg py-2 pl-3 pr-8 font-body-sm text-body-sm appearance-none cursor-pointer hover:bg-surface-container transition-colors">
<option value="newest" <?= $sort_by === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
<option value="title_az" <?= $sort_by === 'title_az' ? 'selected' : '' ?>>Tên sách (A-Z)</option>
<option value="isbn" <?= $sort_by === 'isbn' ? 'selected' : '' ?>>Mã ISBN</option>
</select>
</div>
<div class="pt-5">
<a href="index.php" class="text-primary font-label-md text-label-md hover:underline px-2 transition-all inline-block mt-1">Xóa bộ lọc</a>
</div>
</form>
</div>
<!-- Data Table Container -->
<div class="bg-white rounded-xl border border-outline-variant shadow-[0_1px_3px_rgba(0,0,0,0.05)] overflow-hidden">
<table class="w-full border-collapse">
<thead>
<tr class="bg-surface-container-low border-b border-outline-variant">
<th class="px-gutter py-4 text-left font-label-md text-label-md text-on-surface-variant">Sách / ISBN</th>
<th class="px-gutter py-4 text-left font-label-md text-label-md text-on-surface-variant">Thể loại</th>
<th class="px-gutter py-4 text-left font-label-md text-label-md text-on-surface-variant">NXB &amp; Năm</th>
<th class="px-gutter py-4 text-left font-label-md text-label-md text-on-surface-variant">Vị trí</th>
<th class="px-gutter py-4 text-left font-label-md text-label-md text-on-surface-variant">Trạng thái</th>
<th class="px-gutter py-4 text-center font-label-md text-label-md text-on-surface-variant">Thao tác</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant">
<?php foreach ($books as $book): 
    $cover = !empty($book['cover_image']) ? "../../assets/img/uploads/" . htmlspecialchars($book['cover_image']) : "https://via.placeholder.com/48x64.png?text=Book";
    
    // Status badge logic
    if ($book['available_count'] > 0) {
        $statusClass = 'bg-emerald-100 text-emerald-800';
        $statusText = 'Có sẵn';
    } elseif ($book['borrowed_count'] > 0) {
        $statusClass = 'bg-blue-100 text-blue-800';
        $statusText = 'Đang mượn';
    } elseif ($book['damaged_count'] > 0 || $book['lost_count'] > 0) {
        $statusClass = 'bg-red-100 text-red-800';
        $statusText = 'Hỏng/Mất';
    } else {
        $statusClass = 'bg-gray-100 text-gray-800';
        $statusText = 'Trống kho';
    }
?>
<tr class="hover:bg-surface-container-low transition-colors">
    <td class="px-gutter py-4">
        <div class="flex items-center gap-4">
            <img alt="Cover" class="w-12 h-16 rounded object-cover shadow-sm border border-outline-variant" src="<?= $cover ?>"/>
            <div>
                <p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($book['title']) ?></p>
                <p class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($book['author_names'] ?? 'N/A') ?></p>
                <p class="font-label-sm text-label-sm text-outline">ISBN: <?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></p>
            </div>
        </div>
    </td>
    <td class="px-gutter py-4">
        <span class="inline-flex items-center px-2 py-1 rounded-full bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm"><?= htmlspecialchars($book['category_name'] ?? 'Chưa phân loại') ?></span>
    </td>
    <td class="px-gutter py-4">
        <p class="font-body-sm text-body-sm text-on-surface"><?= htmlspecialchars($book['publisher_name'] ?? 'N/A') ?>, <?= $book['publish_year'] ?></p>
    </td>
    <td class="px-gutter py-4">
        <p class="font-body-sm text-body-sm text-on-surface"><?= htmlspecialchars($book['shelf_location'] ?? 'N/A') ?></p>
        <div class="flex flex-col gap-0.5 mt-1">
            <p class="font-label-sm text-label-sm text-emerald-600">Còn: <?= $book['available_count'] ?></p>
            <?php if ($book['borrowed_count'] > 0): ?>
                <p class="font-label-sm text-label-sm text-blue-600">Mượn: <?= $book['borrowed_count'] ?></p>
            <?php endif; ?>
            <?php if ($book['lost_count'] > 0 || $book['damaged_count'] > 0): ?>
                <p class="font-label-sm text-label-sm text-red-600">Hỏng/Mất: <?= $book['lost_count'] + $book['damaged_count'] ?></p>
            <?php endif; ?>
        </div>
    </td>
    <td class="px-gutter py-4">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?= $statusClass ?> font-label-sm text-label-sm"><?= $statusText ?></span>
    </td>
    <td class="px-gutter py-4">
        <div class="flex items-center justify-center gap-2">
            <button onclick="openEditModal(<?= $book['id'] ?>)" title="Chỉnh sửa"
                class="p-1.5 text-on-surface-variant hover:text-primary hover:bg-surface-container-low rounded-lg transition-colors">
                <span class="material-symbols-outlined">edit</span>
            </button>
            <button onclick="confirmDelete(<?= $book['id'] ?>, '<?= addslashes(htmlspecialchars($book['title'])) ?>')" title="Xóa"
                class="p-1.5 text-on-surface-variant hover:text-error hover:bg-error-container rounded-lg transition-colors">
                <span class="material-symbols-outlined">delete</span>
            </button>
        </div>
    </td>
</tr>
<?php endforeach; ?>
<?php if(empty($books)): ?>
<tr>
    <td colspan="6" class="text-center py-8 text-on-surface-variant">Không tìm thấy sách nào.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
<!-- Pagination Footer -->
<div class="px-gutter py-4 flex items-center justify-between border-t border-outline-variant bg-surface-container-lowest">
<p class="font-body-sm text-body-sm text-on-surface-variant">Trang <?= $page ?> / <?= max(1, $totalPages) ?> (<?= number_format($filteredTotal) ?> cuốn sách)</p>
<div class="flex items-center gap-2">
<?php 
$baseParams = ($search ? '&q=' . urlencode($search) : '') . 
             ($cat_filter ? '&category=' . $cat_filter : '') . 
             ($status_filter ? '&status=' . $status_filter : '') . 
             ($sort_by ? '&sort=' . $sort_by : '');
?>
<?php if ($page > 1): ?>
<a href="?page=<?= $page - 1 ?><?= $baseParams ?>" class="p-1 text-on-surface-variant hover:bg-surface-container rounded transition-colors">
<span class="material-symbols-outlined">chevron_left</span>
</a>
<?php else: ?>
<span class="p-1 text-on-surface-variant opacity-30"><span class="material-symbols-outlined">chevron_left</span></span>
<?php endif; ?>
<div class="flex items-center gap-1">
<?php
$startP = max(1, $page - 2);
$endP = min(max(1, $totalPages), $page + 2);
for ($p = $startP; $p <= $endP; $p++):
?>
<a href="?page=<?= $p ?><?= $baseParams ?>" class="w-8 h-8 rounded-lg font-label-md text-label-md flex items-center justify-center <?= $p === $page ? 'bg-primary text-on-primary' : 'hover:bg-surface-container text-on-surface-variant' ?> transition-colors"><?= $p ?></a>
<?php endfor; ?>
<?php if ($endP < $totalPages): ?>
<span class="px-1 text-on-surface-variant">...</span>
<a href="?page=<?= $totalPages ?><?= $baseParams ?>" class="w-8 h-8 rounded-lg hover:bg-surface-container text-on-surface-variant font-label-md text-label-md flex items-center justify-center transition-colors"><?= $totalPages ?></a>
<?php endif; ?>
</div>
<?php if ($page < $totalPages): ?>
<a href="?page=<?= $page + 1 ?><?= $baseParams ?>" class="p-1 text-on-surface-variant hover:bg-surface-container rounded transition-colors">
<span class="material-symbols-outlined">chevron_right</span>
</a>
<?php else: ?>
<span class="p-1 text-on-surface-variant opacity-30"><span class="material-symbols-outlined">chevron_right</span></span>
<?php endif; ?>
</div>
</div>
</div>
</main>

<!-- ═══════════════════════════ EDIT MODAL ═══════════════════════════ -->
<div id="editModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
  <!-- Backdrop -->
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeEditModal()"></div>
  <!-- Dialog -->
  <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 overflow-hidden flex flex-col max-h-[90vh]">
    <!-- Header -->
    <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low flex-shrink-0">
      <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center">
        <span class="material-symbols-outlined text-on-primary text-sm">edit</span>
      </div>
      <h3 class="font-headline-md text-headline-md text-on-surface flex-1" id="editModalTitle">Chỉnh sửa sách</h3>
      <button onclick="closeEditModal()" class="p-1.5 hover:bg-surface-container rounded-lg transition-colors text-on-surface-variant">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <!-- Body (scrollable) -->
    <form id="editForm" class="overflow-y-auto p-6 space-y-5 flex-1">
      <input type="hidden" id="edit_id" name="id">

      <!-- Toast -->
      <div id="editToast" class="hidden flex items-center gap-2 px-4 py-3 rounded-xl font-body-sm text-body-sm"></div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_book_code">Mã sách <span class="text-error">*</span></label>
          <input type="text" id="edit_book_code" name="book_code" required
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_isbn">ISBN</label>
          <input type="text" id="edit_isbn" name="isbn"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
      </div>

      <div>
        <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_title">Tựa đề sách <span class="text-error">*</span></label>
        <input type="text" id="edit_title" name="title" required
          class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_category_id">Thể loại</label>
          <select id="edit_category_id" name="category_id"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
            <option value="">-- Chọn thể loại --</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_publisher_id">Nhà xuất bản</label>
          <select id="edit_publisher_id" name="publisher_id"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
            <option value="">-- Chọn NXB --</option>
            <?php
            $publishers = $pdo->query("SELECT id, name FROM publishers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($publishers as $pub):
            ?>
            <option value="<?= $pub['id'] ?>"><?= htmlspecialchars($pub['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_publish_year">Năm XB</label>
          <input type="number" id="edit_publish_year" name="publish_year" min="1800" max="<?= date('Y') ?>"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_language">Ngôn ngữ</label>
          <input type="text" id="edit_language" name="language"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_total_quantity">Số lượng</label>
          <input type="number" id="edit_total_quantity" name="total_quantity" min="1"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm font-bold focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_price">Giá bán (VNĐ)</label>
          <input type="number" id="edit_price" name="price" step="1000"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm font-bold focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_shelf_location">Vị trí kệ sách</label>
          <input type="text" id="edit_shelf_location" name="shelf_location"
            class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
        </div>
        <div>
          <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_cover_image">Ảnh bìa (chọn để thay đổi)</label>
          <input type="file" id="edit_cover_image" name="cover_image" accept="image/*"
            class="w-full text-body-sm text-on-surface-variant file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-label-sm file:font-semibold file:bg-primary-fixed file:text-on-primary-fixed hover:file:bg-primary-fixed-dim transition-colors cursor-pointer">
        </div>
      </div>

      <div>
        <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="edit_description">Mô tả</label>
        <textarea id="edit_description" name="description" rows="3"
          class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all resize-none"></textarea>
      </div>
    </form>

    <!-- Footer -->
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-t border-outline-variant bg-surface-container-lowest flex-shrink-0">
      <button type="button" onclick="closeEditModal()"
        class="px-5 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors">
        Hủy
      </button>
      <button type="button" id="editSaveBtn" onclick="saveEdit()"
        class="flex items-center gap-2 px-5 py-2.5 bg-primary text-on-primary rounded-lg font-label-md text-label-md hover:bg-primary/90 transition-all shadow-sm active:scale-[0.98]">
        <span class="material-symbols-outlined text-sm">save</span>
        Lưu thay đổi
      </button>
    </div>
  </div>
</div>

<!-- ═══════════════════════════ DELETE CONFIRM DIALOG ═══════════════ -->
<div id="deleteModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
    <div class="flex flex-col items-center text-center gap-3">
      <div class="w-14 h-14 rounded-full bg-error-container flex items-center justify-center">
        <span class="material-symbols-outlined text-error text-2xl">delete_forever</span>
      </div>
      <h3 class="font-headline-md text-headline-md text-on-surface">Xác nhận xóa</h3>
      <p class="font-body-sm text-body-sm text-on-surface-variant" id="deleteModalText">Bạn có chắc muốn xóa sách này?</p>
      <p class="font-label-sm text-label-sm text-error">Thao tác này không thể hoàn tác!</p>
    </div>
    <div class="flex gap-3 mt-5">
      <button onclick="closeDeleteModal()" class="flex-1 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
      <button id="confirmDeleteBtn" class="flex-1 py-2.5 bg-error text-on-error rounded-lg font-label-md text-label-md hover:bg-error/90 transition-colors active:scale-[0.98]">Xóa sách</button>
    </div>
  </div>
</div>

<script>
// ─── Edit Modal ────────────────────────────────────────────────────────────
function openEditModal(bookId) {
  const modal = document.getElementById('editModal');
  modal.classList.remove('hidden');
  document.body.style.overflow = 'hidden';

  // Reset toast
  const toast = document.getElementById('editToast');
  toast.className = 'hidden';

  // Fetch book data
  fetch('edit.php?action=get&id=' + bookId)
    .then(r => r.json())
    .then(data => {
      if (!data.success) { alert(data.message); closeEditModal(); return; }
      const b = data.book;
      document.getElementById('edit_id').value = b.id;
      document.getElementById('edit_book_code').value = b.book_code || '';
      document.getElementById('edit_isbn').value = b.isbn || '';
      document.getElementById('edit_title').value = b.title || '';
      document.getElementById('edit_publish_year').value = b.publish_year || '';
      document.getElementById('edit_language').value = b.language || '';
      document.getElementById('edit_total_quantity').value = b.total_quantity || 1;
      document.getElementById('edit_price').value = b.price || 0;
      document.getElementById('edit_shelf_location').value = b.shelf_location || '';
      document.getElementById('edit_description').value = b.description || '';
      document.getElementById('edit_cover_image').value = ''; // reset file input

      // Set dropdowns
      setSelectValue('edit_category_id', b.category_id);
      setSelectValue('edit_publisher_id', b.publisher_id);

      document.getElementById('editModalTitle').textContent = 'Chỉnh sửa: ' + b.title;
    })
    .catch(() => { alert('Không thể tải dữ liệu sách.'); closeEditModal(); });
}

function setSelectValue(selectId, val) {
  const sel = document.getElementById(selectId);
  for (let opt of sel.options) {
    if (opt.value == val) { opt.selected = true; break; }
  }
}

function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
  document.body.style.overflow = '';
}

function saveEdit() {
  const btn = document.getElementById('editSaveBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span> Đang lưu...';

  const form = document.getElementById('editForm');
  const formData = new FormData(form);
  formData.append('action', 'update');

  fetch('edit.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      const toast = document.getElementById('editToast');
      if (data.success) {
        toast.className = 'flex items-center gap-2 px-4 py-3 rounded-xl font-body-sm text-body-sm bg-emerald-50 text-emerald-800 border border-emerald-200';
        toast.innerHTML = '<span class="material-symbols-outlined text-emerald-600">check_circle</span>' + data.message;
        setTimeout(() => { closeEditModal(); window.location.reload(); }, 1200);
      } else {
        toast.className = 'flex items-center gap-2 px-4 py-3 rounded-xl font-body-sm text-body-sm bg-error-container text-on-error-container border border-error/20';
        toast.innerHTML = '<span class="material-symbols-outlined text-error">error</span>' + data.message;
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm">save</span> Lưu thay đổi';
      }
    })
    .catch(() => {
      alert('Lỗi kết nối máy chủ.');
      btn.disabled = false;
      btn.innerHTML = '<span class="material-symbols-outlined text-sm">save</span> Lưu thay đổi';
    });
}

// ─── Delete Modal ──────────────────────────────────────────────────────────
let _deleteId = null;
function confirmDelete(bookId, bookTitle) {
  _deleteId = bookId;
  document.getElementById('deleteModalText').textContent = `Xóa sách "${bookTitle}"? Tất cả bản sao sẽ bị xóa.`;
  document.getElementById('deleteModal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
  document.getElementById('deleteModal').classList.add('hidden');
  document.body.style.overflow = '';
  _deleteId = null;
}

document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
  if (!_deleteId) return;
  this.disabled = true;
  this.textContent = 'Đang xóa...';

  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', _deleteId);

  fetch('edit.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        closeDeleteModal();
        window.location.reload();
      } else {
        alert(data.message);
        this.disabled = false;
        this.textContent = 'Xóa sách';
      }
    })
    .catch(() => { alert('Lỗi kết nối.'); this.disabled = false; this.textContent = 'Xóa sách'; });
});

// Close modal on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeEditModal(); closeDeleteModal(); closeImportModal(); }
});

// ─── Import Modal ──────────────────────────────────────────────────────────
function openImportModal() {
  document.getElementById('importModal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
  document.getElementById('importToast').className = 'hidden';
}

function closeImportModal() {
  document.getElementById('importModal').classList.add('hidden');
  document.body.style.overflow = '';
}

document.getElementById('importForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = document.getElementById('importSubmitBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span> Đang xử lý...';

  const formData = new FormData(this);
  formData.append('action', 'import');

  fetch('import_export.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      const toast = document.getElementById('importToast');
      if (data.success) {
        toast.className = 'flex items-center gap-2 px-4 py-3 rounded-xl font-body-sm text-body-sm bg-emerald-50 text-emerald-800 border border-emerald-200 mb-4';
        toast.innerHTML = '<span class="material-symbols-outlined text-emerald-600">check_circle</span>' + data.message;
        setTimeout(() => { window.location.reload(); }, 2000);
      } else {
        toast.className = 'flex items-center gap-2 px-4 py-3 rounded-xl font-body-sm text-body-sm bg-error-container text-on-error-container border border-error/20 mb-4';
        toast.innerHTML = '<span class="material-symbols-outlined text-error">error</span>' + data.message;
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm">upload</span> Nhập dữ liệu';
      }
    })
    .catch(() => {
      alert('Lỗi kết nối máy chủ.');
      btn.disabled = false;
      btn.innerHTML = '<span class="material-symbols-outlined text-sm">upload</span> Nhập dữ liệu';
    });
});

</script>

<!-- ═══════════════════════════ IMPORT MODAL ═══════════════════════════ -->
<div id="importModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeImportModal()"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low">
      <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center">
        <span class="material-symbols-outlined text-on-primary text-sm">upload_file</span>
      </div>
      <h3 class="font-headline-md text-headline-md text-on-surface flex-1">Nhập dữ liệu sách từ Excel</h3>
      <button onclick="closeImportModal()" class="p-1.5 hover:bg-surface-container rounded-lg transition-colors text-on-surface-variant">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <!-- Body -->
    <div class="p-6">
      <div id="importToast" class="hidden"></div>

      <div class="bg-primary/5 rounded-xl border border-primary/20 p-4 mb-5">
        <p class="font-label-md text-label-md text-primary mb-2">Hướng dẫn nhập dữ liệu:</p>
        <ul class="font-body-sm text-body-sm text-on-surface-variant space-y-1 ml-4 list-disc">
          <li>Chỉ hỗ trợ file định dạng <strong>.xlsx</strong></li>
          <li>Vui lòng sử dụng file mẫu để đảm bảo cấu trúc dữ liệu chuẩn xác.</li>
          <li>Hệ thống tự động tạo mã sách và mã bản sao tương ứng.</li>
        </ul>
        <div class="mt-3">
          <a href="import_export.php?action=template" class="inline-flex items-center gap-1.5 text-primary hover:underline font-label-sm text-label-sm font-semibold">
            <span class="material-symbols-outlined text-sm">download</span> Tải file mẫu (Template)
          </a>
        </div>
      </div>

      <form id="importForm" enctype="multipart/form-data">
        <label class="block font-label-md text-label-md text-on-surface-variant mb-2" for="import_file">Chọn file Excel (.xlsx) <span class="text-error">*</span></label>
        <input type="file" id="import_file" name="import_file" accept=".xlsx" required
          class="w-full text-body-sm text-on-surface-variant file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-label-sm file:font-semibold file:bg-surface-container file:text-on-surface hover:file:bg-surface-container-high transition-colors cursor-pointer border border-outline-variant rounded-xl p-1">
        
        <div class="flex items-center gap-3 mt-6">
          <button type="button" onclick="closeImportModal()" class="flex-1 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
          <button type="submit" id="importSubmitBtn" class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:bg-primary/90 transition-all shadow-sm active:scale-[0.98]">
            <span class="material-symbols-outlined text-sm">upload</span> Nhập dữ liệu
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

</main>
</main>
</body></html>
