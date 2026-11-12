<?php
/**
 * AROVA — Authentication Service & Session Guard
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Ensures session is started securely
 */
function startSecureSession(): void {
    configureAppSession();
}

/**
 * Checks if a user is currently logged in
 */
function isLoggedIn(): bool {
    startSecureSession();
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Returns current authenticated user array or null
 */
function getCurrentUser(): ?array {
    startSecureSession();
    if (!isLoggedIn()) {
        return null;
    }
    return $_SESSION['user'] ?? null;
}

/**
 * Returns the role of the authenticated user
 */
function getCurrentUserRole(): ?string {
    startSecureSession();
    return $_SESSION['user_role'] ?? null;
}

/**
 * Requires login. If not logged in, redirects to login page.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $loginUrl = getBaseUrl('auth/login.php');
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        if ($currentUri) {
            $loginUrl .= '?return=' . urlencode($currentUri);
        }
        header("Location: {$loginUrl}");
        exit;
    }

    // Check if account status is active
    $user = getCurrentUser();
    if ($user && ($user['status'] ?? '') !== STATUS_ACTIVE) {
        logoutUser();
        $loginUrl = getBaseUrl('auth/login.php?error=' . urlencode('تم تعليق أو تعطيل هذا الحساب. يرجى التواصل مع الإدارة.'));
        header("Location: {$loginUrl}");
        exit;
    }
}

/**
 * Logs in a verified user into session with secure session regeneration
 */
function loginUser(array $user): void {
    startSecureSession();
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username']; // Serial Number e.g. 2001
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_phone'] = $user['phone_number'];

    // Safe user payload for quick access
    $_SESSION['user'] = [
        'id'           => (int) $user['id'],
        'username'     => $user['username'],
        'full_name'    => $user['full_name'],
        'phone_number' => $user['phone_number'],
        'email'        => $user['email'] ?? null,
        'role'         => $user['role'],
        'status'       => $user['status'] ?? STATUS_ACTIVE,
        'avatar'       => $user['avatar'] ?? null,
    ];

    // Log the successful login in activity_logs
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, 'login', 'تسجيل دخول ناجح', ?, ?)");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);
        $stmt->execute([$user['id'], $ip, $agent]);
    } catch (Exception $e) {
        // Non-critical, continue
    }
}

/**
 * Terminates session and cleans all auth cookies
 */
function logoutUser(): void {
    startSecureSession();

    // Log the logout action if user was logged in
    $userId = $_SESSION['user_id'] ?? null;
    if ($userId) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, 'logout', 'تسجيل خروج', ?, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);
            $stmt->execute([$userId, $ip, $agent]);
        } catch (Exception $e) {
            // Non-critical
        }
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies") && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Rate Limiting: Checks if an IP or identifier has exceeded max allowed failed attempts
 */
function isRateLimited(PDO $pdo, string $identifier, string $ip): bool {
    $timeWindow = 15; // 15 minutes
    $maxAttempts = 5;

    $stmt = $pdo->prepare("
        SELECT COUNT(*) as failed_count 
        FROM login_attempts 
        WHERE (identifier = ? OR ip_address = ?) 
          AND is_successful = 0 
          AND attempted_at >= (NOW() - INTERVAL ? MINUTE)
    ");
    $stmt->execute([$identifier, $ip, $timeWindow]);
    $row = $stmt->fetch();

    return ($row && (int)$row['failed_count'] >= $maxAttempts);
}

/**
 * Records a login attempt (successful or failed)
 */
function recordLoginAttempt(PDO $pdo, string $identifier, string $ip, bool $isSuccess): void {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (identifier, ip_address, is_successful, attempted_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$identifier, $ip, $isSuccess ? 1 : 0]);
    } catch (Exception $e) {
        // Fallback silently if logging table issue
    }
}
