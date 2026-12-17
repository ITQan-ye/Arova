<?php
/**
 * AROVA — Customer Portal: Complaint Details & Timeline
 * Use Case: UC-1.15
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$complaintId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($complaintId <= 0) {
    header("Location: complaints.php");
    exit;
}

// Fetch Complaint
$stmt = $db->prepare("
    SELECT c.*, o.order_number, o.item_type,
           u_ag.full_name AS against_name, u_ag.role AS against_role
    FROM complaints c
    LEFT JOIN orders o ON c.order_id = o.id
    LEFT JOIN users u_ag ON c.against_user_id = u_ag.id
    WHERE c.id = ? AND c.complainant_user_id = ?
");
$stmt->execute([$complaintId, $currentUser['id']]);
$complaint = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$complaint) {
    $_SESSION['flash_error'] = 'عذراً، الشكوى غير موجودة أو ليس لديكِ صلاحية الوصول إليها.';
    header("Location: complaints.php");
    exit;
}

// Handle Customer Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $message = trim($_POST['reply_message'] ?? '');
    if (!empty($message)) {
        $ins = $db->prepare("
            INSERT INTO complaint_updates (complaint_id, user_id, message, is_internal_admin, created_at)
            VALUES (?, ?, ?, 0, NOW())
        ");
        $ins->execute([$complaintId, $currentUser['id'], $message]);

        $db->prepare("UPDATE complaints SET updated_at = NOW() WHERE id = ?")->execute([$complaintId]);

        $_SESSION['flash_success'] = 'تم إرسال ردكِ بنجاح إلى فريق الإدارة.';
        header("Location: complaint-details.php?id=" . $complaintId);
        exit;
    }
}

// Fetch Timeline Updates
$uStmt = $db->prepare("
    SELECT cu.*, u.full_name AS sender_name, u.role AS sender_role
    FROM complaint_updates cu
    LEFT JOIN users u ON cu.user_id = u.id
    WHERE cu.complaint_id = ? AND cu.is_internal_admin = 0
    ORDER BY cu.created_at ASC
");
$uStmt->execute([$complaintId]);
$updates = $uStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'complaints';
$pageTitle = 'تفاصيل تذكرة الشكوى';
$breadcrumbs = [
    ['title' => 'الشكاوى', 'url' => 'complaints.php'],
    ['title' => $complaint['complaint_number'], 'url' => '']
];

$pageBadgeHtml = renderComplaintStatusBadge($complaint['status']);

$pageActions = '
    <a href="create-complaint.php" class="btn-icon-only btn-danger" title="تقديم شكوى جديدة">
        <i class="fas fa-plus"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Complaint Details -->
<div class="two-col-layout">

    <!-- Right Column: Conversation Thread & Reply Form (2fr) -->
    <div class="two-col-main">

        <!-- Subject & Description -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-file-lines" style="color: #EF4444;"></i>
                    <span>موضوع الشكوى: <?= htmlspecialchars($complaint['subject']) ?></span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 1rem; color: #1E293B; line-height: 1.6; margin-bottom: 0.75rem;">
                    <?= nl2br(htmlspecialchars($complaint['description'])) ?>
                </div>
                <?php if (!empty($complaint['resolution'])): ?>
                    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 1rem; color: #065F46;">
                        <strong><i class="fas fa-handshake"></i> القرار النهائي لحل الشكوى:</strong>
                        <div style="margin-top: 0.35rem;"><?= nl2br(htmlspecialchars($complaint['resolution'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Updates Timeline -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-comments" style="color: var(--color-primary);"></i>
                    <span>سجل التواصل والردود المتبادلة</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php if (empty($updates)): ?>
                    <div style="color: #64748B; font-size: 0.88rem; text-align: center; padding: 1.5rem;">
                        لا توجد ردود مسجلة بعد. سيقوم موظف الإدارة بالرد قريباً.
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem;">
                        <?php foreach ($updates as $up): ?>
                            <?php $isAdmin = in_array($up['sender_role'], ['admin', 'employee']); ?>
                            <div style="background: <?= $isAdmin ? '#EFF6FF' : '#F8FAFC' ?>; border: 1px solid <?= $isAdmin ? '#BFDBFE' : '#E2E8F0' ?>; border-radius: 6px; padding: 0.85rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                    <span style="font-weight: 700; font-size: 12.5px; color: <?= $isAdmin ? '#1D4ED8' : '#1E293B' ?>;">
                                        <?= $isAdmin ? '<i class="fas fa-user-shield"></i> فريق إدارة AROVA' : '<i class="fas fa-user"></i> أنتِ (العميلة)' ?>
                                    </span>
                                    <span style="font-size: 11px; color: #64748B;"><?= date('d M Y — h:i A', strtotime($up['created_at'])) ?></span>
                                </div>
                                <div style="color: #1E293B; font-size: 12.5px; line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($up['message'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($complaint['status'] !== 'resolved' && $complaint['status'] !== 'closed'): ?>
                    <form method="POST" action="" style="border-top: 1px solid #E2E8F0; padding-top: 1rem;"> <?= getCsrfField() ?>
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; display: block; margin-bottom: 0.35rem;">
                            إضافة رد جديد أو مستجدات للإدارة:
                        </label>
                        <textarea name="reply_message" rows="3" required placeholder="اكتبي توضيحاً إضافياً أو رداً على توجيهات الإدارة..." class="form-control" style="width: 100%; font-family: inherit; margin-bottom: 0.5rem;"></textarea>
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary btn-sm" style="padding: 0.45rem 1.25rem;">
                                <i class="fas fa-paper-plane"></i> إرسال الرد
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Meta & Target Card (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: var(--color-primary);"></i>
                    <span>بيانات التذكرة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.65rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">رقم التذكرة:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($complaint['complaint_number']) ?></div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">تاريخ التقديم:</div>
                    <div style="font-weight: 700; color: #1E293B;"><?= date('d M Y', strtotime($complaint['created_at'])) ?></div>
                </div>
                <?php if (!empty($complaint['order_number'])): ?>
                    <div>
                        <div style="color: #64748B; font-size: 11px;">الطلب المرتبط:</div>
                        <a href="order-details.php?id=<?= $complaint['order_id'] ?>" style="font-weight: 700; color: #2563EB;">
                            <?= htmlspecialchars($complaint['order_number']) ?> (<?= htmlspecialchars($complaint['item_type']) ?>)
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($complaint['against_name'])): ?>
                    <div>
                        <div style="color: #64748B; font-size: 11px;">الطرف المشكو في حقه:</div>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($complaint['against_name']) ?> (<?= htmlspecialchars($complaint['against_role']) ?>)</div>
                    </div>
                <?php endif; ?>
                <div>
                    <div style="color: #64748B; font-size: 11px;">الحالة الحالية:</div>
                    <div><?= renderComplaintStatusBadge($complaint['status']) ?></div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
