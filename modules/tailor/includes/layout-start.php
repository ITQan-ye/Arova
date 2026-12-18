<?php
/**
 * AROVA — Tailor Portal Unified Layout (Start)
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/bootstrap.php';

$activeMenu = $activeMenu ?? 'dashboard';
$pageTitle = $pageTitle ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$isDashboard = ($activeMenu === 'dashboard');

// Group activation mapping
$ordersMenus = ['orders', 'pending-orders', 'order-review', 'order-details', 'execution', 'confirm-fabric'];
$appointmentsMenus = ['appointments', 'document-visit', 'schedule-settings'];
$designsMenus = ['designs', 'add-design', 'edit-design', 'portfolio'];
$alterationsMenus = ['alterations', 'alteration-details'];
$paymentsMenus = ['payments', 'record-payment'];
$accountMenus = ['profile', 'reviews', 'change-password', 'settings'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — لوحة الخياط — <?= htmlspecialchars(APP_NAME_AR) ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    
    <!-- Fonts & FontAwesome -->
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
    <aside class="sidebar" id="tailorSidebar">
        <div class="sidebar-header">
            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/dashboard.php')) ?>" class="sidebar-brand">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="site-header-logo">
                <span><?= htmlspecialchars(APP_NAME_AR) ?></span>
            </a>
            <!-- <span class="sidebar-role-tag" style="background: rgba(190, 24, 93, 0.2); color: #F43F5E; border: 1px solid rgba(190, 24, 93, 0.4); border-radius: 4px; padding: 2px 6px; font-size: 0.68rem; font-weight: 700;">الخياط</span> -->
        </div>

        <nav class="sidebar-nav">
            <!-- 1. الرئيسية: عنصر أساسي ومستقل ولا يعتبر فرعياً -->
            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/dashboard.php')) ?>" 
               class="nav-item nav-item-standalone <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>

            <!-- 2. إدارة طلبات التفصيل (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $ordersMenus) ? '' : 'collapsed' ?>" data-group="orders">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-clipboard-list group-icon"></i>
                        <span>العمليات والطلبات</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/pending-orders.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'pending-orders' ? 'active' : '' ?>">
                        <i class="fas fa-inbox"></i>
                        <span>طلبات جديدة</span>
                        <?php if ($pendingOrdersCount > 0): ?>
                            <span class="nav-item-badge" style="background:#EF4444; color:#fff; font-weight:700;"><?= $pendingOrdersCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/orders.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                        <i class="fas fa-list-check"></i>
                        <span>جميع الطلبات</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/execution.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'execution' ? 'active' : '' ?>">
                        <i class="fas fa-scissors"></i>
                        <span>مراحل التنفيذ</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/confirm-fabric.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'confirm-fabric' ? 'active' : '' ?>">
                        <i class="fas fa-scroll"></i>
                        <span>استلام القماش</span>
                    </a>
                </div>
            </div>

            <!-- 3. المواعيد والزيارات والمقاسات (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $appointmentsMenus) ? '' : 'collapsed' ?>" data-group="appointments">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-calendar-check group-icon"></i>
                        <span>المواعيد والقياسات</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/appointments.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'appointments' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-days"></i>
                        <span>جدول المواعيد</span>
                        <?php if ($upcomingAppointmentsCount > 0): ?>
                            <span class="nav-item-badge" style="background:var(--color-primary); color:#fff; font-weight:700;"><?= $upcomingAppointmentsCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/document-visit.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'document-visit' ? 'active' : '' ?>">
                        <i class="fas fa-ruler-combined"></i>
                        <span>الزيارة والمقاسات</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/schedule-settings.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'schedule-settings' ? 'active' : '' ?>">
                        <i class="fas fa-clock"></i>
                        <span>أوقات الاستقبال</span>
                    </a>
                </div>
            </div>

            <!-- 4. التصاميم والمعرض (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $designsMenus) ? '' : 'collapsed' ?>" data-group="designs">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-shirt group-icon"></i>
                        <span>التصاميم والمعرض</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/designs.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'designs' ? 'active' : '' ?>">
                        <i class="fas fa-vest"></i>
                        <span>تصاميم الخياط</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/add-design.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'add-design' ? 'active' : '' ?>">
                        <i class="fas fa-plus-circle"></i>
                        <span>إضافة تصميم جديد</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/portfolio.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'portfolio' ? 'active' : '' ?>">
                        <i class="fas fa-images"></i>
                        <span>معرض التصاميم</span>
                    </a>
                </div>
            </div>

            <!-- 5. التعديلات بعد التجربة (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $alterationsMenus) ? '' : 'collapsed' ?>" data-group="alterations">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-pen-ruler group-icon"></i>
                        <span>التعديلات والتجربة</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/alterations.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'alterations' ? 'active' : '' ?>">
                        <i class="fas fa-rotate"></i>
                        <span>طلبات التعديل</span>
                        <?php if ($activeAlterationsCount > 0): ?>
                            <span class="nav-item-badge" style="background:#F59E0B; color:#fff; font-weight:700;"><?= $activeAlterationsCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- 6. المالية والمدفوعات (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $paymentsMenus) ? '' : 'collapsed' ?>" data-group="payments">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-receipt group-icon"></i>
                        <span>ادارة المالية</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/payments.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>الحسابات وتسديد المتاجر</span>
                        <?php if (($unpaidShopFabricsCount ?? 0) > 0): ?>
                            <span class="nav-item-badge" style="background:#DC2626; color:#fff; font-weight:700;"><?= $unpaidShopFabricsCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/record-payment.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'record-payment' ? 'active' : '' ?>">
                        <i class="fas fa-hand-holding-dollar"></i>
                        <span>تسجيل قبض يدوي</span>
                    </a>
                </div>
            </div>

            <!-- 7. الملف المهني والإعدادات (Collapsible) -->
            <div class="nav-group <?= in_array($activeMenu, $accountMenus) ? '' : 'collapsed' ?>" data-group="account">
                <div class="nav-group-header">
                    <span class="group-title">
                        <i class="fas fa-store group-icon"></i>
                        <span>الملف المهني</span>
                    </span>
                    <i class="fas fa-chevron-down group-toggle-icon"></i>
                </div>
                <div class="nav-group-items">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/profile.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                        <i class="fas fa-id-card"></i>
                        <span>الملف المهني للخياط</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/reviews.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'reviews' ? 'active' : '' ?>">
                        <i class="fas fa-star"></i>
                        <span>تقييمات العميلات</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/notifications.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'notifications' ? 'active' : '' ?>">
                        <i class="fas fa-bell"></i>
                        <span>مركز التنبيهات</span>
                        <?php if (($unreadNotificationsCount ?? 0) > 0): ?>
                            <span class="nav-item-badge" style="background:#DC2626; color:#fff; font-weight:700;"><?= $unreadNotificationsCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/settings.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <i class="fas fa-sliders"></i>
                        <span>إعدادات الخياط التشغيلية</span>
                    </a>
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/change-password.php')) ?>" 
                       class="nav-item <?= $activeMenu === 'change-password' ? 'active' : '' ?>">
                        <i class="fas fa-key"></i>
                        <span>تغيير كلمة المرور</span>
                    </a>
                </div>
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-mini-avatar" style="background: rgba(190, 24, 93, 0.2); color: #F43F5E;">
                    <i class="fas fa-scissors"></i>
                </div>
                <div class="user-mini-info">
                    <div class="user-mini-name"><?= htmlspecialchars($tailor['shop_name'] ?? $currentUser['full_name']) ?></div>
                    <!-- <div class="user-mini-role"><?= htmlspecialchars($currentUser['username']) ?> (خياط)</div> -->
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
                    <span><?= htmlspecialchars($tailor['shop_name'] ?? 'خياط ') ?></span>
                </div>
            </div>

            <!-- Left side of topbar (RTL End): Notifications & User Profile Dropdown -->
            <div class="topbar-left">
                <div class="topbar-actions">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/add-design.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="إضافة تصميم جديد">
                        <i class="fas fa-plus"></i>
                    </a>

                    <a href="<?= htmlspecialchars(getBaseUrl('tailor-profile.php?id=' . $tailorId)) ?>" 
                       class="topbar-notif-btn" 
                       title="معاينة الملف المهني العام" 
                       target="_blank">
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>

                    <!-- Notifications Icon -->
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/notifications.php')) ?>" 
                       class="topbar-notif-btn" 
                       title="مركز التنبيهات والإشعارات">
                        <i class="fas fa-bell"></i>
                        <?php if (($unreadNotificationsCount ?? 0) > 0): ?>
                            <span class="topbar-notif-badge"><?= $unreadNotificationsCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="user-dropdown">
                        <button type="button" class="user-dropdown-toggle" id="tailorUserDropdownBtn">
                            <span class="user-dropdown-avatar">
                                <i class="fas fa-scissors" style="font-size: 0.72rem;"></i>
                            </span>
                            <!-- <span class="user-dropdown-name"><?= htmlspecialchars($tailor['shop_name'] ?? $currentUser['full_name']) ?></span> -->
                            <i class="fas fa-chevron-down user-dropdown-chevron"></i>
                        </button>

                        <div class="user-dropdown-menu">
                            <div class="user-dropdown-header">
                                <div class="user-dropdown-header-name"><?= htmlspecialchars($tailor['shop_name'] ?? $currentUser['full_name']) ?></div>
                                <div class="user-dropdown-header-role"> • <?= htmlspecialchars($currentUser['username'] ?? '') ?></div>
                            </div>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/profile.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-store"></i>
                                <span>الملف المهني للخياط</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/settings.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-sliders"></i>
                                <span>إعدادات الخياط التشغيلية</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/schedule-settings.php')) ?>" class="user-dropdown-item">
                                <i class="fas fa-clock"></i>
                                <span>إعداد أوقات الاستقبال</span>
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/change-password.php')) ?>" class="user-dropdown-item">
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
                        <button class="back-btn" onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= htmlspecialchars(getBaseUrl('modules/tailor/dashboard.php')) ?>';" title="رجوع">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    <?php endif; ?>

                    <nav class="breadcrumbs" aria-label="breadcrumb">
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/tailor/dashboard.php')) ?>" title="الرئيسية"><i class="fas fa-home"></i></a>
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

