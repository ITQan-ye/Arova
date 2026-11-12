<?php
/**
 * AROVA — Customer Registration Action Processor
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../app/Services/SequenceService.php';

startSecureSession();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . getBaseUrl('auth/register.php'));
    exit;
}

// 1. Verify CSRF Token
$token = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($token)) {
    $_SESSION['auth_error'] = "انتهت صلاحية الجلسة، يرجى إعادة إرسال النموذج.";
    header("Location: " . getBaseUrl('auth/register.php'));
    exit;
}

// 2. Collect and Clean Inputs
$fullName        = cleanInput($_POST['full_name'] ?? '');
$phoneInput      = cleanInput($_POST['phone_number'] ?? '');
$emailInput      = cleanInput($_POST['email'] ?? '');
$password        = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';
$termsAgree      = isset($_POST['terms_agree']);

// Keep old input for user convenience on error (except passwords)
$_SESSION['old_input'] = [
    'full_name'    => $fullName,
    'phone_number' => $phoneInput,
    'email'        => $emailInput
];

// 3. Server-side Validation
$errors = [];

if (mb_strlen($fullName) < 3) {
    $errors[] = "يرجى كتابة الاسم الكامل بشكل صحيح (3 أحرف على الأقل).";
}

if (!validatePhoneNumber($phoneInput)) {
    $errors[] = "يرجى إدخال رقم جوال صحيح يتكون من 9 أرقام على الأقل.";
}

$normalizedPhone = normalizePhoneNumber($phoneInput);

if (!empty($emailInput) && !validateEmailFormat($emailInput)) {
    $errors[] = "صيغة البريد الإلكتروني غير صالحة.";
}

if (mb_strlen($password) < 6) {
    $errors[] = "يجب ألا تقل كلمة المرور عن 6 خانات.";
}

if ($password !== $passwordConfirm) {
    $errors[] = "كلمة المرور وتأكيدها غير متطابقين.";
}

if (!$termsAgree) {
    $errors[] = "يجب الموافقة على شروط الاستخدام وسياسة الخصوصية للاستمرار.";
}

if (!empty($errors)) {
    $_SESSION['auth_error'] = implode("<br>", $errors);
    header("Location: " . getBaseUrl('auth/register.php'));
    exit;
}

// 4. Check for Existing Phone or Email
try {
    $pdo = getDBConnection();

    // Check Phone uniqueness
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ? LIMIT 1");
    $stmt->execute([$normalizedPhone]);
    if ($stmt->fetch()) {
        $_SESSION['auth_error'] = "رقم الجوال هذا مسجل مسبقاً. يمكنك تسجيل الدخول مباشرة أو استعادة كلمة المرور.";
        header("Location: " . getBaseUrl('auth/register.php'));
        exit;
    }

    // Check Email uniqueness if provided
    if (!empty($emailInput)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$emailInput]);
        if ($stmt->fetch()) {
            $_SESSION['auth_error'] = "البريد الإلكتروني المدخل مسجل لحساب آخر بالفعل.";
            header("Location: " . getBaseUrl('auth/register.php'));
            exit;
        }
    }

    // 5. Begin Database Transaction for Concurrency-Safe Sequence & Registration
    $pdo->beginTransaction();

    // Generate atomic Customer Serial Number (starts at 2001)
    $serialNumber = SequenceService::generateNextSerialNumber($pdo, ROLE_CUSTOMER);

    // Hash the password securely
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $emailValue = !empty($emailInput) ? $emailInput : null;

    // Insert into `users` table: username = serialNumber
    $stmtUser = $pdo->prepare("
        INSERT INTO users (
            username, full_name, phone_number, email, 
            password_hash, role, status, created_at
        ) VALUES (
            ?, ?, ?, ?, 
            ?, 'customer', 'active', NOW()
        )
    ");
    $stmtUser->execute([
        $serialNumber,
        $fullName,
        $normalizedPhone,
        $emailValue,
        $passwordHash
    ]);
    $userId = (int) $pdo->lastInsertId();

    // Insert corresponding record in `customers` table
    $stmtCustomer = $pdo->prepare("INSERT INTO customers (user_id, created_at) VALUES (?, NOW())");
    $stmtCustomer->execute([$userId]);

    // Insert welcome notification
    $welcomeTitle = "مرحباً بكِ في منصة AROVA!";
    $welcomeMsg = "أهلاً بكِ يا {$fullName}. تم إنشاء حسابكِ بنجاح برقمكِ التسلسلي الخاص ({$serialNumber}). يمكنكِ الآن استكشاف التصاميم وحجز طلبات التفصيل.";
    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'welcome', NOW())");
    $stmtNotif->execute([$userId, $welcomeTitle, $welcomeMsg]);

    // Log Activity
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);
    $stmtLog = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, 'register', CONCAT('تسجيل عميلة جديدة بالرقم: ', ?), ?, ?)");
    $stmtLog->execute([$userId, $serialNumber, $ip, $agent]);

    // Commit Transaction
    $pdo->commit();

    // Clean old inputs from session
    unset($_SESSION['old_input']);

    // Set Flash Registration Notice with Serial Number
    $_SESSION['registration_success'] = [
        'serial' => $serialNumber,
        'name'   => $fullName,
        'phone'  => $normalizedPhone
    ];

    // Redirect to login page with serial number prefilled for ease of login
    header("Location: " . getBaseUrl('auth/login.php?registered=1&serial=' . urlencode($serialNumber)));
    exit;

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[AROVA Register Exception] " . $e->getMessage());
    $_SESSION['auth_error'] = "حدث خطأ غير متوقع أثناء معالجة التسجيل. يرجى المحاولة مرة أخرى.";
    header("Location: " . getBaseUrl('auth/register.php'));
    exit;
}
