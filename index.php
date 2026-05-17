<?php
// index.php
require_once __DIR__ . '/includes/functions.php';

// Nếu là Admin/Thủ thư thì tự động chuyển thẳng vào Dashboard
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'ADMIN' || $role === 'LIBRARIAN') {
        header("Location: admin/index.php");
        exit();
    }
}

require_once __DIR__ . '/config/database.php';

// Xử lý thống kê hiển thị trang chủ
$totalBooks = 0;
$totalReaders = 0;
try {
    $stmt1 = $pdo->query("SELECT COUNT(*) as total FROM book_copies WHERE status = 'AVAILABLE'");
    $totalBooks = $stmt1->fetch()['total'] ?? 0;

    $stmt2 = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'READER'");
    $totalReaders = $stmt2->fetch()['total'] ?? 0;
} catch (\PDOException $e) {
    // Bỏ qua lỗi hiển thị
}

// Xử lý tìm kiếm
$searchQuery = trim($_GET['q'] ?? '');
$searchResults = [];
if (!empty($searchQuery)) {
    try {
        $stmtSearch = $pdo->prepare("
            SELECT b.*, c.name as category_name, p.name as publisher_name,
            (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN publishers p ON b.publisher_id = p.id
            WHERE b.title LIKE ? OR b.isbn LIKE ?
            ORDER BY b.created_at DESC
        ");
        $likeQuery = "%{$searchQuery}%";
        $stmtSearch->execute([$likeQuery, $likeQuery]);
        $searchResults = $stmtSearch->fetchAll();
    } catch (\PDOException $e) {
        $error = "Lỗi tìm kiếm: " . $e->getMessage();
    }
} else {
    // Mặc định lấy 4 sách được mượn nhiều nhất (Phổ biến)
    try {
        $stmtRecent = $pdo->query("
            SELECT b.*, c.name as category_name, p.name as publisher_name,
            (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count,
            (SELECT COUNT(*) FROM borrow_transaction_details btd 
             JOIN book_copies bc2 ON btd.book_copy_id = bc2.id 
             WHERE bc2.book_id = b.id) as borrow_count
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN publishers p ON b.publisher_id = p.id
            ORDER BY borrow_count DESC, b.created_at DESC 
            LIMIT 4
        ");
        $searchResults = $stmtRecent->fetchAll();
    } catch (\PDOException $e) {
        // Bỏ qua
    }
}

$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();

if ($isLoggedIn) {
    checkCardExpiration($pdo, getCurrentUserId());
    $unreadCount = getUnreadNotificationCount($pdo, getCurrentUserId());
} else {
    $unreadCount = 0;
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/includes/header_meta.php'; ?>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
    <script src="assets/js/cart.js"></script>
</head>
<body class="bg-background text-text-main">

<?php
$navBase   = '';
$activePage = 'home';
include_once __DIR__ . '/includes/public_navbar.php';
?>

<main>
    <!-- Hero Section -->
    <section class="relative pt-24 pb-20 overflow-hidden bg-white">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_right,_#2563EB15,_transparent_50%)]"></div>
        <div class="max-w-7xl mx-auto px-6 md:px-12 text-center">
            <h1 class="text-5xl md:text-7xl font-extrabold text-text-main mb-6 tracking-tight leading-tight">
                Chào Mừng Đến Với <br class="hidden md:block"/> <span class="text-primary">Cửa Ngõ Tri Thức</span>
            </h1>
            <p class="text-xl text-text-sub max-w-2xl mx-auto mb-10 leading-relaxed">
                Khám phá hơn <span class="text-primary font-bold"><?php echo number_format($totalBooks); ?></span> tựa sách và quản lý hành trình đọc của bạn một cách hiện đại, tinh tế.
            </p>
            
            <!-- Search Component -->
            <form action="public/search.php" method="GET" class="max-w-3xl mx-auto bg-white p-2 rounded-2xl shadow-header flex flex-col md:flex-row items-center gap-2 border border-border">
                <div class="flex-1 flex items-center px-4 w-full">
                    <span class="material-symbols-outlined text-text-sub mr-3">search</span>
                    <input name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" class="w-full border-none focus:ring-0 font-medium text-text-main py-3 outline-none" placeholder="Tìm kiếm tên sách, tác giả, hoặc ISBN..." type="text"/>
                </div>
                <button type="submit" class="w-full md:w-auto px-10 py-4 bg-primary text-white font-bold rounded-xl hover:bg-primary-hover transition-all shadow-lg hover:shadow-primary/30">
                    Tìm Kiếm
                </button>
            </form>
        </div>
    </section>

    <!-- Catalog Section -->
    <section class="py-20" id="catalog">
        <div class="max-w-7xl mx-auto px-6 md:px-12">
            <div class="flex items-center justify-between mb-12">
                <h2 class="text-3xl font-extrabold text-text-main">
                    <?php echo !empty($searchQuery) ? 'Kết Quả Tìm Kiếm' : 'Sách Được Mượn Nhiều Nhất'; ?>
                </h2>
                <div class="h-1 flex-1 bg-border/40 mx-8 rounded-full hidden md:block"></div>
                <a href="public/categories.php" class="text-primary font-bold hover:underline flex items-center gap-1">
                    Xem tất cả <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </a>
            </div>
            
            <?php if (count($searchResults) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8">
                <?php foreach ($searchResults as $book): 
                    $coverImage = !empty($book['cover_image']) ? getBaseUrl() . '/assets/img/uploads/' . $book['cover_image'] : 'https://via.placeholder.com/300x450?text=No+Cover';
                ?>
                <div class="bg-white rounded-card overflow-hidden shadow-sm hover:shadow-card-hover transition-all duration-300 border border-border group flex flex-col">
                    <div class="h-72 overflow-hidden relative">
                        <img src="<?php echo htmlspecialchars($coverImage); ?>" alt="Bìa sách" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute top-3 right-3 flex flex-col gap-2">
                            <?php if ($book['available_count'] > 0): ?>
                                <span class="bg-emerald-500 text-white text-[10px] font-black px-2.5 py-1 rounded-lg shadow-sm uppercase tracking-wider">Còn <?php echo $book['available_count']; ?> cuốn</span>
                            <?php else: ?>
                                <span class="bg-red-500 text-white text-[10px] font-black px-2.5 py-1 rounded-lg shadow-sm uppercase tracking-wider">Hết sách</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col flex-1">
                        <div class="flex-1">
                            <p class="text-[11px] font-black text-primary uppercase tracking-widest mb-2 opacity-80">
                                <?php echo htmlspecialchars($book['category_name'] ?? 'Chưa phân loại'); ?>
                            </p>
                            <h3 class="font-bold text-lg text-text-main line-clamp-2 leading-snug mb-3 group-hover:text-primary transition-colors" title="<?php echo htmlspecialchars($book['title']); ?>">
                                <?php echo htmlspecialchars($book['title']); ?>
                            </h3>
                        </div>
                        
                        <div class="flex items-center justify-between mb-6">
                            <p class="font-black text-primary text-xl tracking-tight"><?php echo number_format($book['price']); ?>đ</p>
                            <span class="text-[11px] font-black text-text-sub uppercase tracking-widest flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm text-amber-500">trending_up</span>
                                <?php echo $book['borrow_count'] ?? 0; ?> lượt mượn
                            </span>
                        </div>
                        
                        <div class="flex gap-2">
                            <a href="public/book_details.php?id=<?php echo $book['id']; ?>" class="flex-1 py-3 bg-slate-50 text-text-main hover:bg-slate-100 transition-colors rounded-xl font-bold text-xs text-center border border-border">
                                Chi tiết
                            </a>
                            <?php if ($book['available_count'] > 0): ?>
                                <button onclick="Cart.add(<?php echo $book['id']; ?>, '<?php echo addslashes($book['title']); ?>')" class="flex-1 py-3 bg-primary text-white hover:bg-primary-hover transition-all rounded-xl font-bold text-xs flex items-center justify-center gap-2 shadow-lg shadow-primary/20">
                                    <span class="material-symbols-outlined text-sm">shopping_cart</span>
                                    Mua
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-border">
                    <span class="material-symbols-outlined text-6xl text-slate-200 mb-4">menu_book</span>
                    <p class="text-text-sub text-lg">Không tìm thấy sách nào phù hợp.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-6 md:px-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                <div class="space-y-4">
                    <div class="w-14 h-14 bg-blue-50 text-primary rounded-2xl flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-3xl">auto_stories</span>
                    </div>
                    <h3 class="text-xl font-bold text-text-main">Hệ Thống Thông Minh</h3>
                    <p class="text-text-sub leading-relaxed">Tìm kiếm và quản lý sách mượn trả hoàn toàn tự động với trải nghiệm mượt mà nhất.</p>
                </div>
                <div class="space-y-4">
                    <div class="w-14 h-14 bg-amber-50 text-accent rounded-2xl flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-3xl">verified_user</span>
                    </div>
                    <h3 class="text-xl font-bold text-text-main">An Toàn & Bảo Mật</h3>
                    <p class="text-text-sub leading-relaxed">Thông tin cá nhân và lịch sử đọc sách của bạn luôn được bảo vệ nghiêm ngặt.</p>
                </div>
                <div class="space-y-4">
                    <div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-3xl">rocket_launch</span>
                    </div>
                    <h3 class="text-xl font-bold text-text-main">Tiết Kiệm Thời Gian</h3>
                    <p class="text-text-sub leading-relaxed">Đặt chỗ online chỉ trong 30 giây và nhận sách ngay khi đến thư viện.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20">
        <div class="max-w-7xl mx-auto px-6 md:px-12">
            <div class="bg-primary rounded-[32px] p-10 md:p-20 text-center relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-tr from-primary to-blue-400 opacity-50"></div>
                <div class="relative z-10">
                    <h2 class="text-4xl md:text-5xl font-black text-white mb-6">Bạn đã sẵn sàng để đọc chưa?</h2>
                    <p class="text-xl text-white/80 max-w-2xl mx-auto mb-10">Tham gia cộng đồng người đọc tại thư viện hiện đại nhất khu vực ngay hôm nay.</p>
                    <div class="flex flex-col sm:flex-row justify-center gap-4">
                        <?php if (!$isLoggedIn): ?>
                            <a href="auth/register.php" class="px-10 py-4 bg-white text-primary font-black rounded-2xl hover:scale-105 transition-all shadow-xl">Đăng Ký Thành Viên</a>
                        <?php endif; ?>
                        <a href="public/categories.php" class="px-10 py-4 bg-primary-hover text-white font-bold rounded-2xl border border-white/20 hover:bg-blue-700 transition-all">Khám Phá Ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php 
$navBase = '';
include_once __DIR__ . '/includes/public_footer.php'; 
?>
</body>
</html>
