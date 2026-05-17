<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/SimpleXLSX.php';
require_once __DIR__ . '/../../includes/SimpleXLSXGen.php';

use Shuchkin\SimpleXLSX;
use Shuchkin\SimpleXLSXGen;

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ─── XUẤT FILE MẪU (TEMPLATE) ─────────────────────────────────────────────
if ($action === 'template') {
    $header = [
        ['Mã sách (*)', 'ISBN', 'Tựa đề (*)', 'Tác giả', 'Thể loại', 'Nhà xuất bản', 'Năm xuất bản', 'Ngôn ngữ', 'Vị trí kệ', 'Số lượng nhập (*)', 'Mô tả']
    ];
    
    // Thêm dòng hướng dẫn hoặc ví dụ mờ nhạt nếu được
    $example = [
        ['TVS-001', '978-604-x', 'Đắc Nhân Tâm', 'Dale Carnegie', 'Tâm lý học', 'NXB Trẻ', '2023', 'Tiếng Việt', 'A1-K3', '10', 'Cuốn sách hay về giao tiếp']
    ];

    $xlsx = SimpleXLSXGen::fromArray(array_merge($header, $example));
    $xlsx->downloadAs('Template_Nhap_Sach.xlsx');
    exit;
}

// ─── XUẤT BÁO CÁO (EXPORT) ────────────────────────────────────────────────
if ($action === 'export') {
    $search = $_GET['q'] ?? '';
    $cat_filter = $_GET['category'] ?? '';

    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR a.name LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    if ($cat_filter) {
        $where .= " AND b.category_id = ?";
        $params[] = $cat_filter;
    }

    $query = "
        SELECT b.*, c.name as category_name, p.name as publisher_name,
            (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM authors a JOIN book_authors ba ON a.id = ba.author_id WHERE ba.book_id = b.id) as author_names,
            (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'AVAILABLE') as available_count
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN publishers p ON b.publisher_id = p.id
        LEFT JOIN book_authors ba ON b.id = ba.book_id
        LEFT JOIN authors a ON ba.author_id = a.id
        WHERE $where
        GROUP BY b.id
        ORDER BY b.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [
        ['ID', 'Mã Sách', 'ISBN', 'Tựa Đề', 'Tác Giả', 'Thể Loại', 'Nhà Xuất Bản', 'Năm XB', 'Ngôn Ngữ', 'Vị Trí Kệ', 'Sẵn Có / Tổng', 'Mô tả']
    ];

    foreach ($books as $b) {
        $data[] = [
            $b['id'],
            $b['book_code'],
            $b['isbn'],
            $b['title'],
            $b['author_names'] ?? '',
            $b['category_name'] ?? '',
            $b['publisher_name'] ?? '',
            $b['publish_year'],
            $b['language'],
            $b['shelf_location'],
            $b['available_count'] . ' / ' . $b['total_quantity'],
            $b['description']
        ];
    }

    $xlsx = SimpleXLSXGen::fromArray($data);
    $filename = 'Danh_Sach_Sach_' . date('Ymd_His') . '.xlsx';
    $xlsx->downloadAs($filename);
    exit;
}

