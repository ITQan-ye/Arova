<?php
/**
 * AROVA — Tailor Portal: Review & Accept/Reject Custom Order
 * Use Case: UC-ORD-03
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: orders.php");
    exit;
}

// Fetch Order
$stmt = $db->prepare("
    SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, u_cust.email AS customer_email,
           d.title AS design_title, d.primary_image AS catalog_design_image, d.base_price AS design_base_price
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN designs d ON o.design_id = d.id
    WHERE o.id = ? AND o.tailor_id = ?
");
$stmt->execute([$orderId, $tailorId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو غير مرتبط بخياطكِ.';
    header("Location: orders.php");
    exit;
}

// Fetch Attached Order Images (references/sketches uploaded by customer)
$oiStmt = $db->prepare("SELECT * FROM order_images WHERE order_id = ? ORDER BY id ASC");
$oiStmt->execute([$orderId]);
$orderImages = $oiStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Form Submission
$errors = [];
$fieldErrors = [];
$initialDecision = ($_POST['decision'] ?? ($_GET['decision'] ?? 'accept')) === 'reject' ? 'reject' : 'accept';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['decision'] ?? '');

    if ($action === 'accept') {
        $estPrice = (float)($_POST['estimated_price'] ?? 0);
        $deliveryDate = trim($_POST['delivery_date'] ?? '');
        $notes = trim($_POST['tailor_notes'] ?? '');

        if ($estPrice <= 0) {
            $msg = 'يرجى تحديد تكلفة أولية تقديرية صحيحة للخياطة (أكبر من 0).';
            $errors[] = $msg;
            $fieldErrors['estimated_price'] = $msg;
        }
        if (empty($deliveryDate)) {
            $msg = 'يرجى تحديد التاريخ المبدئي المتوقع للتسليم.';
            $errors[] = $msg;
            $fieldErrors['delivery_date'] = $msg;
        }

        if (empty($errors)) {
            $update = $db->prepare("
                UPDATE orders 
                SET status = 'accepted',
                    tailoring_price = ?,
                    delivery_date = ?,
                    notes = ?,
                    updated_at = NOW()
                WHERE id = ? AND tailor_id = ?
            ");
            $update->execute([$estPrice, $deliveryDate, $notes, $orderId, $tailorId]);

            // Audit history
            logOrderStatusChange(
                $db,
                $orderId,
                'accepted',
                $order['status'],
                'قبول الطلب مبدئياً وتحديد الشروط والموعد',
                "تم قبول الطلب بتكلفة تقديرية " . number_format($estPrice, 2) . " ر.ي وموعد تسليم مبدئي: {$deliveryDate}. ملاحظات: {$notes}",
                $userId
            );

            // Notify Customer
            notifyOrderParty(
                $db,
                $orderId,
                'customer',
                'تم قبول طلب التفصيل مبدئياً',
                "وافق الخياط على طلبكِ رقم ({$order['order_number']}) مبدئياً بتكلفة تقديرية (" . number_format($estPrice, 2) . " ر.ي) وموعد تسليم مبدئي: {$deliveryDate}. يرجى حجز موعد الزيارة والقياس.",
                "modules/customer/book-appointment.php?order_id={$orderId}",
                'order'
            );

            $_SESSION['flash_success'] = 'تم قبول الطلب بنجاح! تم إشعار العميلة للانتقال لحجز موعد الزيارة وأخذ المقاسات.';
            header("Location: order-details.php?id=" . $orderId);
            exit;
        }

    } elseif ($action === 'reject') {
        $rejectionReason = trim($_POST['rejection_reason'] ?? '');

        if (empty($rejectionReason)) {
            $msg = 'يرجى توضيح سبب الاعتذار عن تنفيذ الطلب لتنبيه العميلة.';
            $errors[] = $msg;
            $fieldErrors['rejection_reason'] = $msg;
        }

        if (empty($errors)) {
            $update = $db->prepare("
                UPDATE orders 
                SET status = 'rejected',
                    rejection_reason = ?,
                    updated_at = NOW()
                WHERE id = ? AND tailor_id = ?
            ");
            $update->execute([$rejectionReason, $orderId, $tailorId]);

            // Audit history
            logOrderStatusChange(
                $db,
                $orderId,
                'rejected',
                $order['status'],
                'الاعتذار عن استقبال الطلب',
                "سبب الاعتذار: " . $rejectionReason,
                $userId
            );

            // Notify Customer
            notifyOrderParty(
                $db,
                $orderId,
                'customer',
                'اعتذار عن تنفيذ الطلب',
                "اعتذر الخياط عن تنفيذ طلب التفصيل رقم ({$order['order_number']}). سبب الاعتذار: {$rejectionReason}",
                "modules/customer/order-details.php?id={$orderId}",
                'order'
            );

            $_SESSION['flash_success'] = 'تم الاعتذار عن الطلب وتوثيق السبب وإشعار العميلة.';
            header("Location: orders.php");
            exit;
        }
    }
}

$activeMenu = 'pending-orders';
$pageTitle = 'مراجعة طلب تفصيل: ' . htmlspecialchars($order['order_number']);
$pageSubtitle = 'التحقق من مواصفات الموديل، الصور المرفوعة، واتخاذ قرار القبول أو الاعتذار';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => 'مراجعة طلب ' . htmlspecialchars($order['order_number']), 'url' => '']
];

$pageBadgeHtml = renderTailorOrderStatusBadge($order['status']);
$pageActions = '
    <button type="submit" form="decisionForm" class="btn-icon-only btn-success" title="اعتماد وحفظ القرار"><i class="fas fa-check"></i></button>
    <a href="orders.php" class="btn-icon-only" title="رجوع"><i class="fas fa-arrow-right"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <?php foreach ($errors as $err): ?>
                <div><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Order Specifications & Review Forms -->
    <div class="two-col-main">
        
        <!-- Order Overview Panel -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-file-invoice" style="color: var(--color-primary);"></i>
                    <span>مواصفات وتفاصيل الموديل المطلوب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                
                <!-- Design & Image Preview -->
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap; margin-bottom: 1.25rem; background: #F8FAFC; padding: 1rem; border-radius: 8px; border: 1px solid #E2E8F0;">
                    <div style="width: 140px; height: 160px; border-radius: 8px; overflow: hidden; background: #fff; border: 1px solid #CBD5E1; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <?php 
                        $mainDisplayImg = '';
                        if (!empty($order['catalog_design_image'])) {
                            $mainDisplayImg = designImageUrl($order['catalog_design_image']);
                        } elseif (!empty($orderImages)) {
                            $mainDisplayImg = uploadUrl($orderImages[0]['image_path']);
                        }
                        ?>
                        <?php if (!empty($mainDisplayImg)): ?>
                            <a href="<?= htmlspecialchars($mainDisplayImg) ?>" target="_blank" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                                <img src="<?= htmlspecialchars($mainDisplayImg) ?>" alt="تصميم الموديل" style="max-width: 100%; max-height: 100%; object-fit: contain; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                            </a>
                        <?php else: ?>
                            <div style="text-align: center; color: #94A3B8; font-size: 0.75rem;">
                                <i class="fas fa-image" style="font-size: 2rem; margin-bottom: 0.25rem;"></i>
                                <div>بدون صورة</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 200px;">
                        <div style="font-size: 0.78rem; color: #64748B;">نوع القطعة:</div>
                        <h3 style="font-size: 1.15rem; font-weight: 800; color: #1E293B; margin: 0 0 0.5rem 0;"><?= htmlspecialchars($order['item_type']) ?></h3>

                        <?php if (!empty($order['design_title'])): ?>
                            <div style="font-size: 0.85rem; margin-bottom: 0.5rem;">
                                <span style="color: #64748B;">مقتبس من تصميم الخياط:</span>
                                <strong style="color: var(--color-primary);"><?= htmlspecialchars($order['design_title']) ?></strong>
                            </div>
                        <?php else: ?>
                            <div style="font-size: 0.85rem; margin-bottom: 0.5rem;">
                                <span class="badge badge-neutral">موديل خاص مرفوع من العميلة</span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($orderImages)): ?>
                            <div style="margin-top: 0.5rem;">
                                <span style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 0.35rem;">مرفقات صور العميلة (<?= count($orderImages) ?>):</span>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php foreach ($orderImages as $oi): 
                                        $oiUrl = uploadUrl($oi['image_path']);
                                    ?>
                                        <a href="<?= htmlspecialchars($oiUrl) ?>" target="_blank" style="border: 1px solid #CBD5E1; border-radius: 4px; overflow: hidden; display: inline-block;" title="<?= htmlspecialchars($oi['caption'] ?? 'صورة مرفقة') ?>">
                                            <img src="<?= htmlspecialchars($oiUrl) ?>" alt="" style="width: 48px; height: 48px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div style="display: flex; gap: 1rem; font-size: 0.82rem; color: #64748B;">
                            <div><i class="fas fa-calendar"></i> تاريخ التقديم: <strong><?= date('Y-m-d', strtotime($order['created_at'])) ?></strong></div>
                            <?php if (!empty($order['delivery_date'])): ?>
                                <div><i class="fas fa-clock"></i> التاريخ المقترح: <strong><?= date('Y-m-d', strtotime($order['delivery_date'])) ?></strong></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Customer's Notes / Model Description -->
                <div style="margin-bottom: 1.25rem;">
                    <label style="font-weight: 700; color: #1E293B; font-size: 0.88rem; display: block; margin-bottom: 0.4rem;">
                        <i class="fas fa-comment-dots" style="color: var(--color-primary);"></i> وصف الموديل وملاحظات العميلة:
                    </label>
                    <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem 1rem; font-size: 0.88rem; color: #334155; line-height: 1.6;">
                        <?= !empty($order['notes']) ? nl2br(htmlspecialchars($order['notes'])) : '<span style="color:#94A3B8;">لم تضف العميلة أي ملاحظات تفصيلية إضافية.</span>' ?>
                    </div>
                </div>

                <!-- Fabric Source Info -->
                <div style="padding: 0.85rem 1rem; background: #F1F5F9; border-radius: 6px; font-size: 0.84rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <strong style="color: #1E293B;"><i class="fas fa-scroll" style="color: var(--color-primary);"></i> مسار القماش المحدد:</strong>
                        <span style="color: #475569; margin-right: 0.35rem;">
                            <?= ($order['fabric_source'] ?? '') === 'shop_purchase' ? 'شراء وتوريد القماش من متجر بالمنصة' : 'العميلة توفر القماش الخاص بها وتسلمه للخياط' ?>
                        </span>
                    </div>
                    <?php if (!empty($order['fabric_meters'])): ?>
                        <span class="badge badge-info"><?= (float)$order['fabric_meters'] ?> متر مطلوب</span>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- Decision Form Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-gavel" style="color: var(--color-primary);"></i>
                    <span>قرار الخياط بشأن الطلب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                
                <form method="POST" action="" id="decisionForm"> <?= getCsrfField() ?>
                    
                    <!-- Radio Option Tabs -->
                    <div style="display: flex; gap: 1rem; margin-bottom: 1.25rem;">
                        <label style="flex: 1; border: 2px solid <?= $initialDecision === 'accept' ? '#10B981' : '#CBD5E1' ?>; background: <?= $initialDecision === 'accept' ? '#ECFDF5' : '#FFFFFF' ?>; border-radius: 8px; padding: 0.85rem 1rem; cursor: pointer; display: flex; align-items: center; gap: 0.65rem;">
                            <input type="radio" name="decision" value="accept" <?= $initialDecision === 'accept' ? 'checked' : '' ?> onchange="toggleDecisionView('accept')">
                            <div>
                                <strong style="color: #065F46; font-size: 0.95rem; display: block;">قبول الطلب مبدئياً</strong>
                                <span style="color: #047857; font-size: 0.78rem;">الموافقة على تنفيذ الموديل وتحديد السعر المبدئي والموعد</span>
                            </div>
                        </label>

                        <label style="flex: 1; border: 2px solid <?= $initialDecision === 'reject' ? '#DC2626' : '#CBD5E1' ?>; background: <?= $initialDecision === 'reject' ? '#FEF2F2' : '#FFFFFF' ?>; border-radius: 8px; padding: 0.85rem 1rem; cursor: pointer; display: flex; align-items: center; gap: 0.65rem;">
                            <input type="radio" name="decision" value="reject" <?= $initialDecision === 'reject' ? 'checked' : '' ?> onchange="toggleDecisionView('reject')">
                            <div>
                                <strong style="color: #991B1B; font-size: 0.95rem; display: block;">الاعتذار عن الطلب (رفض)</strong>
                                <span style="color: #64748B; font-size: 0.78rem;">عدم إمكانية التنفيذ مع إشعار العميلة بالسبب</span>
                            </div>
                        </label>
                    </div>

                    <!-- Acceptance Form Section -->
                    <div id="acceptSection" style="display: <?= $initialDecision === 'accept' ? 'block' : 'none' ?>;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    التكلفة الأولية التقديرية للخياطة (<?= htmlspecialchars(appCurrency()) ?>) <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="number" step="0.01" min="100" name="estimated_price" class="form-control <?= isset($fieldErrors['estimated_price']) ? 'is-invalid' : '' ?>" 
                                       placeholder="مثال: 15000" 
                                       value="<?= htmlspecialchars($_POST['estimated_price'] ?? ($order['design_base_price'] ?: '')) ?>" <?= $initialDecision === 'accept' ? 'required' : '' ?>>
                                <?php if (isset($fieldErrors['estimated_price'])): ?>
                                    <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['estimated_price']) ?></div>
                                <?php endif; ?>
                                <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">يمكن تعديل السعر النهائي وتثبيته بعد جلسة أخذ المقاسات.</div>
                            </div>

                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    الموعد المبدئي المتوقع للتسليم <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="date" name="delivery_date" class="form-control <?= isset($fieldErrors['delivery_date']) ? 'is-invalid' : '' ?>" 
                                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                       value="<?= htmlspecialchars($_POST['delivery_date'] ?? ($order['delivery_date'] ?? date('Y-m-d', strtotime('+7 days')))) ?>" <?= $initialDecision === 'accept' ? 'required' : '' ?>>
                                <?php if (isset($fieldErrors['delivery_date'])): ?>
                                    <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['delivery_date']) ?></div>
                                <?php endif; ?>
                                <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">تاريخ إنجاز الفستان والجاهزية للتسليم.</div>
                            </div>
                        </div>

                        <div style="margin-bottom: 1.25rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                شروط أو ملاحظات الخياط الموجهة للعميلة (اختياري)
                            </label>
                            <textarea name="tailor_notes" class="form-control" rows="3" 
                                      placeholder="مثلاً: يرجى إحضار الحذاء الخاص بالمناسبة أثناء جلسة المقاسات لضبط الطول بدقة..."><?= htmlspecialchars($_POST['tailor_notes'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-success" style="font-size: 0.88rem; padding: 0.65rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-check-circle"></i> تأكيد قبول الطلب وإشعار العميلة
                        </button>
                    </div>

                    <!-- Rejection Form Section -->
                    <div id="rejectSection" style="display: <?= $initialDecision === 'reject' ? 'block' : 'none' ?>;">
                        <div style="margin-bottom: 1.25rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #991B1B;">
                                سبب الاعتذار عن الطلب <span style="color: #DC2626;">*</span>
                            </label>
                            <textarea name="rejection_reason" id="rejectionReasonInput" class="form-control <?= isset($fieldErrors['rejection_reason']) ? 'is-invalid' : '' ?>" rows="3" <?= $initialDecision === 'reject' ? 'required' : '' ?>
                                      placeholder="اكتبي سبب الاعتذار بلطف (مثلاً: نعتذر لازدحام جدول المواعيد خلال الفترة المطلوبة، أو لعدم توفر متطلبات هذا التطريز حالياً)..."><?= htmlspecialchars($_POST['rejection_reason'] ?? '') ?></textarea>
                            <?php if (isset($fieldErrors['rejection_reason'])): ?>
                                <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['rejection_reason']) ?></div>
                            <?php endif; ?>
                            <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">سيظهر هذا السبب في حساب العميلة بوضوح.</div>
                        </div>

                        <button type="submit" class="btn btn-danger" style="font-size: 0.88rem; padding: 0.65rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-ban"></i> تأكيد الاعتذار عن الطلب
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

    <!-- Left Sticky Sidebar: Customer Snapshot & Quick Meta -->
    <div class="two-col-side">
        
        <!-- Customer Info Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-user-circle" style="color: var(--color-primary);"></i>
                    <span>بيانات العميلة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <div>
                        <div style="font-size: 0.75rem; color: #64748B;">الاسم الكامل:</div>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($order['customer_name']) ?></strong>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; color: #64748B;">رقم الهاتف:</div>
                        <strong style="color: #1E293B;"><bdi><?= htmlspecialchars($order['customer_phone']) ?></bdi></strong>
                    </div>
                    <?php if (!empty($order['customer_email'])): ?>
                        <div>
                            <div style="font-size: 0.75rem; color: #64748B;">البريد الإلكتروني:</div>
                            <span style="color: #475569;"><?= htmlspecialchars($order['customer_email']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed #E2E8F0;">
                    <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.8rem;">
                        <i class="fas fa-phone"></i> اتصال بالعميلة
                    </a>
                </div>
            </div>
        </div>

        <!-- Order Meta Summary -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                    <span>بيانات التقديم</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">رقم الطلب:</span>
                        <strong style="color: #1E293B;"><?= htmlspecialchars($order['order_number']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">تاريخ الطلب:</span>
                        <span><?= date('Y-m-d', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الحالة الراهنة:</span>
                        <?= renderTailorOrderStatusBadge($order['status']) ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
function toggleDecisionView(type) {
    const acceptSec = document.getElementById('acceptSection');
    const rejectSec = document.getElementById('rejectSection');
    const estInput = document.querySelector('input[name="estimated_price"]');
    const dateInput = document.querySelector('input[name="delivery_date"]');
    const rejInput = document.getElementById('rejectionReasonInput');

    if (type === 'accept') {
        acceptSec.style.display = 'block';
        rejectSec.style.display = 'none';
        estInput.required = true;
        dateInput.required = true;
        rejInput.required = false;
    } else {
        acceptSec.style.display = 'none';
        rejectSec.style.display = 'block';
        estInput.required = false;
        dateInput.required = false;
        rejInput.required = true;
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
