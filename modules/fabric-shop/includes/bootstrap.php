<?php
/**
 * AROVA — Fabric Shop Module Bootstrap
 * Initializes core environment, DB, authentication, shop context & global badge counts.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../includes/validation.php';
require_once __DIR__ . '/../../../includes/admin-helpers.php';
require_once __DIR__ . '/../../../includes/fabric-status-helpers.php';

// Strict Role Guard
requireRole(ROLE_FABRIC_SHOP);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireValidCsrf();
}

$currentUser = getCurrentUser();
$db = getDBConnection();
ensureOrderFabricsSchema($db);
$userId = (int)($currentUser['id'] ?? 0);

// Fetch Shop Details
$sStmt = $db->prepare("SELECT * FROM fabric_shops WHERE user_id = ?");
$sStmt->execute([$userId]);
$shop = $sStmt->fetch(PDO::FETCH_ASSOC);

if (!$shop) {
    // Auto-provision basic profile if missing
    $db->prepare("INSERT INTO fabric_shops (user_id, shop_name, city, created_at) VALUES (?, ?, 'صنعاء', NOW())")
       ->execute([$userId, $currentUser['full_name']]);
    $sStmt->execute([$userId]);
    $shop = $sStmt->fetch(PDO::FETCH_ASSOC);
}

$shopId = (int)($shop['id'] ?? 0);

// Unread Notifications Count
$unreadNotifications = 0;
try {
    $unStmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $unStmt->execute([$userId]);
    $unreadNotifications = (int)$unStmt->fetchColumn();
} catch (PDOException $e) {}

// Pending Supply Requests Count
$pendingSupplyRequests = 0;
try {
    $placeholders = implode(',', array_fill(0, count(UNIFIED_FABRIC_PENDING_SHOP_STATUSES), '?'));
    $srStmt = $db->prepare("SELECT COUNT(*) FROM order_fabrics WHERE shop_id = ? AND is_active = 1 AND status IN ({$placeholders})");
    $srStmt->execute(array_merge([$shopId], UNIFIED_FABRIC_PENDING_SHOP_STATUSES));
    $pendingSupplyRequests = (int)$srStmt->fetchColumn();
} catch (PDOException $e) {
    error_log("[AVORA Fabric Shop Bootstrap] " . $e->getMessage());
}

