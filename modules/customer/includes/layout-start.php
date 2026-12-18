<?php
/**
 * AROVA — Customer Portal Unified Layout (Start)
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/bootstrap.php';

$activeMenu = $activeMenu ?? 'dashboard';
$pageTitle = $pageTitle ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$isDashboard = ($activeMenu === 'dashboard');

// Determine which sidebar group is active
$ordersMenus = ['create-order', 'my-orders', 'order-tracking', 'appointments'];
$discoverMenus = ['tailors', 'designs', 'fabric-shops', 'fabrics'];
$accountMenus = ['profile', 'measurements', 'payments'];
$supportMenus = ['notifications', 'feedback', 'complaints', 'help'];
$settingsMenus = ['settings', 'change-password'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME_AR) ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    
    <!-- Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Base & Customer Design System Styles -->
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/base/variables.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/base/global.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(getBaseUrl('public/css/customer/customer.css')) ?>">

    <!-- Chart.js for Interactive Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="dashboard-shell">

    <!-- Sticky Sidebar with Collapsible Accordion Navigation -->
    <aside class="sidebar" id="customerSidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
            <!-- Brand / Logo -->
            <a href="<?= getBaseUrl('index.php') ?>" class="header-brand" aria-label="<?= APP_NAME ?> — الصفحة الرئيسية">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="site-header-logo" >
            </a>                <span><?= htmlspecialchars(APP_NAME_AR) ?></span>
            </div>
            <!-- <span class="sidebar-role-tag"></span> -->
        </div>

<nav class="sidebar-nav">
    <!-- 1. الرئيسية: عنصر أساسي ومستقل ولا يعتبر فرعياً -->
    <div class="nav-section-title"></div>
    <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/dashboard.php')) ?>" 
       class="nav-item nav-item-standalone <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="fas fa-home"></i>
        <span>الرئيسية</span>
    </a>

    <!-- 2. طلباتي (Collapsible) -->
    <div class="nav-group <?= in_array($activeMenu, $ordersMenus) ? '' : 'collapsed' ?>" data-group="orders">
        <div class="nav-group-header">
            <span class="group-title">
                <i class="fas fa-bag-shopping group-icon"></i>
                <span>طلباتي</span>
            </span>
            <i class="fas fa-chevron-down group-toggle-icon"></i>
        </div>
        <div class="nav-group-items">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php')) ?>" 
               class="nav-item <?= $activeMenu === 'create-order' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>إنشاء طلب تفصيل</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/my-orders.php')) ?>" 
               class="nav-item <?= $activeMenu === 'my-orders' ? 'active' : '' ?>">
                <i class="fas fa-list-check"></i>
                <span>جميع الطلبات</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-tracking.php')) ?>" 
               class="nav-item <?= $activeMenu === 'order-tracking' ? 'active' : '' ?>">
                <i class="fas fa-route"></i>
                <span>متابعة الطلبات</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/appointments.php')) ?>" 
               class="nav-item <?= $activeMenu === 'appointments' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i>
                <span>المواعيد</span>
            </a>
        </div>
    </div>

    <!-- 3. استكشاف AROVA (Collapsible) -->
    <div class="nav-group <?= in_array($activeMenu, $discoverMenus) ? '' : 'collapsed' ?>" data-group="discover">
        <div class="nav-group-header">
            <span class="group-title">
                <i class="fas fa-compass group-icon"></i>
                <span>استكشاف AROVA</span>
            </span>
            <i class="fas fa-chevron-down group-toggle-icon"></i>
        </div>
        <div class="nav-group-items">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/tailors.php')) ?>" 
               class="nav-item <?= $activeMenu === 'tailors' ? 'active' : '' ?>">
                <i class="fas fa-scissors"></i>
                <span>الخياطون</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/designs.php')) ?>" 
               class="nav-item <?= $activeMenu === 'designs' ? 'active' : '' ?>">
                <i class="fas fa-layer-group"></i>
                <span>معرض التصاميم</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/fabric-shops.php')) ?>" 
               class="nav-item <?= $activeMenu === 'fabric-shops' ? 'active' : '' ?>">
                <i class="fas fa-store"></i>
                <span>متاجر الأقمشة</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/fabrics.php')) ?>" 
               class="nav-item <?= $activeMenu === 'fabrics' ? 'active' : '' ?>">
                <i class="fas fa-scroll"></i>
                <span>معرض الأقمشة</span>
            </a>
        </div>
    </div>

    <!-- 4. حسابي (Collapsible) -->
    <div class="nav-group <?= in_array($activeMenu, $accountMenus) ? '' : 'collapsed' ?>" data-group="account">
        <div class="nav-group-header">
            <span class="group-title">
                <i class="fas fa-user-circle group-icon"></i>
                <span>حسابي</span>
            </span>
            <i class="fas fa-chevron-down group-toggle-icon"></i>
        </div>
        <div class="nav-group-items">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/profile.php')) ?>" 
               class="nav-item <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                <i class="fas fa-id-card"></i>
                <span>الملف الشخصي</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/measurements.php')) ?>" 
               class="nav-item <?= $activeMenu === 'measurements' ? 'active' : '' ?>">
                <i class="fas fa-ruler-combined"></i>
                <span>مقاساتي</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/payments.php')) ?>" 
               class="nav-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                <i class="fas fa-wallet"></i>
                <span>المدفوعات</span>
            </a>
        </div>
    </div>

    <!-- 5. التواصل والدعم (Collapsible) -->
    <div class="nav-group <?= in_array($activeMenu, $supportMenus) ? '' : 'collapsed' ?>" data-group="support">
        <div class="nav-group-header">
            <i class="fas fa-headset nav-group-icon"></i>
            <span>التواصل والدعم</span>
            <i class="fas fa-chevron-down group-toggle-icon"></i>
        </div>
        <div class="nav-group-items">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/notifications.php')) ?>" 
               class="nav-item <?= $activeMenu === 'notifications' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i>
                <span>الإشعارات</span>
                <?php if ($unreadNotifications > 0): ?>
                    <span class="nav-item-badge" style="background:#EF4444; color:#fff; font-weight:700;"><?= $unreadNotifications ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/feedback.php')) ?>" 
               class="nav-item <?= $activeMenu === 'feedback' ? 'active' : '' ?>">
                <i class="fas fa-star"></i>
                <span>تقييماتي</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/complaints.php')) ?>" 
               class="nav-item <?= $activeMenu === 'complaints' ? 'active' : '' ?>">
                <i class="fas fa-circle-exclamation"></i>
                <span>الشكاوى</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/help.php')) ?>" 
               class="nav-item <?= $activeMenu === 'help' ? 'active' : '' ?>">
                <i class="fas fa-circle-question"></i>
                <span>المساعدة</span>
            </a>
        </div>
    </div>

    <!-- 6. إعدادات الحساب (Collapsible) -->
    <div class="nav-group <?= in_array($activeMenu, $settingsMenus) ? '' : 'collapsed' ?>" data-group="settings">
        <div class="nav-group-header">
            <i class="fas fa-gear nav-group-icon"></i>
            <span>الإعدادات والأمان</span>
            <i class="fas fa-chevron-down group-toggle-icon"></i>
        </div>
        <div class="nav-group-items">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/settings.php')) ?>" 
               class="nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                <i class="fas fa-sliders"></i>
                <span>الإعدادات</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/change-password.php')) ?>" 
               class="nav-item <?= $activeMenu === 'change-password' ? 'active' : '' ?>">
                <i class="fas fa-key"></i>
                <span>تغيير كلمة المرور</span>
            </a>
            <a href="<?= htmlspecialchars(getBaseUrl('auth/logout.php')) ?>" 
               class="nav-item nav-item-logout">
                <i class="fas fa-arrow-right-from-bracket"></i>
                <span>تسجيل الخروج</span>
            </a>
        </div>
    </div>
</nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-mini-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-mini-info">
                    <div class="user-mini-name"><?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?></div>
                    <!-- <div class="user-mini-role"><?= htmlspecialchars($currentUser['email'] ?? 'عميلة') ?></div> -->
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

        <!-- Topbar: Left side has icon buttons with tooltips -->
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle-btn" id="sidebarToggle" aria-label="تبديل القائمة">
                    <i class="fas fa-bars"></i>
                </button>
                <div style="font-size: 0.84rem; color: #475569; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                    <span>منصة ادارة طلبات تفصيل الأزياء النسائية</span>
                </div>
            </div>  

            <!-- Left side of topbar (RTL End): Notifications & User Profile Dropdown -->
            <div class="topbar-right">
                <div class="topbar-actions">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="إنشاء طلب تفصيل جديد">
                        <i class="fas fa-plus"></i>
                    </a>

                    <!-- Notifications Icon -->
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/notifications.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="التنبيهات والإشعارات">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadNotifications > 0): ?>
                            <span class="topbar-notif-badge"><?= $unreadNotifications ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="user-dropdown">
                        <button type="button" class="user-dropdown-toggle" id="customerUserDropdownBtn">
                            <span class="user-dropdown-avatar">
                                <?= mb_substr($currentUser['full_name'] ?? 'C', 0, 1, 'UTF-8') ?>
                            </span>
                            <!-- <span class="user-dropdown-name"><?= htmlspecialchars($currentUser['full_name'] ?? 'حسابي') ?></span> -->
                            <i class="fas fa-chevron-down user-dropdown-chevron"></i>
                        </button>

                        <div class="user-dropdown-menu">
                            <div class="user-dropdown-header">
                                <div class="user-dropdown-header-name"><?= htmlspecialchars($currentUser['full_name'] ?? 'عميلة المنصة') ?></div>
                                <div class="user-dropdown-header-role">عميلة • <?= htmlspecialchars($currentUser['username'] ?? '') ?></div>
                            </div>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/profile.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-user-pen"></i>
                                <span>الملف الشخصي</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/measurements.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-ruler-combined"></i>
                                <span>مقاساتي المحفوظة</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/settings.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-sliders"></i>
                                <span>إعدادات الحساب</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/change-password.php')) ?>" class="user-dropdown-item">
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
                        <button class="back-btn" onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= htmlspecialchars(getBaseUrl('modules/customer/dashboard.php')) ?>';" title="رجوع">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    <?php endif; ?>

                    <nav class="breadcrumbs" aria-label="breadcrumb">
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/dashboard.php')) ?>" title="الرئيسية"><i class="fas fa-home"></i></a>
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
                <div class="alert alert-success" style="padding: 0.65rem 1rem; border-radius: 5px; background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #10B981;"></i>
                        <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove();" style="border:none; background:none; cursor:pointer; color:#065F46;"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger" style="padding: 0.65rem 1rem; border-radius: 5px; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-exclamation-triangle" style="color: #EF4444;"></i>
                        <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove();" style="border:none; background:none; cursor:pointer; color:#991B1B;"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
