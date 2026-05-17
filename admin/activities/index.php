<?php
// admin/activities/index.php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']); 
require_once __DIR__ . '/../../config/database.php';

// 1. Export API Handler
if (isset($_GET['action']) && $_GET['action'] === 'get_all') {
    header('Content-Type: application/json');
    try {
        $stmtAll = $pdo->query("
            SELECT l.*, u.full_name, u.username, u.role
            FROM activity_logs l
            LEFT JOIN users u ON l.user_id = u.id
            ORDER BY l.created_at DESC
        ");
        $allLogs = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'results' => $allLogs]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Phân trang
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Tổng số log
$totalLogs = $pdo->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

// Lấy danh sách logs kèm thông tin user
$stmt = $pdo->prepare("
    SELECT l.*, u.full_name, u.username, u.role
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html class="light" lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Nhật ký hoạt động - Thư Viện Admin</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "primary": "#00236f",
                    "on-primary": "#ffffff",
                    "surface-container": "#eeedf4",
                    "surface-container-high": "#e9e7ef",
                    "on-surface": "#1a1b21",
                    "on-surface-variant": "#444651",
                    "outline-variant": "#c5c5d3",
                    "background": "#faf8ff",
                    "error": "#ba1a1a",
                    "error-container": "#ffdad6"
            }
          }
        }
      }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #faf8ff; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background text-on-surface">
<?php 
// Includes Sidebar and Topbar
include_once __DIR__ . '/../includes/sidebar.php';
include_once __DIR__ . '/../includes/topbar.php';
?>
<!-- Main Content Area -->
<main class="ml-[260px] pt-16 min-h-screen">
<div class="p-8">
        <!-- Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl border border-outline-variant shadow-sm">
                <p class="text-sm font-medium text-on-surface-variant mb-1">Tổng số hoạt động</p>
                <h3 class="text-3xl font-bold text-on-surface"><?php echo number_format($totalLogs); ?></h3>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-outline-variant shadow-sm">
                <p class="text-sm font-medium text-on-surface-variant mb-1">Hoạt động hôm nay</p>
                <h3 class="text-3xl font-bold text-primary">
                    <?php 
                        echo $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
                    ?>
                </h3>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-outline-variant shadow-sm">
                <p class="text-sm font-medium text-on-surface-variant mb-1">Số người dùng hoạt động</p>
                <h3 class="text-3xl font-bold text-on-surface">
                    <?php 
                        echo $pdo->query("SELECT COUNT(DISTINCT user_id) FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();
                    ?>
                </h3>
            </div>
        </div>

        <!-- Logs Table -->
        <div class="bg-white rounded-2xl border border-outline-variant shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-high text-on-surface-variant text-xs uppercase tracking-wider">
                            <th class="px-6 py-4 font-bold">Thời gian</th>
                            <th class="px-6 py-4 font-bold">Người dùng</th>
                            <th class="px-6 py-4 font-bold">Hành động</th>
                            <th class="px-6 py-4 font-bold">Module</th>
                            <th class="px-6 py-4 font-bold">Chi tiết</th>
                            <th class="px-6 py-4 font-bold">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30 text-sm">
                        <?php foreach ($logs as $log): 
                            $badgeColor = 'bg-gray-100 text-gray-700';
                            if (strpos($log['action'], 'CREATE') !== false || strpos($log['action'], 'ADD') !== false) $badgeColor = 'bg-emerald-100 text-emerald-700';
                            if (strpos($log['action'], 'UPDATE') !== false || strpos($log['action'], 'EDIT') !== false) $badgeColor = 'bg-amber-100 text-amber-700';
                            if (strpos($log['action'], 'DELETE') !== false) $badgeColor = 'bg-red-100 text-red-700';
                            if (strpos($log['action'], 'LOGIN') !== false) $badgeColor = 'bg-primary/10 text-primary';
                        ?>
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-6 py-4 text-on-surface-variant whitespace-nowrap">
                                <?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-on-surface"><?php echo htmlspecialchars($log['full_name'] ?? 'Hệ thống'); ?></div>
                                <div class="text-xs text-on-surface-variant">@<?php echo htmlspecialchars($log['username'] ?? 'system'); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase <?php echo $badgeColor; ?>">
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-on-surface-variant italic"><?php echo htmlspecialchars($log['module']); ?></td>
                            <td class="px-6 py-4 text-on-surface max-w-md truncate" title="<?php echo htmlspecialchars($log['description']); ?>">
                                <?php echo htmlspecialchars($log['description']); ?>
                            </td>
                            <td class="px-6 py-4 text-xs font-mono text-outline"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant">Chưa có nhật ký hoạt động nào.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="px-6 py-4 bg-surface-container-low border-t border-outline-variant flex items-center justify-between">
                <p class="text-xs text-on-surface-variant italic">Hiển thị trang <?php echo $page; ?> / <?php echo $totalPages; ?></p>
                <div class="flex items-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>" class="p-2 hover:bg-white rounded-lg transition-colors"><span class="material-symbols-outlined">chevron_left</span></a>
                    <?php endif; ?>
                    
                    <div class="flex items-center gap-1">
                        <?php 
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                        <a href="?page=<?php echo $i; ?>" class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-bold <?php echo $i === $page ? 'bg-primary text-white shadow-md' : 'hover:bg-white text-on-surface-variant'; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page+1; ?>" class="p-2 hover:bg-white rounded-lg transition-colors"><span class="material-symbols-outlined">chevron_right</span></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>
