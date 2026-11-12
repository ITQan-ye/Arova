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
require_once __DIR__ . '/../../../includes/admin-helpers.php';

// Strict Role Guard
requireRole(ROLE_FABRIC_SHOP);

$currentUser = getCurrentUser();
$db = getDBConnection();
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
    $srStmt = $db->prepare("SELECT COUNT(*) FROM order_fabrics WHERE shop_id = ? AND status IN ('requested', 'pending', 'confirmed')");
    $srStmt->execute([$shopId]);
    $pendingSupplyRequests = (int)$srStmt->fetchColumn();
} catch (PDOException $e) {}

