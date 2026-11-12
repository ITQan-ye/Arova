<?php
/**
 * AROVA — Tailor Portal: Payments & Receipts Ledger
 * Use Case: UC-EXE-04
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Payment
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_payment') {
    $pId = (int)($_POST['payment_id'] ?? 0);
    if ($pId > 0) {
        $stmt = $db->prepare("DELETE FROM payments WHERE id = ? AND order_id IN (SELECT id FROM orders WHERE tailor_id = ?)");
        $stmt->execute([$pId, $tailorId]);
        $_SESSION['flash_success'] = "تم حذف سند القبض بنجاح.";
    }
    header("Location: payments.php");
    exit;
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT p.*, o.order_number, o.item_type,
           u_payer.full_name AS customer_name, u_payer.phone_number AS customer_phone
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN users u_payer ON p.payer_user_id = u_payer.id
    WHERE o.tailor_id = ? AND p.payment_for = 'tailoring'
";
$params = [$tailorId];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR u_payer.full_name LIKE ? OR p.payment_method_note LIKE ?)";
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totals
$totalCollected = 0.0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid') {
        $totalCollected += (float)$p['amount'];
    }
}

$activeMenu = 'payments';
$pageTitle = 'سجل المقبوضات وسندات القبض اليدوية';
$pageSubtitle = 'توثيق استلام العرابين والدفعات المتبقية لأجرة التفصيل نقداً أو بحوالة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المالية والمدفوعات', 'url' => '']
];

$pageActions = '
    <a href="payments.php" class="btn-icon-only" title="تحديث السجل"><i class="fas fa-arrows-rotate"></i></a>
    <a href="record-payment.php" class="btn-icon-only" title="تسجيل سند قبض جديد"><i class="fas fa-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- KPI Stats Row -->
<div class="stats-grid" style="margin-bottom: 1.25rem;">
    <div class="stat-box">
        <div class="stat-title">إجمالي المقبوضات المحصلة</div>
        <div class="stat-value" style="color: #059669; font-size: 1.35rem;">
            <?= number_format($totalCollected, 2) ?> <small style="font-size: 0.72rem;">ر.ي</small>
        </div>
        <div class="stat-desc">المبالغ المسجلة كمدفوعات مقبوضة بالخياط</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">عدد سندات القبض</div>
        <div class="stat-value"><?= count($payments) ?></div>
        <div class="stat-desc">عمليات دفع موثقة للعميلات</div>
    </div>
</div>

<!-- Toolbar -->
<div class="toolbar" style="margin-bottom: 1.25rem;">
    <form method="GET" action="" class="toolbar-filters" style="display: flex; gap: 0.75rem; flex: 1; align-items: center;">
        <div style="position: relative; flex: 1; max-width: 380px;">
            <i class="fas fa-search" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.82rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث برقم الطلب أو اسم العميلة أو رقم الحوالة..." 
                   value="<?= htmlspecialchars($search) ?>" style="padding-right: 2rem; font-size: 0.82rem;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm" style="font-size: 0.82rem;">بحث</button>
        <?php if ($search !== ''): ?>
            <a href="payments.php" class="btn btn-outline-secondary btn-sm" style="font-size: 0.82rem;">إلغاء</a>
        <?php endif; ?>
    </form>

    <div>
        <a href="record-payment.php" class="btn btn-primary btn-sm" style="font-size: 0.82rem;">
            <i class="fas fa-plus"></i> تسجيل سند قبض يدوي
        </a>
    </div>
</div>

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
                        <th style="text-align: center; width: 140px;">الإجراءات</th>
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
                                <td><strong>#REC-<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                                <td>
                                    <strong style="color: #1E293B;"><?= htmlspecialchars($p['order_number']) ?></strong>
                                    <div style="font-size: 0.75rem; color: #64748B;"><?= htmlspecialchars($p['item_type']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($p['customer_name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($p['customer_phone']) ?></bdi></div>
                                </td>
                                <td>
                                    <strong style="color: #059669; font-size: 0.95rem;"><?= formatPrice($p['amount']) ?></strong>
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
                                        <a href="order-details.php?id=<?= $p['order_id'] ?>" class="btn-icon-only btn-sm" title="عرض تفاصيل الطلب">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سند القبض هذا نهائياً؟');">
                                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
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

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

