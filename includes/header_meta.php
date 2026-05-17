<?php
// Tránh việc phải lặp lại cấu hình Tailwind và Fonts ở mọi trang
if (!isset($baseUrl)) {
    $baseUrl = function_exists('getBaseUrl') ? getBaseUrl() : '/qltv';
}
?>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
<!-- Local jQuery -->
<script src="<?= $baseUrl ?>/assets/js/jquery.js"></script>
<script>
    const BASE_URL = '<?= $baseUrl ?>';
</script>
<!-- Tùy chọn: Thêm script CDN làm dự phòng nếu bạn thêm class mới mà chưa build lại CSS -->
<!-- Tailwind Configuration -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    primary: '#2563EB',
                    'primary-hover': '#1D4ED8',
                    background: '#F5F7FB',
                    card: '#FFFFFF',
                    'text-main': '#1E293B',
                    'text-sub': '#64748B',
                    border: '#E2E8F0',
                    accent: '#F59E0B',
                },
                borderRadius: {
                    'card': '14px',
                },
                fontFamily: {
                    inter: ['Inter', 'sans-serif'],
                },
                boxShadow: {
                    'header': '0 2px 15px -3px rgba(0, 0, 0, 0.07), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
                    'card-hover': '0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1)',
                }
            }
        }
    }
</script>
