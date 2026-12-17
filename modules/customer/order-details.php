<?php
/**
 * AROVA — Customer Portal: Order Comprehensive Details
 * Use Cases: UC-1.5 through UC-1.17
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header("Location: my-orders.php");
    exit;
}

// Fetch Order with Tailor and Design details (with strict ownership check)
$orderStmt = $db->prepare("
    SELECT o.*,
           t.id AS tailor_id, t.shop_name AS tailor_name, t.city AS tailor_city, t.address AS tailor_address, t.user_id AS tailor_user_id,
           u_t.phone_number AS tailor_phone, u_t.email AS tailor_email,
           d.title AS design_title, d.primary_image AS design_image, d.description AS design_summary
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN users u_t ON t.user_id = u_t.id
    LEFT JOIN designs d ON o.design_id = d.id
    WHERE o.id = ? AND o.customer_id = ?
");
$orderStmt->execute([$orderId, $customerId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $pageTitle = 'خطأ في الطلب';
    $breadcrumbs = [['title' => 'طلباتي', 'url' => 'my-orders.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">عذراً، الطلب غير موجود أو ليس لديكِ صلاحية الوصول إليه.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

// Fetch Order Details
$detailsStmt = $db->prepare("SELECT * FROM order_details WHERE order_id = ?");
$detailsStmt->execute([$orderId]);
$details = $detailsStmt->fetch(PDO::FETCH_ASSOC);

// Fetch Order Images
$imagesStmt = $db->prepare("SELECT * FROM order_images WHERE order_id = ? ORDER BY id ASC");
$imagesStmt->execute([$orderId]);
$orderImages = $imagesStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Order Measurements
$measStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
$measStmt->execute([$orderId]);
$orderMeasurements = $measStmt->fetch(PDO::FETCH_ASSOC);

// Fetch Appointments
$appStmt = $db->prepare("SELECT * FROM appointments WHERE order_id = ? ORDER BY appointment_date DESC");
$appStmt->execute([$orderId]);
$appointments = $appStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Active or Latest Fabric Order + Full Fabric History
$orderFabric = getActiveOrderFabric($db, $orderId);
$fabricHistoryList = getOrderFabricsWithHistory($db, $orderId);
$hasRejectedFabric = false;
foreach ($fabricHistoryList as $fh) {
    if ($fh['status'] === 'rejected_by_tailor') {
        $hasRejectedFabric = true;
        break;
    }
}

// Fetch Payments
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY id ASC");
$payStmt->execute([$orderId]);
$payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Alteration Requests
$altStmt = $db->prepare("SELECT * FROM alteration_requests WHERE order_id = ? ORDER BY id DESC");
$altStmt->execute([$orderId]);
$alterations = $altStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Status History with actor details
$histStmt = $db->prepare("
    SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
    FROM order_status_history h
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE h.order_id = ?
    ORDER BY h.id DESC
");
$histStmt->execute([$orderId]);
$history = $histStmt->fetchAll(PDO::FETCH_ASSOC);

// Check if customer already rated this order
$ratingStmt = $db->prepare("SELECT id FROM feedback WHERE order_id = ? AND customer_id = ? AND target_type = 'tailor'");
$ratingStmt->execute([$orderId, $customerId]);
$hasRatedTailor = (bool)$ratingStmt->fetchColumn();

// Setup Page Metadata & Unified Header Actions
$activeMenu = 'my-orders';
$pageTitle = 'طلب تفصيل ' . $order['order_number'];
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => $order['order_number'], 'url' => '']
];

// $pageBadgeHtml = renderOrderStatusBadge($order['status']) 
//     . ' <span class="badge badge-info" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">' . renderExecutionStageLabel($order['execution_stage']) . '</span>';

// Build Unified Page Actions (Icon-only with tooltips)
$pageActions = '<div style="display: flex; align-items: center; gap: 0.4rem;">';
if (in_array($order['status'], ['rejected', 'cancelled'], true)) {
    $pageActions .= '<a href="create-order.php?reorder_id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="إعادة الطلب واختيار خياط آخر"><i class="fas fa-rotate-right"></i></a>';
} else {
    $pageActions .= '<a href="order-tracking.php?id=' . $order['id'] . '" class="btn-icon-only" title="مسار الإنجاز والتتبع"><i class="fas fa-route"></i></a>';
}

if ($order['status'] === 'awaiting_customer_approval') {
    $pageActions .= '<a href="order-approval.php?id=' . $order['id'] . '" class="btn-icon-only btn-warning" title="اعتماد التفاصيل والتسعير"><i class="fas fa-check-double"></i></a>';
}

if (in_array($order['status'], ['accepted', 'awaiting_appointment'])) {
    $pageActions .= '<a href="book-appointment.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-info" title="حجز موعد الزيارة والقياس"><i class="fas fa-calendar-plus"></i></a>';
}

if ($order['status'] === 'awaiting_fabric' && (!$orderFabric || $orderFabric['status'] === 'rejected_by_tailor')) {
    $pageActions .= '<a href="fabrics.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-success" title="اختيار أو تغيير القماش من المنصة"><i class="fas fa-scroll"></i></a>';
}

if ($order['status'] === 'ready_for_fitting') {
    $pageActions .= '<a href="create-alteration.php?order_id=' . $order['id'] . '" class="btn-icon-only" title="طلب تعديلات التجربة"><i class="fas fa-scissors"></i></a>';
}

if ($order['status'] === 'ready_for_delivery') {
    $pageActions .= '<a href="confirm-delivery.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-success" title="تأكيد استلام الفستان"><i class="fas fa-box-open"></i></a>';
}

if ($order['status'] === 'completed' && !$hasRatedTailor) {
    $pageActions .= '<a href="feedback.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-warning" title="تقييم التجربة"><i class="fas fa-star"></i></a>';
}

$pageActions .= '<a href="create-complaint.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-danger" title="تقديم بلاغ أو استفسار بخصوص هذا الطلب"><i class="fas fa-headset"></i></a>';
$pageActions .= '</div>';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if ($order['status'] === 'rejected'): ?>
    <div class="detail-panel" style="border: 2px solid #DC2626; background: #FEF2F2; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.45rem; flex-shrink: 0;">
                    <i class="fas fa-circle-xmark"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.08rem; font-weight: 800; color: #991B1B;">
                        الطلب مرفوض (اعتذر الخياط <?= htmlspecialchars($order['tailor_name']) ?> عن التنفيذ)
                    </h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #7F1D1D; line-height: 1.5;">
                        <strong>سبب الاعتذار:</strong> <?= htmlspecialchars($order['rejection_reason'] ?: 'لم يحدد الخياط سبباً إضافياً') ?>
                        <br>يمكنكِ إعادة إرسال هذا الطلب بنفس المواصفات والقماش واختيار خياط آخر من المنصة.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <a href="create-order.php?reorder_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #DC2626; border-color: #DC2626; font-weight: 700; padding: 0.6rem 1.35rem;">
                    <i class="fas fa-rotate-right"></i> إعادة الطلب واختيار خياط آخر
                </a>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'cancelled'): ?>
    <div class="detail-panel" style="border: 1px solid #CBD5E1; background: #F8FAFC; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h3 style="margin: 0 0 0.25rem; font-size: 1rem; font-weight: 700; color: #334155;">هذا الطلب ملغي</h3>
                <p style="margin: 0; font-size: 0.86rem; color: #64748B;">يمكنكِ إعادة تقديم الطلب في أي وقت مع اختيار خياط جديد.</p>
            </div>
            <a href="create-order.php?reorder_id=<?= $order['id'] ?>" class="btn btn-primary" style="font-weight: 700;">
                <i class="fas fa-rotate-right"></i> إعادة الطلب
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if ($order['status'] === 'awaiting_fabric' && ($orderFabric['status'] ?? '') === 'rejected_by_tailor'): ?>
    <div class="detail-panel" style="border: 2px solid #DC2626; background: #FEF2F2; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #991B1B;">طلب الخياط استبدال القماش (القماش غير مناسب للتصميم)!</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #7F1D1D; line-height: 1.5;">
                        <strong>سبب الرفض:</strong> <?= htmlspecialchars($orderFabric['rejection_reason'] ?: 'الخامة غير مناسبة لتفصيل الموديل') ?>.
                        <br>يمكنكِ الآن اختيار قماش بديل من متاجر المنصة مع الحفاظ على سجل طلبكِ ومدفوعاتكِ السابقة دون تغيير.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <a href="fabrics.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #DC2626; border-color: #DC2626; font-weight: 700; padding: 0.55rem 1.25rem;">
                    <i class="fas fa-rotate"></i> تغيير واختيار قماش بديل
                </a>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'awaiting_fabric' && empty($orderFabric)): ?>
    <div class="detail-panel" style="border: 2px solid #0284C7; background: #F0F9FF; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #E0F2FE; color: #0284C7; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-scroll"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #0369A1;">الطلب بانتظار توفير القماش</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #0C4A6E; line-height: 1.5;">
                        <?= $order['fabric_source'] === 'shop_purchase' ? 'اختاري القماش المطلوب من متاجر الأقمشة لإرساله للخياط.' : 'يرجى تسليم قماشكِ للخياط ليؤكد استلامه وبدء القص، أو يمكنكِ اختيار قماش من متاجر المنصة.' ?>
                    </p>
                </div>
            </div>
            <a href="fabrics.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #0284C7; border-color: #0284C7; font-weight: 700; padding: 0.55rem 1.25rem;">
                <i class="fas fa-scroll"></i> اختيار قماش من المتاجر
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if ($order['status'] === 'awaiting_customer_approval'): ?>
    <div class="detail-panel" style="border: 2px solid #F59E0B; background: #FFFBEB; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #92400E;">وثّق الخياط مقاساتكِ وحدد التكلفة النهائية وموعد التسليم!</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #78350F; line-height: 1.5;">
                        أجرة الخياطة المحددة: <strong><?= formatPrice($order['tailoring_price']) ?></strong> — موعد التسليم المتوقع: <strong><?= $order['delivery_date'] ? date('d M Y', strtotime($order['delivery_date'])) : 'سيُحدد' ?></strong>.
                        يرجى مراجعة البنود واعتماد الطلب للبدء في التفصيل.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <a href="order-approval.php?id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #059669; border-color: #059669; font-weight: 700; padding: 0.55rem 1.25rem;">
                    <i class="fas fa-check-double"></i> مراجعة واعتماد الطلب
                </a>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'ready_for_fitting'): ?>
    <div class="detail-panel" style="border: 2px solid #9333EA; background: #FAF5FF; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #F3E8FF; color: #9333EA; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-scissors"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #581C87;">فستانكِ جاهز الآن لجلسة البروفة والتجربة!</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #6B21A8; line-height: 1.5;">
                        يرجى زيارة الخياط لمعاينة وتجربة الفستان. في حال رغبتكِ بأي تعديلات نسجية، يمكنكِ تقديم طلب تعديل مباشرة.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <a href="create-alteration.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #9333EA; border-color: #9333EA; font-weight: 700; padding: 0.55rem 1.25rem;">
                    <i class="fas fa-scissors"></i> طلب تعديلات التجربة
                </a>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'ready_for_delivery'): ?>
    <div class="detail-panel" style="border: 2px solid #059669; background: #ECFDF5; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #D1FAE5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-box-open"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #065F46;">اكتمل التفصيل! الفستان جاهز للتسليم والاستلام</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #047857; line-height: 1.5;">
                        يمكنكِ استلام فستانكِ من الخياط وتأكيد الاستلام لتقييم التجربة وإغلاق الطلب.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <a href="confirm-delivery.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #059669; border-color: #059669; font-weight: 700; padding: 0.55rem 1.25rem;">
                    <i class="fas fa-check-circle"></i> تأكيد استلام الفستان
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Grid Layout: 2-Column (Main Content 2fr + Sticky Sidebar Summary 1fr) -->
<div class="two-col-layout" style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 1.25rem; align-items: start;">

    <!-- Left Column: Specs, Images, Measurements, Alterations -->
    <div>

        <!-- 1. Design & Specifications -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-vest"></i>
                    <span>مواصفات التصميم</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div class="form-grid-2" style="margin-bottom: 1rem;">
                    <div>
                        <span style="font-size: 0.8rem; color: #64748B;">نوع القطعة:</span>
                        <div style="font-weight: 700; color: #1E293B; font-size: 1rem;"><?= htmlspecialchars($order['item_type']) ?></div>
                    </div>
                    <div>
                        <span style="font-size: 0.8rem; color: #64748B;">مصدر القماش:</span>
                        <div style="font-weight: 600; color: #1E293B;">
                            <?= $order['fabric_source'] === 'shop_purchase' ? '<span class="text-info">شراء من متجر </span>' : '<span class="text-neutral">من طرف العميل</span>' ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($details['design_description'])): ?>
                    <div style="margin-bottom: 1rem; background: #F8FAFC; padding: 0.85rem 1rem; border-radius: 6px; border: 1px solid #E2E8F0;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.35rem;">وصف التصميم والتفصيل المطلوب:</span>
                        <p style="margin: 0; color: #1E293B; line-height: 1.6; font-size: 0.9rem;"><?= nl2br(htmlspecialchars($details['design_description'])) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($details['special_instructions'])): ?>
                    <div style="margin-bottom: 1rem; background: #FFFBEB; padding: 0.85rem 1rem; border-radius: 6px; border: 1px solid #FDE68A;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #92400E; display: block; margin-bottom: 0.35rem;">ملاحظات خاصة:</span>
                        <p style="margin: 0; color: #78350F; line-height: 1.6; font-size: 0.88rem;"><?= nl2br(htmlspecialchars($details['special_instructions'])) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Design Images Gallery -->
                <?php if (!empty($orderImages) || !empty($order['design_image']) || !empty($order['primary_image'])): ?>
                    <div style="margin-top: 1.25rem;">
                        <span style="font-size: 0.85rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.5rem;">صور التصميم والمراجع المرفقة:</span>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <?php 
                            $mainImg = !empty($order['design_image']) ? $order['design_image'] : ($order['primary_image'] ?? '');
                            if (!empty($mainImg)): 
                                $mainImgUrl = designImageUrl($mainImg);
                            ?>
                                <a href="<?= htmlspecialchars($mainImgUrl) ?>" target="_blank" style="display: block; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;">
                                    <img src="<?= htmlspecialchars($mainImgUrl) ?>" alt="" style="width: 100px; height: 100px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                </a>
                            <?php endif; ?>
                            <?php foreach ($orderImages as $img): 
                                $imgUrl = uploadUrl($img['image_path']);
                            ?>
                                <a href="<?= htmlspecialchars($imgUrl) ?>" target="_blank" style="display: block; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;" title="<?= htmlspecialchars($img['caption'] ?? '') ?>">
                                    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="" style="width: 100px; height: 100px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Measurements Snapshot -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: #D97706;"></i>
                    <span>المقاسات الموثقة للقطعة</span>
                </div>
                <?php if ($orderMeasurements && $orderMeasurements['agreed_at_visit']): ?>
                    <span class="badge badge-success"><i class="fas fa-check"></i> ة في جلسة الزيارة</span>
                <?php endif; ?>
            </div>
            <div class="detail-panel-body">
                <?php if ($orderMeasurements): ?>
                    <div class="form-grid-3" style="text-align: center;">
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الصدر (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['chest'] ?: '--' ?></strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الخصر (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['waist'] ?: '--' ?></strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الأرداف (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['hips'] ?: '--' ?></strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">عرض الكتف (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['shoulder_width'] ?: '--' ?></strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">طول الكم (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['sleeve_length'] ?: '--' ?></strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem; border-radius: 6px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">طول الفستان الكلي (سم)</span>
                            <strong style="font-size: 1.15rem; color: #1E293B;"><?= $orderMeasurements['dress_length'] ?: '--' ?></strong>
                        </div>
                    </div>
                    <?php if (!empty($orderMeasurements['notes'])): ?>
                        <div style="margin-top: 0.75rem; font-size: 0.85rem; color: #64748B;">
                            <strong>ملاحظات المقاس:</strong> <?= htmlspecialchars($orderMeasurements['notes']) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="text-align: center; color: #64748B; padding: 1.5rem 0;">
                        <i class="fas fa-ruler-horizontal" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0;">لم يتم توثيق المقاسات بعد. ستُسجل بدقة خلال جلسة الزيارة مع الخياط.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Fabric Order Section (Current & Replacement History) -->
        <?php if ($orderFabric || !empty($fabricHistoryList)): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-scroll" style="color: #059669;"></i>
                        <span>قماش الفستان المختار</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <?php if ($orderFabric): ?>
                            <?= renderUnifiedFabricStatus($orderFabric['status'], true) ?>
                        <?php endif; ?>
                        <?php if ($orderFabric && in_array($orderFabric['status'], ['rejected_by_tailor', 'awaiting_shop_review'], true) && in_array($order['status'], ['pending_tailor_review', 'accepted', 'awaiting_appointment', 'approved', 'awaiting_fabric'], true)): ?>
                            <a href="fabrics.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.76rem;">
                                <i class="fas fa-rotate"></i> تغيير القماش
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-panel-body">
                    <?php if ($orderFabric): ?>
                        <div style="display: flex; gap: 1rem; align-items: center;">
                            <?php if (!empty($orderFabric['image_path'])): ?>
                                <img src="<?= htmlspecialchars(fabricImageUrl($orderFabric['image_path'])) ?>" alt="" style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #CBD5E1; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                            <?php endif; ?>
                            <div>
                                <div style="font-weight: 700; color: #1E293B; font-size: 1rem;"><?= htmlspecialchars($orderFabric['fabric_name'] ?? 'قماش') ?></div>
                                <div style="font-size: 0.85rem; color: #64748B;">النوع: <?= htmlspecialchars($orderFabric['fabric_type'] ?? '—') ?> | اللون: <?= htmlspecialchars($orderFabric['color'] ?? '—') ?></div>
                                <div style="font-size: 0.85rem; color: #64748B;">المتجر: <?= htmlspecialchars($orderFabric['shop_name'] ?? '—') ?> (<?= htmlspecialchars($orderFabric['shop_city'] ?? '') ?>)</div>
                                <div style="margin-top: 0.25rem; font-weight: 700; color: #0F172A;">
                                    <?= $orderFabric['meters_ordered'] ?> متر × <?= formatPrice($orderFabric['unit_price']) ?> = <?= formatPrice($orderFabric['total_price']) ?>
                                </div>
                                <?php if (!empty($orderFabric['rejection_reason'])): ?>
                                    <div style="margin-top: 0.45rem; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 0.45rem 0.75rem; border-radius: 6px; font-size: 0.82rem;">
                                        <strong>ملاحظة الخياط حول القماش:</strong> <?= htmlspecialchars($orderFabric['rejection_reason']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (count($fabricHistoryList) > 1): ?>
                        <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px dashed #E2E8F0;">
                            <div style="font-size: 0.82rem; font-weight: 700; color: #475569; margin-bottom: 0.5rem;">
                                <i class="fas fa-history"></i> سجل الأقمشة السابقة والمستبدلة (<?= count($fabricHistoryList) - 1 ?>):
                            </div>
                            <?php foreach ($fabricHistoryList as $fh): if ($orderFabric && (int)$fh['id'] === (int)$orderFabric['id']) continue; ?>
                                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.6rem 0.85rem; margin-bottom: 0.4rem; font-size: 0.8rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span><strong><?= htmlspecialchars($fh['fabric_name'] ?? 'قماش') ?></strong> (<?= htmlspecialchars($fh['shop_name'] ?? '') ?> — <?= (float)$fh['meters_ordered'] ?> م)</span>
                                        <?= renderUnifiedFabricStatus($fh['status']) ?>
                                    </div>
                                    <?php if (!empty($fh['rejection_reason'])): ?>
                                        <div style="color: #B91C1C; margin-top: 0.25rem;">سبب الاستبدال/الرفض: <?= htmlspecialchars($fh['rejection_reason']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- 4. Alterations (If any) -->
        <?php if (!empty($alterations)): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-scissors" style="color: #E11D48;"></i>
                        <span>سجل تعديلات التجربة</span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 0;">
                    <?php foreach ($alterations as $alt): ?>
                        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #F1F5F9;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                                <span style="font-size: 0.8rem; color: #94A3B8;"><?= date('Y-m-d h:i A', strtotime($alt['created_at'])) ?></span>
                                <span class="badge <?= $alt['status'] === 'resolved' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($alt['status']) ?></span>
                            </div>
                            <p style="margin: 0 0 0.5rem; color: #1E293B; font-size: 0.9rem;"><?= nl2br(htmlspecialchars($alt['description'])) ?></p>
                            <?php if (!empty($alt['tailor_response'])): ?>
                                <div style="background: #F8FAFC; padding: 0.5rem 0.75rem; border-radius: 4px; font-size: 0.85rem; color: #334155;">
                                    <strong>رد الخياط:</strong> <?= htmlspecialchars($alt['tailor_response']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- 5. Prominent Full-Width Order Status & Update Log -->
        <div class="detail-panel audit-log-panel" style="margin-top: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-timeline" style="color: var(--color-primary);"></i>
                    <span>سجل التحديثات ومراحل الطلب الموثقة</span>
                </div>
                <span class="badge badge-info"><?= count($history) ?> سجل</span>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <?php if (empty($history)): ?>
                    <div style="text-align: center; color: #94A3B8; padding: 2rem 0;">
                        <i class="fas fa-clock-rotate-left" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0;">لا توجد تحديثات مسجلة لهذا الطلب حتى الآن.</p>
                    </div>
                <?php else: ?>
                    <div class="tracking-timeline">
                        <?php foreach ($history as $h): ?>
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
                                    <div style="font-size: 0.76rem; color: #64748B; margin-top: 0.35rem;">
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

    <!-- Right Column: Tailor Info, Pricing, Appointments -->
    <div>

        <!-- Tailor Profile Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-user-tie"></i>
                    <span>بيانات الخياط والخياط</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div style="font-weight: 700; color: #1E293B; font-size: 1.05rem; margin-bottom: 0.25rem;">
                    <?= htmlspecialchars($order['tailor_name']) ?>
                </div>
                <div style="font-size: 0.85rem; color: #64748B; margin-bottom: 0.75rem;">
                    <i class="fas fa-location-dot"></i> <?= htmlspecialchars($order['tailor_city'] . ' - ' . $order['tailor_address']) ?>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/tailor-details.php?id=' . $order['tailor_id'])) ?>" class="btn btn-outline-secondary btn-sm" style="flex: 1; text-align: center;">
                        <i class="fas fa-id-card"></i> بروفايل الخياط
                    </a>
                </div>
            </div>
        </div>

        <!-- Pricing Summary -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-receipt"></i>
                    <span>الملخص المالي للتفصيل</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                    <span style="color: #64748B;">أجرة الخياطة والتفصيل:</span>
                    <strong style="color: #1E293B;"><?= $order['tailoring_price'] > 0 ? formatPrice($order['tailoring_price']) : 'قيد التسعير' ?></strong>
                </div>
                <?php if ($orderFabric): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                        <span style="color: #64748B;">قيمة القماش المختار:</span>
                        <strong style="color: #1E293B;"><?= formatPrice($orderFabric['total_price']) ?></strong>
                    </div>
                <?php endif; ?>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid #E2E8F0; padding-top: 0.75rem; margin-top: 0.5rem; font-size: 1rem;">
                    <strong style="color: #0F172A;">الإجمالي التقريبي:</strong>
                    <strong style="color: var(--color-primary); font-size: 1.15rem;">
                        <?= formatPrice($order['tailoring_price'] + ($orderFabric['total_price'] ?? 0)) ?>
                    </strong>
                </div>
            </div>
        </div>

        <!-- Appointments List for this Order -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-calendar-alt"></i>
                    <span>مواعيد الجلسات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 0;">
                <?php if (empty($appointments)): ?>
                    <div style="padding: 1.25rem; text-align: center; color: #94A3B8; font-size: 0.88rem;">
                        لا توجد مواعيد مسجلة بعد لهذا الطلب
                    </div>
                <?php else: ?>
                    <?php foreach ($appointments as $a): ?>
                        <div style="padding: 0.85rem 1rem; border-bottom: 1px solid #F1F5F9; font-size: 0.88rem;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                <strong><?= date('Y-m-d h:i A', strtotime($a['appointment_date'])) ?></strong>
                                <?= renderAppointmentStatusBadge($a['status']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<style>
@media (max-width: 992px) {
    div[style*="grid-template-columns: 2fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

