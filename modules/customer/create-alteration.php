<?php
/**
 * AROVA — Customer Portal: Submit Alteration Request
 * Use Cases: UC-1.11, UC-1.12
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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');

    if (empty($description)) {
        $errors[] = 'يرجى كتابة وصف التعديلات المطلوبة بدقة.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Handle Image Upload if any
            $uploadedImagePath = null;
            if (!empty($_FILES['alteration_image']['name']) && $_FILES['alteration_image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['alteration_image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($ext, $allowed)) {
                    $uploadDir = ROOT_PATH . '/uploads/alterations';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $filename = 'alt_' . $orderId . '_' . time() . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;
                    if (move_uploaded_file($_FILES['alteration_image']['tmp_name'], $dest)) {
                        $uploadedImagePath = 'uploads/alterations/' . $filename;
                    }
                }
            }

            // Insert alteration request
            $ins = $db->prepare("
                INSERT INTO alteration_requests (
                    order_id, customer_id, description, image_path, status, created_at
                ) VALUES (
                    ?, ?, ?, ?, 'pending', NOW()
                )
            ");
            $ins->execute([$orderId, $customerId, $description, $uploadedImagePath]);
            $altId = (int)$db->lastInsertId();

            if ($uploadedImagePath) {
                $db->prepare("INSERT INTO alteration_images (alteration_id, image_path, caption, created_at) VALUES (?, ?, 'صورة توضيحية للتعديل', NOW())")->execute([$altId, $uploadedImagePath]);
            }

            $db->prepare("UPDATE orders SET status = 'alteration_requested', execution_stage = 'fitting', updated_at = NOW() WHERE id = ?")->execute([$orderId]);

            logOrderStatusHistory(
                $db,
                $orderId,
                $order['status'],
                'alteration_requested',
                'طلب تعديلات بعد جلسة التجربة',
                $description,
                $currentUser['id']
            );

            if (!empty($order['tailor_user_id'])) {
                createNotification(
                    $db,
                    $order['tailor_user_id'],
                    'طلب تعديلات بروفة جديد من العميلة',
                    "أرسلت العميلة {$currentUser['full_name']} ملاحظات تعديل للطلب {$order['order_number']}.",
                    "modules/tailor/order-details.php?id={$orderId}",
                    'order'
                );
            }

            $db->commit();
            $_SESSION['flash_success'] = "تم إرسال طلب التعديل للخياط بنجاح.";
            header("Location: order-details.php?id={$orderId}");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء حفظ طلب التعديل: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'my-orders';
$pageTitle = 'طلب تعديلات التجربة';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'تفاصيل الطلب', 'url' => 'order-details.php?id=' . $orderId],
    ['title' => 'طلب تعديل', 'url' => '']
];

$pageActions = '
    <button type="submit" form="createAlterationForm" class="btn-icon-only btn-primary" title="إرسال طلب التعديل للخياط">
        <i class="fas fa-paper-plane"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن طلب التعديل؟" title="تراجع">
        <i class="fas fa-arrow-rotate-left"></i>
    </button>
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

<!-- 2-Column Split Layout for Alteration Request -->
<div class="two-col-layout">

    <!-- Right Column: Alteration Input Form (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scissors" style="color: #E11D48;"></i>
                    <span>ملاحظات وتفاصيل التعديلات المطلوبة</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <form method="POST" action="" enctype="multipart/form-data" id="createAlterationForm">
                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            وصف التعديلات المرغوبة بدقة <span style="color: #EF4444;">*</span>
                        </label>
                        <textarea name="description" rows="5" required placeholder="مثال: يرجى تضييق منطقة الخصر بمقدار 2 سم وتقصير الذيل الخلفي 3 سم ورفع حردة الكم قليلاً..." class="form-control" style="width: 100%; font-family: inherit;"></textarea>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            إرفاق صورة توضيحية أثناء جلسة القياس (اختياري)
                        </label>
                        <input type="file" name="alteration_image" accept="image/*" class="form-control" style="width: 100%;">
                        <small style="color: #64748B; font-size: 0.72rem;">يمكنكِ رفع صورة توضح موضع التعديل بالدبابيس أو العلامات الحرفية</small>
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="order-details.php?id=<?= $orderId ?>" class="btn btn-outline-secondary">إلغاء والعودة</a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.75rem;">
                            <i class="fas fa-paper-plane"></i> إرسال طلب التعديل للخياط
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Order Summary & Alteration Policy (1fr) -->
    <div class="two-col-side">
        <!-- Order Context -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-file-lines" style="color: var(--color-primary);"></i>
                    <span>بيانات الطلب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">رقم الطلب:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['order_number']) ?> (<?= htmlspecialchars($order['item_type']) ?>)</div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">الخياط المسؤول:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($order['tailor_name']) ?></div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">المرحلة الحالية:</div>
                    <div><?= renderOrderStatusBadge($order['status']) ?></div>
                </div>
            </div>
        </div>

        <!-- Policy Tips -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-check" style="color: #059669;"></i>
                    <span>سياسة بروفة AROVA</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #475569; display: flex; flex-direction: column; gap: 0.65rem;">
                <p style="margin: 0; line-height: 1.5;">تشمل الخدمة إجراء التعديلات الأساسية لضبط المقاس والتطريز بما يحقق الملاءمة التامة للجسد وفق التصميم ال.</p>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
