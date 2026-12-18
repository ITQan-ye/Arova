<?php
/**
 * AROVA — Unified Login Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/permissions.php';

startSecureSession();

// If user already authenticated, redirect to their role dashboard
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    header("Location: " . getRoleDashboardUrl($role));
    exit;
}

$error = $_SESSION['auth_error'] ?? ($_GET['error'] ?? null);
unset($_SESSION['auth_error']);

$registrationSuccess = $_SESSION['registration_success'] ?? null;
unset($_SESSION['registration_success']);

$prefilledSerial = $_GET['serial'] ?? ($registrationSuccess['serial'] ?? ($_SESSION['old_login_identifier'] ?? ''));
unset($_SESSION['old_login_identifier']);

$logoutNotice = isset($_GET['logout']);

$pageTitle = "تسجيل الدخول  — AROVA";
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= getBaseUrl('/public/css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= getBaseUrl('/public/css/auth/auth.css') ?>">
</head>
<body>

<div class="auth-wrapper">

    <!-- Right Side: Clean Form Container (In RTL layout: right side) -->
    <section class="auth-form-section">
        <div class="auth-form-card">
            
            <!-- Brand Logo above Form -->
            <div class="auth-brand">
                <a href="<?= getBaseUrl('index.php') ?>" class="auth-logo-link" title="<?= APP_NAME ?> — الرئيسية">
                    <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="auth-logo-img">
                </a>
                <!-- <?php $passwordHash = password_hash('1001', PASSWORD_DEFAULT);
                echo $passwordHash ?> -->
            </div>

            <!-- Header -->
            <div class="auth-header">
                <h1 class="auth-title">تسجيل الدخول </h1>
                <p class="auth-subtitle">مرحباً بكِ مجدداً. أدخلي الرقم التسلسلي أو رقم الجوال أو البريد الإلكتروني للمتابعة.</p>
            </div>

            <!-- Registration Success Alert (Shows Serial Number Prominently) -->
            <?php if ($registrationSuccess || isset($_GET['registered'])): ?>
                <div class="alert alert-success" role="alert" style="">
                    <i class="fa-solid fa-circle-check text-success" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>تم إنشاء حسابكِ بنجاح!</strong><br>
يمكنك استخدام رقمكِ التالي كإسم مستخدم لتسجيل الدخول مستقبلا:
                        <span style="font-size: 1.1rem; font-weight: 800; color: var(--color-primary-dark); background: #FAF7F1; padding: 2px 8px; border-radius: 4px; display: inline-block; margin-top: 4px;">
                            <?= escapeHtml($prefilledSerial) ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Logout Notice -->
            <?php if ($logoutNotice): ?>
                <div class="alert alert-info" role="alert">
                    <i class="fa-solid fa-circle-info text-info" style="font-size: 1.25rem;"></i>
                    <div>تم تسجيل الخروج بنجاح. نتمنى رؤيتكِ قريباً!</div>
                </div>
            <?php endif; ?>

            <!-- Error Notification -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fa-solid fa-circle-exclamation text-danger" style="font-size: 1.25rem;"></i>
                    <div><?= escapeHtml($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="<?= getBaseUrl('actions/auth/login-action.php') ?>" method="POST" id="loginForm" novalidate>
                <?= getCsrfField() ?>
                <input type="hidden" name="return_url" value="<?= escapeHtml($_GET['return'] ?? '') ?>">

                <!-- Identifier: Serial Number, Phone, or Email -->
                <div class="form-group">
                    <label for="identifier" class="form-label">الرقم التسلسلي / الجوال / البريد الإلكتروني</label>
                    <input type="text" id="identifier" name="identifier" class="form-input" 
                           placeholder="مثال: 2001 أو 777111222 أو email@avora.ye" 
                           value="<?= escapeHtml($prefilledSerial) ?>" 
                           dir="ltr" style="text-align: right;" required autofocus>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="أدخلي كلمة المرور الخاصة بحسابكِ" required>
                        <button type="button" class="password-toggle-btn" data-target="password" aria-label="إظهار/إخفاء كلمة المرور">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Options -->
                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>تذكر بيانات الدخول</span>
                    </label>
                    <a href="<?= getBaseUrl('auth/forgot-password.php') ?>" style="font-size: 0.82rem; color: var(--color-primary);">نسيتِ كلمة المرور؟</a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-primary" id="loginSubmitBtn">
                    تسجيل الدخول
                </button>

            </form>

            <!-- Switch Link -->
            <div class="auth-switch-link">
                عميلة جديدة؟ <a href="<?= getBaseUrl('auth/register.php') ?>">إنشاء حساب الآن</a>
            </div>

            <!-- Role Notes Helper for System Actors
            <div style="margin-top: 1.5rem; padding: 0.85rem 1rem; background-color: var(--color-bg); border-radius: var(--radius-sm); font-size: 0.78rem; color: var(--color-text-muted); line-height: 1.5;">
                <strong style="color: var(--color-text);">بوابة الدخول ة:</strong><br>
                تتعرف المنصة تلقائياً على حسابك وتوجهك إلى لوحة التحكم الخاصة بك (مدير 1001، عميلة 2001، خياط 3001، متجر 4001).
            </div> -->

        </div>
    </section>

    <!-- Left Side: Luxury Burgundy Visual Section with Animated Image & Centered Text -->
    <section class="auth-visual-section">
        <div class="auth-visual-bg-pattern"></div>
        <div class="auth-visual-accent"></div>
        <a href="<?= getBaseUrl('index.php') ?>" class="back-home-link" title="العودة إلى الرئيسية">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة للرئيسية</span>
        </a>
        <div class="auth-visual-main">
            <!-- Animated Image Card -->
            <div class="auth-visual-image-box">
                <img src="<?= htmlspecialchars(heroImageUrl(getSystemSetting('auth_login_image', 'img/fashion2.png'))) ?>"
                     alt="AROVA Haute Couture"
                     class="auth-visual-img"
                     onerror="this.onerror=null; this.src='<?= asset('img/fashion2.png') ?>';">
            </div>

            <!-- Centered Text Directly Underneath the Image -->
            <div class="auth-visual-content-center">
                <span class="visual-badge">
                    <i class="fa-solid fa-sparkles"></i>
                    أناقتك تبدأ من هنا
                </span>
                <h2 class="visual-headline">عالمكِ المتكامل لتصميم وتفصيل فستان أحلامكِ</h2>
                <p class="visual-subtext">
                    دورة طلب متكاملة تربطكِ بأمهر الخياطين ومتاجر الأقمشة بدقة متناهية، من اختيار القماش وحتى تجربة واستلام القطعة المكتملة.
                </p>
                <!-- <div class="preview-steps">
                    <div class="step-item">العميلة (2001)</div>
                    <div class="step-item">الخياط (3001)</div>
                    <div class="step-item">المتجر (4001)</div>
                    <div class="step-item">الإدارة (1001)</div>
                </div> -->
            </div>
        </div>

        <div class="auth-visual-footer">
            <span>© <?= date('Y') ?> منصة <?= APP_NAME ?>. كافة الحقوق محفوظة.</span>
            <span>تصميم وأداء احترافي</span>
        </div>
    </section>

</div>

<script src="<?= getBaseUrl('public/js/auth/auth.js') ?>"></script>
</body>
</html>
