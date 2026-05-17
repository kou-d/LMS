<?php
// admin/search.php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../config/database.php';

$q = trim($_GET['q'] ?? '');
$bookResults = [];
$userResults = [];

if ($q !== '') {
    $likeQ = "%$q%";
    
    // Search Books
    $stmtBooks = $pdo->prepare("
        SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE b.title LIKE ? OR b.isbn LIKE ? 
        LIMIT 10
    ");
    $stmtBooks->execute([$likeQ, $likeQ]);
    $bookResults = $stmtBooks->fetchAll(PDO::FETCH_ASSOC);

    // Search Users
    $stmtUsers = $pdo->prepare("
        SELECT * FROM users 
        WHERE (full_name LIKE ? OR email LIKE ? OR card_number LIKE ?) AND role = 'READER' 
        LIMIT 10
    ");
    $stmtUsers->execute([$likeQ, $likeQ, $likeQ]);
    $userResults = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Kết quả tìm kiếm - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">
    <?php 
    include_once __DIR__ . '/includes/sidebar.php';
    include_once __DIR__ . '/includes/topbar.php';
    ?>

    <main class="ml-[280px] pt-32 p-8 md:p-12 transition-all duration-300">
        <div class="mb-12">
            <h1 class="text-3xl font-black text-text-main tracking-tight mb-2">Kết quả tìm kiếm cho: "<?= htmlspecialchars($q) ?>"</h1>
            <p class="text-text-sub font-medium italic">Tìm thấy <?= count($bookResults) ?> sách và <?= count($userResults) ?> độc giả.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <!-- Book Results -->
            <section>
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-primary">menu_book</span>
                    <h2 class="text-xl font-black text-text-main uppercase tracking-widest">Sách (<?= count($bookResults) ?>)</h2>
                </div>
                
                <?php if (empty($bookResults)): ?>
                    <div class="bg-white p-8 rounded-2xl border border-dashed border-border text-center text-text-sub">
                        Không tìm thấy sách nào khớp với từ khóa.
                    </div>
                <?php else: ?>
                    <div class="flex flex-col gap-4">
                        <?php foreach ($bookResults as $book): ?>
                            <a href="books/index.php?q=<?= urlencode($book['isbn']) ?>" class="bg-white p-4 rounded-2xl border border-border hover:shadow-card-hover hover:border-primary transition-all flex items-center gap-4 group">
                                <div class="w-12 h-16 bg-slate-50 rounded-lg overflow-hidden flex-shrink-0 border border-border">
                                    <img src="<?= $baseUrl ?>/uploads/covers/<?= $book['cover_image'] ?: 'default_cover.jpg' ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform">
                                </div>
                                <div>
                                    <h3 class="font-bold text-text-main group-hover:text-primary transition-colors"><?= htmlspecialchars($book['title']) ?></h3>
                                    <p class="text-xs text-text-sub uppercase tracking-wider font-black opacity-60"><?= htmlspecialchars($book['category_name'] ?: 'Chưa phân loại') ?> • ISBN: <?= htmlspecialchars($book['isbn']) ?></p>
                                </div>
                                <span class="material-symbols-outlined ml-auto text-text-sub opacity-0 group-hover:opacity-100 transition-all">arrow_forward</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- User Results -->
            <section>
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-primary">group</span>
                    <h2 class="text-xl font-black text-text-main uppercase tracking-widest">Độc giả (<?= count($userResults) ?>)</h2>
                </div>

                <?php if (empty($userResults)): ?>
                    <div class="bg-white p-8 rounded-2xl border border-dashed border-border text-center text-text-sub">
                        Không tìm thấy độc giả nào khớp với từ khóa.
                    </div>
                <?php else: ?>
                    <div class="flex flex-col gap-4">
                        <?php foreach ($userResults as $user): ?>
                            <a href="users/index.php?q=<?= urlencode($user['card_number'] ?: $user['full_name']) ?>" class="bg-white p-4 rounded-2xl border border-border hover:shadow-card-hover hover:border-primary transition-all flex items-center gap-4 group">
                                <div class="w-12 h-12 bg-primary/10 text-primary rounded-full flex items-center justify-center font-black text-lg flex-shrink-0">
                                    <?= mb_substr($user['full_name'], 0, 1) ?>
                                </div>
                                <div>
                                    <h3 class="font-bold text-text-main group-hover:text-primary transition-colors"><?= htmlspecialchars($user['full_name']) ?></h3>
                                    <p class="text-xs text-text-sub uppercase tracking-wider font-black opacity-60"><?= htmlspecialchars($user['card_number'] ?: 'Chưa có thẻ') ?> • <?= htmlspecialchars($user['email']) ?></p>
                                </div>
                                <span class="material-symbols-outlined ml-auto text-text-sub opacity-0 group-hover:opacity-100 transition-all">arrow_forward</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
