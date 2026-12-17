<?php
/**
 * AROVA — Customer Portal: Edit Profile
 * Use Case: UC-1.17
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Fetch current details
$cStmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
$cStmt->execute([$customerId]);
$customerData = $cStmt->fetch(PDO::FETCH_ASSOC);

$uStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$currentUser['id']]);
$user = $uStmt->fetch(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($fullName)) {
        $errors[] = 'الاسم الكامل مطلوب.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح.';
    }

    // Check email uniqueness if changed
    if ($email !== $user['email']) {
        $chk = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $chk->execute([$email, $currentUser['id']]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = 'البريد الإلكتروني مستخدم بالفعل بحساب آخر.';
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Update users table
            $updUser = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, updated_at = NOW() WHERE id = ?");
            $updUser->execute([$fullName, $email, $phone, $currentUser['id']]);

            // Update customers table
            $updCust = $db->prepare("UPDATE customers SET city = ?, address = ? WHERE id = ?");
            $updCust->execute([$city, $address, $customerId]);

            // Refresh session user data
            $_SESSION['user']['full_name'] = $fullName;
            $_SESSION['user']['email'] = $email;

            $db->commit();
            $_SESSION['flash_success'] = 'تم تحديث الملف الشخصي بنجاح.';
            header("Location: profile.php");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'profile';
$pageTitle = 'تعديل الملف الشخصي';
$breadcrumbs = [
    ['title' => 'الملف الشخصي', 'url' => 'profile.php'],
    ['title' => 'تعديل البيانات', 'url' => '']
];

$pageActions = '
    <button type="submit" form="editProfileForm" class="btn-icon-only btn-primary" title="حفظ تعديلات الملف الشخصي">
        <i class="fas fa-save"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل الملف الشخصي؟" title="تراجع عن التعديل">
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

<!-- 2-Column Split Layout for Edit Profile -->
<div class="two-col-layout">

    <!-- Right Column: Edit Form (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-user-pen" style="color: var(--color-primary);"></i>
                    <span>تعديل المعلومات الشخصية وبيانات التواصل</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <form method="POST" action="" id="editProfileForm"> <?= getCsrfField() ?>
                    <div class="form-grid-2" style="margin-bottom: 1rem;">
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">الاسم الكامل <span style="color: #EF4444;">*</span></label>
                            <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? $user['full_name'] ?? '') ?>" class="form-control" style="width: 100%;">
                        </div>
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">البريد الإلكتروني <span style="color: #EF4444;">*</span></label>
                            <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? $user['email'] ?? '') ?>" class="form-control" style="width: 100%;">
                        </div>
                    </div>

                    <div class="form-grid-2" style="margin-bottom: 1rem;">
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">رقم الجوال</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone_number'] ?? '') ?>" placeholder="05xxxxxxxx" class="form-control" style="width: 100%;">
                        </div>
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">المدينة</label>
                            <input type="text" name="city" value="<?= htmlspecialchars($_POST['city'] ?? $customerData['city'] ?? '') ?>" placeholder="الرياض، جدة، الدمام..." class="form-control" style="width: 100%;">
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">العنوان التفصيلي للتسليم</label>
                        <textarea name="address" rows="3" placeholder="الحي، اسم الشارع، رقم المبنى لتسهيل تسليم واستلام الفستان..." class="form-control" style="width: 100%; font-family: inherit;"><?= htmlspecialchars($_POST['address'] ?? $customerData['address'] ?? '') ?></textarea>
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="profile.php" class="btn btn-outline-secondary btn-discard" data-discard="true" data-message="هل أنتِ متأكدة من رغبتكِ في التراجع عن تعديل الملف الشخصي؟ سيتم إلغاء التغييرات والعودة دون حفظ."><i class="fas fa-arrow-rotate-left"></i> إلغاء والتراجع</a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.75rem;">
                            <i class="fas fa-save"></i> حفظ التعديلات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Account Summary & Security Info (1fr) -->
    <div class="two-col-side">
        <!-- Account Snapshot -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-id-badge" style="color: var(--color-primary);"></i>
                    <span>بطاقة الحساب</span>
                </div>
            </div>
            <div class="detail-panel-body" style="text-align: center; display: flex; flex-direction: column; align-items: center; gap: 0.75rem;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: #4A1E2D; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h4 style="font-size: 1rem; font-weight: 800; color: #1E293B; margin: 0 0 0.2rem;"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h4>
                    <span class="badge badge-success" style="font-size: 0.7rem;"><i class="fas fa-check-circle"></i> حساب عميلة نشط</span>
                </div>
                <div style="font-size: 11.5px; color: #64748B; width: 100%; text-align: right; border-top: 1px solid #F1F5F9; padding-top: 0.75rem; display: flex; flex-direction: column; gap: 0.35rem;">
                    <div><strong>اسم المستخدم:</strong> <?= htmlspecialchars($user['username']) ?></div>
                    <div><strong>تاريخ الانضمام:</strong> <?= date('d M Y', strtotime($user['created_at'])) ?></div>
                </div>
            </div>
        </div>

        <!-- Security & Quick Link -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-alt" style="color: #2563EB;"></i>
                    <span>الأمان وكلمة المرور</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #64748B; display: flex; flex-direction: column; gap: 0.65rem;">
                <p style="margin: 0; line-height: 1.5;">لحماية حسابكِ الشخصي وطلباتكِ، نوصي بتحديث كلمة المرور بانتظام وعدم مشاركتها.</p>
                <a href="change-password.php" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center;">
                    <i class="fas fa-key"></i> الانتقال لتغيير كلمة المرور
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
