<?php
/**
 * AROVA — Fabric Shop Portal: Operating Settings & Preferences
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Default settings definitions for Fabric Shops
$defaultShopSettings = [
    // Operations & Supply
    'min_order_meters' => [
        'value' => '1.0', 
        'label' => 'الحد الأدنى لطلب القص (أمتار)', 
        'type' => 'number', 
        'step' => '0.5', 
        'group' => 'operations', 
        'unit' => 'متر', 
        'desc' => 'أقل طول يمكن طلبه وقصه من أي طاقة قماش معروضة'
    ],
    'lead_time_hours' => [
        'value' => '24', 
        'label' => 'المهلة القياسية لقص وتجهيز القماش', 
        'type' => 'select', 
        'options' => ['12' => '12 ساعة', '24' => '24 ساعة (يوم)', '48' => '48 ساعة (يومان)', '72' => '72 ساعة (3 أيام)'], 
        'group' => 'operations', 
        'desc' => 'المهلة الزمنية اللازمة لقص الخامة وتغليفها للتسليم للخياط أو مندوب التوصيل'
    ],
    'delivery_service' => [
        'value' => '1', 
        'label' => 'توفير خدمة توصيل الأقمشة إلى الخياطين', 
        'type' => 'boolean', 
        'group' => 'operations', 
        'desc' => 'إتاحة توصيل القماش مباشرة لعنوان الخياط المعني بالطلب'
    ],
    'vacation_mode' => [
        'value' => '0', 
        'label' => 'وضع الإجازة (إيقاف استقبال طلبات التوريد مؤقتاً)', 
        'type' => 'boolean', 
        'group' => 'operations', 
        'desc' => 'عند تفعيله، لن يتمكن الخياطون أو العملاء من طلب أقمشة جديدة لحين انتهاء الإجازة'
    ],

    // Inventory & Stock Alerts
    'low_stock_threshold' => [
        'value' => '5', 
        'label' => 'حد التنبيه للمخزون المنخفض', 
        'type' => 'number', 
        'step' => '1', 
        'group' => 'inventory', 
        'unit' => 'أمتار', 
        'desc' => 'تعتبر الخامة منخفضة المخزون ويظهر تحذير عندما يقل المتبقي عن هذا الرقم'
    ],
    'auto_hide_out_of_stock' => [
        'value' => '1', 
        'label' => 'إخفاء الأقمشة تلقائياً عند نفاد الكمية (0 متر)', 
        'type' => 'boolean', 
        'group' => 'inventory', 
        'desc' => 'تحويل حالة توفر القماش إلى غير متاح فور وصول رصيد الأمتار إلى الصفر'
    ],

    // Notifications
    'notify_new_orders' => [
        'value' => '1', 
        'label' => 'تنبيه فوري عند ورود طلب توريد جديد', 
        'type' => 'boolean', 
        'group' => 'notifications', 
        'desc' => 'إشعار باللوحة بوجود طلب قماش جديد بانتظار القص والتجهيز'
    ],
    'notify_cutting_reminder' => [
        'value' => '1', 
        'label' => 'تذكير بطلبات التوريد المعلقة لأكثر من 24 ساعة', 
        'type' => 'boolean', 
        'group' => 'notifications', 
        'desc' => 'تنبيه يومي بالطلبات التي لم يتم تأكيد قصها وتجهيزها بعد'
    ],
    'notify_low_stock' => [
        'value' => '1', 
        'label' => 'إشعار عند بلوغ أي خامة حد المخزون الحرج', 
        'type' => 'boolean', 
        'group' => 'notifications', 
        'desc' => 'تنبيه تلقائي فور وصول رصيد أي طاقة قماش إلى الحد الأدنى المحدد'
    ]
];

// Handle Settings Update (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submitted = $_POST['shop_settings'] ?? [];

    if (!empty($submitted) && is_array($submitted)) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("
                INSERT INTO fabric_shop_settings (shop_id, setting_key, setting_value, updated_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($defaultShopSettings as $key => $conf) {
                $val = isset($submitted[$key]) ? trim((string)$submitted[$key]) : ($conf['type'] === 'boolean' ? '0' : $conf['value']);
                $stmt->execute([$shopId, $key, $val]);
            }

            $db->commit();
            $_SESSION['flash_success'] = 'تم حفظ وتحديث إعدادات المتجر التشغيلية بنجاح.';
            header("Location: settings.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[Shop Settings Error] " . $e->getMessage());
            $_SESSION['flash_error'] = 'حدث خطأ أثناء حفظ الإعدادات: ' . $e->getMessage();
        }
    }
}

// Fetch saved settings from DB
$savedSettingsStmt = $db->prepare("SELECT setting_key, setting_value FROM fabric_shop_settings WHERE shop_id = ?");
$savedSettingsStmt->execute([$shopId]);
$savedKeyValues = $savedSettingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Merge with defaults
$currentSettings = $defaultShopSettings;
foreach ($currentSettings as $k => &$conf) {
    if (isset($savedKeyValues[$k])) {
        $conf['value'] = $savedKeyValues[$k];
    }
}
unset($conf);

$activeMenu = 'settings';
$pageTitle = 'إعدادات متجر الأقمشة';
$pageSubtitle = 'ضبط فترات التجهيز، حدود التوريد والمخزون، وتنبيهات الطلبات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'إعدادات المتجر', 'url' => '']
];

$pageActions = '
    <button type="submit" form="shopSettingsForm" class="btn-icon-only btn-success" title="حفظ إعدادات المتجر"><i class="fas fa-save"></i></button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريد التراجع عن التعديلات؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." title="تراجع"><i class="fas fa-arrow-rotate-left"></i></button>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Operational Settings Form -->
    <div class="two-col-main">
        <form method="POST" action="settings.php" id="shopSettingsForm"> <?= getCsrfField() ?>
            
            <!-- 1. Operations & Supply Panel -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-sliders" style="color: var(--color-primary);"></i>
                        <span>إعدادات التوريد والعمليات</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf):
                            if ($conf['group'] !== 'operations') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label for="setting_<?= htmlspecialchars($k) ?>" class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'select'): ?>
                                    <select name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control">
                                        <?php foreach ($conf['options'] as $optVal => $optLabel): ?>
                                            <option value="<?= htmlspecialchars($optVal) ?>" <?= (string)$conf['value'] === (string)$optVal ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($optLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($conf['type'] === 'number'): ?>
                                    <div style="position: relative;">
                                        <input type="number" step="<?= htmlspecialchars($conf['step'] ?? '0.5') ?>" min="0.5" max="100" name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control" value="<?= htmlspecialchars($conf['value']) ?>" style="padding-left: 3rem;">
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

            <!-- 2. Inventory & Stock Rules Panel -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-boxes-stacked" style="color: #0284C7;"></i>
                        <span>إعدادات المخزون والتنبيهات الحرجة</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf):
                            if ($conf['group'] !== 'inventory') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label for="setting_<?= htmlspecialchars($k) ?>" class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <select name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control">
                                        <option value="1" <?= $conf['value'] == '1' ? 'selected' : '' ?>>مفعّل / نعم</option>
                                        <option value="0" <?= $conf['value'] == '0' ? 'selected' : '' ?>>معطل / لا</option>
                                    </select>
                                <?php elseif ($conf['type'] === 'number'): ?>
                                    <div style="position: relative;">
                                        <input type="number" step="<?= htmlspecialchars($conf['step'] ?? '1') ?>" min="1" max="500" name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control" value="<?= htmlspecialchars($conf['value']) ?>" style="padding-left: 3rem;">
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

            <!-- 3. Notifications & Communication Preferences -->
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-bell" style="color: #D97706;"></i>
                        <span>تنبيهات النظام والتوريد</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem;">
                        <?php foreach ($currentSettings as $k => $conf):
                            if ($conf['group'] !== 'notifications') continue;
                        ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                <label for="setting_<?= htmlspecialchars($k) ?>" class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>

                                <select name="shop_settings[<?= htmlspecialchars($k) ?>]" id="setting_<?= htmlspecialchars($k) ?>" class="form-control">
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
                <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريد التراجع عن تعديل إعدادات المتجر؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="width: auto; padding: 0.65rem 1.25rem; font-weight: 700; font-size: 0.85rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;" title="تراجع عن التعديل">
                    <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i>
                    <span>تراجع وإلغاء</span>
                </button>
                <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.65rem 1.75rem; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ وتطبيق إعدادات المتجر</span>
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
                    تسري الإعدادات فور حفظها وتنعكس على طلبات التوريد وتوافر الأقمشة للخياطين والعميلات.
                </p>
                <button type="button" onclick="document.getElementById('shopSettingsForm').submit();" class="btn-icon-only btn-primary" style="width: 100%; padding: 0.6rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-check"></i>
                    <span>حفظ التعديلات الآن</span>
                </button>
                <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريد التراجع عن تعديل إعدادات المتجر؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." style="width: 100%; padding: 0.55rem 1rem; font-weight: 700; display: inline-flex; justify-content: center; align-items: center; gap: 0.5rem; background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;" title="تراجع عن التعديل">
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
                <a href="inventory.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-boxes-stacked" style="color: var(--color-primary); width: 16px;"></i>
                    <span>جرد المخزون وتحديث الأمتار</span>
                </a>
                <a href="orders.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-truck-ramp-box" style="color: #059669; width: 16px;"></i>
                    <span>طلبات التوريد الواردة</span>
                </a>
                <a href="profile.php" class="nav-item" style="padding: 0.45rem 0.65rem; font-size: 0.78rem; border-radius: 4px; color: #334155;">
                    <i class="fas fa-store" style="color: #D97706; width: 16px;"></i>
                    <span>الملف التعريفي للمتجر</span>
                </a>
            </div>
        </div>

        <!-- Operating State Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: #10B981;"></i>
                    <span>حالة المتجر الحالية</span>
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
                    <span>مهلة التجهيز:</span>
                    <strong style="color: #1E293B;"><?= htmlspecialchars($currentSettings['lead_time_hours']['value'] ?? '24') ?> ساعة</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>أقل كمية طلب:</span>
                    <strong style="color: #6B21A8;"><?= htmlspecialchars($currentSettings['min_order_meters']['value'] ?? '1.0') ?> متر</strong>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

