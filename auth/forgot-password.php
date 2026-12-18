<?php
/**
 * AROVA — Password Recovery & Reset Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/permissions.php';

startSecureSession();

if (isLoggedIn()) {
    header("Location: " . getRoleDashboardUrl(getCurrentUserRole()));
    exit;
}

$fieldErrors = [];
$generalError = null;
$successMessage = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $generalError = 'انتهت صلاحية الجلسة، يرجى إعادة إرسال النموذج.';
    } else {
        $identifier = cleanInput($_POST['identifier'] ?? '');
        $phone = cleanInput($_POST['phone_number'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($identifier === '') {
            $fieldErrors['identifier'] = 'يرجى إدخال الرقم التسلسلي أو البريد الإلكتروني المسجل.';
        }
        if ($phone === '') {
            $fieldErrors['phone_number'] = 'يرجى إدخال رقم الجوال المسجل للتحقق من ملكية الحساب.';
        }
        if (mb_strlen($newPassword) < 6) {
            $fieldErrors['new_password'] = 'يجب ألا تقل كلمة المرور الجديدة عن 6 أحرف أو أرقام.';
        }
        if ($newPassword !== $confirmPassword) {
            $fieldErrors['confirm_password'] = 'كلمتا المرور غير متطابقتين.';
        }

        if (empty($fieldErrors)) {
            try {
                $pdo = getDBConnection();
                $normalizedPhone = normalizePhoneNumber($phone);

                $stmt = $pdo->prepare("
                    SELECT id, username, full_name, phone_number, email, status
                    FROM users
                    WHERE (username = ? OR (email IS NOT NULL AND email != '' AND LOWER(email) = LOWER(?)))
                      AND (phone_number = ? OR phone_number = ?)
                    LIMIT 1
                ");
                $stmt->execute([$identifier, $identifier, $phone, $normalizedPhone]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $generalError = 'لم يتم العثور على حساب نشط يطابق البيانات المدخلة (المعرّف مع رقم الجوال).';
                } elseif ($user['status'] === STATUS_SUSPENDED) {
                    $generalError = 'تم إيقاف هذا الحساب إدارياً. يرجى التواصل مع إدارة المنصة.';
                } else {
                    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $upd = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
                    $upd->execute([$hash, $user['id']]);

                    $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES (?, 'password_reset', 'إعادة تعيين كلمة المرور عبر التحقق من الهوية', ?, NOW())")
                        ->execute([$user['id'], $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                    $_SESSION['old_login_identifier'] = $user['username'];
                    $successMessage = 'تم تحديث كلمة المرور بنجاح لحسابكِ (' . $user['username'] . '). يمكنكِ الآن تسجيل الدخول بكلمة المرور الجديدة.';
                }
            } catch (Exception $e) {
                error_log("[AVORA Forgot Password Error] " . $e->getMessage());
                $generalError = 'حدث خطأ غير متوقع، يرجى المحاولة لاحقاً.';
            }
        }
    }
}

$pageTitle = "استعادة كلمة المرور — AROVA";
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
    <link rel="stylesheet" href="<?= getBaseUrl('/public/css/base/global.css') ?>">
    <link rel="stylesheet" href="<?= getBaseUrl('/public/css/auth/auth.css') ?>">
</head>
<body>

<div class="auth-wrapper">
    <section class="auth-form-section">
        <div class="auth-form-card">
            <div class="auth-brand">
                <a href="<?= getBaseUrl('index.php') ?>" class="auth-logo-link" title="<?= APP_NAME ?> — الرئيسية">
                    <img src="<?= asset('img/logo.png') ?>" alt="<?= APP_NAME ?>" class="auth-logo-img">
                </a>
            </div>

            <div class="auth-header">
                <h1 class="auth-title">استعادة كلمة المرور</h1>
                <p class="auth-subtitle">أدخلي الرقم التسلسلي أو البريد الإلكتروني مع رقم الجوال المسجل للتحقق وتعيين كلمة مرور جديدة.</p>
            </div>

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fa-solid fa-circle-check text-success" style="font-size: 1.25rem;"></i>
                    <div>
                        <?= escapeHtml($successMessage) ?>
                        <div style="margin-top: 0.6rem;">
                            <a href="<?= getBaseUrl('auth/login.php') ?>" class="btn-primary" style="display: inline-block; padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none;">الانتقال لتسجيل الدخول</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($generalError)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fa-solid fa-circle-exclamation text-danger" style="font-size: 1.25rem;"></i>
                    <div><?= escapeHtml($generalError) ?></div>
                </div>
            <?php endif; ?>

            <form action="" method="POST" novalidate>
                <?= getCsrfField() ?>

                <div class="form-group">
                    <label for="identifier" class="form-label">الرقم التسلسلي أو البريد الإلكتروني <span style="color:#DC2626;">*</span></label>
                    <input type="text" id="identifier" name="identifier"
                           class="form-input <?= isset($fieldErrors['identifier']) ? 'is-invalid' : '' ?>"
                           style="<?= isset($fieldErrors['identifier']) ? 'border-color:#DC2626; background:#FEF2F2;' : '' ?> text-align: right;"
                           dir="ltr" placeholder="مثال: 2001 أو sara@avora.ye"
                           value="<?= escapeHtml($_POST['identifier'] ?? '') ?>" required>
                    <?php if (isset($fieldErrors['identifier'])): ?>
                        <small style="color: #DC2626; font-weight: 700; display: block; margin-top: 4px;"><?= escapeHtml($fieldErrors['identifier']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone_number" class="form-label">رقم الجوال المسجل <span style="color:#DC2626;">*</span></label>
                    <input type="tel" id="phone_number" name="phone_number"
                           class="form-input <?= isset($fieldErrors['phone_number']) ? 'is-invalid' : '' ?>"
                           style="<?= isset($fieldErrors['phone_number']) ? 'border-color:#DC2626; background:#FEF2F2;' : '' ?> text-align: right;"
                           dir="ltr" placeholder="مثال: 777111222"
                           value="<?= escapeHtml($_POST['phone_number'] ?? '') ?>" required>
                    <?php if (isset($fieldErrors['phone_number'])): ?>
                        <small style="color: #DC2626; font-weight: 700; display: block; margin-top: 4px;"><?= escapeHtml($fieldErrors['phone_number']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="new_password" class="form-label">كلمة المرور الجديدة <span style="color:#DC2626;">*</span></label>
                    <input type="password" id="new_password" name="new_password"
                           class="form-input <?= isset($fieldErrors['new_password']) ? 'is-invalid' : '' ?>"
                           style="<?= isset($fieldErrors['new_password']) ? 'border-color:#DC2626; background:#FEF2F2;' : '' ?>"
                           placeholder="6 أحرف أو أرقام على الأقل" required>
                    <?php if (isset($fieldErrors['new_password'])): ?>
                        <small style="color: #DC2626; font-weight: 700; display: block; margin-top: 4px;"><?= escapeHtml($fieldErrors['new_password']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة <span style="color:#DC2626;">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           class="form-input <?= isset($fieldErrors['confirm_password']) ? 'is-invalid' : '' ?>"
                           style="<?= isset($fieldErrors['confirm_password']) ? 'border-color:#DC2626; background:#FEF2F2;' : '' ?>"
                           placeholder="أعيدي إدخال كلمة المرور" required>
                    <?php if (isset($fieldErrors['confirm_password'])): ?>
                        <small style="color: #DC2626; font-weight: 700; display: block; margin-top: 4px;"><?= escapeHtml($fieldErrors['confirm_password']) ?></small>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">تحديث كلمة المرور</button>
            </form>

            <div class="auth-switch-link">
                تذكرتِ كلمة المرور؟ <a href="<?= getBaseUrl('auth/login.php') ?>">العودة لتسجيل الدخول</a>
            </div>
        </div>
    </section>

    <section class="auth-visual-section">
        <div class="auth-visual-bg-pattern"></div>
        <div class="auth-visual-accent"></div>
        <a href="<?= getBaseUrl('index.php') ?>" class="back-home-link" title="العودة إلى الرئيسية">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة للرئيسية</span>
        </a>
        <div class="auth-visual-main">
            <div class="auth-visual-image-box">
                <img src="<?= htmlspecialchars(heroImageUrl(getSystemSetting('auth_login_image', 'img/fashion2.png'))) ?>"
                     alt="AROVA Security"
                     class="auth-visual-img"
                     onerror="this.onerror=null; this.src='<?= asset('img/fashion2.png') ?>';">
            </div>
            <div class="auth-visual-content-center">
                <span class="visual-badge"><i class="fa-solid fa-shield-halved"></i> حماية وأمان الحساب</span>
                <h2 class="visual-headline">استعادة سريعة وآمنة للوصول إلى حسابكِ</h2>
                <p class="visual-subtext">نتحقق من تطابق بياناتكِ المسجلة لضمان حماية طلباتكِ ومقاساتكِ قبل إعادة تعيين كلمة المرور.</p>
            </div>
        </div>
        <div class="auth-visual-footer">
            <span>© <?= date('Y') ?> منصة <?= APP_NAME ?>. كافة الحقوق محفوظة.</span>
        </div>
    </section>
</div>

</body>
</html>
