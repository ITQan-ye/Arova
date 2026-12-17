<?php
/**
 * AROVA — Customer Portal: Payments & Invoices
 * Use Case: UC-1.9
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_payment_id'])) {
    $delPayId = (int)$_POST['delete_payment_id'];
    $chk = $db->prepare("SELECT p.id FROM payments p JOIN orders o ON p.order_id = o.id WHERE p.id = ? AND o.customer_id = ?");
    $chk->execute([$delPayId, $customerId]);
    if ($chk->fetchColumn()) {
        $db->prepare("DELETE FROM payments WHERE id = ?")->execute([$delPayId]);
        $_SESSION['flash_success'] = 'تم حذف سجل السند المالي بنجاح.';
        header("Location: payments.php");
        exit;
    }
}

$activeMenu = 'payments';
$pageTitle = 'المدفوعات والفواتير';
$pageSubtitle = 'سجل المدفوعات المنفصلة لأجور الخياطة وقيمة الأقمشة المشتراة';
$breadcrumbs = [
    ['title' => 'المدفوعات', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// Fetch customer payments (excluding internal Tailor <-> Shop settlement entries)
$stmt = $db->prepare("
    SELECT p.*, o.order_number, o.item_type,
           u_rec.full_name AS receiver_name, u_rec.role AS receiver_role
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    LEFT JOIN users u_rec ON p.receiver_user_id = u_rec.id
    WHERE o.customer_id = ? AND p.payer_user_id = ?
    ORDER BY p.recorded_at DESC
");
$stmt->execute([$customerId, (int)($currentUser['id'] ?? 0)]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totalPaid = 0;
$totalUnpaid = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid') {
        $totalPaid += (float)$p['amount'];
    } elseif ($p['status'] === 'unpaid') {
        $totalUnpaid += (float)$p['amount'];
    }
}
?>

<!-- Financial Statistics -->
<div class="stats-grid">
    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">إجمالي المبالغ المسددة</div>
            <div class="metric-value" style="color: #10B981;"><?= formatPrice($totalPaid) ?></div>
            <div class="metric-sub">مدفوعات طلبات التفصيل الموثقة</div>
        </div>
        <div class="metric-icon green">
            <i class="fas fa-receipt"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">مبالغ مستحقة أو قيد السداد</div>
            <div class="metric-value" style="color: <?= $totalUnpaid > 0 ? '#D97706' : '#64748B' ?>;"><?= formatPrice($totalUnpaid) ?></div>
            <div class="metric-sub">بانتظار التأكيد أو الاستلام</div>
        </div>
        <div class="metric-icon gold">
            <i class="fas fa-clock"></i>
        </div>
    </div>
</div>

<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-wallet" style="color: var(--color-primary);"></i>
            <span>سجل المعاملات والمدفوعات</span>
        </div>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                        <th style="padding: 0.75rem 1rem;">الطلب</th>
                        <th style="padding: 0.75rem 1rem;">بند الدفع</th>
                        <th style="padding: 0.75rem 1rem;">الجهة المستلمة</th>
                        <th style="padding: 0.75rem 1rem;">المبلغ</th>
                        <th style="padding: 0.75rem 1rem;">طريقة الدفع</th>
                        <th style="padding: 0.75rem 1rem;">الحالة</th>
                        <th style="padding: 0.75rem 1rem;">تاريخ التسجيل</th>
                        <th style="padding: 0.75rem 1rem; text-align: center;">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="8" style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                                لا توجد سجلات مدفوعات مسجلة حتى الآن
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                    <a href="order-details.php?id=<?= $p['order_id'] ?>" style="color: var(--color-primary); text-decoration: none;">
                                        <?= htmlspecialchars($p['order_number']) ?>
                                    </a>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?php if ($p['payment_for'] === 'tailoring'): ?>
                                        <span style="color: var(--color-primary); font-weight: 700;">أجرة الخياطة</span>
                                    <?php else: ?>
                                        <span style="color: #0284C7; font-weight: 700;">ثمن القماش</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #334155;">
                                    <?= htmlspecialchars($p['receiver_name'] ?: 'المنصة') ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 800; color: #0F172A;">
                                    <?= formatPrice((float)$p['amount']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #64748B;">
                                    <?= htmlspecialchars($p['payment_method_note'] ?: 'دفع إلكتروني / تحويل') ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?php if ($p['status'] === 'paid'): ?>
                                        <span style="color: #059669; font-weight: 700;">مسدد</span>
                                    <?php elseif ($p['status'] === 'unpaid'): ?>
                                        <span style="color: #D97706; font-weight: 700;">غير مسدد</span>
                                    <?php else: ?>
                                        <span style="color: #64748B;">غير مطلوب</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #64748B;">
                                    <?= date('Y-m-d', strtotime($p['recorded_at'] ?? 'now')) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center; justify-content: center;">
                                        <a href="payment-details.php?id=<?= $p['id'] ?>" class="btn-icon-only btn-sm" title="عرض السند / الإيصال">
                                            <i class="fas fa-receipt"></i>
                                        </a>
                                        <form method="POST" action="" onsubmit="return confirm('تأكيد حذف هذا السند المالي؟');" style="display: inline;"> <?= getCsrfField() ?>
                                            <input type="hidden" name="delete_payment_id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف السند">
                                                <i class="fas fa-trash-alt"></i>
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
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

