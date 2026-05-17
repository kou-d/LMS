<?php
// admin/categories/index.php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

// --- XỬ LÝ ACTIONS ---
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name) {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                $message = "Đã thêm danh mục '$name' thành công.";
            } catch (PDOException $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($id && $name) {
            try {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $description, $id]);
                $message = "Đã cập nhật danh mục thành công.";
            } catch (PDOException $e) {
                $error = "Lỗi cập nhật: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        if ($id) {
            try {
                // Kiểm tra xem có sách nào thuộc danh mục này không
                $check = $pdo->prepare("SELECT COUNT(*) FROM books WHERE category_id = ?");
                $check->execute([$id]);
                if ($check->fetchColumn() > 0) {
                    $error = "Không thể xóa danh mục này vì vẫn còn sách thuộc về nó.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = "Đã xóa danh mục thành công.";
                }
            } catch (PDOException $e) {
                $error = "Lỗi xóa: " . $e->getMessage();
            }
        }
    }
}

// --- LẤY DỮ LIỆU THỐNG KÊ ---
$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

// Thể loại mượn nhiều nhất
$topCategoryQuery = "
    SELECT c.name, COUNT(b.id) as cnt 
    FROM categories c 
    LEFT JOIN books b ON c.id = b.category_id 
    GROUP BY c.id 
    ORDER BY cnt DESC 
    LIMIT 1
";
$topCategoryData = $pdo->query($topCategoryQuery)->fetch(PDO::FETCH_ASSOC);
$topCategoryName = $topCategoryData['name'] ?? 'N/A';
$topCategoryCount = $topCategoryData['cnt'] ?? 0;

$uncategorizedCount = $pdo->query("SELECT COUNT(*) FROM books WHERE category_id IS NULL")->fetchColumn();

// --- LẤY DANH SÁCH CATEGORIES VỚI BỘ LỌC ---
$sort = $_GET['sort'] ?? 'name_asc';
$orderBy = "c.name ASC";
if ($sort === 'books_desc') {
    $orderBy = "book_count DESC";
}

$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM books b WHERE b.category_id = c.id) as book_count 
    FROM categories c 
    ORDER BY $orderBy
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
    <title>Quản lý Danh mục Sách - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-surface">

<?php 
// Includes Sidebar
include_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- TopAppBar Shell -->
<?php 
// Includes Topbar
include_once __DIR__ . '/../includes/topbar.php';
?>

