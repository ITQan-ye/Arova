<?php
/**
 * AROVA — Customer Portal: Confirm Fabric Selection for Order
 * Use Case: UC-1.4, UC-1.10
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$fabricId = isset($_GET['fabric_id']) ? (int)$_GET['fabric_id'] : 0;

if ($orderId <= 0 || $fabricId <= 0) {
    header("Location: my-orders.php");
    exit;
}

// Fetch Order
$orderStmt = $db->prepare("
    SELECT o.*, t.shop_name AS tailor_name, t.user_id AS tailor_user_id
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.id = ? AND o.customer_id = ?
");
$orderStmt->execute([$orderId, $customerId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

// Fetch Fabric
$fStmt = $db->prepare("SELECT f.*, fs.shop_name, fs.city AS shop_city, fs.user_id AS shop_user_id FROM fabrics f JOIN fabric_shops fs ON f.shop_id = fs.id WHERE f.id = ? AND f.is_available = 1");
$fStmt->execute([$fabricId]);
$fabric = $fStmt->fetch(PDO::FETCH_ASSOC);

if (!$order || !$fabric) {
    $_SESSION['flash_error'] = 'عذراً، الطلب أو القماش المختار غير متوفر.';
    header("Location: my-orders.php");
    exit;
}

// Fetch Required Meters if noted in order_details
$dStmt = $db->prepare("SELECT meters_required FROM order_details WHERE order_id = ?");
$dStmt->execute([$orderId]);
$defaultMeters = (float)$dStmt->fetchColumn() ?: 3.5;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $meters = (float)($_POST['meters_ordered'] ?? 0);

    if ($meters <= 0) {
        $errors[] = 'يرجى إدخال عدد الأمتار المطلوبة بشكل صحيح.';
    } elseif ($meters > $fabric['available_meters']) {
        $errors[] = "الكمية المتاحة حالياً لدى المتجر هي {$fabric['available_meters']} متر فقط.";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $unitPrice = (float)$fabric['price_per_meter'];
            $totalPrice = $unitPrice * $meters;

            // Archive existing active or rejected fabric record instead of deleting it (preserves replacement history)
            $prevFabric = getActiveOrderFabric($db, $orderId);
            $prevOfId = $prevFabric ? (int)$prevFabric['id'] : null;
            $isReplacement = ($prevFabric !== null);

            if ($prevFabric) {
                $archiveStatus = ($prevFabric['status'] === 'rejected_by_tailor') ? 'rejected_by_tailor' : 'replaced';
                $db->prepare("
                    UPDATE order_fabrics
                    SET is_active = 0,
                        status = ?,
                        shop_settlement_status = 'not_required',
                        updated_at = NOW()
                    WHERE order_id = ? AND is_active = 1
                ")->execute([$archiveStatus, $orderId]);

                if ($prevFabric['status'] !== 'rejected_by_tailor') {
                    logFabricOrderStatusChange(
                        $db,
                        $prevOfId,
                        $prevFabric['status'],
                        'replaced',
                        'تم استبدال هذا القماش باختيار قماش جديد من قبل العميلة',
                        (int)$currentUser['id']
                    );
                }
            }

            // Insert new active order_fabrics row with unified initial status
            $ins = $db->prepare("
                INSERT INTO order_fabrics (
                    order_id, fabric_id, shop_id, meters_ordered, unit_price, total_price, status, is_active, previous_order_fabric_id, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, 'awaiting_shop_review', 1, ?, NOW(), NOW()
                )
            ");
            $ins->execute([
                $orderId, $fabricId, $fabric['shop_id'], $meters, $unitPrice, $totalPrice, $prevOfId
            ]);
            $orderFabricId = (int)$db->lastInsertId();

            // Record status history for new fabric order
            $fabHistNote = $isReplacement
                ? "تم اختيار قماش بديل ({$fabric['name']}) من متجر ({$fabric['shop_name']}) بعد سجل القماش السابق #{$prevOfId}"
                : 'تم اختيار القماش من المنصة وطلب شرائه للطلب';
            logFabricOrderStatusChange(
                $db,
                $orderFabricId,
                null,
                'awaiting_shop_review',
                $fabHistNote,
                (int)$currentUser['id']
            );

            // Update order fabric_source and ensure status awaits new fabric if previously rejected/approved
            $nextOrdStatus = in_array($order['status'], ['approved', 'awaiting_fabric', 'ready_to_start'], true) ? 'awaiting_fabric' : $order['status'];
            $db->prepare("UPDATE orders SET fabric_source = 'shop_purchase', status = ?, execution_stage = 'none', updated_at = NOW() WHERE id = ?")
               ->execute([$nextOrdStatus, $orderId]);

            // Log order status history
            $histTitle = $isReplacement ? 'اختيار قماش بديل للطلب' : 'اختيار وشراء القماش';
            $histNote = ($isReplacement ? "تم استبدال القماش السابق واختيار قماش بديل: " : "تم اختيار القماش ")
                . "({$fabric['name']}) بكمية ({$meters} متر) بإجمالي (" . formatPrice($totalPrice) . ") من متجر ({$fabric['shop_name']})";
            logOrderStatusHistory(
                $db,
                $orderId,
                $order['status'],
                $nextOrdStatus,
                $histTitle,
                $histNote,
                (int)$currentUser['id']
            );

            // Notify Fabric Shop
            if (!empty($fabric['shop_user_id'])) {
                createNotification(
                    $db,
                    (int)$fabric['shop_user_id'],
                    $isReplacement ? 'طلب قماش بديل جديد' : 'طلب توريد قماش جديد',
                    "تم طلب شراء {$meters} متر من قماش ({$fabric['name']}) لصالح الطلب {$order['order_number']}.",
                    "modules/fabric-shop/order-details.php?id={$orderFabricId}",
                    'fabric_order'
                );
            }

            // Notify Tailor if this is a replacement or active order
            if (!empty($order['tailor_user_id'])) {
                createNotification(
                    $db,
                    (int)$order['tailor_user_id'],
                    $isReplacement ? 'اختارت العميلة قماشاً بديلاً' : 'تم اختيار قماش للطلب',
                    "اختارت العميلة قماش ({$fabric['name']}) من متجر ({$fabric['shop_name']}) للطلب رقم ({$order['order_number']}). سيتم إشعاركِ عند شحن المتجر للقماش لتأكيد استلامه.",
                    "modules/tailor/order-details.php?id={$orderId}",
                    'order'
                );
            }

            $db->commit();
            $_SESSION['flash_success'] = "تم تأكيد طلب القماش بنجاح وربطه بطلب التفصيل!";
            header("Location: " . getBaseUrl("modules/customer/order-details.php?id={$orderId}"));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'my-orders';
$pageTitle = 'تأكيد اختيار القماش للطلب';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'تفاصيل الطلب', 'url' => 'order-details.php?id=' . $orderId],
    ['title' => 'تأكيد القماش', 'url' => '']
];

$pageActions = '
    <button type="submit" form="selectFabricForm" class="btn-icon-only btn-success" title="تأكيد اختيار وطلب القماش">
        <i class="fas fa-check"></i>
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

<!-- 2-Column Split Layout for Selecting Fabric -->
<div class="two-col-layout">

    <!-- Right Column: Fabric Details & Meter Calculator (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: #059669;"></i>
                    <span>مواصفات القماش وكمية الأمتار المطلوبة</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 1rem; margin-bottom: 1.25rem; display: flex; gap: 1rem; align-items: center;">
                    <?php if (!empty($fabric['image_path'])): ?>
                        <img src="<?= htmlspecialchars(fabricImageUrl($fabric['image_path'])) ?>" alt="" style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid #CBD5E1; background: #fff;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                    <?php endif; ?>
                    <div>
                        <span class="badge badge-info" style="margin-bottom: 0.25rem;"><?= htmlspecialchars($fabric['fabric_type']) ?></span>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: #1E293B; margin: 0 0 0.25rem;"><?= htmlspecialchars($fabric['name']) ?></h3>
                        <div style="font-size: 0.82rem; color: #64748B;">المتجر المورد: <strong><?= htmlspecialchars($fabric['shop_name']) ?></strong> (<?= htmlspecialchars($fabric['shop_city']) ?>)</div>
                        <div style="font-size: 0.82rem; color: #64748B;">الخياط المستلم: <strong><?= htmlspecialchars($order['tailor_name']) ?></strong></div>
                    </div>
                </div>

                <form method="POST" action="" id="selectFabricForm"> <?= getCsrfField() ?>
                    <div class="form-grid-2" style="margin-bottom: 1rem;">
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                                سعر المتر الواحد
                            </label>
                            <input type="text" readonly value="<?= number_format($fabric['price_per_meter'], 2) ?> ر.س" class="form-control" style="width: 100%; background: #F1F5F9;">
                        </div>

                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                                عدد الأمتار المطلوبة للقطعة <span style="color: #EF4444;">*</span>
                            </label>
                            <input type="number" step="0.25" min="1" max="<?= $fabric['available_meters'] ?>" name="meters_ordered" id="metersInput" required value="<?= htmlspecialchars($_POST['meters_ordered'] ?? $defaultMeters) ?>" class="form-control" style="width: 100%;">
                            <small style="color: #64748B; font-size: 0.72rem;">المتاح في المتجر: <?= $fabric['available_meters'] ?> متر</small>
                        </div>
                    </div>

                    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 0.85rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span style="font-size: 0.82rem; color: #065F46; font-weight: 600;">الإجمالي التقديري للقماش:</span>
                            <div style="font-size: 1.35rem; font-weight: 800; color: #047857;" id="totalPriceDisplay">
                                <?= number_format($fabric['price_per_meter'] * $defaultMeters, 2) ?> ر.س
                            </div>
                        </div>
                        <span class="badge badge-success"><i class="fas fa-truck"></i> شحن مباشر للخياط</span>
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="order-details.php?id=<?= $orderId ?>" class="btn btn-outline-secondary">إلغاء</a>
                        <button type="submit" class="btn btn-primary" style="background:#059669; border-color:#059669; padding: 0.5rem 1.75rem;">
                            <i class="fas fa-check-circle"></i> تأكيد شراء وربط القماش بالطلب
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Order & Delivery Card (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: var(--color-primary);"></i>
                    <span>بيانات الطلب والشحن</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">الطلب المرتبط:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['order_number']) ?> (<?= htmlspecialchars($order['item_type']) ?>)</div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">وجهة تسليم القماش:</div>
                    <div style="font-weight: 700; color: #2563EB;">خياط الخياط: <?= htmlspecialchars($order['tailor_name']) ?></div>
                </div>
                <div style="background: #F8FAFC; border-radius: 4px; padding: 0.5rem 0.65rem; color: #475569; font-size: 11.5px; line-height: 1.5;">
                    <i class="fas fa-box-check" style="color: #059669;"></i> تقوم منصة AROVA بالتنسيق مع المتجر لشحن القماش مباشرة إلى الخياط وتوثيق استلامه برقم التتبع.
                </div>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const unitPrice = <?= (float)$fabric['price_per_meter'] ?>;
    const metersInput = document.getElementById('metersInput');
    const display = document.getElementById('totalPriceDisplay');
    if (metersInput && display) {
        metersInput.addEventListener('input', function() {
            const meters = parseFloat(this.value) || 0;
            const total = (meters * unitPrice).toFixed(2);
            display.textContent = total + ' ر.س';
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
