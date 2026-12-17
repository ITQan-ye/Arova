<?php
/**
 * AROVA — Customer Portal: Order Approval & Cost Confirmation
 * Use Case: UC-1.6
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header("Location: my-orders.php");
    exit;
}

// Fetch Order
$orderStmt = $db->prepare("
    SELECT o.*, t.shop_name AS tailor_name, t.city AS tailor_city, t.user_id AS tailor_user_id
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    WHERE o.id = ? AND o.customer_id = ?
");
$orderStmt->execute([$orderId, $customerId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو ليس لديكِ صلاحية عليه.';
    header("Location: my-orders.php");
    exit;
}

if ($order['status'] !== 'awaiting_customer_approval') {
    $_SESSION['flash_info'] = 'هذا الطلب ليس بحالة انتظار الاعتماد حالياً.';
    header("Location: order-details.php?id=" . $orderId);
    exit;
}

// Fetch Details & Measurements
$detailsStmt = $db->prepare("SELECT * FROM order_details WHERE order_id = ?");
$detailsStmt->execute([$orderId]);
$details = $detailsStmt->fetch(PDO::FETCH_ASSOC);

$measStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
$measStmt->execute([$orderId]);
$measurements = $measStmt->fetch(PDO::FETCH_ASSOC);

$activeOrderFabric = getActiveOrderFabric($db, $orderId);
$fabricCost = ($order['fabric_source'] === 'shop_purchase' && $activeOrderFabric && !in_array($activeOrderFabric['status'], ['rejected_by_tailor', 'cancelled', 'replaced'], true))
    ? (float)($activeOrderFabric['total_price'] ?? 0)
    : 0.0;
$totalOrderCost = (float)($order['tailoring_price'] ?? 0) + $fabricCost;

$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if ($action === 'approve') {
        try {
            $db->beginTransaction();

            $appInsert = $db->prepare("
                INSERT INTO order_approvals (order_id, user_id, approval_type, status, notes, created_at)
                VALUES (?, ?, 'cost_and_specs', 'approved', 'تم اعتماد التسعير والمواصفات من قبل العميلة', NOW())
            ");
            $appInsert->execute([$orderId, $currentUser['id']]);

            $activeFabric = getActiveOrderFabric($db, $orderId);
            $fabricAlreadyReceived = ($activeFabric && $activeFabric['status'] === 'received_by_tailor');
            $nextStatus = $fabricAlreadyReceived ? 'ready_to_start' : 'awaiting_fabric';
            $nextStage = $fabricAlreadyReceived ? 'cutting' : 'none';

            $updOrder = $db->prepare("
                UPDATE orders 
                SET status = ?, execution_stage = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $updOrder->execute([$nextStatus, $nextStage, $orderId]);

            $approvalHistoryNote = $fabricAlreadyReceived
                ? 'وافقت العميلة على بنود الخياطة والتسعير وموعد التسليم، والطلب جاهز للبدء في القص والتنفيذ.'
                : 'وافقت العميلة على بنود الخياطة والتسعير وموعد التسليم، والطلب الآن بانتظار توفير وتأكيد استلام القماش في المشغل.';

            logOrderStatusHistory(
                $db,
                $orderId,
                'awaiting_customer_approval',
                $nextStatus,
                'اعتماد بنود الخياطة والتسعير من العميلة',
                $approvalHistoryNote,
                $currentUser['id']
            );

            if (!empty($order['tailor_user_id'])) {
                $tailorLink = $fabricAlreadyReceived
                    ? "modules/tailor/execution.php?order_id={$orderId}"
                    : "modules/tailor/confirm-fabric.php?order_id={$orderId}";
                $tailorNotifMsg = $fabricAlreadyReceived
                    ? "اعتمدت العميلة {$currentUser['full_name']} المقاسات والتسعير وموعد التسليم للطلب رقم ({$order['order_number']}). الطلب الآن جاهز للبدء في مرحلة القص."
                    : "اعتمدت العميلة {$currentUser['full_name']} المقاسات والتسعير للطلب رقم ({$order['order_number']}). يرجى تأكيد استلام القماش عند توفره قبل بدء القص والتنفيذ.";
                createNotification(
                    $db,
                    (int)$order['tailor_user_id'],
                    'تم اعتماد تفاصيل وتسعير الطلب',
                    $tailorNotifMsg,
                    $tailorLink,
                    'order'
                );
            }

            $db->commit();

            $_SESSION['flash_success'] = "تم اعتماد تفاصيل الطلب والتسعير بنجاح! تم إشعار الخياط للبدء.";
            header("Location: " . getBaseUrl("modules/customer/order-details.php?id={$orderId}"));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء اعتماد الطلب: ' . $e->getMessage();
        }

    } elseif ($action === 'request_revision') {
        if (empty($notes)) {
            $errors[] = 'يُرجى كتابة التعديلات المطلوبة بوضوح للخياط.';
        } else {
            try {
                $db->beginTransaction();

                $appInsert = $db->prepare("
                    INSERT INTO order_approvals (order_id, user_id, approval_type, status, notes, created_at)
                    VALUES (?, ?, 'revision_request', 'rejected', ?, NOW())
                ");
                $appInsert->execute([$orderId, $currentUser['id'], $notes]);

                $updOrder = $db->prepare("
                    UPDATE orders 
                    SET status = 'revision_requested', updated_at = NOW()
                    WHERE id = ?
                ");
                $updOrder->execute([$orderId]);

                logOrderStatusHistory(
                    $db,
                    $orderId,
                    'awaiting_customer_approval',
                    'revision_requested',
                    'طلب تعديل التفاصيل من العميلة',
                    $notes,
                    $currentUser['id']
                );

                if (!empty($order['tailor_user_id'])) {
                    createNotification(
                        $db,
                        $order['tailor_user_id'],
                        'طلب مراجعة وتعديل على التسعير/التفاصيل',
                        "أرسلت العميلة {$currentUser['full_name']} ملاحظات تعديل على الطلب {$order['order_number']}: {$notes}",
                        "modules/tailor/order-details.php?id={$orderId}",
                        'order'
                    );
                }

                $db->commit();
                $_SESSION['flash_success'] = "تم إرسال طلب التعديل إلى الخياط بنجاح.";
                header("Location: " . getBaseUrl("modules/customer/order-details.php?id={$orderId}"));
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'حدث خطأ أثناء إرسال طلب التعديل: ' . $e->getMessage();
            }
        }
    }
}

$activeMenu = 'my-orders';
$pageTitle = 'اعتماد تفاصيل وتسعير الطلب';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'تفاصيل الطلب', 'url' => 'order-details.php?id=' . $orderId],
    ['title' => 'اعتماد الطلب', 'url' => '']
];

$pageBadgeHtml = '<span class="badge badge-warning" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;"><i class="fas fa-clock"></i> بانتظار اعتمادكِ</span>';

$pageActions = '
    <a href="order-details.php?id=' . $orderId . '" class="btn-icon-only" title="عرض تفاصيل الطلب">
        <i class="fas fa-file-invoice"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1rem;">
        <ul style="margin: 0; padding-right: 1.25rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- 2-Column Split Layout for Order Approval -->
<div class="two-col-layout">

    <!-- Right Column: Specifications & Measurements (2fr) -->
    <div class="two-col-main">

        <!-- Specifications Review -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-list-check" style="color: var(--color-primary);"></i>
                    <span>مواصفات الموديل والقماش المتفق عليها</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; margin-bottom: 0.75rem;">
                    <div style="color: #64748B; font-size: 11px;">نوع القطعة والموديل:</div>
                    <div style="font-weight: 700; color: #1E293B; font-size: 13.5px;"><?= htmlspecialchars($order['item_type']) ?></div>
                </div>

                <?php if (!empty($details['tailoring_specs'])): ?>
                    <div style="margin-bottom: 0.75rem;">
                        <div style="color: #64748B; font-size: 11px; margin-bottom: 0.25rem;">مواصفات وتفاصيل الخياطة:</div>
                        <div style="background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; padding: 0.75rem; color: #1E293B; line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($details['tailoring_specs'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($details['fabric_type_required'])): ?>
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem;">
                        <div style="color: #64748B; font-size: 11px;">القماش المطلوب:</div>
                        <div style="font-weight: 700; color: #059669;"><?= htmlspecialchars($details['fabric_type_required']) ?> (<?= $details['meters_required'] ?? '--' ?> متر)</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Measurements Review -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: #D97706;"></i>
                    <span>القياسات الموثقة بعد جلسة الزيارة</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php if ($measurements): ?>
                    <div class="form-grid-3" style="text-align: center;">
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الصدر</span>
                            <strong><?= $measurements['chest'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الخصر</span>
                            <strong><?= $measurements['waist'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الأرداف</span>
                            <strong><?= $measurements['hips'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الكتف</span>
                            <strong><?= $measurements['shoulder_width'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">الكم</span>
                            <strong><?= $measurements['sleeve_length'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem; border-radius: 4px;">
                            <span style="font-size: 0.75rem; color: #64748B; display: block;">طول الفستان</span>
                            <strong><?= $measurements['dress_length'] ?: '--' ?> سم</strong>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="color: #64748B; font-size: 0.88rem;">لا توجد تفاصيل مقاسات مسجلة بعد.</div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Cost & Decision Actions (1fr) -->
    <div class="two-col-side">

        <!-- Cost & Due Date Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-file-invoice-dollar" style="color: #D97706;"></i>
                    <span>بيانات التكلفة والتسليم</span>
                </div>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 0.85rem;">
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 0.85rem; text-align: center;">
                    <span style="font-size: 0.78rem; color: #92400E; display: block;">إجمالي التكلفة النهائية المطلوبة:</span>
                    <span style="font-size: 1.6rem; font-weight: 800; color: #78350F;"><?= formatPrice($totalOrderCost) ?></span>
                </div>

                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.65rem 0.85rem; font-size: 0.82rem; display: flex; flex-direction: column; gap: 0.35rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">أجرة الخياطة:</span>
                        <strong><?= formatPrice((float)($order['tailoring_price'] ?? 0)) ?></strong>
                    </div>
                    <?php if ($fabricCost > 0): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">قيمة القماش (<?= htmlspecialchars($activeOrderFabric['fabric_name'] ?? '') ?>):</span>
                            <strong><?= formatPrice($fabricCost) ?></strong>
                        </div>
                        <div style="font-size: 0.72rem; color: #475569; border-top: 1px dashed #CBD5E1; padding-top: 0.25rem;">
                            تُسدد القيمة الإجمالية كاملة للخياط عند التسليم أو حسب الاتفاق.
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <div style="color: #64748B; font-size: 11px;">تاريخ التسليم المقترح:</div>
                    <div style="font-weight: 700; color: #1E293B;">
                        <?= $order['delivery_date'] ? date('d M Y', strtotime($order['delivery_date'])) : 'سيُحدد لاحقاً' ?>
                    </div>
                </div>

                <div>
                    <div style="color: #64748B; font-size: 11px;">الخياط المسؤول:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['tailor_name']) ?></div>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <!-- Approval Form Actions -->
                <form method="POST" action=""> <?= getCsrfField() ?>
                    <button type="submit" name="action" value="approve" class="btn btn-primary" style="width: 100%; padding: 0.65rem; background: #059669; border-color: #059669; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 0.45rem; margin-bottom: 0.85rem;" onclick="return confirm('هل تؤكدين اعتماد بنود الخياطة والتسعير لبدء التفصيل؟');">
                        <i class="fas fa-check-circle"></i> اعتماد والبدء بالخياطة
                    </button>

                    <div style="border-top: 1px dashed #CBD5E1; padding-top: 0.75rem;">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; display: block; margin-bottom: 0.35rem;">
                            أو طلب مراجعة وتعديل السعر/المقاس:
                        </label>
                        <textarea name="notes" rows="2" placeholder="اكتبي الملاحظات المطلوبة للخياط..." class="form-control" style="width: 100%; font-size: 11.5px; margin-bottom: 0.5rem;"></textarea>
                        <button type="submit" name="action" value="request_revision" class="btn btn-outline-secondary" style="width: 100%; font-size: 12px;" onclick="return confirm('هل ترغبين بإرسال طلب التعديل للخياط لمراجعة البنود؟');">
                            <i class="fas fa-rotate-left"></i> إرسال طلب مراجعة للخياط
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
