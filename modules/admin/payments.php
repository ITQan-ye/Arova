<?php
/**
 * AROVA — Master Admin: Platform Financial & Payments Ledger
 * Comprehensive ledger of all tailoring and fabric transactions.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Payment Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $pId = (int)($_POST['payment_id'] ?? 0);

    if ($action === 'delete_payment' && $pId > 0) {
        $db->exec("DELETE FROM payments WHERE id = {$pId}");
        logAdminActivity($db, $adminId, 'delete_payment', "حذف سند الدفع رقم {$pId}");
        $_SESSION['flash_success'] = "تم حذف سند الدفع بنجاح.";
    }

    header("Location: payments.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$forFilter = trim($_GET['for'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT p.*, o.order_number, o.item_type,
           u_payer.full_name AS payer_name, u_payer.username AS payer_username,
           u_receiver.full_name AS receiver_name, u_receiver.username AS receiver_username,
           u_recorder.full_name AS recorder_name
    FROM payments p
    LEFT JOIN orders o ON p.order_id = o.id
    LEFT JOIN users u_payer ON p.payer_user_id = u_payer.id
    LEFT JOIN users u_receiver ON p.receiver_user_id = u_receiver.id
    LEFT JOIN users u_recorder ON p.recorded_by_user_id = u_recorder.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR u_payer.full_name LIKE ? OR u_receiver.full_name LIKE ? OR p.payment_method_note LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($forFilter !== '') {
    $sql .= " AND p.payment_for = ?";
    $params[] = $forFilter;
}

if ($statusFilter !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$paymentsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totals
$totalsStmt = $db->query("
    SELECT 
        COALESCE(SUM(amount), 0) AS total_sum,
        COALESCE(SUM(CASE WHEN payment_for = 'tailoring' AND status = 'paid' THEN amount ELSE 0 END), 0) AS tailoring_sum,
        COALESCE(SUM(CASE WHEN payment_for = 'fabric' AND status = 'paid' THEN amount ELSE 0 END), 0) AS fabric_sum
    FROM payments
");
$totals = $totalsStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'payments';
$pageTitle = 'العمليات المالية وسجلات الدفع المركزية';
$pageSubtitle = 'متابعة الدفعات النقدية والتحويلات الموثقة لحسابات الخياطين ومتاجر الأقمشة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'العمليات والطلبات', 'url' => 'orders.php'],
    ['title' => 'المالية والمدفوعات', 'url' => '']
];

$pageActions = '
    <a href="payments.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Financial KPI Cards -->
<div class="stats-grid-admin">
    <div class="stat-box-admin">
        <div class="stat-header">
            <span>إجمالي المقبوضات الموثقة</span>
            <i class="fas fa-wallet" style="color: #059669;"></i>
        </div>
        <div class="stat-value" style="color: #059669;"><?= number_format((float)$totals['total_sum'], 2) ?> <small style="font-size: 0.8rem;">ر.ي</small></div>
        <div class="stat-footer">كافة المقبوضات عبر المنصة</div>
    </div>

    <div class="stat-box-admin">
        <div class="stat-header">
            <span>مقبوضات الخياطة للخياطين</span>
            <i class="fas fa-scissors" style="color: #6B21A8;"></i>
        </div>
        <div class="stat-value" style="color: #6B21A8;"><?= number_format((float)$totals['tailoring_sum'], 2) ?> <small style="font-size: 0.8rem;">ر.ي</small></div>
        <div class="stat-footer">مستحقات الخياطة والتفصيل</div>
    </div>

    <div class="stat-box-admin">
        <div class="stat-header">
            <span>مقبوضات متاجر الأقمشة</span>
            <i class="fas fa-store" style="color: #065F46;"></i>
        </div>
        <div class="stat-value" style="color: #065F46;"><?= number_format((float)$totals['fabric_sum'], 2) ?> <small style="font-size: 0.8rem;">ر.ي</small></div>
        <div class="stat-footer">مبيعات الخامات والأمتار</div>
    </div>
</div>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث برقم الطلب، الدافع، المستلم، أو طريقة الدفع..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 160px;">
            <select name="for" class="form-control" onchange="this.form.submit()">
                <option value="">كافة أنواع الدفع</option>
                <option value="tailoring" <?= $forFilter === 'tailoring' ? 'selected' : '' ?>>خياطة وتفصيل</option>
                <option value="fabric" <?= $forFilter === 'fabric' ? 'selected' : '' ?>>شراء أقمشة</option>
            </select>
        </div>

        <div style="width: 140px;">
            <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">كافة الحالات</option>
                <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>مدفوع</option>
                <option value="unpaid" <?= $statusFilter === 'unpaid' ? 'selected' : '' ?>>غير مدفوع</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $forFilter !== '' || $statusFilter !== ''): ?>
            <a href="payments.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Payments Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 90px;">رقم السند</th>
                    <th>رقم الطلب</th>
                    <th>بند الدفعة</th>
                    <th>الدافع (العميلة)</th>
                    <th>المستلم</th>
                    <th>المبلغ</th>
                    <th>طريقة الدفع / الملاحظات</th>
                    <th>الحالة</th>
                    <th>تاريخ السند</th>
                    <th style="text-align: center; width: 60px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paymentsList)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد سندات دفع مسجلة تطابق البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paymentsList as $p): ?>
                        <tr>
                            <td>
                                <strong style="font-family: monospace; color: #64748B;">#<?= $p['id'] ?></strong>
                            </td>
                            <td>
                                <a href="order-details.php?id=<?= $p['order_id'] ?>" style="font-weight: 700; font-family: monospace; color: #612147; text-decoration: none;">
                                    <?= htmlspecialchars($p['order_number'] ?? '—') ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($p['payment_for'] === 'tailoring'): ?>
                                    <span style="font-weight: 600; color: #6B21A8;"><i class="fas fa-scissors"></i> خياطة</span>
                                <?php else: ?>
                                    <span style="font-weight: 600; color: #065F46;"><i class="fas fa-store"></i> قماش</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #1E293B;"><?= htmlspecialchars($p['payer_name'] ?? '—') ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;"><?= htmlspecialchars($p['receiver_name'] ?? '—') ?></div>
                            </td>
                            <td>
                                <strong style="color: #059669; font-size: 0.9rem;">
                                    <?= number_format((float)$p['amount'], 2) ?> ر.ي
                                </strong>
                            </td>
                            <td>
                                <span style="font-size: 0.78rem; color: #475569;"><?= htmlspecialchars($p['payment_method_note'] ?? 'دفع نقدي') ?></span>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'paid'): ?>
                                    <span style="color: #059669; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;"><i class="fas fa-circle" style="font-size: 0.45rem;"></i> مدفوع</span>
                                <?php else: ?>
                                    <span style="color: #DC2626; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;"><i class="fas fa-circle" style="font-size: 0.45rem;"></i> معلق</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($p['recorded_at'] ?? 'now')) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سند الدفع هذا؟');"> <?= getCsrfField() ?>
                                    <input type="hidden" name="action" value="delete_payment">
                                    <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف السند">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

