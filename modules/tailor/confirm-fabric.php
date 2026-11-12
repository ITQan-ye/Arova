<?php
/**
 * AROVA — Tailor Portal: Confirm Fabric Receipt & Inspection
 * Use Case: UC-FAB-05
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch orders waiting for fabric or active
$ordersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, o.fabric_source, od.meters_required,
           u_cust.full_name AS customer_name, f.name AS fabric_name, fs.shop_name AS fabric_shop_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON f.shop_id = fs.id
    LEFT JOIN order_details od ON o.id = od.order_id
    WHERE o.tailor_id = ? AND o.status IN ('approved', 'awaiting_fabric', 'ready_to_start', 'in_progress')
    ORDER BY o.id DESC
");
$ordersStmt->execute([$tailorId]);
$fabricOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$orderId && !empty($fabricOrders)) {
    $orderId = (int)$fabricOrders[0]['id'];
}

$selectedOrder = null;
if ($orderId > 0) {
    $sel = $db->prepare("
        SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
               f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, fs.shop_name AS fabric_shop_name,
               od.meters_required
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id
        LEFT JOIN fabrics f ON ofb.fabric_id = f.id
        LEFT JOIN fabric_shops fs ON f.shop_id = fs.id
        LEFT JOIN order_details od ON o.id = od.order_id
        WHERE o.id = ? AND o.tailor_id = ?
    ");
    $sel->execute([$orderId, $tailorId]);
    $selectedOrder = $sel->fetch(PDO::FETCH_ASSOC);
}

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $selectedOrder) {
    $inspectedMeters = (float)($_POST['inspected_meters'] ?? 0);
    $condition = trim($_POST['fabric_condition'] ?? 'good');
    $notes = trim($_POST['receipt_notes'] ?? '');

    $upd = $db->prepare("
        UPDATE orders 
        SET status = 'ready_to_start',
            execution_stage = 'cutting',
            updated_at = NOW()
        WHERE id = ? AND tailor_id = ?
    ");
    $upd->execute([$orderId, $tailorId]);

    $condLabel = ($condition === 'good') ? 'حالة ممتازة وخالٍ من العيوب' : 'توجد ملاحظات نسجية بسيطة';
    $logNote = "تم تأكيد استلام القماش في الخياط وفحص الأمتار ({$inspectedMeters} متر). التقييم: {$condLabel}. ملاحظات: {$notes}";

    logOrderStatusChange(
        $db,
        $orderId,
        'ready_to_start',
        $selectedOrder['status'],
        'تأكيد استلام وفحص القماش في الخياط',
        $logNote,
        $userId
    );

    notifyOrderParty(
        $db,
        $orderId,
        'customer',
        'تم استلام وفحص قماش الفستان',
        "أكد الخياط استلام قماش الفستان وفحصه بنجاح للطلب رقم ({$selectedOrder['order_number']}). الطلب الآن جاهز للبدء في مرحلة القص والتنفيذ.",
        "modules/customer/order-tracking.php?id={$orderId}",
        'order'
    );

    $_SESSION['flash_success'] = 'تم تأكيد استلام القماش بنجاح، وأصبح الطلب الآن جاهزاً لبدء القص والتنفيذ!';
    header("Location: execution.php?order_id=" . $orderId);
    exit;
}

$activeMenu = 'confirm-fabric';
$pageTitle = 'تأكيد استلام وفحص القماش بالخياط';
$pageSubtitle = 'توثيق وصول القماش من المتجر أو من العميلة، فحص الأمتار وخلوه من العيوب';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => 'استلام القماش', 'url' => '']
];

$pageActions = '
    <button type="submit" form="confirmFabricForm" class="btn-icon-only btn-success" title="تأكيد الاستلام وبدء القص"><i class="fas fa-check-double"></i></button>
    <a href="orders.php" class="btn-icon-only" title="رجوع"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (empty($fabricOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3rem 1.5rem; color: #94A3B8;">
            <i class="fas fa-scroll" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد طلبات بانتظار استلام القماش</h4>
            <p style="margin: 0; font-size: 0.85rem;">عندما ترسل متاجر الأقمشة أو العميلات خامات لطلبات ة، ستظهر هنا لتأكيد استلامها.</p>
        </div>
    </div>
<?php else: ?>

    <div class="two-col-layout">
        
        <!-- Right Main Column: Confirmation Form -->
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
                
                <div class="detail-panel">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-check-double" style="color: var(--color-primary);"></i>
                            <span>نموذج فحص وتأكيد استلام القماش للطلب: <?= htmlspecialchars($selectedOrder['order_number']) ?></span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1.25rem;">
                        
                        <!-- Fabric Details Overview Box -->
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem;">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; font-size: 0.84rem;">
                                <div>
                                    <span style="color: #64748B;">مسار توفير القماش:</span>
                                    <strong style="display: block; color: #1E293B; margin-top: 0.15rem;">
                                        <?= ($selectedOrder['fabric_source'] ?? '') === 'from_shop' ? 'مورد من متجر أقمشة' : 'وفرته العميلة شخصياً' ?>
                                    </strong>
                                </div>
                                <?php if (!empty($selectedOrder['fabric_name'])): ?>
                                    <div>
                                        <span style="color: #64748B;">اسم القماش والخامة:</span>
                                        <strong style="display: block; color: var(--color-primary); margin-top: 0.15rem;">
                                            <?= htmlspecialchars($selectedOrder['fabric_name']) ?> (<?= htmlspecialchars($selectedOrder['fabric_color']) ?>)
                                        </strong>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span style="color: #64748B;">الأمتار المتفق عليها:</span>
                                    <strong style="display: block; color: #1E293B; margin-top: 0.15rem;">
                                        <?= !empty($selectedOrder['fabric_meters']) ? (float)$selectedOrder['fabric_meters'] . ' متر' : 'غير محدد' ?>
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
                            </div>
                        </div>

                        <!-- Confirmation Form -->
                        <form method="POST" action="" id="confirmFabricForm">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        الأمتار المستلمة والمفحوصة فعلياً <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="number" step="0.1" min="0.5" name="inspected_meters" class="form-control" 
                                           value="<?= htmlspecialchars((string)($selectedOrder['meters_required'] ?? 3.5)) ?>" required>
                                </div>

                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        حالة وسلامة النسيج <span style="color: #DC2626;">*</span>
                                    </label>
                                    <select name="fabric_condition" class="form-control" required>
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
                                          placeholder="تم استلام القماش في الخياط بمطابقة تامة للون والمقاس المطلوب..."></textarea>
                            </div>

                            <div style="display: flex; gap: 0.75rem; align-items: center;">
                                <button type="submit" class="btn btn-success" style="font-size: 0.88rem; padding: 0.65rem 1.5rem; font-weight: 700;">
                                    <i class="fas fa-check-circle"></i> تأكيد الاستلام وبدء مرحلة القص
                                </button>
                                <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">إلغاء</a>
                            </div>
                        </form>

                    </div>
                </div>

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

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