<!-- Main Content Canvas -->
<main class="ml-[280px] pt-32 min-h-screen p-container-padding">
    
    <!-- Flash Messages -->
    <?php if ($message): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl mb-6 flex items-center gap-3 animate-bounce">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span><?= htmlspecialchars($message) ?></span>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="bg-error-container border border-error/20 text-on-error-container px-4 py-3 rounded-xl mb-6 flex items-center gap-3">
        <span class="material-symbols-outlined text-error">error</span>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <!-- Header Section -->
    <section class="mb-stack-lg">
        <div class="flex justify-between items-end">
            <div>
                <h2 class="text-headline-lg font-bold text-on-surface mb-1">Quản lý Danh mục Sách</h2>
                <p class="text-body-md text-on-surface-variant">Tổ chức và quản lý các phân loại sách trong hệ thống thư viện.</p>
            </div>
            <button onclick="openAddModal()" class="flex items-center gap-2 bg-primary text-on-primary px-stack-md py-stack-sm rounded-xl font-label-md shadow-sm hover:brightness-110 transition-all active:scale-[0.98]">
                <span class="material-symbols-outlined">add</span>
                Thêm danh mục mới
            </button>
        </div>
    </section>

    <!-- Stats Bento Grid -->
    <section class="grid grid-cols-3 gap-gutter mb-stack-lg">
        <!-- Tổng số thể loại -->
        <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
            <p class="text-label-md text-on-surface-variant mb-1">Tổng số thể loại</p>
            <h3 class="text-headline-lg font-bold text-primary"><?= number_format($totalCategories) ?></h3>
        </div>

        <!-- Nhiều sách nhất -->
        <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
            <p class="text-label-md text-on-surface-variant mb-1">Nhiều sách nhất</p>
            <h3 class="text-headline-lg font-bold text-on-surface truncate"><?= htmlspecialchars($topCategoryName) ?></h3>
        </div>

        <!-- Chưa phân loại -->
        <div class="bg-white p-6 rounded-xl border border-outline-variant/30 shadow-sm">
            <p class="text-label-md text-on-surface-variant mb-1">Chưa phân loại</p>
            <h3 class="text-headline-lg font-bold text-error"><?= number_format($uncategorizedCount) ?></h3>
        </div>
    </section>

    <!-- Table Controls -->
    <div class="bg-surface-container-low p-stack-sm rounded-t-xl border-x border-t border-outline-variant/30 flex flex-wrap gap-stack-md items-center justify-between">
        <form method="GET" class="flex gap-stack-sm">
            <div class="relative">
                <select name="status" onchange="this.form.submit()" class="appearance-none bg-white border border-outline-variant rounded-lg pl-3 pr-10 py-2 font-body-sm text-on-surface focus:ring-primary focus:border-primary">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" <?= ($_GET['status'] ?? '') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                </select>
                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-outline text-sm">expand_more</span>
            </div>
            <div class="relative">
                <select name="sort" onchange="this.form.submit()" class="appearance-none bg-white border border-outline-variant rounded-lg pl-3 pr-10 py-2 font-body-sm text-on-surface focus:ring-primary focus:border-primary">
                    <option value="name_asc" <?= ($sort ?? '') === 'name_asc' ? 'selected' : '' ?>>Sắp xếp theo: Tên (A-Z)</option>
                    <option value="books_desc" <?= ($sort ?? '') === 'books_desc' ? 'selected' : '' ?>>Sắp xếp theo: Số lượng sách</option>
                </select>
                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-outline text-sm">sort</span>
            </div>
        </form>
        <div class="text-label-sm text-on-surface-variant">
            Hiển thị <?= count($categories) ?> danh mục hiện có
        </div>
    </div>

    <!-- Main Data Table -->
    <div class="bg-white rounded-b-xl shadow-sm border border-outline-variant/30 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant/30">
                    <th class="px-gutter py-4 font-label-md text-label-md text-on-surface-variant">Tên danh mục</th>
                    <th class="px-gutter py-4 font-label-md text-label-md text-on-surface-variant">Mô tả</th>
                    <th class="px-gutter py-4 font-label-md text-label-md text-on-surface-variant">Số lượng đầu sách</th>
                    <th class="px-gutter py-4 font-label-md text-label-md text-on-surface-variant">Trạng thái</th>
                    <th class="px-gutter py-4 font-label-md text-label-md text-on-surface-variant text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/20">
                <?php foreach ($categories as $cat): ?>
                <tr class="hover:bg-surface-container-lowest transition-colors group">
                    <td class="px-gutter py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded bg-primary-fixed flex items-center justify-center text-primary group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined">menu_book</span>
                            </div>
                            <div>
                                <p class="font-label-md text-on-surface"><?= htmlspecialchars($cat['name']) ?></p>
                                <p class="text-body-sm text-on-surface-variant">ID: CAT-<?= str_pad($cat['id'], 3, '0', STR_PAD_LEFT) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-gutter py-4 font-body-md text-on-surface-variant">
                        <div class="max-w-xs truncate" title="<?= htmlspecialchars($cat['description']) ?>">
                            <?= htmlspecialchars($cat['description'] ?: 'Không có mô tả') ?>
                        </div>
                    </td>
                    <td class="px-gutter py-4 font-body-md text-on-surface">
                        <span class="font-bold text-primary"><?= number_format($cat['book_count']) ?></span> sách
                    </td>
                    <td class="px-gutter py-4">
                        <span class="px-3 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed-variant text-label-sm font-medium">Hoạt động</span>
                    </td>
                    <td class="px-gutter py-4 text-right">
                        <div class="flex justify-end gap-2">
                            <button onclick="openEditModal(<?= $cat['id'] ?>, '<?= addslashes(htmlspecialchars($cat['name'])) ?>', '<?= addslashes(htmlspecialchars($cat['description'])) ?>')" 
                                    class="p-2 text-on-surface-variant hover:bg-surface-container-low rounded-lg transition-colors" title="Chỉnh sửa">
                                <span class="material-symbols-outlined text-[20px]">edit</span>
                            </button>
                            <button onclick="confirmDelete(<?= $cat['id'] ?>, '<?= addslashes(htmlspecialchars($cat['name'])) ?>')" 
                                    class="p-2 text-error hover:bg-error-container/20 rounded-lg transition-colors" title="Xóa">
                                <span class="material-symbols-outlined text-[20px]">delete</span>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                <tr>
                    <td colspan="5" class="px-gutter py-12 text-center text-on-surface-variant">
                        Chưa có danh mục nào được tạo.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div class="px-gutter py-4 flex items-center justify-between border-t border-outline-variant/30 bg-surface-container-lowest">
            <button class="flex items-center gap-1 px-3 py-1 rounded border border-outline-variant text-label-sm text-on-surface-variant hover:bg-surface-container-low disabled:opacity-50" disabled="">
                <span class="material-symbols-outlined text-sm">chevron_left</span> Trước
            </button>
            <div class="flex gap-1">
                <button class="w-8 h-8 rounded bg-primary text-on-primary text-label-sm">1</button>
            </div>
            <button class="flex items-center gap-1 px-3 py-1 rounded border border-outline-variant text-label-sm text-on-surface-variant hover:bg-surface-container-low disabled:opacity-50" disabled="">
                Sau <span class="material-symbols-outlined text-sm">chevron_right</span>
            </button>
        </div>
    </div>
