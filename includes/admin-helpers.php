<?php
/**
 * AROVA — Master Administrator Helper Functions
 * Role colored texts, status colored texts, loggers and utilities.
 * Note: Statuses in tables use colored text (font color) without badges as requested.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/fabric-status-helpers.php';

/**
 * Render User Status (Colored Font, No Badge, No Icons)
 */
function renderUserStatusBadge(string $status): string {
    return match ($status) {
        'active' => '<span style="color: #059669; font-weight: 700;">نشط</span>',
        'suspended' => '<span style="color: #DC2626; font-weight: 700;">موقوف</span>',
        'pending' => '<span style="color: #D97706; font-weight: 700;">قيد المراجعة</span>',
        default => '<span style="color: #64748B; font-weight: 600;">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Render User Role (Colored Font, No Badge, No Icons)
 */
function renderUserRoleBadge(string $role): string {
    return match ($role) {
        'admin' => '<span style="color: #DC2626; font-weight: 700;">مدير النظام</span>',
        'employee' => '<span style="color: #1E40AF; font-weight: 700;">موظف تشغيل</span>',
        'tailor' => '<span style="color: #6B21A8; font-weight: 700;">خياط</span>',
        'fabric_shop' => '<span style="color: #059669; font-weight: 700;">متجر أقمشة</span>',
        'customer' => '<span style="color: #B45309; font-weight: 700;">عميلة</span>',
        default => '<span style="color: #64748B; font-weight: 600;">' . htmlspecialchars($role) . '</span>'
    };
}

/**
 * Render Verification Status (Colored Font, No Badge, No Icons)
 */
function renderVerificationBadge(bool|int $isVerified): string {
    if ($isVerified) {
        return '<span style="color: #059669; font-weight: 700;">موثق</span>';
    }
    return '<span style="color: #64748B; font-weight: 600;">قيد المراجعة</span>';
}

/**
 * Render Complaint Status (Colored Font, No Badge, No Icons)
 */
function renderComplaintStatusBadge(string $status): string {
    return match ($status) {
        'open' => '<span style="color: #DC2626; font-weight: 700;">جديدة</span>',
        'under_review' => '<span style="color: #D97706; font-weight: 700;">قيد التحقيق</span>',
        'action_taken' => '<span style="color: #0284C7; font-weight: 700;">تم اتخاذ إجراء</span>',
        'resolved' => '<span style="color: #059669; font-weight: 700;">تم الحل والتسوية</span>',
        'closed' => '<span style="color: #64748B; font-weight: 600;">مغلقة</span>',
        default => '<span style="color: #64748B; font-weight: 600;">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Render Order Status (Colored Font, No Badge, No Icons)
 */
function renderAdminOrderStatusBadge(string $status): string {
    return match ($status) {
        'draft' => '<span style="color: #64748B; font-weight: 600;">مسودة</span>',
        'pending_tailor_review' => '<span style="color: #D97706; font-weight: 700;">قيد المراجعة</span>',
        'rejected' => '<span style="color: #DC2626; font-weight: 700;">مرفوض</span>',
        'accepted' => '<span style="color: #059669; font-weight: 700;">مقبول ومبدئي</span>',
        'awaiting_appointment' => '<span style="color: #D97706; font-weight: 700;">بانتظار حجز موعد</span>',
        'appointment_confirmed' => '<span style="color: #0284C7; font-weight: 700;">موعد مؤكد</span>',
        'visit_completed' => '<span style="color: #0284C7; font-weight: 700;">تمت المقابلة</span>',
        'awaiting_customer_approval' => '<span style="color: #D97706; font-weight: 700;">بانتظار موافقة العميلة</span>',
        'approved' => '<span style="color: #059669; font-weight: 700;">موافق عليه</span>',
        'awaiting_fabric' => '<span style="color: #D97706; font-weight: 700;">بانتظار القماش</span>',
        'ready_to_start' => '<span style="color: #0284C7; font-weight: 700;">جاهز للبدء</span>',
        'in_progress' => '<span style="color: #D97706; font-weight: 700;">جاري التفصيل</span>',
        'ready_for_fitting' => '<span style="color: #0284C7; font-weight: 700;">جاهز للبروفة</span>',
        'alteration_requested' => '<span style="color: #DC2626; font-weight: 700;">تعديل بعد التجربة</span>',
        'ready_for_delivery' => '<span style="color: #059669; font-weight: 700;">جاهز للتسليم</span>',
        'completed' => '<span style="color: #059669; font-weight: 700;">مكتمل ومستلم</span>',
        'cancelled' => '<span style="color: #DC2626; font-weight: 700;">ملغي</span>',
        default => '<span style="color: #64748B; font-weight: 600;">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Log System Activity to activity_logs table
 */
function logAdminActivity(PDO $pdo, ?int $userId, string $action, string $details): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'CLI/System', 0, 250);
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $action, $details, $ip, $agent]);
    } catch (Exception $e) {
        error_log("[AROVA Activity Log Error] " . $e->getMessage());
    }
}

/**
 * Cascade Delete Order and All Associated Data
 */
function deleteOrderCascade(PDO $db, int $orderId): void {
    if ($orderId <= 0) return;

    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // 1. Alterations and alteration images
        $altIds = $db->query("SELECT id FROM alteration_requests WHERE order_id = {$orderId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($altIds)) {
            $inAlt = implode(',', array_map('intval', $altIds));
            $db->exec("DELETE FROM alteration_images WHERE alteration_id IN ({$inAlt})");
            $db->exec("DELETE FROM alteration_requests WHERE id IN ({$inAlt})");
        }

        // 2. Order fabrics and history
        $ofIds = $db->query("SELECT id FROM order_fabrics WHERE order_id = {$orderId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($ofIds)) {
            $inOf = implode(',', array_map('intval', $ofIds));
            $db->exec("DELETE FROM fabric_order_status_history WHERE order_fabric_id IN ({$inOf})");
            $db->exec("DELETE FROM order_fabrics WHERE id IN ({$inOf})");
        }

        // 3. Complaints & complaint updates
        $compIds = $db->query("SELECT id FROM complaints WHERE order_id = {$orderId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($compIds)) {
            $inComp = implode(',', array_map('intval', $compIds));
            $db->exec("DELETE FROM complaint_updates WHERE complaint_id IN ({$inComp})");
            $db->exec("DELETE FROM complaints WHERE id IN ({$inComp})");
        }

        // 4. Other order children
        $db->exec("DELETE FROM order_details WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM order_measurements WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM order_status_history WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM order_images WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM order_approvals WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM appointments WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM feedback WHERE order_id = {$orderId}");
        $db->exec("DELETE FROM payments WHERE order_id = {$orderId}");

        // 5. Finally delete the order itself
        $db->exec("DELETE FROM orders WHERE id = {$orderId}");
    } finally {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}

/**
 * Cascade Delete Tailor and All Associated Store / Portfolio / Design Data
 */
function deleteTailorCascade(PDO $db, int $tailorId): void {
    if ($tailorId <= 0) return;

    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // 1. Delete all orders associated with this tailor
        $orderIds = $db->query("SELECT id FROM orders WHERE tailor_id = {$tailorId}")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($orderIds as $oid) {
            deleteOrderCascade($db, (int)$oid);
        }

        // 2. Delete designs & design images
        $designIds = $db->query("SELECT id FROM designs WHERE tailor_id = {$tailorId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($designIds)) {
            $inDes = implode(',', array_map('intval', $designIds));
            $db->exec("DELETE FROM design_images WHERE design_id IN ({$inDes})");
            $db->exec("DELETE FROM designs WHERE id IN ({$inDes})");
        }

        // 3. Portfolios & portfolio images
        $portIds = $db->query("SELECT id FROM portfolios WHERE tailor_id = {$tailorId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($portIds)) {
            $inPort = implode(',', array_map('intval', $portIds));
            $db->exec("DELETE FROM portfolio_images WHERE portfolio_id IN ({$inPort})");
            $db->exec("DELETE FROM portfolios WHERE id IN ({$inPort})");
        }

        // 4. Appointments and slots
        $db->exec("DELETE FROM appointments WHERE tailor_id = {$tailorId}");
        $db->exec("DELETE FROM appointment_slots WHERE tailor_id = {$tailorId}");

        // 5. Tailor settings & specialties
        $db->exec("DELETE FROM tailor_specialties WHERE tailor_id = {$tailorId}");
        $db->exec("DELETE FROM tailor_settings WHERE tailor_id = {$tailorId}");

        // 6. Delete tailor record
        $db->exec("DELETE FROM tailors WHERE id = {$tailorId}");
    } finally {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}

/**
 * Cascade Delete Customer and All Associated Measurements, Orders, Alterations
 */
function deleteCustomerCascade(PDO $db, int $customerId): void {
    if ($customerId <= 0) return;

    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // 1. Delete all orders for this customer
        $orderIds = $db->query("SELECT id FROM orders WHERE customer_id = {$customerId}")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($orderIds as $oid) {
            deleteOrderCascade($db, (int)$oid);
        }

        // 2. Alteration requests for this customer
        $altIds = $db->query("SELECT id FROM alteration_requests WHERE customer_id = {$customerId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($altIds)) {
            $inAlt = implode(',', array_map('intval', $altIds));
            $db->exec("DELETE FROM alteration_images WHERE alteration_id IN ({$inAlt})");
            $db->exec("DELETE FROM alteration_requests WHERE id IN ({$inAlt})");
        }

        // 3. Appointments, measurements, feedback, settings
        $db->exec("DELETE FROM measurements WHERE customer_id = {$customerId}");
        $db->exec("DELETE FROM appointments WHERE customer_id = {$customerId}");
        $db->exec("DELETE FROM feedback WHERE customer_id = {$customerId}");
        $db->exec("DELETE FROM customer_settings WHERE customer_id = {$customerId}");

        // 4. Delete customer record
        $db->exec("DELETE FROM customers WHERE id = {$customerId}");
    } finally {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}

/**
 * Cascade Delete Fabric Shop and All Associated Fabrics, Images, Orders
 */
function deleteFabricShopCascade(PDO $db, int $shopId): void {
    if ($shopId <= 0) return;

    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // 1. Order fabrics referencing this shop
        $ofIds = $db->query("SELECT id FROM order_fabrics WHERE shop_id = {$shopId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($ofIds)) {
            $inOf = implode(',', array_map('intval', $ofIds));
            $db->exec("DELETE FROM fabric_order_status_history WHERE order_fabric_id IN ({$inOf})");
            $db->exec("DELETE FROM order_fabrics WHERE id IN ({$inOf})");
        }

        // 2. Fabrics & fabric images
        $fabIds = $db->query("SELECT id FROM fabrics WHERE shop_id = {$shopId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($fabIds)) {
            $inFab = implode(',', array_map('intval', $fabIds));
            $db->exec("DELETE FROM fabric_images WHERE fabric_id IN ({$inFab})");
            $db->exec("DELETE FROM order_fabrics WHERE fabric_id IN ({$inFab})");
            $db->exec("DELETE FROM fabrics WHERE id IN ({$inFab})");
        }

        // 3. Fabric shop settings
        $db->exec("DELETE FROM fabric_shop_settings WHERE shop_id = {$shopId}");

        // 3. Delete fabric shop
        $db->exec("DELETE FROM fabric_shops WHERE id = {$shopId}");
    } finally {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}

/**
 * Cascade Delete User and EVERYTHING Linked to the User
 */
function deleteUserCascade(PDO $db, int $userId): void {
    if ($userId <= 0) return;

    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // 1. Cascade tailor record if exists
        $tailorId = $db->query("SELECT id FROM tailors WHERE user_id = {$userId}")->fetchColumn();
        if ($tailorId) {
            deleteTailorCascade($db, (int)$tailorId);
        }

        // 2. Cascade customer record if exists
        $customerId = $db->query("SELECT id FROM customers WHERE user_id = {$userId}")->fetchColumn();
        if ($customerId) {
            deleteCustomerCascade($db, (int)$customerId);
        }

        // 3. Cascade fabric shop record if exists
        $shopId = $db->query("SELECT id FROM fabric_shops WHERE user_id = {$userId}")->fetchColumn();
        if ($shopId) {
            deleteFabricShopCascade($db, (int)$shopId);
        }

        // 4. Cascade employee record
        $db->exec("DELETE FROM employees WHERE user_id = {$userId}");

        // 5. Clean complaints involving this user
        $compIds = $db->query("SELECT id FROM complaints WHERE complainant_user_id = {$userId} OR against_user_id = {$userId}")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($compIds)) {
            $inComp = implode(',', array_map('intval', $compIds));
            $db->exec("DELETE FROM complaint_updates WHERE complaint_id IN ({$inComp})");
            $db->exec("DELETE FROM complaints WHERE id IN ({$inComp})");
        }
        $db->exec("DELETE FROM complaint_updates WHERE user_id = {$userId}");

        // 6. Clean payments involving this user
        $db->exec("DELETE FROM payments WHERE payer_user_id = {$userId} OR receiver_user_id = {$userId} OR recorded_by_user_id = {$userId}");

        // 7. Clean notifications & notification reads
        $db->exec("DELETE FROM notification_reads WHERE user_id = {$userId}");
        $db->exec("DELETE FROM notifications WHERE user_id = {$userId}");

        // 8. Clean user permissions & login attempts
        $db->exec("DELETE FROM user_permissions WHERE user_id = {$userId}");
        $uRow = $db->query("SELECT username, email FROM users WHERE id = {$userId}")->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $db->prepare("DELETE FROM login_attempts WHERE identifier = ? OR identifier = ?")->execute([$uRow['username'], $uRow['email']]);
        }

        // 9. Clean audit traces and user records in orders
        $db->exec("DELETE FROM order_approvals WHERE user_id = {$userId}");
        $db->exec("DELETE FROM order_images WHERE uploaded_by = {$userId}");
        $db->exec("DELETE FROM order_status_history WHERE changed_by = {$userId}");
        $db->exec("DELETE FROM fabric_order_status_history WHERE changed_by = {$userId}");
        $db->exec("DELETE FROM activity_logs WHERE user_id = {$userId}");

        // 10. Finally delete the user account
        $db->exec("DELETE FROM users WHERE id = {$userId}");
    } finally {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}
