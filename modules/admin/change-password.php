<?php
/**
 * AROVA — Master Admin: Change Password
 * Secure password change for administrator account.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword)) {
        $errors[] = 'يرجى إدخال كلمة المرور الحالية.';
    }
    if (mb_strlen($newPassword) < 6) {
        $errors[] = 'يجب ألا تقل كلمة المرور الجديدة عن 6 أحرف أو أرقام.';
    }
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'كلمة المرور الجديدة وتأكيدها غير متطابقين.';
    }

    if (empty($errors)) {
        $uStmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $uStmt->execute([$adminId]);
        $currentHash = $uStmt->fetchColumn();

        if (!password_verify($currentPassword, $currentHash)) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $upd->execute([$newHash, $adminId]);

            logAdminActivity($db, $adminId, 'change_password', "تغيير كلمة مرور المدير بنجاح");
            $_SESSION['flash_success'] = 'تم تغيير كلمة المرور بنجاح. يرجى استخدام كلمة المرور الجديدة في المرات القادمة.';
            header("Location: change-password.php");
            exit;
        }
    }
}

$activeMenu = 'change-password';
$pageTitle = 'تغيير كلمة مرور الحساب الإداري';
$pageSubtitle = 'تحديث كلمة المرور لضمان أمان وسلامة المنصة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'النظام والأمان', 'url' => ''],
    ['title' => 'تغيير كلمة المرور', 'url' => '']
];

$pageActions = '
    <a href="profile.php" class="btn-icon-only" title="الملف الإداري"><i class="fas fa-id-card"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.85rem 1rem; border-radius:6px; margin-bottom:1.25rem;">
        <ul style="margin: 0; padding-right: 1.25rem; font-size: 0.82rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Main Column: Password Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-lock" style="color: #6B21A8;"></i>
                    <span>تحديث كلمة المرور السرية</span>
                </h3>
            </div>
            
            <div class="detail-panel-body">
                <form method="POST" action=""> <?= getCsrfField() ?>
                    
                    <div style="margin-bottom: 1rem;">
                        <label class="form-label">كلمة المرور الحالية <span style="color:#DC2626;">*</span></label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label class="form-label">كلمة المرور الجديدة <span style="color:#DC2626;">*</span></label>
                            <input type="password" name="new_password" class="form-control" placeholder="••••••••" minlength="6" required>
                        </div>

                        <div>
                            <label class="form-label">تأكيد كلمة المرور الجديدة <span style="color:#DC2626;">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" minlength="6" required>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.6rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-check"></i> حفظ كلمة المرور الجديدة
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Side Column: Guidelines -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: #0284C7;"></i>
                    <span>إرشادات أمان كلمة المرور</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0;">
                    يُفضل استخدام كلمة مرور قوية تتضمن مزيجاً من الحروف الكبيرة والصغيرة والأرقام والرموز لضمان حماية اللوحة الإدارية.
                </p>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

