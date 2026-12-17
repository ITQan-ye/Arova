<?php
/**
 * AROVA — Customer Portal: Change Password
 * Use Case: UC-1.18
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errors[] = 'جميع الحقول مطلوبة.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'يجب ألا تقل كلمة المرور الجديدة عن 6 خانات.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'كلمة المرور الجديدة وتأكيدها غير متطابقين.';
    } else {
        // Verify current password
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$currentUser['id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($currentPassword, $hash)) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة.';
        } else {
            // Update password
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $db->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            $upd->execute([$newHash, $currentUser['id']]);

            $_SESSION['flash_success'] = 'تم تغيير كلمة المرور بنجاح.';
            header("Location: profile.php");
            exit;
        }
    }
}

$activeMenu = 'change-password';
$pageTitle = 'تغيير كلمة المرور';
$breadcrumbs = [
    ['title' => 'الحساب', 'url' => 'profile.php'],
    ['title' => 'تغيير كلمة المرور', 'url' => '']
];

$pageActions = '
    <button type="submit" form="changePasswordForm" class="btn-icon-only btn-primary" title="تحديث كلمة المرور">
        <i class="fas fa-save"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تغيير كلمة المرور؟" title="تراجع">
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

<!-- 2-Column Split Layout for Change Password -->
<div class="two-col-layout">

    <!-- Right Column: Password Form (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-key" style="color: var(--color-primary);"></i>
                    <span>تحديث كلمة المرور الحالية</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <form method="POST" action="" id="changePasswordForm"> <?= getCsrfField() ?>
                    <div style="margin-bottom: 1rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            كلمة المرور الحالية <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="password" name="current_password" required class="form-control" style="width: 100%;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            كلمة المرور الجديدة <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="password" name="new_password" minlength="6" required class="form-control" style="width: 100%;">
                        <small style="color: #64748B; font-size: 0.72rem;">يجب أن تتكون من 6 أحرف أو أرقام على الأقل</small>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            تأكيد كلمة المرور الجديدة <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="password" name="confirm_password" minlength="6" required class="form-control" style="width: 100%;">
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="profile.php" class="btn btn-outline-secondary">إلغاء والعودة</a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.75rem;">
                            <i class="fas fa-lock"></i> تحديث كلمة المرور
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Password Guidelines (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>إرشادات الأمان والحماية</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #475569; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>استخدمي كلمة مرور تحتوي على مزيج من الأحرف والأرقام.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>تجنبي استخدام كلمات مرور سهلة التخمين مثل تاريخ الميلاد.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check" style="color: #10B981; margin-top: 2px;"></i>
                    <div>يتم تشفير وتأمين كلمات المرور في AROVA بأعلى معايير الأمان.</div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
