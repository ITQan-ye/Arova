<?php
/**
 * AROVA — Master Admin Unified Layout Start
 * Strictly follows AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

$pageTitle = $pageTitle ?? 'لوحة الإدارة العامة';
$activeMenu = $activeMenu ?? 'dashboard';
$breadcrumbs = $breadcrumbs ?? [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php']
];
$pageActions = $pageActions ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="<?= getBaseUrl('public/css/base/variables.css') ?>">
    <link rel="stylesheet" href="<?= getBaseUrl('public/css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= getBaseUrl('public/css/admin/admin.css') ?>">

    <!-- Chart.js for Interactive Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="dashboard-shell">

    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="adminSidebar">
        
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <span class="header-brand">
                    <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="site-header-logo">
                </span>
                <span><?= APP_NAME ?></span>
            </a>
        </div>

        <nav class="sidebar-nav">
            
            <!-- 1. الرئيسية: عنصر أساسي ومستقل ولا يعتبر فرعياً -->
            <div class="nav-section-title"></div>
            <a href="dashboard.php" class="nav-item nav-item-standalone <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>

            <!-- Group 2: إدارة المستخدمين -->
            <div class="sidebar-nav-group" data-group="users">
                <div class="nav-group-header">
                    <span class="group-title"><i class="fas fa-users-gear group-icon"></i> إدارة المستخدمين</span>
                    <i class="fas fa-chevron-down group-chevron"></i>
                </div>
                <div class="nav-group-items">
                    <!-- <a href="add-user.php" class="nav-item <?= $activeMenu === 'add-user' ? 'active' : '' ?>">
                        <i class="fas fa-user-plus"></i>
                        <span>إضافة مستخدم جديد</span>
                    </a> -->
                    <a href="users.php" class="nav-item <?= $activeMenu === 'users' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i>
                        <span>بيانات المستخدمين</span>
                    </a>
                    <a href="tailors.php" class="nav-item <?= $activeMenu === 'tailors' ? 'active' : '' ?>">
                        <i class="fas fa-scissors"></i>
                        <span>بيانات الخياطين </span>
                    </a>
                    <a href="fabric-shops.php" class="nav-item <?= $activeMenu === 'fabric-shops' ? 'active' : '' ?>">
                        <i class="fas fa-store"></i>
                        <span>بيانات متاجر الأقمشة</span>
                    </a>
                    <a href="customers.php" class="nav-item <?= $activeMenu === 'customers' ? 'active' : '' ?>">
                        <i class="fas fa-female"></i>
                        <span>بيانات العميلات</span>
                    </a>
                    <a href="employees.php" class="nav-item <?= $activeMenu === 'employees' ? 'active' : '' ?>">
                        <i class="fas fa-user-tie"></i>
                        <span>بيانات الموظفين </span>
                    </a>
                </div>
            </div>

            <!-- Group 3: العمليات والطلبات -->
            <div class="sidebar-nav-group" data-group="operations">
                <div class="nav-group-header">
                    <span class="group-title"><i class="fas fa-clipboard-list group-icon"></i> العمليات والطلبات</span>
                    <i class="fas fa-chevron-down group-chevron"></i>
                </div>
                <div class="nav-group-items">
                    <a href="orders.php" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                        <i class="fas fa-dolly"></i>
                        <span>إدارة الطلبات</span>
                        <?php if ($ordersCount > 0): ?>
                            <span class="badge badge-count" title="طلبات جديدة"><?= $ordersCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="payments.php" class="nav-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                        <i class="fas fa-receipt"></i>
                        <span>المالية والدفع</span>
                    </a>
                </div>
            </div>

            <!-- Group 4: خدمة العملاء والشكاوي -->
            <div class="sidebar-nav-group" data-group="support">
                <div class="nav-group-header">
                    <span class="group-title"><i class="fas fa-shield-halved group-icon"></i> خدمة العملاء</span>
                    <i class="fas fa-chevron-down group-chevron"></i>
                </div>
                <div class="nav-group-items">
                    <a href="complaints.php" class="nav-item <?= $activeMenu === 'complaints' ? 'active' : '' ?>">
                        <i class="fas fa-file-circle-exclamation"></i>
                        <span>إدارة الشكاوى</span>
                        <?php if ($openComplaintsCount > 0): ?>
                            <span class="badge badge-count" title="شكاوى مفتوحة"><?= $openComplaintsCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="reviews.php" class="nav-item <?= $activeMenu === 'reviews' ? 'active' : '' ?>">
                        <i class="fas fa-comments"></i>
                        <span>إدارة التقييمات</span>
                    </a>
                </div>
            </div>

            <!-- Group 5: الأمان وإعدادات النظام -->
            <div class="sidebar-nav-group" data-group="system">
                <div class="nav-group-header">
                    <span class="group-title"><i class="fas fa-gears group-icon"></i> النظام والأمان</span>
                    <i class="fas fa-chevron-down group-chevron"></i>
                </div>
                <div class="nav-group-items">
                    <a href="activity-logs.php" class="nav-item <?= $activeMenu === 'activity-logs' ? 'active' : '' ?>">
                        <i class="fas fa-list-check"></i>
                        <span>سجل النشاط</span>
                    </a>
                    <a href="settings.php" class="nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <i class="fas fa-sliders"></i>
                        <span>إعدادات النظام</span>
                    </a>
                    <a href="profile.php" class="nav-item <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                        <i class="fas fa-id-card"></i>
                        <span>الملف الإداري</span>
                    </a>
                    <a href="change-password.php" class="nav-item <?= $activeMenu === 'change-password' ? 'active' : '' ?>">
                        <i class="fas fa-key"></i>
                        <span>تغيير كلمة المرور</span>
                    </a>
                    <a href="<?= getBaseUrl('auth/logout.php') ?>" class="nav-item" style="color: #F87171;">
                        <i class="fas fa-right-from-bracket" style="color: #F87171;"></i>
                        <span>تسجيل الخروج</span>
                    </a>
                </div>
            </div>

        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-mini-avatar">
                    <?= mb_substr($adminUser['full_name'] ?? 'A', 0, 1, 'UTF-8') ?>
                </div>
                <div class="user-mini-info">
                    <div class="user-mini-name"><?= htmlspecialchars($adminUser['full_name'] ?? 'مدير المنصة') ?></div>
                    <!-- <div class="user-mini-role">الرقم: <?= htmlspecialchars($adminUser['username'] ?? '') ?></div> -->
                </div>
            </div>
            <a href="<?= getBaseUrl('auth/logout.php') ?>" class="btn-icon-only" title="تسجيل الخروج">
                <i class="fas fa-right-from-bracket"></i>
            </a>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-right">
                <button type="button" class="sidebar-toggle-btn" id="adminSidebarToggle" aria-label="تبديل القائمة">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="font-size: 0.84rem; color: #475569; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                    <span>منصة ادارة طلبات تفصيل الأزياء النسائية</span>
                </div>
            </div>

            <div class="topbar-left">
                <div class="topbar-actions">
                    <!-- Notifications Icon -->
                    <a href="activity-logs.php" class="topbar-notif-btn" title="التنبيهات وسجل النشاط">
                        <i class="fas fa-bell"></i>
                        <?php if ($openComplaintsCount > 0): ?>
                            <span class="topbar-notif-badge"><?= $openComplaintsCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="user-dropdown">
                        <button type="button" class="user-dropdown-toggle" id="adminUserDropdownBtn">
                            <span class="user-dropdown-avatar">
                                <?= mb_substr($adminUser['full_name'] ?? 'A', 0, 1, 'UTF-8') ?>
                            </span>
                            <!-- <span class="user-dropdown-name"><?= htmlspecialchars($adminUser['full_name'] ?? 'مدير المنصة') ?></span> -->
                            <i class="fas fa-chevron-down user-dropdown-chevron"></i>
                        </button>

                        <div class="user-dropdown-menu">
                            <div class="user-dropdown-header">
                                <div class="user-dropdown-header-name"><?= htmlspecialchars($adminUser['full_name'] ?? 'مدير النظام') ?></div>
                                <div class="user-dropdown-header-role">مدير النظام • <?= htmlspecialchars($adminUser['username'] ?? '') ?></div>
                            </div>
                            <a href="profile.php" class="user-dropdown-item">
                                <i class="fas fa-id-card"></i>
                                <span>الملف الإداري</span>
                            </a>
                            <a href="settings.php" class="user-dropdown-item">
                                <i class="fas fa-sliders"></i>
                                <span>إعدادات النظام</span>
                            </a>
                            <a href="change-password.php" class="user-dropdown-item">
                                <i class="fas fa-key"></i>
                                <span>تغيير كلمة المرور</span>
                            </a>
                            <div class="user-dropdown-divider"></div>
                            <a href="<?= getBaseUrl('auth/logout.php') ?>" class="user-dropdown-item text-danger">
                                <i class="fas fa-right-from-bracket"></i>
                                <span>تسجيل الخروج</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Body Container -->
        <div class="body-container">

            <!-- Minimal Page Header -->
            <div class="page-header">
                <div class="page-header-right">
                    <?php 
                    $backUrl = 'dashboard.php';
                    if (!empty($breadcrumbs) && count($breadcrumbs) > 1) {
                        $prev = $breadcrumbs[count($breadcrumbs) - 2];
                        $backUrl = $prev['url'] ?: 'dashboard.php';
                    }
                    ?>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn-back-header" title="رجوع">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    
                    <ul class="breadcrumbs">
                        <?php foreach ($breadcrumbs as $index => $bc): ?>
                            <?php if ($index === count($breadcrumbs) - 1 || empty($bc['url'])): ?>
                                <li class="current"><?= htmlspecialchars($bc['title']) ?></li>
                            <?php else: ?>
                                <li><a href="<?= htmlspecialchars($bc['url']) ?>"><?= htmlspecialchars($bc['title']) ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="page-actions">
                    <?= $pageActions ?>
                </div>
            </div>

            <!-- Flash Notifications -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success" style="background:#ECFDF5; border:1px solid #A7F3D0; color:#065F46; padding:0.75rem 1rem; border-radius:6px; margin-bottom:1rem; display:flex; align-items:center; gap:0.6rem; font-size:0.85rem;">
                    <i class="fas fa-circle-check" style="font-size:1.1rem; color:#059669;"></i>
                    <div><?= $_SESSION['flash_success'] ?></div>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger" style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.75rem 1rem; border-radius:6px; margin-bottom:1rem; display:flex; align-items:center; gap:0.6rem; font-size:0.85rem;">
                    <i class="fas fa-circle-exclamation" style="font-size:1.1rem; color:#DC2626;"></i>
                    <div><?= $_SESSION['flash_error'] ?></div>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

