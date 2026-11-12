<?php
/**
 * AROVA — Fabric Shop Portal: Payments & Financial Ledger
 * Revenue from fabric supplies, invoices, and settlement records
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Fetch Financial Records for this fabric shop
$stmt = $db->prepare("
    SELECT of.*, o.order_number, o.item_type,
           f.name AS fabric_name,
           t.shop_name AS tailor_shop_name,
           u_cust.full_name AS customer_name
    FROM order_fabrics of
    JOIN orders o ON of.order_id = o.id
    JOIN fabrics f ON of.fabric_id = f.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u_cust ON c.user_id = u_cust.id
    WHERE of.shop_id = ?
    ORDER BY of.id DESC
");
$stmt->execute([$shopId]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$totalSales = 0.0;
$deliveredSales = 0.0;
$pendingSales = 0.0;

foreach ($transactions as $t) {
    $amt = (float)$t['total_price'];
    $totalSales += $amt;
    if ($t['status'] === 'delivered') {
        $deliveredSales += $amt;
    } else {
        $pendingSales += $amt;
    }
}

$activeMenu = 'payments';
$pageTitle = 'المبيعات والمستحقات المالية للأقمشة';
$pageSubtitle = 'كشف حساب مبيعات وتوريد الأقمشة، المستحقات المسددة، والمبالغ بانتظار التحصيل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الحساب والمالية', 'url' => ''],
    ['title' => 'المبيعات والمدفوعات', 'url' => '']
];

$pageActions = '
    <button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة كشف الحساب"><i class="fas fa-print"></i></button>
    <a href="payments.php" class="btn-icon-only" title="تحديث البيانات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Financial KPI Cards -->
<div class="stats-grid" style="margin-bottom: 1.5rem;">
    <div class="stat-box">
        <div class="stat-title">إجمالي مبيعات الأقمشة المحققة</div>
        <div class="stat-value" style="color: #059669;"><?= formatPrice($deliveredSales) ?></div>
        <div class="stat-desc">عن طلبات تم قصها وتسليمها للخياطين</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">مبيعات جارية وقيد التوريد</div>
        <div class="stat-value" style="color: #D97706;"><?= formatPrice($pendingSales) ?></div>
        <div class="stat-desc">بانتظار استكمال التجهيز والتسليم</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">إجمالي المبيعات الكلية</div>
        <div class="stat-value" style="color: #612147;"><?= formatPrice($totalSales) ?></div>
        <div class="stat-desc">القيمة الإجمالية لكافة أذونات الصرف</div>
    </div>
</div>

<div class="detail-panel">
    <div class="detail-panel-header">
        <h3 class="detail-panel-title">
            <i class="fas fa-receipt" style="color: #059669;"></i>
            <span>سجل أذونات الصرف ومبيعات الأقمشة</span>
        </h3>
        <span style="font-size: 0.75rem; color: #64748B;"><?= count($transactions) ?> حركات مالية</span>
    </div>

    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>رقم الطلب</th>
                    <th>القماش المباع</th>
                    <th>الخياط المستلم</th>
                    <th>الكمية (أمتار)</th>
                    <th>سعر المتر</th>
                    <th>المبلغ الإجمالي</th>
                    <th>حالة التوريد والتحصيل</th>
                    <th>تاريخ القيد</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد حركات مبيعات أو سندات صرف مسجلة حتى الآن.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><strong style="font-family: monospace; color: #059669;">#SF-<?= str_pad((string)$t['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><span style="font-family: monospace; font-weight: 700;"><?= htmlspecialchars($t['order_number']) ?></span></td>
                            <td><strong><?= htmlspecialchars($t['fabric_name']) ?></strong></td>
                            <td><?= htmlspecialchars($t['tailor_shop_name'] ?? '—') ?></td>
                            <td><?= number_format((float)$t['meters_ordered'], 1) ?> م</td>
                            <td><?= formatPrice((float)$t['unit_price']) ?></td>
                            <td><strong style="color: #059669; font-size: 0.95rem;"><?= formatPrice((float)$t['total_price']) ?></strong></td>
                            <td>
                                <?php if ($t['status'] === 'delivered'): ?>
                                    <span style="color: #059669; font-weight: 700;">مسدد ومسلم للخياط</span>
                                <?php else: ?>
                                    <span style="color: #D97706; font-weight: 700;">قيد التجهيز</span>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($t['created_at'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

