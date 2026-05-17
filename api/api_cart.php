<?php
// api_cart.php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (!isset($_SESSION['borrow_cart'])) {
    $_SESSION['borrow_cart'] = [];
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        echo json_encode([
            'success' => true,
            'cart' => $_SESSION['borrow_cart'],
            'total_items' => array_sum(array_column($_SESSION['borrow_cart'], 'quantity'))
        ]);
        break;

    case 'add':
        $bookId = intval($_POST['book_id'] ?? 0);
        $title = $_POST['title'] ?? 'Sách';
        
        // Fetch price if not provided
        require_once __DIR__ . '/../config/database.php';
        $stmtP = $pdo->prepare("SELECT price FROM books WHERE id = ?");
        $stmtP->execute([$bookId]);
        $price = $stmtP->fetchColumn() ?: 0;
        
        if ($bookId <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID sách không hợp lệ.']);
            break;
        }

        // Check total items in cart
        $currentTotal = array_sum(array_column($_SESSION['borrow_cart'], 'quantity'));
        if ($currentTotal >= 5) {
            echo json_encode(['success' => false, 'message' => 'Bạn chỉ có thể mượn tối đa 5 cuốn sách.']);
            break;
        }

        // Add or increment
        $found = false;
        foreach ($_SESSION['borrow_cart'] as &$item) {
            if ($item['book_id'] === $bookId) {
                $item['quantity']++;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $_SESSION['borrow_cart'][] = [
                'book_id' => $bookId,
                'title' => $title,
                'price' => $price,
                'quantity' => 1
            ];
        }

        echo json_encode([
            'success' => true, 
            'message' => 'Đã thêm vào giỏ sách.',
            'total_items' => $currentTotal + 1
        ]);
        break;

    case 'remove':
        $bookId = intval($_POST['book_id'] ?? 0);
        foreach ($_SESSION['borrow_cart'] as $key => $item) {
            if ($item['book_id'] === $bookId) {
                unset($_SESSION['borrow_cart'][$key]);
                $_SESSION['borrow_cart'] = array_values($_SESSION['borrow_cart']); // Re-index
                break;
            }
        }
        echo json_encode([
            'success' => true, 
            'message' => 'Đã xóa khỏi giỏ sách.',
            'total_items' => array_sum(array_column($_SESSION['borrow_cart'], 'quantity'))
        ]);
        break;

    case 'update':
        $bookId = intval($_POST['book_id'] ?? 0);
        $newQty = intval($_POST['quantity'] ?? 1);
        
        if ($bookId <= 0 || $newQty < 1) {
            echo json_encode(['success' => false, 'message' => 'Thông tin không hợp lệ.']);
            break;
        }

        // Calculate total excluding this book's current quantity
        $otherTotal = 0;
        foreach ($_SESSION['borrow_cart'] as $item) {
            if ($item['book_id'] !== $bookId) {
                $otherTotal += $item['quantity'];
            }
        }

        if ($otherTotal + $newQty > 5) {
            echo json_encode(['success' => false, 'message' => 'Tổng cộng không được vượt quá 5 cuốn sách.']);
            break;
        }

        // Update quantity
        foreach ($_SESSION['borrow_cart'] as &$item) {
            if ($item['book_id'] === $bookId) {
                $item['quantity'] = $newQty;
                break;
            }
        }

        echo json_encode([
            'success' => true, 
            'message' => 'Đã cập nhật số lượng.',
            'total_items' => $otherTotal + $newQty
        ]);
        break;

    case 'clear':
        $_SESSION['borrow_cart'] = [];
        echo json_encode(['success' => true, 'message' => 'Đã dọn dẹp giỏ sách.']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ.']);
        break;
}
