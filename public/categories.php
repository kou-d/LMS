<?php
// categories.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();

// Lấy danh sách tất cả danh mục và số lượng sách
$categories = [];
try {
    $categories = $pdo->query("
        SELECT c.*, COUNT(b.id) as book_count 
        FROM categories c 
        LEFT JOIN books b ON c.id = b.category_id 
        GROUP BY c.id 
        ORDER BY c.name ASC
    ")->fetchAll();
} catch (\PDOException $e) {
    // Bỏ qua
}

// Xử lý khi có category_id được chọn
$selectedCategoryId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$selectedCategory = null;
$books = [];

if ($selectedCategoryId) {
    try {
        // Lấy thông tin danh mục đang chọn
        $stmtCat = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmtCat->execute([$selectedCategoryId]);
        $selectedCategory = $stmtCat->fetch();

        if ($selectedCategory) {
            // Lấy danh sách sách thuộc danh mục này
            $stmtBooks = $pdo->prepare("
                SELECT b.*, p.name as publisher_name,
                (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count
                FROM books b
                LEFT JOIN publishers p ON b.publisher_id = p.id
                WHERE b.category_id = ?
                ORDER BY b.title ASC
            ");
            $stmtBooks->execute([$selectedCategoryId]);
            $books = $stmtBooks->fetchAll();
        }
    } catch (\PDOException $e) {
        // Bỏ qua
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title><?php echo $selectedCategory ? htmlspecialchars($selectedCategory['name']) . ' - ' : ''; ?>Danh Mục Sách - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .category-card { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .category-card:hover { transform: translateY(-8px); }
    </style>
</head>
<body class="bg-background text-text-main min-h-screen flex flex-col">

<?php
$navBase    = '../';
$activePage = 'categories';
include_once __DIR__ . '/../includes/public_navbar.php';
?>

<main class="flex-grow max-w-7xl w-full mx-auto px-6 md:px-12 py-16">
    
    <?php if (!$selectedCategory): ?>
        <!-- HIỂN THỊ TẤT CẢ DANH MỤC -->
        <div class="mb-16 text-center">
            <h1 class="text-5xl font-black text-text-main mb-4 tracking-tight">Khám Phá Danh Mục</h1>
            <p class="text-text-sub text-xl max-w-2xl mx-auto">Tìm kiếm kiến thức theo từng chủ đề chuyên sâu với hệ thống phân loại khoa học.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8">
            <?php foreach ($categories as $cat): 
                $icons = ['science', 'history_edu', 'menu_book', 'auto_stories', 'biotech', 'psychology', 'account_balance', 'code', 'skillet', 'palette', 'fitness_center', 'travel_explore'];
                $icon = $icons[$cat['id'] % count($icons)];
            ?>
                <a href="?id=<?php echo $cat['id']; ?>" class="category-card group bg-white p-10 rounded-card shadow-header border border-border flex flex-col items-center text-center hover:shadow-card-hover">
                    <div class="w-20 h-20 rounded-2xl bg-blue-50 text-primary flex items-center justify-center mb-8 group-hover:bg-primary group-hover:text-white group-hover:rotate-6 transition-all duration-300">
                        <span class="material-symbols-outlined text-4xl"><?php echo $icon; ?></span>
                    </div>
                    <h3 class="text-2xl font-black text-text-main mb-3 group-hover:text-primary transition-colors"><?php echo htmlspecialchars($cat['name']); ?></h3>
                    <p class="text-text-sub font-bold text-sm uppercase tracking-widest"><?php echo $cat['book_count']; ?> cuốn sách</p>
                    <div class="mt-8 flex items-center gap-2 text-primary font-black text-xs uppercase tracking-widest opacity-0 group-hover:opacity-100 transition-all transform translate-y-2 group-hover:translate-y-0">
                        Khám phá <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- HIỂN THỊ SÁCH TRONG DANH MỤC -->
        <div class="mb-16 flex flex-col md:flex-row md:items-end justify-between gap-8">
            <div>
                <a href="categories.php" class="inline-flex items-center gap-2 text-primary font-black text-xs uppercase tracking-widest mb-6 hover:gap-3 transition-all">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Trở lại danh mục
                </a>
                <h1 class="text-5xl font-black text-text-main mb-4 tracking-tight"><?php echo htmlspecialchars($selectedCategory['name']); ?></h1>
                <p class="text-text-sub text-xl font-medium">Hiện có <span class="text-primary font-black"><?php echo count($books); ?></span> đầu sách đang sẵn sàng phục vụ bạn.</p>
            </div>
            
            <div class="flex items-center bg-white px-6 py-3 rounded-2xl shadow-sm border border-border">
                <span class="material-symbols-outlined text-text-sub mr-3">sort</span>
                <select class="bg-transparent border-none focus:ring-0 font-bold text-text-main outline-none cursor-pointer">
                    <option>Sắp xếp: Mới nhất</option>
                    <option>Tên sách A-Z</option>
                    <option>Tác giả</option>
                </select>
            </div>
        </div>

        <?php if (count($books) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-8">
                <?php foreach ($books as $book): 
                    $coverImage = !empty($book['cover_image']) ? '../assets/img/uploads/' . $book['cover_image'] : 'https://via.placeholder.com/300x450?text=No+Cover';
                ?>
                    <div class="bg-white rounded-card overflow-hidden shadow-sm hover:shadow-card-hover transition-all duration-300 border border-border group flex flex-col h-full">
                        <div class="aspect-[3/4] overflow-hidden relative">
                            <img src="<?php echo htmlspecialchars($coverImage); ?>" alt="Bìa sách" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 bg-primary/20 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center p-6 text-center">
                                <a href="book_details.php?id=<?php echo $book['id']; ?>" class="w-full bg-white text-primary py-3 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transform translate-y-4 group-hover:translate-y-0 transition-all mb-3">Xem chi tiết</a>
                                <?php if ($book['available_count'] > 0): ?>
                                <button onclick="Cart.add(<?php echo $book['id']; ?>, '<?php echo addslashes($book['title']); ?>')" class="w-full bg-primary text-white py-3 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transform translate-y-4 group-hover:translate-y-0 transition-all flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-sm">shopping_cart</span>
                                    Mua ngay
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-6 flex-grow flex flex-col">
                            <h3 class="font-bold text-lg text-text-main mb-2 line-clamp-2 leading-snug group-hover:text-primary transition-colors" title="<?php echo htmlspecialchars($book['title']); ?>">
                                <?php echo htmlspecialchars($book['title']); ?>
                            </h3>
                            <p class="text-text-sub text-sm font-semibold mb-4">
                                <?php echo htmlspecialchars($book['author'] ?? 'Khuyết danh'); ?>
                            </p>
                            
                            <div class="mt-auto flex items-center justify-between pt-5 border-t border-slate-50">
                                <p class="font-black text-primary text-xl"><?php echo number_format($book['price'] ?? 0); ?>đ</p>
                                <div class="flex items-center gap-1">
                                    <?php if ($book['available_count'] > 0): ?>
                                        <span class="bg-emerald-50 text-emerald-600 text-[10px] font-black px-2 py-1 rounded-lg uppercase">Còn hàng</span>
                                    <?php else: ?>
                                        <span class="bg-red-50 text-red-600 text-[10px] font-black px-2 py-1 rounded-lg uppercase">Hết sách</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-32 bg-white rounded-3xl border-2 border-dashed border-border shadow-sm">
                <span class="material-symbols-outlined text-7xl text-slate-200 mb-6">menu_book</span>
                <h3 class="text-3xl font-black text-text-main mb-3">Chưa có sách nào</h3>
                <p class="text-text-sub text-lg mb-10">Danh mục này hiện chưa có đầu sách nào được cập nhật.</p>
                <a href="categories.php" class="inline-flex items-center gap-2 px-10 py-4 bg-primary text-white font-black rounded-2xl hover:bg-primary-hover shadow-xl shadow-primary/20 transition-all uppercase text-xs tracking-widest">
                    Khám phá danh mục khác
                </a>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
</body>
</html>
