<?php
/**
 * AROVA — Customer Registration Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/permissions.php';

startSecureSession();

// If already logged in, redirect to respective dashboard
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    header("Location: " . getRoleDashboardUrl($role));
    exit;
}

$error = $_SESSION['auth_error'] ?? null;
unset($_SESSION['auth_error']);

$old = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);

$pageTitle = "إنشاء حساب جديد — AROVA";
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
    <link rel="stylesheet" href="<?= getBaseUrl('public/css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= getBaseUrl('public/css/auth/auth.css') ?>">
</head>
<body>

<div class="auth-wrapper">

    <!-- Right Side: Clean Form Container (In RTL layout: right side) -->
    <section class="auth-form-section">
        <div class="auth-form-card">
            
            <!-- Brand Logo above Form
            <div class="auth-brand">
                <a href="<?= getBaseUrl('index.php') ?>" class="auth-logo-link" title="<?= APP_NAME ?> — الرئيسية">
                    <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="auth-logo-img">
                </a>
            </div> -->

            <!-- Header -->
            <div class="auth-header">
                <h1 class="auth-title">إنشاء حساب جديد</h1>
                <p class="auth-subtitle">انضمي إلى المنصة وابدئي تجربة تفصيل أزياء راقية ومخصصة لكِ تماماً.</p>
            </div>

            <!-- Error Notification -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fa-solid fa-circle-exclamation text-danger" style="font-size: 1.25rem;"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="<?= getBaseUrl('actions/auth/register-action.php') ?>" method="POST" id="registerForm" novalidate>
                <?= getCsrfField() ?>

                <!-- Full Name -->
                <div class="form-group">
                    <label for="full_name" class="form-label">الاسم الكامل <span style="color: var(--color-danger);">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-input" 
                           placeholder="اسمك الكريم" 
                           value="<?= escapeHtml($old['full_name'] ?? '') ?>" required autofocus>
                </div>

                <!-- Phone Number -->
                <div class="form-group">
                    <label for="phone_number" class="form-label">رقم الجوال <span style="color: var(--color-danger);">*</span></label>
                    <input type="tel" id="phone_number" name="phone_number" class="form-input" 
                           placeholder="رقم الجوال" 
                           value="<?= escapeHtml($old['phone_number'] ?? '') ?>" dir="ltr" style="text-align: right;" required>
                </div>

                <!-- Optional Email -->
                <div class="form-group">
                    <label for="email" class="form-label">البريد الإلكتروني (اختياري) </label>
                    <input type="email" id="email" name="email" class="form-input" 
                           placeholder="البريد الإلكتروني" 
                           value="<?= escapeHtml($old['email'] ?? '') ?>" dir="ltr" style="text-align: right;">
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password" class="form-label">كلمة المرور <span style="color: var(--color-danger);">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="لا تقل عن 6 أحرف أو أرقام" required>
                        <button type="button" class="password-toggle-btn" data-target="password" aria-label="إظهار/إخفاء كلمة المرور">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="password_confirm" class="form-label">تأكيد كلمة المرور <span style="color: var(--color-danger);">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-input" 
                               placeholder="أعيدي إدخال كلمة المرور" required>
                        <button type="button" class="password-toggle-btn" data-target="password_confirm" aria-label="إظهار/إخفاء كلمة المرور">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <small id="passwordMatchError" style="color: var(--color-danger); display: none; margin-top: 4px; font-size: 0.8rem;">كلمتا المرور غير متطابقتين</small>
                </div>

                <!-- Terms & Conditions -->
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms_agree" id="terms_agree" value="1" required>
                        <span>أوافق على <a href="<?= getBaseUrl('terms.php') ?>" target="_blank">شروط الاستخدام</a> و<a href="<?= getBaseUrl('privacy.php') ?>" target="_blank">سياسة الخصوصية</a> لمنصة AROVA.</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-primary" id="submitBtn">
                    إنشاء الحساب الآن
                </button>

            </form>

            <!-- Switch Link -->
            <div class="auth-switch-link">
                لديكِ حساب بالفعل؟ <a href="<?= getBaseUrl('auth/login.php') ?>">تسجيل الدخول</a>
            </div>

        </div>
    </section>

    <!-- Left Side: Luxury Burgundy Visual Section with Different Animated Image & Centered Text -->
    <section class="auth-visual-section">
        <div class="auth-visual-bg-pattern"></div>
        <div class="auth-visual-accent"></div>
        <a href="<?= getBaseUrl('index.php') ?>" class="back-home-link" title="العودة إلى الرئيسية">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة للرئيسية</span>
        </a>
        <div class="auth-visual-main">
            <!-- Animated Image Card with Admin-Configurable Fashion Image -->
            <div class="auth-visual-image-box">
                <img src="<?= htmlspecialchars(heroImageUrl(getSystemSetting('auth_register_image', 'img/f3.png'))) ?>"
                     alt="AROVA Bespoke Tailoring"
                     class="auth-visual-img"
                     onerror="this.onerror=null; this.src='<?= asset('img/f3.png') ?>';">
            </div>

            <!-- Centered Text Directly Underneath the Image -->
            <div class="auth-visual-content-center">
                <span class="visual-badge">
                    <i class="fa-solid fa-sparkles"></i>
                     تفصيل وخياطة راقية
                </span>
                <h2 class="visual-headline">أناقة تفصيلكِ تبدأ بخطوة واحدة</h2>
                <p class="visual-subtext">
                    نربطكِ بأمهر الخياطين ومتاجر الأقمشة، مع توثيق رقمي دقيق لمقاساتكِ وتتبع مراحل تفصيل فستانكِ لحظة بلحظة.
                </p>
                <div class="preview-steps">
                    <div class="step-item">1. اختيار التصميم</div>
                    <div class="step-item">2. تحديد القماش</div>
                    <div class="step-item">3. جلسة التجربة</div>
                    <div class="step-item">4. الاستلام النهائي</div>
                </div>
            </div>
        </div>

        <div class="auth-visual-footer">
            <span>© <?= date('Y') ?> منصة <?= APP_NAME ?>. كافة الحقوق محفوظة.</span>
            <span>تصميم وأداء احترافي </span>
        </div>
    </section>

</div>

<script src="<?= getBaseUrl('public/js/auth/auth.js') ?>"></script>
</body>
</html>
