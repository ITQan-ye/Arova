<?php
/**
 * AROVA — Fabric Shop Portal: Supply Order Details & Delivery Handover
 * Review order, update preparation status, and document fabric handover to tailor
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../../includes/tailor-helpers.php';

$ofId = (int)($_GET['id'] ?? 0);

// Fetch Supply Order Details
$stmt = $db->prepare("
    SELECT of.*, o.order_number, o.item_type, o.status AS main_order_status,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, f.price_per_meter, f.image_path AS fabric_image,
           t.shop_name AS tailor_shop_name, t.city AS tailor_city, t.address AS tailor_address,
           u_tailor.full_name AS tailor_owner, u_tailor.phone_number AS tailor_phone,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM order_fabrics of
    JOIN orders o ON of.order_id = o.id
    JOIN fabrics f ON of.fabric_id = f.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN users u_tailor ON t.user_id = u_tailor.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u_cust ON c.user_id = u_cust.id
    WHERE of.id = ? AND of.shop_id = ?
");
$stmt->execute([$ofId, $shopId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'طلب التوريد المطلوب غير موجود.';
    header("Location: orders.php");
    exit;
}

// Handle Status Updates (from either Interactive Stepper icons or Sidebar Select Form)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = trim($_POST['status'] ?? '');
    $notes = trim($_POST['delivery_notes'] ?? '');

    $updRes = updateShopFabricOrderStatus($db, $ofId, $order, (int)$shopId, (string)($shop['shop_name'] ?? 'المتجر'), (int)$userId, $newStatus, $notes);
    if (!$updRes['success']) {
        $_SESSION['flash_error'] = $updRes['error'] ?? 'حالة غير صالحة.';
    } else {
        if (empty($updRes['history_saved'])) {
            $_SESSION['flash_error'] = 'تم تحديث حالة القماش ولكن تعذر حفظ سجل التغيير في القاعدة.';
        } else {
            $_SESSION['flash_success'] = 'تم تحديث حالة تجهيز وإرسال القماش بنجاح وإشعار الخياط والعميلة فورياً!';
        }
    }
    header("Location: order-details.php?id=" . $ofId);
    exit;
}

$activeMenu = 'orders';
$pageTitle = 'تفاصيل إذن صرف وتوريد قماش #' . $ofId;
$pageSubtitle = 'إدارة قص وتجهيز وتسليم القماش للخياط للطلب رقم ' . htmlspecialchars($order['order_number']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التوريد', 'url' => 'orders.php'],
    ['title' => 'إذن صرف #' . $ofId, 'url' => '']
];

// Fetch Fabric Supply Status History
$fabricHistory = [];
try {
    $histStmt = $db->prepare("
        SELECT h.*, u.full_name AS changed_by_name, u.role AS changed_by_role
        FROM fabric_order_status_history h
        LEFT JOIN users u ON h.changed_by = u.id
        WHERE h.order_fabric_id = ?
        ORDER BY h.created_at DESC, h.id DESC
    ");
    $histStmt->execute([$ofId]);
    $fabricHistory = $histStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("[AVORA Shop Order History] " . $e->getMessage());
}

$pageActions = '
    <button type="submit" form="orderStatusForm" class="btn-icon-only btn-success" title="حفظ وتحديث الحالة"><i class="fas fa-save"></i></button>
    <button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة إذن الصرف والتسليم"><i class="fas fa-print"></i></button>
    <a href="orders.php" class="btn-icon-only" title="رجوع"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Fabric & Order Specs -->
    <div class="two-col-main">

        <!-- Interactive Fabric Supply Tracking Stepper (matches Customer Tracking Bar) -->
        <div style="background: #FFFFFF; border: 1px solid <?= in_array($order['status'], ['rejected_by_tailor', 'cancelled'], true) ? '#FECACA' : '#E2E8F0' ?>; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem;">
                <div>
                    <span style="font-size: 0.82rem; color: #64748B;">شريط متابعة وتحديث حالة التوريد:</span>
                    <strong style="font-size: 1.05rem; color: #1E293B; margin-right: 0.35rem;">#SF-<?= str_pad((string)$ofId, 5, '0', STR_PAD_LEFT) ?></strong>
                </div>
                <?= renderUnifiedFabricStatus($order['status'], true) ?>
            </div>

            <?php if ($order['status'] === 'rejected_by_tailor'): ?>
                <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; padding: 1rem; color: #991B1B; font-size: 0.88rem;">
                    <i class="fas fa-triangle-exclamation"></i> <strong>رفض الخياط هذا القماش:</strong> <?= htmlspecialchars($order['rejection_reason'] ?? 'غير مناسب للتصميم') ?>
                </div>
            <?php elseif ($order['status'] === 'cancelled' || $order['status'] === 'replaced'): ?>
                <div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; padding: 1rem; color: #475569; font-size: 0.88rem;">
                    <i class="fas fa-circle-info"></i> <strong>حالة الإذن:</strong> <?= htmlspecialchars(UNIFIED_FABRIC_STATUS_LABELS[$order['status']] ?? $order['status']) ?>
                </div>
            <?php else: ?>
                <?php
                $shopSteps = [
                    'awaiting_shop_review' => ['label' => '1. طلب جديد', 'icon' => 'fa-inbox'],
                    'awaiting_payment'     => ['label' => '2. بانتظار السداد', 'icon' => 'fa-file-invoice-dollar'],
                    'paid'                 => ['label' => '3. تم السداد', 'icon' => 'fa-coins'],
                    'preparing'            => ['label' => '4. القص والتجهيز', 'icon' => 'fa-scissors'],
                    'ready'                => ['label' => '5. جاهز للإرسال', 'icon' => 'fa-box'],
                    'sent_to_tailor'       => ['label' => '6. أُرسل للخياط', 'icon' => 'fa-truck-fast'],
                    'received_by_tailor'   => ['label' => '7. استلمه الخياط', 'icon' => 'fa-check-double'],
                ];
                $stepOrderMap = array_flip(array_keys($shopSteps));
                $curStepIdx = $stepOrderMap[$order['status']] ?? 0;
                $isFinalTailorDone = ($order['status'] === 'received_by_tailor');
                ?>
                <form method="POST" action="order-details.php?id=<?= (int)$ofId ?>">
                    <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    <ol class="order-stepper order-stepper-interactive">
                        <?php foreach ($shopSteps as $sKey => $sMeta):
                            $sIdx = $stepOrderMap[$sKey];
                            $isCompleted = ($sIdx < $curStepIdx || ($sKey === 'received_by_tailor' && $isFinalTailorDone));
                            $isCurrent = ($sIdx === $curStepIdx && !$isFinalTailorDone);
                            $isLockedTailorStep = ($sKey === 'received_by_tailor');
                            $cls = trim(($isCompleted ? 'completed' : ($isCurrent ? 'current' : '')) . ($isLockedTailorStep && !$isFinalTailorDone ? ' is-locked' : ''));
                        ?>
                            <li class="order-step <?= $cls ?>">
                                <?php if ($isLockedTailorStep): ?>
                                    <span class="step-circle" title="تتفعّل تلقائياً فور تأكيد الخياط استلام القماش بالمشغل">
                                        <i class="fas <?= $isCompleted ? 'fa-check' : htmlspecialchars($sMeta['icon']) ?>"></i>
                                    </span>
                                <?php else: ?>
                                    <button type="submit"
                                            name="status"
                                            value="<?= htmlspecialchars($sKey) ?>"
                                            class="step-circle step-circle-btn"
                                            title="اضغط لتحديث الحالة إلى: <?= htmlspecialchars(UNIFIED_FABRIC_STATUS_LABELS[$sKey] ?? $sMeta['label']) ?>">
                                        <i class="fas <?= $isCompleted ? 'fa-check' : htmlspecialchars($sMeta['icon']) ?>"></i>
                                    </button>
                                <?php endif; ?>
                                <div class="step-label"><?= htmlspecialchars($sMeta['label']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <div class="stepper-interactive-hint">
                        <i class="fas fa-hand-pointer" style="color: var(--color-primary);"></i>
                        <span>اضغط على أيقونة أي مرحلة من (1 إلى 6) لتحديث حالة التوريد وإشعار الخياط والعميلة مباشرة</span>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: #059669;"></i>
                    <span>بيانات القماش المطلوب قصه وتوريده</span>
                </h3>
                <div>
                    <?= renderUnifiedFabricStatus($order['status']) ?>
                </div>
            </div>

            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
                    <div style="width: 130px; height: 130px; border-radius: 8px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <?php if (!empty($order['fabric_image'])): ?>
                            <img src="<?= uploadUrl('fabrics/' . $order['fabric_image']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <i class="fas fa-scroll" style="font-size: 2.5rem; color: #94A3B8;"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div style="flex: 1; min-width: 240px;">
                        <h4 style="margin: 0 0 0.5rem; font-size: 1.1rem; font-weight: 800; color: #0F172A;">
                            <?= htmlspecialchars($order['fabric_name']) ?>
                        </h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.82rem;">
                            <div>
                                <span style="color: #64748B;">نوع النسيج:</span>
                                <strong><?= htmlspecialchars($order['fabric_type'] ?? '—') ?></strong>
                            </div>
                            <div>
                                <span style="color: #64748B;">اللون:</span>
                                <strong><?= htmlspecialchars($order['fabric_color'] ?? '—') ?></strong>
                            </div>
                            <div>
                                <span style="color: #64748B;">الكمية المطلوبة للقص:</span>
                                <strong style="color: #059669; font-size: 1rem;"><?= number_format((float)$order['meters_ordered'], 1) ?> متر</strong>
                            </div>
                            <div>
                                <span style="color: #64748B;">إجمالي القيمة:</span>
                                <strong style="color: #059669; font-size: 1rem;"><?= formatPrice((float)$order['total_price']) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1rem; font-size: 0.82rem; color: #334155; line-height: 1.6;">
                    <i class="fas fa-circle-info" style="color: #0284C7;"></i>
                    يرجى فحص ثنيات القماش وجودة الحواف والتأكد من قص الطول المطلوب بدقة (<strong><?= number_format((float)$order['meters_ordered'], 1) ?> م</strong>) وتغليفه بإحكام لتسليمه إلى مندوب التوصيل أو مندوب الخياط.
                </div>
            </div>
        </div>

        <!-- Prominent Fabric Status Audit Log -->
        <div class="detail-panel" style="margin-bottom: 1.25rem; border: 1px solid #CBD5E1;">
            <div class="detail-panel-header" style="background: #FAFAFA;">
                <h3 class="detail-panel-title">
                    <i class="fas fa-clock-rotate-left" style="color: var(--color-primary);"></i>
                    <span>سجل تحديثات وحالات التوريد</span>
                </h3>
                <span style="font-size: 0.74rem; color: #64748B;"><?= count($fabricHistory) ?> حركات موثقة</span>
            </div>
            <div class="detail-panel-body" style="padding: 1rem 1.25rem;">
                <?php if (empty($fabricHistory)): ?>
                    <div style="text-align: center; color: #94A3B8; font-size: 0.84rem; padding: 1.25rem 0;">
                        لا توجد تحديثات مسجلة لهذا الإذن حتى الآن.
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <?php foreach ($fabricHistory as $hist): ?>
                            <div style="padding: 0.75rem 0.9rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-right: 3px solid var(--color-primary); border-radius: 6px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.35rem;">
                                    <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                        <?php if (!empty($hist['old_status'])): ?>
                                            <?= renderUnifiedFabricStatus($hist['old_status'], true) ?>
                                            <i class="fas fa-arrow-left" style="font-size: 0.7rem; color: #94A3B8;"></i>
                                        <?php endif; ?>
                                        <?= renderUnifiedFabricStatus($hist['new_status'], true) ?>
                                    </div>
                                    <span style="font-size: 0.73rem; color: #64748B; direction: ltr;">
                                        <?= date('Y-m-d H:i', strtotime($hist['created_at'])) ?>
                                    </span>
                                </div>
                                <?php if (!empty($hist['notes'])): ?>
                                    <div style="font-size: 0.82rem; color: #334155; margin-bottom: 0.25rem;">
                                        <?= nl2br(htmlspecialchars($hist['notes'])) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 0.72rem; color: #64748B;">
                                    بواسطة: <strong><?= htmlspecialchars($hist['changed_by_name'] ?? 'النظام') ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Side Column: Delivery Actions & Counterparts -->
    <div class="two-col-side">
        
        <!-- Status Action Panel -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-truck-ramp-box" style="color: #059669;"></i>
                    <span>تحديث حالة التجهيز والتسليم</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 1rem;">
                <form method="POST" action="" id="orderStatusForm"> <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">مرحلة التوريد:</label>
                        <select name="status" class="form-control">
                            <option value="awaiting_shop_review" <?= $order['status'] === 'awaiting_shop_review' ? 'selected' : '' ?>>طلب جديد بانتظار مراجعة المتجر</option>
                            <option value="awaiting_payment" <?= $order['status'] === 'awaiting_payment' ? 'selected' : '' ?>>مؤكد التوفر وبانتظار السداد</option>
                            <option value="paid" <?= $order['status'] === 'paid' ? 'selected' : '' ?>>تم سداد قيمة القماش</option>
                            <option value="preparing" <?= $order['status'] === 'preparing' ? 'selected' : '' ?>>قيد القص والتجهيز بالمتجر</option>
                            <option value="ready" <?= $order['status'] === 'ready' ? 'selected' : '' ?>>جاهز للإرسال للخياط</option>
                            <option value="sent_to_tailor" <?= $order['status'] === 'sent_to_tailor' ? 'selected' : '' ?>>تم الإرسال إلى مشغل الخياط</option>
                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>إلغاء الطلب</option>
                        </select>
                        <?php if ($order['status'] === 'received_by_tailor'): ?>
                            <small style="display:block; margin-top:0.35rem; color:#059669; font-weight:700;">
                                <i class="fas fa-circle-check"></i> أكد الخياط استلام وفحص هذا القماش بنجاح.
                            </small>
                        <?php elseif ($order['status'] === 'rejected_by_tailor'): ?>
                            <small style="display:block; margin-top:0.35rem; color:#DC2626; font-weight:700;">
                                <i class="fas fa-triangle-exclamation"></i> رفض الخياط هذا القماش: <?= htmlspecialchars($order['rejection_reason'] ?? 'غير مناسب للتصميم') ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">ملاحظات التسليم / سند الاستلام:</label>
                        <textarea name="delivery_notes" rows="2" class="form-control" placeholder="رقم بوليصة الشحن أو اسم المستلم من المشغل..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.6rem; font-weight: 700;">
                        <i class="fas fa-check"></i> حفظ الحالة وتوثيق التسليم
                    </button>
                </form>
            </div>
        </div>

        <!-- Destination Tailor Details -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-scissors" style="color: #612147;"></i>
                    <span>الخياط المستلم للقماش</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; display: flex; flex-direction: column; gap: 0.5rem; padding: 1rem;">
                <div style="display: flex; justify-content: space-between;">
                    <span>اسم الخياط:</span>
                    <strong style="color: #612147;"><?= htmlspecialchars($order['tailor_shop_name'] ?? '—') ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>المسؤول:</span>
                    <strong><?= htmlspecialchars($order['tailor_owner'] ?? '—') ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>هاتف التواصل:</span>
                    <strong style="direction: ltr;"><?= htmlspecialchars($order['tailor_phone'] ?? '—') ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>العنوان:</span>
                    <span><?= htmlspecialchars(($order['tailor_city'] ?? '') . ' - ' . ($order['tailor_address'] ?? '')) ?></span>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