</main>

<!-- Add/Edit Modal -->
<div id="categoryModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden flex flex-col">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low">
            <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-on-primary text-sm" id="modalIcon">add</span>
            </div>
            <h3 class="font-headline-md text-headline-md text-on-surface flex-1" id="modalTitle">Thêm danh mục mới</h3>
            <button onclick="closeModal()" class="p-1.5 hover:bg-surface-container rounded-lg transition-colors text-on-surface-variant">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form action="index.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" id="modalAction" value="add">
            <input type="hidden" name="id" id="categoryId" value="">
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="cat_name">Tên danh mục <span class="text-error">*</span></label>
                <input type="text" id="cat_name" name="name" required placeholder="VD: Kinh tế & Đầu tư"
                    class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="cat_desc">Mô tả</label>
                <textarea id="cat_desc" name="description" rows="3" placeholder="Mô tả ngắn gọn về danh mục này..."
                    class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary transition-all resize-none"></textarea>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal()" class="flex-1 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
                <button type="submit" class="flex-1 py-2.5 bg-primary text-on-primary rounded-xl font-label-md hover:opacity-90 shadow-sm transition-all active:scale-[0.98]">Lưu thông tin</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirm Dialog -->
<div id="deleteModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
        <div class="flex flex-col items-center text-center gap-3">
            <div class="w-14 h-14 rounded-full bg-error-container flex items-center justify-center">
                <span class="material-symbols-outlined text-error text-2xl">delete_forever</span>
            </div>
            <h3 class="font-headline-md text-headline-md text-on-surface">Xác nhận xóa</h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant" id="deleteModalText">Bạn có chắc muốn xóa danh mục này?</p>
            <p class="text-[11px] text-error bg-error/5 px-2 py-1 rounded">Thao tác này chỉ thực hiện được nếu không còn sách nào thuộc danh mục.</p>
        </div>
        <form action="index.php" method="POST" class="flex gap-3 mt-6">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId" value="">
            <button type="button" onclick="closeDeleteModal()" class="flex-1 py-2.5 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md hover:bg-surface-container-high transition-colors">Hủy</button>
            <button type="submit" class="flex-1 py-2.5 bg-error text-on-error rounded-xl font-label-md hover:brightness-110 transition-all active:scale-[0.98]">Xác nhận xóa</button>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').textContent = 'Thêm danh mục mới';
        document.getElementById('modalIcon').textContent = 'add';
        document.getElementById('modalAction').value = 'add';
        document.getElementById('categoryId').value = '';
        document.getElementById('cat_name').value = '';
        document.getElementById('cat_desc').value = '';
        document.getElementById('categoryModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function openEditModal(id, name, desc) {
        document.getElementById('modalTitle').textContent = 'Chỉnh sửa danh mục';
        document.getElementById('modalIcon').textContent = 'edit';
        document.getElementById('modalAction').value = 'update';
        document.getElementById('categoryId').value = id;
        document.getElementById('cat_name').value = name;
        document.getElementById('cat_desc').value = desc;
        document.getElementById('categoryModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        document.getElementById('categoryModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function confirmDelete(id, name) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteModalText').textContent = `Bạn có chắc muốn xóa danh mục "${name}"?`;
        document.getElementById('deleteModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') { closeModal(); closeDeleteModal(); }
    });
</script>

</body>
</html>