// ─── NHẬP DỮ LIỆU (IMPORT) ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'import') {
    header('Content-Type: application/json; charset=utf-8');
    
    if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng chọn một file hợp lệ.']);
        exit;
    }

    $tmpName = $_FILES['import_file']['tmp_name'];
    
    if ( $xlsx = SimpleXLSX::parse($tmpName) ) {
        $rows = $xlsx->rows();
        if (count($rows) <= 1) {
            echo json_encode(['success' => false, 'message' => 'File Excel trống hoặc không có dữ liệu (ngoài dòng tiêu đề).']);
            exit;
        }

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        // Fetch lookups cho việc map thể loại và nxb
        $categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
        $catsLower = array_change_key_case(array_flip($categories), CASE_LOWER);
        
        $publishers = $pdo->query("SELECT id, name FROM publishers")->fetchAll(PDO::FETCH_KEY_PAIR);
        $pubsLower = array_change_key_case(array_flip($publishers), CASE_LOWER);

        $pdo->beginTransaction();

        try {
            // Bỏ qua dòng tiêu đề (index 0)
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                // Kiểm tra nếu dòng rỗng
                if (empty(array_filter($row))) continue;

                $book_code = trim($row[0] ?? '');
                $isbn      = trim($row[1] ?? '');
                $title     = trim($row[2] ?? '');
                $authorStr = trim($row[3] ?? '');
                $catStr    = trim($row[4] ?? '');
                $pubStr    = trim($row[5] ?? '');
                $year      = !empty($row[6]) ? (int)$row[6] : null;
                $lang      = trim($row[7] ?? 'Tiếng Việt');
                $shelf     = trim($row[8] ?? '');
                $qty       = max(1, (int)($row[9] ?? 1));
                $desc      = trim($row[10] ?? '');

                if (empty($book_code) || empty($title)) {
                    $errorCount++;
                    $errors[] = "Dòng " . ($i+1) . ": Thiếu mã sách hoặc tựa đề.";
                    continue;
                }

                // Kiểm tra trùng mã sách
                $stmtCheck = $pdo->prepare("SELECT id FROM books WHERE book_code = ?");
                $stmtCheck->execute([$book_code]);
                if ($stmtCheck->fetch()) {
                    $errorCount++;
                    $errors[] = "Dòng " . ($i+1) . ": Mã sách $book_code đã tồn tại.";
                    continue;
                }

                // Xử lý Category
                $catId = null;
                if ($catStr) {
                    $cKey = strtolower($catStr);
                    if (isset($catsLower[$cKey])) {
                        $catId = $catsLower[$cKey];
                    } else {
                        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$catStr]);
                        $catId = $pdo->lastInsertId();
                        $catsLower[$cKey] = $catId;
                    }
                }

                // Xử lý Publisher
                $pubId = null;
                if ($pubStr) {
                    $pKey = strtolower($pubStr);
                    if (isset($pubsLower[$pKey])) {
                        $pubId = $pubsLower[$pKey];
                    } else {
                        $pdo->prepare("INSERT INTO publishers (name) VALUES (?)")->execute([$pubStr]);
                        $pubId = $pdo->lastInsertId();
                        $pubsLower[$pKey] = $pubId;
                    }
                }

                // Insert Book
                $stmtInsert = $pdo->prepare("
                    INSERT INTO books (book_code, isbn, title, category_id, publisher_id, publish_year, language, description, shelf_location, total_quantity)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtInsert->execute([$book_code, $isbn, $title, $catId, $pubId, $year, $lang, $desc, $shelf, $qty]);
                $newBookId = $pdo->lastInsertId();

                // Book Copies
                if ($qty > 0) {
                    $stmtCopy = $pdo->prepare("INSERT INTO book_copies (book_id, barcode) VALUES (?, ?)");
                    for ($k = 1; $k <= $qty; $k++) {
                        $barcode = $book_code . '-' . sprintf('%03d', $k);
                        $stmtCopy->execute([$newBookId, $barcode]);
                    }
                }

                // Authors
                if ($authorStr) {
                    $authors = array_map('trim', explode(',', $authorStr));
                    foreach ($authors as $aName) {
                        if (empty($aName)) continue;
                        $stmtA = $pdo->prepare("SELECT id FROM authors WHERE name = ?");
                        $stmtA->execute([$aName]);
                        $author = $stmtA->fetch(PDO::FETCH_ASSOC);
                        if (!$author) {
                            $pdo->prepare("INSERT INTO authors (name) VALUES (?)")->execute([$aName]);
                            $authorId = $pdo->lastInsertId();
                        } else {
                            $authorId = $author['id'];
                        }
                        $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)")->execute([$newBookId, $authorId]);
                    }
                }

                $successCount++;
            }
            $pdo->commit();
            
            $msg = "Nhập dữ liệu hoàn tất! Thành công: $successCount sách.";
            if ($errorCount > 0) {
                $msg .= " Lỗi: $errorCount sách (kiểm tra log nếu cần).";
            }
            echo json_encode(['success' => true, 'message' => $msg, 'errors' => $errors]);
        } catch (\Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống trong quá trình import: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => SimpleXLSX::parseError()]);
    }
    exit;
}

header('Location: index.php');
exit;
