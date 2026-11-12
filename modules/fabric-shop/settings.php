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
    
    <!-- Right Main Column: Settings Form -->
    <div class="two-col-main">
        <form method="POST" action="" id="shopSettingsForm">
            
            <!-- Group 1: Operations -->
            <div class="detail-panel" style="margin-bottom: 1.5rem;">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-sliders" style="color: #059669;"></i>
                        <span>إعدادات التوريد والعمليات</span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    <?php foreach ($currentSettings as $key => $conf): ?>
                        <?php if ($conf['group'] !== 'operations') continue; ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid var(--color-border); gap: 1.5rem;">
                            <div style="flex: 1;">
                                <label for="setting_<?= $key ?>" style="display: block; font-weight: 700; font-size: 0.9rem; color: #1E293B; margin-bottom: 0.25rem;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>
                                <p style="margin: 0; font-size: 0.8rem; color: #64748B; line-height: 1.5;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </p>
                            </div>
                            
                            <div style="min-width: 180px; text-align: left;">
                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <label class="switch" style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                        <input type="checkbox" name="shop_settings[<?= $key ?>]" value="1" <?= $conf['value'] == '1' ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                                        <span class="slider round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #CBD5E1; transition: .3s; border-radius: 24px;"></span>
                                    </label>
                                <?php elseif ($conf['type'] === 'select'): ?>
                                    <select name="shop_settings[<?= $key ?>]" id="setting_<?= $key ?>" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;">
                                        <?php foreach ($conf['options'] as $optVal => $optLabel): ?>
                                            <option value="<?= $optVal ?>" <?= (string)$conf['value'] === (string)$optVal ? 'selected' : '' ?>><?= $optLabel ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($conf['type'] === 'number'): ?>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; justify-content: flex-end;">
                                        <input type="number" step="<?= $conf['step'] ?? '1' ?>" name="shop_settings[<?= $key ?>]" id="setting_<?= $key ?>" value="<?= htmlspecialchars($conf['value']) ?>" class="form-control" style="width: 90px; text-align: center; font-weight: 700;">
                                        <span style="font-size: 0.8rem; color: #64748B;"><?= htmlspecialchars($conf['unit'] ?? '') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Group 2: Inventory Rules -->
            <div class="detail-panel" style="margin-bottom: 1.5rem;">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-boxes-stacked" style="color: #059669;"></i>
                        <span>إعدادات المخزون والتنبيهات الحرجة</span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    <?php foreach ($currentSettings as $key => $conf): ?>
                        <?php if ($conf['group'] !== 'inventory') continue; ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid var(--color-border); gap: 1.5rem;">
                            <div style="flex: 1;">
                                <label for="setting_<?= $key ?>" style="display: block; font-weight: 700; font-size: 0.9rem; color: #1E293B; margin-bottom: 0.25rem;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>
                                <p style="margin: 0; font-size: 0.8rem; color: #64748B; line-height: 1.5;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </p>
                            </div>
                            
                            <div style="min-width: 180px; text-align: left;">
                                <?php if ($conf['type'] === 'boolean'): ?>
                                    <label class="switch" style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                        <input type="checkbox" name="shop_settings[<?= $key ?>]" value="1" <?= $conf['value'] == '1' ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                                        <span class="slider round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #CBD5E1; transition: .3s; border-radius: 24px;"></span>
                                    </label>
                                <?php elseif ($conf['type'] === 'number'): ?>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; justify-content: flex-end;">
                                        <input type="number" step="<?= $conf['step'] ?? '1' ?>" name="shop_settings[<?= $key ?>]" id="setting_<?= $key ?>" value="<?= htmlspecialchars($conf['value']) ?>" class="form-control" style="width: 90px; text-align: center; font-weight: 700;">
                                        <span style="font-size: 0.8rem; color: #64748B;"><?= htmlspecialchars($conf['unit'] ?? '') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Group 3: Notifications -->
            <div class="detail-panel" style="margin-bottom: 1.5rem;">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-bell" style="color: #059669;"></i>
                        <span>تنبيهات النظام والتوريد</span>
                    </div>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    <?php foreach ($currentSettings as $key => $conf): ?>
                        <?php if ($conf['group'] !== 'notifications') continue; ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid var(--color-border); gap: 1.5rem;">
                            <div style="flex: 1;">
                                <label for="setting_<?= $key ?>" style="display: block; font-weight: 700; font-size: 0.9rem; color: #1E293B; margin-bottom: 0.25rem;">
                                    <?= htmlspecialchars($conf['label']) ?>
                                </label>
                                <p style="margin: 0; font-size: 0.8rem; color: #64748B; line-height: 1.5;">
                                    <?= htmlspecialchars($conf['desc']) ?>
                                </p>
                            </div>
                            
                            <div style="min-width: 180px; text-align: left;">
                                <label class="switch" style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                    <input type="checkbox" name="shop_settings[<?= $key ?>]" value="1" <?= $conf['value'] == '1' ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                                    <span class="slider round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #CBD5E1; transition: .3s; border-radius: 24px;"></span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Bottom Action Buttons -->
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; padding: 1.25rem 0;">
                <button type="button" class="btn btn-secondary btn-discard" data-discard="true">
                    <i class="fas fa-arrow-rotate-left"></i> إلغاء التغييرات
                </button>
                <button type="submit" class="btn btn-success" style="background-color: #059669; border-color: #059669; color: #FFF;">
                    <i class="fas fa-save"></i> حفظ وتطبيق الإعدادات
                </button>
            </div>

        </form>
    </div>

    <!-- Left Side Column: Help & Information -->
    <div class="two-col-side">
        <div class="detail-panel" style="margin-bottom: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: #059669;"></i>
                    <span>إرشادات التوريد</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem; font-size: 0.85rem; color: #475569; line-height: 1.6;">
                <p>تساعدك هذه الإعدادات في تنظيم استلام طلبات قص الأقمشة والتنسيق مع الخياطين ومندوبي التوصيل بسلاسة وبما يلائم طاقتك التشغيلية.</p>
                <div style="background-color: #F8FAFC; border-radius: 6px; padding: 0.75rem; margin-top: 0.75rem; border: 1px solid var(--color-border);">
                    <strong style="color: #1E293B; display: block; margin-bottom: 0.25rem;"><i class="fas fa-triangle-exclamation" style="color: #D97706;"></i> وضع الإجازة:</strong>
                    عند تفعيله، لن تظهر أقمشتك كخيارات متاحة للاختيار عند تقديم طلبات تفصيل جديدة لحين إلغائه.
                </div>
            </div>
        </div>
    </div>

</div>

<style>
/* iOS-style toggle switch */
.switch input:checked + .slider {
    background-color: #059669 !important;
}
.switch input:focus + .slider {
    box-shadow: 0 0 1px #059669;
}
.switch input:checked + .slider:before {
    transform: translateX(20px);
}
.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}
</style>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

