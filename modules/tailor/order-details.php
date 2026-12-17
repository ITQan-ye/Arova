<?php
/**
 * AROVA — Tailor Portal: Full Order Details & Timeline
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: orders.php");
    exit;
}

// Fetch Order
$stmt = $db->prepare("
    SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, u_cust.email AS customer_email,
           d.title AS design_title, d.primary_image AS catalog_design_image, d.base_price AS design_base_price,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, fs.shop_name AS fabric_shop_name,
           ofb.id AS order_fabric_id, ofb.status AS fabric_order_status, ofb.total_price AS fabric_total_price,
           ofb.meters_ordered AS fabric_meters_ordered, ofb.shop_settlement_status, ofb.shop_settled_at,
           ofb.rejection_reason AS fabric_rejection_reason,
           od.meters_required, od.tailoring_specs, od.special_instructions
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN designs d ON o.design_id = d.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    LEFT JOIN order_details od ON o.id = od.order_id
    WHERE o.id = ? AND o.tailor_id = ?
");
$stmt->execute([$orderId, $tailorId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو غير مرتبط بخياطكِ.';
    header("Location: orders.php");
    exit;
}

// Handle Quick Execution Stage Click from Interactive Stepper
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'quick_stage_update') {
    $chosenKey = trim($_POST['execution_stage'] ?? '');
    $res = updateTailorOrderExecutionStage($db, $order, (int)$tailorId, (int)$userId, $chosenKey);
    if ($res['success']) {
        $_SESSION['flash_success'] = 'تم تحديث مرحلة الطلب إلى: ' . $res['stage_label'] . ' وإشعار العميلة.';
    } else {
        $_SESSION['flash_error'] = $res['error'] ?? 'تعذر تحديث المرحلة.';
    }
    header("Location: order-details.php?id=" . $orderId);
    exit;
}

// Handle direct settlement of active fabric to fabric shop
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'settle_fabric_shop') {
    $ofIdPost = (int)($_POST['order_fabric_id'] ?? 0);
    $settleNote = trim($_POST['settlement_note'] ?? 'سداد قيمة القماش لمتجر الأقمشة');
    $res = settleOrderFabricToShop($db, $ofIdPost, (int)$tailorId, (int)$userId, $settleNote);
    if ($res['success']) {
        $_SESSION['flash_success'] = "تم تسديد مبلغ (" . formatPrice((float)$res['amount']) . ") لمتجر ({$res['shop_name']}) وتوثيق السداد بنجاح.";
    } else {
        $_SESSION['flash_error'] = $res['error'] ?? 'تعذر تسجيل عملية التسديد.';
    }
    header("Location: order-details.php?id=" . $orderId);
    exit;
}

$fabricHistoryList = getOrderFabricsWithHistory($db, $orderId);

// Fetch Measurements linked to this order or customer
$mStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
$mStmt->execute([$orderId]);
$measurements = $mStmt->fetch(PDO::FETCH_ASSOC);

if (!$measurements) {
    $mStmt = $db->prepare("SELECT * FROM measurements WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    $mStmt->execute([$order['customer_id']]);
    $measurements = $mStmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch Payments for this order
$pStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC");
$pStmt->execute([$orderId]);
$payments = $pStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Attached Order Images (references/sketches uploaded by customer)
$oiStmt = $db->prepare("SELECT * FROM order_images WHERE order_id = ? ORDER BY id ASC");
$oiStmt->execute([$orderId]);
$orderImages = $oiStmt->fetchAll(PDO::FETCH_ASSOC);

$totalPaid = 0.0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid' && ($p['payment_for'] ?? 'tailoring') === 'tailoring') {
        $totalPaid += (float)$p['amount'];
    }
}
$finalPrice = (float)($order['tailoring_price'] ?? 0);
$activeFabricCost = ($order['fabric_source'] === 'shop_purchase'
    && !empty($order['order_fabric_id'])
    && !in_array($order['fabric_order_status'] ?? '', ['rejected_by_tailor', 'cancelled', 'replaced'], true))
    ? (float)($order['fabric_total_price'] ?? 0)
    : 0.0;
$totalOrderDue = $finalPrice + $activeFabricCost;
$remainingBalance = max(0, $totalOrderDue - $totalPaid);

// Fetch History Logs
$hStmt = $db->prepare("
    SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
    FROM order_status_history h
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE h.order_id = ?
    ORDER BY h.id ASC
");
$hStmt->execute([$orderId]);
$history = $hStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'orders';
$pageTitle = 'تفاصيل الطلب: ' . htmlspecialchars($order['order_number']);
$pageSubtitle = 'متابعة المواصفات والمقاسات ومسار التنفيذ والمدفوعات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => htmlspecialchars($order['order_number']), 'url' => '']
];

$pageBadgeHtml = renderTailorOrderStatusBadge($order['status']);
$pageActions = '';

if ($order['status'] === 'pending_tailor_review') {
    $pageActions .= '<a href="order-review.php?id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="مراجعة وقبول الطلب"><i class="fas fa-signature"></i></a>';
}
if (in_array($order['status'], ['accepted', 'awaiting_appointment', 'appointment_confirmed', 'revision_requested'])) {
    $pageActions .= '<a href="document-visit.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="توثيق ومراجعة المقاسات والتسعير"><i class="fas fa-ruler-combined"></i></a>';
}
if (!in_array($order['status'], ['pending_tailor_review', 'rejected', 'cancelled', 'completed'], true)) {
    $pageActions .= '<a href="confirm-fabric.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-success" title="استلام / اعتماد أو رفض القماش"><i class="fas fa-scroll"></i></a>';
}
if (in_array($order['status'], ['approved', 'awaiting_fabric', 'ready_to_start', 'in_progress', 'ready_for_fitting'])) {
    $pageActions .= '<a href="execution.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="تحديث مرحلة الخياطة"><i class="fas fa-scissors"></i></a>';
}
$pageActions .= '<a href="record-payment.php?order_id=' . $order['id'] . '" class="btn-icon-only" title="تسجيل سند قبض"><i class="fas fa-hand-holding-dollar"></i></a>';
$pageActions .= '<button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة تفاصيل الطلب"><i class="fas fa-print"></i></button>';
$pageActions .= '<a href="orders.php" class="btn-icon-only" title="رجوع للقائمة"><i class="fas fa-arrow-right"></i></a>';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if ($order['status'] === 'revision_requested'): ?>
    <div class="detail-panel" style="border: 2px solid #DC2626; background: #FEF2F2; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-circle-exclamation"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #991B1B;">طلبت العميلة مراجعة وتعديل على بنود الطلب أو السعر!</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #7F1D1D; line-height: 1.5;">
                        يرجى مراجعة ملاحظات العميلة أدناه وتعديل السعر أو المقاسات لإرسالها للاعتماد مجدداً.
                    </p>
                </div>
            </div>
            <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #DC2626; border-color: #DC2626; font-weight: 700; padding: 0.55rem 1.25rem;">
                <i class="fas fa-ruler-combined"></i> تعديل المقاسات والسعر
            </a>
        </div>
    </div>
<?php elseif ($order['status'] === 'awaiting_customer_approval'): ?>
    <div class="detail-panel" style="border: 1px solid #F59E0B; background: #FFFBEB; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.85rem;">
            <div style="width: 38px; height: 38px; border-radius: 50%; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <strong style="color: #92400E; display: block; font-size: 0.95rem;">الطلب بانتظار اعتماد العميلة</strong>
                <span style="color: #78350F; font-size: 0.85rem;">تم إرسال المقاسات والتسعير وموعد التسليم للعميلة للاعتماد النهائي. ستصلكِ إشعار فور موافقتها للبدء في التفصيل.</span>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Interactive Status & Tracking Stepper (matches Customer Tracking Bar) -->
<div style="background: #FFFFFF; border: 1px solid <?= ($order['status'] === 'rejected') ? '#FECACA' : '#E2E8F0' ?>; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem;">
        <div>
            <span style="font-size: 0.82rem; color: #64748B;">شريط متابعة وتحديث مراحل الطلب:</span>
            <span style="font-size: 1.05rem; font-weight: 800; color: #1E293B; margin-right: 0.35rem;"><?= htmlspecialchars($order['order_number']) ?></span>
        </div>
        <div style="display: flex; gap: 0.45rem; align-items: center;">
            <?= renderTailorOrderStatusBadge($order['status']) ?>
            <!-- <?php if (!in_array($order['status'], ['rejected', 'cancelled'], true)): ?>
                <span class="badge badge-info"><?= renderTailorExecutionStageLabel($order['execution_stage']) ?></span>
            <?php endif; ?> -->
        </div>
    </div>

    <?php if ($order['status'] === 'rejected'): ?>
        <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; padding: 1rem; color: #991B1B; font-size: 0.88rem;">
            <i class="fas fa-ban"></i> <strong>الطلب مرفوض / معتذر عنه:</strong> <?= htmlspecialchars($order['rejection_reason'] ?: 'تم الاعتذار عن تنفيذ الطلب.') ?>
        </div>
    <?php elseif ($order['status'] === 'cancelled'): ?>
        <div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; padding: 1rem; color: #475569; font-size: 0.88rem;">
            <i class="fas fa-circle-xmark"></i> <strong>هذا الطلب ملغي.</strong>
        </div>
    <?php else: ?>
        <?php
        $ordGate = canTailorStartExecution($db, $order);
        $sts = $order['status'];
        $stg = $order['execution_stage'];
        $tIdx = 1;
        if ($sts === 'pending_tailor_review') $tIdx = 2;
        elseif (in_array($sts, ['accepted', 'awaiting_appointment', 'appointment_confirmed', 'visit_completed', 'revision_requested'], true)) $tIdx = 3;
        elseif ($sts === 'awaiting_customer_approval') $tIdx = 4;
        elseif (in_array($sts, ['approved', 'awaiting_fabric'], true)) $tIdx = 5;
        elseif ($sts === 'ready_to_start' || ($sts === 'in_progress' && $stg === 'cutting')) $tIdx = 6;
        elseif ($sts === 'in_progress' && $stg === 'sewing') $tIdx = 7;
        elseif (in_array($sts, ['ready_for_fitting', 'alteration_requested'], true) || $stg === 'fitting') $tIdx = 8;
        elseif ($sts === 'in_progress' && $stg === 'final_finishing') $tIdx = 9;
        elseif ($sts === 'ready_for_delivery') $tIdx = 10;
        elseif ($sts === 'completed') $tIdx = 12;

        $fabReceived = ($order['fabric_order_status'] ?? '') === 'received_by_tailor' || $ordGate['allowed'];
        ?>
        <form method="POST" action="order-details.php?id=<?= (int)$order['id'] ?>">
            <?= getCsrfField() ?>
            <input type="hidden" name="action" value="quick_stage_update">
            <ol class="order-stepper order-stepper-interactive">
                <li class="order-step completed">
                    <span class="step-circle" title="تم تقديم الطلب من العميلة"><i class="fas fa-check"></i></span>
                    <div class="step-label">1. تقديم الطلب</div>
                </li>
                <li class="order-step <?= $tIdx > 2 ? 'completed' : ($tIdx === 2 ? 'current' : '') ?>">
                    <a href="order-review.php?id=<?= (int)$order['id'] ?>" class="step-circle step-circle-btn" title="<?= $sts === 'pending_tailor_review' ? 'مراجعة وقبول أو رفض الطلب' : 'تفاصيل مراجعة الطلب' ?>">
                        <i class="fas <?= $tIdx > 2 ? 'fa-check' : 'fa-handshake' ?>"></i>
                    </a>
                    <div class="step-label">2. قبول الخياط</div>
                </li>
                <li class="order-step <?= $tIdx > 3 ? 'completed' : ($tIdx === 3 ? 'current' : '') ?>">
                    <a href="document-visit.php?order_id=<?= (int)$order['id'] ?>" class="step-circle step-circle-btn" title="توثيق المقاسات والتسعير النهائي">
                        <i class="fas <?= $tIdx > 3 ? 'fa-check' : 'fa-ruler-combined' ?>"></i>
                    </a>
                    <div class="step-label">3. المقاسات والسعر</div>
                </li>
                <li class="order-step <?= $tIdx > 4 ? 'completed' : ($tIdx === 4 ? 'current' : '') ?>">
                    <span class="step-circle" title="اعتماد العميلة للتسعير والمقاسات"><i class="fas <?= $tIdx > 4 ? 'fa-check' : 'fa-signature' ?>"></i></span>
                    <div class="step-label">4. اعتماد العميلة</div>
                </li>
                <li class="order-step <?= ($fabReceived && $tIdx >= 5) ? 'completed' : ($tIdx === 5 ? 'current' : '') ?>">
                    <a href="confirm-fabric.php?order_id=<?= (int)$order['id'] ?>" class="step-circle step-circle-btn" title="فحص وتأكيد استلام القماش أو رفضه">
                        <i class="fas <?= ($fabReceived && $tIdx >= 5) ? 'fa-check' : 'fa-scroll' ?>"></i>
                    </a>
                    <div class="step-label">5. استلام القماش</div>
                </li>
                <?php
                $execStepKeys = ['cutting', 'sewing', 'fitting', 'final_finishing', 'ready_for_delivery', 'completed'];
                foreach ($execStepKeys as $idxOffset => $ek):
                    $sNum = $idxOffset + 6;
                    $meta = TAILOR_EXECUTION_CHOICES[$ek];
                    $isDone = ($tIdx > $sNum || $sts === 'completed');
                    $isCur  = ($tIdx === $sNum && $sts !== 'completed');
                    $locked = !$ordGate['allowed'];
                    $cls = trim(($isDone ? 'completed' : ($isCur ? 'current' : '')) . ($locked ? ' is-locked' : ''));
                ?>
                    <li class="order-step <?= $cls ?>">
                        <button type="submit"
                                name="execution_stage"
                                value="<?= htmlspecialchars($ek) ?>"
                                class="step-circle step-circle-btn"
                                <?= $locked ? 'disabled' : '' ?>
                                title="<?= $locked ? 'يتفعل بعد اعتماد العميلة وتأكيد استلام القماش' : ('اضغط لتعديل الحالة إلى: ' . htmlspecialchars($meta['short'])) ?>">
                            <i class="fas <?= $isDone ? 'fa-check' : htmlspecialchars($meta['icon']) ?>"></i>
                        </button>
                        <div class="step-label"><?= $sNum ?>. <?= htmlspecialchars($meta['short']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="stepper-interactive-hint">
                <i class="fas fa-hand-pointer" style="color: var(--color-primary);"></i>
                <span>اضغطي على أيقونة أي مرحلة متاحة للتنفيذ أو التعديل لتحديث حالة الطلب فوراً</span>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="two-col-layout">
    
    <!-- Right Main Column -->
    <div class="two-col-main">
        
        <!-- Order Header Panel -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-vest" style="color: var(--color-primary);"></i>
                    <span>مواصفات القطعة والتصميم</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    <div style="width: 140px; height: 160px; border-radius: 8px; overflow: hidden; background: #fff; border: 1px solid #CBD5E1; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <?php 
                        $mainDisplayImg = '';
                        if (!empty($order['catalog_design_image'])) {
                            $mainDisplayImg = designImageUrl($order['catalog_design_image']);
                        } elseif (!empty($orderImages)) {
                            $mainDisplayImg = uploadUrl($orderImages[0]['image_path']);
                        }
                        ?>
                        <?php if (!empty($mainDisplayImg)): ?>
                            <a href="<?= htmlspecialchars($mainDisplayImg) ?>" target="_blank" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                                <img src="<?= htmlspecialchars($mainDisplayImg) ?>" alt="تصميم الموديل" style="max-width: 100%; max-height: 100%; object-fit: contain; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                            </a>
                        <?php else: ?>
                            <div style="text-align: center; color: #94A3B8; font-size: 0.75rem;">
                                <i class="fas fa-image" style="font-size: 2rem;"></i>
                                <div>بدون صورة</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 220px;">
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: #1E293B; margin: 0 0 0.5rem 0;">
                            <?= htmlspecialchars($order['item_type']) ?>
                        </h3>
                        <?php if (!empty($order['design_title'])): ?>
                            <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700; margin-bottom: 0.5rem;">
                                التصميم الأصلي: <?= htmlspecialchars($order['design_title']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($orderImages)): ?>
                            <div style="margin-top: 0.5rem;">
                                <span style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 0.35rem;">مرفقات صور العميلة (<?= count($orderImages) ?>):</span>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php foreach ($orderImages as $oi): 
                                        $oiUrl = uploadUrl($oi['image_path']);
                                    ?>
                                        <a href="<?= htmlspecialchars($oiUrl) ?>" target="_blank" style="border: 1px solid #CBD5E1; border-radius: 4px; overflow: hidden; display: inline-block;" title="<?= htmlspecialchars($oi['caption'] ?? 'صورة مرفقة') ?>">
                                            <img src="<?= htmlspecialchars($oiUrl) ?>" alt="" style="width: 48px; height: 48px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($orderImages)): ?>
                            <div style="margin-top: 0.5rem;">
                                <span style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 0.35rem;">مرفقات صور العميلة (<?= count($orderImages) ?>):</span>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php foreach ($orderImages as $oi): 
                                        $oiUrl = uploadUrl($oi['image_path']);
                                    ?>
                                        <a href="<?= htmlspecialchars($oiUrl) ?>" target="_blank" style="border: 1px solid #CBD5E1; border-radius: 4px; overflow: hidden; display: inline-block;" title="<?= htmlspecialchars($oi['caption'] ?? 'صورة مرفقة') ?>">
                                            <img src="<?= htmlspecialchars($oiUrl) ?>" alt="" style="width: 48px; height: 48px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem; font-size: 0.82rem; margin-top: 0.75rem;">
                            <div><span style="color:#64748B;">مرحلة التنفيذ:</span> <strong style="<?= $order['status'] === 'rejected' ? 'color:#DC2626;' : '' ?>"><?= $order['status'] === 'rejected' ? 'مرفوض / معتذر عنه' : renderTailorExecutionStageLabel($order['execution_stage']) ?></strong></div>
                            <div><span style="color:#64748B;">تاريخ التسليم:</span> <strong><?= $order['delivery_date'] ? date('Y-m-d', strtotime($order['delivery_date'])) : 'قيد التحديد' ?></strong></div>
                            <div><span style="color:#64748B;">تاريخ الإنشاء:</span> <span><?= date('Y-m-d', strtotime($order['created_at'])) ?></span></div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($order['notes'])): ?>
                    <div style="margin-top: 1.25rem; border-top: 1px dashed #E2E8F0; padding-top: 0.85rem;">
                        <strong style="font-size: 0.85rem; color: #1E293B; display: block; margin-bottom: 0.35rem;">
                            <i class="fas fa-comment-dots" style="color: var(--color-primary);"></i> ملاحظات العميلة على الموديل:
                        </strong>
                        <div style="background: #F8FAFC; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.85rem; color: #334155; line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($order['notes'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Measurements Section -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: var(--color-primary);"></i>
                    <span>المقاسات الموثقة للعميلة</span>
                </div>
                <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.76rem; padding: 0.25rem 0.65rem;">
                    <i class="fas fa-pen-ruler"></i> تحديث المقاسات
                </a>
            </div>
            <div class="detail-panel-body" style="padding: 1rem;">
                <?php if ($measurements): ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.65rem;">
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الصدر</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['bust'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الخصر</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['waist'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الورك</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['hips'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">طول الفستان</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['dress_length'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">عرض الكتف</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['shoulder_width'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">طول الأكمام</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['sleeve_length'] ?? 0) ?> سم</strong>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 1.5rem 0; color: #94A3B8;">
                        <i class="fas fa-ruler" style="font-size: 1.75rem; color: #CBD5E1; margin-bottom: 0.35rem;"></i>
                        <p style="margin: 0; font-size: 0.84rem;">لم يتم تسجيل مقاسات دقيقة بعد. يمكنكِ توثيقها أثناء الزيارة الميدانية.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fabric & Supply Info -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: var(--color-primary);"></i>
                    <span>بيانات ومسار القماش</span>
                </div>
                <a href="confirm-fabric.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.76rem; padding: 0.25rem 0.65rem;">
                    <i class="fas fa-check"></i> استلام / اعتماد أو رفض القماش
                </a>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem;">
                    <div>
                        <span style="color: #64748B;">المسار المحدد:</span>
                        <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                            <?= ($order['fabric_source'] ?? '') === 'shop_purchase' ? 'شراء وتوريد من متجر أقمشة' : 'العميلة توفر القماش الخاص بها' ?>
                        </div>
                    </div>
                    <?php if (!empty($order['fabric_name'])): ?>
                        <div>
                            <span style="color: #64748B;">اسم القماش والمتجر:</span>
                            <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                                <?= htmlspecialchars($order['fabric_name']) ?> (<?= htmlspecialchars($order['fabric_shop_name'] ?: 'متجر المنصة') ?>)
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['fabric_order_status'])): ?>
                        <div>
                            <span style="color: #64748B;">حالة القماش الحالية:</span>
                            <div style="margin-top: 0.2rem;">
                                <?= renderUnifiedFabricStatus($order['fabric_order_status'], true) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($activeFabricCost > 0): ?>
                        <div>
                            <span style="color: #64748B;">تكلفة القماش وحساب المتجر:</span>
                            <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                <span style="color: #059669;"><?= formatPrice($activeFabricCost) ?></span>
                                <?= renderShopSettlementBadge($order['shop_settlement_status'] ?? 'unpaid') ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div>
                        <span style="color: #64748B;">الكمية المطلوبة:</span>
                        <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                            <?= !empty($order['fabric_meters_ordered']) ? (float)$order['fabric_meters_ordered'] . ' متر' : (!empty($order['meters_required']) ? (float)$order['meters_required'] . ' متر' : 'قيد التحديد في الزيارة') ?>
                        </div>
                    </div>
                </div>
                <?php if (!empty($fabricHistoryList) && count($fabricHistoryList) > 0): ?>
                    <div style="margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px dashed #E2E8F0;">
                        <div style="font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.4rem;">سجل الأقمشة والاستبدال لهذا الطلب:</div>
                        <?php foreach ($fabricHistoryList as $fh): ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.45rem 0.75rem; margin-bottom: 0.35rem; font-size: 0.78rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.4rem;">
                                <span><?= htmlspecialchars($fh['fabric_name'] ?? 'قماش') ?> (<?= htmlspecialchars($fh['shop_name'] ?? '') ?> — <?= (float)$fh['meters_ordered'] ?> م)
                                    <?php if (!empty($fh['rejection_reason'])): ?>
                                        <small style="color: #DC2626; display: block;">سبب الرفض: <?= htmlspecialchars($fh['rejection_reason']) ?></small>
                                    <?php endif; ?>
                                </span>
                                <?= renderUnifiedFabricStatus($fh['status'], true) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Audit Log History Timeline (Prominent & Detailed) -->
        <div class="detail-panel audit-log-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-timeline" style="color: var(--color-primary);"></i>
                    <span>سجل التحديثات والتوثيق الزمني الكامل</span>
                </div>
                <span class="badge badge-info"><?= count($history) ?> تحديث</span>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <?php if (empty($history)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1.5rem 0;">لا توجد سجلات تحديثات بعد.</p>
                <?php else: ?>
                    <div class="tracking-timeline">
                        <?php foreach (array_reverse($history) as $h): ?>
                            <div class="timeline-item done">
                                <div class="timeline-marker"><i class="fas fa-check"></i></div>
                                <div class="timeline-card" style="padding: 1rem 1.15rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.35rem;">
                                        <strong style="color: #0F172A; font-size: 0.96rem;"><?= htmlspecialchars($h['action_title']) ?></strong>
                                        <span style="font-size: 0.78rem; color: #64748B; background: #F1F5F9; padding: 2px 8px; border-radius: 4px;">
                                            <i class="fas fa-clock"></i> <?= date('Y-m-d — h:i A', strtotime($h['created_at'])) ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($h['new_status'])): ?>
                                        <div class="audit-status-transition">
                                            <?php if (!empty($h['old_status']) && $h['old_status'] !== 'none'): ?>
                                                <span><?= htmlspecialchars(TAILOR_ORDER_STATUS_LABELS[$h['old_status']] ?? $h['old_status']) ?></span>
                                                <i class="fas fa-arrow-left" style="color: #94A3B8;"></i>
                                            <?php endif; ?>
                                            <span style="color: var(--color-primary);"><?= htmlspecialchars(TAILOR_ORDER_STATUS_LABELS[$h['new_status']] ?? $h['new_status']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($h['notes'])): ?>
                                        <div style="font-size: 0.88rem; color: #334155; line-height: 1.65; margin: 0.45rem 0; background: #F8FAFC; padding: 0.65rem 0.85rem; border-radius: 6px;">
                                            <?= nl2br(htmlspecialchars($h['notes'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.76rem; color: #64748B;">
                                        <i class="fas fa-user-pen"></i> بواسطة: <strong><?= htmlspecialchars($h['changer_name'] ?: 'النظام') ?></strong>
                                        <?php if (!empty($h['changer_role'])): ?>
                                            (<?= htmlspecialchars(ROLE_LABELS_AR[$h['changer_role']] ?? $h['changer_role']) ?>)
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Status, Customer & Financials -->
    <div class="two-col-side">
        
        <!-- Status & Execution Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-info-circle" style="color: var(--color-primary);"></i>
                    <span>حالة الطلب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="text-align: center; margin-bottom: 0.85rem; padding-bottom: 0.85rem; border-bottom: 1px solid #F1F5F9;">
                    <div style="font-size: 0.76rem; color: #64748B;">الحالة العامة:</div>
                    <div style="margin-top: 0.35rem;"><?= renderTailorOrderStatusBadge($order['status']) ?></div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">مرحلة التنفيذ:</span>
                        <strong style="color: <?= $order['status'] === 'rejected' ? '#DC2626' : '#1E293B' ?>;"><?= $order['status'] === 'rejected' ? 'مرفوض / معتذر عنه' : renderTailorExecutionStageLabel($order['execution_stage']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">موعد التسليم:</span>
                        <strong><?= $order['delivery_date'] ? date('Y-m-d', strtotime($order['delivery_date'])) : 'قيد التحديد' ?></strong>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                    <?php if (in_array($order['status'], ['approved', 'in_progress', 'ready_to_start', 'ready_for_fitting'])): ?>
                        <a href="execution.php?order_id=<?= $order['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                            <i class="fas fa-scissors"></i> تحديث مرحلة الخياطة
                        </a>
                    <?php endif; ?>

                    <?php if (in_array($order['status'], ['accepted', 'awaiting_appointment'])): ?>
                        <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-warning btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                            <i class="fas fa-ruler-combined"></i> توثيق الزيارة والمقاسات
                        </a>
                    <?php endif; ?>

                    <a href="record-payment.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                        <i class="fas fa-hand-holding-dollar"></i> تسجيل سند قبض
                    </a>
                </div>
            </div>
        </div>

        <!-- Customer Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-user-circle" style="color: var(--color-primary);"></i>
                    <span>بيانات العميلة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div>
                        <div style="font-size: 0.74rem; color: #64748B;">الاسم الكامل:</div>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($order['customer_name']) ?></strong>
                    </div>
                    <div>
                        <div style="font-size: 0.74rem; color: #64748B;">رقم الهاتف:</div>
                        <strong><bdi><?= htmlspecialchars($order['customer_phone']) ?></bdi></strong>
                    </div>
                </div>

                <div style="margin-top: 0.85rem; padding-top: 0.65rem; border-top: 1px dashed #E2E8F0;">
                    <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.8rem;">
                        <i class="fas fa-phone"></i> اتصال هاتفي
                    </a>
                </div>
            </div>
        </div>

        <!-- Financial Breakdown Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                    <span>المالية والمقبوضات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.85rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">أجرة الخياطة:</span>
                        <strong style="color: #1E293B;"><?= formatPrice($finalPrice) ?></strong>
                    </div>
                    <?php if ($activeFabricCost > 0): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">قيمة القماش (للمتجر):</span>
                            <strong style="color: #0284C7;"><?= formatPrice($activeFabricCost) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; border-top: 1px dashed #E2E8F0; padding-top: 0.35rem;">
                        <span style="color: #64748B; font-weight: 700;">الإجمالي على العميلة:</span>
                        <strong style="color: #0F172A;"><?= formatPrice($totalOrderDue) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">المقبوض من العميلة:</span>
                        <strong style="color: #059669;"><?= formatPrice($totalPaid) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px dashed #E2E8F0; padding-top: 0.4rem;">
                        <span style="color: #64748B;">المتبقي عند العميلة (لك):</span>
                        <strong style="color: <?= $remainingBalance > 0 ? '#DC2626' : '#059669' ?>;"><?= formatPrice($remainingBalance) ?></strong>
                    </div>
                </div>

                <a href="record-payment.php?order_id=<?= $order['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem; display: block; margin-bottom: 0.65rem;">
                    <i class="fas fa-plus"></i> تسجيل قبض من العميلة
                </a>

                <?php if ($activeFabricCost > 0 && !empty($order['order_fabric_id'])): ?>
                    <div style="border-top: 1px solid #E2E8F0; padding-top: 0.75rem; margin-top: 0.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-size: 0.78rem; color: #64748B;">حساب متجر الأقمشة:</span>
                            <?= renderShopSettlementBadge($order['shop_settlement_status'] ?? 'unpaid') ?>
                        </div>
                        <?php if (($order['shop_settlement_status'] ?? 'unpaid') === 'unpaid'): ?>
                            <form method="POST" action="" onsubmit="return confirm('تأكيد تسجيل تسديد قيمة القماش (<?= htmlspecialchars(formatPrice($activeFabricCost)) ?>) إلى متجر الأقمشة الآن؟');">
                                <?= getCsrfField() ?>
                                <input type="hidden" name="action" value="settle_fabric_shop">
                                <input type="hidden" name="order_fabric_id" value="<?= (int)$order['order_fabric_id'] ?>">
                                <input type="text" name="settlement_note" class="form-control" placeholder="بيان السداد (نقداً / حوالة...)" style="font-size: 0.78rem; padding: 0.35rem 0.55rem; margin-bottom: 0.45rem;">
                                <button type="submit" class="btn btn-outline-secondary btn-sm" style="width: 100%; font-size: 0.8rem; font-weight: 700; color: #059669; border-color: #059669;">
                                    <i class="fas fa-money-bill-transfer"></i> تسديد قيمة القماش للمتجر
                                </button>
                            </form>
                        <?php else: ?>
                            <div style="font-size: 0.75rem; color: #065F46; background: #ECFDF5; border-radius: 5px; padding: 0.45rem 0.65rem;">
                                <i class="fas fa-check-circle"></i> تم التسديد للمتجر <?= !empty($order['shop_settled_at']) ? '(' . date('Y-m-d', strtotime($order['shop_settled_at'])) . ')' : '' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
