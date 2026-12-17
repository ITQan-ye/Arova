<?php
/**
 * AROVA — Tailor Portal: Financial Ledger, Balance Sheet & Unpaid Shop Fabrics Settlement
 * Shows what is owed TO the tailor by customers vs what is owed BY the tailor to fabric shops.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'settle_fabric_shop') {
        $ofId = (int)($_POST['order_fabric_id'] ?? 0);
        $note = trim($_POST['settlement_note'] ?? 'سداد قيمة القماش لمتجر الأقمشة');
        $res = settleOrderFabricToShop($db, $ofId, (int)$tailorId, (int)$userId, $note);
        if ($res['success']) {
            $_SESSION['flash_success'] = "تم تسديد مبلغ (" . formatPrice((float)$res['amount']) . ") لمتجر ({$res['shop_name']}) وتوثيقه بنجاح.";
        } else {
            $_SESSION['flash_error'] = $res['error'] ?? 'تعذر تسجيل التسديد.';
        }
        $redirTab = trim($_POST['redirect_tab'] ?? 'unpaid_shops');
        header("Location: payments.php?tab=" . urlencode($redirTab));
        exit;
    }

    if ($action === 'delete_payment') {
        $pId = (int)($_POST['payment_id'] ?? 0);
        if ($pId > 0) {
            $stmt = $db->prepare("DELETE FROM payments WHERE id = ? AND payment_for = 'tailoring' AND order_id IN (SELECT id FROM orders WHERE tailor_id = ?)");
            $stmt->execute([$pId, $tailorId]);
            $_SESSION['flash_success'] = "تم حذف سند القبض بنجاح.";
        }
        header("Location: payments.php?tab=receipts");
        exit;
    }
}

$search = trim($_GET['search'] ?? '');
$tab = trim($_GET['tab'] ?? 'unpaid_shops');
if (!in_array($tab, ['unpaid_shops', 'balance_sheet', 'receipts', 'settled_shops'], true)) {
    $tab = 'unpaid_shops';
}

// 1. Overall Financial Summary (الذي لك والذي عليك)
$summary = getTailorFinancialSummary($db, (int)$tailorId);

// 2. Unpaid & Settled Shop Fabrics Lists
$fabSql = "
    SELECT ofb.*, o.order_number, o.item_type, o.status AS order_status, o.tailoring_price,
           f.name AS fabric_name, f.color AS fabric_color,
           fs.shop_name, fs.city AS shop_city, u_shop.phone_number AS shop_phone,
           u_cust.full_name AS customer_name,
           (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.order_id = o.id AND p.payment_for = 'tailoring' AND p.status = 'paid') AS customer_paid_amount
    FROM order_fabrics ofb
    JOIN orders o ON ofb.order_id = o.id
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    LEFT JOIN users u_shop ON fs.user_id = u_shop.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ?
      AND ofb.is_active = 1
      AND ofb.status NOT IN ('rejected_by_tailor', 'cancelled', 'replaced')
      AND o.status NOT IN ('rejected', 'cancelled')
";
$fabParams = [$tailorId];
if ($search !== '') {
    $fabSql .= " AND (o.order_number LIKE ? OR f.name LIKE ? OR fs.shop_name LIKE ? OR u_cust.full_name LIKE ?)";
    $term = '%' . $search . '%';
    array_push($fabParams, $term, $term, $term, $term);
}
$fabSql .= " ORDER BY ofb.id DESC";
$fabStmt = $db->prepare($fabSql);
$fabStmt->execute($fabParams);
$allShopFabrics = $fabStmt->fetchAll(PDO::FETCH_ASSOC);

$unpaidShopFabrics = array_values(array_filter($allShopFabrics, fn($r) => ($r['shop_settlement_status'] ?? 'unpaid') === 'unpaid'));
$settledShopFabrics = array_values(array_filter($allShopFabrics, fn($r) => ($r['shop_settlement_status'] ?? 'unpaid') === 'paid'));

// 3. Per-order Balance Sheet (كشف الذي لك والذي عليك لكل طلب)
$balSql = "
    SELECT o.id, o.order_number, o.item_type, o.status, o.fabric_source,
           COALESCE(o.tailoring_price, 0) AS tailoring_price,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
           ofb.id AS order_fabric_id, COALESCE(ofb.total_price, 0) AS fabric_price,
           ofb.shop_settlement_status, fs.shop_name, f.name AS fabric_name,
           (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.order_id = o.id AND p.payment_for = 'tailoring' AND p.status = 'paid') AS customer_paid
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1 AND ofb.status NOT IN ('rejected_by_tailor', 'cancelled', 'replaced')
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    WHERE o.tailor_id = ? AND o.status NOT IN ('rejected', 'cancelled')
";
$balParams = [$tailorId];
if ($search !== '') {
    $balSql .= " AND (o.order_number LIKE ? OR u_cust.full_name LIKE ? OR fs.shop_name LIKE ?)";
    $term = '%' . $search . '%';
    array_push($balParams, $term, $term, $term);
}
$balSql .= " ORDER BY o.id DESC";
$balStmt = $db->prepare($balSql);
$balStmt->execute($balParams);
$balanceRows = $balStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Customer Tailoring Payment Receipts
$paySql = "
    SELECT p.*, o.order_number, o.item_type,
           u_payer.full_name AS customer_name, u_payer.phone_number AS customer_phone
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN users u_payer ON p.payer_user_id = u_payer.id
    WHERE o.tailor_id = ? AND p.payment_for = 'tailoring'
";
$payParams = [$tailorId];
if ($search !== '') {
    $paySql .= " AND (o.order_number LIKE ? OR u_payer.full_name LIKE ? OR p.payment_method_note LIKE ?)";
    $term = '%' . $search . '%';
    array_push($payParams, $term, $term, $term);
}
$paySql .= " ORDER BY p.id DESC";
$payStmt = $db->prepare($paySql);
$payStmt->execute($payParams);
$payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'payments';
$pageTitle = 'الحسابات المالية وتسديد متاجر الأقمشة';
$pageSubtitle = 'متابعة الذي لك عند العميلات، والذي عليك لمتاجر الأقمشة، وتسديد قيمة الأقمشة بأي وقت';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المالية والمدفوعات', 'url' => '']
];

$pageActions = '
    <a href="payments.php?tab=' . urlencode($tab) . '" class="btn-icon-only" title="تحديث السجل"><i class="fas fa-arrows-rotate"></i></a>
    <a href="record-payment.php" class="btn-icon-only btn-primary" title="تسجيل سند قبض من عميلة"><i class="fas fa-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- KPI Stats Row: الذي لك والذي عليك -->
<div class="stats-grid" style="margin-bottom: 1.25rem;">
    <div class="stat-box">
        <div class="stat-title">المتبقي لك عند العميلات</div>
        <div class="stat-value" style="color: #0284C7; font-size: 1.25rem;">
            <?= formatPrice($summary['total_customer_remaining']) ?>
        </div>
        <div class="stat-desc">من إجمالي <?= formatPrice($summary['total_customer_billed']) ?> (خياطة + قماش)</div>
    </div>

    <div class="stat-box">
        <div class="stat-title">المقبوض المحصّل من العميلات</div>
        <div class="stat-value" style="color: #059669; font-size: 1.25rem;">
            <?= formatPrice($summary['total_customer_paid']) ?>
        </div>
        <div class="stat-desc"><?= count($payments) ?> سندات قبض مسجلة</div>
    </div>

    <div class="stat-box" style="<?= $summary['unpaid_shop_count'] > 0 ? 'border-color: #FECACA; background: #FFF5F5;' : '' ?>">
        <div class="stat-title">المستحق عليك لمتاجر الأقمشة</div>
        <div class="stat-value" style="color: <?= $summary['unpaid_shop_amount'] > 0 ? '#DC2626' : '#059669' ?>; font-size: 1.25rem;">
            <?= formatPrice($summary['unpaid_shop_amount']) ?>
        </div>
        <div class="stat-desc"><?= $summary['unpaid_shop_count'] ?> أقمشة غير مسددة للمتاجر</div>
    </div>

    <div class="stat-box">
        <div class="stat-title">المسدد للمتاجر / صافي الرصيد</div>
        <div class="stat-value" style="color: #612147; font-size: 1.25rem;">
            <?= formatPrice($summary['paid_shop_amount']) ?>
        </div>
        <div class="stat-desc">صافي رصيدك الصافي المتوقع: <?= formatPrice($summary['projected_tailor_net']) ?></div>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="payments.php?tab=unpaid_shops<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="tab-item <?= $tab === 'unpaid_shops' ? 'active' : '' ?>">
        <span>أقمشة غير مسددة للمتاجر</span>
        <span class="tab-badge" style="<?= count($unpaidShopFabrics) > 0 ? 'background:#DC2626; color:#fff;' : '' ?>"><?= count($unpaidShopFabrics) ?></span>
    </a>
    <a href="payments.php?tab=balance_sheet<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="tab-item <?= $tab === 'balance_sheet' ? 'active' : '' ?>">
        <span>كشف الذي لك والذي عليك</span>
        <span class="tab-badge"><?= count($balanceRows) ?></span>
    </a>
    <a href="payments.php?tab=receipts<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="tab-item <?= $tab === 'receipts' ? 'active' : '' ?>">
        <span>مقبوضات العميلات</span>
        <span class="tab-badge"><?= count($payments) ?></span>
    </a>
    <a href="payments.php?tab=settled_shops<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="tab-item <?= $tab === 'settled_shops' ? 'active' : '' ?>">
        <span>المسدد للمتاجر</span>
        <span class="tab-badge"><?= count($settledShopFabrics) ?></span>
    </a>
</div>

<!-- Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.65rem; flex: 1; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
        <div style="position: relative; flex: 1; min-width: 240px;">
            <i class="fas fa-search" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.82rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث برقم الطلب، اسم العميلة، القماش، أو متجر الأقمشة..." 
                   value="<?= htmlspecialchars($search) ?>" style="padding-right: 2.1rem; font-size: 0.82rem;">
        </div>
        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
        <?php if ($search !== ''): ?>
            <a href="payments.php?tab=<?= urlencode($tab) ?>" class="btn-icon-only btn-filter-reset" title="إلغاء البحث"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<?php if ($tab === 'unpaid_shops'): ?>
    <!-- Tab 1: Unpaid Fabrics Owed to Shops -->
    <div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="detail-panel-header">
            <div class="detail-panel-title">
                <i class="fas fa-store" style="color: #DC2626;"></i>
                <span>قائمة الأقمشة غير المسددة لمتاجر الأقمشة (مستحقات عليك)</span>
            </div>
            <span style="font-size: 0.75rem; color: #64748B;">يمكنك التسديد للمتجر بعد التسليم أو بأي وقت</span>
        </div>
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th>السند / الطلب</th>
                        <th>متجر الأقمشة</th>
                        <th>القماش والأمتار</th>
                        <th>حالة القماش والطلب</th>
                        <th>تحصيل العميلة</th>
                        <th>المبلغ المطلوب للمتجر</th>
                        <th style="text-align: center; width: 110px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($unpaidShopFabrics)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748B; padding: 2.5rem;">
                                لا توجد أقمشة غير مسددة للمتاجر حالياً. جميع حسابات المتاجر مسددة!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($unpaidShopFabrics as $uf):
                            $custTotal = (float)($uf['tailoring_price'] ?? 0) + (float)$uf['total_price'];
                            $custPaid  = (float)($uf['customer_paid_amount'] ?? 0);
                        ?>
                            <tr>
                                <td>
                                    <strong style="font-family: monospace; color: var(--color-primary);">#SF-<?= str_pad((string)$uf['id'], 5, '0', STR_PAD_LEFT) ?></strong>
                                    <div style="font-size: 0.76rem; color: #334155; font-weight: 700;"><?= htmlspecialchars($uf['order_number']) ?></div>
                                    <div style="font-size: 0.72rem; color: #64748B;">العميلة: <?= htmlspecialchars($uf['customer_name'] ?? '—') ?></div>
                                </td>
                                <td>
                                    <strong style="color: #0F172A;"><?= htmlspecialchars($uf['shop_name'] ?? 'متجر أقمشة') ?></strong>
                                    <div style="font-size: 0.73rem; color: #64748B;"><?= htmlspecialchars($uf['shop_city'] ?? '') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($uf['fabric_name'] ?? 'قماش') ?></strong>
                                    <div style="font-size: 0.74rem; color: #64748B;"><?= number_format((float)$uf['meters_ordered'], 1) ?> م × <?= formatPrice((float)$uf['unit_price']) ?></div>
                                </td>
                                <td>
                                    <div><?= renderUnifiedFabricStatus($uf['status'], true) ?></div>
                                    <div style="margin-top: 0.25rem;"><?= renderTailorOrderStatusBadge($uf['order_status']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.78rem;">
                                        المحصّل: <strong style="color: #059669;"><?= formatPrice($custPaid) ?></strong>
                                    </div>
                                    <div style="font-size: 0.74rem; color: #64748B;">
                                        الإجمالي: <?= formatPrice($custTotal) ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="color: #DC2626; font-size: 0.95rem;"><?= formatPrice((float)$uf['total_price']) ?></strong>
                                    <div style="font-size: 0.7rem; color: #DC2626;">غير مسدد للمتجر</div>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; justify-content: center;">
                                        <button type="button"
                                                class="btn-icon-only btn-sm btn-success"
                                                title="تسديد قيمة القماش للمتجر الآن"
                                                onclick="openSettleShopModal(<?= (int)$uf['id'] ?>, '<?= htmlspecialchars(addslashes($uf['shop_name'] ?? 'المتجر'), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($uf['fabric_name'] ?? 'القماش'), ENT_QUOTES) ?>', '<?= htmlspecialchars(formatPrice((float)$uf['total_price']), ENT_QUOTES) ?>', 'unpaid_shops')">
                                            <i class="fas fa-money-bill-transfer"></i>
                                        </button>
                                        <a href="order-details.php?id=<?= (int)$uf['order_id'] ?>" class="btn-icon-only btn-sm" title="عرض تفاصيل الطلب">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'balance_sheet'): ?>
    <!-- Tab 2: Detailed Per-Order Balance Sheet -->
    <div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="detail-panel-header">
            <div class="detail-panel-title">
                <i class="fas fa-scale-balanced" style="color: var(--color-primary);"></i>
                <span>كشف الحسابات التفصيلي (الذي لك على العميلة والذي عليك للمتجر)</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th>الطلب والعميلة</th>
                        <th>حالة الطلب</th>
                        <th>أجرة الخياطة</th>
                        <th>تكلفة القماش</th>
                        <th>الإجمالي على العميلة</th>
                        <th>المقبوض / المتبقي (لك)</th>
                        <th>حساب المتجر (عليك)</th>
                        <th style="text-align: center; width: 120px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($balanceRows)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد طلبات مطابقة.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($balanceRows as $br):
                            $fee = (float)$br['tailoring_price'];
                            $fab = (float)$br['fabric_price'];
                            $tot = $fee + $fab;
                            $paid = (float)$br['customer_paid'];
                            $rem = max(0.0, $tot - $paid);
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($br['order_number']) ?></strong>
                                    <div style="font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($br['customer_name']) ?></div>
                                </td>
                                <td><?= renderTailorOrderStatusBadge($br['status']) ?></td>
                                <td><?= formatPrice($fee) ?></td>
                                <td>
                                    <?php if ($fab > 0): ?>
                                        <strong style="color: #0284C7;"><?= formatPrice($fab) ?></strong>
                                        <div style="font-size: 0.7rem; color: #64748B;"><?= htmlspecialchars($br['shop_name'] ?? '') ?></div>
                                    <?php else: ?>
                                        <span style="color: #94A3B8;">قماش العميلة</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= formatPrice($tot) ?></strong></td>
                                <td>
                                    <div style="font-size: 0.78rem; color: #059669; font-weight: 700;">مقبوض: <?= formatPrice($paid) ?></div>
                                    <div style="font-size: 0.76rem; color: <?= $rem > 0 ? '#DC2626' : '#059669' ?>; font-weight: 700;">متبقي: <?= formatPrice($rem) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($br['order_fabric_id']) && $fab > 0): ?>
                                        <?= renderShopSettlementBadge($br['shop_settlement_status'] ?? 'unpaid') ?>
                                    <?php else: ?>
                                        <span style="color: #94A3B8; font-size: 0.76rem;">لا يوجد</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; justify-content: center;">
                                        <a href="record-payment.php?order_id=<?= (int)$br['id'] ?>" class="btn-icon-only btn-sm" title="تسجيل قبض من العميلة">
                                            <i class="fas fa-hand-holding-dollar"></i>
                                        </a>
                                        <?php if (!empty($br['order_fabric_id']) && $fab > 0 && ($br['shop_settlement_status'] ?? 'unpaid') === 'unpaid'): ?>
                                            <button type="button"
                                                    class="btn-icon-only btn-sm btn-success"
                                                    title="تسديد قيمة القماش للمتجر"
                                                    onclick="openSettleShopModal(<?= (int)$br['order_fabric_id'] ?>, '<?= htmlspecialchars(addslashes($br['shop_name'] ?? 'المتجر'), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($br['fabric_name'] ?? 'القماش'), ENT_QUOTES) ?>', '<?= htmlspecialchars(formatPrice($fab), ENT_QUOTES) ?>', 'balance_sheet')">
                                                <i class="fas fa-money-bill-transfer"></i>
                                            </button>
                                        <?php endif; ?>
                                        <a href="order-details.php?id=<?= (int)$br['id'] ?>" class="btn-icon-only btn-sm" title="تفاصيل الطلب">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'settled_shops'): ?>
    <!-- Tab 4: Settled Fabric Payments History -->
    <div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="detail-panel-header">
            <div class="detail-panel-title">
                <i class="fas fa-check-double" style="color: #059669;"></i>
                <span>سجل تسديدات الأقمشة المكتملة لمتاجر الأقمشة</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th>السند / الطلب</th>
                        <th>متجر الأقمشة</th>
                        <th>القماش</th>
                        <th>المبلغ المسدد</th>
                        <th>بيان السداد</th>
                        <th>تاريخ التسديد</th>
                        <th style="text-align: center; width: 80px;">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($settledShopFabrics)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد تسديدات مكتملة للمتاجر بعد.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($settledShopFabrics as $sf): ?>
                            <tr>
                                <td>
                                    <strong style="font-family: monospace; color: #059669;">#SF-<?= str_pad((string)$sf['id'], 5, '0', STR_PAD_LEFT) ?></strong>
                                    <div style="font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($sf['order_number']) ?></div>
                                </td>
                                <td><strong><?= htmlspecialchars($sf['shop_name'] ?? 'متجر') ?></strong></td>
                                <td><?= htmlspecialchars($sf['fabric_name'] ?? 'قماش') ?> (<?= number_format((float)$sf['meters_ordered'], 1) ?> م)</td>
                                <td><strong style="color: #059669;"><?= formatPrice((float)$sf['total_price']) ?></strong></td>
                                <td><span style="font-size: 0.8rem; color: #334155;"><?= htmlspecialchars($sf['shop_settlement_note'] ?: 'تم السداد') ?></span></td>
                                <td><span style="font-size: 0.76rem; color: #64748B;"><?= $sf['shop_settled_at'] ? date('Y-m-d h:i A', strtotime($sf['shop_settled_at'])) : '—' ?></span></td>
                                <td style="text-align: center;">
                                    <a href="order-details.php?id=<?= (int)$sf['order_id'] ?>" class="btn-icon-only btn-sm" title="عرض تفاصيل الطلب">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- Tab 3: Customer Receipts Ledger -->
    <div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th style="width: 100px;">رقم السند</th>
                        <th>الطلب المرتبط</th>
                        <th>العميلة والاتصال</th>
                        <th>المبلغ المقبوض</th>
                        <th>طريقة وملاحظات القبض</th>
                        <th>الحالة</th>
                        <th>تاريخ القبض</th>
                        <th style="text-align: center; width: 100px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                                لا توجد مدفوعات أو سندات قبض مسجلة حتى الآن.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><strong>#REC-<?= str_pad((string)$p['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                                <td>
                                    <strong style="color: #1E293B;"><?= htmlspecialchars($p['order_number']) ?></strong>
                                    <div style="font-size: 0.75rem; color: #64748B;"><?= htmlspecialchars($p['item_type']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($p['customer_name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($p['customer_phone']) ?></bdi></div>
                                </td>
                                <td>
                                    <strong style="color: #059669; font-size: 0.95rem;"><?= formatPrice((float)$p['amount']) ?></strong>
                                </td>
                                <td>
                                    <span style="font-size: 0.82rem; color: #334155;"><?= htmlspecialchars($p['payment_method_note'] ?: 'نقداً بالخياط') ?></span>
                                </td>
                                <td>
                                    <?php if ($p['status'] === 'paid'): ?>
                                        <span style="color: #059669; font-weight: 700;">تم الاستلام</span>
                                    <?php else: ?>
                                        <span style="color: #D97706; font-weight: 700;">معلق</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-size: 0.76rem; color: #64748B;"><?= date('Y-m-d h:i A', strtotime($p['recorded_at'])) ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">
                                        <a href="order-details.php?id=<?= (int)$p['order_id'] ?>" class="btn-icon-only btn-sm" title="عرض تفاصيل الطلب">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سند القبض هذا نهائياً؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                                            <input type="hidden" name="action" value="delete_payment">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف السند">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Centered Modal for Settling Shop Payment -->
<div id="settleShopModal" class="aq-modal-backdrop" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:99999; align-items:center; justify-content:center; padding:1rem;">
    <div style="background:#fff; border-radius:10px; max-width:440px; width:100%; box-shadow:0 20px 50px rgba(0,0,0,0.2); overflow:hidden; border:1px solid #E2E8F0;">
        <div style="padding:1rem 1.25rem; background:#FAFAFA; border-bottom:1px solid #E2E8F0; display:flex; justify-content:space-between; align-items:center;">
            <strong style="font-size:0.95rem; color:#0F172A;"><i class="fas fa-money-bill-transfer" style="color:#059669;"></i> تسديد قيمة القماش لمتجر الأقمشة</strong>
            <button type="button" onclick="closeSettleShopModal()" style="border:none; background:none; cursor:pointer; color:#64748B; font-size:1rem;"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="payments.php">
            <?= getCsrfField() ?>
            <input type="hidden" name="action" value="settle_fabric_shop">
            <input type="hidden" name="order_fabric_id" id="settleOfId" value="">
            <input type="hidden" name="redirect_tab" id="settleRedirectTab" value="unpaid_shops">
            <div style="padding:1.25rem; font-size:0.86rem; color:#334155; display:flex; flex-direction:column; gap:0.85rem;">
                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:6px; padding:0.75rem; display:flex; flex-direction:column; gap:0.35rem;">
                    <div>متجر الأقمشة: <strong id="settleShopName"></strong></div>
                    <div>القماش: <strong id="settleFabricName"></strong></div>
                    <div>المبلغ المطلوب تسديده: <strong id="settleAmount" style="color:#059669; font-size:1rem;"></strong></div>
                </div>
                <div>
                    <label class="form-label" style="font-weight:700;">طريقة وتفاصيل التسديد (اختياري):</label>
                    <input type="text" name="settlement_note" class="form-control" value="سداد نقدي / حوالة إلى متجر الأقمشة" placeholder="رقم الحوالة أو استلام نقدي...">
                </div>
            </div>
            <div style="padding:0.85rem 1.25rem; background:#F8FAFC; border-top:1px solid #E2E8F0; display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeSettleShopModal()">إلغاء</button>
                <button type="submit" class="btn btn-primary btn-sm" style="background:#059669; border-color:#059669; font-weight:700;">
                    <i class="fas fa-check"></i> تأكيد وتسجيل التسديد
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSettleShopModal(ofId, shopName, fabricName, amountText, tab) {
    document.getElementById('settleOfId').value = ofId;
    document.getElementById('settleShopName').textContent = shopName;
    document.getElementById('settleFabricName').textContent = fabricName;
    document.getElementById('settleAmount').textContent = amountText;
    document.getElementById('settleRedirectTab').value = tab || 'unpaid_shops';
    document.getElementById('settleShopModal').style.display = 'flex';
}
function closeSettleShopModal() {
    document.getElementById('settleShopModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

