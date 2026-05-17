<?php
// includes/header.php
require_once __DIR__ . '/functions.php';
$baseUrl = getBaseUrl();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống Quản lý Thư viện</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome cho các icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
</head>
<body class="bg-light">

<nav class="sticky top-0 z-50 bg-white shadow-header py-4">
    <div class="container mx-auto px-4 md:px-8 flex items-center justify-between">
        <a class="flex items-center gap-2 text-2xl font-extrabold text-primary tracking-tight" href="<?php echo $baseUrl; ?>/index.php">
            <span class="material-symbols-outlined text-3xl">book_4</span>
            Thư Viện
        </a>
        
        <div class="hidden md:flex items-center gap-10">
            <a class="text-text-main font-semibold hover:text-primary transition-colors" href="<?php echo $baseUrl; ?>/index.php">Trang chủ</a>
            <a class="text-text-main font-semibold hover:text-primary transition-colors" href="<?php echo $baseUrl; ?>/categories.php">Danh mục</a>
            
            <?php if (isLoggedIn()): ?>
                <?php 
                    $role = getCurrentUserRole();
                    if ($role === 'ADMIN' || $role === 'LIBRARIAN'): 
                ?>
                    <div class="relative group">
                        <button class="flex items-center gap-1 text-text-main font-semibold group-hover:text-primary transition-colors">
                            Quản lý
                            <span class="material-symbols-outlined text-lg">expand_more</span>
                        </button>
                        <div class="absolute left-0 mt-2 w-56 bg-white rounded-2xl shadow-card-hover border border-border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50 p-2">
                            <a class="block px-4 py-3 text-primary font-bold hover:bg-blue-50 rounded-xl mb-1" href="<?php echo $baseUrl; ?>/admin/index.php">
                                <span class="material-symbols-outlined text-lg align-middle mr-2">dashboard</span> Dashboard
                            </a>
                            <div class="h-px bg-border my-1"></div>
                            <a class="block px-4 py-2 text-text-main hover:bg-slate-50 rounded-xl" href="<?php echo $baseUrl; ?>/admin/books/index.php">Sách & Tài liệu</a>
                            <a class="block px-4 py-2 text-text-main hover:bg-slate-50 rounded-xl" href="<?php echo $baseUrl; ?>/admin/transactions/index.php">Mượn - Trả sách</a>
                            <?php if ($role === 'ADMIN'): ?>
                                <div class="h-px bg-border my-1"></div>
                                <a class="block px-4 py-2 text-text-main hover:bg-slate-50 rounded-xl" href="<?php echo $baseUrl; ?>/admin/users/index.php">Người dùng & Độc giả</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="flex items-center gap-4">
            <?php if (isLoggedIn()): ?>
                <div class="relative group">
                    <button class="flex items-center gap-3 bg-slate-50 px-4 py-2 rounded-2xl border border-border hover:border-primary transition-all">
                        <span class="material-symbols-outlined text-primary">account_circle</span>
                        <span class="text-text-main font-bold text-sm"><?php echo htmlspecialchars(getCurrentUserFullName()); ?></span>
                    </button>
                    <div class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-card-hover border border-border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50 p-2">
                        <a class="block px-4 py-3 text-text-main hover:bg-slate-50 rounded-xl" href="<?php echo $baseUrl; ?>/reader/profile.php">Hồ sơ cá nhân</a>
                        <a class="block px-4 py-3 text-text-main hover:bg-slate-50 rounded-xl" href="<?php echo $baseUrl; ?>/reader/history.php">Lịch sử mượn</a>
                        <div class="h-px bg-border my-1"></div>
                        <a class="block px-4 py-3 text-red-600 font-bold hover:bg-red-50 rounded-xl" href="<?php echo $baseUrl; ?>/auth/logout.php">Đăng xuất</a>
                    </div>
                </div>
            <?php else: ?>
                <a class="bg-primary text-white font-bold px-6 py-2.5 rounded-2xl hover:bg-primary-hover transition-all shadow-md bg-gradient-to-tr from-primary to-blue-500" href="<?php echo $baseUrl; ?>/auth/login.php">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mx-auto px-4 md:px-8 mt-10">
    <?php displayFlashMessage(); ?>