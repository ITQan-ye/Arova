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
$accountMenus = ['payments', 'profile', 'settings', 'change-password'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — لوحة متجر الأقمشة — <?= htmlspecialchars(APP_NAME_AR) ?></title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
    
    <!-- Mobile Sidebar Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sticky Sidebar -->
    <aside class="sidebar" id="shopSidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-layer-group" style="color: #059669; font-size: 1.15rem;"></i>
                <span style="font-weight: 800;"><?= htmlspecialchars(APP_NAME) ?></span>
                <span style="font-size: 0.65rem; background: #059669; color: #FFF; padding: 2px 6px; border-radius: 4px; font-weight: 700;">المتجر</span>
            </div>
            <button class="sidebar-toggle-btn" id="sidebarCloseBtn" aria-label="إغلاق القائمة">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <!-- 1. الرئيسية: عنصر أساسي ومستقل ولا يعتبر فرعياً -->
            <div class="nav-section-title">لوحة التحكم</div>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/dashboard.php')) ?>" class="nav-item nav-item-standalone <?= $isDashboard ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>

            <!-- 2. الأقمشة والخامات -->
            <div class="nav-group <?= in_array($activeMenu, $fabricsMenus) ? 'open' : '' ?>">
                <div class="nav-group-header">
                    <div class="nav-group-title">
                        <i class="fas fa-scroll group-icon"></i>
                        <span>الخامات والأقمشة</span>
                    </div>
                    <i class="fas fa-chevron-down nav-group-arrow"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/fabrics.php')) ?>" class="nav-sub-item <?= $activeMenu === 'fabrics' ? 'active' : '' ?>">
                        <span>قائمة الأقمشة المعروضة</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/add-fabric.php')) ?>" class="nav-sub-item <?= $activeMenu === 'add-fabric' ? 'active' : '' ?>">
                        <span>إضافة قماش جديد</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/inventory.php')) ?>" class="nav-sub-item <?= $activeMenu === 'inventory' ? 'active' : '' ?>">
                        <span>جرد المخزون والأمتار</span>
                    </a>
                </div>
            </div>

            <!-- 3. طلبات التوريد -->
            <div class="nav-group <?= in_array($activeMenu, $ordersMenus) ? 'open' : '' ?>">
                <div class="nav-group-header">
                    <div class="nav-group-title">
                        <i class="fas fa-truck-ramp-box group-icon"></i>
                        <span>طلبات التوريد</span>
                        <?php if ($pendingSupplyRequests > 0): ?>
                            <span class="nav-badge" style="background: #059669; color: #fff; font-size: 0.65rem; padding: 1px 6px; border-radius: 10px; margin-right: 0.4rem; font-weight: 700;"><?= $pendingSupplyRequests ?></span>
                        <?php endif; ?>
                    </div>
                    <i class="fas fa-chevron-down nav-group-arrow"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/orders.php')) ?>" class="nav-sub-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                        <span>كافة طلبات التوريد</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/orders.php?status=requested')) ?>" class="nav-sub-item <?= ($activeMenu === 'orders' && ($_GET['status'] ?? '') === 'requested') ? 'active' : '' ?>">
                        <span>طلبات جديدة بانتظار التجهيز</span>
                    </a>
                </div>
            </div>

            <!-- 4. الحساب والمالية -->
            <div class="nav-group <?= in_array($activeMenu, $accountMenus) ? 'open' : '' ?>">
                <div class="nav-group-header">
                    <div class="nav-group-title">
                        <i class="fas fa-wallet group-icon"></i>
                        <span>الحساب والمالية</span>
                    </div>
                    <i class="fas fa-chevron-down nav-group-arrow"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/payments.php')) ?>" class="nav-sub-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                        <span>المبيعات والمستحقات</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/notifications.php')) ?>" class="nav-sub-item <?= $activeMenu === 'notifications' ? 'active' : '' ?>">
                        <span>مركز التنبيهات</span>
                        <?php if ($unreadNotifications > 0): ?>
                            <span class="badge badge-danger" style="font-size: 0.65rem; padding: 0.15rem 0.4rem; margin-right: auto;"><?= $unreadNotifications ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/profile.php')) ?>" class="nav-sub-item <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                        <span>الملف التعريفي للمتجر</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/settings.php')) ?>" class="nav-sub-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <span>إعدادات المتجر والتوصيل</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/change-password.php')) ?>" class="nav-sub-item <?= $activeMenu === 'change-password' ? 'active' : '' ?>">
                        <span>تغيير كلمة المرور</span>
                    </a>
                </div>
            </div>

            <div class="nav-section-title" style="margin-top: 1rem;">المنصة العامة</div>
            <a href="<?= htmlspecialchars(getBaseUrl('index.php')) ?>" class="nav-item" target="_blank">
                <i class="fas fa-arrow-up-right-from-square"></i>
                <span>زيارة واجهة المنصة</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('shop-details.php?id=' . $shopId)) ?>" class="nav-item" target="_blank">
                <i class="fas fa-store"></i>
                <span>معاينة متجري بالدليل</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-avatar" style="background: #059669; color: #FFF; font-weight: 700;">
                    <?= mb_substr($shop['shop_name'] ?? $currentUser['full_name'], 0, 1) ?>
                </div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?= htmlspecialchars($shop['shop_name'] ?? $currentUser['full_name']) ?></div>
                    <div class="sidebar-user-role">متجر أقمشة • <?= htmlspecialchars($currentUser['username'] ?? '') ?></div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Shell -->
    <div class="main-content">
        
        <!-- Master Unified Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-toggle" id="sidebarToggle" aria-label="تبديل القائمة">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="topbar-title-area">
                    <span class="topbar-breadcrumb"><?= htmlspecialchars(APP_NAME_AR) ?></span>
                    <span class="topbar-separator">/</span>
                    <span class="topbar-current"><?= htmlspecialchars($pageTitle) ?></span>
                </div>
            </div>

            <!-- Far-Left Topbar Actions (Notifications + User Dropdown) -->
            <div class="topbar-right">
                <div class="topbar-actions">
                    <!-- Notifications Icon -->
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/notifications.php')) ?>" class="topbar-notif-btn" title="مركز التنبيهات والإشعارات">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadNotifications > 0): ?>
                            <span class="topbar-notif-badge"><?= $unreadNotifications ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown Menu -->
                    <div class="user-dropdown" id="shopUserDropdown">
                        <button type="button" class="user-dropdown-toggle" id="shopUserDropdownBtn" aria-label="حساب المتجر">
                            <span class="user-dropdown-avatar" style="background: #059669; color: #FFF; font-weight: 700;">
                                <?= mb_substr($shop['shop_name'] ?? $currentUser['full_name'], 0, 1) ?>
                            </span>
                            <span class="user-dropdown-name"><?= htmlspecialchars($shop['shop_name'] ?? $currentUser['full_name']) ?></span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem; color: #64748B;"></i>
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
                                <span>جرد المخزون</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/fabric-shop/settings.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-sliders"></i>
                                <span>إعدادات المتجر</span>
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

            <!-- Unified Page Header (Right: Back + Breadcrumbs | Left: Actions) -->
            <div class="page-header">
                <div class="page-header-right">
                    <?php if (!$isDashboard): ?>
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
                </div>

                <div class="page-actions">
                    <?= $pageActions ?? '' ?>
                </div>
            </div>

            <!-- Flash Alert Messages -->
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

