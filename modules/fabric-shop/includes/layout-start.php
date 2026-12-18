<?php
/**
 * AROVA — Fabric Shop Portal Unified Layout (Start)
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/bootstrap.php';

$activeMenu = $activeMenu ?? 'dashboard';
$pageTitle = $pageTitle ?? '';
$pageSubtitle = $pageSubtitle ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$isDashboard = ($activeMenu === 'dashboard');

// Menu group mappings
$fabricsMenus = ['fabrics', 'add-fabric', 'edit-fabric', 'inventory'];
$ordersMenus = ['orders', 'pending-orders', 'order-details'];
$accountMenus = ['payments', 'notifications', 'profile', 'settings', 'change-password'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — لوحة متجر الأقمشة — <?= htmlspecialchars(APP_NAME_AR) ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Design System Styles -->
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/base/variables.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/base/global.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/tailor/tailor.css')) ?>">

    <!-- Chart.js for Interactive Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="dashboard-shell">

    <!-- Sticky Sidebar with Collapsible Accordion Navigation -->
    <aside class="sidebar" id="shopSidebar">
        <div class="sidebar-header">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/dashboard.php')) ?>" class="sidebar-brand">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="site-header-logo">
                <span><?= htmlspecialchars(APP_NAME_AR) ?></span>
            </a>
        </div>

        <nav class="sidebar-nav">
            <!-- 1. الرئيسية -->
            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/dashboard.php')) ?>" 
               class="nav-item nav-item-standalone <?= $isDashboard ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>

            <!-- 2. الخامات والأقمشة (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $fabricsMenus) ? '' : 'collapsed' ?>" data-group="fabrics">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-scroll group-icon"></i>
                        <span>الخامات والأقمشة</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/fabrics.php')) ?>" 
                       class="nav-item <?= in_array($activeMenu, ['fabrics', 'edit-fabric']) ? 'active' : '' ?>">
                        <i class="fas fa-layer-group"></i>
                        <span>قائمة الأقمشة</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/add-fabric.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'add-fabric' ? 'active' : '' ?>">
                        <i class="fas fa-plus-circle"></i>
                        <span>إضافة قماش جديد</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/inventory.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'inventory' ? 'active' : '' ?>">
                        <i class="fas fa-boxes-stacked"></i>
                        <span>جرد المخزون والأمتار</span>
                    </a>
                </div>
            </div>

            <!-- 3. طلبات التوريد (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $ordersMenus) ? '' : 'collapsed' ?>" data-group="orders">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-truck-ramp-box group-icon"></i>
                        <span>طلبات التوريد</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/orders.php?status=awaiting_shop_review')) ?>" 
                       class="nav-item <?= ($activeMenu === 'orders' && ($_GET['status'] ?? '') === 'awaiting_shop_review') ? 'active' : '' ?>">
                        <i class="fas fa-inbox"></i>
                        <span>طلبات جديدة</span>
                        <?php if ($pendingSupplyRequests > 0): ?>
                            <span class="nav-item-badge" style="background:#EF4444; color:#fff; font-weight:700;"><?= $pendingSupplyRequests ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/orders.php')) ?>" 
                       class="nav-item <?= (($activeMenu === 'orders' && ($_GET['status'] ?? '') !== 'awaiting_shop_review') || $activeMenu === 'order-details') ? 'active' : '' ?>">
                        <i class="fas fa-list-check"></i>
                        <span>كافة طلبات التوريد</span>
                    </a>
                </div>
            </div>

            <!-- 4. الحساب والمالية (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $accountMenus) ? '' : 'collapsed' ?>" data-group="account">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-store group-icon"></i>
                        <span>إدارة المتجر والمالية</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/payments.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>المبيعات والمستحقات</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/notifications.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'notifications' ? 'active' : '' ?>">
                        <i class="fas fa-bell"></i>
                        <span>مركز التنبيهات</span>
                        <?php if ($unreadNotifications > 0): ?>
                            <span class="nav-item-badge" style="background:#DC2626; color:#fff; font-weight:700;"><?= $unreadNotifications ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/profile.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                        <i class="fas fa-id-card"></i>
                        <span>الملف التعريفي للمتجر</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/settings.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <i class="fas fa-sliders"></i>
                        <span>إعدادات المتجر التشغيلية</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/change-password.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'change-password' ? 'active' : '' ?>">
                        <i class="fas fa-key"></i>
                        <span>تغيير كلمة المرور</span>
                    </a>
                </div>
            </div>

            <!-- 5. المنصة العامة (Collapsible) -->
            <div class="nav-group collapsed" data-group="platform">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-globe group-icon"></i>
                        <span>المنصة العامة</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('shop-details.php?id=' . $shopId)) ?>" class="nav-item" target="_blank">
                        <i class="fas fa-store"></i>
                        <span>معاينة متجري بالدليل</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('index.php')) ?>" class="nav-item" target="_blank">
                        <i class="fas fa-arrow-up-right-from-square"></i>
                        <span>زيارة واجهة المنصة</span>
                    </a>
                </div>
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-mini-avatar" style="background: rgba(5, 150, 105, 0.2); color: #10B981;">
                    <i class="fas fa-store"></i>
                </div>
                <div class="user-mini-info">
                    <div class="user-mini-name"><?= htmlspecialchars($shop['shop_name'] ?? $currentUser['full_name']) ?></div>
                </div>
            </div>
            <a href="<?= htmlspecialchars(getBaseUrl('auth/logout.php')) ?>" class="topbar-icon-btn topbar-btn-danger" title="تسجيل الخروج" style="border:none; background:transparent; color:#C4B9BE;">
                <i class="fas fa-power-off"></i>
            </a>
        </div>
    </aside>

    <!-- Mobile Drawer Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Main Workspace -->
    <div class="main-content">

        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-right">
                <button class="sidebar-toggle-btn" id="sidebarToggle" title="تبديل القائمة الجانبية">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="font-weight: 700; font-size: 0.9rem; color: #1E293B; display: flex; align-items: center; gap: 0.5rem;">
                    <span><?= htmlspecialchars($shop['shop_name'] ?? 'متجر الأقمشة') ?></span>
                </div>
            </div>

            <!-- Left side of topbar (RTL End): Quick Actions, Notifications & User Dropdown -->
            <div class="topbar-left">
                <div class="topbar-actions">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/add-fabric.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="إضافة قماش جديد">
                        <i class="fas fa-plus"></i>
                    </a>

                    <a href="<?= htmlspecialchars(getBaseUrl('shop-details.php?id=' . $shopId)) ?>" 
                       class="topbar-notif-btn" 
                       title="معاينة متجري بالدليل العام" 
                       target="_blank">
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>

                    <!-- Notifications Icon -->
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/notifications.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="مركز التنبيهات والإشعارات">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadNotifications > 0): ?>
                            <span class="topbar-notif-badge"><?= $unreadNotifications ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="user-dropdown" id="shopUserDropdown">
                        <button type="button" class="user-dropdown-toggle" id="shopUserDropdownBtn" aria-label="حساب المتجر">
                            <span class="user-dropdown-avatar">
                                <i class="fas fa-store" style="font-size: 0.72rem;"></i>
                            </span>
                            <i class="fas fa-chevron-down user-dropdown-chevron"></i>
                        </button>

                        <div class="user-dropdown-menu">
                            <div class="user-dropdown-header">
                                <div class="user-dropdown-header-name"><?= htmlspecialchars($shop['shop_name'] ?? $currentUser['full_name']) ?></div>
                                <div class="user-dropdown-header-role">متجر أقمشة • <?= htmlspecialchars($currentUser['username'] ?? '') ?></div>
                            </div>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/profile.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-store"></i>
                                <span>الملف التعريفي للمتجر</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/inventory.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-boxes-stacked"></i>
                                <span>جرد المخزون والأمتار</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/settings.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-sliders"></i>
                                <span>إعدادات المتجر التشغيلية</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/change-password.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-key"></i>
                                <span>تغيير كلمة المرور</span>
                            </a>
                            <div class="user-dropdown-divider"></div>
                            <a href="<?= htmlspecialchars(getBaseUrl('auth/logout.php')) ?>" class="user-dropdown-item text-danger">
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

            <!-- Unified Minimal Page Header (Right: Back + Breadcrumbs | Left: Actions) -->
            <div class="page-header">
                <div class="page-header-right">
                    <?php if (!$isDashboard && ($hasBackButton ?? true)): ?>
                        <button class="back-btn" onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/dashboard.php')) ?>';" title="رجوع">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    <?php endif; ?>

                    <nav class="breadcrumbs" aria-label="breadcrumb">
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/dashboard.php')) ?>" title="الرئيسية"><i class="fas fa-home"></i></a>
                        <?php foreach ($breadcrumbs as $crumb): ?>
                            <span class="breadcrumb-separator"><i class="fas fa-chevron-left"></i></span>
                            <?php if (!empty($crumb['url'])): ?>
                                <a href="<?= htmlspecialchars($crumb['url']) ?>"><?= htmlspecialchars($crumb['title']) ?></a>
                            <?php else: ?>
                                <span class="breadcrumb-current"><?= htmlspecialchars($crumb['title']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if (empty($breadcrumbs)): ?>
                            <span class="breadcrumb-separator"><i class="fas fa-chevron-left"></i></span>
                            <span class="breadcrumb-current"><?= htmlspecialchars($pageTitle) ?></span>
                        <?php endif; ?>
                    </nav>
                    <?= $pageBadgeHtml ?? '' ?>
                </div>

                <div class="page-actions">
                    <?= $pageActions ?? '' ?>
                </div>
            </div>

            <!-- Flash Alert Messages -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success" style="padding: 0.65rem 1rem; border-radius: 5px; background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px; margin-bottom: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #10B981;"></i>
                        <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove();" style="border:none; background:none; cursor:pointer; color:#065F46;"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger" style="padding: 0.65rem 1rem; border-radius: 5px; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px; margin-bottom: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-exclamation-triangle" style="color: #EF4444;"></i>
                        <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove();" style="border:none; background:none; cursor:pointer; color:#991B1B;"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

