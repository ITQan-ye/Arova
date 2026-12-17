<?php
/**
 * AROVA — Customer Portal: Book Appointment
 * Use Case: UC-1.5
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($orderId <= 0) {
    header("Location: appointments.php");
    exit;
}

// Fetch Order & Tailor
$orderStmt = $db->prepare("
    SELECT o.*, t.shop_name AS tailor_name, t.city AS tailor_city, t.address AS tailor_address, t.user_id AS tailor_user_id
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.id = ? AND o.customer_id = ?
");
$orderStmt->execute([$orderId, $customerId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو لا يتبع لحسابكِ.';
    header("Location: appointments.php");
    exit;
}

// Fetch Predefined Slots from Tailor (if any)
$slotsStmt = $db->prepare("
    SELECT * FROM appointment_slots
    WHERE tailor_id = ? AND slot_date >= CURDATE() AND is_booked = 0
    ORDER BY slot_date ASC, start_time ASC
");
$slotsStmt->execute([$order['tailor_id']]);
$availableSlots = $slotsStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slotId = !empty($_POST['slot_id']) ? (int)$_POST['slot_id'] : null;
    $customDate = trim($_POST['custom_date'] ?? '');
    $customTime = trim($_POST['custom_time'] ?? '');

    $appointmentDatetime = null;

    if ($slotId) {
        $sChk = $db->prepare("SELECT * FROM appointment_slots WHERE id = ? AND tailor_id = ? AND is_booked = 0 FOR UPDATE");
        $sChk->execute([$slotId, $order['tailor_id']]);
        $slotRow = $sChk->fetch(PDO::FETCH_ASSOC);
        if ($slotRow) {
            $appointmentDatetime = $slotRow['slot_date'] . ' ' . $slotRow['start_time'];
        } else {
            $errors[] = 'الموعد المختار لم يعد متاحاً، يرجى اختيار موعد آخر.';
        }
    } elseif (!empty($customDate) && !empty($customTime)) {
        $appointmentDatetime = $customDate . ' ' . $customTime . ':00';
        if (strtotime($appointmentDatetime) < time()) {
            $errors[] = 'تاريخ ووقت الموعد يجب أن يكون في المستقبل.';
        }
    } else {
        $errors[] = 'يرجى تحديد وقت وتاريخ الموعد إما بالاختيار من القائمة أو تحديد موعد مخصص.';
    }

    if (empty($errors) && $appointmentDatetime) {
        try {
            $db->beginTransaction();

            if ($slotId) {
                $db->prepare("UPDATE appointment_slots SET is_booked = 1 WHERE id = ?")->execute([$slotId]);
            }

            $insApp = $db->prepare("
                INSERT INTO appointments (order_id, slot_id, customer_id, tailor_id, appointment_date, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'confirmed', NOW())
            ");
            $insApp->execute([$orderId, $slotId, $customerId, $order['tailor_id'], $appointmentDatetime]);
            $appId = (int)$db->lastInsertId();

            $db->prepare("UPDATE orders SET status = 'appointment_confirmed', updated_at = NOW() WHERE id = ?")->execute([$orderId]);

            logOrderStatusHistory(
                $db,
                $orderId,
                $order['status'],
                'appointment_confirmed',
                'تأكيد حجز موعد الزيارة',
                "تم حجز وتأكيد موعد الزيارة بتاريخ: {$appointmentDatetime}",
                $currentUser['id']
            );

            if (!empty($order['tailor_user_id'])) {
                createNotification(
                    $db,
                    $order['tailor_user_id'],
                    'تم تأكيد موعد زيارة جديد',
                    "قامت العميلة {$currentUser['full_name']} بتأكيد موعد زيارة للخياط بتاريخ {$appointmentDatetime} للطلب {$order['order_number']}.",
                    "modules/tailor/appointments.php",
                    'appointment'
                );
            }

            $db->commit();
            $_SESSION['flash_success'] = "تم تأكيد حجز موعد الزيارة بنجاح بتاريخ: " . date('d M Y - h:i A', strtotime($appointmentDatetime));
            header("Location: " . getBaseUrl("modules/customer/order-details.php?id={$orderId}"));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$activeMenu = 'appointments';
$pageTitle = 'حجز موعد الزيارة وأخذ المقاسات';
$breadcrumbs = [
    ['title' => 'المواعيد', 'url' => 'appointments.php'],
    ['title' => 'حجز موعد', 'url' => '']
];

$pageActions = '
    <button type="submit" form="bookAppointmentForm" class="btn-icon-only btn-primary" title="تأكيد حجز الموعد">
        <i class="fas fa-check"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن حجز الموعد؟" title="تراجع">
        <i class="fas fa-arrow-rotate-left"></i>
    </button>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1rem;">
        <ul style="margin: 0; padding-right: 1.25rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- 2-Column Split Layout for Booking Appointment -->
<div class="two-col-layout">

    <!-- Right Column: Appointment Time Selector (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-calendar-check" style="color: var(--color-primary);"></i>
                    <span>اختيار تاريخ وتوقيت الزيارة للخياط</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <form method="POST" action="" id="bookAppointmentForm"> <?= getCsrfField() ?>
                    <?php if (!empty($availableSlots)): ?>
                        <div style="margin-bottom: 1.25rem;">
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; display: block; margin-bottom: 0.65rem;">
                                المواعيد المتاحة لدى الخياط (اختاري الموعد الأنسب):
                            </label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.65rem;">
                                <?php foreach ($availableSlots as $idx => $slot): ?>
                                    <label style="display: flex; align-items: center; gap: 0.65rem; background: #FFFFFF; border: 1px solid #CBD5E1; padding: 0.75rem; border-radius: 5px; cursor: pointer;">
                                        <input type="radio" name="slot_id" value="<?= $slot['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                        <div>
                                            <div style="font-weight: 700; color: #0F172A; font-size: 12.5px;"><?= date('d M Y', strtotime($slot['slot_date'])) ?></div>
                                            <small style="color: #64748B; font-size: 11px;"><?= date('h:i A', strtotime($slot['start_time'])) ?> - <?= date('h:i A', strtotime($slot['end_time'])) ?></small>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="margin-bottom: 1.25rem;">
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; display: block; margin-bottom: 0.65rem;">
                                حددي التاريخ والوقت المناسب لزيارتكِ للخياط:
                            </label>
                            <div class="form-grid-2">
                                <div>
                                    <label style="font-size: 0.78rem; color: #475569; display: block; margin-bottom: 0.25rem;">تاريخ الزيارة:</label>
                                    <input type="date" name="custom_date" min="<?= date('Y-m-d') ?>" required class="form-control" style="width: 100%;">
                                </div>
                                <div>
                                    <label style="font-size: 0.78rem; color: #475569; display: block; margin-bottom: 0.25rem;">الوقت المفضل:</label>
                                    <input type="time" name="custom_time" required class="form-control" style="width: 100%;">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="order-details.php?id=<?= $orderId ?>" class="btn btn-outline-secondary">إلغاء والعودة</a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.75rem;">
                            <i class="fas fa-check-circle"></i> تأكيد حجز الموعد
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Tailor Profile & Visit Tips (1fr) -->
    <div class="two-col-side">
        <!-- Tailor Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-store" style="color: var(--color-primary);"></i>
                    <span>بيانات الخياط والطلب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">الخياط والخياط:</div>
                    <div style="font-weight: 700; color: #1E293B; font-size: 13px;"><?= htmlspecialchars($order['tailor_name']) ?></div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">المدينة والعنوان:</div>
                    <div style="color: #1E293B;"><?= htmlspecialchars($order['tailor_city']) ?> — <?= htmlspecialchars($order['tailor_address'] ?: 'العنوان مسجل بالملف') ?></div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">الطلب:</div>
                    <div style="font-weight: 700; color: #2563EB;">طلب رقم <?= htmlspecialchars($order['order_number']) ?> (<?= htmlspecialchars($order['item_type']) ?>)</div>
                </div>
            </div>
        </div>

        <!-- Visit Guidelines -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-lightbulb" style="color: #D97706;"></i>
                    <span>نصائح لجلسة قياس مثالية</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #475569; display: flex; flex-direction: column; gap: 0.65rem;">
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>ارتدي الملابس الداخلية المناسبة أو المشد المزمع ارتداؤه مع الفستان.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>أحضري الحذاء ذو الكعب المراد لبسه لضبط طول الذيل والقصة.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>في حال كان القماش لديكِ، أحضريه معكِ لمعاينته مع الخياط.</div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
