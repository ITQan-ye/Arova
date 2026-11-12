<?php
/**
 * AROVA — Master Application Configuration
 * Centralized settings for environment, paths, dynamic URLs, and security.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

// ============================================================================
// 1. Application Metadata
// ============================================================================
define('APP_NAME', 'AROVA');
define('APP_NAME_AR', 'AROVA');
define('APP_TAGLINE', 'المنصة الرائدة لإدارة دورة طلبات تفصيل الأزياء النسائية');
define('APP_VERSION', '1.0.0');

// ============================================================================
// 2. Environment & Debugging
// ============================================================================
define('APP_ENV', getenv('APP_ENV') ?: 'development'); // 'development' or 'production'
define('APP_DEBUG', (APP_ENV === 'development'));

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
}

// ============================================================================
// 3. File System Paths
// ============================================================================
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'config');
define('INCLUDES_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'includes');
define('MODULES_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'modules');
define('ACTIONS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'actions');
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
define('UPLOADS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// ============================================================================
// 4. User Roles & Status Constants
// ============================================================================
define('ROLE_ADMIN', 'admin');
define('ROLE_EMPLOYEE', 'employee');
define('ROLE_CUSTOMER', 'customer');
define('ROLE_TAILOR', 'tailor');
define('ROLE_FABRIC_SHOP', 'fabric_shop');

define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_PENDING', 'pending_approval');
define('STATUS_SUSPENDED', 'suspended');

const ROLE_LABELS_AR = [
    ROLE_ADMIN       => 'مدير المنصة',
    ROLE_EMPLOYEE    => 'موظف تشغيل',
    ROLE_CUSTOMER    => 'عميلة',
    ROLE_TAILOR      => 'خياط',
    ROLE_FABRIC_SHOP => 'متجر أقمشة'
];

// ============================================================================
// 5. Dynamic Base URL Resolution
// ============================================================================
/**
 * Detects and returns the base URL of the application.
 * Seamlessly supports subfolders (/AROVA or /Arova), virtual hosts, reverse proxies, and CLI.
 *
 * @return string
 */
function detectBaseUrl(): string {
    if ($envUrl = getenv('APP_URL')) {
        return rtrim($envUrl, '/');
    }

    if (php_sapi_name() === 'cli' && empty($_SERVER['HTTP_HOST'])) {
        return '/AROVA/';
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    $protocol = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Normalize paths to forward slashes for cross-platform comparison
    $scriptFilename = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $rootPath = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    
    $subDir = '';

    // Method A: Check if the executed script is inside ROOT_PATH and compute relative path
    if (!empty($scriptFilename) && !empty($scriptName)) {
        // Handle symlinks / junctions by checking ends-with or relative path
        if (str_starts_with($scriptFilename, $rootPath)) {
            $relScript = substr($scriptFilename, strlen($rootPath));
            if ($relScript !== '' && str_ends_with($scriptName, $relScript)) {
                $subDir = substr($scriptName, 0, -strlen($relScript));
            }
        }
    }

    // Method B: If scriptName has known folder prefix or fallback to SCRIPT_NAME directory
    if (empty($subDir) && !empty($scriptName)) {
        if (preg_match('#^/(AROVA|Arova|AROVA)(/|$)#i', $scriptName, $matches)) {
            $subDir = '/' . $matches[1];
        } elseif (preg_match('#^/(AROVA|Arova|AROVA)(/|$)#i', $_SERVER['REQUEST_URI'] ?? '', $matches)) {
            $subDir = '/' . $matches[1];
        } else {
            // Check DOCUMENT_ROOT normalized
            $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ($_SERVER['DOCUMENT_ROOT'] ?? ''));
            if ($docRoot !== '' && str_starts_with($rootPath, $docRoot)) {
                $subDir = substr($rootPath, strlen($docRoot));
            }
        }
    }

    $subDir = '/' . trim(str_replace('\\', '/', $subDir), '/');
    if ($subDir === '/') {
        $subDir = '';
    }

    return rtrim($protocol . $host . $subDir, '/');
}

// Define BASE_URL constant
if (!defined('BASE_URL')) {
    define('BASE_URL', detectBaseUrl());
}

/**
 * Returns an absolute URL within the application.
 *
 * @param string $path Optional relative path
 * @return string
 */
function getBaseUrl(string $path = ''): string {
    $base = defined('BASE_URL') ? BASE_URL : detectBaseUrl();
    $path = ltrim($path, '/');
    return $path !== '' ? ($base . '/' . $path) : $base;
}

/**
 * Helper alias for getBaseUrl
 */
function url(string $path = ''): string {
    return getBaseUrl($path);
}

/**
 * Returns public asset URL (CSS, JS, images, icons)
 */
function asset(string $path = ''): string {
    return getBaseUrl('public/' . ltrim($path, '/'));
}

/**
 * Returns uploaded media URL
 */
