<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';
cleanupExpiredReservations($pdo);

// --- Xử lý Hoàn trả ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'return_book') {
    $detail_id = (int)($_POST['detail_id'] ?? 0);
    if ($detail_id > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT transaction_id, book_copy_id, status FROM borrow_transaction_details WHERE id = ? FOR UPDATE");
            $stmt->execute([$detail_id]);
            $detail = $stmt->fetch();
            if ($detail && $detail['status'] === 'BORROWING') {
                $pdo->prepare("UPDATE borrow_transaction_details SET status = 'RETURNED', return_date = NOW() WHERE id = ?")->execute([$detail_id]);
                $pdo->prepare("UPDATE book_copies SET status = 'AVAILABLE' WHERE id = ?")->execute([$detail['book_copy_id']]);
                
                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details WHERE transaction_id = ? AND status = 'BORROWING'");
                $stmtCount->execute([$detail['transaction_id']]);
                $trxStatus = ($stmtCount->fetchColumn() == 0) ? 'RETURNED' : 'PARTIAL_RETURNED';
                
                $pdo->prepare("UPDATE borrow_transactions SET status = ? WHERE id = ?")->execute([$trxStatus, $detail['transaction_id']]);
                
                // --- Thông báo cho người đăng ký ---
                $stmtBookId = $pdo->prepare("SELECT book_id FROM book_copies WHERE id = ?");
                $stmtBookId->execute([$detail['book_copy_id']]);
                $bookId = $stmtBookId->fetchColumn();
                if ($bookId) {
                    notifySubscribers($pdo, $bookId);
                }

                $pdo->commit();
                $_SESSION['flash_success'] = 'Đã hoàn trả sách thành công!';
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Giao dịch không hợp lệ hoặc sách đã được trả.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi hệ thống: ' . $e->getMessage();
        }
        header("Location: index.php");
        exit;
    }
}

// --- Xử lý Phê duyệt Đặt chỗ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_reservation') {
    $res_id = (int)($_POST['res_id'] ?? 0);
    if ($res_id > 0) {
        try {
            $pdo->beginTransaction();
            // Lấy thông tin đặt chỗ kèm tên sách
            $stmt = $pdo->prepare("SELECT r.*, b.title as book_title FROM reservations r JOIN books b ON r.book_id = b.id WHERE r.id = ? FOR UPDATE");
            $stmt->execute([$res_id]);
            $res = $stmt->fetch();

            if ($res && in_array($res['status'], ['PENDING', 'READY'])) {
                // 1. Tạo mã giao dịch
                $trxCode = 'TRX-' . time() . '-' . $res['reader_id'];
                
                // 2. Tạo borrow_transactions
                $stmtTrx = $pdo->prepare("INSERT INTO borrow_transactions (transaction_code, reader_id, borrowed_by, borrow_date, status) VALUES (?, ?, ?, NOW(), 'BORROWING')");
                $stmtTrx->execute([$trxCode, $res['reader_id'], getCurrentUserId()]);
                $trxId = $pdo->lastInsertId();

                // 3. Tạo borrow_transaction_details
                $dueDate = date('Y-m-d', strtotime('+14 days')); // Mặc định mượn 14 ngày
                $stmtDet = $pdo->prepare("INSERT INTO borrow_transaction_details (transaction_id, book_copy_id, due_date, status) VALUES (?, ?, ?, 'BORROWING')");
                $stmtDet->execute([$trxId, $res['book_copy_id'], $dueDate]);

                // 4. Cập nhật trạng thái bản sao sang BORROWED
                $pdo->prepare("UPDATE book_copies SET status = 'BORROWED' WHERE id = ?")->execute([$res['book_copy_id']]);

                // 5. Cập nhật trạng thái đặt chỗ sang COMPLETED
                $pdo->prepare("UPDATE reservations SET status = 'COMPLETED' WHERE id = ?")->execute([$res_id]);

                // 6. Thông báo cho người dùng
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'RESERVATION')");
                $stmtNotif->execute([
                    $res['reader_id'],
                    'Yêu cầu đặt mượn đã được phê duyệt',
                    'Yêu cầu đặt mượn của bạn cho cuốn sách "' . $res['book_title'] . '" đã được phê duyệt và chuyển thành giao dịch mượn sách. Chúc bạn đọc sách vui vẻ!'
                ]);

                $pdo->commit();
                $_SESSION['flash_success'] = 'Đã chuyển yêu cầu đặt chỗ thành giao dịch mượn sách!';
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ hoặc đã được xử lý.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
        }
        header("Location: index.php?view=reservations");
        exit;
    }
}

