<?php
/**
 * AROVA — Tailor Portal: Full Order Details & Timeline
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
           d.title AS design_title, d.primary_image AS catalog_design_image, d.base_price AS design_base_price,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, fs.shop_name AS fabric_shop_name,
           od.meters_required, od.tailoring_specs, od.special_instructions
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN designs d ON o.design_id = d.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id
    LEFT JOIN fabrics f ON ofb.fabric_id = f.id
    LEFT JOIN fabric_shops fs ON f.shop_id = fs.id
    LEFT JOIN order_details od ON o.id = od.order_id
    WHERE o.id = ? AND o.tailor_id = ?
");
$stmt->execute([$orderId, $tailorId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_error'] = 'عذراً، الطلب المطلوب غير موجود أو غير مرتبط بخياطكِ.';
    header("Location: orders.php");
    exit;
}

// Fetch Measurements linked to this order or customer
$mStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
$mStmt->execute([$orderId]);
$measurements = $mStmt->fetch(PDO::FETCH_ASSOC);

if (!$measurements) {
    $mStmt = $db->prepare("SELECT * FROM measurements WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
    $mStmt->execute([$order['customer_id']]);
    $measurements = $mStmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch Payments for this order
$pStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC");
$pStmt->execute([$orderId]);
$payments = $pStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Attached Order Images (references/sketches uploaded by customer)
$oiStmt = $db->prepare("SELECT * FROM order_images WHERE order_id = ? ORDER BY id ASC");
$oiStmt->execute([$orderId]);
$orderImages = $oiStmt->fetchAll(PDO::FETCH_ASSOC);

$totalPaid = 0.0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid') {
        $totalPaid += (float)$p['amount'];
    }
}
$finalPrice = (float)($order['tailoring_price'] ?? 0);
$remainingBalance = max(0, $finalPrice - $totalPaid);

// Fetch History Logs
$hStmt = $db->prepare("
    SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
    FROM order_status_history h
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE h.order_id = ?
    ORDER BY h.id ASC
");
$hStmt->execute([$orderId]);
$history = $hStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'orders';
$pageTitle = 'تفاصيل الطلب: ' . htmlspecialchars($order['order_number']);
$pageSubtitle = 'متابعة المواصفات والمقاسات ومسار التنفيذ والمدفوعات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => htmlspecialchars($order['order_number']), 'url' => '']
];

$pageBadgeHtml = renderTailorOrderStatusBadge($order['status']);
$pageActions = '';

if ($order['status'] === 'pending_tailor_review') {
    $pageActions .= '<a href="order-review.php?id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="مراجعة وقبول الطلب"><i class="fas fa-signature"></i></a>';
}
if (in_array($order['status'], ['accepted', 'awaiting_appointment', 'appointment_confirmed', 'revision_requested'])) {
    $pageActions .= '<a href="document-visit.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="توثيق ومراجعة المقاسات والتسعير"><i class="fas fa-ruler-combined"></i></a>';
}
if ($order['status'] === 'awaiting_fabric') {
    $pageActions .= '<a href="confirm-fabric.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-success" title="تأكيد استلام وفحص القماش"><i class="fas fa-scroll"></i></a>';
}
if (in_array($order['status'], ['approved', 'awaiting_fabric', 'ready_to_start', 'in_progress', 'ready_for_fitting'])) {
    $pageActions .= '<a href="execution.php?order_id=' . $order['id'] . '" class="btn-icon-only btn-primary" title="تحديث مرحلة الخياطة"><i class="fas fa-scissors"></i></a>';
}
$pageActions .= '<a href="record-payment.php?order_id=' . $order['id'] . '" class="btn-icon-only" title="تسجيل سند قبض"><i class="fas fa-hand-holding-dollar"></i></a>';
$pageActions .= '<button type="button" onclick="window.print();" class="btn-icon-only" title="طباعة تفاصيل الطلب"><i class="fas fa-print"></i></button>';
$pageActions .= '<a href="orders.php" class="btn-icon-only" title="رجوع للقائمة"><i class="fas fa-arrow-right"></i></a>';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if ($order['status'] === 'revision_requested'): ?>
    <div class="detail-panel" style="border: 2px solid #DC2626; background: #FEF2F2; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    <i class="fas fa-circle-exclamation"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #991B1B;">طلبت العميلة مراجعة وتعديل على بنود الطلب أو السعر!</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: #7F1D1D; line-height: 1.5;">
                        يرجى مراجعة ملاحظات العميلة أدناه وتعديل السعر أو المقاسات لإرسالها للاعتماد مجدداً.
                    </p>
                </div>
            </div>
            <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-primary" style="background: #DC2626; border-color: #DC2626; font-weight: 700; padding: 0.55rem 1.25rem;">
                <i class="fas fa-ruler-combined"></i> تعديل المقاسات والسعر
            </a>
        </div>
    </div>
<?php elseif ($order['status'] === 'awaiting_customer_approval'): ?>
    <div class="detail-panel" style="border: 1px solid #F59E0B; background: #FFFBEB; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.85rem;">
            <div style="width: 38px; height: 38px; border-radius: 50%; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <strong style="color: #92400E; display: block; font-size: 0.95rem;">الطلب بانتظار اعتماد العميلة</strong>
                <span style="color: #78350F; font-size: 0.85rem;">تم إرسال المقاسات والتسعير وموعد التسليم للعميلة للاعتماد النهائي. ستصلكِ إشعار فور موافقتها للبدء في التفصيل.</span>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Right Main Column -->
    <div class="two-col-main">
        
        <!-- Order Header Panel -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-vest" style="color: var(--color-primary);"></i>
                    <span>مواصفات القطعة والتصميم</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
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
                                <i class="fas fa-image" style="font-size: 2rem;"></i>
                                <div>بدون صورة</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 220px;">
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: #1E293B; margin: 0 0 0.5rem 0;">
                            <?= htmlspecialchars($order['item_type']) ?>
                        </h3>
                        <?php if (!empty($order['design_title'])): ?>
                            <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700; margin-bottom: 0.5rem;">
                                التصميم الأصلي: <?= htmlspecialchars($order['design_title']) ?>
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
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem; font-size: 0.82rem; margin-top: 0.75rem;">
                            <div><span style="color:#64748B;">مرحلة التنفيذ:</span> <strong><?= renderTailorExecutionStageLabel($order['execution_stage']) ?></strong></div>
                            <div><span style="color:#64748B;">تاريخ التسليم:</span> <strong><?= $order['delivery_date'] ? date('Y-m-d', strtotime($order['delivery_date'])) : 'قيد التحديد' ?></strong></div>
                            <div><span style="color:#64748B;">تاريخ الإنشاء:</span> <span><?= date('Y-m-d', strtotime($order['created_at'])) ?></span></div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($order['notes'])): ?>
                    <div style="margin-top: 1.25rem; border-top: 1px dashed #E2E8F0; padding-top: 0.85rem;">
                        <strong style="font-size: 0.85rem; color: #1E293B; display: block; margin-bottom: 0.35rem;">
                            <i class="fas fa-comment-dots" style="color: var(--color-primary);"></i> ملاحظات العميلة على الموديل:
                        </strong>
                        <div style="background: #F8FAFC; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.85rem; color: #334155; line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($order['notes'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Measurements Section -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: var(--color-primary);"></i>
                    <span>المقاسات الموثقة للعميلة</span>
                </div>
                <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.76rem; padding: 0.25rem 0.65rem;">
                    <i class="fas fa-pen-ruler"></i> تحديث المقاسات
                </a>
            </div>
            <div class="detail-panel-body" style="padding: 1rem;">
                <?php if ($measurements): ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.65rem;">
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الصدر</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['bust'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الخصر</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['waist'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">محيط الورك</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['hips'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">طول الفستان</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['dress_length'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">عرض الكتف</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['shoulder_width'] ?? 0) ?> سم</strong>
                        </div>
                        <div style="padding: 0.6rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; text-align: center;">
                            <div style="font-size: 0.72rem; color: #64748B;">طول الأكمام</div>
                            <strong style="font-size: 1.05rem; color: #1E293B;"><?= (float)($measurements['sleeve_length'] ?? 0) ?> سم</strong>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 1.5rem 0; color: #94A3B8;">
                        <i class="fas fa-ruler" style="font-size: 1.75rem; color: #CBD5E1; margin-bottom: 0.35rem;"></i>
                        <p style="margin: 0; font-size: 0.84rem;">لم يتم تسجيل مقاسات دقيقة بعد. يمكنكِ توثيقها أثناء الزيارة الميدانية.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fabric & Supply Info -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: var(--color-primary);"></i>
                    <span>بيانات ومسار القماش</span>
                </div>
                <a href="confirm-fabric.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.76rem; padding: 0.25rem 0.65rem;">
                    <i class="fas fa-check"></i> تأكيد استلام القماش
                </a>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem;">
                    <div>
                        <span style="color: #64748B;">المسار المحدد:</span>
                        <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                            <?= ($order['fabric_source'] ?? '') === 'from_shop' ? 'شراء وتوريد من متجر أقمشة' : 'العميلة توفر القماش الخاص بها' ?>
                        </div>
                    </div>
                    <?php if (!empty($order['fabric_name'])): ?>
                        <div>
                            <span style="color: #64748B;">اسم القماش والمتجر:</span>
                            <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                                <?= htmlspecialchars($order['fabric_name']) ?> (<?= htmlspecialchars($order['fabric_shop_name'] ?: 'متجر المنصة') ?>)
                            </div>
                        </div>
                    <?php endif; ?>
                    <div>
                        <span style="color: #64748B;">الكمية المطلوبة:</span>
                        <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                            <?= !empty($order['meters_required']) ? (float)$order['meters_required'] . ' متر' : 'قيد التحديد في الزيارة' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audit Log History Timeline -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-timeline" style="color: var(--color-primary);"></i>
                    <span>سجل التوثيق الزمني (Audit Log)</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem;">
                <?php if (empty($history)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1rem 0;">لا توجد سجلات بعد.</p>
                <?php else: ?>
                    <div class="tracking-timeline">
                        <?php foreach ($history as $h): ?>
                            <div class="timeline-item done">
                                <div class="timeline-marker"><i class="fas fa-check"></i></div>
                                <div class="timeline-card">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <strong style="color: #1E293B; font-size: 0.88rem;"><?= htmlspecialchars($h['action_title']) ?></strong>
                                        <span style="font-size: 0.72rem; color: #94A3B8;"><?= date('Y-m-d h:i A', strtotime($h['created_at'])) ?></span>
                                    </div>
                                    <?php if (!empty($h['notes'])): ?>
                                        <div style="font-size: 0.82rem; color: #475569; line-height: 1.5; margin-bottom: 0.25rem;">
                                            <?= nl2br(htmlspecialchars($h['notes'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.72rem; color: #64748B;">
                                        بواسطة: <strong><?= htmlspecialchars($h['changer_name'] ?: 'النظام') ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Status, Customer & Financials -->
    <div class="two-col-side">
        
        <!-- Status & Execution Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-info-circle" style="color: var(--color-primary);"></i>
                    <span>حالة الطلب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="text-align: center; margin-bottom: 0.85rem; padding-bottom: 0.85rem; border-bottom: 1px solid #F1F5F9;">
                    <div style="font-size: 0.76rem; color: #64748B;">الحالة العامة:</div>
                    <div style="margin-top: 0.35rem;"><?= renderTailorOrderStatusBadge($order['status']) ?></div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">مرحلة التنفيذ:</span>
                        <strong style="color: #1E293B;"><?= renderTailorExecutionStageLabel($order['execution_stage']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">موعد التسليم:</span>
                        <strong><?= $order['delivery_date'] ? date('Y-m-d', strtotime($order['delivery_date'])) : 'قيد التحديد' ?></strong>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                    <?php if (in_array($order['status'], ['approved', 'in_progress', 'ready_to_start', 'ready_for_fitting'])): ?>
                        <a href="execution.php?order_id=<?= $order['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                            <i class="fas fa-scissors"></i> تحديث مرحلة الخياطة
                        </a>
                    <?php endif; ?>

                    <?php if (in_array($order['status'], ['accepted', 'awaiting_appointment'])): ?>
                        <a href="document-visit.php?order_id=<?= $order['id'] ?>" class="btn btn-warning btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                            <i class="fas fa-ruler-combined"></i> توثيق الزيارة والمقاسات
                        </a>
                    <?php endif; ?>

                    <a href="record-payment.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem;">
                        <i class="fas fa-hand-holding-dollar"></i> تسجيل سند قبض
                    </a>
                </div>
            </div>
        </div>

        <!-- Customer Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-user-circle" style="color: var(--color-primary);"></i>
                    <span>بيانات العميلة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div>
                        <div style="font-size: 0.74rem; color: #64748B;">الاسم الكامل:</div>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($order['customer_name']) ?></strong>
                    </div>
                    <div>
                        <div style="font-size: 0.74rem; color: #64748B;">رقم الهاتف:</div>
                        <strong><bdi><?= htmlspecialchars($order['customer_phone']) ?></bdi></strong>
                    </div>
                </div>

                <div style="margin-top: 0.85rem; padding-top: 0.65rem; border-top: 1px dashed #E2E8F0;">
                    <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.8rem;">
                        <i class="fas fa-phone"></i> اتصال هاتفي
                    </a>
                </div>
            </div>
        </div>

        <!-- Financial Breakdown Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-receipt" style="color: var(--color-primary);"></i>
                    <span>المالية والمقبوضات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.85rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">السعر الإجمالي:</span>
                        <strong style="color: #1E293B;"><?= formatPrice($finalPrice) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">المقبوض (العربون):</span>
                        <strong style="color: #059669;"><?= formatPrice($totalPaid) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px dashed #E2E8F0; padding-top: 0.4rem;">
                        <span style="color: #64748B;">المتبقي للدفع:</span>
                        <strong style="color: <?= $remainingBalance > 0 ? '#DC2626' : '#059669' ?>;"><?= formatPrice($remainingBalance) ?></strong>
                    </div>
                </div>

                <a href="record-payment.php?order_id=<?= $order['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem; display: block;">
                    <i class="fas fa-plus"></i> تسجيل دفعة جديدة
                </a>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
