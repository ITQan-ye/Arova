<?php
/**
 * AROVA — Tailor Portal: Alteration Request Details & Processing
 * Review post-fitting alteration instructions, attached photos, and update completion status.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$altId = (int)($_GET['id'] ?? 0);

// Fetch Alteration details with order and customer info
$stmt = $db->prepare("
    SELECT a.*, o.order_number, o.item_type, o.tailor_id,
           u.full_name AS customer_name, u.phone_number AS customer_phone
    FROM alteration_requests a
    JOIN orders o ON a.order_id = o.id
    JOIN customers c ON a.customer_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE a.id = ? AND o.tailor_id = ?
");
$stmt->execute([$altId, $tailorId]);
$alteration = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$alteration) {
    $_SESSION['flash_error'] = 'طلب التعديل غير موجود أو لا يتبع مشغلك.';
    header("Location: alterations.php");
    exit;
}

// Handle Status Updates
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = trim($_POST['status'] ?? '');
    $notes = trim($_POST['tailor_notes'] ?? '');

    if (in_array($newStatus, ['accepted', 'in_progress', 'completed', 'rejected'], true)) {
        $upd = $db->prepare("UPDATE alteration_requests SET status = ?, updated_at = NOW() WHERE id = ?");
        $upd->execute([$newStatus, $altId]);

        // If completed, update order status if needed
        if ($newStatus === 'completed') {
            $db->prepare("UPDATE orders SET status = 'ready_for_delivery', updated_at = NOW() WHERE id = ?")->execute([$alteration['order_id']]);
        }

        logAdminActivity($db, $userId, 'alteration_update', "تحديث حالة طلب التعديل رقم #{$altId} إلى: {$newStatus}");
        $_SESSION['flash_success'] = 'تم تحديث حالة طلب التعديل بنجاح!';
        header("Location: alteration-details.php?id=" . $altId);
        exit;
    }
}

// Fetch Alteration Images
$imgStmt = $db->prepare("SELECT * FROM alteration_images WHERE alteration_id = ?");
$imgStmt->execute([$altId]);
$images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'alterations';
$pageTitle = 'تفاصيل طلب التعديل #' . $altId;
$pageSubtitle = 'متابعة نقاط التعديل المطلوبة بعد جلسة البروفة على الفستان رقم ' . htmlspecialchars($alteration['order_number']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التعديل', 'url' => 'alterations.php'],
    ['title' => 'طلب تعديل #' . $altId, 'url' => '']
];

$pageActions = '
    <button type="submit" form="alterationStatusForm" class="btn-icon-only btn-success" title="حفظ وتحديث الحالة"><i class="fas fa-save"></i></button>
    <a href="order-details.php?id=' . $alteration['order_id'] . '" class="btn-icon-only" title="ملف الطلب"><i class="fas fa-file-lines"></i></a>
    <button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة"><i class="fas fa-print"></i></button>
    <a href="alterations.php" class="btn-icon-only" title="رجوع"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Alteration Specifications & Photos -->
    <div class="two-col-main">
        
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-scissors" style="color: #612147;"></i>
                    <span>ملاحظات ونقاط التعديل المطلوبة من العميلة</span>
                </h3>
                <div>
                    <?php if ($alteration['status'] === 'completed'): ?>
                        <span style="color: #059669; font-weight: 700;">تم إنجاز التعديل</span>
                    <?php elseif ($alteration['status'] === 'in_progress'): ?>
                        <span style="color: #0284C7; font-weight: 700;">جاري التنفيذ والتعديل</span>
                    <?php elseif ($alteration['status'] === 'accepted'): ?>
                        <span style="color: #D97706; font-weight: 700;">تم قبول الطلب</span>
                    <?php else: ?>
                        <span style="color: #64748B; font-weight: 600;"><?= htmlspecialchars($alteration['status']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1.15rem; font-size: 0.9rem; line-height: 1.7; color: #1E293B; margin-bottom: 1.25rem;">
                    <?= nl2br(htmlspecialchars($alteration['notes'] ?? $alteration['description'] ?? 'لا توجد ملاحظات مكتوبة.')) ?>
                </div>

                <h4 style="font-size: 0.88rem; font-weight: 700; color: #0F172A; margin-bottom: 0.75rem;">
                    <i class="fas fa-camera" style="color: #0284C7;"></i> الصور ومواضع التعديل المحددة:
                </h4>
                
                <?php if (empty($images)): ?>
                    <p style="font-size: 0.8rem; color: #94A3B8;">لم ترفق العميلة صوراً إضافية مع هذا الطلب.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem;">
                        <?php foreach ($images as $img): ?>
                            <div style="border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; background: #FFF;">
                                <a href="<?= uploadUrl('alterations/' . $img['image_path']) ?>" target="_blank">
                                    <img src="<?= uploadUrl('alterations/' . $img['image_path']) ?>" style="width: 100%; height: 160px; object-fit: cover;">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Side Column: Status Update & Order Overview -->
    <div class="two-col-side">
        
        <!-- Status Action Panel -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-tasks" style="color: #059669;"></i>
                    <span>تحديث حالة التعديل</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 1rem;">
                <form method="POST" action="" id="alterationStatusForm"> <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">الحالة الحالية للتعديل:</label>
                        <select name="status" class="form-control">
                            <option value="accepted" <?= $alteration['status'] === 'accepted' ? 'selected' : '' ?>>قبول الطلب وبدء الجدولة</option>
                            <option value="in_progress" <?= $alteration['status'] === 'in_progress' ? 'selected' : '' ?>>جاري ضبط وتعديل الفستان</option>
                            <option value="completed" <?= $alteration['status'] === 'completed' ? 'selected' : '' ?>>تم التعديل وجاهز للتسليم</option>
                            <option value="rejected" <?= $alteration['status'] === 'rejected' ? 'selected' : '' ?>>تعذر التعديل / مرفوض</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.6rem; font-weight: 700;">
                        <i class="fas fa-check"></i> حفظ الحالة الآن
                    </button>
                </form>
            </div>
        </div>

        <!-- Order Snapshot -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-vest" style="color: #612147;"></i>
                    <span>بيانات الطلب والعميلة</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; display: flex; flex-direction: column; gap: 0.5rem; padding: 1rem;">
                <div style="display: flex; justify-content: space-between;">
                    <span>رقم الطلب:</span>
                    <strong style="font-family: monospace; color: #612147;"><?= htmlspecialchars($alteration['order_number']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>نوع الفستان:</span>
                    <strong><?= htmlspecialchars($alteration['item_type']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>اسم العميلة:</span>
                    <strong><?= htmlspecialchars($alteration['customer_name']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>رقم التواصل:</span>
                    <strong style="direction: ltr;"><?= htmlspecialchars($alteration['customer_phone'] ?? '—') ?></strong>
                </div>
                <div style="border-top: 1px dashed #E2E8F0; padding-top: 0.5rem; margin-top: 0.25rem;">
                    <a href="order-details.php?id=<?= $alteration['order_id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; font-size: 0.78rem;">
                        <i class="fas fa-arrow-up-right-from-square"></i> الانتقال لملف الطلب الكامل
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

