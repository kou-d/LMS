<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

$error   = '';
$success = '';

// Fetch lookups
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$publishers = $pdo->query("SELECT id, name FROM publishers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_code      = trim($_POST['book_code'] ?? '');
    $isbn           = trim($_POST['isbn'] ?? '');
    $title          = trim($_POST['title'] ?? '');
    $author_name    = trim($_POST['author_name'] ?? '');
    $category_id    = !empty($_POST['category_id'])  ? (int)$_POST['category_id']  : null;
    $publisher_id   = !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : null;
    $publish_year   = !empty($_POST['publish_year'])  ? (int)$_POST['publish_year']  : null;
    $language       = trim($_POST['language'] ?? 'Tiếng Việt');
    $shelf_location = trim($_POST['shelf_location'] ?? '');
    $description    = trim($_POST['description'] ?? '');
    $total_quantity = max(1, (int)($_POST['total_quantity'] ?? 1));
    $price          = (float)($_POST['price'] ?? 0);

    if (empty($book_code) || empty($title)) {
        $error = 'Vui lòng điền mã sách và tựa đề.';
    } else {
        // Handle file upload
        $cover_image = null;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../assets/img/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = time() . '_' . basename($_FILES['cover_image']['name']);
            $targetPath = $uploadDir . $fileName;
            $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
            if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $targetPath)) {
                    $cover_image = $fileName;
                }
            } else {
                $error = 'Chỉ cho phép tải lên hình ảnh (JPG, JPEG, PNG, GIF).';
            }
        }

        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO books (book_code, isbn, title, category_id, publisher_id, publish_year, language, description, shelf_location, total_quantity, price, cover_image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $book_code, $isbn, $title, $category_id, $publisher_id,
                    $publish_year, $language, $description, $shelf_location, $total_quantity, $price, $cover_image
                ]);
            $newBookId = $pdo->lastInsertId();

            // Tạo book copies
            if ($total_quantity > 0) {
                $stmtCopy = $pdo->prepare("INSERT INTO book_copies (book_id, barcode) VALUES (?, ?)");
                for ($i = 1; $i <= $total_quantity; $i++) {
                    $barcode = $book_code . '-' . sprintf('%03d', $i);
                    $stmtCopy->execute([$newBookId, $barcode]);
                }
            }

            // Xử lý tác giả
            if (!empty($author_name)) {
                $stmtA = $pdo->prepare("SELECT id FROM authors WHERE name = ?");
                $stmtA->execute([$author_name]);
                $author = $stmtA->fetch(PDO::FETCH_ASSOC);
                if (!$author) {
                    $pdo->prepare("INSERT INTO authors (name) VALUES (?)")->execute([$author_name]);
                    $authorId = $pdo->lastInsertId();
                } else {
                    $authorId = $author['id'];
                }
                $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)")->execute([$newBookId, $authorId]);
            }

            $success = "Thêm sách «{$title}» thành công! Đã tạo {$total_quantity} bản sao.";
        } catch (\PDOException $e) {
            $error = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Thêm Sách Mới - Thư Viện Admin</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
  tailwind.config = {
    darkMode: "class",
    theme: {
      extend: {
        "colors": {
          "surface-variant": "#e3e1e9",
          "surface-container-highest": "#e3e1e9",
          "tertiary-fixed-dim": "#ffb691",
          "outline-variant": "#c5c5d3",
          "on-tertiary-fixed": "#341100",
          "on-primary-fixed-variant": "#264191",
          "on-tertiary-container": "#f39461",
          "surface-tint": "#4059aa",
          "surface": "#faf8ff",
          "error-container": "#ffdad6",
          "primary-container": "#1e3a8a",
          "on-tertiary-fixed-variant": "#773205",
          "on-error-container": "#93000a",
          "surface-container-low": "#f4f3fa",
          "on-primary-fixed": "#00164e",
          "inverse-on-surface": "#f1f0f7",
          "on-background": "#1a1b21",
          "primary-fixed": "#dce1ff",
          "on-secondary-container": "#606365",
          "secondary-fixed-dim": "#c5c6c8",
          "on-surface": "#1a1b21",
          "on-secondary-fixed": "#191c1e",
          "surface-container-lowest": "#ffffff",
          "secondary": "#5c5f60",
          "background": "#faf8ff",
          "outline": "#757682",
          "tertiary-fixed": "#ffdbcb",
          "error": "#ba1a1a",
          "tertiary-container": "#6e2c00",
          "surface-container-high": "#e9e7ef",
          "surface-dim": "#dad9e1",
          "tertiary": "#4b1c00",
          "primary": "#00236f",
          "on-secondary": "#ffffff",
          "on-error": "#ffffff",
          "surface-bright": "#faf8ff",
          "on-secondary-fixed-variant": "#444749",
          "secondary-container": "#dee0e2",
          "surface-container": "#eeedf4",
          "on-surface-variant": "#444651",
          "on-primary-container": "#90a8ff",
          "inverse-primary": "#b6c4ff",
          "primary-fixed-dim": "#b6c4ff",
          "inverse-surface": "#2f3036",
          "on-tertiary": "#ffffff",
          "on-primary": "#ffffff",
          "secondary-fixed": "#e1e2e4"
        },
        "borderRadius": {
          "DEFAULT": "0.125rem",
          "lg": "0.25rem",
          "xl": "0.5rem",
          "full": "0.75rem"
        },
        "spacing": {
          "base": "4px",
          "gutter": "16px",
          "container-padding": "24px",
          "stack-md": "16px",
          "stack-lg": "32px",
          "stack-sm": "8px"
        },
        "fontFamily": {
          "display": ["Inter"],
          "label-md": ["Inter"],
          "body-lg": ["Inter"],
          "headline-lg": ["Inter"],
          "label-sm": ["Inter"],
          "body-md": ["Inter"],
          "headline-md": ["Inter"],
          "body-sm": ["Inter"]
        },
        "fontSize": {
          "display": ["36px", {"lineHeight": "44px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
          "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "600"}],
          "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
          "headline-lg": ["28px", {"lineHeight": "36px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
          "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "500"}],
          "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
          "headline-md": ["20px", {"lineHeight": "28px", "fontWeight": "600"}],
          "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}]
        }
      }
    }
  }
</script>
<style>
  body { font-family: 'Inter', sans-serif; }
  .material-symbols-outlined {
    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    vertical-align: middle;
  }
  .form-input {
    @apply w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2.5 font-body-sm text-body-sm text-on-surface placeholder-on-surface-variant/50 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all;
  }
  .form-label {
    @apply block font-label-md text-label-md text-on-surface-variant mb-1.5;
  }
</style>
</head>
<body class="bg-background text-on-background min-h-screen">

<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>

<!-- Main Content -->
<main class="ml-[280px] pt-32 p-container-padding">

  <!-- Page Header -->
  <div class="flex items-center gap-4 mb-stack-lg">
    <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center shadow-md">
      <span class="material-symbols-outlined text-on-primary text-2xl">auto_stories</span>
    </div>
    <div>
      <h2 class="font-display text-display text-primary">Thêm Sách Mới</h2>
      <p class="font-body-md text-body-md text-on-surface-variant">Điền thông tin để thêm đầu sách vào kho tài liệu</p>
    </div>
  </div>

  <?php if ($error): ?>
  <div class="flex items-center gap-3 bg-error-container text-on-error-container border border-error/20 px-4 py-3 rounded-xl mb-stack-md">
    <span class="material-symbols-outlined text-error">error</span>
    <span class="font-body-sm text-body-sm"><?= htmlspecialchars($error) ?></span>
  </div>
  <?php endif; ?>

  <?php if ($success): ?>
  <div class="flex items-center gap-3 bg-emerald-50 text-emerald-800 border border-emerald-200 px-4 py-3 rounded-xl mb-stack-md">
    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
    <span class="font-body-sm text-body-sm"><?= htmlspecialchars($success) ?></span>
    <a href="index.php" class="ml-auto font-label-md text-label-md text-primary hover:underline">← Quay lại danh sách</a>
  </div>
  <?php endif; ?>

  <form method="POST" action="create.php" id="createForm" enctype="multipart/form-data">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">

      <!-- Left: Main Info -->
      <div class="lg:col-span-2 space-y-gutter">

        <!-- Basic Info Card -->
        <div class="bg-white rounded-xl border border-outline-variant shadow-[0_1px_3px_rgba(0,0,0,0.05)] overflow-hidden">
          <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low">
            <span class="material-symbols-outlined text-primary">info</span>
            <h3 class="font-headline-md text-headline-md text-on-surface">Thông tin cơ bản</h3>
          </div>
          <div class="p-6 space-y-5">

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="form-label" for="book_code">Mã sách <span class="text-error">*</span></label>
                <input type="text" id="book_code" name="book_code" class="form-input"
                  placeholder="VD: TVS-001"
                  value="<?= htmlspecialchars($_POST['book_code'] ?? '') ?>" required>
              </div>
              <div>
                <label class="form-label" for="isbn">ISBN</label>
                <input type="text" id="isbn" name="isbn" class="form-input"
                  placeholder="VD: 978-604-2-..."
                  value="<?= htmlspecialchars($_POST['isbn'] ?? '') ?>">
              </div>
            </div>

            <div>
              <label class="form-label" for="title">Tựa đề sách <span class="text-error">*</span></label>
              <input type="text" id="title" name="title" class="form-input"
                placeholder="Nhập tựa đề sách..."
                value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
            </div>

            <div>
              <label class="form-label" for="author_name">Tác giả</label>
              <input type="text" id="author_name" name="author_name" class="form-input"
                placeholder="Tên tác giả..."
                value="<?= htmlspecialchars($_POST['author_name'] ?? '') ?>">
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="form-label" for="category_id">Thể loại</label>
                <select id="category_id" name="category_id" class="form-input">
                  <option value="">-- Chọn thể loại --</option>
                  <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="form-label" for="publisher_id">Nhà xuất bản</label>
                <select id="publisher_id" name="publisher_id" class="form-input">
                  <option value="">-- Chọn NXB --</option>
                  <?php foreach ($publishers as $pub): ?>
                  <option value="<?= $pub['id'] ?>" <?= ($_POST['publisher_id'] ?? '') == $pub['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($pub['name']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="form-label" for="publish_year">Năm xuất bản</label>
                <input type="number" id="publish_year" name="publish_year" class="form-input"
                  placeholder="<?= date('Y') ?>" min="1800" max="<?= date('Y') ?>"
                  value="<?= htmlspecialchars($_POST['publish_year'] ?? '') ?>">
              </div>
              <div>
                <label class="form-label" for="language">Ngôn ngữ</label>
                <input type="text" id="language" name="language" class="form-input"
                  placeholder="Tiếng Việt"
                  value="<?= htmlspecialchars($_POST['language'] ?? 'Tiếng Việt') ?>">
              </div>
            </div>

          </div>
        </div>

        <!-- Description Card — full width under basic info -->
        <div class="bg-white rounded-xl border border-outline-variant shadow-[0_1px_3px_rgba(0,0,0,0.05)] overflow-hidden">
          <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low">
            <span class="material-symbols-outlined text-primary">subject</span>
            <h3 class="font-headline-md text-headline-md text-on-surface">Tóm tắt nội dung</h3>
            <span class="ml-auto font-label-sm text-label-sm text-on-surface-variant">Không bắt buộc</span>
          </div>
          <div class="p-6">
            <textarea id="description" name="description" rows="6"
              class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-3 font-body-sm text-body-sm text-on-surface placeholder-on-surface-variant/40 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all resize-none leading-relaxed"
              placeholder="Nhập tóm tắt nội dung, giới thiệu sách, chủ đề hoặc các thông tin bổ sung..."
              id="description" name="description"
            ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            <div class="flex items-center justify-between mt-2">
              <p class="font-label-sm text-label-sm text-on-surface-variant">Hỗ trợ văn bản thường. Tối đa 2000 ký tự.</p>
              <span id="charCount" class="font-label-sm text-label-sm text-on-surface-variant">0 / 2000</span>
            </div>
          </div>
        </div>

      </div>

      <!-- Right: Inventory Info -->
      <div class="space-y-gutter">

        <!-- Inventory Card -->
        <div class="bg-white rounded-xl border border-outline-variant shadow-[0_1px_3px_rgba(0,0,0,0.05)] overflow-hidden">
          <div class="flex items-center gap-3 px-6 py-4 border-b border-outline-variant bg-surface-container-low">
            <span class="material-symbols-outlined text-primary">inventory_2</span>
            <h3 class="font-headline-md text-headline-md text-on-surface">Thông tin kho</h3>
          </div>
          <div class="p-6 space-y-5">

            <div>
              <label class="form-label" for="cover_image">Ảnh bìa</label>
              <div class="flex items-center gap-4">
                <div class="w-20 h-28 bg-surface-container border border-outline-variant rounded-lg overflow-hidden flex items-center justify-center flex-shrink-0">
                  <img id="previewImage" src="../../assets/img/no-cover.png" alt="Preview" class="w-full h-full object-cover hidden">
                  <span id="previewPlaceholder" class="material-symbols-outlined text-outline text-3xl">image</span>
                </div>
                <div class="flex-1">
                  <input type="file" id="cover_image" name="cover_image" accept="image/*" class="w-full text-body-sm text-on-surface-variant file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-label-sm file:font-semibold file:bg-primary-fixed file:text-on-primary-fixed hover:file:bg-primary-fixed-dim transition-colors cursor-pointer"
                    onchange="if(this.files[0]) { document.getElementById('previewImage').src = window.URL.createObjectURL(this.files[0]); document.getElementById('previewImage').classList.remove('hidden'); document.getElementById('previewPlaceholder').classList.add('hidden'); }">
                  <p class="font-label-sm text-label-sm text-on-surface-variant mt-2">Định dạng: JPG, PNG, GIF.</p>
                </div>
              </div>
            </div>

            <div>
              <label class="form-label" for="total_quantity">
                Số lượng sách nhập <span class="text-error">*</span>
              </label>
              <div class="flex items-center gap-2">
                <button type="button" onclick="adjustQty(-1)"
                  class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container border border-outline-variant hover:bg-surface-container-high text-on-surface transition-colors font-bold text-xl">−</button>
                <input type="number" id="total_quantity" name="total_quantity" class="form-input text-center font-bold text-lg"
                  min="1" max="999"
                  value="<?= htmlspecialchars($_POST['total_quantity'] ?? '1') ?>">
                <button type="button" onclick="adjustQty(1)"
                  class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container border border-outline-variant hover:bg-surface-container-high text-on-surface transition-colors font-bold text-xl">+</button>
              </div>
              <p class="font-label-sm text-label-sm text-on-surface-variant mt-1.5">
                Hệ thống sẽ tự động tạo mã barcode cho từng bản sao.
              </p>
            </div>

            <div>
              <label class="form-label" for="price">Giá bán (VNĐ)</label>
              <input type="number" id="price" name="price" class="form-input"
                placeholder="VD: 150000" step="1000"
                value="<?= htmlspecialchars($_POST['price'] ?? '0') ?>">
            </div>

            <div>
              <label class="form-label" for="shelf_location">Vị trí kệ sách</label>
              <input type="text" id="shelf_location" name="shelf_location" class="form-input"
                placeholder="VD: A1-K3"
                value="<?= htmlspecialchars($_POST['shelf_location'] ?? '') ?>">
            </div>

          </div>
        </div>

        <!-- Preview Card -->
        <div class="bg-gradient-to-br from-primary/5 to-primary/10 rounded-xl border border-primary/20 p-5">
          <div class="flex items-center gap-2 mb-3">
            <span class="material-symbols-outlined text-primary text-sm">lightbulb</span>
            <span class="font-label-md text-label-md text-primary">Lưu ý</span>
          </div>
          <ul class="space-y-2 font-body-sm text-body-sm text-on-surface-variant">
            <li class="flex items-start gap-2">
              <span class="material-symbols-outlined text-sm mt-0.5 text-primary">check_small</span>
              Mã sách phải là <strong>duy nhất</strong> trong hệ thống.
            </li>
            <li class="flex items-start gap-2">
              <span class="material-symbols-outlined text-sm mt-0.5 text-primary">check_small</span>
              Mỗi bản sao sẽ được tạo barcode tự động theo dạng <code class="bg-white/60 px-1 rounded text-xs">MÃ-001</code>.
            </li>
            <li class="flex items-start gap-2">
              <span class="material-symbols-outlined text-sm mt-0.5 text-primary">check_small</span>
              Có thể thêm tác giả, sửa thông tin sau khi lưu.
            </li>
          </ul>
        </div>

        <!-- Submit Buttons -->
        <div class="space-y-3">
          <button type="submit"
            class="w-full flex items-center justify-center gap-2 py-3 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:bg-primary/90 transition-all shadow-md active:scale-[0.98]">
            <span class="material-symbols-outlined">save</span>
            Lưu & Thêm sách
          </button>
          <a href="index.php"
            class="w-full flex items-center justify-center gap-2 py-3 bg-surface-container border border-outline-variant text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-high transition-colors">
            <span class="material-symbols-outlined">close</span>
            Hủy bỏ
          </a>
        </div>

      </div>
    </div>
  </form>
</main>

<script>
function adjustQty(delta) {
  const inp = document.getElementById('total_quantity');
  const val = parseInt(inp.value) || 1;
  inp.value = Math.max(1, Math.min(999, val + delta));
}

// Character counter for description
const descTa = document.getElementById('description');
const charCount = document.getElementById('charCount');
const maxChars = 2000;

function updateCharCount() {
  const len = descTa.value.length;
  charCount.textContent = len + ' / ' + maxChars;
  if (len > maxChars * 0.9) {
    charCount.className = 'font-label-sm text-label-sm text-error';
  } else if (len > maxChars * 0.7) {
    charCount.className = 'font-label-sm text-label-sm text-tertiary';
  } else {
    charCount.className = 'font-label-sm text-label-sm text-on-surface-variant';
  }
  if (len > maxChars) descTa.value = descTa.value.substring(0, maxChars);
}

if (descTa) {
  descTa.addEventListener('input', updateCharCount);
  updateCharCount(); // init on page load if value pre-filled
}
</script>
</main>
</body>
</html>
