<?php
/**
 * AROVA — Customer Module Bootstrap
 * Initializes core environment, database, authentication, customer session & helpers.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../includes/validation.php';
require_once __DIR__ . '/../../../includes/customer-helpers.php';

// Strict Role Guard
requireRole(ROLE_CUSTOMER);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireValidCsrf();
}

$currentUser = getCurrentUser();
$db = getDBConnection();
ensureOrderFabricsSchema($db);
$customerId = getCurrentCustomerId($db, $currentUser['id']);
$unreadNotifications = getCustomerUnreadNotificationCount($db, $currentUser['id']);

