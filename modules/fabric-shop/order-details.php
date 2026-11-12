<?php
/**
 * AROVA — Fabric Shop Portal: Supply Order Details & Delivery Handover
 * Review order, update preparation status, and document fabric handover to tailor
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/tailor-helpers.php';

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

// Handle Status Updates
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = trim($_POST['status'] ?? '');
    $notes = trim($_POST['delivery_notes'] ?? '');

    if (in_array($newStatus, ['requested', 'confirmed', 'ready_for_pickup', 'delivered', 'cancelled'], true)) {
        $upd = $db->prepare("UPDATE order_fabrics SET status = ?, updated_at = NOW() WHERE id = ?");
        $upd->execute([$newStatus, $ofId]);

        // If delivered, update order status and execution stage to ready_to_start / cutting
        if ($newStatus === 'delivered' && in_array($order['main_order_status'], ['approved', 'awaiting_fabric'], true)) {
            $db->prepare("UPDATE orders SET status = 'ready_to_start', execution_stage = 'cutting', updated_at = NOW() WHERE id = ?")->execute([$order['order_id']]);
        }

        // Insert fabric history if table exists
        try {
            $db->prepare("
                INSERT INTO fabric_order_status_history (order_fabric_id, status, notes, changed_by, changed_at)
                VALUES (?, ?, ?, ?, NOW())
            ")->execute([$ofId, $newStatus, $notes, $userId]);
        } catch (PDOException $e) {}

        // Send reciprocal notifications to Customer & Tailor based on status
        if ($newStatus === 'delivered') {
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'tailor',
                'وصول وتوريد القماش للمشغل',
                "تم تسليم وتوريد قماش الطلب ({$order['order_number']}) بنجاح من متجر الأقمشة ({$shop['shop_name']}). أصبح بإمكانكِ الآن البدء في القص والخياطة!",
                "modules/tailor/execution.php?order_id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'customer',
                'تسليم القماش للخياط',
                "تم تسليم قماش فستانكِ للخياط بنجاح للطلب رقم ({$order['order_number']})، وسيبدأ الخياط قريباً في مرحلة القص والتنفيذ.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        } elseif ($newStatus === 'ready_for_pickup') {
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'tailor',
                'القماش جاهز للاستلام والتوصيل',
                "تم تجهيز وقص قماش الطلب ({$order['order_number']}) وهو جاهز الآن للاستلام من متجر ({$shop['shop_name']}).",
                "modules/tailor/confirm-fabric.php?order_id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'customer',
                'تجهيز قماش الفستان',
                "قام متجر الأقمشة بقص وتجهيز قماش فستانكِ للطلب رقم ({$order['order_number']}) وهو بانتظار استلامه من قبل الخياط.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        } elseif ($newStatus === 'confirmed') {
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'tailor',
                'تأكيد توفير القماش',
                "أكد متجر الأقمشة ({$shop['shop_name']}) توفير قماش الطلب ({$order['order_number']}) وجارٍ قصه وتجهيزه.",
                "modules/tailor/order-details.php?id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $db,
                (int)$order['order_id'],
                'customer',
                'تأكيد قماش الفستان',
                "تم تأكيد توفير قماش فستانكِ للطلب رقم ({$order['order_number']}) من قبل متجر الأقمشة وجارٍ التجهيز.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        }

        logAdminActivity($db, $userId, 'supply_status_update', "تحديث حالة توريد القماش رقم #{$ofId} إلى: {$newStatus}");
        $_SESSION['flash_success'] = 'تم تحديث حالة تجهيز وتسليم القماش بنجاح وإشعار الخياط والعميلة فورياً!';
        header("Location: order-details.php?id=" . $ofId);
        exit;
    }
}

$activeMenu = 'orders';
$pageTitle = 'تفاصيل إذن صرف وتوريد قماش #' . $ofId;
$pageSubtitle = 'إدارة قص وتجهيز وتسليم القماش للخياط للطلب رقم ' . htmlspecialchars($order['order_number']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التوريد', 'url' => 'orders.php'],
    ['title' => 'إذن صرف #' . $ofId, 'url' => '']
];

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
        
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: #059669;"></i>
                    <span>بيانات القماش المطلوب قصه وتوريده</span>
                </h3>
                <div>
                    <?php if ($order['status'] === 'delivered'): ?>
                        <span style="color: #059669; font-weight: 700;">تم التسليم للخياط</span>
                    <?php elseif ($order['status'] === 'ready_for_pickup'): ?>
                        <span style="color: #0284C7; font-weight: 700;">جاهز للتسليم</span>
                    <?php elseif ($order['status'] === 'confirmed'): ?>
                        <span style="color: #1E40AF; font-weight: 700;">مؤكد وجاري القص</span>
                    <?php elseif ($order['status'] === 'requested'): ?>
                        <span style="color: #D97706; font-weight: 700;">طلب جديد بانتظار التجهيز</span>
                    <?php else: ?>
                        <span style="color: #64748B;"><?= htmlspecialchars($order['status']) ?></span>
                    <?php endif; ?>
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
                <form method="POST" action="" id="orderStatusForm">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">مرحلة التوريد:</label>
                        <select name="status" class="form-control">
                            <option value="requested" <?= $order['status'] === 'requested' ? 'selected' : '' ?>>طلب جديد بانتظار القص</option>
                            <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>تم تأكيد الطلب وجاري القص</option>
                            <option value="ready_for_pickup" <?= $order['status'] === 'ready_for_pickup' ? 'selected' : '' ?>>جاهز للاستلام والتسليم</option>
                            <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>تم التسليم للخياط بنجاح</option>
                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>إلغاء الطلب</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">ملاحظات التسليم / سند الاستلام:</label>
                        <textarea name="delivery_notes" rows="2" class="form-control" placeholder="رقم بوليصة الشحن أو اسم المستلم من المشغل..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.6rem; font-weight: 700; background: #059669; border-color: #059669;">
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

