<?php
// reader/checkout.php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['READER']);
require_once __DIR__ . '/../config/database.php';

$isLoggedIn = isLoggedIn();
$userName = getCurrentUserFullName();
$userId = $_SESSION['user_id'];

$cart = $_SESSION['borrow_cart'] ?? [];
$totalItems = array_sum(array_column($cart, 'quantity'));
$totalAmount = 0;
foreach ($cart as $item) {
    $totalAmount += $item['price'] * $item['quantity'];
}

// Handle Purchase Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_purchase'])) {
    if (empty($cart)) {
        $error = 'Giỏ hàng của bạn đang trống.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Create Sales Transaction
            $stmtTrans = $pdo->prepare("INSERT INTO sales_transactions (reader_id, total_amount, sale_date, status) VALUES (?, ?, NOW(), 'COMPLETED')");
            $stmtTrans->execute([$userId, $totalAmount]);
            $transactionId = $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("INSERT INTO sales_transaction_details (transaction_id, book_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmtUpdateCopy = $pdo->prepare("UPDATE book_copies SET status = 'SOLD' WHERE id = ?");

            foreach ($cart as $item) {
                $bookId = $item['book_id'];
                $qty = $item['quantity'];
                $subtotal = $item['price'] * $qty;

                $stmtDetail->execute([$transactionId, $bookId, $qty, $item['price'], $subtotal]);

                // Find available copies for this book to mark as SOLD
                $stmtCopies = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = ? AND status = 'AVAILABLE' LIMIT ?");
                $stmtCopies->execute([$bookId, $qty]);
                $copies = $stmtCopies->fetchAll();

                if (count($copies) < $qty) {
                    throw new Exception("Sách «{$item['title']}» không còn đủ bản sao để bán.");
                }

                foreach ($copies as $copy) {
                    $stmtUpdateCopy->execute([$copy['id']]);
                }
            }

            $pdo->commit();

            // 6. Gửi thông báo cho người dùng
            $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'SYSTEM')");
            $stmtNotif->execute([
                $userId,
                'Mua sách thành công!',
                "Đơn hàng #INV-$transactionId của bạn trị giá " . number_format($totalAmount) . "đ đã được thanh toán thành công. Cảm ơn bạn đã mua sách tại thư viện!"
            ]);

            $_SESSION['borrow_cart'] = []; // Clear cart
            $_SESSION['flash_success'] = "Mua sách thành công! Mã hóa đơn: #INV-$transactionId";
            header("Location: history.php"); 
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <?php include_once __DIR__ . '/../includes/header_meta.php'; ?>
    <title>Xác Nhận Mua Sách - Thư Viện</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FB; color: #1E293B; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background text-text-main min-h-screen">

<?php 
$navBase = '../';
$activePage = 'checkout';
include_once __DIR__ . '/../includes/public_navbar.php'; 
?>

<main class="max-w-6xl mx-auto px-6 md:px-12 py-12">
    <div class="mb-12">
        <h1 class="text-4xl font-black text-text-main tracking-tight mb-2">Xác Nhận Đơn Hàng</h1>
        <p class="text-text-sub text-lg font-medium">Vui lòng kiểm tra kỹ các đầu sách trước khi tiến hành thanh toán.</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="mb-10 p-5 bg-red-50 border border-red-100 text-red-700 rounded-2xl flex items-center gap-4 animate-in shadow-sm">
            <span class="material-symbols-outlined text-red-500">error</span>
            <span class="font-bold text-sm"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col lg:flex-row gap-12">
        <!-- Cart List -->
        <div class="flex-grow space-y-6">
            <?php if (empty($cart)): ?>
                <div class="bg-white p-20 rounded-card border border-border text-center shadow-header animate-in">
                    <div class="w-24 h-24 bg-slate-50 text-slate-200 rounded-full flex items-center justify-center mx-auto mb-8">
                        <span class="material-symbols-outlined text-6xl">shopping_cart_off</span>
                    </div>
                    <h3 class="text-2xl font-black text-text-main mb-3">Giỏ hàng của bạn đang trống</h3>
                    <p class="text-text-sub mb-10 font-medium">Hãy khám phá kho sách khổng lồ của chúng tôi và chọn cho mình những cuốn sách yêu thích.</p>
                    <a href="../index.php" class="inline-flex items-center gap-2 px-10 py-4 bg-primary text-white font-black rounded-2xl hover:bg-primary-hover shadow-xl shadow-primary/20 transition-all uppercase text-xs tracking-widest">
                        Tiếp tục mua sắm
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-card border border-border shadow-header overflow-hidden">
                    <div class="px-8 py-5 bg-slate-50 border-b border-border">
                        <h3 class="font-black text-xs uppercase tracking-widest text-text-main">Danh sách sản phẩm (<?php echo count($cart); ?>)</h3>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <?php foreach ($cart as $item): ?>
                            <div class="p-8 flex justify-between items-center group hover:bg-slate-50/50 transition-colors">
                                <div class="flex items-center gap-8">
                                    <div class="w-20 h-28 bg-white border border-border rounded-xl shadow-sm flex items-center justify-center text-slate-200 overflow-hidden shrink-0">
                                        <span class="material-symbols-outlined text-4xl">menu_book</span>
                                    </div>
                                    <div>
                                        <h4 class="text-xl font-black text-text-main group-hover:text-primary transition-colors mb-2"><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <p class="text-primary font-black text-lg"><?php echo number_format($item['price']); ?>đ</p>
                                        <div class="flex items-center gap-4 mt-4 bg-white border border-border rounded-xl p-1.5 w-fit shadow-sm">
                                            <button type="button" onclick="updateQuantity(<?php echo $item['book_id']; ?>, <?php echo $item['quantity'] - 1; ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-50 text-text-main hover:bg-primary hover:text-white transition-all font-black" <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>−</button>
                                            <span class="w-8 text-center font-black text-text-main text-sm"><?php echo $item['quantity']; ?></span>
                                            <button type="button" onclick="updateQuantity(<?php echo $item['book_id']; ?>, <?php echo $item['quantity'] + 1; ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-50 text-text-main hover:bg-primary hover:text-white transition-all font-black">+</button>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" onclick="removeItem(<?php echo $item['book_id']; ?>)" class="w-12 h-12 flex items-center justify-center text-text-sub hover:text-red-500 hover:bg-red-50 rounded-2xl transition-all border border-border/40 group-hover:border-red-100">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary & Action -->
        <div class="w-full lg:w-96 shrink-0 space-y-6">
            <div class="bg-white p-10 rounded-card border border-border shadow-header sticky top-28">
                <h3 class="text-xs font-black text-text-main uppercase tracking-widest mb-10 flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary text-xl">receipt_long</span>
                    Thông Tin Thanh Toán
                </h3>
                
                <div class="space-y-6 mb-10">
                    <div class="flex justify-between items-center text-sm font-medium">
                        <span class="text-text-sub">Tạm tính (<?php echo $totalItems; ?> cuốn)</span>
                        <span class="font-black text-text-main"><?php echo number_format($totalAmount); ?>đ</span>
                    </div>
                    <div class="flex justify-between items-center text-sm font-medium">
                        <span class="text-text-sub">Phí vận chuyển</span>
                        <span class="font-black text-emerald-600">MIỄN PHÍ</span>
                    </div>
                    <div class="pt-6 border-t border-slate-100 flex justify-between items-end">
                        <span class="text-xs font-black text-text-main uppercase tracking-widest">Tổng cộng</span>
                        <span class="font-black text-primary text-3xl tracking-tight"><?php echo number_format($totalAmount); ?>đ</span>
                    </div>
                </div>

                <form method="POST">
                    <button type="submit" name="confirm_purchase" 
                        <?php echo (!empty($cart)) ? '' : 'disabled'; ?>
                        class="w-full py-5 bg-gradient-to-tr from-primary to-blue-500 text-white font-black rounded-2xl shadow-xl shadow-primary/30 hover:scale-[1.02] transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-3 text-xs uppercase tracking-widest">
                        <span class="material-symbols-outlined text-lg">payments</span>
                        Xác Nhận & Thanh Toán
                    </button>
                </form>
                
                <div class="mt-8 flex items-center justify-center gap-2 text-[10px] text-text-sub font-black uppercase tracking-widest">
                    <span class="material-symbols-outlined text-xs">verified_user</span>
                    Thanh toán bảo mật 256-bit
                </div>
            </div>

            <a href="../index.php" class="w-full py-5 bg-white border border-border text-text-sub font-black rounded-2xl hover:bg-slate-50 transition-all flex items-center justify-center gap-3 text-xs uppercase tracking-widest shadow-sm">
                <span class="material-symbols-outlined text-lg">add</span>
                Tiếp tục chọn sách
            </a>
        </div>
    </div>
</main>

<?php 
$navBase = '../';
include_once __DIR__ . '/../includes/public_footer.php'; 
?>
<script>
async function removeItem(bookId) {
    if (!confirm('Bạn có chắc muốn xóa sách này khỏi giỏ hàng?')) return;
    
    const formData = new FormData();
    formData.append('book_id', bookId);
    
    const res = await fetch('../api_cart.php?action=remove', {
        method: 'POST',
        body: formData
    });
    const data = await res.json();
    if (data.success) {
        window.location.reload();
    }
}

async function updateQuantity(bookId, newQty) {
    if (newQty < 1) return;
    
    const formData = new FormData();
    formData.append('book_id', bookId);
    formData.append('quantity', newQty);
    
    const res = await fetch('../api_cart.php?action=update', {
        method: 'POST',
        body: formData
    });
    const data = await res.json();
    if (data.success) {
        window.location.reload();
    } else {
        alert(data.message);
    }
}
</script>
</body>
</html>
