<?php
/**
 * AROVA — Tailor Portal: Confirm Fabric Receipt, Inspection & Rejection/Replacement Request
 * Use Case: UC-FAB-05 & Fabric Replacement Workflow
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);

// Fetch orders eligible for fabric inspection/confirmation/rejection (including pre-approval orders that already have a fabric selected)
$ordersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, o.fabric_source, od.meters_required,
           u_cust.full_name AS customer_name, f.name AS fabric_name, fs.shop_name AS fabric_shop_name,
           ofb.status AS fabric_order_status
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    LEFT JOIN order_details od ON o.id = od.order_id
    WHERE o.tailor_id = ?
      AND o.status NOT IN ('pending_tailor_review', 'rejected', 'cancelled', 'completed')
      AND (
          ofb.id IS NOT NULL
          OR o.fabric_source = 'customer_provided'
          OR o.status IN ('approved', 'awaiting_fabric', 'ready_to_start')
      )
    ORDER BY
      CASE
        WHEN ofb.status = 'sent_to_tailor' THEN 0
        WHEN o.status = 'awaiting_fabric' THEN 1
        WHEN ofb.status IN ('ready', 'paid', 'preparing', 'awaiting_shop_review') THEN 2
        ELSE 3
      END ASC,
      o.id DESC
");
$ordersStmt->execute([$tailorId]);
$fabricOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$orderId && !empty($fabricOrders)) {
    $orderId = (int)$fabricOrders[0]['id'];
}

$selectedOrder = null;
$activeOrderFabric = null;
$fabricHistoryList = [];
if ($orderId > 0) {
    $sel = $db->prepare("
        SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
               f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, f.image_path AS fabric_image,
               fs.shop_name AS fabric_shop_name, fs.user_id AS fabric_shop_user_id,
               ofb.id AS order_fabric_id, ofb.status AS fabric_order_status, ofb.meters_ordered AS fabric_meters,
               ofb.total_price AS fabric_total_price, ofb.shop_settlement_status,
               ofb.rejection_reason AS fabric_rejection_reason,
               od.meters_required
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1
        LEFT JOIN fabrics f ON ofb.fabric_id = f.id
        LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
        LEFT JOIN order_details od ON o.id = od.order_id
        WHERE o.id = ? AND o.tailor_id = ?
    ");
    $sel->execute([$orderId, $tailorId]);
    $selectedOrder = $sel->fetch(PDO::FETCH_ASSOC);
    if ($selectedOrder) {
        $activeOrderFabric = getActiveOrderFabric($db, $orderId);
        $fabricHistoryList = getOrderFabricsWithHistory($db, $orderId);
    }
}

$fieldErrors = [];

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $selectedOrder) {
    requireValidCsrf();
    $decision = trim($_POST['fabric_decision'] ?? 'confirm_receipt');

    if ($decision === 'reject_fabric') {
        $rejectionReason = trim($_POST['rejection_reason'] ?? '');
        if ($rejectionReason === '') {
            $fieldErrors['rejection_reason'] = 'يرجى كتابة سبب رفض القماش وعدم مناسبته للتصميم ليتم تنبيه العميلة به.';
        }

        if (empty($fieldErrors)) {
            try {
                $db->beginTransaction();

                // 1. Update order_fabrics if shop purchase exists
                if (!empty($selectedOrder['order_fabric_id'])) {
                    $ofId = (int)$selectedOrder['order_fabric_id'];
                    $oldFabStatus = $selectedOrder['fabric_order_status'] ?? 'awaiting_shop_review';

                    $db->prepare("
                        UPDATE order_fabrics
                        SET status = 'rejected_by_tailor',
                            is_active = 0,
                            shop_settlement_status = 'not_required',
                            rejection_reason = ?,
                            rejected_by = ?,
                            rejected_at = NOW(),
                            updated_at = NOW()
                        WHERE id = ?
                    ")->execute([$rejectionReason, $userId, $ofId]);

                    logFabricOrderStatusChange(
                        $db,
                        $ofId,
                        $oldFabStatus,
                        'rejected_by_tailor',
                        "رفض الخياط القماش لعدم مناسبته: {$rejectionReason}",
                        (int)$userId
                    );

                    // Notify Fabric Shop
                    if (!empty($selectedOrder['fabric_shop_user_id'])) {
                        createNotification(
                            $db,
                            (int)$selectedOrder['fabric_shop_user_id'],
                            'ملاحظة الخياط: القماش غير مناسب للتصميم',
                            "أفاد الخياط أن قماش الطلب ({$selectedOrder['order_number']}) غير مناسب للتصميم. السبب: {$rejectionReason}",
                            "modules/fabric-shop/order-details.php?id={$ofId}",
                            'fabric_order'
                        );
                    }
                }

                // 2. Keep main order in awaiting_fabric until replacement is confirmed
                $oldOrderStatus = $selectedOrder['status'];
                $db->prepare("
                    UPDATE orders
                    SET status = 'awaiting_fabric',
                        execution_stage = 'none',
                        updated_at = NOW()
                    WHERE id = ? AND tailor_id = ?
                ")->execute([$orderId, $tailorId]);

                logOrderStatusChange(
                    $db,
                    $orderId,
                    'awaiting_fabric',
                    $oldOrderStatus,
                    'رفض القماش وطلب اختيار بديل من العميلة',
                    "أفاد الخياط بأن القماش غير مناسب. السبب: {$rejectionReason}",
                    $userId
                );

                // 3. Notify Customer with direct link to order details & fabric replacement
                notifyOrderParty(
                    $db,
                    $orderId,
                    'customer',
                    'مطلوب تغيير القماش — الخياط أفاد بعدم مناسبته',
                    "أفاد الخياط أن القماش المختار للطلب رقم ({$selectedOrder['order_number']}) غير مناسب للتنفيذ. السبب: {$rejectionReason}. يُرجى الدخول لاختيار قماش بديل.",
                    "modules/customer/order-details.php?id={$orderId}",
                    'order'
                );

                $db->commit();
                $_SESSION['flash_success'] = 'تم توثيق رفض القماش غير المناسب وإرسال إشعار للعميلة بالسبب لاختيار قماش بديل.';
                header("Location: order-details.php?id=" . $orderId);
                exit;
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log("[AVORA Reject Fabric Error] " . $e->getMessage());
                $fieldErrors['general'] = 'حدث خطأ أثناء حفظ رفض القماش: ' . $e->getMessage();
            }
        }
    } else {
        // Confirm Receipt & Suitability
        $inspectedMeters = (float)($_POST['inspected_meters'] ?? 0);
        $condition = trim($_POST['fabric_condition'] ?? 'good');
        $notes = trim($_POST['receipt_notes'] ?? '');

        if ($inspectedMeters <= 0) {
            $fieldErrors['inspected_meters'] = 'يرجى إدخال كمية الأمتار المستلمة بشكل صحيح (أكبر من 0).';
        }

        if (empty($fieldErrors)) {
            try {
                $db->beginTransaction();

                if (!empty($selectedOrder['order_fabric_id'])) {
                    $ofId = (int)$selectedOrder['order_fabric_id'];
                    $oldFabStatus = $selectedOrder['fabric_order_status'] ?? 'sent_to_tailor';
                    $db->prepare("
                        UPDATE order_fabrics
                        SET status = 'received_by_tailor',
                            updated_at = NOW()
                        WHERE id = ?
                    ")->execute([$ofId]);

                    logFabricOrderStatusChange(
                        $db,
                        $ofId,
                        $oldFabStatus,
                        'received_by_tailor',
                        "أكد الخياط استلام وفحص القماش ({$inspectedMeters} متر). " . ($notes ?: ''),
                        (int)$userId
                    );
                }

                $curOrdStatus = $selectedOrder['status'];
                $canUnlockCutting = in_array($curOrdStatus, ['approved', 'awaiting_fabric', 'ready_to_start'], true);
                $nextOrdStatus = $canUnlockCutting ? 'ready_to_start' : $curOrdStatus;
                $nextExecStage = $canUnlockCutting ? 'cutting' : ($selectedOrder['execution_stage'] ?: 'none');

                $db->prepare("
                    UPDATE orders 
                    SET status = ?,
                        execution_stage = ?,
                        updated_at = NOW()
                    WHERE id = ? AND tailor_id = ?
                ")->execute([$nextOrdStatus, $nextExecStage, $orderId, $tailorId]);

                $condLabel = ($condition === 'good') ? 'حالة ممتازة وخالٍ من العيوب' : 'توجد ملاحظات نسجية بسيطة';
                $logNote = "تم تأكيد استلام واعتماد القماش في المشغل ({$inspectedMeters} متر). التقييم: {$condLabel}." . (!empty($notes) ? " ملاحظات: {$notes}" : '');

                logOrderStatusChange(
                    $db,
                    $orderId,
                    $nextOrdStatus,
                    $curOrdStatus,
                    'تأكيد استلام واعتماد القماش في المشغل',
                    $logNote,
                    $userId
                );

                notifyOrderParty(
                    $db,
                    $orderId,
                    'customer',
                    'تم استلام واعتماد قماش الفستان',
                    $canUnlockCutting
                        ? "أكد الخياط استلام قماش الفستان واعتماده بنجاح للطلب رقم ({$selectedOrder['order_number']}). الطلب الآن جاهز للبدء في مرحلة القص والتنفيذ."
                        : "أكد الخياط استلام وفحص قماش الفستان للطلب رقم ({$selectedOrder['order_number']}). سيبدأ القص فور استكمال اعتماد المقاسات والتسعير.",
                    "modules/customer/order-tracking.php?id={$orderId}",
                    'order'
                );

                $db->commit();
                if ($canUnlockCutting) {
                    $_SESSION['flash_success'] = 'تم تأكيد استلام واعتماد القماش بنجاح، وأصبح الطلب الآن جاهزاً لبدء القص والتنفيذ!';
                    header("Location: execution.php?order_id=" . $orderId);
                } else {
                    $_SESSION['flash_success'] = 'تم توثيق استلام واعتماد القماش بنجاح! سيفتح مسار القص تلقائياً بعد استكمال اعتماد العميلة للتسعير والمقاسات.';
                    header("Location: order-details.php?id=" . $orderId);
                }
                exit;
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log("[AVORA Confirm Fabric Error] " . $e->getMessage());
                $fieldErrors['general'] = 'حدث خطأ أثناء تأكيد استلام القماش: ' . $e->getMessage();
            }
        }
    }
}

$activeMenu = 'confirm-fabric';
$pageTitle = 'تأكيد استلام وفحص القماش بالمشغل';
$pageSubtitle = 'توثيق وصول القماش من المتجر أو من العميلة، فحصه أو الإبلاغ عن عدم مناسبته لاختيار بديل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => 'استلام القماش', 'url' => '']
];

$pageActions = ($selectedOrder ? '<button type="submit" form="confirmFabricForm" class="btn-icon-only btn-success" title="حفظ قرار فحص القماش"><i class="fas fa-check-double"></i></button>' : '') . '
    <a href="orders.php" class="btn-icon-only" title="رجوع"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($fieldErrors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <strong>يرجى مراجعة الأخطاء المحددة باللون الأحمر أدناه:</strong>
            <ul style="margin: 0.35rem 0 0; padding-right: 1.25rem;">
                <?php foreach ($fieldErrors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<?php if (empty($fabricOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3rem 1.5rem; color: #94A3B8;">
            <i class="fas fa-scroll" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد طلبات بانتظار استلام القماش</h4>
            <p style="margin: 0; font-size: 0.85rem;">عندما ترسل متاجر الأقمشة أو العميلات خامات لطلبات التفصيل، ستظهر هنا لتأكيد استلامها.</p>
        </div>
    </div>
<?php else: ?>

    <div class="two-col-layout">
        
        <!-- Right Main Column: Confirmation / Rejection Form -->
        <div class="two-col-main">

            <!-- Selector Toolbar -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-body" style="padding: 0.85rem 1rem;">
                    <form method="GET" action="" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <label style="font-weight: 700; color: #1E293B; font-size: 0.85rem; white-space: nowrap;">
                            <i class="fas fa-list-check" style="color: var(--color-primary);"></i> اختيار الطلب:
                        </label>
                        <select name="order_id" onchange="this.form.submit();" class="form-control searchable-select" style="flex: 1; min-width: 250px;">
                            <?php foreach ($fabricOrders as $fo): ?>
                                <option value="<?= $fo['id'] ?>" <?= $orderId == $fo['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fo['order_number']) ?> — <?= htmlspecialchars($fo['item_type']) ?> (<?= htmlspecialchars($fo['customer_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-secondary btn-sm">عرض</button></noscript>
                    </form>
                </div>
            </div>

            <?php if ($selectedOrder): ?>
                
                <div class="detail-panel" style="margin-bottom: 1.25rem;">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-check-double" style="color: var(--color-primary);"></i>
                            <span>فحص القماش للطلب: <?= htmlspecialchars($selectedOrder['order_number']) ?></span>
                        </div>
                        <?php if (!empty($selectedOrder['fabric_order_status'])): ?>
                            <?= renderUnifiedFabricStatus($selectedOrder['fabric_order_status'], true) ?>
                        <?php endif; ?>
                    </div>
                    <div class="detail-panel-body" style="padding: 1.25rem;">
                        
                        <!-- Fabric Details Overview Box -->
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                            <?php if (!empty($selectedOrder['fabric_image'])): ?>
                                <img src="<?= htmlspecialchars(fabricImageUrl($selectedOrder['fabric_image'])) ?>" alt="" style="width: 72px; height: 72px; border-radius: 6px; object-fit: cover; border: 1px solid #CBD5E1; flex-shrink: 0;">
                            <?php endif; ?>
                            <div style="flex: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; font-size: 0.84rem;">
                                <div>
                                    <span style="color: #64748B;">مسار توفير القماش:</span>
                                    <strong style="display: block; color: #1E293B; margin-top: 0.15rem;">
                                        <?= ($selectedOrder['fabric_source'] ?? '') === 'shop_purchase' ? 'شراء وتوريد من متجر أقمشة' : 'وفرته العميلة شخصياً' ?>
                                    </strong>
                                </div>
                                <?php if (!empty($selectedOrder['fabric_name'])): ?>
                                    <div>
                                        <span style="color: #64748B;">اسم القماش والخامة:</span>
                                        <strong style="display: block; color: var(--color-primary); margin-top: 0.15rem;">
                                            <?= htmlspecialchars($selectedOrder['fabric_name']) ?> (<?= htmlspecialchars($selectedOrder['fabric_color'] ?? '') ?>)
                                        </strong>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span style="color: #64748B;">الأمتار المطلوبة:</span>
                                    <strong style="display: block; color: #1E293B; margin-top: 0.15rem;">
                                        <?= !empty($selectedOrder['fabric_meters']) ? (float)$selectedOrder['fabric_meters'] . ' متر' : (!empty($selectedOrder['meters_required']) ? (float)$selectedOrder['meters_required'] . ' متر' : 'غير محدد') ?>
                                    </strong>
                                </div>
                                <?php if (!empty($selectedOrder['fabric_shop_name'])): ?>
                                    <div>
                                        <span style="color: #64748B;">متجر التوريد:</span>
                                        <strong style="display: block; color: #1E293B; margin-top: 0.15rem;">
                                            <?= htmlspecialchars($selectedOrder['fabric_shop_name']) ?>
                                        </strong>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($selectedOrder['fabric_total_price']) && (float)$selectedOrder['fabric_total_price'] > 0): ?>
                                    <div>
                                        <span style="color: #64748B;">تكلفة القماش (على حساب الخياط للمتجر):</span>
                                        <strong style="display: block; color: #059669; margin-top: 0.15rem;">
                                            <?= formatPrice((float)$selectedOrder['fabric_total_price']) ?>
                                            <span style="font-size: 0.72rem; color: <?= ($selectedOrder['shop_settlement_status'] ?? 'unpaid') === 'paid' ? '#059669' : '#DC2626' ?>;">
                                                (<?= ($selectedOrder['shop_settlement_status'] ?? 'unpaid') === 'paid' ? 'مسدد' : 'غير مسدد للمتجر' ?>)
                                            </span>
                                        </strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Decision Switcher: Confirm Receipt vs Reject Fabric -->
                        <form method="POST" action="confirm-fabric.php?order_id=<?= (int)$selectedOrder['id'] ?>" id="confirmFabricForm">
                            <?= getCsrfField() ?>
                            <input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>">

                            <div style="margin-bottom: 1.25rem;">
                                <label class="form-label" style="font-weight: 800; font-size: 0.88rem; color: #0F172A; display: block; margin-bottom: 0.5rem;">
                                    نتيجة الفحص وقرار المشغل:
                                </label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                    <label style="cursor: pointer; border: 2px solid #A7F3D0; background: #ECFDF5; border-radius: 8px; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.6rem;">
                                        <input type="radio" name="fabric_decision" value="confirm_receipt" <?= (($_POST['fabric_decision'] ?? 'confirm_receipt') === 'confirm_receipt') ? 'checked' : '' ?> onchange="toggleFabricDecision(this.value)">
                                        <div>
                                            <strong style="display: block; color: #065F46; font-size: 0.86rem;"><i class="fas fa-check-circle"></i> تأكيد الاستلام والملاءمة</strong>
                                            <small style="color: #047857; font-size: 0.74rem;">القماش مناسب ويبدأ القص والتنفيذ</small>
                                        </div>
                                    </label>
                                    <label style="cursor: pointer; border: 2px solid #FECACA; background: #FEF2F2; border-radius: 8px; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.6rem;">
                                        <input type="radio" name="fabric_decision" value="reject_fabric" <?= (($_POST['fabric_decision'] ?? '') === 'reject_fabric') ? 'checked' : '' ?> onchange="toggleFabricDecision(this.value)">
                                        <div>
                                            <strong style="display: block; color: #991B1B; font-size: 0.86rem;"><i class="fas fa-triangle-exclamation"></i> القماش غير مناسب (طلب استبدال)</strong>
                                            <small style="color: #B91C1C; font-size: 0.74rem;">رفض القماش وإشعار العميلة لاختيار بديل</small>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Section A: Confirm Receipt Fields -->
                            <div id="confirmFieldsBox" style="display: <?= (($_POST['fabric_decision'] ?? 'confirm_receipt') === 'confirm_receipt') ? 'block' : 'none' ?>;">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                    <div>
                                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                            الأمتار المستلمة والمفحوصة فعلياً <span style="color: #DC2626;">*</span>
                                        </label>
                                        <input type="number" step="0.1" min="0.5" name="inspected_meters"
                                               class="form-control <?= isset($fieldErrors['inspected_meters']) ? 'is-invalid' : '' ?>"
                                               style="<?= isset($fieldErrors['inspected_meters']) ? 'border-color:#DC2626; background:#FEF2F2;' : '' ?>"
                                               value="<?= htmlspecialchars((string)($_POST['inspected_meters'] ?? ($selectedOrder['fabric_meters'] ?: ($selectedOrder['meters_required'] ?? 3.5)))) ?>">
                                        <?php if (isset($fieldErrors['inspected_meters'])): ?>
                                            <div class="field-error-text" style="color: #DC2626; font-size: 0.76rem; margin-top: 0.25rem; font-weight: 600;">
                                                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($fieldErrors['inspected_meters']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div>
                                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                            حالة وسلامة النسيج <span style="color: #DC2626;">*</span>
                                        </label>
                                        <select name="fabric_condition" class="form-control">
                                            <option value="good">حالة ممتازة وخالٍ من أي عيوب أو سحب</option>
                                            <option value="minor_notes">حالة مقبولة مع ملاحظات نسجية بسيطة</option>
                                        </select>
                                    </div>
                                </div>

                                <div style="margin-bottom: 1.25rem;">
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        ملاحظات الاستلام والفحص:
                                    </label>
                                    <textarea name="receipt_notes" class="form-control" rows="3" 
                                              placeholder="تم استلام القماش في المشغل بمطابقة تامة للون والمقاس المطلوب..."><?= htmlspecialchars($_POST['receipt_notes'] ?? '') ?></textarea>
                                </div>

                                <div style="display: flex; gap: 0.75rem; align-items: center;">
                                    <button type="submit" class="btn btn-success" style="font-size: 0.88rem; padding: 0.65rem 1.5rem; font-weight: 700; background: #059669; border-color: #059669; color: #fff;">
                                        <i class="fas fa-check-circle"></i> تأكيد الاستلام وبدء مرحلة القص
                                    </button>
                                    <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">إلغاء</a>
                                </div>
                            </div>

                            <!-- Section B: Reject & Request Replacement Fields -->
                            <div id="rejectFieldsBox" style="display: <?= (($_POST['fabric_decision'] ?? '') === 'reject_fabric') ? 'block' : 'none' ?>;">
                                <div style="margin-bottom: 1.25rem; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; padding: 1rem;">
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #991B1B; display: block; margin-bottom: 0.4rem;">
                                        سبب رفض القماش (مطلوب وإلزامي للعميلة) <span style="color: #DC2626;">*</span>
                                    </label>
                                    <textarea name="rejection_reason" rows="3"
                                              class="form-control <?= isset($fieldErrors['rejection_reason']) ? 'is-invalid' : '' ?>"
                                              style="<?= isset($fieldErrors['rejection_reason']) ? 'border-color:#DC2626; background:#FFF;' : '' ?>"
                                              placeholder="مثال: الخامة لا تناسب قصة التصميم أو اللون مختلف أو الأمتار غير كافية..."><?= htmlspecialchars($_POST['rejection_reason'] ?? '') ?></textarea>
                                    <?php if (isset($fieldErrors['rejection_reason'])): ?>
                                        <div class="field-error-text" style="color: #DC2626; font-size: 0.78rem; margin-top: 0.35rem; font-weight: 700;">
                                            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($fieldErrors['rejection_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <small style="display: block; margin-top: 0.4rem; color: #7F1D1D; font-size: 0.76rem;">
                                        سيصل هذا التوضيح فوراً في إشعار للعميلة وتظهر لها شاشة اختيار قماش بديل، مع الاحتفاظ بسجل القماش الحالي دون فقدان بيانات الطلب.
                                    </small>
                                </div>

                                <div style="display: flex; gap: 0.75rem; align-items: center;">
                                    <button type="submit" class="btn btn-danger" style="font-size: 0.88rem; padding: 0.65rem 1.5rem; font-weight: 700; background: #DC2626; border-color: #DC2626; color: #fff;">
                                        <i class="fas fa-paper-plane"></i> تأكيد أن القماش غير مناسب وإشعار العميلة
                                    </button>
                                    <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">إلغاء</a>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>

                <?php if (!empty($fabricHistoryList)): ?>
                    <div class="detail-panel">
                        <div class="detail-panel-header">
                            <div class="detail-panel-title">
                                <i class="fas fa-clock-rotate-left" style="color: #612147;"></i>
                                <span>سجل الأقمشة المرتبطة بهذا الطلب (الحالي والمستبدل)</span>
                            </div>
                        </div>
                        <div class="detail-panel-body" style="padding: 1rem;">
                            <?php foreach ($fabricHistoryList as $fh): ?>
                                <div style="border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem 1rem; margin-bottom: 0.6rem; background: <?= $fh['is_active'] ? '#F0FDF4' : '#F8FAFC' ?>;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                        <strong style="color: #0F172A; font-size: 0.88rem;">
                                            <?= htmlspecialchars($fh['fabric_name'] ?? 'قماش') ?> — <?= htmlspecialchars($fh['shop_name'] ?? '') ?>
                                            (<?= (float)$fh['meters_ordered'] ?> م)
                                        </strong>
                                        <?= renderUnifiedFabricStatus($fh['status'], true) ?>
                                    </div>
                                    <?php if (!empty($fh['rejection_reason'])): ?>
                                        <div style="margin-top: 0.4rem; font-size: 0.8rem; color: #B91C1C;">
                                            <strong>سبب الرفض/التغيير:</strong> <?= htmlspecialchars($fh['rejection_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        </div>

        <!-- Left Column: Customer & Meta Snapshot -->
        <div class="two-col-side">
            <?php if ($selectedOrder): ?>
                
                <div class="detail-panel">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-user-circle" style="color: var(--color-primary);"></i>
                            <span>بيانات العميلة والطلب</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">العميلة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['customer_name']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">الهاتف:</span>
                                <strong><bdi><?= htmlspecialchars($selectedOrder['customer_phone']) ?></bdi></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">نوع القطعة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['item_type']) ?></strong>
                            </div>
                        </div>

                        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed #E2E8F0;">
                            <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.82rem;">
                                <i class="fas fa-eye"></i> تفاصيل الطلب الكاملة
                            </a>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

<script>
function toggleFabricDecision(val) {
    const confirmBox = document.getElementById('confirmFieldsBox');
    const rejectBox = document.getElementById('rejectFieldsBox');
    const isReject = (val === 'reject_fabric');

    if (confirmBox) {
        confirmBox.style.display = isReject ? 'none' : 'block';
        confirmBox.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = isReject;
        });
    }
    if (rejectBox) {
        rejectBox.style.display = isReject ? 'block' : 'none';
        rejectBox.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = !isReject;
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const checked = document.querySelector('input[name="fabric_decision"]:checked');
    toggleFabricDecision(checked ? checked.value : 'confirm_receipt');
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
