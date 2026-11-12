<?php
/**
 * AROVA — Permissions & Access Control (RBAC)
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/auth.php';

/**
 * Returns dashboard URL based on the user's role
 */
function getRoleDashboardUrl(string $role): string {
    switch ($role) {
        case ROLE_ADMIN:
            return getBaseUrl('modules/admin/dashboard.php');
        case ROLE_EMPLOYEE:
            return getBaseUrl('modules/employee/dashboard.php');
        case ROLE_CUSTOMER:
            return getBaseUrl('modules/customer/dashboard.php');
        case ROLE_TAILOR:
            return getBaseUrl('modules/tailor/dashboard.php');
        case ROLE_FABRIC_SHOP:
            return getBaseUrl('modules/fabric-shop/dashboard.php');
        default:
            return getBaseUrl('index.php');
    }
}

/**
 * Checks whether current logged in user has one of the allowed roles
 */
function hasRole(string|array $allowedRoles): bool {
    if (!isLoggedIn()) {
        return false;
    }

    $currentRole = getCurrentUserRole();
    if (!$currentRole) {
        return false;
    }

    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }

    return in_array($currentRole, $allowedRoles, true);
}

/**
 * Enforces role access on a page.
 * If user is not logged in, redirects to login.
 * If logged in with the wrong role, blocks access and redirects to their own dashboard.
 */
function requireRole(string|array $allowedRoles): void {
    requireLogin();

    if (!hasRole($allowedRoles)) {
        $userRole = getCurrentUserRole() ?? '';
        $ownDashboard = getRoleDashboardUrl($userRole);
        $roleName = ROLE_LABELS_AR[$userRole] ?? 'المستخدم';

        // Redirect to their respective authorized area with access denied notice
        $redirectUrl = $ownDashboard . (str_contains($ownDashboard, '?') ? '&' : '?') . 'access_denied=1';
        header("Location: {$redirectUrl}");
        exit;
    }
}

/**
 * Checks if current user has a specific granular permission code
 */
function hasPermission(string $permissionCode): bool {
    if (!isLoggedIn()) {
        return false;
    }

    $user = getCurrentUser();
    if (!$user) {
        return false;
    }

    // Admins implicitly have all permissions
    if ($user['role'] === ROLE_ADMIN) {
        return true;
    }

    try {
        $pdo = getDBConnection();
        // Check direct user permission
        $stmt = $pdo->prepare("
            SELECT 1 FROM user_permissions up
            JOIN permissions p ON up.permission_id = p.id
            WHERE up.user_id = ? AND p.code = ?
            UNION
            SELECT 1 FROM role_permissions rp
            JOIN roles r ON rp.role_id = r.id
            JOIN permissions p ON rp.permission_id = p.id
            WHERE r.name = ? AND p.code = ?
            LIMIT 1
        ");
        $stmt->execute([$user['id'], $permissionCode, $user['role'], $permissionCode]);
        return (bool) $stmt->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

