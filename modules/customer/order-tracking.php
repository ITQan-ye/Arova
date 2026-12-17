<?php
/**
 * AROVA — Customer Portal: Order Tracking & Timeline
 * Use Case: UC-1.7
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'order-tracking';
$pageTitle = 'متابعة مراحل الطلب';
$pageSubtitle = 'تتبع مسار الخياطة خطوة بخطوة من أخذ المقاسات حتى التسليم النهائي';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'متابعة الطلب', 'url' => '']
];

$selectedOrderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch all active or recent orders of this customer for selection
$ordersListStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, t.shop_name AS tailor_name
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC
");
$ordersListStmt->execute([$customerId]);
$customerOrders = $ordersListStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$selectedOrderId && !empty($customerOrders)) {
    $selectedOrderId = (int)$customerOrders[0]['id'];
}

$currentOrder = null;
$historyList = [];

if ($selectedOrderId > 0) {
    $orderStmt = $db->prepare("
        SELECT o.*, t.shop_name AS tailor_name, t.city AS tailor_city, t.id AS tailor_id, d.title AS design_title
        FROM orders o
        LEFT JOIN tailors t ON o.tailor_id = t.id
        LEFT JOIN designs d ON o.design_id = d.id
        WHERE o.id = ? AND o.customer_id = ?
    ");
    $orderStmt->execute([$selectedOrderId, $customerId]);
    $currentOrder = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if ($currentOrder) {
        $histStmt = $db->prepare("
            SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
            FROM order_status_history h
            LEFT JOIN users u ON h.changed_by = u.id
            WHERE h.order_id = ?
            ORDER BY h.created_at ASC
        ");
        $histStmt->execute([$selectedOrderId]);
        $historyList = $histStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Compute Stepper Active Level (1 to 8)
function getTrackingStepIndex(string $status, ?string $executionStage): int {
    switch ($status) {
        case 'pending_tailor_review': return 1;
        case 'accepted':
        case 'awaiting_appointment':
        case 'appointment_confirmed': return 2;
        case 'visit_completed': return 3;
        case 'awaiting_customer_approval':
        case 'revision_requested': return 4;
        case 'approved':
        case 'awaiting_fabric': return 5;
        case 'ready_to_start':
        case 'in_progress':
            if ($executionStage === 'fitting') return 7;
            return 6;
        case 'ready_for_fitting':
        case 'alteration_requested': return 7;
        case 'ready_for_delivery': return 8;
        case 'completed': return 9;
        default: return 1;
    }
}

$stepIndex = $currentOrder ? getTrackingStepIndex($currentOrder['status'], $currentOrder['execution_stage']) : 1;

if ($currentOrder) {
    $pageActions = '';
    if (in_array($currentOrder['status'], ['rejected', 'cancelled'], true)) {
        $pageActions .= '<a href="create-order.php?reorder_id=' . $currentOrder['id'] . '" class="btn-icon-only btn-primary" title="إعادة الطلب واختيار خياط آخر"><i class="fas fa-rotate-right"></i></a>';
    }
    $pageActions .= '<a href="order-details.php?id=' . $currentOrder['id'] . '" class="btn-icon-only" title="عرض تفاصيل الطلب"><i class="fas fa-file-invoice"></i></a>';
    $pageActions .= '<a href="create-complaint.php?order_id=' . $currentOrder['id'] . '" class="btn-icon-only" title="تقديم شكوى أو ملاحظة"><i class="fas fa-headset"></i></a>';
}

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (empty($customerOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-route" style="font-size: 2.75rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h4 style="font-size: 1.1rem; font-weight: 700; color: #1E293B; margin-bottom: 0.5rem;">لا توجد طلبات مسجلة لمتابعتها</h4>
            <p style="margin: 0 0 1.25rem 0; font-size: 0.88rem;">يمكنكِ تقديم طلب تفصيل جديد الآن والبدء في تتبع مراحله مباشرة.</p>
            <a href="create-order.php" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.5rem 1.25rem;">
                <i class="fas fa-plus"></i> تقديم طلب تفصيل
            </a>
        </div>
    </div>
<?php else: ?>

    <div class="two-col-layout">
        
        <!-- Right Column: Main Tracking Content -->
        <div class="two-col-main">

            <!-- Order Selector Card -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-body" style="padding: 0.85rem 1rem;">
                    <form method="GET" action="" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <label style="font-weight: 700; color: #1E293B; font-size: 0.85rem; white-space: nowrap;">
                            <i class="fas fa-list-check" style="color: var(--color-primary);"></i> اختيار الطلب:
                        </label>
                        <select name="id" onchange="this.form.submit();" class="form-control searchable-select" style="flex: 1; min-width: 240px; font-size: 0.85rem; padding: 0.45rem 0.75rem;">
                            <?php foreach ($customerOrders as $co): ?>
                                <option value="<?= $co['id'] ?>" <?= $selectedOrderId == $co['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($co['order_number']) ?> — <?= htmlspecialchars($co['item_type']) ?> (<?= htmlspecialchars($co['tailor_name'] ?: 'خياط غير محدد') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <noscript>
                            <button type="submit" class="btn btn-secondary btn-sm">عرض</button>
                        </noscript>
                    </form>
                </div>
            </div>

            <?php if ($currentOrder): ?>
                <!-- Visual Stepper Progress Bar (or Rejected / Cancelled Banner) -->
                <div style="background: #FFFFFF; border: 1px solid <?= ($currentOrder['status'] === 'rejected') ? '#FECACA' : '#E2E8F0' ?>; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.25rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem;">
                        <div>
                            <span style="font-size: 0.82rem; color: #64748B;">مسار الإنجاز للطلب:</span>
                            <span style="font-size: 1.15rem; font-weight: 800; color: #1E293B; margin-right: 0.35rem;"><?= htmlspecialchars($currentOrder['order_number']) ?></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <?php if ($currentOrder['status'] === 'rejected'): ?>
                                <span class="badge badge-danger" style="font-size: 0.75rem;"><i class="fas fa-ban"></i> الطلب مرفوض</span>
                            <?php elseif ($currentOrder['status'] === 'cancelled'): ?>
                                <span class="badge badge-neutral" style="font-size: 0.75rem;">طلب ملغي</span>
                                <a href="create-order.php?reorder_id=<?= $currentOrder['id'] ?>" class="btn btn-primary btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.85rem; font-weight: 700;">
                                    <i class="fas fa-rotate-right"></i> إعادة الطلب
                                </a>
                            <?php else: ?>
                                <span class="badge badge-info" style="font-size: 0.75rem;"><?= renderExecutionStageLabel($currentOrder['execution_stage']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($currentOrder['status'] === 'rejected'): ?>
                        <div style="background: #FEF2F2; border: 2px solid #FECACA; border-radius: 8px; padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                            <div style="display: flex; align-items: flex-start; gap: 1rem; flex: 1; min-width: 240px;">
                                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                                    <i class="fas fa-circle-xmark"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 800; color: #991B1B;">
                                        تم رفض هذا الطلب والاعتذار عنه من قِبل الخياط (<?= htmlspecialchars($currentOrder['tailor_name'] ?: 'الخياط') ?>)
                                    </h4>
                                    <p style="margin: 0 0 0.5rem; font-size: 0.88rem; color: #7F1D1D; line-height: 1.6;">
                                        <strong>سبب الرفض:</strong> <?= htmlspecialchars($currentOrder['rejection_reason'] ?: 'لم يُذكر سبب محدد') ?>
                                    </p>
                                    <small style="color: #991B1B;">توقفت مراحل التنفيذ لهذا الطلب. يمكنكِ إعادة تقديم نفس الطلب بنقرة واحدة واختيار خياط آخر من المنصة.</small>
                                </div>
                            </div>
                            <a href="create-order.php?reorder_id=<?= $currentOrder['id'] ?>" class="btn btn-primary" style="background: #DC2626; border-color: #DC2626; font-weight: 700; padding: 0.65rem 1.35rem;">
                                <i class="fas fa-rotate-right"></i> إعادة الطلب واختيار خياط آخر
                            </a>
                        </div>
                    <?php elseif ($currentOrder['status'] === 'cancelled'): ?>
                        <div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <h4 style="margin: 0 0 0.25rem; font-size: 1rem; font-weight: 700; color: #334155;">هذا الطلب ملغي</h4>
                                <p style="margin: 0; font-size: 0.86rem; color: #64748B;">تم إغلاق هذا الطلب وإلغاؤه. يمكنكِ إنشاء طلب جديد بنفس المواصفات إذا رغبتِ.</p>
                            </div>
                            <a href="create-order.php?reorder_id=<?= $currentOrder['id'] ?>" class="btn btn-primary" style="font-weight: 700;">
                                <i class="fas fa-rotate-right"></i> إعادة تقديم الطلب
                            </a>
                        </div>
                    <?php else: ?>

                    <ol class="order-stepper">
                        <li class="order-step <?= $stepIndex > 1 ? 'completed' : ($stepIndex == 1 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 1 ? 'fa-check' : 'fa-file-lines' ?>"></i></div>
                            <div class="step-label">1. تقديم الطلب</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 2 ? 'completed' : ($stepIndex == 2 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 2 ? 'fa-check' : 'fa-handshake' ?>"></i></div>
                            <div class="step-label">2. قبول الخياط</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 3 ? 'completed' : ($stepIndex == 3 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 3 ? 'fa-check' : 'fa-ruler-combined' ?>"></i></div>
                            <div class="step-label">3. أخذ القياسات</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 4 ? 'completed' : ($stepIndex == 4 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 4 ? 'fa-check' : 'fa-signature' ?>"></i></div>
                            <div class="step-label">4. اعتماد التسعير</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 5 ? 'completed' : ($stepIndex == 5 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 5 ? 'fa-check' : 'fa-scroll' ?>"></i></div>
                            <div class="step-label">5. توفير القماش</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 6 ? 'completed' : ($stepIndex == 6 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 6 ? 'fa-check' : 'fa-scissors' ?>"></i></div>
                            <div class="step-label">6. القص والخياطة</div>
                        </li>
                        <li class="order-step <?= $stepIndex > 7 ? 'completed' : ($stepIndex == 7 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex > 7 ? 'fa-check' : 'fa-vest' ?>"></i></div>
                            <div class="step-label">7. جلسة التجربة</div>
                        </li>
                        <li class="order-step <?= $stepIndex >= 8 ? 'completed' : '' ?>">
                            <div class="step-circle"><i class="fas <?= $stepIndex >= 8 ? 'fa-check' : 'fa-gift' ?>"></i></div>
                            <div class="step-label">8. التسليم النهائي</div>
                        </li>
                    </ol>

                    <!-- Order Current Responsible Party Guidance Banner -->
                    <?php
                    $responsibleParty = 'الخياط';
                    $partyAction = 'مراجعة وتحديث مرحلة التنفيذ';
                    $nextStep = 'متابعة العمل وموافاتكِ بكل جديد أولاً بأول';
                    $alertColor = '#2563EB';
                    $alertBg = '#EFF6FF';
                    $alertBorder = '#BFDBFE';

                    if ($currentOrder['status'] === 'pending_tailor_review') {
                        $responsibleParty = 'الخياط (' . htmlspecialchars($currentOrder['tailor_name'] ?: 'الخياط المختار') . ')';
                        $partyAction = 'مراجعة تفاصيل الموديل والموافقة المبدئية وتحديد موعد الزيارة والتسعير التقديري.';
                        $nextStep = 'عند قبول الخياط للطلب، ستتلقين إشعاراً فورياً للمتابعة وتأكيد القياسات.';
                    } elseif (in_array($currentOrder['status'], ['accepted', 'awaiting_appointment'])) {
                        $responsibleParty = 'العميلة والخياط';
                        $partyAction = 'تنسيق وحجز موعد زيارة لأخذ وتوثيق القياسات الدقيقة.';
                        $nextStep = 'توجهي إلى حجز موعد لتحديد الوقت والتاريخ المناسب لحضوركِ للمشغل.';
                    } elseif ($currentOrder['status'] === 'appointment_confirmed') {
                        $responsibleParty = 'العميلة';
                        $partyAction = 'حضور موعد القياس المحدد مسبقاً لدى الخياط.';
                        $nextStep = 'سيقوم الخياط خلال الزيارة بتوثيق قياساتكِ واعتماد مواصفات القماش والتفصيل.';
                    } elseif ($currentOrder['status'] === 'awaiting_customer_approval') {
                        $responsibleParty = 'العميلة (إجراء مطلوب منكِ)';
                        $partyAction = 'مراجعة واعتماد تفاصيل السعر النهائي وموعد التسليم المحدد من قبل الخياط.';
                        $nextStep = 'يرجى الضغط على زر "اعتماد تفاصيل الطلب" لبدء مرحلة توفير القماش والتفصيل.';
                        $alertColor = '#D97706';
                        $alertBg = '#FFFBEB';
                        $alertBorder = '#FDE68A';
                    } elseif ($currentOrder['status'] === 'revision_requested') {
                        $responsibleParty = 'الخياط';
                        $partyAction = 'مراجعة ملاحظاتكِ على السعر أو الموعد وإرسال المسودة المعدلة.';
                        $nextStep = 'بانتظار تحديث الخياط للتسعير أو الموعد وإرساله لكِ للاعتماد مجدداً.';
                        $alertColor = '#D97706';
                        $alertBg = '#FFFBEB';
                        $alertBorder = '#FDE68A';
                    } elseif ($currentOrder['status'] === 'awaiting_fabric') {
                        $responsibleParty = 'متجر الأقمشة / الخياط';
                        $partyAction = 'توفير القماش وتوريده وتأكيد استلامه في المشغل.';
                        $nextStep = 'بمجرد استلام الخياط للقماش وفحصه، سينتقل الطلب تلقائياً لمرحلة القص والبدء بالخياطة.';
                    } elseif (in_array($currentOrder['status'], ['ready_to_start', 'in_progress'])) {
                        $responsibleParty = 'الخياط (' . htmlspecialchars($currentOrder['tailor_name'] ?: 'الخياط') . ')';
                        $currExec = renderExecutionStageLabel($currentOrder['execution_stage'] ?? 'cutting');
                        $partyAction = "العمل جارٍ الآن على فستانكِ بمرحلة: {$currExec}.";
                        $nextStep = 'عند الانتهاء من التجميع، سيتم تجهيز الفستان لجلسة المعاينة والبروفة وإشعاركِ فوراً.';
                    } elseif ($currentOrder['status'] === 'ready_for_fitting') {
                        $responsibleParty = 'العميلة والخياط';
                        $partyAction = 'الفستان جاهز لجلسة التجربة والمعاينة (البروفة) للتأكد من المقاسات والمظهر!';
                        $nextStep = 'تفضلي بزيارة مشغل الخياط لمعاينة الفستان أو طلب أي تعديلات نسجية.';
                        $alertColor = '#7C3AED';
                        $alertBg = '#F5F3FF';
                        $alertBorder = '#DDD6FE';
                    } elseif ($currentOrder['status'] === 'alteration_requested') {
                        $responsibleParty = 'الخياط';
                        $partyAction = 'تنفيذ التعديلات المطلوبة بعد جلسة البروفة.';
                        $nextStep = 'سيُشعركِ الخياط فور إتمام التعديل لدعوتكِ للتجربة أو الاستلام.';
                    } elseif ($currentOrder['status'] === 'ready_for_delivery') {
                        $responsibleParty = 'العميلة (جاهز للاستلام)';
                        $partyAction = 'اكتمل تفصيل فستانكِ وتشطيبه بنجاح وهو بانتظار استلامكِ النهائي!';
                        $nextStep = 'يرجى استلام الفستان وتأكيد الاستلام عبر زر "تأكيد استلام الطلب".';
                        $alertColor = '#059669';
                        $alertBg = '#ECFDF5';
                        $alertBorder = '#A7F3D0';
                    } elseif ($currentOrder['status'] === 'completed') {
                        $responsibleParty = 'مكتمل بنجاح';
                        $partyAction = 'تم تسليم الفستان واستلامه واكتمال كافة مراحله بنجاح!';
                        $nextStep = 'نسعد برأيكِ وتقييمكِ لتجربة الخياطة عبر صفحة الطلب.';
                        $alertColor = '#059669';
                        $alertBg = '#ECFDF5';
                        $alertBorder = '#A7F3D0';
                    }
                    ?>
                    <div style="margin-top: 1.25rem; background: <?= $alertBg ?>; border: 1px solid <?= $alertBorder ?>; border-radius: 6px; padding: 0.9rem 1.15rem;">
                        <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
                            <i class="fas fa-circle-info" style="color: <?= $alertColor ?>; font-size: 1.15rem; margin-top: 2px;"></i>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.35rem;">
                                    <strong style="color: #1E293B; font-size: 0.92rem;">المرحلة الحالية: <?= htmlspecialchars($partyAction) ?></strong>
                                    <span style="font-size: 0.75rem; font-weight: 700; color: <?= $alertColor ?>; background: #fff; padding: 0.15rem 0.5rem; border-radius: 4px;">
                                        الجهة المسؤولة: <?= $responsibleParty ?>
                                    </span>
                                </div>
                                <div style="font-size: 0.82rem; color: #475569; line-height: 1.5;">
                                    <strong>الخطوة القادمة:</strong> <?= htmlspecialchars($nextStep) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Chronological Audit Log Timeline -->
                <div class="detail-panel audit-log-panel">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-timeline" style="color: var(--color-primary);"></i>
                            <span>سجل التحديثات وتتبع الحالات الزمني</span>
                        </div>
                        <span class="badge badge-info"><?= count($historyList) ?> تحديث</span>
                    </div>
                    <div class="detail-panel-body" style="padding: 1.25rem;">
                        <?php if (empty($historyList)): ?>
                            <div style="text-align: center; color: #94A3B8; padding: 2rem 0;">
                                <i class="fas fa-clock" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem;"></i>
                                <p style="margin: 0; font-size: 0.88rem;">لا توجد سجلات زمنية سابقة لهذا الطلب حتى الآن.</p>
                            </div>
                        <?php else: ?>
                            <div class="tracking-timeline">
                                <?php foreach (array_reverse($historyList) as $idx => $h): ?>
                                    <div class="timeline-item done">
                                        <div class="timeline-marker"><i class="fas fa-check"></i></div>
                                        <div class="timeline-card" style="padding: 1rem 1.15rem;">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.4rem;">
                                                <strong style="color: #0F172A; font-size: 0.96rem;"><?= htmlspecialchars($h['action_title']) ?></strong>
                                                <span style="font-size: 0.78rem; color: #64748B; background: #F1F5F9; padding: 2px 8px; border-radius: 4px;">
                                                    <i class="fas fa-clock"></i> <?= date('Y-m-d — h:i A', strtotime($h['created_at'])) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($h['new_status'])): ?>
                                                <div class="audit-status-transition">
                                                    <?php if (!empty($h['old_status']) && $h['old_status'] !== 'none'): ?>
                                                        <span><?= htmlspecialchars(ORDER_STATUS_LABELS_AR[$h['old_status']] ?? $h['old_status']) ?></span>
                                                        <i class="fas fa-arrow-left" style="color: #94A3B8;"></i>
                                                    <?php endif; ?>
                                                    <span style="color: var(--color-primary);"><?= htmlspecialchars(ORDER_STATUS_LABELS_AR[$h['new_status']] ?? $h['new_status']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($h['notes'])): ?>
                                                <div style="color: #334155; font-size: 0.88rem; line-height: 1.65; margin: 0.45rem 0; background: #F8FAFC; padding: 0.65rem 0.85rem; border-radius: 6px;">
                                                    <?= nl2br(htmlspecialchars($h['notes'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div style="font-size: 0.76rem; color: #64748B;">
                                                <i class="fas fa-user-pen"></i> بواسطة: <strong><?= htmlspecialchars($h['changer_name'] ?: 'النظام') ?></strong> 
                                                (<?= htmlspecialchars(ROLE_LABELS_AR[$h['changer_role'] ?? ''] ?? $h['changer_role']) ?>)
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <!-- Left Column: Sticky Summary Sidebar -->
        <div class="two-col-side">
            <?php if ($currentOrder): ?>
                
                <!-- Order Snapshot Card -->
                <div class="detail-panel" style="position: sticky; top: 1rem; margin-bottom: 1.25rem;">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                            <span>ملخص الطلب</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                        
                        <div style="margin-bottom: 1rem; text-align: center; padding-bottom: 0.85rem; border-bottom: 1px solid #F1F5F9;">
                            <div style="font-size: 0.78rem; color: #64748B;">رقم الطلب</div>
                            <div style="font-size: 1.15rem; font-weight: 800; color: #1E293B;"><?= htmlspecialchars($currentOrder['order_number']) ?></div>
                            <div style="margin-top: 0.4rem;"><?= renderOrderStatusBadge($currentOrder['status']) ?></div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.65rem; margin-bottom: 1.25rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #64748B;">نوع القطعة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($currentOrder['item_type']) ?></strong>
                            </div>
                            <?php if (!empty($currentOrder['design_title'])): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: #64748B;">التصميم:</span>
                                    <span style="color: #1E293B; font-weight: 600; text-align: left; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($currentOrder['design_title']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #64748B;">الخياط:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($currentOrder['tailor_name'] ?: 'غير محدد') ?></strong>
                            </div>
                            <?php if (!empty($currentOrder['tailor_city'])): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: #64748B;">المدينة:</span>
                                    <span><?= htmlspecialchars($currentOrder['tailor_city']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #64748B;">مرحلة التنفيذ:</span>
                                <span class="badge badge-info" style="font-size: 0.72rem;"><?= renderExecutionStageLabel($currentOrder['execution_stage']??'') ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="color: #64748B;">تاريخ التسليم:</span>
                                <strong><?= !empty($currentOrder['delivery_date']) ? date('Y-m-d', strtotime($currentOrder['delivery_date'])) : 'قيد التحديد' ?></strong>
                            </div>
                            <?php if (($currentOrder['tailoring_price'] ?? 0) > 0): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #E2E8F0; padding-top: 0.5rem; margin-top: 0.25rem;">
                                    <span style="color: #64748B;">أجرة التفصيل:</span>
                                    <strong style="color: var(--color-primary); font-size: 0.95rem;"><?= formatPrice($currentOrder['tailoring_price']) ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Action Buttons -->
                        <div style="display: flex; flex-direction: column; gap: 0.5rem; border-top: 1px solid #F1F5F9; padding-top: 0.85rem;">
                            <a href="order-details.php?id=<?= $currentOrder['id'] ?>" class="btn btn-primary" style="font-size: 0.82rem; padding: 0.5rem; text-align: center; width: 100%;">
                                <i class="fas fa-eye"></i> عرض تفاصيل الطلب الكاملة
                            </a>
                            
                            <?php if ($currentOrder['status'] === 'awaiting_customer_approval'): ?>
                                <a href="order-approval.php?id=<?= $currentOrder['id'] ?>" class="btn btn-warning" style="font-size: 0.82rem; padding: 0.5rem; text-align: center; width: 100%;">
                                    <i class="fas fa-signature"></i> اعتماد تفاصيل الطلب
                                </a>
                            <?php endif; ?>

                            <?php if ($currentOrder['status'] === 'ready_for_delivery'): ?>
                                <a href="confirm-delivery.php?id=<?= $currentOrder['id'] ?>" class="btn btn-success" style="font-size: 0.82rem; padding: 0.5rem; text-align: center; width: 100%;">
                                    <i class="fas fa-check-circle"></i> تأكيد استلام الطلب
                                </a>
                            <?php endif; ?>

                            <?php if (in_array($currentOrder['status'], ['ready_for_fitting', 'completed', 'delivered'])): ?>
                                <a href="create-alteration.php?order_id=<?= $currentOrder['id'] ?>" class="btn btn-outline-secondary" style="font-size: 0.82rem; padding: 0.5rem; text-align: center; width: 100%;">
                                    <i class="fas fa-scissors"></i> طلب تعديل على القطعة
                                </a>
                            <?php endif; ?>

                            <a href="create-complaint.php?order_id=<?= $currentOrder['id'] ?>" class="btn btn-outline-secondary" style="font-size: 0.82rem; padding: 0.5rem; text-align: center; width: 100%;">
                                <i class="fas fa-headset"></i> تقديم شكوى أو ملاحظة
                            </a>
                        </div>

                    </div>
                </div>

            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
