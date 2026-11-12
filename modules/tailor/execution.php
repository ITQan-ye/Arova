<?php
/**
 * AROVA — Tailor Portal: Tailoring Execution Stages & Progress
 * Use Case: UC-EXE-01
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeOrderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);

// Fetch in-progress / active orders
$activeOrdersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, o.execution_stage, o.delivery_date,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ? AND o.status IN ('approved', 'awaiting_fabric', 'ready_to_start', 'in_progress', 'ready_for_fitting', 'alteration_requested', 'ready_for_delivery', 'completed')
    ORDER BY o.id DESC
");
$activeOrdersStmt->execute([$tailorId]);
$activeOrders = $activeOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$activeOrderId && !empty($activeOrders)) {
    $activeOrderId = (int)$activeOrders[0]['id'];
}

$selectedOrder = null;
if ($activeOrderId > 0) {
    $selStmt = $db->prepare("
        SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, d.title AS design_title
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        LEFT JOIN designs d ON o.design_id = d.id
        WHERE o.id = ? AND o.tailor_id = ?
    ");
    $selStmt->execute([$activeOrderId, $tailorId]);
    $selectedOrder = $selStmt->fetch(PDO::FETCH_ASSOC);
}

// Allowed execution stage choices
const EXECUTION_CHOICES = [
    'cutting'            => ['stage' => 'cutting', 'status' => 'in_progress', 'label' => '1. مرحلة القص وتجهيز القماش'],
    'sewing'             => ['stage' => 'sewing', 'status' => 'in_progress', 'label' => '2. مرحلة الخياطة والتجميع والتطريز'],
    'fitting'            => ['stage' => 'fitting', 'status' => 'ready_for_fitting', 'label' => '3. جاهز لجلسة التجربة والمعاينة (البروفة)'],
    'final_finishing'    => ['stage' => 'final_finishing', 'status' => 'in_progress', 'label' => '4. مرحلة التشطيب والكي واللمسات النهائية'],
    'ready_for_delivery' => ['stage' => 'final_finishing', 'status' => 'ready_for_delivery', 'label' => '5. الفستان مكتمل وجاهز للتسليم النهائي للعميلة'],
    'completed'          => ['stage' => 'final_finishing', 'status' => 'completed', 'label' => '6. تم تسليم الفستان واكتمال الطلب بنجاح']
];

// Handle Stage Update
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $selectedOrder) {
    $chosenKey = trim($_POST['execution_stage'] ?? '');
    $notes = trim($_POST['stage_notes'] ?? '');

    if (!array_key_exists($chosenKey, EXECUTION_CHOICES) && !array_key_exists($chosenKey, TAILOR_EXEC_STAGES)) {
        $errors[] = 'يرجى اختيار مرحلة تنفيذ صحيحة من القائمة.';
    }

    if (empty($errors)) {
        if (isset(EXECUTION_CHOICES[$chosenKey])) {
            $newStage = EXECUTION_CHOICES[$chosenKey]['stage'];
            $newStatus = EXECUTION_CHOICES[$chosenKey]['status'];
            $stageName = EXECUTION_CHOICES[$chosenKey]['label'];
        } else {
            $newStage = $chosenKey;
            $newStatus = ($newStage === 'fitting') ? 'ready_for_fitting' : (($newStage === 'final_finishing') ? 'ready_for_delivery' : 'in_progress');
            $stageName = TAILOR_EXEC_STAGES[$newStage] ?? $newStage;
        }

        $completedClause = ($newStatus === 'completed') ? ", completed_at = NOW()" : "";
        $upd = $db->prepare("
            UPDATE orders 
            SET execution_stage = ?,
                status = ?,
                updated_at = NOW()
                {$completedClause}
            WHERE id = ? AND tailor_id = ?
        ");
        $upd->execute([$newStage, $newStatus, $activeOrderId, $tailorId]);

        $actionTitle = 'تحديث مرحلة الخياطة إلى: ' . $stageName;

        logOrderStatusChange(
            $db,
            $activeOrderId,
            $newStatus,
            $selectedOrder['status'],
            $actionTitle,
            $notes ?: 'تم تحديث مرحلة الإنجاز بنجاح من قبل الخياط.',
            $userId
        );

        // Notify Customer of Execution Stage Update
        $stageMessages = [
            'cutting'            => "بدأ الخياط مرحلة قص وتجهيز أقمشة فستانكِ للطلب رقم ({$selectedOrder['order_number']}).",
            'sewing'             => "طلبكِ رقم ({$selectedOrder['order_number']}) الآن في مرحلة الخياطة الحرفية والتطريز والتجميع.",
            'fitting'            => "فستانكِ جاهز الآن لجلسة التجربة والمعاينة (البروفة) لدى الخياط! يرجى التنسيق لحضور جلسة القياس والتجربة.",
            'final_finishing'    => "فستانكِ للطلب رقم ({$selectedOrder['order_number']}) الآن في مرحلة الكي والتشطيب واللمسات النهائية.",
            'ready_for_delivery' => "اكتمل تفصيل فستانكِ للطلب رقم ({$selectedOrder['order_number']}) بنجاح وهو جاهز الآن للتسليم النهائي والاستلام!",
            'completed'          => "تم تسليم فستانكِ واكتمال طلبكِ رقم ({$selectedOrder['order_number']}) بنجاح! نأمل أن ينال إعجابكِ."
        ];
        $msgText = $stageMessages[$chosenKey] ?? $stageMessages[$newStage] ?? ("تم تحديث مرحلة تفصيل طلبكِ رقم ({$selectedOrder['order_number']}) إلى: " . $stageName);

        notifyOrderParty(
            $db,
            $activeOrderId,
            'customer',
            ($newStatus === 'ready_for_delivery' || $newStatus === 'completed') ? 'فستانكِ جاهز للتسليم النهائي!' : 'تحديث مرحلة تفصيل الفستان',
            $msgText,
            "modules/customer/order-tracking.php?id={$activeOrderId}",
            'order'
        );

        $_SESSION['flash_success'] = 'تم تحديث مرحلة الخياطة بنجاح وتوثيق التقدم وإشعار العميلة فورياً!';
        header("Location: execution.php?order_id=" . $activeOrderId);
        exit;
    }
}

// Fetch Stage History for Selected Order
$historyLogs = [];
if ($selectedOrder) {
    $histStmt = $db->prepare("
        SELECT h.*, u.full_name AS changer_name
        FROM order_status_history h
        LEFT JOIN users u ON h.changed_by = u.id
        WHERE h.order_id = ?
        ORDER BY h.id DESC
    ");
    $histStmt->execute([$activeOrderId]);
    $historyLogs = $histStmt->fetchAll(PDO::FETCH_ASSOC);
}

$activeMenu = 'execution';
$pageTitle = 'مراحل التنفيذ والقص والخياطة';
$pageSubtitle = 'إدارة مسار الخياطة الحرفية وتحديث مراحل الإنجاز وإخطار العميلات فورياً';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'مراحل التنفيذ', 'url' => '']
];

$pageActions = '
    <button type="submit" form="updateStageForm" class="btn-icon-only btn-success" title="حفظ وتحديث المرحلة"><i class="fas fa-save"></i></button>
    <a href="orders.php" class="btn-icon-only" title="رجوع للطلبات"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (empty($activeOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3rem 1.5rem; color: #94A3B8;">
            <i class="fas fa-scissors" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد طلبات جارية قيد التنفيذ حالياً</h4>
            <p style="margin: 0; font-size: 0.85rem;">عند قبول طلبات تفصيل واعتماد مقاساتها، ستظهر هنا لتحديث مراحل قصها وخياطتها خطوة بخطوة.</p>
        </div>
    </div>
<?php else: ?>

    <div class="two-col-layout">
        
        <!-- Right Main Column: Stage Update Form -->
        <div class="two-col-main">

            <!-- Order Selector Toolbar -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-body" style="padding: 0.85rem 1rem;">
                    <form method="GET" action="" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <label style="font-weight: 700; color: #1E293B; font-size: 0.85rem; white-space: nowrap;">
                            <i class="fas fa-list-check" style="color: var(--color-primary);"></i> اختيار الطلب المراد تحديثه:
                        </label>
                        <select name="order_id" onchange="this.form.submit();" class="form-control searchable-select" style="flex: 1; min-width: 250px;">
                            <?php foreach ($activeOrders as $ao): ?>
                                <option value="<?= $ao['id'] ?>" <?= $activeOrderId == $ao['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ao['order_number']) ?> — <?= htmlspecialchars($ao['item_type']) ?> (<?= htmlspecialchars($ao['customer_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-secondary btn-sm">عرض</button></noscript>
                    </form>
                </div>
            </div>

            <?php if ($selectedOrder): ?>
                
                <!-- Current Progress Overview -->
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem;">
                        <div>
                            <span style="font-size: 0.8rem; color: #64748B;">الطلب المحدد:</span>
                            <strong style="font-size: 1.1rem; color: #1E293B; margin-right: 0.35rem;"><?= htmlspecialchars($selectedOrder['order_number']) ?></strong>
                            <span style="color: #64748B;">(<?= htmlspecialchars($selectedOrder['item_type']) ?>)</span>
                        </div>
                        <div style="display: flex; gap: 0.4rem; align-items: center;">
                            <?= renderTailorOrderStatusBadge($selectedOrder['status']) ?>
                            <span class="badge badge-info"><?= renderTailorExecutionStageLabel($selectedOrder['execution_stage']) ?></span>
                        </div>
                    </div>

                    <!-- Visual Step Pipeline -->
                    <ol class="order-stepper">
                        <?php
                        $stg = $selectedOrder['execution_stage'];
                        $sts = $selectedOrder['status'];
                        $idx = 1;
                        if ($stg === 'cutting' || $sts === 'ready_to_start') $idx = 2;
                        elseif ($stg === 'sewing') $idx = 3;
                        elseif ($stg === 'fitting' || $sts === 'ready_for_fitting') $idx = 4;
                        elseif ($stg === 'final_finishing' || $sts === 'ready_for_delivery' || $sts === 'completed') $idx = 5;
                        ?>
                        <li class="order-step <?= ($idx > 1 || $sts === 'completed') ? 'completed' : ($idx == 1 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= ($idx > 1 || $sts === 'completed') ? 'fa-check' : 'fa-scroll' ?>"></i></div>
                            <div class="step-label">1. استلام القماش</div>
                        </li>
                        <li class="order-step <?= ($idx > 2 || $sts === 'completed') ? 'completed' : ($idx == 2 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= ($idx > 2 || $sts === 'completed') ? 'fa-check' : 'fa-scissors' ?>"></i></div>
                            <div class="step-label">2. القص والتحضير</div>
                        </li>
                        <li class="order-step <?= ($idx > 3 || $sts === 'completed') ? 'completed' : ($idx == 3 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= ($idx > 3 || $sts === 'completed') ? 'fa-check' : 'fa-vest' ?>"></i></div>
                            <div class="step-label">3. الخياطة والتجميع</div>
                        </li>
                        <li class="order-step <?= ($idx > 4 || $sts === 'completed') ? 'completed' : ($idx == 4 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= ($idx > 4 || $sts === 'completed') ? 'fa-check' : 'fa-street-view' ?>"></i></div>
                            <div class="step-label">4. جلسة التجربة</div>
                        </li>
                        <li class="order-step <?= $sts === 'completed' ? 'completed' : ($idx == 5 ? 'current' : '') ?>">
                            <div class="step-circle"><i class="fas <?= $sts === 'completed' ? 'fa-check' : 'fa-gift' ?>"></i></div>
                            <div class="step-label">5. التسليم النهائي</div>
                        </li>
                    </ol>
                </div>

                <!-- Stage Update Form Panel -->
                <div class="detail-panel" style="margin-bottom: 1.25rem;">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-arrows-spin" style="color: var(--color-primary);"></i>
                            <span>تحديث مرحلة العمل الراهنة</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1.25rem;">
                        <form method="POST" action="" id="updateStageForm">
                            <input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>">

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    الانتقال إلى مرحلة الخياطة / حالة الإنجاز: <span style="color: #DC2626;">*</span>
                                </label>
                                <select name="execution_stage" class="form-control" style="font-size: 0.88rem; font-weight: 600;" required>
                                    <?php foreach (EXECUTION_CHOICES as $k => $c): ?>
                                        <?php
                                        $isSelected = false;
                                        if ($k === 'ready_for_delivery' && $selectedOrder['status'] === 'ready_for_delivery') {
                                            $isSelected = true;
                                        } elseif ($k === 'completed' && $selectedOrder['status'] === 'completed') {
                                            $isSelected = true;
                                        } elseif ($selectedOrder['execution_stage'] === $c['stage'] && $selectedOrder['status'] === $c['status']) {
                                            $isSelected = true;
                                        } elseif ($selectedOrder['execution_stage'] === $k) {
                                            $isSelected = true;
                                        }
                                        ?>
                                        <option value="<?= $k ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['label']) ?> <?= $isSelected ? '✓ (الحالة الراهنة)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    ملاحظات الإنجاز للعميلة:
                                </label>
                                <textarea name="stage_notes" class="form-control" rows="3" 
                                          placeholder="اكتبي توضيحاً لطيفاً للعميلة (مثلاً: تم الانتهاء من خياطة البطانة وتجميع الصدر وبانتظار جلسة التجربة...)" style="font-size: 0.84rem;"></textarea>
                            </div>

                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                                <button type="submit" class="btn btn-primary" style="font-size: 0.88rem; padding: 0.6rem 1.5rem; font-weight: 700;">
                                    <i class="fas fa-check"></i> حفظ وتحديث مرحلة الخياطة
                                </button>
                                
                                <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-eye"></i> عرض بطاقة الطلب الكاملة
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Stage History Log -->
                <div class="detail-panel">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-timeline" style="color: var(--color-primary);"></i>
                            <span>سجل تحديثات مراحل الخياطة الموثقة</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1rem;">
                        <?php if (empty($historyLogs)): ?>
                            <p style="text-align: center; color: #94A3B8; margin: 1rem 0; font-size: 0.85rem;">لا توجد تحديثات مراحل مسجلة لهذا الطلب حتى الآن.</p>
                        <?php else: ?>
                            <div class="tracking-timeline">
                                <?php foreach ($historyLogs as $hl): ?>
                                    <div class="timeline-item done">
                                        <div class="timeline-marker"><i class="fas fa-check"></i></div>
                                        <div class="timeline-card">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                                <strong style="color: #1E293B; font-size: 0.88rem;"><?= htmlspecialchars($hl['action_title']) ?></strong>
                                                <span style="font-size: 0.72rem; color: #94A3B8;"><?= date('Y-m-d h:i A', strtotime($hl['created_at'])) ?></span>
                                            </div>
                                            <?php if (!empty($hl['notes'])): ?>
                                                <div style="font-size: 0.82rem; color: #475569; line-height: 1.5; margin-bottom: 0.25rem;">
                                                    <?= nl2br(htmlspecialchars($hl['notes'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div style="font-size: 0.72rem; color: #64748B;">
                                                بواسطة: <strong><?= htmlspecialchars($hl['changer_name'] ?: 'الخياط') ?></strong>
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

        <!-- Left Column: Order Snapshot Sidebar -->
        <div class="two-col-side">
            <?php if ($selectedOrder): ?>
                
                <div class="detail-panel" style="position: sticky; top: 1rem;">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                            <span>بيانات الطلب والعميلة</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">رقم الطلب:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['order_number']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">العميلة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['customer_name']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">الهاتف:</span>
                                <strong><bdi><?= htmlspecialchars($selectedOrder['customer_phone']) ?></bdi></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">موعد التسليم:</span>
                                <strong><?= $selectedOrder['delivery_date'] ? date('Y-m-d', strtotime($selectedOrder['delivery_date'])) : 'قيد التحديد' ?></strong>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.45rem; border-top: 1px solid #F1F5F9; padding-top: 0.85rem;">
                            <a href="appointments.php" class="btn btn-outline-secondary btn-sm" style="font-size: 0.8rem; text-align: center;">
                                <i class="fas fa-calendar-check"></i> مواعيد التجربة
                            </a>
                            <a href="document-visit.php?order_id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.8rem; text-align: center;">
                                <i class="fas fa-ruler-combined"></i> عرض المقاسات الموثقة
                            </a>
                            <a href="record-payment.php?order_id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.8rem; text-align: center;">
                                <i class="fas fa-hand-holding-dollar"></i> تسجيل سند قبض
                            </a>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
