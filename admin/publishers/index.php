<?php
// admin/publishers/index.php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

// Xử lý thêm NXB
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO publishers (name, address, phone) VALUES (?, ?, ?)");
            $stmt->execute([$name, $address, $phone]);
            $_SESSION['flash_success'] = 'Đã thêm NXB thành công.';
            header("Location: index.php");
            exit();
        } catch (\PDOException $e) {
            $_SESSION['flash_error'] = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}
?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Thêm NXB Mới</div>
            <div class="card-body">
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Tên nhà xuất bản <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Địa chỉ</label>
                        <textarea class="form-control" name="address" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Lưu NXB</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Danh Sách Nhà Xuất Bản</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên NXB</th>
                            <th>Địa chỉ</th>
                            <th>Số điện thoại</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->query("SELECT * FROM publishers ORDER BY id DESC");
                        while ($pub = $stmt->fetch()) {
                            echo "<tr>";
                            echo "<td>{$pub['id']}</td>";
                            echo "<td class='fw-semibold'>" . htmlspecialchars($pub['name']) . "</td>";
                            echo "<td>" . htmlspecialchars($pub['address']) . "</td>";
                            echo "<td>" . htmlspecialchars($pub['phone']) . "</td>";
                            echo "<td>
                                <button class='btn btn-sm btn-outline-primary'><i class='fas fa-edit'></i></button>
                            </td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
