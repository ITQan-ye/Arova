<?php
/**
 * AROVA — Customer Portal: Profile View
 * Use Case: UC-1.17
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'profile';
$pageTitle = 'الملف الشخصي';
$pageSubtitle = 'بيانات الحساب الشخصي، معلومات التواصل، وعناوين التسليم';
$breadcrumbs = [
    ['title' => 'الملف الشخصي', 'url' => '']
];

$pageActions = '
    <a href="edit-profile.php" class="btn-icon-only btn-primary" title="تعديل البيانات الشخصية">
        <i class="fas fa-user-pen"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';

// Fetch customer details
$cStmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
$cStmt->execute([$customerId]);
$customerData = $cStmt->fetch(PDO::FETCH_ASSOC);

// Fetch fresh user data
$uStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$currentUser['id']]);
$freshUser = $uStmt->fetch(PDO::FETCH_ASSOC);
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; align-items: start;">

    <!-- Left: Avatar Card -->
    <div class="detail-panel" style="text-align: center; padding: 2rem 1.5rem;">
        <div style="width: 84px; height: 84px; border-radius: 50%; background: var(--color-primary); color: #FFFFFF; font-size: 2.2rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
            <i class="fas fa-user"></i>
        </div>
        <h3 style="font-size: 1.2rem; font-weight: 800; color: #1E293B; margin: 0 0 0.25rem;">
            <?= htmlspecialchars($freshUser['full_name']) ?>
        </h3>
        <span class="badge badge-primary" style="margin-bottom: 1rem;">عميلة AROVA</span>
        <div style="font-size: 0.85rem; color: #64748B; border-top: 1px solid #F1F5F9; padding-top: 1rem;">
            عضو منذ: <?= date('d M Y', strtotime($freshUser['created_at'])) ?>
        </div>
        <div style="margin-top: 1rem;">
            <a href="change-password.php" class="btn btn-outline-secondary btn-sm" style="width: 100%;">
                <i class="fas fa-key"></i> تغيير كلمة المرور
            </a>
        </div>
    </div>

    <!-- Right: Personal Information -->
    <div>
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-address-card" style="color: var(--color-primary);"></i>
                    <span>المعلومات الشخصية وبيانات التواصل</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <div class="form-grid-2" style="margin-bottom: 1.25rem;">
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">الاسم الكامل:</span>
                        <strong style="font-size: 0.95rem; color: #1E293B;"><?= htmlspecialchars($freshUser['full_name']) ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">اسم المستخدم:</span>
                        <strong style="font-size: 0.95rem; color: #1E293B;"><?= htmlspecialchars($freshUser['username']) ?></strong>
                    </div>
                </div>

                <div class="form-grid-2" style="margin-bottom: 1.25rem;">
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">البريد الإلكتروني:</span>
                        <strong style="font-size: 0.95rem; color: #1E293B;"><?= htmlspecialchars($freshUser['email'] ?? 'غير مسجل') ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">رقم الجوال:</span>
                        <strong style="font-size: 0.95rem; color: #1E293B;"><?= htmlspecialchars($freshUser['phone_number'] ?? 'غير مسجل') ?></strong>
                    </div>
                </div>

                <div class="form-grid-2" style="margin-bottom: 1.25rem;">
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">المدينة:</span>
                        <strong style="font-size: 0.95rem; color: #1E293B;"><?= htmlspecialchars($customerData['city'] ?? 'غير محددة') ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.78rem; color: #64748B; display: block;">حالة الحساب:</span>
                        <span class="badge badge-success"><?= htmlspecialchars($freshUser['status']) ?></span>
                    </div>
                </div>

                <div>
                    <span style="font-size: 0.78rem; color: #64748B; display: block; margin-bottom: 0.25rem;">العنوان التفصيلي للتسليم:</span>
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.9rem; color: #334155;">
                        <?= !empty($customerData['address']) ? nl2br(htmlspecialchars($customerData['address'])) : '<span style="color:#94A3B8;">لم يتم تسجيل عنوان تسليم بعد.</span>' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
@media (max-width: 850px) {
    div[style*="grid-template-columns: 1fr 2fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

