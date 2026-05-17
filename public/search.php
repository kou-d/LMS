<?php
// search.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();

// --- LẤY THAM SỐ TÌM KIẾM ---
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$year = $_GET['year'] ?? '';
$isbn = trim($_GET['isbn'] ?? '');
$categoryId = $_GET['category'] ?? '';

// --- LẤY DỮ LIỆU CHO BỘ LỌC ---
$years = [];
try {
    $years = $pdo->query("SELECT DISTINCT publish_year FROM books WHERE publish_year IS NOT NULL ORDER BY publish_year DESC")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}

$categories = [];
try {
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {}

// --- XÂY DỰNG QUERY TÌM KIẾM ---
$params = [];
$whereClauses = ["1=1"];

if (!empty($q)) {
    $whereClauses[] = "(b.title LIKE ? OR b.description LIKE ? OR EXISTS (SELECT 1 FROM book_authors ba JOIN authors a ON ba.author_id = a.id WHERE ba.book_id = b.id AND a.name LIKE ?))";
    $likeQ = "%$q%";
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
}

if (!empty($isbn)) {
    $whereClauses[] = "b.isbn LIKE ?";
    $params[] = "%$isbn%";
}

if (!empty($year)) {
    $whereClauses[] = "b.publish_year = ?";
    $params[] = $year;
}

if (!empty($categoryId)) {
    $whereClauses[] = "b.category_id = ?";
    $params[] = $categoryId;
}

// Lọc theo trạng thái của bản sao
$statusJoin = "";
if (!empty($status)) {
    // Chỉ lấy những sách có ít nhất một bản sao ở trạng thái được chọn
    $whereClauses[] = "EXISTS (SELECT 1 FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = ?)";
    $params[] = $status;
}

$sql = "
    SELECT b.*, c.name as category_name, p.name as publisher_name,
    (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = b.id) as author_names,
    (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN publishers p ON b.publisher_id = p.id
    WHERE " . implode(" AND ", $whereClauses) . "
    ORDER BY b.created_at DESC
";

$books = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Lỗi tìm kiếm: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Tìm Kiếm Sách - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .filter-group:focus-within label { color: #2563EB; }
    </style>
    <script src="../assets/js/cart.js"></script>
</head>
<body class="bg-background text-text-main min-h-screen flex flex-col">

<?php
$navBase    = '../';
$activePage = 'search';
include_once __DIR__ . '/../includes/public_navbar.php';
?>

<main class="flex-grow max-w-7xl w-full mx-auto px-6 md:px-12 py-12">
    <div class="flex flex-col lg:flex-row gap-10">
        
        <!-- Sidebar Filters -->
        <aside class="w-full lg:w-80 shrink-0">
            <div class="bg-white p-8 rounded-card border border-border shadow-header sticky top-24">
                <div class="flex items-center gap-3 mb-8 pb-4 border-b border-slate-50">
                    <div class="w-10 h-10 bg-blue-50 text-primary rounded-xl flex items-center justify-center">
                        <span class="material-symbols-outlined">tune</span>
                    </div>
                    <h2 class="text-xl font-black text-text-main tracking-tight">Bộ Lọc</h2>
                </div>
                
                <form action="search.php" method="GET" class="space-y-6">
                    <!-- Keyword Search -->
                    <div class="filter-group">
                        <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2 transition-colors">Từ khóa</label>
                        <div class="relative">
                            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" 
                                   class="w-full bg-slate-50 border border-border rounded-xl px-4 py-3 text-sm font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all pl-11" 
                                   placeholder="Tên sách, tác giả...">
                            <span class="material-symbols-outlined absolute left-3.5 top-3.5 text-text-sub text-xl">search</span>
                        </div>
                    </div>

                    <!-- ISBN -->
                    <div class="filter-group">
                        <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2 transition-colors">Mã ISBN</label>
                        <div class="relative">
                            <input type="text" name="isbn" value="<?= htmlspecialchars($isbn) ?>" 
                                   class="w-full bg-slate-50 border border-border rounded-xl px-4 py-3 text-sm font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all pl-11" 
                                   placeholder="VD: 978123...">
                            <span class="material-symbols-outlined absolute left-3.5 top-3.5 text-text-sub text-xl">barcode</span>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="filter-group">
                        <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2 transition-colors">Trạng thái</label>
                        <select name="status" class="w-full bg-slate-50 border border-border rounded-xl px-4 py-3 text-sm font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all cursor-pointer">
                            <option value="">Tất cả trạng thái</option>
                            <option value="AVAILABLE" <?= $status === 'AVAILABLE' ? 'selected' : '' ?>>Còn sách</option>
                            <option value="BORROWED" <?= $status === 'BORROWED' ? 'selected' : '' ?>>Đã mượn</option>
                            <option value="RESERVED" <?= $status === 'RESERVED' ? 'selected' : '' ?>>Đã đặt chỗ</option>
                        </select>
                    </div>

                    <!-- Category -->
                    <div class="filter-group">
                        <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2 transition-colors">Danh mục</label>
                        <select name="category" class="w-full bg-slate-50 border border-border rounded-xl px-4 py-3 text-sm font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all cursor-pointer">
                            <option value="">Tất cả danh mục</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (int)$categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Year -->
                    <div class="filter-group">
                        <label class="block text-[11px] font-black text-text-sub uppercase tracking-widest mb-2 transition-colors">Năm xuất bản</label>
                        <select name="year" class="w-full bg-slate-50 border border-border rounded-xl px-4 py-3 text-sm font-bold text-text-main focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all cursor-pointer">
                            <option value="">Tất cả năm</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= (int)$year === (int)$y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="pt-6 flex flex-col gap-3">
                        <button type="submit" class="w-full bg-primary text-white py-4 rounded-xl font-black shadow-lg shadow-primary/30 hover:bg-primary-hover transition-all uppercase text-xs tracking-widest flex items-center justify-center gap-2">
                            Lọc Kết Quả
                        </button>
                        <a href="search.php" class="w-full bg-slate-50 text-text-sub py-4 rounded-xl font-bold text-center hover:bg-slate-100 transition-all text-xs uppercase tracking-widest">
                            Xóa bộ lọc
                        </a>
                    </div>
                </form>
            </div>
        </aside>

        <!-- Results Area -->
        <div class="flex-grow">
            <div class="mb-10">
                <h1 class="text-4xl font-black text-text-main mb-2 tracking-tight">Kết quả tìm kiếm</h1>
                <p class="text-text-sub text-lg font-medium">Tìm thấy <span class="text-primary font-black"><?= count($books) ?></span> đầu sách phù hợp với yêu cầu của bạn.</p>
            </div>

            <?php if (!empty($books)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-8">
                    <?php foreach ($books as $book): 
                        $coverImage = !empty($book['cover_image']) ? '../assets/img/uploads/' . $book['cover_image'] : 'https://via.placeholder.com/300x450?text=No+Cover';
                    ?>
                        <div class="bg-white rounded-card overflow-hidden shadow-sm hover:shadow-card-hover transition-all duration-300 flex flex-col group border border-border">
                            <div class="aspect-[3/4] overflow-hidden relative">
                                <img src="<?= htmlspecialchars($coverImage) ?>" alt="Bìa sách" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-primary/20 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center p-6 text-center">
                                    <a href="book_details.php?id=<?= $book['id'] ?>" class="w-full bg-white text-primary py-3 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transform translate-y-4 group-hover:translate-y-0 transition-all">Xem chi tiết</a>
                                </div>
                            </div>
                            <div class="p-6 flex-grow flex flex-col">
                                <div class="mb-3">
                                    <span class="text-[10px] font-black text-primary uppercase tracking-widest bg-blue-50 px-2.5 py-1 rounded-lg"><?= htmlspecialchars($book['category_name'] ?? 'Chưa phân loại') ?></span>
                                </div>
                                <h3 class="font-bold text-lg text-text-main mb-2 line-clamp-2 leading-snug group-hover:text-primary transition-colors" title="<?= htmlspecialchars($book['title']) ?>">
                                    <?= htmlspecialchars($book['title']) ?>
                                </h3>
                                <p class="text-text-sub text-sm font-semibold mb-6">
                                    <?= htmlspecialchars($book['author_names'] ?? 'Khuyết danh') ?>
                                </p>
                                
                                <div class="mt-auto pt-6 border-t border-slate-50">
                                    <div class="flex items-center justify-between mb-6">
                                        <p class="text-xl font-black text-primary tracking-tight"><?= number_format($book['price'] ?? 0) ?>đ</p>
                                        <div class="flex items-center gap-1">
                                            <?php if ($book['available_count'] > 0): ?>
                                                <span class="bg-emerald-50 text-emerald-600 text-[10px] font-black px-2 py-1 rounded-lg uppercase">Còn hàng</span>
                                            <?php else: ?>
                                                <span class="bg-red-50 text-red-600 text-[10px] font-black px-2 py-1 rounded-lg uppercase">Hết sách</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($book['available_count'] > 0): ?>
                                        <button onclick="Cart.add(<?= $book['id'] ?>, '<?= addslashes($book['title']) ?>')" class="w-full py-3.5 bg-primary text-white hover:bg-primary-hover transition-all rounded-xl font-black text-xs uppercase tracking-widest flex items-center justify-center gap-2 shadow-lg shadow-primary/20">
                                            <span class="material-symbols-outlined text-lg">shopping_cart</span>
                                            Mua ngay
                                        </button>
                                    <?php else: ?>
                                        <button disabled class="w-full py-3.5 bg-slate-50 text-text-sub/40 border border-border rounded-xl font-black text-xs uppercase tracking-widest flex items-center justify-center gap-2 cursor-not-allowed">
                                            Hết sách tạm thời
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-32 bg-white rounded-3xl border-2 border-dashed border-border shadow-sm">
                    <span class="material-symbols-outlined text-7xl text-slate-200 mb-6">search_off</span>
                    <h3 class="text-3xl font-black text-text-main mb-3">Không tìm thấy kết quả</h3>
                    <p class="text-text-sub text-lg px-12">Hãy thử điều chỉnh lại từ khóa hoặc xóa bớt các bộ lọc để có thêm kết quả.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
</body>
</html>