// --- Xử lý Hủy Đặt chỗ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_reservation') {
    $res_id = (int)($_POST['res_id'] ?? 0);
    if ($res_id > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT r.*, b.title as book_title FROM reservations r JOIN books b ON r.book_id = b.id WHERE r.id = ? FOR UPDATE");
            $stmt->execute([$res_id]);
            $res = $stmt->fetch();

            if ($res && in_array($res['status'], ['PENDING', 'READY'])) {
                // Trả trạng thái bản sao về AVAILABLE
                $pdo->prepare("UPDATE book_copies SET status = 'AVAILABLE' WHERE id = ?")->execute([$res['book_copy_id']]);
                // Hủy đặt chỗ
                $pdo->prepare("UPDATE reservations SET status = 'CANCELLED' WHERE id = ?")->execute([$res_id]);

                // Thông báo cho người dùng
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'RESERVATION')");
                $stmtNotif->execute([
                    $res['reader_id'],
                    'Yêu cầu đặt mượn bị từ chối',
                    'Yêu cầu đặt mượn của bạn cho cuốn sách "' . $res['book_title'] . '" đã bị từ chối hoặc bị hủy.'
                ]);

                $pdo->commit();
                $_SESSION['flash_success'] = 'Đã hủy yêu cầu đặt chỗ thành công!';
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
        }
        header("Location: index.php?view=reservations");
        exit;
    }
}

// --- Xử lý Phê duyệt Gia hạn ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_extension') {
    $req_id = (int)($_POST['req_id'] ?? 0);
    if ($req_id > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT er.*, b.title as book_title, d.due_date 
                                   FROM extension_requests er 
                                   JOIN borrow_transaction_details d ON er.transaction_detail_id = d.id 
                                   JOIN book_copies bc ON d.book_copy_id = bc.id
                                   JOIN books b ON bc.book_id = b.id
                                   WHERE er.id = ? FOR UPDATE");
            $stmt->execute([$req_id]);
            $req = $stmt->fetch();

            if ($req && $req['status'] === 'PENDING') {
                // 1. Tính toán ngày hết hạn mới (cộng thêm 7 ngày từ hạn cũ)
                $newDueDate = date('Y-m-d', strtotime($req['due_date'] . ' +7 days'));
                
                // 2. Cập nhật hạn trả trong chi tiết giao dịch
                $pdo->prepare("UPDATE borrow_transaction_details SET due_date = ? WHERE id = ?")->execute([$newDueDate, $req['transaction_detail_id']]);
                
                // 3. Cập nhật trạng thái yêu cầu gia hạn
                $pdo->prepare("UPDATE extension_requests SET status = 'APPROVED', processed_at = NOW() WHERE id = ?")->execute([$req_id]);

                // 4. Thông báo cho người dùng
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'SYSTEM')");
                $stmtNotif->execute([
                    $req['reader_id'],
                    'Yêu cầu gia hạn đã được phê duyệt',
                    'Yêu cầu gia hạn cho cuốn sách "' . $req['book_title'] . '" đã được phê duyệt. Hạn trả mới của bạn là: ' . date('d/m/Y', strtotime($newDueDate)) . '.'
                ]);

                $pdo->commit();
                $_SESSION['flash_success'] = 'Đã phê duyệt gia hạn thành công!';
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ hoặc đã được xử lý.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
        }
        header("Location: index.php?view=extensions");
        exit;
    }
}

// --- Xử lý Từ chối Gia hạn ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject_extension') {
    $req_id = (int)($_POST['req_id'] ?? 0);
    $admin_note = trim($_POST['admin_note'] ?? '');
    if ($req_id > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT er.*, b.title as book_title FROM extension_requests er 
                                   JOIN borrow_transaction_details d ON er.transaction_detail_id = d.id 
                                   JOIN book_copies bc ON d.book_copy_id = bc.id
                                   JOIN books b ON bc.book_id = b.id
                                   WHERE er.id = ? FOR UPDATE");
            $stmt->execute([$req_id]);
            $req = $stmt->fetch();

            if ($req && $req['status'] === 'PENDING') {
                $pdo->prepare("UPDATE extension_requests SET status = 'REJECTED', admin_note = ?, processed_at = NOW() WHERE id = ?")->execute([$admin_note, $req_id]);

                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, content, type) VALUES (?, ?, ?, 'SYSTEM')");
                $stmtNotif->execute([
                    $req['reader_id'],
                    'Yêu cầu gia hạn bị từ chối',
                    'Yêu cầu gia hạn cho cuốn sách "' . $req['book_title'] . '" đã bị từ chối. Lý do: ' . ($admin_note ?: 'Không có')
                ]);

                $pdo->commit();
                $_SESSION['flash_success'] = 'Đã từ chối yêu cầu gia hạn!';
            } else {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Yêu cầu không hợp lệ.';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Lỗi: ' . $e->getMessage();
        }
        header("Location: index.php?view=extensions");
        exit;
    }
}

// --- Thống kê ---
$stats = [
    'overdue' => 0,
    'returned_month' => 0,
    'return_rate' => 0,
    'reservations_pending' => 0,
    'extensions_pending' => 0
];