function uploadUrl(string $path = ''): string {
    $p = trim($path);
    if ($p === '') {
        return '';
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'public/uploads/')) {
        $p = substr($p, 15);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    $cleanPath = ltrim($p, '/\\');
    if (!empty($cleanPath) && defined('ROOT_PATH') && file_exists(ROOT_PATH . '/public/uploads/' . $cleanPath) && !file_exists(ROOT_PATH . '/uploads/' . $cleanPath)) {
        return getBaseUrl('public/uploads/' . $cleanPath);
    }
    return getBaseUrl('uploads/' . $cleanPath);
}

/**
 * Returns design image URL with fallback to asset or uploads
 */
function designImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/fashion.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/designs/')) {
        $p = substr($p, 16);
    } elseif (str_starts_with($p, 'designs/')) {
        $p = substr($p, 8);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('designs/' . ltrim($p, '/\\'));
}

/**
 * Returns fabric image URL with fallback
 */
function fabricImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/fashion.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/fabrics/')) {
        $p = substr($p, 16);
    } elseif (str_starts_with($p, 'fabrics/')) {
        $p = substr($p, 8);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('fabrics/' . ltrim($p, '/\\'));
}

/**
 * Returns tailor profile / atelier image URL with fallback
 */
function tailorImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/fashion2.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/tailors/')) {
        $p = substr($p, 16);
    } elseif (str_starts_with($p, 'tailors/')) {
        $p = substr($p, 8);
    } elseif (str_starts_with($p, 'uploads/avatars/')) {
        $p = substr($p, 16);
    } elseif (str_starts_with($p, 'avatars/')) {
        $p = substr($p, 8);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('tailors/' . ltrim($p, '/\\'));
}

/**
 * Returns fabric shop profile / store logo URL with fallback
 */
function shopImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/logo.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/shops/')) {
        $p = substr($p, 14);
    } elseif (str_starts_with($p, 'shops/')) {
        $p = substr($p, 6);
    } elseif (str_starts_with($p, 'uploads/avatars/')) {
        $p = substr($p, 16);
    } elseif (str_starts_with($p, 'avatars/')) {
        $p = substr($p, 8);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('shops/' . ltrim($p, '/\\'));
}

/**
 * Returns order reference image URL with fallback
 */
function orderImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/fashion.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/orders/')) {
        $p = substr($p, 15);
    } elseif (str_starts_with($p, 'orders/')) {
        $p = substr($p, 7);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('orders/' . ltrim($p, '/\\'));
}

/**
 * Returns hero / banner image URL with fallback
 */
function heroImageUrl(?string $path): string {
    $p = trim($path ?? '');
    if ($p === '') {
        return asset('img/fashion.png');
    }
    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
        return $p;
    }
    if (str_starts_with($p, 'public/')) {
        return getBaseUrl($p);
    }
    if (str_starts_with($p, 'img/')) {
        return asset($p);
    }
    $p = ltrim($p, '/\\');
    if (str_starts_with($p, 'uploads/hero/')) {
        $p = substr($p, 13);
    } elseif (str_starts_with($p, 'hero/')) {
        $p = substr($p, 5);
    } elseif (str_starts_with($p, 'uploads/')) {
        $p = substr($p, 8);
    }
    return uploadUrl('hero/' . ltrim($p, '/\\'));
}

/**
 * Returns a system setting from DB with static request-level caching
 */
function getSystemSetting(string $key, ?string $default = null): ?string {
    static $settingsCache = null;
    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            if (!function_exists('getDbConnection')) {
                $dbFile = defined('ROOT_PATH') ? (ROOT_PATH . '/config/database.php') : (__DIR__ . '/database.php');
                if (file_exists($dbFile)) {
                    require_once $dbFile;
                }
            }
            if (function_exists('getDbConnection')) {
                $db = getDbConnection();
                $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
                if (is_array($rows)) {
                    $settingsCache = $rows;
                }
            }
        } catch (Throwable $e) {}
    }
    return $settingsCache[$key] ?? $default;
}

/**
 * Returns active platform currency symbol (e.g. 'ر.ي' or 'ر.س' or '$')
 */
function appCurrency(): string {
    return getSystemSetting('default_currency', 'ر.ي');
}

/**
 * Formats a monetary amount using the platform's configured currency and position
 */
function formatPrice(float|int|null $amount, int $decimals = 2): string {
    $val = number_format((float)($amount ?? 0), $decimals);
    $curr = appCurrency();
    $pos = getSystemSetting('currency_position', 'after');
    if ($pos === 'before') {
        return $curr . ' ' . $val;
    }
    return $val . ' ' . $curr;
}

// ============================================================================
// 6. Secure Session Configuration
// ============================================================================
function configureAppSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (php_sapi_name() === 'cli') {
            @session_start();
            return;
        }

        if (!headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');

            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }

            session_name('AROVA_SESSID');
        }
        
        @session_start();
    }
}
