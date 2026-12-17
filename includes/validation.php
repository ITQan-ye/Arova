<?php
/**
 * AROVA — Input Sanitization and Validation Helper
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/upload-helper.php';

/**
 * Strips whitespace, removes null bytes and trims string
 */
function cleanInput(?string $data): string {
    if ($data === null) {
        return '';
    }
    $data = str_replace(chr(0), '', $data);
    return trim($data);
}

/**
 * Escapes HTML characters safely for output rendering (XSS prevention)
 */
function escapeHtml(?string $str): string {
    if ($str === null) {
        return '';
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Validates phone numbers (accepts 9 to 15 digits, allows leading +)
 */
function validatePhoneNumber(string $phone): bool {
    $cleaned = preg_replace('/[\s\-\(\)]/', '', $phone);
    return (bool) preg_match('/^\+?[0-9]{9,15}$/', $cleaned);
}

/**
 * Normalizes phone numbers for uniform database comparison
 */
function normalizePhoneNumber(string $phone): string {
    $cleaned = preg_replace('/[\s\-\(\)]/', '', $phone);
    // If starts with 00, replace with +
    if (str_starts_with($cleaned, '00')) {
        $cleaned = '+' . substr($cleaned, 2);
    }
    return $cleaned;
}

/**
 * Validates email format if provided
 */
function validateEmailFormat(?string $email): bool {
    if (empty($email)) {
        return true; // Optional emails are valid when empty
    }
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validates password strength (minimum 6 characters, recommended 8+)
 */
function validatePasswordStrength(string $password): array {
    $errors = [];
    if (mb_strlen($password) < 6) {
        $errors[] = "يجب ألا تقل كلمة المرور عن 6 أحرف أو أرقام.";
    }
    return $errors;
}