try {
    $stats['borrowing'] = $pdo->query("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'BORROWING'")->fetchColumn();
    $stats['due_today'] = $pdo->query("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'BORROWING' AND DATE(due_date) = CURDATE()")->fetchColumn();
    $stats['overdue'] = $pdo->query("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'BORROWING' AND due_date < CURDATE()")->fetchColumn();
    $stats['reservations_pending'] = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'PENDING'")->fetchColumn();
    $stats['extensions_pending'] = $pdo->query("SELECT COUNT(*) FROM extension_requests WHERE status = 'PENDING'")->fetchColumn();
    
    $stats['returned_month'] = $pdo->query("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'RETURNED' AND MONTH(return_date) = MONTH(CURDATE()) AND YEAR(return_date) = YEAR(CURDATE())")->fetchColumn();
    
    $total_month = $pdo->query("
        SELECT COUNT(*) 
        FROM borrow_transaction_details d
        JOIN borrow_transactions t ON d.transaction_id = t.id
        WHERE MONTH(t.borrow_date) = MONTH(CURDATE()) AND YEAR(t.borrow_date) = YEAR(CURDATE())
    ")->fetchColumn();
    
    if ($total_month > 0) {
        $stats['return_rate'] = round(($stats['returned_month'] / $total_month) * 100);
    }
} catch (PDOException $e) {
    error_log("DB Error: " . $e->getMessage());
}

// --- Pagination & Filters ---
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date'] ?? '';
$searchQuery = $_GET['q'] ?? '';

$where = ["1=1"];
$params = [];

if ($statusFilter && $statusFilter !== 'ALL') {
    if ($statusFilter === 'OVERDUE') {
        $where[] = "d.status = 'BORROWING' AND d.due_date < CURDATE()";
    } else {
        $where[] = "d.status = ?";
        $params[] = $statusFilter;
    }
}

if ($searchQuery) {
    $where[] = "(t.id LIKE ? OR b.title LIKE ? OR u.full_name LIKE ? OR u.reader_code LIKE ?)";
    $likeQuery = "%$searchQuery%";
    array_push($params, $likeQuery, $likeQuery, $likeQuery, $likeQuery);
}

if ($dateFilter) {
    $where[] = "DATE(t.borrow_date) = ?";
    $params[] = $dateFilter;
}

$whereClause = implode(' AND ', $where);

$view = $_GET['view'] ?? 'transactions';

if ($view === 'reservations') {
    // --- Lấy dữ liệu Đặt chỗ ---
    $where = ["1=1"];
    $params = [];
    if ($searchQuery) {
        $where[] = "(u.full_name LIKE ? OR u.reader_code LIKE ? OR b.title LIKE ?)";
        $likeQuery = "%$searchQuery%";
        array_push($params, $likeQuery, $likeQuery, $likeQuery);
    }
    if ($statusFilter && $statusFilter !== 'ALL') {
        $where[] = "r.status = ?";
        $params[] = $statusFilter;
    }
    $whereClause = implode(' AND ', $where);

    $countQuery = "SELECT COUNT(*) FROM reservations r JOIN users u ON r.reader_id = u.id JOIN books b ON r.book_id = b.id WHERE $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    $dataQuery = "
        SELECT r.*, u.full_name as reader_name, u.reader_code, b.title as book_title, b.book_code, b.cover_image, bc.barcode
        FROM reservations r
        JOIN users u ON r.reader_id = u.id
        JOIN books b ON r.book_id = b.id
        LEFT JOIN book_copies bc ON r.book_copy_id = bc.id
        WHERE $whereClause
        ORDER BY r.reservation_date DESC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($dataQuery);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'extensions') {
    // --- Lấy dữ liệu Gia hạn ---
    $where = ["1=1"];
    $params = [];
    if ($searchQuery) {
        $where[] = "(u.full_name LIKE ? OR u.reader_code LIKE ? OR b.title LIKE ?)";
        $likeQuery = "%$searchQuery%";
        array_push($params, $likeQuery, $likeQuery, $likeQuery);
    }
    if ($statusFilter && $statusFilter !== 'ALL') {
        $where[] = "er.status = ?";
        $params[] = $statusFilter;
    }
    $whereClause = implode(' AND ', $where);

    $countQuery = "SELECT COUNT(*) FROM extension_requests er JOIN users u ON er.reader_id = u.id JOIN borrow_transaction_details d ON er.transaction_detail_id = d.id JOIN book_copies bc ON d.book_copy_id = bc.id JOIN books b ON bc.book_id = b.id WHERE $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    $dataQuery = "
        SELECT er.*, u.full_name as reader_name, u.reader_code, b.title as book_title, d.due_date as current_due_date
        FROM extension_requests er
        JOIN users u ON er.reader_id = u.id
        JOIN borrow_transaction_details d ON er.transaction_detail_id = d.id
        JOIN book_copies bc ON d.book_copy_id = bc.id
        JOIN books b ON bc.book_id = b.id
        WHERE $whereClause
        ORDER BY er.request_date DESC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($dataQuery);
    $stmt->execute($params);
    $extensions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // --- Get Total Count (Giao dịch) ---
    $countQuery = "
        SELECT COUNT(*) 
        FROM borrow_transaction_details d
        JOIN borrow_transactions t ON d.transaction_id = t.id
        JOIN users u ON t.reader_id = u.id
        JOIN book_copies bc ON d.book_copy_id = bc.id
        JOIN books b ON bc.book_id = b.id
        WHERE $whereClause
    ";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // --- Get Data (Giao dịch) ---
    $dataQuery = "
        SELECT 
            d.id as detail_id,
            t.id as transaction_id,
            d.status as detail_status,
            d.due_date,
            d.return_date,
            t.borrow_date,
            u.full_name as reader_name,
            u.reader_code,
            b.title as book_title,
            b.book_code,
            b.cover_image
        FROM borrow_transaction_details d
        JOIN borrow_transactions t ON d.transaction_id = t.id
        JOIN users u ON t.reader_id = u.id
        JOIN book_copies bc ON d.book_copy_id = bc.id
        JOIN books b ON bc.book_id = b.id
        WHERE $whereClause
        ORDER BY t.created_at DESC, d.id ASC
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($dataQuery);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>

<html class="light" lang="vi"><head>
<?php include_once __DIR__ . '/../../includes/header_meta.php'; ?>
<title>Quản lý Mượn / Trả - Thư Viện Admin</title>
</head>
<body class="bg-background text-on-background min-h-screen">
<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>
<!-- Main Content Space -->
<main class="ml-[280px] pt-32 p-stack-lg min-h-[calc(100vh-80px)] bg-background">
<!-- Header Section -->
<?php if (isset($_SESSION['flash_success'])): ?>
    <div class="mb-4 p-4 bg-emerald-50 text-emerald-700 rounded-xl flex items-center gap-3 border border-emerald-200">
        <span class="material-symbols-outlined">check_circle</span>
        <span class="font-body-md"><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="mb-4 p-4 bg-error-container text-on-error-container rounded-xl flex items-center gap-3 border border-error/20">
        <span class="material-symbols-outlined">error</span>
        <span class="font-body-md"><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-stack-lg">
<div>
<h2 class="font-display text-display text-on-surface mb-1">Quản lý Mượn / Trả</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Theo dõi trạng thái giao dịch, xử lý mượn trả và quản lý quá hạn trong hệ thống.</p>
</div>
<div class="flex items-center gap-3">
<button class="flex items-center gap-2 px-5 py-2.5 border border-outline-variant text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-low transition-colors shadow-sm">
<span class="material-symbols-outlined text-[20px]" data-icon="qr_code_scanner">qr_code_scanner</span>
                        Quét Mã QR
                    </button>
<a href="create.php" class="flex items-center gap-2 px-5 py-2.5 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:opacity-90 shadow-sm transition-opacity active:scale-[0.98]">
<span class="material-symbols-outlined text-[20px]" data-icon="add">add</span>
                        Tạo giao dịch mới
                    </a>
</div>
</div>
<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-gutter mb-stack-lg">
<div class="bg-white p-5 rounded-2xl border border-outline-variant/50 shadow-sm relative overflow-hidden group">
<div class="absolute right-0 top-0 w-24 h-24 bg-primary/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
<p class="font-label-md text-label-md text-on-surface-variant mb-2">Đang mượn</p>
<div class="flex items-baseline gap-2">
<h3 class="font-display text-[32px] font-bold text-on-surface leading-tight"><?= number_format($stats['borrowing']) ?></h3>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Cuốn sách đang được mượn</p>
</div>
<div class="bg-white p-5 rounded-2xl border border-outline-variant/50 shadow-sm relative overflow-hidden group">
<div class="absolute right-0 top-0 w-24 h-24 bg-tertiary/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
<p class="font-label-md text-label-md text-on-surface-variant mb-2">Đến hạn hôm nay</p>
<div class="flex items-baseline gap-2">
<h3 class="font-display text-[32px] font-bold text-on-surface leading-tight"><?= number_format($stats['due_today']) ?></h3>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Cần trả trong ngày</p>
</div>
<div class="bg-error-container/20 p-5 rounded-2xl border border-error/20 shadow-sm relative overflow-hidden group">
<div class="absolute right-0 top-0 w-24 h-24 bg-error/10 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
<p class="font-label-md text-label-md text-error mb-2 font-semibold">Quá hạn</p>
<div class="flex items-baseline gap-2">
<h3 class="font-display text-[32px] font-bold text-error leading-tight"><?= number_format($stats['overdue']) ?></h3>
<?php if ($stats['overdue'] > 0): ?>
<span class="font-label-sm text-label-sm text-error bg-error/10 px-2 py-0.5 rounded-full">Gấp</span>
<?php endif; ?>
</div>
<p class="font-body-sm text-body-sm text-error/80 mt-1">Giao dịch cần xử lý gấp</p>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Tỉ lệ hoàn trả: <?= $stats['return_rate'] ?>%</p>
</div>
<div class="bg-amber-50 p-5 rounded-2xl border border-amber-200 shadow-sm relative overflow-hidden group">
<div class="absolute right-0 top-0 w-24 h-24 bg-amber-500/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
<p class="font-label-md text-label-md text-amber-700 mb-2 font-semibold">Chờ duyệt đặt mượn</p>
<div class="flex items-baseline gap-2">
<h3 class="font-display text-[32px] font-bold text-amber-700 leading-tight"><?= number_format($stats['reservations_pending']) ?></h3>
</div>
<p class="font-body-sm text-body-sm text-amber-600/80 mt-1">Yêu cầu mượn online</p>
</div>
</div>

<!-- View Switcher Tabs -->
<div class="flex items-center gap-1 mb-6 border-b border-outline-variant/30">
    <a href="?view=transactions" class="px-6 py-3 font-bold text-sm transition-all border-b-2 <?= $view === 'transactions' ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-on-surface' ?>">
        Tất cả giao dịch
    </a>
    <a href="?view=reservations" class="px-6 py-3 font-bold text-sm transition-all border-b-2 <?= $view === 'reservations' ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-on-surface' ?>">
        Yêu cầu đặt mượn
        <?php if ($stats['reservations_pending'] > 0): ?>
            <span class="ml-2 px-2 py-0.5 bg-error text-white text-[10px] rounded-full"><?= $stats['reservations_pending'] ?></span>
        <?php endif; ?>
    </a>
    <a href="?view=extensions" class="px-6 py-3 font-bold text-sm transition-all border-b-2 <?= $view === 'extensions' ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-on-surface' ?>">
        Yêu cầu gia hạn
        <?php if ($stats['extensions_pending'] > 0): ?>
            <span class="ml-2 px-2 py-0.5 bg-amber-500 text-white text-[10px] rounded-full"><?= $stats['extensions_pending'] ?></span>
        <?php endif; ?>
    </a>
</div>
<!-- Actions & Filters -->
<div class="bg-white p-4 rounded-t-2xl border-x border-t border-outline-variant/50 flex flex-wrap gap-4 items-center justify-between">
<form method="GET" action="" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
<?php if ($searchQuery): ?><input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
<div class="relative min-w-[180px]">
<select name="status" onchange="this.form.submit()" class="w-full appearance-none pl-4 pr-10 py-2.5 bg-surface-container-low border border-transparent rounded-xl font-body-sm text-body-sm focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/20 outline-none transition-all cursor-pointer">
<option value="ALL" <?= $statusFilter == 'ALL' ? 'selected' : '' ?>>Tất cả trạng thái</option>
<option value="BORROWING" <?= $statusFilter == 'BORROWING' ? 'selected' : '' ?>>Đang mượn</option>
<option value="RETURNED" <?= $statusFilter == 'RETURNED' ? 'selected' : '' ?>>Đã trả</option>
<option value="OVERDUE" <?= $statusFilter == 'OVERDUE' ? 'selected' : '' ?>>Quá hạn</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant" data-icon="expand_more">expand_more</span>
</div>
<div class="relative min-w-[200px]">
<input name="date" value="<?= htmlspecialchars($dateFilter) ?>" onchange="this.form.submit()" class="w-full pl-10 pr-4 py-2.5 bg-surface-container-low border border-transparent rounded-xl font-body-sm text-body-sm focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/20 outline-none transition-all cursor-pointer" type="date"/>
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" data-icon="calendar_month">calendar_month</span>
</div>
<?php if ($statusFilter || $dateFilter || $searchQuery): ?>
<a href="?" class="text-primary font-label-sm text-label-sm hover:underline ml-2">Xóa bộ lọc</a>
<?php endif; ?>
</form>
<div class="flex items-center gap-2">
<button class="p-2 border border-outline-variant rounded-lg text-on-surface-variant hover:bg-surface-container-low transition-colors" title="Xuất CSV">
<span class="material-symbols-outlined text-[20px]" data-icon="download">download</span>
</button>
<button onclick="window.location.reload()" class="p-2 border border-outline-variant rounded-lg text-on-surface-variant hover:bg-surface-container-low transition-colors" title="Làm mới">
<span class="material-symbols-outlined text-[20px]" data-icon="refresh">refresh</span>
</button>
</div>
</div>
<!-- Data Table -->
<div class="bg-white border-x border-b border-outline-variant/50 rounded-b-2xl shadow-sm overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-lowest border-b border-outline-variant/50">
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant w-16">
<input class="rounded border-outline-variant text-primary focus:ring-primary/20 w-4 h-4 cursor-pointer" type="checkbox"/>
</th>
<?php if ($view === 'reservations'): ?>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Thông tin Sách</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Độc giả</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Ngày đặt</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Hết hạn</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Trạng thái</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Thao tác</th>
<?php elseif ($view === 'extensions'): ?>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Thông tin Sách</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Độc giả</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Ngày yêu cầu</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Hạn cũ</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Lý do</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Trạng thái</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Thao tác</th>
<?php else: ?>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Mã GD</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Thông tin Sách</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Độc giả</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Ngày mượn</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Ngày hết hạn</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Trạng thái</th>
    <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Thao tác</th>
<?php endif; ?>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/30">
<?php if ($view === 'reservations'): ?>
    <?php foreach ($reservations as $res): 
        $statusMap = [
            'PENDING' => ['label' => 'Chờ duyệt', 'class' => 'bg-amber-100 text-amber-700'],
            'READY' => ['label' => 'Sẵn sàng', 'class' => 'bg-emerald-100 text-emerald-700'],
            'COMPLETED' => ['label' => 'Đã nhận sách', 'class' => 'bg-surface-container-high text-on-surface-variant'],
            'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-error-container text-on-error-container']
        ];
        $st = $statusMap[$res['status']] ?? ['label' => $res['status'], 'class' => 'bg-surface-container'];
    ?>
    <tr class="hover:bg-surface-container-low/50 transition-colors group">
        <td class="px-6 py-4">
            <input class="rounded border-outline-variant text-primary focus:ring-primary/20 w-4 h-4 cursor-pointer" type="checkbox" value="<?= $res['id'] ?>" />
        </td>
        <td class="px-6 py-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-14 bg-surface-container rounded border border-outline-variant/30 flex-shrink-0 flex items-center justify-center text-on-surface-variant overflow-hidden">
                    <?php if (!empty($res['cover_image'])): ?>
                        <img alt="Book" class="w-full h-full object-cover" src="<?= htmlspecialchars(strpos($res['cover_image'], 'http') === 0 ? $res['cover_image'] : '../../assets/uploads/' . $res['cover_image']) ?>" onerror="this.outerHTML='<span class=\'material-symbols-outlined\'>menu_book</span>'"/>
                    <?php else: ?>
                        <span class="material-symbols-outlined">menu_book</span>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="font-label-md text-label-md text-on-surface line-clamp-1"><?= htmlspecialchars($res['book_title']) ?></p>
                    <p class="font-body-sm text-[11px] text-on-surface-variant">Bản sao: <?= htmlspecialchars($res['barcode'] ?? 'N/A') ?></p>
                </div>
            </div>
        </td>
        <td class="px-6 py-4">
            <p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($res['reader_name']) ?></p>
            <p class="font-body-sm text-[11px] text-on-surface-variant"><?= htmlspecialchars($res['reader_code']) ?></p>
        </td>
        <td class="px-6 py-4 font-body-sm text-body-sm"><?= date('d/m/Y H:i', strtotime($res['reservation_date'])) ?></td>
        <td class="px-6 py-4 font-body-sm text-body-sm text-error"><?= $res['expire_date'] ? date('d/m/Y', strtotime($res['expire_date'])) : '---' ?></td>
        <td class="px-6 py-4">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full font-label-sm text-label-sm <?= $st['class'] ?>">
                <?= $st['label'] ?>
            </span>
        </td>
        <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                <?php if ($res['status'] === 'PENDING'): ?>
                    <button onclick="approveReservation(<?= $res['id'] ?>)" class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Duyệt cho mượn">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    </button>
                    <button onclick="cancelReservation(<?= $res['id'] ?>)" class="p-1.5 text-error hover:bg-error/10 rounded-lg transition-colors" title="Hủy yêu cầu">
                        <span class="material-symbols-outlined text-[20px]">cancel</span>
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
<?php elseif ($view === 'extensions'): ?>
    <?php foreach ($extensions as $req): 
        $stClass = "bg-surface-container";
        $stLabel = $req['status'];
        if ($req['status'] === 'PENDING') { $stClass = "bg-amber-100 text-amber-700"; $stLabel = "Chờ duyệt"; }
        elseif ($req['status'] === 'APPROVED') { $stClass = "bg-emerald-100 text-emerald-700"; $stLabel = "Đã duyệt"; }
        elseif ($req['status'] === 'REJECTED') { $stClass = "bg-error-container text-on-error-container"; $stLabel = "Từ chối"; }
    ?>
    <tr class="hover:bg-surface-container-low/50 transition-colors group">
        <td class="px-6 py-4">
            <input class="rounded border-outline-variant text-primary focus:ring-primary/20 w-4 h-4 cursor-pointer" type="checkbox" value="<?= $req['id'] ?>" />
        </td>
        <td class="px-6 py-4 font-label-md text-label-md text-on-surface"><?= htmlspecialchars($req['book_title']) ?></td>
        <td class="px-6 py-4 font-label-md text-label-md text-on-surface"><?= htmlspecialchars($req['reader_name']) ?></td>
        <td class="px-6 py-4 font-body-sm text-body-sm"><?= date('d/m/Y H:i', strtotime($req['request_date'])) ?></td>
        <td class="px-6 py-4 font-body-sm text-body-sm"><?= date('d/m/Y', strtotime($req['current_due_date'])) ?></td>
        <td class="px-6 py-4 font-body-sm text-body-sm italic text-on-surface-variant"><?= htmlspecialchars($req['reason']) ?></td>
        <td class="px-6 py-4">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full font-label-sm text-label-sm <?= $stClass ?>">
                <?= $stLabel ?>
            </span>
        </td>
        <td class="px-6 py-4 text-right">
            <?php if ($req['status'] === 'PENDING'): ?>
                <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                    <button onclick="approveExtension(<?= $req['id'] ?>)" class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Phê duyệt (+7 ngày)">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    </button>
                    <button onclick="rejectExtension(<?= $req['id'] ?>)" class="p-1.5 text-error hover:bg-error/10 rounded-lg transition-colors" title="Từ chối">
                        <span class="material-symbols-outlined text-[20px]">cancel</span>
                    </button>
                </div>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <?php foreach ($transactions as $trx): 
        $isOverdue = ($trx['detail_status'] === 'BORROWING' && strtotime($trx['due_date']) < strtotime(date('Y-m-d')));
        if ($trx['detail_status'] === 'RETURNED') {
            $statusBadge = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm border border-outline-variant/50"><span class="material-symbols-outlined text-[14px]" data-icon="check_circle">check_circle</span> Đã trả</span>';
            if ($trx['return_date']) {
                $statusBadge .= '<p class="font-label-sm text-[11px] text-on-surface-variant mt-1">Trả ngày ' . date('d/m/Y', strtotime($trx['return_date'])) . '</p>';
            }
            $rowClass = 'hover:bg-surface-container-low/50 transition-colors group opacity-80';
        } elseif ($isOverdue) {
            $daysOverdue = floor((time() - strtotime($trx['due_date'])) / (60 * 60 * 24));
            $statusBadge = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm border border-error/20"><span class="material-symbols-outlined text-[14px]" data-icon="error">error</span> Quá hạn</span>';
            $statusBadge .= '<p class="font-label-sm text-[11px] text-error mt-1">Quá hạn ' . $daysOverdue . ' ngày</p>';
            $rowClass = 'hover:bg-error/5 transition-colors group';
        } else {
            $statusBadge = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed-variant font-label-sm text-label-sm border border-tertiary-fixed-dim/50"><span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span> Đang mượn</span>';
            $rowClass = 'hover:bg-surface-container-low/50 transition-colors group';
        }
    ?>
    <tr class="<?= $rowClass ?>">
        <td class="px-6 py-4">
            <input class="rounded border-outline-variant text-primary focus:ring-primary/20 w-4 h-4 cursor-pointer" type="checkbox" value="<?= $trx['detail_id'] ?>" />
        </td>
        <td class="px-6 py-4 font-body-sm text-body-sm font-semibold text-on-surface">#TRX-<?= htmlspecialchars($trx['transaction_id']) ?></td>
        <td class="px-6 py-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-14 bg-surface-container rounded border border-outline-variant/30 flex-shrink-0 flex items-center justify-center text-on-surface-variant overflow-hidden">
                    <?php if (!empty($trx['cover_image'])): ?>
                        <img alt="Book Cover" class="w-full h-full object-cover" src="<?= htmlspecialchars(strpos($trx['cover_image'], 'http') === 0 ? $trx['cover_image'] : '../../assets/uploads/' . $trx['cover_image']) ?>" onerror="this.outerHTML='<span class=\'material-symbols-outlined\'>menu_book</span>'"/>
                    <?php else: ?>
                        <span class="material-symbols-outlined" data-icon="menu_book">menu_book</span>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="font-label-md text-label-md text-on-surface line-clamp-1"><?= htmlspecialchars($trx['book_title']) ?></p>
                    <p class="font-body-sm text-[13px] text-on-surface-variant">Mã: <?= htmlspecialchars($trx['book_code'] ?? 'N/A') ?></p>
                </div>
            </div>
        </td>
        <td class="px-6 py-4">
            <p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($trx['reader_name']) ?></p>
            <p class="font-body-sm text-[13px] text-on-surface-variant"><?= htmlspecialchars($trx['reader_code']) ?></p>
        </td>
        <td class="px-6 py-4 font-body-sm text-body-sm"><?= date('d/m/Y', strtotime($trx['borrow_date'])) ?></td>
        <td class="px-6 py-4 font-body-sm text-body-sm <?= $isOverdue ? 'text-error font-medium' : '' ?>"><?= date('d/m/Y', strtotime($trx['due_date'])) ?></td>
        <td class="px-6 py-4"><?= $statusBadge ?></td>
        <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                <a href="view.php?id=<?= $trx['transaction_id'] ?>" class="p-1.5 text-on-surface-variant hover:text-primary hover:bg-primary/10 rounded-lg transition-colors" title="Chi tiết"><span class="material-symbols-outlined text-[20px]" data-icon="visibility">visibility</span></a>
                <?php if ($trx['detail_status'] === 'BORROWING'): ?>
                    <button onclick="returnBook(<?= $trx['detail_id'] ?>)" class="p-1.5 text-on-surface-variant hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Hoàn trả"><span class="material-symbols-outlined text-[20px]" data-icon="assignment_return">assignment_return</span></button>
                <?php endif; ?>
                <?php if ($isOverdue): ?>
                    <button onclick="sendReminder(<?= $trx['detail_id'] ?>)" class="p-1.5 text-error hover:bg-error/10 rounded-lg transition-colors" title="Gửi nhắc nhở"><span class="material-symbols-outlined text-[20px]" data-icon="notifications_active">notifications_active</span></button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (($view === 'reservations' && empty($reservations)) || ($view === 'extensions' && empty($extensions)) || ($view === 'transactions' && empty($transactions))): ?>
    <tr>
        <td colspan="8" class="px-6 py-8 text-center text-on-surface-variant font-body-sm">Không tìm thấy dữ liệu nào phù hợp.</td>
    </tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Pagination -->
<div class="flex items-center justify-between mt-4 px-2">
<p class="font-body-sm text-body-sm text-on-surface-variant">Hiển thị <span class="font-semibold text-on-surface"><?= $totalRecords > 0 ? $offset + 1 : 0 ?>-<?= min($offset + $limit, $totalRecords) ?></span> trong số <span class="font-semibold text-on-surface"><?= number_format($totalRecords) ?></span> giao dịch</p>
<div class="flex items-center gap-1">
<?php
$buildQuery = function($p) use ($searchQuery, $statusFilter, $dateFilter, $view) {
    $q = ['page' => $p, 'view' => $view];
    if ($searchQuery) $q['q'] = $searchQuery;
    if ($statusFilter) $q['status'] = $statusFilter;
    if ($dateFilter) $q['date'] = $dateFilter;
    return '?' . http_build_query($q);
};
?>
<a href="<?= $page > 1 ? $buildQuery($page - 1) : '#' ?>" class="p-2 border border-outline-variant rounded-lg text-on-surface-variant hover:bg-surface-container-low transition-colors <?= $page <= 1 ? 'opacity-50 pointer-events-none' : '' ?>">
<span class="material-symbols-outlined text-[20px]" data-icon="chevron_left">chevron_left</span>
</a>
<?php
$startP = max(1, $page - 2);
$endP = min($totalPages, $page + 2);
for ($p = $startP; $p <= $endP; $p++):
?>
<a href="<?= $buildQuery($p) ?>" class="w-9 h-9 flex items-center justify-center rounded-lg <?= $p === $page ? 'bg-primary text-on-primary' : 'hover:bg-surface-container text-on-surface-variant' ?> font-label-md text-label-md transition-colors"><?= $p ?></a>
<?php endfor; ?>
<?php if ($endP < $totalPages): ?>
<span class="px-2 text-on-surface-variant">...</span>
<a href="<?= $buildQuery($totalPages) ?>" class="w-9 h-9 flex items-center justify-center rounded-lg hover:bg-surface-container text-on-surface-variant font-label-md text-label-md transition-colors"><?= $totalPages ?></a>
<?php endif; ?>
<a href="<?= $page < $totalPages ? $buildQuery($page + 1) : '#' ?>" class="p-2 border border-outline-variant rounded-lg text-on-surface-variant hover:bg-surface-container-low transition-colors <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : '' ?>">
<span class="material-symbols-outlined text-[20px]" data-icon="chevron_right">chevron_right</span>
</a>
</div>
</div>
</main>
<script>
function returnBook(detailId) {
    if (confirm('Xác nhận độc giả đã trả lại cuốn sách này?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="return_book">
            <input type="hidden" name="detail_id" value="${detailId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
function approveReservation(resId) {
    if (confirm('Xác nhận độc giả đã đến nhận sách và chuyển sang giao dịch mượn?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve_reservation">
            <input type="hidden" name="res_id" value="${resId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
function cancelReservation(resId) {
    if (confirm('Bạn có chắc chắn muốn hủy yêu cầu đặt mượn này?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="cancel_reservation">
            <input type="hidden" name="res_id" value="${resId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
function approveExtension(reqId) {
    if (confirm('Phê duyệt gia hạn thêm 7 ngày cho cuốn sách này?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve_extension">
            <input type="hidden" name="req_id" value="${reqId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
function rejectExtension(reqId) {
    const reason = prompt('Lý do từ chối gia hạn:');
    if (reason !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reject_extension">
            <input type="hidden" name="req_id" value="${reqId}">
            <input type="hidden" name="admin_note" value="${reason}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
</main>
</body></html>
