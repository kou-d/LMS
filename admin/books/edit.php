<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ─── GET: lấy dữ liệu sách ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']); exit; }

    $stmt = $pdo->prepare("
        SELECT b.*, c.name as category_name, p.name as publisher_name,
            (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = b.id) as author_names
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN publishers p ON b.publisher_id = p.id
        WHERE b.id = ?
    ");
    $stmt->execute([$id]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$book) { echo json_encode(['success' => false, 'message' => 'Không tìm thấy sách']); exit; }

    echo json_encode(['success' => true, 'book' => $book]);
    exit;
}

// ─── GET: lấy tất cả sách (phục vụ báo cáo) ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_all') {
    $stmt = $pdo->query("
        SELECT b.*, c.name as category_name, p.name as publisher_name
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN publishers p ON b.publisher_id = p.id
        ORDER BY b.title ASC
    ");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}

// ─── POST: cập nhật sách ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $id           = (int)($_POST['id'] ?? 0);
    $book_code    = trim($_POST['book_code'] ?? '');
    $isbn         = trim($_POST['isbn'] ?? '');
    $title        = trim($_POST['title'] ?? '');
    $category_id  = !empty($_POST['category_id'])  ? (int)$_POST['category_id']  : null;
    $publisher_id = !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : null;
    $publish_year = !empty($_POST['publish_year'])  ? (int)$_POST['publish_year']  : null;
    $language     = trim($_POST['language'] ?? '');
    $shelf_location = trim($_POST['shelf_location'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $total_quantity = !empty($_POST['total_quantity']) ? (int)$_POST['total_quantity'] : 0;
    $price        = !empty($_POST['price']) ? (float)$_POST['price'] : 0;

    if (!$id || empty($book_code) || empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Thiếu thông tin bắt buộc (mã sách, tựa đề).']);
        exit;
    }

    try {
        // Lấy số lượng hiện tại
        $stmt = $pdo->prepare("SELECT total_quantity FROM books WHERE id = ?");
        $stmt->execute([$id]);
        $currentBook = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldQty = (int)($currentBook['total_quantity'] ?? 0);

        // Xử lý upload ảnh nếu có
        $coverQuery = "";
        $coverParams = [];
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../assets/img/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = time() . '_' . basename($_FILES['cover_image']['name']);
            $targetPath = $uploadDir . $fileName;
            $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
            if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $targetPath)) {
                    $coverQuery = ", cover_image = ?";
                    $coverParams = [$fileName];
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Chỉ cho phép tải lên hình ảnh (JPG, JPEG, PNG, GIF).']);
                exit;
            }
        }

        // Cập nhật thông tin sách
        $updateSql = "
            UPDATE books SET
                book_code = ?, isbn = ?, title = ?, category_id = ?, publisher_id = ?,
                publish_year = ?, language = ?, shelf_location = ?, description = ?, total_quantity = ?, price = ? $coverQuery
            WHERE id = ?
        ";
        $stmt = $pdo->prepare($updateSql);
        
        $params = [
            $book_code, $isbn, $title, $category_id, $publisher_id,
            $publish_year, $language, $shelf_location, $description, $total_quantity, $price
        ];
        $params = array_merge($params, $coverParams, [$id]);
        
        $stmt->execute($params);

        // Nếu tăng số lượng, tạo thêm book_copies
        if ($total_quantity > $oldQty) {
            $diff = $total_quantity - $oldQty;
            $stmtCopy = $pdo->prepare("INSERT INTO book_copies (book_id, barcode) VALUES (?, ?)");
            for ($i = 1; $i <= $diff; $i++) {
                $barcode = $book_code . '-' . sprintf('%03d', $oldQty + $i);
                $stmtCopy->execute([$id, $barcode]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Cập nhật sách thành công!']);
    } catch (\PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
    exit;
}

// ─── POST: xóa sách ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']); exit; }

    try {
        // Kiểm tra sách đang được mượn
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'BORROWED'");
        $stmt->execute([$id]);
        $borrowedCount = $stmt->fetchColumn();

        if ($borrowedCount > 0) {
            echo json_encode(['success' => false, 'message' => "Không thể xóa: có $borrowedCount cuốn đang được mượn."]);
            exit;
        }

        // Xóa copies trước
        $pdo->prepare("DELETE FROM book_copies WHERE book_id = ?")->execute([$id]);
        // Xóa book_authors
        $pdo->prepare("DELETE FROM book_authors WHERE book_id = ?")->execute([$id]);
        // Xóa sách
        $pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Xóa sách thành công!']);
    } catch (\PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
