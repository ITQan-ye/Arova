<?php
/**
 * AROVA — Customer Portal: File New Complaint
 * Use Case: UC-1.15
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$preselectedOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Fetch customer orders for selection
$ordersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, t.shop_name AS tailor_name, t.user_id AS tailor_user_id
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC
");
$ordersStmt->execute([$customerId]);
$customerOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($subject)) {
        $errors[] = 'موضوع الشكوى مطلوب.';
    }
    if (empty($description)) {
        $errors[] = 'يرجى كتابة تفاصيل الشكوى بوضوح.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $againstUserId = null;
            if ($orderId) {
                $findTailor = $db->prepare("SELECT t.user_id FROM orders o JOIN tailors t ON o.tailor_id = t.id WHERE o.id = ? AND o.customer_id = ?");
                $findTailor->execute([$orderId, $customerId]);
                $againstUserId = (int)$findTailor->fetchColumn() ?: null;
            }

            // Generate Complaint Number
            $complaintNumber = 'CMP-' . date('Ymd') . '-' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);

            $ins = $db->prepare("
                INSERT INTO complaints (
                    complaint_number, order_id, complainant_user_id, against_user_id,
                    subject, description, status, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, 'pending', NOW(), NOW()
                )
            ");
            $ins->execute([
                $complaintNumber, $orderId, $currentUser['id'], $againstUserId,
                $subject, $description
            ]);
            $complaintId = (int)$db->lastInsertId();

            // Insert initial update
            $db->prepare("
                INSERT INTO complaint_updates (complaint_id, user_id, message, is_internal_admin, created_at)
                VALUES (?, ?, ?, 0, NOW())
            ")->execute([$complaintId, $currentUser['id'], $description]);

            // Notify Admin
            $adminUsers = $db->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminUsers as $adminId) {
                createNotification(
                    $db,
                    (int)$adminId,
                    'بلاغ شكوى جديدة من عميلة',
                    "تم فتح تذكرة شكوى جديدة برقم {$complaintNumber} بخصوص: {$subject}.",
                    "modules/admin/complaint-details.php?id={$complaintId}",
                    'complaint'
                );
            }

            $db->commit();
            $_SESSION['flash_success'] = "تم إرسال الشكوى برقم ({$complaintNumber}) بنجاح. سيقوم فريق الإدارة بمتابعتها.";
            header("Location: complaints.php");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء حفظ الشكوى: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'complaints';
$pageTitle = 'تقديم شكوى أو بلاغ نزاع';
$breadcrumbs = [
    ['title' => 'الشكاوى', 'url' => 'complaints.php'],
    ['title' => 'شكوى جديدة', 'url' => '']
];

$pageActions = '
    <button type="submit" form="createComplaintForm" class="btn-icon-only btn-danger" title="إرسال الشكوى للإدارة">
        <i class="fas fa-paper-plane"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تقديم الشكوى؟" title="تراجع">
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

<!-- 2-Column Split Layout for Create Complaint -->
<div class="two-col-layout">

    <!-- Right Column: Complaint Form (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-headset" style="color: #EF4444;"></i>
                    <span>نموذج فتح تذكرة شكوى أو نزاع رسمي</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <form method="POST" action="" id="createComplaintForm"> <?= getCsrfField() ?>
                    <div style="margin-bottom: 1rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            الطلب المتعلق بالشكوى (اختياري)
                        </label>
                        <select name="order_id" class="form-control searchable-select" style="width: 100%;">
                            <option value="">-- بلاغ عام بخصوص المنصة (غير متعلق بطلب معين) --</option>
                            <?php foreach ($customerOrders as $co): ?>
                                <option value="<?= $co['id'] ?>" <?= $preselectedOrderId == $co['id'] ? 'selected' : '' ?>>
                                    طلب رقم <?= htmlspecialchars($co['order_number']) ?> — <?= htmlspecialchars($co['item_type']) ?> (الخياط: <?= htmlspecialchars($co['tailor_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            موضوع الشكوى <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="subject" required value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" placeholder="مثال: تأخر في موعد التسليم، عدم مطابقة القماش، خلاف في المقاس..." class="form-control" style="width: 100%;">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            التفاصيل والوقائع <span style="color: #EF4444;">*</span>
                        </label>
                        <textarea name="description" rows="5" required placeholder="صفي بالتفصيل ما حدث، والاتفاق مع الخياط، والحل المطلوب من إدارة المنصة..." class="form-control" style="width: 100%; font-family: inherit;"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="complaints.php" class="btn btn-outline-secondary">إلغاء والعودة</a>
                        <button type="submit" class="btn btn-primary" style="background:#EF4444; border-color:#EF4444; padding: 0.5rem 1.75rem;">
                            <i class="fas fa-paper-plane"></i> إرسال الشكوى للإدارة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Consumer Protection & Policy (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scale-balanced" style="color: #059669;"></i>
                    <span>سياسة حماية العميلات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #475569; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-shield-heart" style="color: #10B981; margin-top: 2px;"></i>
                    <div><strong>ضمان الحقوق:</strong> منصة AROVA تضمن التزام الخياطين ومتاجر الأقمشة بالبنود والمقاسات المتفق عليها.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-clock" style="color: #2563EB; margin-top: 2px;"></i>
                    <div><strong>سرعة الاستجابة:</strong> تتم مراجعة الشكاوى والتحقيق فيها من قبل الإدارة خلال 24-48 ساعة.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-comments" style="color: #D97706; margin-top: 2px;"></i>
                    <div><strong>الوساطة العادلة:</strong> يمكن لإدارة المنصة طلب تعديل الفستان، إعادة الخياطة، أو استرداد الأجور عند ثبوت الخلل.</div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
