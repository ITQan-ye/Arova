<?php
/**
 * AROVA — Tailor Portal: Atelier Schedule & Appointment Slots
 * Use Case: UC-APP-01
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Slot Generation (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'generate_slots') {
        $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
        $daysCount = (int)($_POST['days_count'] ?? 14);
        $workStart = trim($_POST['work_start'] ?? '10:00');
        $workEnd = trim($_POST['work_end'] ?? '20:00');
        $slotDuration = (int)($_POST['slot_duration'] ?? 60); // minutes

        $ins = $db->prepare("
            INSERT IGNORE INTO appointment_slots (tailor_id, slot_date, start_time, end_time, is_booked, created_at)
            VALUES (?, ?, ?, ?, 0, NOW())
        ");

        $slotsGenerated = 0;
        for ($i = 0; $i < $daysCount; $i++) {
            $curDate = date('Y-m-d', strtotime("{$startDate} +{$i} days"));
            $dayOfWeek = date('w', strtotime($curDate)); // 5 is Friday
            if ($dayOfWeek == 5 && isset($_POST['skip_friday'])) {
                continue; // Skip Friday
            }

            $currentSlotTime = strtotime("{$curDate} {$workStart}");
            $endTime = strtotime("{$curDate} {$workEnd}");

            while ($currentSlotTime + ($slotDuration * 60) <= $endTime) {
                $sTime = date('H:i:s', $currentSlotTime);
                $eTime = date('H:i:s', $currentSlotTime + ($slotDuration * 60));

                // Check if already exists
                $chk = $db->prepare("SELECT id FROM appointment_slots WHERE tailor_id = ? AND slot_date = ? AND start_time = ?");
                $chk->execute([$tailorId, $curDate, $sTime]);
                if (!$chk->fetchColumn()) {
                    $ins->execute([$tailorId, $curDate, $sTime, $eTime]);
                    $slotsGenerated++;
                }

                $currentSlotTime += ($slotDuration * 60);
            }
        }

        $_SESSION['flash_success'] = "تم توليد {$slotsGenerated} فترة موعد متاحة للحجز بنجاح!";
        header("Location: schedule-settings.php");
        exit;
    } elseif ($action === 'delete_slot') {
        $slotId = (int)($_POST['slot_id'] ?? 0);
        $del = $db->prepare("DELETE FROM appointment_slots WHERE id = ? AND tailor_id = ? AND is_booked = 0");
        $del->execute([$slotId, $tailorId]);
        $_SESSION['flash_success'] = 'تم حذف الفترة المحددة.';
        header("Location: schedule-settings.php");
        exit;
    }
}

// Fetch upcoming available slots
$slotsStmt = $db->prepare("
    SELECT * FROM appointment_slots 
    WHERE tailor_id = ? AND slot_date >= CURDATE()
    ORDER BY slot_date ASC, start_time ASC
    LIMIT 50
");
$slotsStmt->execute([$tailorId]);
$slots = $slotsStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'schedule-settings';
$pageTitle = 'إعداد أوقات الاستقبال والمواعيد المتاحة';
$pageSubtitle = 'تنظيم ساعات العمل بالخياط وتوليد الفترات الزمنية المتاحة لحجز العميلات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المواعيد', 'url' => 'appointments.php'],
    ['title' => 'إعداد الجدول', 'url' => '']
];

$pageActions = '
    <button type="submit" form="genSlotsForm" class="btn-icon-only btn-success" title="توليد وتحديث الفترات"><i class="fas fa-calendar-plus"></i></button>
    <a href="appointments.php" class="btn-icon-only" title="جدول المواعيد"><i class="fas fa-calendar-check"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Slot Generator -->
    <div class="two-col-main">
        
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-calendar-plus" style="color: var(--color-primary);"></i>
                    <span>توليد وتحديث فترات المواعيد المتاحة للحجز</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <form method="POST" action="" id="genSlotsForm"> <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="generate_slots">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">بدءاً من تاريخ:</label>
                            <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">تغطية عدد الأيام:</label>
                            <select name="days_count" class="form-control">
                                <option value="7">أسبوع واحد (7 أيام)</option>
                                <option value="14" selected>أسبوعين (14 يوماً)</option>
                                <option value="30">شهر كامل (30 يوماً)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">بداية ساعات العمل:</label>
                            <input type="time" name="work_start" class="form-control" value="10:00" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">نهاية ساعات العمل:</label>
                            <input type="time" name="work_end" class="form-control" value="20:00" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">مدة الجلسة:</label>
                            <select name="slot_duration" class="form-control">
                                <option value="30">30 دقيقة</option>
                                <option value="45">45 دقيقة</option>
                                <option value="60" selected>60 دقيقة (ساعة)</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #334155; cursor: pointer;">
                            <input type="checkbox" name="skip_friday" value="1" checked>
                            <span>استثناء يوم الجمعة من جدول المواعيد (عطلة الخياط)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" style="font-size: 0.88rem; padding: 0.6rem 1.5rem; font-weight: 700;">
                        <i class="fas fa-arrows-rotate"></i> إنشاء وتحديث الفترات الزمنية
                    </button>
                </form>
            </div>
        </div>

        <!-- Current Available Slots Table -->
        <div class="detail-panel">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-list-ol" style="color: var(--color-primary);"></i>
                    <span>الفترات المتاحة القادمة بالخياط (إجمالي <?= count($slots) ?> فترة)</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 0;">
                <?php if (empty($slots)): ?>
                    <div style="text-align: center; padding: 2.5rem 1rem; color: #94A3B8;">
                        <i class="fas fa-calendar-xmark" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0; font-size: 0.85rem;">لا توجد فترات مجدولة حالياً. استخدمي النموذج أعلاه لتوليد فترات الاستقبال.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table-excel">
                            <thead>
                                <tr>
                                    <th>التاريخ</th>
                                    <th>اليوم</th>
                                    <th>الوقت</th>
                                    <th>الحالة</th>
                                    <th style="text-align: center;">حذف</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($slots)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: #94A3B8; padding: 2rem;">
                                            لا توجد فترات استقبال مسجلة بعد. استخدمي النموذج لإضافة فترات عملكِ.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($slots as $s): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($s['slot_date']) ?></strong></td>
                                            <td>
                                                <?php
                                                $daysAr = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                                                echo $daysAr[date('w', strtotime($s['slot_date']))] ?? '';
                                                ?>
                                            </td>
                                            <td>
                                                <?= date('h:i A', strtotime($s['start_time'])) ?> — <?= date('h:i A', strtotime($s['end_time'])) ?>
                                            </td>
                                            <td>
                                                <?php if ($s['is_booked']): ?>
                                                    <span style="color: #0284C7; font-weight: 700;">محجوزة</span>
                                                <?php else: ?>
                                                    <span style="color: #059669; font-weight: 700;">متاحة للحجز</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center;">
                                                <?php if (!$s['is_booked']): ?>
                                                    <form method="POST" action="" onsubmit="return confirm('هل تريدين حذف هذه الفترة المتاحة؟');"> <?= getCsrfField() ?>
                                                        <input type="hidden" name="action" value="delete_slot">
                                                        <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
                                                        <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف الفترة المتاحة">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="font-size: 0.75rem; color: #94A3B8;">مرتبطة بموعد</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Info Sidebar -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: var(--color-primary);"></i>
                    <span>إرشادات الجدولة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.84rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0 0 0.75rem 0;">
                    تتيح الفترات الزمنية المتاحة للعميلات اختيار الموعد المناسب لهن مباشرة من واجهة <strong>حجز موعد زيارة</strong> دون أي تضارب مع عميلات أخريات.
                </p>
                <p style="margin: 0 0 0.75rem 0;">
                    عند حجز العميلة لأي فترة متاحة، يتم تحويلها تلقائياً إلى <strong>محجوزة</strong> ولا يمكن لأي عميلة أخرى اختيارها.
                </p>
                <div style="border-top: 1px dashed #E2E8F0; padding-top: 0.75rem; margin-top: 0.75rem;">
                    <a href="appointments.php" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.82rem;">
                        <i class="fas fa-calendar-check"></i> العودة لجدول المواعيد
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
