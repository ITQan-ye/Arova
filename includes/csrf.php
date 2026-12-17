<?php
/**
 * AROVA — CSRF Protection Helper
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

/**
 * Generates a cryptographically secure CSRF token and stores it in session
 */
function generateCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        if (function_exists('configureAppSession')) {
            configureAppSession();
        } else {
            session_start();
        }
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Returns a hidden input HTML element with the CSRF token
 */
function getCsrfField(): string {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validates a submitted CSRF token against the session
 */
function validateCsrfToken(?string $submittedToken): bool {
    if (session_status() === PHP_SESSION_NONE) {
        if (function_exists('configureAppSession')) {
            configureAppSession();
        } else {
            session_start();
        }
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (empty($submittedToken) || empty($sessionToken)) {
        return false;
    }

    return hash_equals($sessionToken, $submittedToken);
}

/**
 * Enforces valid CSRF token on POST requests; sets flash error and redirects on failure.
 */
function requireValidCsrf(?string $redirectUrl = null): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCsrfToken($token)) {
        error_log('[AVORA CSRF Blocked] URI: ' . ($_SERVER['REQUEST_URI'] ?? 'unknown') . ' | IP: ' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        $_SESSION['flash_error'] = 'انتهت صلاحية جلسة الأمان أو رمز التحقق غير صالح. يُرجى إعادة المحاولة.';
        if (!headers_sent()) {
            $target = $redirectUrl ?: ($_SERVER['HTTP_REFERER'] ?? ($_SERVER['REQUEST_URI'] ?? 'index.php'));
            header("Location: " . $target);
        } else {
            http_response_code(403);
            echo '<div style="padding:1rem;color:#991B1B;background:#FEF2F2;border:1px solid #FECACA;border-radius:6px;">انتهت صلاحية جلسة الأمان (CSRF). يُرجى تحديث الصفحة والمحاولة مجدداً.</div>';
        }
        exit;
    }
}
