<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reader_id = $_POST['reader_id'] ?? null;
    $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'));
    $book_copy_ids = $_POST['book_copy_ids'] ?? [];

    if (!$reader_id) {
        $error = 'Vui lòng chọn độc giả.';
    } elseif (empty($book_copy_ids)) {
        $error = 'Vui lòng chọn ít nhất 1 cuốn sách.';
    } elseif (count($book_copy_ids) > 5) {
        $error = 'Mỗi giao dịch mượn tối đa 5 cuốn sách.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Create transaction
            $borrowed_by = $_SESSION['user_id'];
            $stmt = $pdo->prepare("INSERT INTO borrow_transactions (reader_id, borrowed_by, borrow_date, status, created_at) VALUES (?, ?, NOW(), 'BORROWING', NOW())");
            $stmt->execute([$reader_id, $borrowed_by]);
            $transaction_id = $pdo->lastInsertId();

            // 2. Insert details & update book status
            $stmtDetail = $pdo->prepare("INSERT INTO borrow_transaction_details (transaction_id, book_copy_id, status, due_date) VALUES (?, ?, 'BORROWING', ?)");
            $stmtUpdateBook = $pdo->prepare("UPDATE book_copies SET status = 'BORROWED' WHERE id = ?");

            foreach ($book_copy_ids as $copy_id) {
                // Ensure the copy is still available to avoid race conditions
                $stmtCheck = $pdo->prepare("SELECT status FROM book_copies WHERE id = ? FOR UPDATE");
                $stmtCheck->execute([$copy_id]);
                $copyStatus = $stmtCheck->fetchColumn();
                if ($copyStatus !== 'AVAILABLE') {
                    throw new Exception('Một trong các cuốn sách được chọn không còn khả dụng.');
                }

                $stmtDetail->execute([$transaction_id, $copy_id, $due_date]);
                $stmtUpdateBook->execute([$copy_id]);
            }

            $pdo->commit();
            // Note: Currently no flash message UI in index.php, but let's set it anyway
            $_SESSION['flash_success'] = "Tạo giao dịch thành công (Mã: #TRX-$transaction_id).";
            header("Location: index.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Lỗi: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
    <title>Tạo Mượn Sách - Thư Viện Admin</title>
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
            <span class="material-symbols-outlined text-[20px]" data-icon="arrow_back">arrow_back</span> Quay lại
        </a>
    </div>

    <?php if ($error): ?>
    <div class="mb-6 p-4 bg-error-container text-on-error-container rounded-xl flex items-center gap-3 border border-error/20 shadow-sm">
        <span class="material-symbols-outlined">error</span>
        <span class="font-body-md"><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" id="createForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Cột Trái: Form Tìm kiếm & Thông tin chung -->
        <div class="lg:col-span-7 flex flex-col gap-6">
            
            <!-- Thông tin Mượn -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <h3 class="font-title-md text-title-md font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">calendar_month</span> Thời hạn mượn
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-on-surface-variant mb-1">Ngày mượn</label>
                        <input type="text" disabled value="<?= date('d/m/Y') ?>" class="w-full bg-surface-container border border-outline-variant rounded-xl px-4 py-2 text-sm outline-none opacity-70">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-on-surface-variant mb-1">Hạn trả (Mặc định 14 ngày)</label>
                        <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                    </div>
                </div>
            </div>

            <!-- Tìm Độc giả -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <h3 class="font-title-md text-title-md font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">person_search</span> 1. Chọn Độc Giả
                </h3>
                
                <div class="relative">
                    <div class="relative w-full">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant" data-icon="search">search</span>
                        <input type="text" id="userSearchInput" class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl font-body-md focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="Tìm theo Mã thẻ, Tên, Email...">
                    </div>
                    
                    <!-- User Search Results Dropdown -->
                    <div id="userSearchResults" class="absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-lg border border-outline-variant z-10 max-h-60 overflow-y-auto hidden">
                        <!-- JS renders here -->
                    </div>
                </div>

                <!-- Selected User Display -->
                <div id="selectedUserCard" class="mt-4 hidden p-4 border border-primary/30 bg-primary/5 rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-primary/20 flex items-center justify-center text-primary font-bold text-xl">
                            <span id="selectedUserInitial"></span>
                        </div>
                        <div>
                            <p id="selectedUserName" class="font-label-lg font-bold text-on-surface"></p>
                            <p id="selectedUserCode" class="font-body-sm text-on-surface-variant"></p>
                        </div>
                    </div>
                    <button type="button" onclick="clearSelectedUser()" class="p-2 text-error hover:bg-error/10 rounded-full transition-colors">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                    <input type="hidden" name="reader_id" id="readerIdInput" required>
                </div>
            </div>

            <!-- Tìm Sách -->
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant p-6">
                <h3 class="font-title-md text-title-md font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">library_add</span> 2. Thêm Sách
                </h3>
                
                <div class="relative">
                    <div class="relative w-full">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant" data-icon="search">search</span>
                        <input type="text" id="bookSearchInput" class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-xl font-body-md focus:ring-2 focus:ring-primary/20 outline-none transition-all" placeholder="Tìm tên sách hoặc mã bản sao...">
                    </div>
                    
                    <!-- Book Search Results Dropdown -->
                    <div id="bookSearchResults" class="absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-lg border border-outline-variant z-10 max-h-80 overflow-y-auto hidden">
                        <!-- JS renders here -->
                    </div>
                </div>
            </div>
            
        </div>

        <!-- Cột Phải: Giỏ Sách (Cart) -->
        <div class="lg:col-span-5 sticky top-24">
            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant overflow-hidden flex flex-col h-[calc(100vh-140px)]">
                <div class="p-4 border-b border-outline-variant bg-surface-container-low flex justify-between items-center">
                    <h3 class="font-title-md font-bold flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">shopping_cart</span> Giỏ Sách
                    </h3>
                    <span class="px-2 py-1 bg-primary text-on-primary rounded-full text-xs font-bold"><span id="cartCount">0</span>/5</span>
                </div>
                
                <div class="flex-1 overflow-y-auto p-4 flex flex-col gap-3" id="cartContainer">
                    <div id="emptyCart" class="text-center text-on-surface-variant mt-10">
                        <span class="material-symbols-outlined text-4xl mb-2 opacity-50">shopping_basket</span>
                        <p class="text-sm">Chưa có cuốn sách nào được chọn.</p>
                    </div>
                    <!-- JS renders selected books here -->
                </div>

                <div class="p-4 border-t border-outline-variant bg-surface-container-lowest">
                    <button type="submit" id="submitBtn" disabled class="w-full py-3 bg-primary text-on-primary rounded-xl font-label-lg font-bold hover:brightness-110 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        Hoàn tất tạo giao dịch
                    </button>
                </div>
            </div>
        </div>
    </form>
</main>

<script>
// State
let selectedUser = null;
let cart = []; // Array of book copy objects

// DOM Elements
const userSearchInput = document.getElementById('userSearchInput');
const userSearchResults = document.getElementById('userSearchResults');
const selectedUserCard = document.getElementById('selectedUserCard');
const readerIdInput = document.getElementById('readerIdInput');

const bookSearchInput = document.getElementById('bookSearchInput');
const bookSearchResults = document.getElementById('bookSearchResults');

const cartContainer = document.getElementById('cartContainer');
const cartCount = document.getElementById('cartCount');
const emptyCart = document.getElementById('emptyCart');
const submitBtn = document.getElementById('submitBtn');
const createForm = document.getElementById('createForm');

// Utility: Debounce function
function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

// User Search Logic
userSearchInput.addEventListener('input', debounce(async (e) => {
    const q = e.target.value.trim();
    if (q.length < 2) {
        userSearchResults.classList.add('hidden');
        return;
    }

    try {
        const res = await fetch(`api_search.php?type=user&q=${encodeURIComponent(q)}`);
        const users = await res.json();
        renderUserResults(users);
    } catch (err) {
        console.error("Lỗi tìm kiếm độc giả", err);
    }
}, 300));

function renderUserResults(users) {
    if (users.length === 0) {
        userSearchResults.innerHTML = '<div class="p-4 text-sm text-on-surface-variant text-center">Không tìm thấy độc giả hợp lệ.</div>';
    } else {
        userSearchResults.innerHTML = users.map(u => `
            <div onclick="selectUser(${u.id}, '${u.full_name}', '${u.reader_code}')" class="p-3 border-b border-outline-variant/30 hover:bg-surface-container-low cursor-pointer flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold">
                    ${u.full_name.charAt(0).toUpperCase()}
                </div>
                <div>
                    <p class="font-label-md font-bold text-on-surface">${u.full_name}</p>
                    <p class="text-xs text-on-surface-variant">${u.reader_code} ${u.email ? '- ' + u.email : ''}</p>
                </div>
            </div>
        `).join('');
    }
    userSearchResults.classList.remove('hidden');
}

function selectUser(id, name, code) {
    selectedUser = { id, name, code };
    userSearchResults.classList.add('hidden');
    userSearchInput.value = '';
    
    document.getElementById('selectedUserInitial').innerText = name.charAt(0).toUpperCase();
    document.getElementById('selectedUserName').innerText = name;
    document.getElementById('selectedUserCode').innerText = code;
    readerIdInput.value = id;
    
    selectedUserCard.classList.remove('hidden');
    userSearchInput.parentElement.classList.add('hidden');
    validateForm();
}

window.clearSelectedUser = function() {
    selectedUser = null;
    readerIdInput.value = '';
    selectedUserCard.classList.add('hidden');
    userSearchInput.parentElement.classList.remove('hidden');
    userSearchInput.focus();
    validateForm();
}

// Book Search Logic
bookSearchInput.addEventListener('input', debounce(async (e) => {
    const q = e.target.value.trim();
    if (q.length < 2) {
        bookSearchResults.classList.add('hidden');
        return;
    }

    try {
        const res = await fetch(`api_search.php?type=book&q=${encodeURIComponent(q)}`);
        const books = await res.json();
        renderBookResults(books);
    } catch (err) {
        console.error("Lỗi tìm kiếm sách", err);
    }
}, 300));

function renderBookResults(books) {
    if (books.length === 0) {
        bookSearchResults.innerHTML = '<div class="p-4 text-sm text-on-surface-variant text-center">Không tìm thấy sách hoặc đã hết bản sao.</div>';
    } else {
        bookSearchResults.innerHTML = books.map(b => {
            // Check if already in cart
            const inCart = cart.some(c => c.copy_id == b.copy_id);
            const actionBtn = inCart 
                ? `<span class="text-xs font-bold text-emerald-600 flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">check</span>Đã chọn</span>`
                : `<button type="button" onclick='addToCart(${JSON.stringify(b)})' class="px-3 py-1 bg-primary text-on-primary rounded text-xs font-bold hover:brightness-110">Thêm</button>`;
                
            return `
            <div class="p-3 border-b border-outline-variant/30 hover:bg-surface-container-low flex justify-between items-center gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-14 bg-surface-container rounded border border-outline-variant/30 flex-shrink-0 flex items-center justify-center text-on-surface-variant overflow-hidden">
                        ${b.cover_image ? `<img src="${b.cover_image.startsWith('http') ? b.cover_image : '../../assets/uploads/'+b.cover_image}" class="w-full h-full object-cover">` : '<span class="material-symbols-outlined text-[20px]">menu_book</span>'}
                    </div>
                    <div>
                        <p class="font-label-md font-bold text-on-surface line-clamp-1">${b.title}</p>
                        <p class="text-[11px] text-on-surface-variant">Mã barcode: <b>${b.barcode}</b></p>
                    </div>
                </div>
                <div>${actionBtn}</div>
            </div>
            `;
        }).join('');
    }
    bookSearchResults.classList.remove('hidden');
}

window.addToCart = function(bookData) {
    if (cart.length >= 5) {
        alert("Chỉ được mượn tối đa 5 cuốn sách trong 1 giao dịch!");
        return;
    }
    cart.push(bookData);
    bookSearchResults.classList.add('hidden');
    bookSearchInput.value = '';
    renderCart();
    validateForm();
}

window.removeFromCart = function(copy_id) {
    cart = cart.filter(c => c.copy_id != copy_id);
    renderCart();
    validateForm();
}

function renderCart() {
    cartCount.innerText = cart.length;
    
    // Remove all dynamically added inputs first
    document.querySelectorAll('.cart-item-input').forEach(el => el.remove());

    if (cart.length === 0) {
        emptyCart.classList.remove('hidden');
        document.querySelectorAll('.cart-item').forEach(el => el.remove());
        return;
    }
    
    emptyCart.classList.add('hidden');
    
    // Clear existing rendered items
    document.querySelectorAll('.cart-item').forEach(el => el.remove());
    
    // Render items
    cart.forEach(item => {
        const div = document.createElement('div');
        div.className = 'cart-item flex items-center justify-between p-3 border border-outline-variant rounded-xl bg-white';
        div.innerHTML = `
            <div class="flex items-center gap-3">
                <div class="w-10 h-14 bg-surface-container rounded border border-outline-variant/30 flex-shrink-0 flex items-center justify-center text-on-surface-variant overflow-hidden">
                    ${item.cover_image ? `<img src="${item.cover_image.startsWith('http') ? item.cover_image : '../../assets/uploads/'+item.cover_image}" class="w-full h-full object-cover">` : '<span class="material-symbols-outlined text-[20px]">menu_book</span>'}
                </div>
                <div>
                    <p class="font-label-md font-bold text-on-surface line-clamp-1">${item.title}</p>
                    <p class="text-[11px] text-on-surface-variant">Mã barcode: <b>${item.barcode}</b></p>
                </div>
            </div>
            <button type="button" onclick="removeFromCart(${item.copy_id})" class="p-1.5 text-error hover:bg-error/10 rounded-lg transition-colors" title="Xóa">
                <span class="material-symbols-outlined text-[20px]">delete</span>
            </button>
        `;
        cartContainer.appendChild(div);
        
        // Add hidden input to form
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'book_copy_ids[]';
        input.value = item.copy_id;
        input.className = 'cart-item-input';
        createForm.appendChild(input);
    });
}

function validateForm() {
    if (selectedUser && cart.length > 0) {
        submitBtn.disabled = false;
    } else {
        submitBtn.disabled = true;
    }
}

// Close dropdowns on click outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('#userSearchInput') && !e.target.closest('#userSearchResults')) {
        userSearchResults.classList.add('hidden');
    }
    if (!e.target.closest('#bookSearchInput') && !e.target.closest('#bookSearchResults')) {
        bookSearchResults.classList.add('hidden');
    }
});
</script>
</main>
</body>
</html>
