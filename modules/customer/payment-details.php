<?php
/**
 * AROVA — Customer Portal: Payment Receipt & Details
 * Use Case: UC-1.9
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$paymentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($paymentId <= 0) {
    header("Location: payments.php");
    exit;
}

$stmt = $db->prepare("
    SELECT p.*, o.order_number, o.item_type,
           u_rec.full_name AS receiver_name, u_rec.role AS receiver_role,
           u_rec.email AS receiver_email
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    LEFT JOIN users u_rec ON p.receiver_user_id = u_rec.id
    WHERE p.id = ? AND o.customer_id = ?
");
$stmt->execute([$paymentId, $customerId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    $pageTitle = 'سند غير موجود';
    $breadcrumbs = [['title' => 'المدفوعات', 'url' => 'payments.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">سند الدفع غير موجود.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

$activeMenu = 'payments';
$pageTitle = 'تفاصيل وسند الدفع #' . $payment['id'];
$breadcrumbs = [
    ['title' => 'المدفوعات', 'url' => 'payments.php'],
    ['title' => 'سند #' . $payment['id'], 'url' => '']
];

$pageBadgeHtml = ($payment['status'] === 'paid')
    ? '<span class="badge badge-success" style="font-size:0.72rem; padding:0.2rem 0.5rem;"><i class="fas fa-check"></i> تم السداد</span>'
    : '<span class="badge badge-warning" style="font-size:0.72rem; padding:0.2rem 0.5rem;"><i class="fas fa-clock"></i> بانتظار السداد</span>';

$pageActions = '
    <button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة سند الدفع">
        <i class="fas fa-print"></i>
    </button>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Payment Receipt -->
<div class="two-col-layout">

    <!-- Right Column: Official Invoice Receipt (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel" id="printReceiptArea">
            <div class="detail-panel-header" style="background: #F8FAFC;">
                <div class="detail-panel-title">
                    <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                    <span>إيصال مالي إلكتروني — معاملة #<?= $payment['id'] ?></span>
                </div>
                <div>
                    <?= $pageBadgeHtml ?>
                </div>
            </div>

            <div class="detail-panel-body" style="padding: 1.5rem;">
                <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #E2E8F0; padding-bottom: 1rem; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.25rem; font-weight: 800; color: #1E293B; margin: 0 0 0.2rem;"><?= htmlspecialchars(APP_NAME_AR) ?></h2>
                        <div style="color: #64748B; font-size: 0.8rem;">منصة تفصيل الأزياء النسائية الراقية</div>
                    </div>
                    <div style="text-align: left;">
                        <div style="font-weight: 700; color: #1E293B; font-size: 12px;">تاريخ العملية:</div>
                        <div style="color: #64748B; font-size: 0.82rem;"><?= date('d M Y — h:i A', strtotime($payment['recorded_at'] ?? 'now')) ?></div>
                    </div>
                </div>

                <div class="form-grid-2" style="margin-bottom: 1.5rem;">
                    <div>
                        <span style="font-size: 11px; color: #64748B; display: block;">الطرف الدافع:</span>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($currentUser['full_name']) ?></strong>
                        <div style="font-size: 11.5px; color: #64748B;"><?= htmlspecialchars($currentUser['email'] ?? '') ?></div>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: #64748B; display: block;">الطرف المستلم:</span>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($payment['receiver_name'] ?: 'المنصة') ?></strong>
                        <div style="font-size: 11.5px; color: #64748B;"><?= htmlspecialchars($payment['receiver_email'] ?? '') ?></div>
                    </div>
                </div>

                <table class="table-excel" style="width: 100%; border: 1px solid #E2E8F0; border-collapse: collapse; margin-bottom: 1.25rem;">
                    <thead>
                        <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                            <th style="padding: 0.65rem 0.85rem;">البند</th>
                            <th style="padding: 0.65rem 0.85rem;">رقم الطلب المرتبط</th>
                            <th style="padding: 0.65rem 0.85rem;">طريقة المعاملة</th>
                            <th style="padding: 0.65rem 0.85rem; text-align: left;">المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 0.75rem 0.85rem; font-weight: 600;">
                                <?= $payment['payment_for'] === 'tailoring' ? 'أجرة تفصيل وخياطة القطعة' : 'قيمة الأقمشة المشتراة' ?>
                            </td>
                            <td style="padding: 0.75rem 0.85rem;">
                                <a href="order-details.php?id=<?= $payment['order_id'] ?>" style="color: #2563EB; font-weight: 700;">
                                    <?= htmlspecialchars($payment['order_number']) ?>
                                </a>
                            </td>
                            <td style="padding: 0.75rem 0.85rem; color: #64748B;">
                                <?= htmlspecialchars($payment['payment_method_note'] ?: 'دفع إلكتروني موثق') ?>
                            </td>
                            <td style="padding: 0.75rem 0.85rem; text-align: left; font-weight: 800; font-size: 1.1rem; color: var(--color-primary);">
                                <?= number_format($payment['amount'], 2) ?> ر.س
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="background: #F8FAFC; border-radius: 4px; padding: 0.75rem; text-align: center; font-size: 11px; color: #64748B;">
                    هذا السند صادر إلكترونياً وموثق ضمن سجلات منصة AROVA ولا يتطلب ختماً ورقياً.
                </div>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Summary & Print Actions (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-file-invoice" style="color: var(--color-primary);"></i>
                    <span>إجراءات السند</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; text-align: center;">
                    <span style="font-size: 11px; color: #64748B; display: block;">المبلغ المسدد:</span>
                    <span style="font-size: 1.5rem; font-weight: 800; color: var(--color-primary);"><?= number_format($payment['amount'], 2) ?> ر.س</span>
                </div>

                <div>
                    <div style="color: #64748B; font-size: 11px;">رقم المعاملة:</div>
                    <div style="font-weight: 700; color: #1E293B;">#<?= $payment['id'] ?></div>
                </div>

                <div>
                    <div style="color: #64748B; font-size: 11px;">الطلب:</div>
                    <a href="order-details.php?id=<?= $payment['order_id'] ?>" style="color: #2563EB; font-weight: 700;">
                        <?= htmlspecialchars($payment['order_number']) ?> (<?= htmlspecialchars($payment['item_type']) ?>)
                    </a>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <button type="button" onclick="window.print();" class="btn btn-primary" style="width: 100%; padding: 0.55rem; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fas fa-print"></i> طباعة هذا السند
                </button>

                <a href="payments.php" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center;">
                    العودة لكافة المدفوعات
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
