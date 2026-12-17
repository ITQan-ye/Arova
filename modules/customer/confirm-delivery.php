<?php
/**
 * AROVA — Customer Portal: Confirm Delivery & Close Order
 * Use Case: UC-1.13
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($orderId <= 0) {
    header("Location: my-orders.php");
    exit;
}

// Fetch Order
$orderStmt = $db->prepare("
    SELECT o.*, t.shop_name AS tailor_name, t.user_id AS tailor_user_id
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.id = ? AND o.customer_id = ?
");
$orderStmt->execute([$orderId, $customerId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو ليس لديكِ صلاحية عليه.';
    header("Location: my-orders.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();

        $upd = $db->prepare("
            UPDATE orders
            SET status = 'completed', completed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$orderId]);

        logOrderStatusHistory(
            $db,
            $orderId,
            $order['status'],
            'completed',
            'تأكيد استلام الفستان وإغلاق الطلب بنجاح',
            'أكدت العميلة استلام القطعة بنجاح ورضاها التام عن العمل',
            $currentUser['id']
        );

        if (!empty($order['tailor_user_id'])) {
            createNotification(
                $db,
                $order['tailor_user_id'],
                'تم تأكيد استلام الطلب بنجاح',
                "أكدت العميلة {$currentUser['full_name']} استلام الطلب {$order['order_number']} بنجاح واكتمال الخياطة.",
                "modules/tailor/order-details.php?id={$orderId}",
                'order'
            );
        }

        $db->commit();
        $_SESSION['flash_success'] = "مبروك! تم تأكيد استلام الفستان وإتمام الطلب بنجاح. يسعدنا تقييم تجربتكِ!";
        header("Location: feedback.php?order_id={$orderId}");
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        $error = 'حدث خطأ: ' . $e->getMessage();
    }
}

$activeMenu = 'my-orders';
$pageTitle = 'تأكيد استلام الفستان';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'تفاصيل الطلب', 'url' => 'order-details.php?id=' . $orderId],
    ['title' => 'تأكيد الاستلام', 'url' => '']
];

$pageActions = '
    <a href="order-details.php?id=' . $orderId . '" class="btn-icon-only" title="تفاصيل الطلب">
        <i class="fas fa-file-invoice"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1rem;"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- 2-Column Split Layout for Confirm Delivery -->
<div class="two-col-layout">

    <!-- Right Column: Confirmation Box (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel" style="text-align: center; padding: 2rem 1.5rem;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: #ECFDF5; color: #10B981; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin: 0 auto 1rem;">
                <i class="fas fa-box-open"></i>
            </div>

            <h2 style="font-size: 1.25rem; font-weight: 800; color: #1E293B; margin: 0 0 0.5rem;">
                تأكيد استلام الطلب رقم <?= htmlspecialchars($order['order_number']) ?>
            </h2>
            <p style="color: #64748B; font-size: 0.9rem; line-height: 1.6; margin-bottom: 1.5rem; max-width: 500px; margin-left: auto; margin-right: auto;">
                هل استلمتِ قطعة <strong><?= htmlspecialchars($order['item_type']) ?></strong> من الخياط <strong><?= htmlspecialchars($order['tailor_name']) ?></strong> وكانت مطابقة تماماً للمواصفات والقياسات المتفق عليها؟
            </p>

            <form method="POST" action=""> <?= getCsrfField() ?>
                <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                    <a href="order-details.php?id=<?= $orderId ?>" class="btn btn-outline-secondary">
                        إلغاء والعودة للطلب
                    </a>
                    <button type="submit" class="btn btn-primary" style="background: #10B981; border-color: #10B981; padding: 0.55rem 1.75rem; font-weight: 700;">
                        <i class="fas fa-check-circle"></i> نعم، أؤكد الاستلام بنجاح
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Left Column: Sticky Order Summary & Support (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: var(--color-primary);"></i>
                    <span>بيانات الطلب والخياط</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">الخياط المنفّذ:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['tailor_name']) ?></div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">الموديل:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['item_type']) ?></div>
                </div>
                <div style="border-top: 1px solid #F1F5F9; padding-top: 0.65rem; color: #64748B; font-size: 11.5px; line-height: 1.5;">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i> بتأكيد الاستلام، يتم تحويل حالة الطلب إلى مكتمل، وستتمكنين من تقييم جودة خياطة الخياط.
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
