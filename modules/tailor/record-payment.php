<?php
/**
 * AROVA — Tailor Portal: Record Manual Payment Receipt
 * Use Case: UC-EXE-04
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch orders of this tailor
$ordersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, o.tailoring_price, o.fabric_source,
           u_cust.id AS customer_user_id, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ? AND o.status NOT IN ('cancelled', 'rejected')
    ORDER BY o.id DESC
");
$ordersStmt->execute([$tailorId]);
$ordersList = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$orderId && !empty($ordersList)) {
    $orderId = (int)$ordersList[0]['id'];
}

$selectedOrder = null;
$paidSoFar = 0.0;
$fabricShopCost = 0.0;
$tailoringFee = 0.0;
$totalPrice = 0.0;
$remaining = 0.0;

if ($orderId > 0) {
    foreach ($ordersList as $ol) {
        if ($ol['id'] == $orderId) {
            $selectedOrder = $ol;
            break;
        }
    }

    if ($selectedOrder) {
        $pCheck = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = ? AND payment_for = 'tailoring' AND status = 'paid'");
        $pCheck->execute([$orderId]);
        $paidSoFar = (float)$pCheck->fetchColumn();

        $activeFab = getActiveOrderFabric($db, $orderId);
        if (
            $activeFab
            && ($selectedOrder['fabric_source'] ?? '') === 'shop_purchase'
            && !in_array($activeFab['status'], ['rejected_by_tailor', 'cancelled', 'replaced'], true)
        ) {
            $fabricShopCost = (float)($activeFab['total_price'] ?? 0);
        }

        $tailoringFee = (float)($selectedOrder['tailoring_price'] ?? 0);
        $totalPrice = $tailoringFee + $fabricShopCost;
        $remaining = max(0, $totalPrice - $paidSoFar);
    }
}

// Handle Form Submission
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $selectedOrder) {
    $amount = (float)($_POST['amount'] ?? 0);
    $methodNote = trim($_POST['payment_method_note'] ?? 'استلام نقدي بالخياط');

    if ($amount <= 0) {
        $errors[] = 'يرجى إدخال مبلغ صحيح أكبر من الصفر.';
    }

    if (empty($errors)) {
        $ins = $db->prepare("
            INSERT INTO payments (order_id, payment_for, payer_user_id, receiver_user_id, amount, status, payment_method_note, recorded_by_user_id, recorded_at)
            VALUES (?, 'tailoring', ?, ?, ?, 'paid', ?, ?, NOW())
        ");
        $ins->execute([
            $orderId,
            $selectedOrder['customer_user_id'],
            $userId,
            $amount,
            $methodNote,
            $userId
        ]);

        logOrderStatusChange(
            $db,
            $orderId,
            $selectedOrder['status'],
            null,
            'تسجيل استلام دفعة مالية يدوية',
            "تم تسجيل قبض مبلغ " . formatPrice($amount) . ". تفاصيل الدفع: {$methodNote}",
            $userId
        );

        $_SESSION['flash_success'] = 'تم تسجيل سند القبض بنجاح وتوثيق المبلغ في حساب العميلة والطلب!';
        header("Location: order-details.php?id=" . $orderId);
        exit;
    }
}

$activeMenu = 'record-payment';
$pageTitle = 'تسجيل سند قبض يدوي جديد';
$pageSubtitle = 'توثيق استلام دفعة نقدية أو حوالة بنكية لحساب طلب التفصيل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المدفوعات', 'url' => 'payments.php'],
    ['title' => 'تسجيل سند قبض', 'url' => '']
];

$pageActions = '
    <button type="submit" form="recordPaymentForm" class="btn-icon-only btn-success" title="حفظ وتوثيق سند القبض"><i class="fas fa-save"></i></button>
    <a href="payments.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Form -->
    <div class="two-col-main">
        
        <!-- Order Selector Toolbar -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-body" style="padding: 0.85rem 1rem;">
                <form method="GET" action="" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <label style="font-weight: 700; color: #1E293B; font-size: 0.85rem; white-space: nowrap;">
                        <i class="fas fa-list-check" style="color: var(--color-primary);"></i> اختيار الطلب المراد تسجيل القبض له:
                    </label>
                    <select name="order_id" onchange="this.form.submit();" class="form-control searchable-select" style="flex: 1; min-width: 250px;">
                        <?php foreach ($ordersList as $ol): ?>
                            <option value="<?= $ol['id'] ?>" <?= $orderId == $ol['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ol['order_number']) ?> — <?= htmlspecialchars($ol['item_type']) ?> (<?= htmlspecialchars($ol['customer_name']) ?>)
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
                        <i class="fas fa-hand-holding-dollar" style="color: var(--color-primary);"></i>
                        <span>بيانات سند القبض للطلب: <?= htmlspecialchars($selectedOrder['order_number']) ?></span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    
                    <form method="POST" action="" id="recordPaymentForm"> <?= getCsrfField() ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    المبلغ المقبوض (<?= htmlspecialchars(appCurrency()) ?>) <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="number" step="0.01" min="1" name="amount" class="form-control" 
                                       value="<?= htmlspecialchars($remaining > 0 ? $remaining : '') ?>" 
                                       placeholder="مثال: 5000" required>
                                <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">المبلغ الذي تم استلامه فعلياً بالريال.</div>
                            </div>

                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    طريقة وتفاصيل القبض <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="payment_method_note" class="form-control" 
                                       placeholder="مثال: نقداً بالخياط / تحويل الكريمي رقم 98214" 
                                       value="استلام نقدي بالخياط" required>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.75rem; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 1rem;">
                            <button type="submit" class="btn btn-success" style="font-size: 0.88rem; padding: 0.65rem 1.75rem; font-weight: 700;">
                                <i class="fas fa-check-circle"></i> حفظ وإصدار سند القبض
                            </button>
                            <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">إلغاء</a>
                        </div>
                    </form>

                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- Left Column: Financial Balance Sidebar -->
    <div class="two-col-side">
        <?php if ($selectedOrder): ?>
            <div class="detail-panel" style="position: sticky; top: 1rem;">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-calculator" style="color: var(--color-primary);"></i>
                        <span>الرصيد المالي للطلب</span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                    <div style="display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">العميلة:</span>
                            <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['customer_name']) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">أجرة الخياطة:</span>
                            <strong style="color: #1E293B;"><?= formatPrice($tailoringFee) ?></strong>
                        </div>
                        <?php if ($fabricShopCost > 0): ?>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">قيمة القماش:</span>
                                <strong style="color: #0284C7;"><?= formatPrice($fabricShopCost) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">إجمالي المطلوب:</span>
                            <strong style="color: #1E293B;"><?= formatPrice($totalPrice) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">المقبوض سابقاً:</span>
                            <strong style="color: #059669;"><?= formatPrice($paidSoFar) ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 1px dashed #E2E8F0; padding-top: 0.4rem;">
                            <span style="color: #64748B;">المتبقي للدفع:</span>
                            <strong style="color: <?= $remaining > 0 ? '#DC2626' : '#059669' ?>; font-size: 0.95rem;">
                                <?= formatPrice($remaining) ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
