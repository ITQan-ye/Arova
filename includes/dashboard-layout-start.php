<?php
/**
 * AROVA — Master Dashboard Layout Header & Sidebar
 * Adheres strictly to the AQ Admin Design System.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/permissions.php';

// Ensure user is authenticated
requireLogin();

$currentUser = getCurrentUser();
$currentRole = $currentUser['role'] ?? ROLE_CUSTOMER;
$pageTitle = $pageTitle ?? 'لوحة التحكم';
$activeMenu = $activeMenu ?? 'dashboard';

// Role labels
$roleNameAr = ROLE_LABELS_AR[$currentRole] ?? $currentRole;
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
    
    <!-- Base Typography & AQ Admin Master Styles -->
    <link rel="stylesheet" href="<?= asset('css/base/variables.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin/admin-design-system.css') ?>">
    <?php if (!empty($extraCss)): ?>
        <?php foreach ($extraCss as $css): ?>
            <link rel="stylesheet" href="<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

<div class="dashboard-shell">

    <!-- Role-Specific Sidebar Navigation -->
    <aside class="sidebar" id="aqSidebar" aria-label="شريط التنقل الجانبي">
        <div class="sidebar-header">
            <a href="<?= getRoleDashboardUrl($currentRole) ?>" class="sidebar-brand">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" style="max-height: 32px; width: auto; object-fit: contain;">
                <span><?= APP_NAME ?></span>
            </a>
            <span class="sidebar-role-tag"><?= htmlspecialchars($roleNameAr) ?></span>
        </div>

        <nav class="sidebar-nav">
            
            <?php if ($currentRole === ROLE_ADMIN): ?>
                <div class="nav-group-label">الإدارة العامة</div>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php') ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>لوحة المؤشرات</span>
                </a>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php?tab=users') ?>" class="nav-item <?= $activeMenu === 'users' ? 'active' : '' ?>">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>المستخدمون والأدوار</span>
                </a>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php?tab=tailors') ?>" class="nav-item <?= $activeMenu === 'tailors' ? 'active' : '' ?>">
                    <i class="fa-solid fa-scissors"></i>
                    <span>الخياطين</span>
                </a>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php?tab=shops') ?>" class="nav-item <?= $activeMenu === 'shops' ? 'active' : '' ?>">
                    <i class="fa-solid fa-store"></i>
                    <span>متاجر الأقمشة</span>
                </a>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php?tab=orders') ?>" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>كافة طلبات التفصيل</span>
                </a>
                <a href="<?= getBaseUrl('modules/admin/dashboard.php?tab=complaints') ?>" class="nav-item <?= $activeMenu === 'complaints' ? 'active' : '' ?>">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>الشكاوى والشكاوي</span>
                </a>

            <?php elseif ($currentRole === ROLE_EMPLOYEE): ?>
                <div class="nav-group-label">المتابعة التشغيلية</div>
                <a href="<?= getBaseUrl('modules/employee/dashboard.php') ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>المهام والمتابعة</span>
                </a>
                <a href="<?= getBaseUrl('modules/employee/dashboard.php?tab=orders') ?>" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-check"></i>
                    <span>متابعة مراحل الطلبات</span>
                </a>
                <a href="<?= getBaseUrl('modules/employee/dashboard.php?tab=verifications') ?>" class="nav-item <?= $activeMenu === 'verifications' ? 'active' : '' ?>">
                    <i class="fa-solid fa-certificate"></i>
                    <span>طلبات توثيق الخياطين</span>
                </a>

            <?php elseif ($currentRole === ROLE_CUSTOMER): ?>
                <div class="nav-group-label">حساب العميلة</div>
                <a href="<?= getBaseUrl('modules/customer/dashboard.php') ?>" class="nav-item <?= ($activeMenu === 'dashboard' && empty($_GET['tab'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>نظرة عامة والطلبات</span>
                </a>
                <a href="<?= getBaseUrl('modules/customer/dashboard.php?tab=measurements') ?>" class="nav-item <?= $activeMenu === 'measurements' ? 'active' : '' ?>">
                    <i class="fa-solid fa-ruler-combined"></i>
                    <span>سجل القياسات الشخصية</span>
                </a>
                <a href="<?= getBaseUrl('modules/customer/dashboard.php?tab=appointments') ?>" class="nav-item <?= $activeMenu === 'appointments' ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>مواعيد التجربة والمعاينة</span>
                </a>

                <div class="nav-group-label">خدمات المنصة والطلب</div>
                <a href="<?= getBaseUrl('designs.php') ?>" class="nav-item" target="_blank">
                    <i class="fa-solid fa-vest-patches"></i>
                    <span>التصاميم والأزياء</span>
                </a>
                <a href="<?= getBaseUrl('tailors.php') ?>" class="nav-item" target="_blank">
                    <i class="fa-solid fa-scissors"></i>
                    <span> الخياطين والخياطين</span>
                </a>
                <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="nav-item" target="_blank">
                    <i class="fa-solid fa-store"></i>
                    <span>متاجر الأقمشة</span>
                </a>

            <?php elseif ($currentRole === ROLE_TAILOR): ?>
                <div class="nav-group-label">إدارة الخياط</div>
                <a href="<?= getBaseUrl('modules/tailor/dashboard.php') ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>نظرة عامة على الخياط</span>
                </a>
                <a href="<?= getBaseUrl('modules/tailor/dashboard.php?tab=orders') ?>" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>طلبات الخياطة الواردة</span>
                </a>
                <a href="<?= getBaseUrl('modules/tailor/dashboard.php?tab=designs') ?>" class="nav-item <?= $activeMenu === 'designs' ? 'active' : '' ?>">
                    <i class="fa-solid fa-vest-patches"></i>
                    <span>تصاميم الخياط</span>
                </a>
                <a href="<?= getBaseUrl('modules/tailor/dashboard.php?tab=appointments') ?>" class="nav-item <?= $activeMenu === 'appointments' ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>مواعيد التجربة</span>
                </a>

            <?php elseif ($currentRole === ROLE_FABRIC_SHOP): ?>
                <div class="nav-group-label">إدارة المتجر</div>
                <a href="<?= getBaseUrl('modules/fabric-shop/dashboard.php') ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>نظرة عامة على المتجر</span>
                </a>
                <a href="<?= getBaseUrl('modules/fabric-shop/dashboard.php?tab=orders') ?>" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>طلبات توريد الأقمشة</span>
                </a>
                <a href="<?= getBaseUrl('modules/fabric-shop/dashboard.php?tab=fabrics') ?>" class="nav-item <?= $activeMenu === 'fabrics' ? 'active' : '' ?>">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>الأقمشة والخامات</span>
                </a>
            <?php endif; ?>

            <div class="nav-group-label" style="margin-top: auto;">روابط المنصة</div>
            <a href="<?= getBaseUrl('index.php') ?>" class="nav-item" target="_blank">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <span>الواجهة العامة للمنصة</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-mini-avatar">
                    <?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1, 'UTF-8') ?>
                </div>
                <div class="user-mini-info">
                    <div class="user-mini-name"><?= htmlspecialchars($currentUser['full_name'] ?? '') ?></div>
                    <div class="user-mini-role">الرقم: <?= htmlspecialchars($currentUser['username'] ?? '') ?></div>
                </div>
            </div>
            <a href="<?= getBaseUrl('auth/logout.php') ?>" class="btn btn-secondary btn-sm" title="تسجيل الخروج" style="padding: 0.35rem 0.5rem;"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content">
        
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle-btn" id="aqSidebarToggle" aria-label="تبديل القائمة"><i class="fa-solid fa-bars-staggered"></i></button>
                <div style="font-size: 0.85rem; color: #64748B; font-weight: 500;">
                    نظام إدارة دورة تفصيل الأزياء النسائية — <?= APP_NAME ?>
                </div>
            </div>

            <div class="topbar-right">
                <span class="badge badge-neutral">
                    <?= htmlspecialchars($roleNameAr) ?>
                </span>
                <a href="<?= getBaseUrl('auth/logout.php') ?>" class="btn btn-secondary btn-sm btn-icon" title="تسجيل الخروج" aria-label="تسجيل الخروج"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </header>

        <!-- Body Container -->
        <div class="body-container">
