<?php
/**
 * AROVA — Master Administrator Bootstrap
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../includes/validation.php';
require_once __DIR__ . '/../../../includes/admin-helpers.php';
require_once __DIR__ . '/../../../app/Services/SequenceService.php';

// Strict Role Guard: Only Admins can access modules/admin/
requireRole(ROLE_ADMIN);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireValidCsrf();
}

$adminUser = getCurrentUser();
$adminId = (int)($adminUser['id'] ?? 0);
$db = getDBConnection();
ensureOrderFabricsSchema($db);

// Global System Counters for Badges & Header
$openComplaintsCount = (int)$db->query("SELECT COUNT(*) FROM complaints WHERE status IN ('open', 'under_review')")->fetchColumn();
$suspendedUsersCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE status = 'suspended'")->fetchColumn();
$unverifiedTailorsCount = (int)$db->query("SELECT COUNT(*) FROM tailors WHERE is_verified = 0")->fetchColumn();
$unverifiedShopsCount = (int)$db->query("SELECT COUNT(*) FROM fabric_shops WHERE is_verified = 0")->fetchColumn();
$ordersCount = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending_tailor_review'")->fetchColumn();
$totalPendingVerifications = $unverifiedTailorsCount + $unverifiedShopsCount;

