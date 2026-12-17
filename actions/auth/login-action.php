<?php
/**
 * AROVA — Unified Login Action Processor
 * Authenticates user via Serial Number (username) OR Phone Number + Password.
 * Automatically resolves role and routes to respective module dashboard.
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/permissions.php';

startSecureSession();

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . getBaseUrl('auth/login.php'));
    exit;
}

// 1. Verify CSRF Token
$token = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($token)) {
    $_SESSION['auth_error'] = "انتهت صلاحية الجلسة، يرجى إعادة إرسال النموذج.";
    header("Location: " . getBaseUrl('auth/login.php'));
    exit;
}

// 2. Collect Inputs
$identifierInput = cleanInput($_POST['identifier'] ?? '');
$password        = $_POST['password'] ?? '';
$ipAddress       = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$_SESSION['old_login_identifier'] = $identifierInput;

if (empty($identifierInput) || empty($password)) {
    $_SESSION['auth_error'] = "يرجى إدخال الرقم التسلسلي أو رقم الجوال أو البريد الإلكتروني وكلمة المرور.";
    header("Location: " . getBaseUrl('auth/login.php'));
    exit;
}

try {
    $pdo = getDBConnection();

    // // 3. Brute-Force Rate Limiting Check
    // if (isRateLimited($pdo, $identifierInput, $ipAddress)) {
    //     $_SESSION['auth_error'] = "تم تجاوز الحد المسموح به لمحاولات الدخول الخاطئة (5 محاولات). تم إيقاف المحاولات مؤقتاً لمدة 15 دقيقة لحماية الحساب.";
    //     header("Location: " . getBaseUrl('auth/login.php'));
    //     exit;
    // }

    // 4. Lookup user by Serial Number (username), Phone Number, OR Email
    $normalizedPhone = normalizePhoneNumber($identifierInput);

    $stmt = $pdo->prepare("
        SELECT id, username, full_name, phone_number, email, password_hash, role, status, avatar 
        FROM users 
        WHERE username = ?
           OR phone_number = ?
           OR phone_number = ?
           OR (email IS NOT NULL AND email != '' AND LOWER(email) = LOWER(?))
        LIMIT 1
    ");
    $stmt->execute([$identifierInput, $identifierInput, $normalizedPhone, $identifierInput]);
    $user = $stmt->fetch();

    // 5. Verify Password
    if (!$user || !password_verify($password, $user['password_hash'])) {
        recordLoginAttempt($pdo, $identifierInput, $ipAddress, false);
        $_SESSION['auth_error'] = "بيانات الدخول غير صحيحة. يرجى التأكد من اسم المستخدم وكلمة المرور.";
        header("Location: " . getBaseUrl('auth/login.php'));
        exit;
    }

    // 6. Check Account Status
    if ($user['status'] === STATUS_SUSPENDED) {
        recordLoginAttempt($pdo, $identifierInput, $ipAddress, false);
        $_SESSION['auth_error'] = "تم إيقاف هذا الحساب إدارياً. يرجى التواصل مع إدارة منصة AROVA لمعرفة التفاصيل.";
        header("Location: " . getBaseUrl('auth/login.php'));
        exit;
    }

    if ($user['status'] === STATUS_PENDING) {
        recordLoginAttempt($pdo, $identifierInput, $ipAddress, false);
        $_SESSION['auth_error'] = "حسابك قيد المراجعة والاعتماد من قبل إدارة المنصة. ستصلك رسالة عند تفعيله.";
        header("Location: " . getBaseUrl('auth/login.php'));
        exit;
    }

    if ($user['status'] === STATUS_INACTIVE) {
        recordLoginAttempt($pdo, $identifierInput, $ipAddress, false);
        $_SESSION['auth_error'] = "هذا الحساب غير نشط حالياً. يرجى مراجعة الدعم الفني.";
        header("Location: " . getBaseUrl('auth/login.php'));
        exit;
    }

    // 7. Success: Record attempt & establish authenticated session
    recordLoginAttempt($pdo, $identifierInput, $ipAddress, true);
    loginUser($user);

    unset($_SESSION['old_login_identifier']);
    unset($_SESSION['auth_error']);

    // 8. Role-based Redirection
    $targetUrl = getRoleDashboardUrl($user['role']);
    
    // If a safe return URL was requested and is compatible
    $returnUrl = $_POST['return_url'] ?? '';
    if (!empty($returnUrl) && str_starts_with($returnUrl, '/')) {
        $targetUrl = getBaseUrl(ltrim($returnUrl, '/'));
    }

    header("Location: {$targetUrl}");
    exit;

} catch (Exception $e) {
    error_log("[AROVA Login Exception] " . $e->getMessage());
    $_SESSION['auth_error'] = "حدث خطأ غير متوقع أثناء معالجة تسجيل الدخول. يرجى المحاولة لاحقاً.";
    header("Location: " . getBaseUrl('auth/login.php'));
    exit;
}

