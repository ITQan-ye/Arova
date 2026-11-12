<?php
/**
 * AROVA — Tailor Module Helper Functions & Business Logic
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Returns the tailor record for a given user_id
 */
function getCurrentTailor(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare("SELECT * FROM tailors WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res ?: null;
}

/**
 * Returns the tailor ID for a given user_id
 */
function getCurrentTailorId(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("SELECT id FROM tailors WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $tid = $stmt->fetchColumn();

    if ($tid) {
        return (int)$tid;
    }

    // Auto-create tailor row if missing
    $stmtUser = $pdo->prepare("SELECT full_name, city, address FROM users WHERE id = ?");
    $stmtUser->execute([$userId]);
    $u = $stmtUser->fetch(PDO::FETCH_ASSOC);

    $shopName = $u['full_name'] ?? 'خياط خياطة جديد';
    $city = $u['city'] ?? 'صنعاء';
    $addr = $u['address'] ?? '';

    $ins = $pdo->prepare("INSERT INTO tailors (user_id, shop_name, city, address, created_at) VALUES (?, ?, ?, ?, NOW())");
    $ins->execute([$userId, $shopName, $city, $addr]);
    return (int)$pdo->lastInsertId();
}

/**
 * Order status human-readable labels in Arabic
 */
const TAILOR_ORDER_STATUS_LABELS = [
    'draft'                      => 'مسودة',
    'pending_tailor_review'      => 'بانتظار مراجعتكِ',
    'rejected'                   => 'معتذر عنه',
    'accepted'                   => 'مقبول مبدئياً',
    'awaiting_appointment'       => 'بانتظار الزيارة',
    'appointment_confirmed'      => 'الموعد مؤكد',
    'visit_completed'            => 'تمت الزيارة والقياس',
    'awaiting_customer_approval' => 'بانتظار اعتماد العميلة',
    'revision_requested'         => 'طلبت العميلة تعديلاً',
    'approved'                   => 'معتمد وجاهز للبدء',
    'awaiting_fabric'            => 'بانتظار وصول القماش',
    'ready_to_start'             => 'جاهز لبدء القص',
    'in_progress'                => 'قيد الخياطة والتنفيذ',
    'ready_for_fitting'          => 'جاهز للبروفة والتجربة',
    'alteration_requested'       => 'مطلوب تعديل بعد التجربة',
    'ready_for_delivery'         => 'جاهز للتسليم النهائي',
    'completed'                  => 'مكتمل ومسلّم',
    'cancelled'                  => 'ملغي'
];

/**
 * Order status badge classes
 */
const TAILOR_ORDER_STATUS_BADGES = [
    'draft'                      => 'badge-neutral',
    'pending_tailor_review'      => 'badge-warning',
    'rejected'                   => 'badge-danger',
    'accepted'                   => 'badge-info',
    'awaiting_appointment'       => 'badge-warning',
    'appointment_confirmed'      => 'badge-info',
    'visit_completed'            => 'badge-info',
    'awaiting_customer_approval' => 'badge-warning',
    'revision_requested'         => 'badge-danger',
    'approved'                   => 'badge-success',
    'awaiting_fabric'            => 'badge-warning',
    'ready_to_start'             => 'badge-info',
    'in_progress'                => 'badge-info',
    'ready_for_fitting'          => 'badge-warning',
    'alteration_requested'       => 'badge-danger',
    'ready_for_delivery'         => 'badge-success',
    'completed'                  => 'badge-success',
    'cancelled'                  => 'badge-neutral'
];

const TAILOR_ORDER_STATUS_COLORS = [
    'pending_tailor_review'      => '#D97706',
    'rejected_by_tailor'         => '#DC2626',
    'reviewing_measurements'     => '#2563EB',
    'pricing_submitted'          => '#7C3AED',
    'customer_approved'          => '#059669',
    'awaiting_fabric'            => '#D97706',
    'ready_to_start'             => '#0284C7',
    'in_progress'                => '#2563EB',
    'ready_for_fitting'          => '#9333EA',
    'alteration_requested'       => '#EA580C',
    'completed_pending_delivery' => '#059669',
    'ready_for_delivery'         => '#059669',
    'completed'                  => '#059669',
    'cancelled'                  => '#64748B'
];

function renderTailorOrderStatusBadge(string $status): string {
    $label = TAILOR_ORDER_STATUS_LABELS[$status] ?? $status;
    $color = TAILOR_ORDER_STATUS_COLORS[$status] ?? '#64748B';
    return '<span style="color: ' . htmlspecialchars($color) . '; font-weight: 700;">' . htmlspecialchars($label) . '</span>';
}

/**
 * Execution stages
 */
const TAILOR_EXEC_STAGES = [
    'none'            => 'لم تبدأ بعد',
    'cutting'         => 'القص وتجهيز القماش',
    'sewing'          => 'الخياطة والتجميع والتطريز',
    'fitting'         => 'جلسة التجربة والمعاينة',
    'final_finishing' => 'التشطيب والكي النهائي'
];

function renderTailorExecutionStageLabel(?string $stage): string {
    return TAILOR_EXEC_STAGES[$stage] ?? 'غير محدد';
}

/**
 * Appointment status labels & badges
 */
const APPOINTMENT_STATUS_LABELS = [
    'pending'   => 'بانتظار التأكيد',
    'confirmed' => 'مؤكد',
    'completed' => 'مكتمل',
    'cancelled' => 'ملغي'
];

const APPOINTMENT_STATUS_BADGES = [
    'pending'   => 'badge-warning',
    'confirmed' => 'badge-info',
    'completed' => 'badge-success',
    'cancelled' => 'badge-danger'
];

const APPOINTMENT_STATUS_COLORS = [
    'pending'   => '#D97706',
    'confirmed' => '#0284C7',
    'completed' => '#059669',
    'cancelled' => '#DC2626'
];

if (!function_exists('renderAppointmentStatusBadge')) {
    function renderAppointmentStatusBadge(string $status): string {
        $label = APPOINTMENT_STATUS_LABELS[$status] ?? $status;
        $color = APPOINTMENT_STATUS_COLORS[$status] ?? '#64748B';
        return '<span style="color: ' . htmlspecialchars($color) . '; font-weight: 700;">' . htmlspecialchars($label) . '</span>';
    }
}

/**
 * Alteration status labels & badges
 */
const ALTERATION_STATUS_LABELS = [
    'pending'     => 'قيد المراجعة',
    'in_progress' => 'جاري تنفيذ التعديل',
    'completed'   => 'تم إنجاز التعديل',
    'rejected'    => 'معتذر عنه'
];

const ALTERATION_STATUS_BADGES = [
    'pending'     => 'badge-warning',
    'in_progress' => 'badge-info',
    'completed'   => 'badge-success',
    'rejected'    => 'badge-danger'
];

const ALTERATION_STATUS_COLORS = [
    'pending'     => '#D97706',
    'in_progress' => '#0284C7',
    'completed'   => '#059669',
    'rejected'    => '#DC2626'
];

function renderAlterationStatusBadge(string $status): string {
    $label = ALTERATION_STATUS_LABELS[$status] ?? $status;
    $color = ALTERATION_STATUS_COLORS[$status] ?? '#64748B';
    return '<span style="color: ' . htmlspecialchars($color) . '; font-weight: 700;">' . htmlspecialchars($label) . '</span>';
}

/**
 * Logs an event into order_status_history
 */
function logOrderStatusChange(PDO $pdo, int $orderId, string $newStatus, ?string $oldStatus, string $actionTitle, ?string $notes = null, ?int $changedBy = null): bool {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO order_status_history (order_id, old_status, new_status, action_title, notes, changed_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$orderId, $oldStatus, $newStatus, $actionTitle, $notes, $changedBy]);
    } catch (PDOException $e) {
        error_log("Order history log error: " . $e->getMessage());
        return false;
    }
}

