<?php
/**
 * AROVA — Master Public Header
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/permissions.php';

startSecureSession();

$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isUserLoggedIn = isLoggedIn();
$userRole = $isUserLoggedIn ? getCurrentUserRole() : null;
$dashboardUrl = $isUserLoggedIn ? getRoleDashboardUrl($userRole) : getBaseUrl('auth/login.php');

$pageTitle = $pageTitle ?? 'المنصة الرائدة لتفصيل الأزياء النسائية';
$activeNav = $activeNav ?? '';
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
    
    <!-- Font Awesome 6 & Bootstrap Icons Libraries -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Design System Typography & Master Styles -->
    <link rel="stylesheet" href="<?= asset('css/base/variables.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/public/main.css') ?>">
    <?php if (!empty($extraCss)): ?>
        <?php foreach ($extraCss as $cssPath): ?>
            <link rel="stylesheet" href="<?= $cssPath ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

<!-- Main Platform Header -->
<header class="site-header">
    <div class="header-container">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <!-- Brand / Logo -->
            <a href="<?= getBaseUrl('index.php') ?>" class="header-brand" aria-label="<?= APP_NAME ?> — الصفحة الرئيسية">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="site-header-logo">
            </a>
        </div>

        <!-- Navigation Links -->
        <nav class="main-nav" id="mainNav" aria-label="التنقل الرئيسي">
            <a href="<?= getBaseUrl('index.php') ?>" class="nav-link <?= ($currentPage === 'index.php' || $activeNav === 'home') ? 'active' : '' ?>">الرئيسية</a>
            <a href="<?= getBaseUrl('designs.php') ?>" class="nav-link <?= ($currentPage === 'designs.php' || $activeNav === 'designs') ? 'active' : '' ?>">التصاميم</a>
            <a href="<?= getBaseUrl('tailors.php') ?>" class="nav-link <?= ($currentPage === 'tailors.php' || $activeNav === 'tailors') ? 'active' : '' ?>">الخياطون</a>
            <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="nav-link <?= ($currentPage === 'fabric-shops.php' || $activeNav === 'shops') ? 'active' : '' ?>">متاجر الأقمشة</a>
            <a href="<?= getBaseUrl('how-it-works.php') ?>" class="nav-link <?= ($currentPage === 'how-it-works.php' || $activeNav === 'how') ? 'active' : '' ?>">كيف تعمل المنصة</a>
            <a href="<?= getBaseUrl('about.php') ?>" class="nav-link <?= ($currentPage === 'about.php' || $activeNav === 'about') ? 'active' : '' ?>">من نحن</a>
            <a href="<?= getBaseUrl('faq.php') ?>" class="nav-link <?= ($currentPage === 'faq.php' || $activeNav === 'faq') ? 'active' : '' ?>">الأسئلة الشائعة</a>
            <a href="<?= getBaseUrl('contact.php') ?>" class="nav-link <?= ($currentPage === 'contact.php' || $activeNav === 'contact') ? 'active' : '' ?>">تواصل معنا</a>
        </nav>

        <!-- User Actions / Authentication (Icon-only buttons with tooltips) -->
        <div class="header-actions">
            <?php if ($isUserLoggedIn): ?>
                <a href="<?= $dashboardUrl ?>" class="btn btn-primary btn-icon" title="لوحة التحكم" aria-label="لوحة التحكم">
                    <i class="fa-solid fa-gauge-high"></i>
                </a>
                <a href="<?= getBaseUrl('auth/logout.php') ?>" class="btn btn-outline btn-icon" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            <?php else: ?>
                <a href="<?= getBaseUrl('auth/login.php') ?>" class="btn btn-outline btn-icon" title="تسجيل الدخول" aria-label="تسجيل الدخول">
                    <i class="fa-solid fa-right-to-bracket"></i>
                </a>
                <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-primary btn-icon" title="إنشاء حساب جديد" aria-label="إنشاء حساب جديد">
                    <i class="fa-solid fa-user-plus"></i>
                </a>
            <?php endif; ?>

            <button type="button" class="mobile-nav-toggle btn-icon" id="mobileNavToggle" title="القائمة" aria-label="تبديل القائمة">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </div>
</header>
<main>
