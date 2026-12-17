<?php
/**
 * AROVA — Tailor Portal: Change Password & Security
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Verify current password
    $uStmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
    $uStmt->execute([$userId]);
    $currentHash = $uStmt->fetchColumn();

    if (!password_verify($currentPassword, $currentHash)) {
        $errors[] = 'كلمة المرور الحالية غير صحيحة.';
    }

    if (strlen($newPassword) < 8) {
        $errors[] = 'يجب أن لا تقل كلمة المرور الجديدة عن 8 أحرف وأرقام.';
    }

    if ($newPassword !== $confirmPassword) {
        $errors[] = 'كلمة المرور الجديدة غير متطابقة مع تأكيدها.';
    }

    if (empty($errors)) {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $db->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
        $upd->execute([$newHash, $userId]);

        $_SESSION['flash_success'] = 'تم تغيير كلمة المرور بنجاح!';
        header("Location: change-password.php");
        exit;
    }
}

$activeMenu = 'change-password';
$pageTitle = 'تغيير كلمة المرور وأمان الحساب';
$pageSubtitle = 'تحديث كلمة المرور لضمان حماية بيانات خياطكِ وعملياتكِ في منصة AROVA';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'أمان الحساب', 'url' => '']
];

$pageActions = '
    <button type="submit" form="tailorChangePasswordForm" class="btn-icon-only btn-success" title="حفظ كلمة المرور"><i class="fas fa-save"></i></button>
    <a href="profile.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Change Password Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-key" style="color: var(--color-primary);"></i>
                    <span>تحديث كلمة المرور</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <form method="POST" action="" id="tailorChangePasswordForm"> <?= getCsrfField() ?>
                    
                    <div style="margin-bottom: 1rem; max-width: 420px;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">كلمة المرور الحالية: <span style="color: #DC2626;">*</span></label>
                        <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>

                    <div style="margin-bottom: 1rem; max-width: 420px;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">كلمة المرور الجديدة: <span style="color: #DC2626;">*</span></label>
                        <input type="password" name="new_password" class="form-control" placeholder="8 أحرف وأرقام على الأقل" required autocomplete="new-password">
                    </div>

                    <div style="margin-bottom: 1.25rem; max-width: 420px;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">تأكيد كلمة المرور الجديدة: <span style="color: #DC2626;">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-primary" style="font-size: 0.88rem; padding: 0.6rem 1.75rem; font-weight: 700;">
                        <i class="fas fa-check"></i> حفظ كلمة المرور الجديدة
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Security Tips Sidebar -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-lock" style="color: var(--color-primary);"></i>
                    <span>نصائح أمان الحساب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.84rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0 0 0.5rem 0;">
                    اختاري كلمة مرور قوية تحتوي على مزيج من الأحرف الكبيرة والصغيرة والأرقام والرموز.
                </p>
                <p style="margin: 0;">
                    لا تشاركي كلمة المرور مع أي شخص لضمان سرية أسعار ومقاسات العميلات.
                </p>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
