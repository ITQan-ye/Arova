<?php
/**
 * AROVA — Master Admin: Personal Profile
 * View and update administrator contact info and display name.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (mb_strlen($fullName) < 3) {
        $errors[] = 'يرجى إدخال اسم صحيح يتكون من 3 أحرف على الأقل.';
    }
    if (empty($phone) || strlen($phone) < 8) {
        $errors[] = 'يرجى إدخال رقم جوال صحيح.';
    }

    if (empty($errors)) {
        $upd = $db->prepare("UPDATE users SET full_name = ?, phone_number = ?, email = ? WHERE id = ?");
        $upd->execute([$fullName, $phone, $email ?: null, $adminId]);

        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['phone_number'] = $phone;
        $_SESSION['user']['email'] = $email ?: null;
        $adminUser = $_SESSION['user'];

        logAdminActivity($db, $adminId, 'update_profile', "تحديث الملف الإداري الشخصي");
        $_SESSION['flash_success'] = 'تم تحديث بيانات ملفك الشخصي بنجاح.';
        header("Location: profile.php");
        exit;
    }
}

$activeMenu = 'profile';
$pageTitle = 'الملف الإداري الشخصي';
$pageSubtitle = 'بيانات حساب مدير المنصة ومعلومات التواصل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'النظام والأمان', 'url' => ''],
    ['title' => 'الملف الشخصي', 'url' => '']
];

$pageActions = '
    <a href="change-password.php" class="btn-icon-only" title="تغيير كلمة المرور"><i class="fas fa-key"></i></a>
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
    
    <!-- Main Column: Profile Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-id-badge" style="color: #6B21A8;"></i>
                    <span>تعديل البيانات الشخصية للمدير</span>
                </h3>
            </div>
            
            <div class="detail-panel-body">
                <form method="POST" action=""> <?= getCsrfField() ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label class="form-label">الرقم التسلسلي (اسم المستخدم)</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($adminUser['username']) ?>" disabled style="background:#F1F5F9; font-family:monospace; font-weight:700;">
                        </div>

                        <div>
                            <label class="form-label">الاسم الكامل <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? $adminUser['full_name']) ?>" required>
                        </div>

                        <div>
                            <label class="form-label">رقم الجوال <span style="color:#DC2626;">*</span></label>
                            <input type="tel" name="phone_number" class="form-control" value="<?= htmlspecialchars($_POST['phone_number'] ?? $adminUser['phone_number']) ?>" dir="ltr" style="text-align: right;" required>
                        </div>

                        <div>
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? ($adminUser['email'] ?? '')) ?>" dir="ltr" style="text-align: right;">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.6rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-check"></i> حفظ التعديلات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Side Column: Security Links -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>الأمان والحساب</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 0.65rem;">
                <a href="change-password.php" class="btn-icon-only" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700; color: #1E293B;">
                    <i class="fas fa-key"></i> تغيير كلمة المرور
                </a>
                <a href="<?= getBaseUrl('auth/logout.php') ?>" class="btn-icon-only btn-danger" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700;">
                    <i class="fas fa-right-from-bracket"></i> تسجيل الخروج
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

