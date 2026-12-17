<?php
/**
 * AROVA — Customer Portal: Appointments List
 * Use Case: UC-1.5
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'appointments';
$pageTitle = 'مواعيد الجلسات والتجربة';
$pageSubtitle = 'مواعيد جلسات أخذ القياسات، المعاينة، وتجربة الفستان بالخياط';
$breadcrumbs = [
    ['title' => 'المواعيد', 'url' => '']
];

$pageActions = '
    <a href="book-appointment.php" class="btn-icon-only btn-primary" title="حجز موعد جديد">
        <i class="fas fa-calendar-plus"></i>
    </a>
';

// Handle Delete Appointment Cascade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_appointment_id'])) {
    $delId = (int)$_POST['delete_appointment_id'];
    $chk = $db->prepare("SELECT id, slot_id FROM appointments WHERE id = ? AND customer_id = ?");
    $chk->execute([$delId, $customerId]);
    $app = $chk->fetch(PDO::FETCH_ASSOC);
    if ($app) {
        $db->beginTransaction();
        if (!empty($app['slot_id'])) {
            $db->prepare("UPDATE appointment_slots SET is_booked = 0 WHERE id = ?")->execute([$app['slot_id']]);
        }
        $db->prepare("DELETE FROM appointments WHERE id = ?")->execute([$delId]);
        $db->commit();
        $_SESSION['flash_success'] = 'تم حذف سجل الموعد بنجاح.';
        header("Location: appointments.php");
        exit;
    }
}

// Handle Cancel Appointment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_appointment_id'])) {
    $cancelId = (int)$_POST['cancel_appointment_id'];
    $reason = trim($_POST['cancel_reason'] ?? 'إلغاء من قبل العميلة');

    $chk = $db->prepare("SELECT a.*, o.order_number, t.user_id AS tailor_user_id FROM appointments a JOIN orders o ON a.order_id = o.id JOIN tailors t ON a.tailor_id = t.id WHERE a.id = ? AND a.customer_id = ? AND a.status IN ('pending', 'confirmed')");
    $chk->execute([$cancelId, $customerId]);
    $appToCancel = $chk->fetch(PDO::FETCH_ASSOC);

    if ($appToCancel) {
        $db->beginTransaction();
        $db->prepare("UPDATE appointments SET status = 'cancelled', cancellation_reason = ? WHERE id = ?")->execute([$reason, $cancelId]);
        if (!empty($appToCancel['slot_id'])) {
            $db->prepare("UPDATE appointment_slots SET is_booked = 0 WHERE id = ?")->execute([$appToCancel['slot_id']]);
        }
        logOrderStatusHistory(
            $db,
            $appToCancel['order_id'],
            null,
            'appointment_cancelled',
            'إلغاء موعد الزيارة',
            "تم إلغاء الموعد: " . $reason,
            $currentUser['id']
        );
        createNotification(
            $db,
            (int)$appToCancel['tailor_user_id'],
            'تم إلغاء موعد جلسة',
            "ألغت العميلة {$currentUser['full_name']} موعد الزيارة للطلب {$appToCancel['order_number']}.",
            "modules/tailor/order-details.php?id={$appToCancel['order_id']}",
            'appointment'
        );
        $db->commit();
        $_SESSION['flash_success'] = 'تم إلغاء الموعد بنجاح.';
        header("Location: appointments.php");
        exit;
    }
}

// Fetch all customer appointments
$stmt = $db->prepare("
    SELECT a.*, o.order_number, o.item_type,
           t.shop_name AS tailor_name, t.city AS tailor_city, t.address AS tailor_address
    FROM appointments a
    JOIN orders o ON a.order_id = o.id
    JOIN tailors t ON a.tailor_id = t.id
    WHERE a.customer_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$customerId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if customer has any order needing appointment
$ordersNeedingApp = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, t.shop_name AS tailor_name
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.customer_id = ? AND o.status IN ('accepted', 'awaiting_appointment')
      AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.order_id = o.id AND a.status IN ('pending', 'confirmed'))
");
$ordersNeedingApp->execute([$customerId]);
$pendingOrders = $ordersNeedingApp->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Orders Needing Appointments Banner -->
<?php if (!empty($pendingOrders)): ?>
    <?php foreach ($pendingOrders as $po): ?>
        <div class="action-alert" style="background: #EFF6FF; border-color: #BFDBFE;">
            <div class="action-alert-content">
                <i class="fas fa-calendar-plus" style="color: #2563EB;"></i>
                <div>
                    <strong>موعد زيارة مطلوب:</strong>
                    تم قبول طلبكِ <strong><?= htmlspecialchars($po['order_number']) ?></strong> (<?= htmlspecialchars($po['item_type']) ?>) من قبل الخياط <strong><?= htmlspecialchars($po['tailor_name']) ?></strong>.
                </div>
            </div>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/book-appointment.php?order_id=' . $po['id'])) ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-calendar-check"></i> حجز موعد الآن
            </a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-calendar-check" style="color: var(--color-primary);"></i>
            <span>سجل كافة المواعيد والجلسات</span>
        </div>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                        <th style="padding: 0.75rem 1rem;">الطلب</th>
                        <th style="padding: 0.75rem 1rem;">الخياط والخياط</th>
                        <th style="padding: 0.75rem 1rem;">تاريخ ووقت الجلسة</th>
                        <th style="padding: 0.75rem 1rem;">العنوان والموقع</th>
                        <th style="padding: 0.75rem 1rem;">حالة الموعد</th>
                        <th style="padding: 0.75rem 1rem; text-align: center;">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="6" style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                                لا توجد أي مواعيد مجدولة حالياً.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                    <a href="order-details.php?id=<?= $a['order_id'] ?>" style="color: var(--color-primary); text-decoration: none;">
                                        <?= htmlspecialchars($a['order_number']) ?>
                                    </a>
                                    <div style="font-size: 0.8rem; color: #64748B; font-weight: normal;"><?= htmlspecialchars($a['item_type']) ?></div>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 600; color: #334155;">
                                    <?= htmlspecialchars($a['tailor_name']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0F172A;">
                                    <?= date('d M Y — h:i A', strtotime($a['appointment_date'])) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #475569;">
                                    <?= htmlspecialchars($a['tailor_city'] . ' - ' . $a['tailor_address']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?= renderAppointmentStatusBadge($a['status']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center; justify-content: center;">
                                        <a href="order-details.php?id=<?= $a['order_id'] ?>" class="btn-icon-only btn-sm" title="تفاصيل الطلب">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <?php if (in_array($a['status'], ['pending', 'confirmed']) && strtotime($a['appointment_date']) > time()): ?>
                                            <form method="POST" action="" onsubmit="return confirm('هل أنتِ متأكدة من إلغاء هذا الموعد؟');" style="display: inline;"> <?= getCsrfField() ?>
                                                <input type="hidden" name="cancel_appointment_id" value="<?= $a['id'] ?>">
                                                <button type="submit" class="btn-icon-only btn-sm btn-warning" title="إلغاء الموعد">
                                                    <i class="fas fa-calendar-xmark"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="" onsubmit="return confirm('تأكيد حذف سجل هذا الموعد نهائياً؟');" style="display: inline;"> <?= getCsrfField() ?>
                                            <input type="hidden" name="delete_appointment_id" value="<?= $a['id'] ?>">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف نهائي للموعد">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

