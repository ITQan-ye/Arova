<?php
/**
 * AROVA — Tailor Module Bootstrap
 * Initializes database, authentication, role authorization, and tailor session context.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../includes/validation.php';
require_once __DIR__ . '/../../../includes/tailor-helpers.php';

// Strict Role Guard
requireRole(ROLE_TAILOR);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireValidCsrf();
}

$currentUser = getCurrentUser();
$db = getDBConnection();
ensureOrderFabricsSchema($db);
$userId = (int)($currentUser['id'] ?? 0);

// Fetch Tailor details
$tailor = getCurrentTailor($db, $userId);
$tailorId = $tailor ? (int)$tailor['id'] : getCurrentTailorId($db, $userId);

if (!$tailor) {
    $tailor = getCurrentTailor($db, $userId);
}

// Global counts for topbar and navigation badges
$pendingOrdersCount = 0;
$upcomingAppointmentsCount = 0;
$activeAlterationsCount = 0;
$unreadNotificationsCount = 0;
$unpaidShopFabricsCount = 0;

try {
    $poStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE tailor_id = ? AND status = 'pending_tailor_review'");
    $poStmt->execute([$tailorId]);
    $pendingOrdersCount = (int)$poStmt->fetchColumn();

    $uaStmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE tailor_id = ? AND status IN ('pending', 'confirmed') AND appointment_date >= CURDATE()");
    $uaStmt->execute([$tailorId]);
    $upcomingAppointmentsCount = (int)$uaStmt->fetchColumn();

    $altStmt = $db->prepare("
        SELECT COUNT(*) FROM alteration_requests a
        JOIN orders o ON a.order_id = o.id
        WHERE o.tailor_id = ? AND a.status IN ('pending', 'in_progress', 'accepted')
    ");
    $altStmt->execute([$tailorId]);
    $activeAlterationsCount = (int)$altStmt->fetchColumn();

    $usfStmt = $db->prepare("
        SELECT COUNT(*) FROM order_fabrics ofb
        JOIN orders o ON ofb.order_id = o.id
        WHERE o.tailor_id = ?
          AND ofb.is_active = 1
          AND ofb.shop_settlement_status = 'unpaid'
          AND ofb.status NOT IN ('rejected_by_tailor', 'cancelled', 'replaced')
          AND o.status NOT IN ('rejected', 'cancelled')
    ");
    $usfStmt->execute([$tailorId]);
    $unpaidShopFabricsCount = (int)$usfStmt->fetchColumn();

    $notifStmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $notifStmt->execute([$userId]);
    $unreadNotificationsCount = (int)$notifStmt->fetchColumn();
} catch (PDOException $e) {
    // Graceful fallback
}
