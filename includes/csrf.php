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

