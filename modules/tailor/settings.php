<?php
/**
 * AROVA — Tailor Portal: Atelier Operating Settings & Preferences
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Default settings definitions for Tailors
$defaultTailorSettings = [
    // Capacity & Operations
    'max_active_orders' => ['value' => '10', 'label' => 'الحد الأقصى للطلبات النشطة المتزامنة', 'type' => 'number', 'group' => 'operations', 'unit' => 'طلب', 'desc' => 'الحد الأقصى لعدد الفساتين الجاري خياطتها معاً لتفادي التراجع عن مواعيد التسليم'],
    'default_lead_time_days' => ['value' => '14', 'label' => 'المدة القياسية لإنجاز التفصيل', 'type' => 'number', 'group' => 'operations', 'unit' => 'أيام', 'desc' => 'المدة الافتراضية المقترحة للعميلة من تاريخ اعتماد المقاسات حتى موعد التجربة الأولى'],
    'accept_external_fabrics' => ['value' => '1', 'label' => 'قبول توفير قماش خارجي من العميلة', 'type' => 'boolean', 'group' => 'operations', 'desc' => 'إتاحة خيار إحضار العميلة لأقمشتها الخاصة من خارج المنصة'],
    'vacation_mode' => ['value' => '0', 'label' => 'وضع الإجازة (إيقاف استقبال طلبات جديدة مؤقتاً)', 'type' => 'boolean', 'group' => 'operations', 'desc' => 'عند تفعيله، لن يتمكن العملاء من إرسال طلبات تفصيل جديدة مع استمرار متابعة الطلبات الجارية'],

    // Appointments & Fittings
    'fitting_duration_minutes' => ['value' => '30', 'label' => 'مدة جلسة التجربة القياسية', 'type' => 'select', 'options' => ['20' => '20 دقيقة', '30' => '30 دقيقة', '45' => '45 دقيقة', '60' => '60 دقيقة'], 'group' => 'appointments', 'desc' => 'الفترة المخصصة لكل عميلة داخل غرفة القياس والمعاينة بالخياط'],
    'buffer_between_slots' => ['value' => '15', 'label' => 'الفاصل الزمني بين المواعيد', 'type' => 'select', 'options' => ['0' => 'بدون فاصل', '10' => '10 دقائق', '15' => '15 دقيقة', '30' => '30 دقيقة'], 'group' => 'appointments', 'desc' => 'مهلة راحة وتعقيم بين الجلسات المتعاقبة'],
    'auto_confirm_appointments' => ['value' => '1', 'label' => 'تأكيد مواعيد التجربة تلقائياً عند الحجز', 'type' => 'boolean', 'group' => 'appointments', 'desc' => 'اعتماد الموعد المحجوز فوراً طالما الفترة الزمنية متاحة في الجدول'],
    'home_visit_service' => ['value' => '0', 'label' => 'توفير خدمة الزيارة المنزلية لأخذ القياسات', 'type' => 'boolean', 'group' => 'appointments', 'desc' => 'إمكانية إرسال خياطة متخصصة لمنزل العميلة لأخذ المقاسات الدقيقة'],

    // Notifications
    'notify_new_orders' => ['value' => '1', 'label' => 'تنبيه فوري عند تقديم عميلة لطلب تفصيل جديد', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'إشعار باللوحة وعند تسجيل الدخول بوجود طلب بانتظار المراجعة والقبول'],
    'notify_approval' => ['value' => '1', 'label' => 'تنبيه عند اعتماد العميلة للمقاسات والتسعير', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'إشعار فوري بأن العميلة اعتمدت التكلفة والبدء في قص القماش'],
    'notify_fabric_arrival' => ['value' => '1', 'label' => 'تنبيه عند جاهزية أو وصول قماش الطلب من المتجر', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'تأكيد استلام خامة القماش لبدء مرحلة التفصيل الفعلي'],
    'notify_fitting_reminder' => ['value' => '1', 'label' => 'تذكير بمواعيد التجربة المجدولة قبل 24 ساعة', 'type' => 'boolean', 'group' => 'notifications', 'desc' => 'قائمة يومية بمواعيد التجربة المقررة لليوم التالي']
];

// Handle Settings Update (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submitted = $_POST['tailor_settings'] ?? [];

    if (!empty($submitted) && is_array($submitted)) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("
                INSERT INTO tailor_settings (tailor_id, setting_key, setting_value, updated_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($defaultTailorSettings as $key => $conf) {
                $val = isset($submitted[$key]) ? trim((string)$submitted[$key]) : ($conf['type'] === 'boolean' ? '0' : $conf['value']);
                $stmt->execute([$tailorId, $key, $val]);
            }

            $db->commit();
            $_SESSION['flash_success'] = 'تم حفظ وتحديث إعدادات الخياط التشغيلية بنجاح.';
            header("Location: settings.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[Tailor Settings Error] " . $e->getMessage());
            $_SESSION['flash_error'] = 'حدث خطأ أثناء حفظ الإعدادات: ' . $e->getMessage();
        }
    }
}

// Fetch saved tailor settings from DB
$savedSettingsStmt = $db->prepare("SELECT setting_key, setting_value FROM tailor_settings WHERE tailor_id = ?");
$savedSettingsStmt->execute([$tailorId]);
$savedKeyValues = $savedSettingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Merge with defaults
$currentSettings = $defaultTailorSettings;
foreach ($currentSettings as $k => &$conf) {
    if (isset($savedKeyValues[$k])) {
        $conf['value'] = $savedKeyValues[$k];
    }
}
unset($conf);

$activeMenu = 'settings';
$pageTitle = 'إعدادات الخياط التشغيلية';
$pageSubtitle = 'ضبط الطاقة الاستيعابية، فترات المواعيد، تنبيهات الطلبات، وتفضيلات العمل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الملف المهني والحساب', 'url' => 'profile.php'],
    ['title' => 'إعدادات الخياط', 'url' => '']
];

$pageActions = '
    <button type="submit" form="tailorSettingsForm" class="btn-icon-only btn-success" title="حفظ الإعدادات"><i class="fas fa-save"></i></button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل إعدادات المشغل؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." title="تراجع"><i class="fas fa-arrow-rotate-left"></i></button>
    <a href="schedule-settings.php" class="btn-icon-only" title="إعداد أوقات الاستقبال"><i class="fas fa-clock"></i></a>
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
    
    <!-- Main Column: Operational Settings Form -->
    <div class="two-col-main">
        <form method="POST" action="settings.php" id="tailorSettingsForm">
            
            <!-- 1. Capacity & Operations Panel -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-scissors" style="color: var(--color-primary);"></i>
                        <span>الطاقة الاستيعابية ومعايير التنفيذ</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf): 
                            if ($conf['group'] !== 'operations') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="tailor_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'number'): ?>
                                    <div style="position: relative;">
                                        <input type="number" min="1" max="100" name="tailor_settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($conf['value']) ?>" style="padding-left: 2.5rem;">
                                        <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-weight: 600; color: #64748B; font-size: 0.78rem;"><?= htmlspecialchars($conf['unit'] ?? '') ?></span>
                                    </div>
                                <?php endif; ?>

                                <span style="font-size: 0.73rem; color: #64748B; line-height: 1.4;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 2. Appointments & Fitting Sessions Panel -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-calendar-check" style="color: #0284C7;"></i>
                        <span>سياسات المواعيد وجلسات التجربة</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf): 
                            if ($conf['group'] !== 'appointments') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="tailor_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'select'): ?>
                                    <select name="tailor_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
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

            <!-- 3. Notifications & Communication Preferences -->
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

                                <select name="tailor_settings[<?= htmlspecialchars($k) ?>]" class="form-control">
                                    <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / إرسال تنبيه</option>
                                    <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / عدم الإرسال</option>
                                </select>

                                <span style="font-size: 0.73rem; color: #64748B; line-height: 1.4;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem; margin-bottom: 2rem;">
                <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل إعدادات المشغل؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="width: auto; padding: 0.65rem 1.25rem; font-weight: 700; font-size: 0.85rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;" title="تراجع عن التعديل">
                    <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i>
                    <span>تراجع وإلغاء</span>
                </button>
                <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.65rem 1.75rem; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ وتطبيق إعدادات الخياط</span>
                </button>
            </div>

        </form>
    </div>

    <!-- Side Column: Status & Direct Actions -->
    <div class="two-col-side">
        
        <!-- Save Action Box -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-sliders" style="color: var(--color-primary);"></i>
                    <span>تطبيق الإعدادات</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 0.85rem; display: flex; flex-direction: column; gap: 0.65rem;">
                <p style="margin: 0; font-size: 0.78rem; color: #64748B; line-height: 1.5;">
                    تسري الإعدادات فور حفظها وتنعكس على أوقات المواعيد المتاحة للعميلات عند حجز التجربة.
                </p>
                <button type="button" onclick="document.getElementById('tailorSettingsForm').submit();" class="btn-icon-only btn-primary" style="width: 100%; padding: 0.6rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ التعديلات الآن</span>
                </button>
                <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل إعدادات المشغل؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="width: 100%; padding: 0.55rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;" title="تراجع عن التعديل">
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
                    <span>روابط ومساعدات ذات صلة</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 0.65rem; display: flex; flex-direction: column; gap: 0.35rem;">
                <a href="schedule-settings.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-calendar-plus" style="color: var(--color-primary); width: 16px;"></i>
                    <span>توليد وتحديث فترات المواعيد</span>
                </a>
                <a href="appointments.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-calendar-check" style="color: #059669; width: 16px;"></i>
                    <span>جدول التجربة والمواعيد</span>
                </a>
                <a href="profile.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-store" style="color: #D97706; width: 16px;"></i>
                    <span>الملف المهني للخياط</span>
                </a>
            </div>
        </div>

        <!-- Operating State Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: #10B981;"></i>
                    <span>حالة الخياط الحالية</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.76rem; color: #475569; display: flex; flex-direction: column; gap: 0.45rem; padding: 0.85rem;">
                <div style="display: flex; justify-content: space-between;">
                    <span>وضع العمل:</span>
                    <strong style="color: <?= ($currentSettings['vacation_mode']['value'] ?? '0') == '1' ? '#DC2626' : '#059669' ?>;">
                        <?= ($currentSettings['vacation_mode']['value'] ?? '0') == '1' ? 'إجازة مؤقتة (مغلق للطلبات)' : 'نشط ويستقبل طلبات' ?>
                    </strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>مدة التجربة:</span>
                    <strong style="color: #1E293B;"><?= htmlspecialchars($currentSettings['fitting_duration_minutes']['value'] ?? '30') ?> دقيقة</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>الطاقة القصوى:</span>
                    <strong style="color: #6B21A8;"><?= htmlspecialchars($currentSettings['max_active_orders']['value'] ?? '10') ?> طلبات متزامنة</strong>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

