<?php
/**
 * AROVA — Fabric Shop Portal: Payments & Financial Ledger
 * Revenue from fabric supplies, invoices, and settlement records
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$search = trim($_GET['search'] ?? '');
$settlementFilter = trim($_GET['settlement'] ?? '');

// Fetch Overall Metrics for KPI Cards
$allStmt = $db->prepare("
    SELECT of.total_price, of.shop_settlement_status
    FROM order_fabrics of
    JOIN orders o ON of.order_id = o.id
    WHERE of.shop_id = ? AND of.status NOT IN ('rejected_by_tailor', 'replaced', 'cancelled') AND o.status NOT IN ('rejected', 'cancelled')
");
$allStmt->execute([$shopId]);
$totalSales = 0.0;
$deliveredSales = 0.0;
$pendingSales = 0.0;
foreach ($allStmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
    $amt = (float)$t['total_price'];
    $totalSales += $amt;
    if (($t['shop_settlement_status'] ?? 'unpaid') === 'paid') {
        $deliveredSales += $amt;
    } else {
        $pendingSales += $amt;
    }
}

// Fetch Filtered Financial Records for Table
$sql = "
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
    WHERE of.shop_id = ? AND of.status NOT IN ('rejected_by_tailor', 'replaced', 'cancelled') AND o.status NOT IN ('rejected', 'cancelled')
";
$params = [$shopId];
if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR f.name LIKE ? OR t.shop_name LIKE ? OR of.shop_settlement_note LIKE ?)";
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term, $term);
}
if ($settlementFilter === 'paid' || $settlementFilter === 'unpaid') {
    $sql .= " AND of.shop_settlement_status = ?";
    $params[] = $settlementFilter;
}
$sql .= " ORDER BY of.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        <div class="stat-title">المستحقات المسددة من الخياطين</div>
        <div class="stat-value" style="color: #059669;"><?= formatPrice($deliveredSales) ?></div>
        <div class="stat-desc">مبالغ أقمشة تم تحصيلها وسدادها فعلياً</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">مستحقات غير مسددة عند الخياطين</div>
        <div class="stat-value" style="color: #D97706;"><?= formatPrice($pendingSales) ?></div>
        <div class="stat-desc">بانتظار السداد من حسابات الخياطين</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">إجمالي المبيعات الكلية</div>
        <div class="stat-value" style="color: #612147;"><?= formatPrice($totalSales) ?></div>
        <div class="stat-desc">القيمة الإجمالية لكافة أذونات الصرف</div>
    </div>
</div>

<!-- Search & Filter Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث برقم الطلب، اسم القماش، اسم الخياط، أو بيان السداد..." value="<?= htmlspecialchars($search) ?>" style="padding-right: 32px;">
        </div>

        <div style="width: 185px;">
            <select name="settlement" class="form-control" onchange="this.form.submit()">
                <option value="">كافة حالات السداد</option>
                <option value="unpaid" <?= $settlementFilter === 'unpaid' ? 'selected' : '' ?>>غير مسدد من الخياط</option>
                <option value="paid" <?= $settlementFilter === 'paid' ? 'selected' : '' ?>>مسدد للمتجر</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
        <?php if ($search !== '' || $settlementFilter !== ''): ?>
            <a href="payments.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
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
                    <th>حالة التوريد</th>
                    <th>التسديد من الخياط</th>
                    <th>تاريخ القيد</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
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
                                <?= renderUnifiedFabricStatus($t['status']) ?>
                            </td>
                            <td>
                                <?= renderShopSettlementBadge($t['shop_settlement_status'] ?? 'unpaid') ?>
                                <?php if (!empty($t['shop_settlement_note'])): ?>
                                    <div style="font-size: 0.7rem; color: #64748B; margin-top: 0.15rem;"><?= htmlspecialchars($t['shop_settlement_note']) ?></div>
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

