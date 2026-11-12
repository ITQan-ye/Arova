<?php
/**
 * AROVA — Customer Module Helper Functions & Business Logic
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Returns the customer ID from the customers table for a given user_id
 */
function getCurrentCustomerId(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $cid = $stmt->fetchColumn();

    if ($cid) {
        return (int)$cid;
    }

    // If record doesn't exist yet, initialize it
    $ins = $pdo->prepare("INSERT INTO customers (user_id, created_at) VALUES (?, NOW())");
    $ins->execute([$userId]);
    return (int)$pdo->lastInsertId();
}

/**
 * Order status human-readable labels in Arabic
 */
const ORDER_STATUS_LABELS_AR = [
    'draft'                      => 'مسودة',
    'pending_tailor_review'      => 'قيد المراجعة',
    'rejected'                   => 'تم الاعتذار ',
    'accepted'                   => 'تم القبول مبدئياً',
    'awaiting_appointment'       => 'بانتظار حجز الزيارة',
    'appointment_confirmed'      => 'الموعد مؤكد',
    'visit_completed'            => 'تمت الزيارة ',
    'awaiting_customer_approval' => 'بانتظار الاعتماد',
    'revision_requested'         => 'تم طلب تعديل ',
    'approved'                   => 'جاهز للتنفيذ',
    'awaiting_fabric'            => 'بانتظار القماش',
    'ready_to_start'             => 'جاهز لبدء القص ',
    'in_progress'                => 'قيد التنفيذ ',
    'ready_for_fitting'          => 'جاهز للتجربة',
    'alteration_requested'       => 'قيد التعديل',
    'ready_for_delivery'         => 'جاهز للتسليم',
    'completed'                  => 'مكتمل',
    'cancelled'                  => 'ملغي'
];

/**
 * Badge CSS classes for order statuses
 */
const ORDER_STATUS_BADGE_CLASSES = [
    'draft'                      => 'text-neutral',
    'pending_tailor_review'      => 'text-warning',
    'rejected'                   => 'text-danger',
    'accepted'                   => 'text-info',
    'awaiting_appointment'       => 'text-warning',
    'appointment_confirmed'      => 'text-info',
    'visit_completed'            => 'text-info',
    'awaiting_customer_approval' => 'text-warning',
    'revision_requested'         => 'text-danger',
    'approved'                   => 'text-success',
    'awaiting_fabric'            => 'text-warning',
    'ready_to_start'             => 'text-info',
    'in_progress'                => 'text-info',
    'ready_for_fitting'          => 'text-warning',
    'alteration_requested'       => 'text-warning',
    'ready_for_delivery'         => 'text-success',
    'completed'                  => 'text-success',
    'cancelled'                  => 'text-neutral'
];

/**
 * Renders an order status badge
 */
function renderOrderStatusBadge(string $status): string {
    $label = ORDER_STATUS_LABELS_AR[$status] ?? $status;
    $class = ORDER_STATUS_BADGE_CLASSES[$status] ?? 'badge-neutral';
    return '<span class="' . htmlspecialchars($class) . '">' . htmlspecialchars($label) . '</span>';
}

/**
 * Execution stages labels in Arabic
 */
const EXECUTION_STAGE_LABELS_AR = [
    'none'            => 'لم تبدأ بعد',
    'cutting'         => 'مرحلة القص وتجهيز القماش',
    'sewing'          => 'مرحلة الخياطة والتجميع',
    'fitting'         => 'مرحلة التجربة والمعاينة',
    'final_finishing' => 'مرحلة الكي والتشطيب النهائي'
];

function renderExecutionStageLabel(?string $stage): string {
    return EXECUTION_STAGE_LABELS_AR[$stage] ?? 'غير محدد';
}

/**
 * Fabric order status labels in Arabic
 */
const FABRIC_ORDER_STATUS_LABELS_AR = [
    'not_selected'          => 'لم يتم الاختيار',
    'awaiting_shop_review'  => 'بانتظار مراجعة المتجر',
    'awaiting_payment'      => 'بانتظار تسجيل الدفع',
    'paid'                  => 'تم سداد قيمة القماش',
    'preparing'             => 'قيد التجهيز والقص بالمتجر',
    'ready'                 => 'جاهز للإرسال',
    'sent_to_tailor'        => 'تم إرساله إلى خياط الخياط',
    'received_by_tailor'    => 'استلمه الخياط بنجاح',
    'cancelled'             => 'ملغي'
];

function renderFabricStatusBadge(string $status): string {
    $label = FABRIC_ORDER_STATUS_LABELS_AR[$status] ?? $status;
    $class = 'badge-neutral';
    if (in_array($status, ['paid', 'received_by_tailor'])) $class = 'badge-success';
    elseif (in_array($status, ['awaiting_shop_review', 'awaiting_payment', 'preparing', 'sent_to_tailor'])) $class = 'badge-warning';
    elseif ($status === 'cancelled') $class = 'badge-danger';
    return '<span class="badge ' . htmlspecialchars($class) . '">' . htmlspecialchars($label) . '</span>';
}

/**
 * Appointment status badge
 */
if (!function_exists('renderAppointmentStatusBadge')) {
    function renderAppointmentStatusBadge(string $status): string {
        $labels = [
            'pending'   => ['label' => 'قيد الانتظار', 'class' => 'badge-warning'],
            'confirmed' => ['label' => 'مؤكد', 'class' => 'badge-success'],
            'completed' => ['label' => 'مكتمل', 'class' => 'badge-info'],
            'cancelled' => ['label' => 'ملغي', 'class' => 'badge-danger'],
        ];
        $item = $labels[$status] ?? ['label' => $status, 'class' => 'badge-neutral'];
        return '<span class="badge ' . htmlspecialchars($item['class']) . '">' . htmlspecialchars($item['label']) . '</span>';
    }
}

/**
 * Counts unread notifications for a user
 */
function getCustomerUnreadNotificationCount(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Adds an in-app notification
 */
if (!function_exists('createNotification')) {
    function createNotification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null, string $type = 'system'): bool {
        try {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link, type, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
            return $stmt->execute([$userId, $title, $message, $link, $type]);
        } catch (PDOException $e) {
            error_log("Notification insert error: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('notifyOrderParty')) {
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
}

/**
 * Records an order status history entry
 */
function logOrderStatusHistory(PDO $pdo, int $orderId, ?string $oldStatus, string $newStatus, string $actionTitle, ?string $notes, int $changedBy): bool {
    $stmt = $pdo->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, action_title, notes, changed_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    return $stmt->execute([$orderId, $oldStatus, $newStatus, $actionTitle, $notes, $changedBy]);
}

/**
 * Generates unique sequence-based order number
 */
function generateOrderNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->query("SELECT MAX(id) FROM orders");
    $maxId = (int)$stmt->fetchColumn();
    $next = $maxId + 1;
    return sprintf("AVR-%s-%04d", $year, $next);
}

/**
 * Generates unique sequence-based complaint number
 */
function generateComplaintNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->query("SELECT MAX(id) FROM complaints");
    $maxId = (int)$stmt->fetchColumn();
    $next = $maxId + 1;
    return sprintf("CMP-%s-%04d", $year, $next);
}

