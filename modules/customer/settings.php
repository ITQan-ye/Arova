<?php
/**
 * AROVA — Customer Portal: Settings, Preferences & Privacy
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Customer settings definitions
$defaultCustomerSettings = [
    // Notifications
    'notify_order_updates' => ['value' => '1', 'label' => 'تنبيهات تحديث مراحل التفصيل', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'إشعار فوري عند بدء القص، انتهاء الخياطة، أو تحديث موعد التسليم'],
    'notify_fitting_ready' => ['value' => '1', 'label' => 'تنبيه جاهزية الفستان للبروفة', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'إشعار فور انتهاء الخياط من تجهيز القطعة للتجربة والمعاينة'],
    'notify_appointments' => ['value' => '1', 'label' => 'تذكير بمواعيد التجربة المجدولة', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'تذكير مسبق قبل موعد زيارة الخياط بـ 24 ساعة'],
    'notify_email_receipts' => ['value' => '1', 'label' => 'إرسال نسخ الفواتير عبر البريد الإلكتروني', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'إرسال نسخة رقمية من سندات القبض والدفعات الموثقة لبريدكِ'],

    // Tailoring & Measurements
    'preferred_measurement_method' => ['value' => 'atelier', 'label' => 'طريقة أخذ القياس المفضلة لديكِ', 'type' => 'select', 'options' => ['atelier' => 'زيارة خياط الخياطة لأخذ القياسات', 'home' => 'طلب خدمة الخياطة المنزلية (إن توفرت)', 'saved' => 'الاعتماد على مقاساتي المحفوظة في ملفي'], 'group' => 'tailoring', 'desc' => 'الخيار المسبق الذي يتم اختياره تلقائياً عند تقديم طلب تفصيل جديد'],
    'preferred_fabric_option' => ['value' => 'platform_shops', 'label' => 'المصدر المفضل لتوفير الأقمشة', 'type' => 'select', 'options' => ['platform_shops' => 'الشراء من متاجر الأقمشة بالمنصة وتوصيلها للخياط', 'own_fabric' => 'توفير قماش خاص بي وإيصاله للخياط'], 'group' => 'tailoring', 'desc' => 'الخيار الافتراضي المقترح في نموذج تفصيل الفستان'],
    'allow_tailor_profile_access' => ['value' => '1', 'label' => 'مشاركة سجل الموديلات السابقة مع الخياطين', 'type' => 'boolean', 'group' => 'tailoring', 'desc' => 'يساعد الخياط على فهم ذوقكِ الخاص وقصات الفساتين التي تفضلينها'],

    // Privacy & Display
    'default_dashboard_view' => ['value' => 'table', 'label' => 'نمط عرض جدول الطلبات باللوحة', 'type' => 'select', 'options' => ['table' => 'الجدول الإداري التفصيلي (نمط موحد)', 'cards' => 'البطاقات التفاعلية الخفيفة'], 'group' => 'display', 'desc' => 'طريقة سرد الطلبات المفضلة في لوحة التحكم'],
    'mask_phone_number' => ['value' => '0', 'label' => 'إخفاء رقم الهاتف حتى قبول الطلب', 'type' => 'boolean', 'group' => 'display', 'desc' => 'حجب رقم هاتفكِ عن الخياط حتى يتم قبول طلب التفصيل رسمياً']
];

// Handle POST Settings Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = $_POST['customer_settings'] ?? [];

    if (!empty($submitted) && is_array($submitted)) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("
                INSERT INTO customer_settings (customer_id, setting_key, setting_value, updated_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($defaultCustomerSettings as $key => $conf) {
                $val = isset($submitted[$key]) ? trim((string)$submitted[$key]) : ($conf['type'] === 'boolean' ? '0' : $conf['value']);
                $stmt->execute([$customerId, $key, $val]);
            }

            $db->commit();
            $_SESSION['flash_success'] = 'تم حفظ الإعدادات والتفضيلات بنجاح.';
            header("Location: settings.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[Customer Settings Error] " . $e->getMessage());
            $_SESSION['flash_error'] = 'حدث خطأ أثناء حفظ الإعدادات: ' . $e->getMessage();
        }
    }
}

// Fetch saved customer settings from DB
$savedStmt = $db->prepare("SELECT setting_key, setting_value FROM customer_settings WHERE customer_id = ?");
$savedStmt->execute([$customerId]);
$savedKeyValues = $savedStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Merge with defaults
$currentSettings = $defaultCustomerSettings;
foreach ($currentSettings as $k => &$conf) {
    if (isset($savedKeyValues[$k])) {
        $conf['value'] = $savedKeyValues[$k];
    }
}
unset($conf);

$activeMenu = 'settings';
$pageTitle = 'إعدادات الحساب والتفضيلات';
$pageSubtitle = 'تخصيص قنوات التنبيهات، تفضيلات التفصيل والقياس، والخصوصية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الإعدادات', 'url' => '']
];

$pageActions = '
    <button type="submit" form="customerSettingsForm" class="btn-icon-only btn-primary" title="حفظ الإعدادات"><i class="fas fa-save"></i></button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل الإعدادات؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." title="تراجع عن التعديل"><i class="fas fa-arrow-rotate-left"></i></button>
    <a href="profile.php" class="btn-icon-only" title="الملف الشخصي"><i class="fas fa-user-pen"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-right: 4px solid #059669; color: #065F46; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; font-size: 0.85rem;">
        <i class="fas fa-circle-check" style="font-size: 1.1rem; color: #059669;"></i>
        <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div style="background: #FEF2F2; border: 1px solid #FECACA; border-right: 4px solid #DC2626; color: #991B1B; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; font-size: 0.85rem;">
        <i class="fas fa-triangle-exclamation" style="font-size: 1.1rem; color: #DC2626;"></i>
        <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Main Column: Settings Panels -->
    <div class="two-col-main">
        <form method="POST" action="settings.php" id="customerSettingsForm">
            
            <!-- 1. Notification Preferences -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-bell" style="color: #D97706;"></i>
                        <span>قنوات التنبيهات والإشعارات الفورية</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf): 
                            if ($conf['group'] !== 'notifications') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <select name="customer_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                    <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / استلام التنبيهات</option>
                                    <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / إيقاف التنبيهات</option>
                                </select>

                                <span style="font-size: 0.73rem; color: #64748B; line-height: 1.4;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 2. Tailoring & Measurement Preferences -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-ruler-combined" style="color: var(--color-primary, #612147);"></i>
                        <span>تفضيلات التفصيل وأخذ القياسات</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf): 
                            if ($conf['group'] !== 'tailoring') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="customer_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'select'): ?>
                                    <select name="customer_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <?php foreach ($conf['options'] as $optVal => $optLabel): ?>
                                            <option value="<?= htmlspecialchars($optVal) ?>" <?= (string)$conf['value'] === (string)$optVal ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($optLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>

                                <span style="font-size: 0.73rem; color: #64748B; line-height: 1.4;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 3. Privacy & Display Experience -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-shield-halved" style="color: #0284C7;"></i>
                        <span>الخصوصية وعرض البيانات</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf): 
                            if ($conf['group'] !== 'display') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="customer_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'select'): ?>
                                    <select name="customer_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <?php foreach ($conf['options'] as $optVal => $optLabel): ?>
                                            <option value="<?= htmlspecialchars($optVal) ?>" <?= (string)$conf['value'] === (string)$optVal ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($optLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>

                                <span style="font-size: 0.73rem; color: #64748B; line-height: 1.4;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem; margin-bottom: 2rem;">
                <button type="button" class="btn btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل تفضيلات الحساب؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="padding: 0.65rem 1.25rem; font-weight: 700; font-size: 0.85rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;">
                    <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i> تراجع وإلغاء
                </button>
                <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.65rem 1.75rem; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ وتطبيق التفضيلات</span>
                </button>
            </div>

        </form>
    </div>

    <!-- Side Column: Info & Links -->
    <div class="two-col-side">
        
        <!-- Save Action Box -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-sliders" style="color: var(--color-primary, #612147);"></i>
                    <span>تطبيق التفضيلات</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.65rem;">
                <p style="margin: 0; font-size: 0.78rem; color: #64748B; line-height: 1.5;">
                    تسري التفضيلات فوراً وتنعكس على نموذج طلب التفصيل الجديد والمواعيد وإشعارات الحساب.
                </p>
                <button type="button" onclick="document.getElementById('customerSettingsForm').submit();" class="btn btn-primary" style="width: 100%; padding: 0.6rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ التعديلات الآن</span>
                </button>
                <button type="button" class="btn btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل تفضيلات الحساب؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="width: 100%; padding: 0.55rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;" title="تراجع عن التعديل">
                    <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i>
                    <span>تراجع عن التعديل</span>
                </button>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-link" style="color: #0284C7;"></i>
                    <span>روابط سريعة للحساب</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 0.65rem; display: flex; flex-direction: column; gap: 0.35rem;">
                <a href="measurements.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-ruler-combined" style="color: var(--color-primary, #612147); width: 16px;"></i>
                    <span>إدارة المقاسات المحفوظة</span>
                </a>
                <a href="profile.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-user-pen" style="color: #059669; width: 16px;"></i>
                    <span>تعديل الملف الشخصي</span>
                </a>
                <a href="change-password.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-key" style="color: #D97706; width: 16px;"></i>
                    <span>تغيير كلمة المرور</span>
                </a>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
