<?php
/**
 * AROVA — Master Admin: Complaint Investigation & Resolution
 * Two-column workbench to investigate dispute, add notes, and record resolution.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$complaintId = (int)($_GET['id'] ?? 0);
if ($complaintId <= 0) {
    $_SESSION['flash_error'] = 'رقم الشكوى غير صالح.';
    header("Location: complaints.php");
    exit;
}

// Fetch Complaint Details
$stmt = $db->prepare("
    SELECT c.*, o.order_number, o.item_type,
           u_from.id AS complainant_id, u_from.full_name AS complainant_name, u_from.username AS complainant_username, u_from.phone_number AS complainant_phone, u_from.email AS complainant_email,
           u_against.id AS against_id, u_against.full_name AS against_name, u_against.username AS against_username, u_against.phone_number AS against_phone, u_against.role AS against_role
    FROM complaints c
    LEFT JOIN orders o ON c.order_id = o.id
    JOIN users u_from ON c.complainant_user_id = u_from.id
    LEFT JOIN users u_against ON c.against_user_id = u_against.id
    WHERE c.id = ?
");
$stmt->execute([$complaintId]);
$complaint = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$complaint) {
    $_SESSION['flash_error'] = 'الشكوى غير موجودة.';
    header("Location: complaints.php");
    exit;
}

// Handle Admin Resolution / Notes Submission (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $newStatus = trim($_POST['status'] ?? $complaint['status']);
    $adminNotes = trim($_POST['admin_notes'] ?? '');
    $resolution = trim($_POST['resolution'] ?? '');
    $internalMessage = trim($_POST['new_update_message'] ?? '');

    if (in_array($newStatus, ['open', 'under_review', 'action_taken', 'resolved', 'closed'], true)) {
        try {
            $db->beginTransaction();

            $upd = $db->prepare("
                UPDATE complaints 
                SET status = ?, admin_notes = ?, resolution = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([$newStatus, $adminNotes, $resolution, $complaintId]);

            // Add complaint update if message provided
            if (!empty($internalMessage)) {
                $insUpd = $db->prepare("
                    INSERT INTO complaint_updates (complaint_id, user_id, message, is_internal_admin, created_at)
                    VALUES (?, ?, ?, 1, NOW())
                ");
                $insUpd->execute([$complaintId, $adminId, $internalMessage]);
            }

            // If resolved, notify complainant
            if ($newStatus === 'resolved' && !empty($resolution)) {
                $notifTitle = "تمت تسوية الشكوى رقم {$complaint['complaint_number']}";
                $notifMsg = "أهلاً بك، اتخذت إدارة المنصة قراراً رسمياً بشأن شكواك: {$resolution}";
                $insN = $db->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'complaint', NOW())");
                $insN->execute([$complaint['complainant_id'], $notifTitle, $notifMsg]);
            }

            logAdminActivity($db, $adminId, 'resolve_complaint', "تحديث حالة الشكوى {$complaint['complaint_number']} إلى {$newStatus}");
            $db->commit();

            $_SESSION['flash_success'] = 'تم تحديث قرار وإجراءات الشكوى بنجاح.';
            header("Location: complaint-details.php?id=" . $complaintId);
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[AROVA Resolve Complaint Error] " . $e->getMessage());
            $_SESSION['flash_error'] = 'حدث خطأ أثناء حفظ القرار: ' . $e->getMessage();
        }
    }
}

// Fetch updates thread
$updStmt = $db->prepare("
    SELECT cu.*, u.full_name AS sender_name, u.role AS sender_role
    FROM complaint_updates cu
    JOIN users u ON cu.user_id = u.id
    WHERE cu.complaint_id = ?
    ORDER BY cu.id ASC
");
$updStmt->execute([$complaintId]);
$updates = $updStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'complaints';
$pageTitle = 'معالجة الشكوى: ' . htmlspecialchars($complaint['complaint_number']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الشكاوى والشكاوي', 'url' => 'complaints.php'],
    ['title' => $complaint['complaint_number'], 'url' => '']
];

$pageActions = '
    <a href="complaints.php" class="btn-icon-only" title="عودة للقائمة"><i class="fas fa-list"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Complaint Investigation Details -->
    <div class="two-col-main">
        
        <!-- Header Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-file-circle-exclamation" style="color: #DC2626;"></i>
                    <span>تفاصيل الشكوى والوقائع المسجلة</span>
                </h3>
                <div><?= renderComplaintStatusBadge($complaint['status']) ?></div>
            </div>
            
            <div class="detail-panel-body">
                <div style="font-size: 1.1rem; font-weight: 800; color: #1E293B; margin-bottom: 0.5rem;">
                    <?= htmlspecialchars($complaint['subject']) ?>
                </div>

                <div style="font-size: 0.76rem; color: #64748B; margin-bottom: 1.25rem;">
                    تاريخ التسجيل: <strong><?= date('Y-m-d H:i', strtotime($complaint['created_at'])) ?></strong>
                    <?php if (!empty($complaint['order_number'])): ?>
                        • مرتبطة بالطلب: <a href="order-details.php?id=<?= $complaint['order_id'] ?>" style="color: #612147; font-weight: 700; font-family: monospace;"><?= htmlspecialchars($complaint['order_number']) ?></a>
                    <?php endif; ?>
                </div>

                <!-- Parties Involved Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                    <!-- Complainant -->
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem;">
                        <span style="font-size: 0.72rem; color: #9A3412; font-weight: 700; display: block; margin-bottom: 0.35rem;">
                            <i class="fas fa-user"></i> الطرف المشتكي
                        </span>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($complaint['complainant_name']) ?></div>
                        <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.2rem;">
                            الرقم: <?= htmlspecialchars($complaint['complainant_username']) ?> • <bdi><?= htmlspecialchars($complaint['complainant_phone']) ?></bdi>
                        </div>
                    </div>

                    <!-- Defendant -->
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem;">
                        <span style="font-size: 0.72rem; color: #6B21A8; font-weight: 700; display: block; margin-bottom: 0.35rem;">
                            <i class="fas fa-user-tag"></i> الطرف المشكو ضده
                        </span>
                        <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($complaint['against_name'] ?? 'إدارة المنصة') ?></div>
                        <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.2rem;">
                            <?php if (!empty($complaint['against_username'])): ?>
                                الرقم: <?= htmlspecialchars($complaint['against_username']) ?> • <bdi><?= htmlspecialchars($complaint['against_phone'] ?? '—') ?></bdi>
                            <?php else: ?>
                                شكوى عامة على الخدمة
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Complaint Description -->
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 1rem; margin-bottom: 1.25rem;">
                    <span style="font-weight: 700; font-size: 0.82rem; color: #92400E; display: block; margin-bottom: 0.35rem;">
                        نص الشكوى والملاحظات المقدمة:
                    </span>
                    <div style="font-size: 0.85rem; color: #78350F; line-height: 1.6;">
                        <?= nl2br(htmlspecialchars($complaint['description'])) ?>
                    </div>
                </div>

                <?php if (!empty($complaint['resolution'])): ?>
                    <!-- Official Resolution Box -->
                    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 1rem;">
                        <span style="font-weight: 700; font-size: 0.82rem; color: #065F46; display: block; margin-bottom: 0.35rem;">
                            <i class="fas fa-check-double"></i> القرار والتسوية الرسمية الصادرة من الإدارة:
                        </span>
                        <div style="font-size: 0.85rem; color: #047857; line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($complaint['resolution'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Investigation Updates & Log Thread -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-comments" style="color: #0284C7;"></i>
                    <span>سجل الملاحظات والإجراءات المتخذة</span>
                </h3>
            </div>
            <div class="detail-panel-body">
                <?php if (empty($updates)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1.5rem 0; font-size: 0.85rem;">لا توجد إجراءات إضافية موثقة في هذا الشكوى بعد.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($updates as $up): ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.74rem; color: #64748B; margin-bottom: 0.35rem;">
                                    <strong><?= htmlspecialchars($up['sender_name']) ?> (إدارة المنصة)</strong>
                                    <span><?= date('Y-m-d H:i', strtotime($up['created_at'])) ?></span>
                                </div>
                                <div style="font-size: 0.82rem; color: #1E293B; line-height: 1.5;">
                                    <?= nl2br(htmlspecialchars($up['message'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Side Column: Resolution Workbench -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-gavel" style="color: #6B21A8;"></i>
                    <span>إصدار القرار والتسوية</span>
                </h4>
            </div>
            
            <div class="detail-panel-body">
                <form method="POST" action=""> <?= getCsrfField() ?>
                    
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">حالة الشكوى</label>
                        <select name="status" class="form-control" style="font-weight: 700;">
                            <option value="open" <?= $complaint['status'] === 'open' ? 'selected' : '' ?>>جديدة</option>
                            <option value="under_review" <?= $complaint['status'] === 'under_review' ? 'selected' : '' ?>>قيد المراجعة والتحقيق</option>
                            <option value="action_taken" <?= $complaint['status'] === 'action_taken' ? 'selected' : '' ?>>تم اتخاذ إجراء</option>
                            <option value="resolved" <?= $complaint['status'] === 'resolved' ? 'selected' : '' ?>>تم الحل والتسوية</option>
                            <option value="closed" <?= $complaint['status'] === 'closed' ? 'selected' : '' ?>>مغلقة</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">ملاحظات سرية للإدارة (داخلية)</label>
                        <textarea name="admin_notes" class="form-control" rows="3" placeholder="ملاحظات المحقق الداخلي، تواصلات هاتفية، أو توثيقات إضافية..."><?= htmlspecialchars($complaint['admin_notes'] ?? '') ?></textarea>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">القرار والتسوية الرسمية (يصل للمشتكي)</label>
                        <textarea name="resolution" class="form-control" rows="4" placeholder="نص القرار الرسمي الموجه للطرفين بالحل أو التعويض أو التوجيه..."><?= htmlspecialchars($complaint['resolution'] ?? '') ?></textarea>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label">إضافة تدوين في سجل المتابعة</label>
                        <input type="text" name="new_update_message" class="form-control" placeholder="تدوين خطوة تحقيق سريعة...">
                    </div>

                    <button type="submit" class="btn-icon-only btn-primary" style="width: 100%; padding: 0.6rem; font-size: 0.85rem; font-weight: 700;">
                        <i class="fas fa-check"></i> حفظ الإجراء وتحديث الحالة
                    </button>

                </form>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