/**
 * Creates an in-app notification for a given user
 */
if (!function_exists('createNotification')) {
    function createNotification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null, string $type = 'system'): bool {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, link, type, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 0, NOW())
            ");
            return $stmt->execute([$userId, $title, $message, $link, $type]);
        } catch (PDOException $e) {
            error_log("Notification insert error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Counts unread notifications for a user
 */
if (!function_exists('getUnreadNotificationCount')) {
    function getUnreadNotificationCount(PDO $pdo, int $userId): int {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}

/**
 * Dispatches an in-app notification to the counterpart (customer or tailor) of an order
 */
function notifyOrderParty(PDO $pdo, int $orderId, string $targetParty, string $title, string $message, ?string $link = null, string $type = 'order'): bool {
    try {
        $stmt = $pdo->prepare("
            SELECT o.id, o.order_number, c.user_id AS customer_user_id, t.user_id AS tailor_user_id
            FROM orders o
            JOIN customers c ON o.customer_id = c.id
            JOIN tailors t ON o.tailor_id = t.id
            WHERE o.id = ?
            LIMIT 1
        ");
        $stmt->execute([$orderId]);
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) {
            return false;
        }

        $targetUserId = ($targetParty === 'customer') ? (int)$ord['customer_user_id'] : (int)$ord['tailor_user_id'];
        if ($targetUserId <= 0) {
            return false;
        }

        return createNotification($pdo, $targetUserId, $title, $message, $link, $type);
    } catch (PDOException $e) {
        error_log("notifyOrderParty error: " . $e->getMessage());
        return false;
    }
}
