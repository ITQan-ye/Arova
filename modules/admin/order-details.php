<?php
/**
 * AROVA — Master Admin: Order Details & Master Audit
 * Complete inspection of order lifecycle, design specs, measurements, and history.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    $_SESSION['flash_error'] = 'رقم الطلب غير صالح.';
    header("Location: orders.php");
    exit;
}

// Handle Delete Order Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    $ordNum = $db->query("SELECT order_number FROM orders WHERE id = {$orderId}")->fetchColumn();
    try {
        deleteOrderCascade($db, $orderId);
        logAdminActivity($db, $adminId, 'delete_order', "حذف الطلب {$ordNum} (معرف: {$orderId}) وكافة سجلاته");
        $_SESSION['flash_success'] = "تم حذف الطلب ({$ordNum}) بنجاح.";
        header("Location: orders.php");
        exit;
    } catch (Exception $e) {
        error_log("[AROVA Delete Order Error] " . $e->getMessage());
        $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الطلب: " . $e->getMessage();
    }
}

// Fetch comprehensive order record
$stmt = $db->prepare("
    SELECT o.*,
           u_cust.id AS customer_user_id, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, u_cust.email AS customer_email,
           t.id AS tailor_profile_id, t.shop_name AS tailor_shop_name, t.city AS tailor_city,
           u_tailor.id AS tailor_user_id, u_tailor.full_name AS tailor_owner_name, u_tailor.phone_number AS tailor_phone,
           d.title AS design_title, d.primary_image AS design_image,
           od.tailoring_specs, od.meters_required, od.special_instructions, od.agreed_alterations,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color,
           fs.shop_name AS fabric_shop_name, fs.city AS fabric_shop_city,
           ofb.meters_ordered, ofb.unit_price AS fabric_unit_price, ofb.total_price AS fabric_total_price, ofb.status AS fabric_order_status
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN users u_tailor ON t.user_id = u_tailor.id
    LEFT JOIN designs d ON o.design_id = d.id
    LEFT JOIN order_details od ON o.id = od.order_id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'الطلب غير موجود.';
    header("Location: orders.php");
    exit;
}

// Fetch measurements
$mStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
$mStmt->execute([$orderId]);
$measurements = $mStmt->fetch(PDO::FETCH_ASSOC);

// Fetch payments
$pStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY id ASC");
$pStmt->execute([$orderId]);
$payments = $pStmt->fetchAll(PDO::FETCH_ASSOC);

$totalPaid = 0.0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid') {
        $totalPaid += (float)$p['amount'];
    }
}
$tailoringPrice = (float)($order['tailoring_price'] ?? 0);
$fabricPrice = (float)($order['fabric_total_price'] ?? 0);
$totalOrderCost = $tailoringPrice + $fabricPrice;
$remainingBalance = max(0, $totalOrderCost - $totalPaid);

// Fetch full fabric history for admin audit visibility
$fabricHistoryList = getOrderFabricsWithHistory($db, $orderId);

// Fetch Status History
$hStmt = $db->prepare("
    SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
    FROM order_status_history h
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE h.order_id = ?
    ORDER BY h.id DESC
");
$hStmt->execute([$orderId]);
$history = $hStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'orders';
$pageTitle = 'تدقيق الطلب: ' . htmlspecialchars($order['order_number']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التفصيل', 'url' => 'orders.php'],
    ['title' => $order['order_number'], 'url' => '']
];

$pageActions = '
    <button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة سند وتفاصيل الطلب"><i class="fas fa-print"></i></button>
    <a href="orders.php" class="btn-icon-only" title="عودة لكافة الطلبات"><i class="fas fa-list"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Order Lifecycle Details -->
    <div class="two-col-main">
        
        <!-- Header Info Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-clipboard-check" style="color: #6B21A8;"></i>
                    <span>بيانات الطلب والمسؤولين</span>
                </h3>
                <div><?= renderAdminOrderStatusBadge($order['status']) ?></div>
            </div>
            
            <div class="detail-panel-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">رقم الطلب:</span>
                        <div style="font-size: 1.15rem; font-weight: 800; font-family: monospace; color: #612147;">
                            <?= htmlspecialchars($order['order_number']) ?>
                        </div>
                    </div>

                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">نوع القطعة:</span>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['item_type']) ?></div>
                    </div>

                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">تاريخ الإنشاء:</span>
                        <div style="color: #334155;"><?= date('Y-m-d H:i', strtotime($order['created_at'])) ?></div>
                    </div>

                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">موعد التسليم المؤكد:</span>
                        <div style="font-weight: 700; color: #059669;"><?= htmlspecialchars($order['delivery_date'] ?? 'غير محدد') ?></div>
                    </div>
                </div>

                <!-- Customer & Tailor Cards Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <!-- Customer Card -->
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem;">
                        <div style="font-weight: 700; color: #9A3412; font-size: 0.82rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-female"></i> العميلة صاحبة الطلب
                        </div>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['customer_name']) ?></div>
                        <div style="font-size: 0.78rem; color: #64748B; margin-top: 0.2rem;"><bdi><?= htmlspecialchars($order['customer_phone']) ?></bdi></div>
                        <div style="margin-top: 0.5rem;">
                            <a href="user-details.php?id=<?= $order['customer_user_id'] ?>" style="font-size: 0.75rem; color: #612147; font-weight: 600;">معاينة ملف العميلة &larr;</a>
                        </div>
                    </div>

                    <!-- Tailor Card -->
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem;">
                        <div style="font-weight: 700; color: #6B21A8; font-size: 0.82rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-scissors"></i> الخياط المكلف بالتفصيل
                        </div>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['tailor_shop_name'] ?? 'غير محدد') ?></div>
                        <div style="font-size: 0.78rem; color: #64748B; margin-top: 0.2rem;"><bdi><?= htmlspecialchars($order['tailor_phone'] ?? '—') ?></bdi></div>
                        <div style="margin-top: 0.5rem;">
                            <a href="user-details.php?id=<?= $order['tailor_user_id'] ?>" style="font-size: 0.75rem; color: #612147; font-weight: 600;">معاينة ملف الخياط &larr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fabric & Design Specifications -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-vest-patches" style="color: #0284C7;"></i>
                    <span>المواصفات الفنية والقماش والقياسات</span>
                </h3>
            </div>
            <div class="detail-panel-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">موديل التصميم:</span>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['design_title'] ?: 'تصميم مخصص حسب رغبة العميلة') ?></div>
                    </div>

                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">مصدر القماش:</span>
                        <div><?= ($order['fabric_source'] === 'shop_purchase') ? 'شراء من متجر شركاء' : 'توفير مباشر من العميلة' ?></div>
                    </div>

                    <?php if (!empty($order['fabric_name'])): ?>
                        <div>
                            <span style="font-size: 0.74rem; color: #64748B;">اسم القماش والمتجر:</span>
                            <div style="font-weight: 600; color: #065F46;">
                                <?= htmlspecialchars($order['fabric_name']) ?> (<?= htmlspecialchars($order['fabric_shop_name']) ?>)
                            </div>
                        </div>
                    <?php endif; ?>

                    <div>
                        <span style="font-size: 0.74rem; color: #64748B;">الأمتار المحددة:</span>
                        <div style="font-weight: 700; color: #1E293B;"><?= (float)($order['meters_required'] ?? 0) ?> متر</div>
                    </div>
                </div>

                <?php if (!empty($order['tailoring_specs'])): ?>
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem; margin-bottom: 0.75rem;">
                        <span style="font-weight: 700; font-size: 0.78rem; color: #1E293B; display: block; margin-bottom: 0.25rem;">مواصفات الخياطة والتفصيل:</span>
                        <div style="font-size: 0.82rem; color: #475569;"><?= nl2br(htmlspecialchars($order['tailoring_specs'])) ?></div>
                    </div>
                <?php endif; ?>

                <!-- Measurements Overview if recorded -->
                <?php if ($measurements): ?>
                    <div style="border-top: 1px dashed #CBD5E1; padding-top: 0.85rem; margin-top: 0.85rem;">
                        <div style="font-weight: 700; font-size: 0.8rem; color: #1E293B; margin-bottom: 0.5rem;">
                            <i class="fas fa-ruler-combined"></i> القياسات الموثقة للقطعة (سم):
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 0.5rem; text-align: center; font-size: 0.8rem;">
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الصدر</span>
                                <strong><?= (float)$measurements['chest'] ?></strong>
                            </div>
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الخصر</span>
                                <strong><?= (float)$measurements['waist'] ?></strong>
                            </div>
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الأرداف</span>
                                <strong><?= (float)$measurements['hips'] ?></strong>
                            </div>
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الكتف</span>
                                <strong><?= (float)$measurements['shoulder_width'] ?></strong>
                            </div>
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الكم</span>
                                <strong><?= (float)$measurements['sleeve_length'] ?></strong>
                            </div>
                            <div style="background: #F8FAFC; padding: 0.4rem; border-radius: 4px;">
                                <span style="font-size: 0.7rem; color: #64748B; display: block;">الطول</span>
                                <strong><?= (float)$measurements['dress_length'] ?></strong>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Audit & Transition History (Prominent) -->
        <div class="detail-panel audit-log-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-timeline" style="color: #612147;"></i>
                    <span>سجل التدقيق والتحديثات وتتبع حالات الطلب</span>
                </h3>
                <span class="badge badge-info"><?= count($history) ?> تحديث</span>
            </div>
            <?php if (!empty($fabricHistoryList)): ?>
                <div style="padding: 0.85rem 1.25rem; background: #FAF7F1; border-bottom: 1px solid #E2E8F0;">
                    <div style="font-size: 0.82rem; font-weight: 800; color: #0F172A; margin-bottom: 0.4rem;">
                        <i class="fas fa-scroll" style="color: #059669;"></i> سجل الأقمشة المرتبطة بالطلب (<?= count($fabricHistoryList) ?>):
                    </div>
                    <?php foreach ($fabricHistoryList as $fh): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; background: #fff; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.45rem 0.75rem; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.4rem;">
                            <span>
                                <strong><?= htmlspecialchars($fh['fabric_name'] ?? 'قماش') ?></strong> (<?= htmlspecialchars($fh['shop_name'] ?? 'متجر') ?> — <?= (float)$fh['meters_ordered'] ?> م)
                                <?php if (!empty($fh['rejection_reason'])): ?>
                                    <span style="color: #DC2626;"> | سبب الرفض: <?= htmlspecialchars($fh['rejection_reason']) ?></span>
                                <?php endif; ?>
                            </span>
                            <?= renderUnifiedFabricStatus($fh['status'], true) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table-excel">
                    <thead>
                        <tr>
                            <th>الإجراء والحدث</th>
                            <th>الانتقال (من ← إلى)</th>
                            <th>الملاحظات التفصيلية</th>
                            <th>المسؤول عن التغيير</th>
                            <th>التاريخ والوقت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94A3B8; padding: 1.75rem;">لا توجد سجلات تاريخية مسجلة بعد.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><strong style="color: #0F172A; font-size: 0.88rem;"><?= htmlspecialchars($h['action_title'] ?? 'تحديث حالة الطلب') ?></strong></td>
                                    <td>
                                        <?php if (!empty($h['old_status']) && $h['old_status'] !== 'none'): ?>
                                            <span style="font-size: 0.76rem; color: #64748B;"><?= renderAdminOrderStatusBadge($h['old_status']) ?></span>
                                            <i class="fas fa-arrow-left" style="color: #94A3B8; font-size: 0.72rem; margin: 0 4px;"></i>
                                        <?php endif; ?>
                                        <?= renderAdminOrderStatusBadge($h['new_status'] ?? '') ?>
                                    </td>
                                    <td><span style="font-size: 0.84rem; color: #334155; line-height: 1.5; display: block;"><?= nl2br(htmlspecialchars($h['notes'] ?? '—')) ?></span></td>
                                    <td>
                                        <span style="font-weight: 700; font-size: 0.82rem; color: #612147;"><?= htmlspecialchars($h['changer_name'] ?? 'النظام التلقائي') ?></span>
                                        <?php if (!empty($h['changer_role'])): ?>
                                            <div style="font-size: 0.7rem; color: #64748B;"><?= htmlspecialchars($h['changer_role']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="font-size: 0.76rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($h['created_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Side Column: Financial Summary & Actions -->
    <div class="two-col-side">
        
        <!-- Financial Ledger Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-receipt" style="color: #059669;"></i>
                    <span>الملخص المالي وسندات الدفع</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569;">
                <div style="display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>تكلفة الخياطة:</span>
                        <strong style="color: #1E293B;"><?= number_format($tailoringPrice, 2) ?> ر.ي</strong>
                    </div>

                    <?php if ($fabricPrice > 0): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span>تكلفة القماش (المتجر):</span>
                            <strong style="color: #065F46;"><?= number_format($fabricPrice, 2) ?> ر.ي</strong>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: space-between; border-top: 1px solid #E2E8F0; padding-top: 0.4rem;">
                        <span style="font-weight: 700; color: #1E293B;">إجمالي الطلب:</span>
                        <strong style="color: #612147; font-size: 0.95rem;"><?= number_format($totalOrderCost, 2) ?> ر.ي</strong>
                    </div>

                    <div style="display: flex; justify-content: space-between;">
                        <span>إجمالي المقبوض:</span>
                        <strong style="color: #059669;"><?= number_format($totalPaid, 2) ?> ر.ي</strong>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-top: 1px dashed #CBD5E1; padding-top: 0.4rem;">
                        <span style="font-weight: 700;">المتبقي للدفع:</span>
                        <strong style="color: <?= $remainingBalance > 0 ? '#DC2626' : '#059669' ?>; font-size: 1rem;">
                            <?= number_format($remainingBalance, 2) ?> ر.ي
                        </strong>
                    </div>
                </div>

                <?php if (!empty($payments)): ?>
                    <div style="border-top: 1px solid #E2E8F0; padding-top: 0.75rem; margin-top: 0.5rem;">
                        <div style="font-weight: 700; font-size: 0.75rem; color: #1E293B; margin-bottom: 0.35rem;">سندات القبض المسجلة:</div>
                        <?php foreach ($payments as $pay): ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 4px; padding: 0.4rem 0.6rem; margin-bottom: 0.35rem; font-size: 0.74rem;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span><?= ($pay['payment_for'] === 'tailoring') ? 'خياطة' : 'قماش' ?>: <strong><?= number_format((float)$pay['amount'], 2) ?> ر.ي</strong></span>
                                    <span style="color: #059669; font-weight: 700;">مدفوع</span>
                                </div>
                                <div style="color: #64748B; font-size: 0.68rem;"><?= htmlspecialchars($pay['payment_method_note'] ?? 'دفع يدوي') ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Administrative Actions Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #6B21A8;"></i>
                    <span>إجراءات إدارية</span>
                </h4>
            </div>
            <div class="detail-panel-body">
                <form method="POST" action="" onsubmit="return confirm('تأكيد حذف هذا الطلب نهائياً مع كافة القياسات وسجلات التدقيق؟ لا يمكن التراجع.');"> <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="delete_order">
                    <button type="submit" class="btn-icon-only btn-danger" style="width: 100%; padding: 0.55rem; font-size: 0.82rem; font-weight: 700;">
                        <i class="fas fa-trash-can"></i> حذف الطلب نهائياً من المنصة
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

