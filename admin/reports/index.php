<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN', 'LIBRARIAN']);
require_once __DIR__ . '/../../config/database.php';

// Lấy thống kê
try {
    $filterMonth = $_GET['month'] ?? date('Y-m');
    $y = date('Y', strtotime($filterMonth));
    $m = date('m', strtotime($filterMonth));

    $totalBorrows = $pdo->query("SELECT COUNT(*) FROM borrow_transactions")->fetchColumn();
    
    $stmtRev = $pdo->prepare("SELECT SUM(total_amount) FROM sales_transactions WHERE MONTH(sale_date) = ? AND YEAR(sale_date) = ?");
    $stmtRev->execute([$m, $y]);
    $monthlyRevenue = $stmtRev->fetchColumn() ?: 0;

    $stmtSales = $pdo->prepare("SELECT SUM(quantity) FROM sales_transaction_details std JOIN sales_transactions st ON std.transaction_id = st.id WHERE MONTH(st.sale_date) = ? AND YEAR(st.sale_date) = ?");
    $stmtSales->execute([$m, $y]);
    $monthlySalesCount = $stmtSales->fetchColumn() ?: 0;
    
    $overdueBooks = $pdo->query("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'BORROWING' AND due_date < NOW()")->fetchColumn();

    $topSellingBooks = $pdo->query("
        SELECT b.title, c.name as category, SUM(std.quantity) as sale_count, SUM(std.subtotal) as revenue
        FROM books b
        JOIN categories c ON b.category_id = c.id
        JOIN sales_transaction_details std ON b.id = std.book_id
        GROUP BY b.id ORDER BY sale_count DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topSellingCategories = $pdo->query("
        SELECT c.name, SUM(std.quantity) as sale_count, SUM(std.subtotal) as revenue
        FROM categories c
        JOIN books b ON c.id = b.category_id
        JOIN sales_transaction_details std ON b.id = std.book_id
        GROUP BY c.id ORDER BY sale_count DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $trendLabels = []; $borrowCounts = []; $returnCounts = [];
    for ($i = 5; $i >= 0; $i--) {
        $monthSql = date('Y-m', strtotime("-$i months"));
        $trendLabels[] = 'Thg ' . date('n', strtotime("-$i months"));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_transactions WHERE DATE_FORMAT(borrow_date, '%Y-%m') = ?");
        $stmt->execute([$monthSql]); $borrowCounts[] = (int)$stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_transaction_details WHERE status = 'RETURNED' AND DATE_FORMAT(return_date, '%Y-%m') = ?");
        $stmt->execute([$monthSql]); $returnCounts[] = (int)$stmt->fetchColumn();
    }

    $categoryData = $pdo->query("
        SELECT c.name, COUNT(d.id) as borrow_count
        FROM categories c
        LEFT JOIN books b ON c.id = b.category_id
        LEFT JOIN book_copies bc ON b.id = bc.book_id
        LEFT JOIN borrow_transaction_details d ON bc.id = d.book_copy_id
        GROUP BY c.id ORDER BY borrow_count DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (\PDOException $e) { die("Lỗi truy vấn: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Báo cáo & Thống kê - Thư Viện Admin</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "primary": "#00236f", "on-primary": "#ffffff", "primary-container": "#1e3a8a",
                        "on-primary-container": "#90a8ff", "secondary": "#5c5f60", "on-secondary": "#ffffff",
                        "surface": "#faf8ff", "on-surface": "#1a1b21", "outline-variant": "#c5c5d3",
                        "surface-container-lowest": "#ffffff"
                    },
                    fontFamily: { "inter": ["Inter", "sans-serif"] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-slate-50 text-on-surface min-h-screen">
<?php include_once __DIR__ . '/../includes/sidebar.php'; ?>
<main class="ml-[280px] flex-1 flex flex-col h-screen overflow-hidden">
    <header class="h-16 bg-white border-b flex items-center justify-between px-6 flex-shrink-0">
        <h2 class="text-lg font-bold text-primary">Trung tâm Báo cáo & Phân tích</h2>
        <div class="flex items-center gap-4">
            <form method="GET" class="flex items-center gap-2 m-0">
                <label for="monthFilter" class="text-xs font-bold text-slate-500 uppercase">Tháng báo cáo:</label>
                <input type="month" id="monthFilter" name="month" value="<?= htmlspecialchars($filterMonth) ?>" onchange="this.form.submit()" class="text-sm font-medium px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:ring-primary focus:border-primary outline-none cursor-pointer">
            </form>
            <a href="#export-section" class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-bold shadow-sm hover:brightness-110">Xuất báo cáo</a>
        </div>
    </header>

    <div class="flex-1 overflow-auto p-6 pt-32">
        <!-- KPIs -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-500 uppercase">Doanh thu (Tháng)</p>
                <h3 class="text-2xl font-black text-primary mt-1"><?php echo number_format($monthlyRevenue); ?>đ</h3>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-500 uppercase">Sách đã bán</p>
                <h3 class="text-2xl font-black text-primary mt-1"><?php echo number_format($monthlySalesCount); ?></h3>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-500 uppercase">Sách quá hạn</p>
                <h3 class="text-2xl font-black text-red-600 mt-1"><?php echo number_format($overdueBooks); ?></h3>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-500 uppercase">Tổng lượt mượn</p>
                <h3 class="text-2xl font-black text-primary mt-1"><?php echo number_format($totalBorrows); ?></h3>
            </div>
        </div>

        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="font-bold mb-4">Xu hướng Mượn & Trả</h3>
                <div class="h-64"><canvas id="trendChart"></canvas></div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="font-bold mb-4">Thể loại ưa chuộng</h3>
                <div class="h-64 flex justify-center"><canvas id="categoryChart"></canvas></div>
            </div>
        </div>

        <!-- Export Section -->
        <div id="export-section" class="bg-white rounded-2xl shadow-lg border border-primary/10 overflow-hidden mb-12">
            <div class="bg-primary p-6 text-white">
                <h3 class="text-xl font-bold">Trung tâm Xuất dữ liệu</h3>
                <p class="text-primary-container/80 text-sm">Hỗ trợ đầy đủ tiếng Việt cho cả Excel và PDF</p>
            </div>
            <div class="p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Sách -->
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200">
                    <h4 class="font-bold mb-4 flex items-center gap-2 text-primary"><span class="material-symbols-outlined">menu_book</span> Báo cáo Kho sách</h4>
                    <div class="flex gap-2">
                        <button onclick="exportData('books', 'excel', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-emerald-50 transition-all">Excel</button>
                        <button onclick="exportData('books', 'pdf', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-red-50 transition-all">PDF (Vietnamese)</button>
                    </div>
                </div>
                <!-- Độc giả -->
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200">
                    <h4 class="font-bold mb-4 flex items-center gap-2 text-primary"><span class="material-symbols-outlined">group</span> Báo cáo Độc giả</h4>
                    <div class="flex gap-2">
                        <button onclick="exportData('readers', 'excel', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-emerald-50 transition-all">Excel</button>
                        <button onclick="exportData('readers', 'pdf', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-red-50 transition-all">PDF (Vietnamese)</button>
                    </div>
                </div>
                <!-- Hoạt động -->
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200">
                    <h4 class="font-bold mb-4 flex items-center gap-2 text-primary"><span class="material-symbols-outlined">history</span> Nhật ký Hệ thống</h4>
                    <div class="flex gap-2">
                        <button onclick="exportData('activities', 'excel', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-emerald-50 transition-all">Excel</button>
                        <button onclick="exportData('activities', 'pdf', this)" class="flex-1 px-4 py-3 bg-white border border-slate-300 rounded-xl font-bold text-xs hover:bg-red-50 transition-all">PDF (Vietnamese)</button>
                    </div>
                </div>
                <!-- Tổng hợp -->
                <div class="p-6 rounded-2xl bg-primary/5 border-2 border-dashed border-primary/20">
                    <h4 class="font-bold mb-4 flex items-center gap-2 text-primary"><span class="material-symbols-outlined">summarize</span> Báo cáo Tổng quát</h4>
                    <div class="flex gap-2">
                        <button onclick="exportData('general', 'excel', this)" class="flex-1 px-4 py-3 bg-emerald-600 text-white rounded-xl font-bold text-xs shadow-md">Xuất Excel</button>
                        <button onclick="exportData('general', 'pdf', this)" class="flex-1 px-4 py-3 bg-red-600 text-white rounded-xl font-bold text-xs shadow-md">Xuất PDF</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    window.exportData = async function(type, format, btn) {
        if (!btn) return;
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="flex items-center gap-2 justify-center"><span class="material-symbols-outlined animate-spin text-sm">refresh</span><span>Đang xử lý...</span></span>';

        try {
            let results = [];
            let reportTitle = "";
            if (type === 'books') {
                reportTitle = "BÁO CÁO KHO SÁCH";
                const r = await fetch('../books/edit.php?action=get_all');
                const d = await r.json(); if (!d.success) throw new Error(d.message);
                results = d.results;
            } else if (type === 'readers') {
                reportTitle = "DANH SÁCH ĐỘC GIẢ";
                const r = await fetch('../users/api_card_manage.php?action=list_all');
                const d = await r.json(); if (!d.success) throw new Error(d.message);
                results = d.results;
            } else if (type === 'activities') {
                reportTitle = "NHẬT KÝ HOẠT ĐỘNG HỆ THỐNG";
                const r = await fetch('../activities/index.php?action=get_all');
                const d = await r.json(); if (!d.success) throw new Error(d.message);
                results = d.results;
            } else if (type === 'general') {
                const selectedMonth = document.getElementById('monthFilter').value;
                reportTitle = "BÁO CÁO TỔNG HỢP HOẠT ĐỘNG (Tháng " + selectedMonth + ")";
                results = {
                    summary: { revenue: "<?php echo number_format($monthlyRevenue); ?>đ", borrows: "<?php echo $totalBorrows; ?>", overdue: "<?php echo $overdueBooks; ?>" },
                    topSellingBooks: <?php echo json_encode($topSellingBooks); ?>,
                    popularCategories: <?php echo json_encode($categoryData); ?>
                };
            }

            if (format === 'excel') generateExcel(type, results);
            else generatePDF(type, reportTitle, results);
        } catch (error) { console.error(error); alert('Lỗi: ' + error.message); }
        finally { btn.disabled = false; btn.innerHTML = originalHTML; }
    };

    function generateExcel(type, data) {
        const workbook = XLSX.utils.book_new();
        if (type === 'general') {
            const summaryWS = XLSX.utils.aoa_to_sheet([['BÁO CÁO TỔNG QUAN'], ['Ngày xuất:', new Date().toLocaleString()], [], ['CHỈ SỐ', 'GIÁ TRỊ'], ['Doanh thu', data.summary.revenue], ['Tổng lượt mượn', data.summary.borrows], ['Sách quá hạn', data.summary.overdue]]);
            XLSX.utils.book_append_sheet(workbook, summaryWS, "Tổng quan");
        } else if (type === 'activities') {
            const rows = [['NHẬT KÝ HOẠT ĐỘNG'],['Ngày xuất:', new Date().toLocaleString()],[],['Thời gian', 'Người dùng', 'Hành động', 'Chi tiết'],...data.map(l => [l.created_at, l.full_name || l.username, l.action, l.details])];
            XLSX.utils.book_append_sheet(workbook, XLSX.utils.aoa_to_sheet(rows), "Nhật ký");
        } else {
            let headers = type === 'books' ? ['Mã Sách', 'Tựa đề', 'Thể loại', 'SL', 'Giá'] : ['Mã ĐG', 'Họ tên', 'Mã Thẻ', 'Trạng thái'];
            let rows = data.map(item => type === 'books' ? [item.book_code, item.title, item.category_name, item.total_quantity, item.price] : [item.reader_code, item.full_name, item.card_number, item.card_status]);
            XLSX.utils.book_append_sheet(workbook, XLSX.utils.aoa_to_sheet([[(type === 'books' ? "DANH SÁCH SÁCH" : "DANH SÁCH ĐỘC GIẢ")], ['Ngày xuất:', new Date().toLocaleString()], [], headers, ...rows]), "Dữ liệu");
        }
        XLSX.writeFile(workbook, `Bao_cao_${type}.xlsx`);
    }

    function generatePDF(type, title, data) {
        const element = document.createElement('div');
        element.style.padding = '40px';
        element.style.fontFamily = "'Inter', sans-serif";
        
        let content = `<div style="margin-bottom: 20px; border-bottom: 2px solid #00236f; padding-bottom: 10px;"><h1 style="color: #00236f; margin: 0; font-size: 20px;">${title}</h1><p style="color: #64748b; margin: 5px 0 0 0; font-size: 12px;">Ngày xuất: ${new Date().toLocaleString()}</p></div>`;

        if (type === 'general') {
            content += `<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 20px;">
                <div style="background: #f8fafc; padding: 10px; border-radius: 8px;"><p style="margin:0; font-size: 10px;">Doanh thu</p><h2 style="margin:0; font-size: 16px; color: #00236f;">${data.summary.revenue}</h2></div>
                <div style="background: #f8fafc; padding: 10px; border-radius: 8px;"><p style="margin:0; font-size: 10px;">Lượt mượn</p><h2 style="margin:0; font-size: 16px; color: #00236f;">${data.summary.borrows}</h2></div>
                <div style="background: #f8fafc; padding: 10px; border-radius: 8px;"><p style="margin:0; font-size: 10px;">Quá hạn</p><h2 style="margin:0; font-size: 16px; color: #ef4444;">${data.summary.overdue}</h2></div>
            </div>`;
        }

        let headers = type === 'books' ? ['Mã Sách', 'Tựa đề', 'SL', 'Giá'] : (type === 'activities' ? ['Thời gian', 'Người dùng', 'Hành động', 'Chi tiết'] : ['Mã ĐG', 'Họ tên', 'Thẻ', 'Trạng thái']);
        let rows = (type === 'general') ? data.topSellingBooks.map(b => [b.title, b.sale_count, b.revenue + 'đ']) : data.map(item => {
            if (type === 'books') return [item.book_code, item.title, item.total_quantity, item.price + 'đ'];
            if (type === 'activities') return [item.created_at, item.full_name || item.username, item.action, item.details];
            return [item.reader_code, item.full_name, item.card_number, item.card_status];
        });

        content += `<table style="width: 100%; border-collapse: collapse; font-size: 10px;">
            <thead style="background: #00236f; color: white;"><tr>${headers.map(h => `<th style="padding: 8px; text-align: left; border: 1px solid #00236f;">${h}</th>`).join('')}</tr></thead>
            <tbody>${rows.map(row => `<tr>${row.map(cell => `<td style="padding: 8px; border: 1px solid #e2e8f0;">${cell}</td>`).join('')}</tr>`).join('')}</tbody>
        </table>`;

        element.innerHTML = content;
        html2pdf().set({ margin: 10, filename: `Bao_cao_${type}.pdf`, html2canvas: { scale: 2 }, jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' } }).from(element).save();
    }

    document.addEventListener('DOMContentLoaded', function() {
        try {
            new Chart(document.getElementById('trendChart').getContext('2d'), { type: 'bar', data: { labels: <?php echo json_encode($trendLabels); ?>, datasets: [{ label: 'Mượn', data: <?php echo json_encode($borrowCounts); ?>, backgroundColor: '#00236f' }, { label: 'Trả', data: <?php echo json_encode($returnCounts); ?>, backgroundColor: '#90a8ff' }] }, options: { responsive: true, maintainAspectRatio: false } });
            new Chart(document.getElementById('categoryChart').getContext('2d'), { type: 'doughnut', data: { labels: <?php echo json_encode(array_column($categoryData, 'name')); ?>, datasets: [{ data: <?php echo json_encode(array_column($categoryData, 'borrow_count')); ?>, backgroundColor: ['#00236f', '#1e3a8a', '#5c5f60', '#c5c5d3', '#4b1c00'] }] }, options: { responsive: true, maintainAspectRatio: false } });
        } catch (e) { console.error('Chart error:', e); }
    });
</script>
</body>
</html>
