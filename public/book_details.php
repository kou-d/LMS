<?php
// book_details.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$bookId = intval($_GET['id'] ?? 0);
if ($bookId <= 0) {
    header("Location: index.php");
    exit();
}

// Fetch book details
try {
    $stmt = $pdo->prepare("
        SELECT b.*, c.name as category_name, p.name as publisher_name,
        (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = b.id) as author_names,
        (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN publishers p ON b.publisher_id = p.id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        header("Location: index.php");
        exit();
    }
} catch (\PDOException $e) {
    die("Lỗi: " . $e->getMessage());
}

$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title><?php echo htmlspecialchars($book['title']); ?> - Chi Tiết Sách</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .glass-effect { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); }
    </style>
    <script src="../assets/js/cart.js"></script>
</head>
<body class="bg-background text-text-main min-h-screen">

<?php 
$navBase = '../';
$activePage = 'details';
include_once __DIR__ . '/../includes/public_navbar.php'; 
?>

<main class="max-w-7xl mx-auto px-6 md:px-12 py-12">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-black text-text-sub uppercase tracking-widest mb-10">
        <a href="../index.php" class="hover:text-primary transition-colors">Trang chủ</a>
        <span class="material-symbols-outlined text-xs">chevron_right</span>
        <a href="categories.php?id=<?php echo $book['category_id']; ?>" class="hover:text-primary transition-colors"><?php echo htmlspecialchars($book['category_name'] ?? 'Danh mục'); ?></a>
        <span class="material-symbols-outlined text-xs">chevron_right</span>
        <span class="text-text-main truncate max-w-xs"><?php echo htmlspecialchars($book['title']); ?></span>
    </nav>

    <div class="flex flex-col lg:flex-row gap-16 bg-white p-8 md:p-12 rounded-card shadow-header border border-border">
        <!-- Left Column: Book Image -->
        <div class="w-full lg:w-96 shrink-0">
            <div class="sticky top-28">
                <div class="aspect-[3/4.5] rounded-2xl overflow-hidden shadow-2xl border-4 border-white transform hover:scale-[1.02] transition-transform duration-500">
                    <?php 
                    $coverImage = !empty($book['cover_image']) ? '../assets/img/uploads/' . $book['cover_image'] : 'https://via.placeholder.com/600x900?text=No+Cover';
                    ?>
                    <img src="<?php echo htmlspecialchars($coverImage); ?>" alt="Bìa sách" class="w-full h-full object-cover">
                </div>
                
                <div class="mt-10 space-y-4">
                    <?php if ($book['available_count'] > 0): ?>
                        <div class="p-5 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center gap-4 text-emerald-700 shadow-sm animate-in">
                            <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
                                <span class="material-symbols-outlined">check_circle</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-widest">Trạng thái kho</p>
                                <p class="font-black text-sm">Còn <?php echo $book['available_count']; ?> cuốn sẵn sàng</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="p-5 bg-red-50 border border-red-100 rounded-2xl flex items-center gap-4 text-red-700 shadow-sm animate-in">
                            <div class="w-10 h-10 bg-red-100 text-red-600 rounded-xl flex items-center justify-center">
                                <span class="material-symbols-outlined">cancel</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-widest">Trạng thái kho</p>
                                <p class="font-black text-sm">Hiện tại đã hết sách</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="p-5 bg-blue-50 border border-blue-100 rounded-2xl flex items-center gap-4 text-primary shadow-sm animate-in">
                        <div class="w-10 h-10 bg-blue-100 text-primary rounded-xl flex items-center justify-center">
                            <span class="material-symbols-outlined">payments</span>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest">Giá niêm yết</p>
                            <p class="font-black text-2xl tracking-tight"><?php echo number_format($book['price']); ?>đ</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Details -->
        <div class="flex-1">
            <div class="mb-10">
                <div class="flex items-center gap-2 mb-4">
                    <span class="px-4 py-1.5 bg-primary/10 text-primary text-[10px] font-black rounded-full uppercase tracking-widest">
                        <?php echo htmlspecialchars($book['category_name'] ?? 'Chưa phân loại'); ?>
                    </span>
                    <span class="text-text-sub text-xs font-bold px-2 py-1 bg-slate-100 rounded-lg">ISBN: <?php echo htmlspecialchars($book['isbn'] ?? '---'); ?></span>
                </div>
                <h1 class="text-5xl font-black text-text-main leading-tight tracking-tight mb-6">
                    <?php echo htmlspecialchars($book['title']); ?>
                </h1>
                <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-2xl border border-border/50 max-w-fit">
                    <div class="w-12 h-12 rounded-full bg-white border border-border flex items-center justify-center">
                        <span class="material-symbols-outlined text-text-sub">person</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-text-sub uppercase tracking-widest">Tác giả chính</p>
                        <p class="text-lg font-black text-text-main"><?php echo htmlspecialchars($book['author_names'] ?? 'Đang cập nhật'); ?></p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-8 py-10 border-y border-slate-50 mb-10">
                <div class="flex flex-col gap-1">
                    <p class="text-[10px] font-black text-text-sub uppercase tracking-widest">Năm xuất bản</p>
                    <p class="text-xl font-black text-text-main"><?php echo htmlspecialchars($book['publish_year'] ?? '---'); ?></p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-[10px] font-black text-text-sub uppercase tracking-widest">Nhà xuất bản</p>
                    <p class="text-xl font-black text-text-main"><?php echo htmlspecialchars($book['publisher_name'] ?? '---'); ?></p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-[10px] font-black text-text-sub uppercase tracking-widest">Vị trí kệ</p>
                    <p class="text-xl font-black text-primary"><?php echo htmlspecialchars($book['shelf_location'] ?? 'Khu A-1'); ?></p>
                </div>
            </div>

            <div class="mb-12">
                <h3 class="text-sm font-black text-text-main uppercase tracking-widest mb-5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-xl">description</span>
                    Tóm tắt nội dung
                </h3>
                <div class="text-text-sub leading-relaxed text-lg font-medium bg-slate-50/50 p-8 rounded-3xl border border-slate-100">
                    <?php echo nl2br(htmlspecialchars($book['description'] ?? 'Chưa có mô tả chi tiết cho quyển sách này. Vui lòng liên hệ thủ thư để biết thêm thông tin.')); ?>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-5">
                <?php if ($book['available_count'] > 0): ?>
                    <button onclick="Cart.add(<?php echo $book['id']; ?>, '<?php echo addslashes($book['title']); ?>')" class="flex-1 px-10 py-5 bg-primary text-white font-black rounded-2xl shadow-xl shadow-primary/30 hover:bg-primary-hover hover:-translate-y-1 transition-all uppercase text-sm tracking-wide flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined">shopping_cart</span>
                        Thêm vào giỏ
                    </button>
                    
                    <?php if ($isLoggedIn): ?>
                    <button id="btn-reserve" onclick="reserveBook(<?php echo $book['id']; ?>)" class="flex-1 px-10 py-5 bg-orange-600 text-white font-black rounded-2xl shadow-xl shadow-orange-600/30 hover:bg-orange-700 hover:-translate-y-1 transition-all uppercase text-sm tracking-wide flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined">auto_stories</span>
                        Đặt mượn Online
                    </button>
                    <?php else: ?>
                    <a href="../auth/login.php" class="flex-1 px-10 py-5 bg-orange-600 text-white font-black rounded-2xl shadow-xl shadow-orange-600/30 hover:bg-orange-700 hover:-translate-y-1 transition-all uppercase text-sm tracking-wide flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined">login</span>
                        Đăng nhập để đặt mượn
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($isLoggedIn): ?>
                    <button id="subscribe-btn" onclick="subscribeBook(<?php echo $book['id']; ?>)" class="flex-1 px-10 py-5 bg-blue-900 text-white font-black rounded-2xl shadow-xl shadow-blue-900/30 hover:-translate-y-1 transition-all uppercase text-sm tracking-wide flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined text-xl">notifications_active</span>
                        Nhận thông báo khi có sách
                    </button>
                    <?php else: ?>
                    <a href="../auth/login.php" class="flex-1 px-10 py-5 bg-blue-900 text-white font-black rounded-2xl shadow-xl shadow-blue-900/30 hover:-translate-y-1 transition-all uppercase text-sm tracking-wide flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined">login</span>
                        Đăng nhập để nhận thông báo
                    </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Related Books -->
    <div class="mt-24">
        <div class="flex items-center justify-between mb-12">
            <div>
                <h3 class="text-3xl font-black text-text-main tracking-tight mb-2">Gợi Ý Cùng Chủ Đề</h3>
                <p class="text-text-sub font-medium">Khám phá thêm những tựa sách thú vị khác mà bạn có thể yêu thích.</p>
            </div>
            <a href="categories.php?id=<?php echo $book['category_id']; ?>" class="px-6 py-3 bg-white border border-border text-text-sub font-black text-[10px] uppercase tracking-widest rounded-xl hover:bg-primary hover:text-white transition-all">Xem tất cả</a>
        </div>
        
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-8">
            <?php 
            $stmtRel = $pdo->prepare("SELECT id, title, cover_image FROM books WHERE category_id = ? AND id != ? LIMIT 5");
            $stmtRel->execute([$book['category_id'], $book['id']]);
            $related = $stmtRel->fetchAll();
            
            foreach ($related as $rel): 
                $relImg = !empty($rel['cover_image']) ? '../assets/img/uploads/' . $rel['cover_image'] : 'https://via.placeholder.com/300x450?text=No+Cover';
            ?>
                <a href="book_details.php?id=<?php echo $rel['id']; ?>" class="group block">
                    <div class="aspect-[3/4.5] rounded-2xl overflow-hidden mb-5 shadow-sm group-hover:shadow-card-hover transition-all duration-300">
                        <img src="<?php echo htmlspecialchars($relImg); ?>" alt="Bìa" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                    </div>
                    <p class="font-black text-text-main group-hover:text-primary transition-colors line-clamp-2 leading-snug"><?php echo htmlspecialchars($rel['title']); ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
    <script>
        function reserveBook(bookId) {
            const $btn = $('#btn-reserve');
            if ($btn.length) $btn.prop('disabled', true).addClass('opacity-50 cursor-not-allowed');

            const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '..') + '/api/api_reserve.php';
            $.post(url, { book_id: bookId })
                .done(function(result) {
                    alert(result.message);
                    if (result.success) {
                        location.reload();
                    }
                })
                .fail(function() {
                    alert('Có lỗi xảy ra khi thực hiện đặt mượn. Vui lòng thử lại.');
                })
                .always(function() {
                    if ($btn.length) $btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
                });
        }

        function subscribeBook(bookId) {
            const $btn = $('#subscribe-btn');
            if ($btn.length) $btn.prop('disabled', true).addClass('opacity-50 cursor-not-allowed');

            const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '..') + '/api/api_subscribe.php';
            $.post(url, { book_id: bookId })
                .done(function(data) {
                    alert(data.message);
                })
                .fail(function() {
                    alert('Đã có lỗi xảy ra. Vui lòng thử lại sau.');
                })
                .always(function() {
                    if ($btn.length) $btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
                });
        }
    </script>
</body>
</html>
