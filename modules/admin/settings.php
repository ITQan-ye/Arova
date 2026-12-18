<?php
/**
 * AROVA — Master Admin: Platform Configurations & Operational System Settings
 * Comprehensive controls for all system workflows, business rules, commissions, and policies.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Group labels, descriptions, and icons mapping
$groupMeta = [
    'hero' => [
        'title' => 'البانر وصور الواجهة',
        'desc' => 'تخصيص نصوص وصور الهيرو (الشرائح الثلاث)، وصور صفحات تسجيل الدخول وإنشاء الحساب',
        'icon' => 'fas fa-panorama',
        'color' => '#612147'
    ],
    'general' => [
        'title' => 'الهوية العامة',
        'desc' => 'المعلومات الأساسية، الشعار اللفظي، وبيانات التواصل',
        'icon' => 'fas fa-globe',
        'color' => '#612147'
    ],
    'financial' => [
        'title' => 'العملات',
        'desc' => 'التحكم بالعملة الرسمية، نسب عمولة الخياطين ومتاجر الأقمشة، والحدود الدنيا',
        'icon' => 'fas fa-sack-dollar',
        'color' => '#612147'
    ],
    'tailoring' => [
        'title' => 'سياسات التفصيل',
        'desc' => 'ضوابط طلبات التفصيل، الأقمشة الخارجية، وطلبات التعديل بعد التجربة',
        'icon' => 'fas fa-scissors',
        'color' => '#612147'
    ],
    'appointments' => [
        'title' => 'سياسات المواعيد',
        'desc' => 'أوقات الجلسات الافتراضية، الآفاق الزمنية للحجز، وخدمة القياس المنزلي',
        'icon' => 'fas fa-calendar-check',
        'color' => '#612147'
    ],
    'security' => [
        'title' => 'الأمان والحسابات',
        'desc' => 'التفعيل التلقائي، سياسات كلمات المرور الافتراضية، ومحاولات القفل',
        'icon' => 'fas fa-shield-halved',
        'color' => '#612147'
    ],
    'support' => [
        'title' => 'خدمة العملاء',
        'desc' => 'اتفاقية مستوى الخدمة (SLA)، مهل الشكاوى بعد التسليم، والإغلاق التلقائي',
        'icon' => 'fas fa-gavel',
        'color' => '#9333EA'
    ]
];

// Determine Active Tab
$requestedTab = trim((string)($_GET['tab'] ?? ''));
$currentTab = array_key_exists($requestedTab, $groupMeta) ? $requestedTab : 'hero';

// Handle Settings Update (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submitted = $_POST['settings'] ?? [];
    $activeTab = trim((string)($_POST['active_tab'] ?? 'hero'));
    if (!array_key_exists($activeTab, $groupMeta)) {
        $activeTab = 'hero';
    }

    if (!empty($submitted) && is_array($submitted)) {
        try {
            $db->beginTransaction();

            // Handle Hero & Auth Image Uploads with strict MIME & image validation
            $uploadMap = [
                'hero_image'          => 'hero_image_file',
                'hero_slide2_image'   => 'hero_slide2_image_file',
                'hero_slide3_image'   => 'hero_slide3_image_file',
                'auth_login_image'    => 'auth_login_image_file',
                'auth_register_image' => 'auth_register_image_file'
            ];
            foreach ($uploadMap as $settingKey => $fileKey) {
                if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $upRes = uploadValidatedImage($_FILES[$fileKey], 'hero', $settingKey, 5, true);
                    if (!$upRes['success']) {
                        throw new Exception($upRes['error']);
                    }
                    $submitted[$settingKey] = $upRes['filename'];
                }
            }

            $upd = $db->prepare("
                INSERT INTO system_settings (setting_key, setting_value, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($submitted as $key => $val) {
                $upd->execute([trim((string)$key), trim((string)$val)]);
            }

            logAdminActivity($db, $adminId, 'update_settings', "تحديث وتطبيق إعدادات المنصة والهيرو والعملة");
            $db->commit();

            $_SESSION['flash_success'] = 'تم حفظ وتطبيق كافة إعدادات المنصة بنجاح.';
            header("Location: settings.php?tab=" . urlencode($activeTab));
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[AROVA Settings Error] " . $e->getMessage());
            $_SESSION['flash_error'] = 'حدث خطأ أثناء حفظ الإعدادات: ' . $e->getMessage();
        }
    }
}

// Fetch all settings from DB
$settingsRows = $db->query("SELECT * FROM system_settings ORDER BY setting_group ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

$grouped = [];
foreach ($settingsRows as $s) {
    $grp = $s['setting_group'] ?: 'general';
    $grouped[$grp][] = $s;
}

// Ensure all meta groups exist in array even if empty
foreach ($groupMeta as $k => $meta) {
    if (!isset($grouped[$k])) {
        $grouped[$k] = [];
    }
}

$activeMenu = 'settings';
$pageTitle = 'إعدادات المنصة والسياسات العامة';
$pageSubtitle = 'التحكم الشامل بكافة المعايير التشغيلية، السياسات المالية، عمولات الخياطين، وضوابط الأمان';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'النظام والأمان', 'url' => ''],
    ['title' => 'إعدادات المنصة', 'url' => '']
];

$pageActions = '
    <button type="button" id="btnHeaderSave" class="btn-icon-only btn-success" style="background-color: #059669; color: #FFFFFF;" title="حفظ وتطبيق الإعدادات"><i class="fas fa-save"></i></button>
    <button type="button" id="btnHeaderDiscard" class="btn-icon-only" style="color: #D97706;" title="تراجع عن التعديل"><i class="fas fa-arrow-rotate-left"></i></button>
    <a href="settings.php" class="btn-icon-only" title="تحديث الصفحة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Clean Tabs Navigation Header -->
<div class="settings-tabs-container" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; padding: 0.5rem 0.75rem 0; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
    <div class="settings-tabs-nav" style="display: flex; gap: 0.4rem; overflow-x: auto; scrollbar-width: thin; padding-bottom: 0.5rem;">
        <?php foreach ($groupMeta as $grpKey => $meta): 
            $itemsCount = count($grouped[$grpKey] ?? []);
            $isActive = ($currentTab === $grpKey);
        ?>
            <button type="button" 
                    class="settings-tab-btn <?= $isActive ? 'active' : '' ?>" 
                    data-tab="<?= $grpKey ?>"
                    onclick="switchSettingsTab('<?= $grpKey ?>')"
                    style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1rem; border-radius: 6px; border: 1px solid <?= $isActive ? '#E2E8F0' : 'transparent' ?>; background: <?= $isActive ? '#F8FAFC' : 'transparent' ?>; color: <?= $isActive ? '#612147' : '#64748B' ?>; font-weight: <?= $isActive ? '700' : '600' ?>; font-size: 0.84rem; cursor: pointer; white-space: nowrap; transition: all 0.15s ease; border-bottom: 2px solid <?= $isActive ? '#612147' : 'transparent' ?>;">
                <i class="<?= $meta['icon'] ?>" style="color: <?= $meta['color'] ?>; font-size: 0.95rem;"></i>
                <span><?= htmlspecialchars($meta['title']) ?></span>
                <span class="tab-count-badge" style="background: <?= $isActive ? '#F3E8FF' : '#F1F5F9' ?>; color: <?= $isActive ? '#612147' : '#94A3B8' ?>; font-size: 0.7rem; padding: 1px 6px; border-radius: 10px; font-weight: 700;">
                    <?= $itemsCount ?>
                </span>
            </button>
        <?php endforeach; ?>
    </div>
</div>

<form method="POST" action="settings.php" id="settingsForm" enctype="multipart/form-data"> <?= getCsrfField() ?>
    <input type="hidden" name="active_tab" id="activeTabInput" value="<?= htmlspecialchars($currentTab) ?>">

    <?php foreach ($groupMeta as $grpKey => $meta): 
        $items = $grouped[$grpKey] ?? [];
        $isActive = ($currentTab === $grpKey);
    ?>
        <div class="settings-tab-pane <?= $isActive ? 'active' : '' ?>" id="pane-<?= $grpKey ?>" style="display: <?= $isActive ? 'block' : 'none' ?>;">
            
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header" style="background: #FAFAFA; display: flex; justify-content: space-between; align-items: center; padding: 0.9rem 1.25rem;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <div style="width: 36px; height: 36px; border-radius: 8px; background: #FFF; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            <i class="<?= $meta['icon'] ?>" style="color: <?= $meta['color'] ?>; font-size: 1.05rem;"></i>
                        </div>
                        <div>
                            <h3 class="detail-panel-title" style="margin: 0; font-size: 1rem; font-weight: 800; color: #0F172A;">
                                <?= htmlspecialchars($meta['title']) ?>
                            </h3>
                            <div style="font-size: 0.76rem; color: #64748B; margin-top: 2px;">
                                <?= htmlspecialchars($meta['desc']) ?>
                            </div>
                        </div>
                    </div>
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748B; background: #F1F5F9; padding: 4px 10px; border-radius: 12px;">
                        <?= count($items) ?> معايير
                    </span>
                </div>

                <div class="detail-panel-body" style="padding: 1.25rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem;">
                        <?php foreach ($items as $item): 
                            $k = $item['setting_key'];
                            $val = $item['setting_value'];
                            $desc = $item['description'] ?: $k;
                            $isBoolean = in_array($k, [
                                'maintenance_mode', 'allow_external_fabric', 'customer_auto_active', 
                                'force_change_default_password', 'allow_home_measurements'
                            ]);
                            $imageKeys = ['hero_image', 'hero_slide2_image', 'hero_slide3_image', 'auth_login_image', 'auth_register_image'];
                            $imageDefaultMap = [
                                'hero_image'          => 'hero_fashion.png',
                                'hero_slide2_image'   => 'hero_fashion2.png',
                                'hero_slide3_image'   => 'img/f3.png',
                                'auth_login_image'    => 'img/fashion2.png',
                                'auth_register_image' => 'img/f3.png'
                            ];
                            $isFullWidth = str_contains($k, 'description') || str_contains($k, 'title') || in_array($k, $imageKeys, true);
                        ?>
                            <div style="display: flex; flex-direction: column; justify-content: space-between; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1rem; transition: border-color 0.2s ease, box-shadow 0.2s ease; <?= $isFullWidth ? 'grid-column: 1 / -1;' : '' ?>">
                                <div>
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <label class="form-label" style="font-weight: 700; color: #1E293B; margin-bottom: 0; font-size: 0.86rem; line-height: 1.4;">
                                            <?= htmlspecialchars($desc) ?>
                                        </label>
                                    </div>

                                    <?php if ($isBoolean): ?>
                                        <select name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" style="font-size: 0.85rem;">
                                            <option value="1" <?= $val == '1' ? 'selected' : '' ?>>مفعّل / متاح (نعم)</option>
                                            <option value="0" <?= $val == '0' ? 'selected' : '' ?>>معطل / غير متاح (لا)</option>
                                        </select>
                                    <?php elseif ($k === 'default_currency'): ?>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <select onchange="if(this.value!=='custom') document.getElementById('currencyInput').value=this.value;" class="form-control" style="width: 150px; font-size: 0.85rem;">
                                                <option value="ر.ي" <?= $val === 'ر.ي' ? 'selected' : '' ?>>ر.ي (ريال يمني)</option>
                                                <option value="ر.س" <?= $val === 'ر.س' ? 'selected' : '' ?>>ر.س (ريال سعودي)</option>
                                                <option value="د.إ" <?= $val === 'د.إ' ? 'selected' : '' ?>>د.إ (درهم إماراتي)</option>
                                                <option value="د.ك" <?= $val === 'د.ك' ? 'selected' : '' ?>>د.ك (دينار كويتي)</option>
                                                <option value="د.ب" <?= $val === 'د.ب' ? 'selected' : '' ?>>د.ب (دينار بحريني)</option>
                                                <option value="ر.ع" <?= $val === 'ر.ع' ? 'selected' : '' ?>>ر.ع (ريال عماني)</option>
                                                <option value="ر.ق" <?= $val === 'ر.ق' ? 'selected' : '' ?>>ر.ق (ريال قطري)</option>
                                                <option value="ج.م" <?= $val === 'ج.م' ? 'selected' : '' ?>>ج.م (جنيه مصري)</option>
                                                <option value="$" <?= $val === '$' ? 'selected' : '' ?>>$ (دولار أمريكي)</option>
                                                <option value="€" <?= $val === '€' ? 'selected' : '' ?>>€ (يورو)</option>
                                                <option value="custom">مخصص...</option>
                                            </select>
                                            <input type="text" id="currencyInput" name="settings[default_currency]" class="form-control" value="<?= htmlspecialchars($val) ?>" placeholder="رمز العملة" style="font-size: 0.85rem;">
                                        </div>
                                    <?php elseif ($k === 'currency_position'): ?>
                                        <select name="settings[currency_position]" class="form-control" style="font-size: 0.85rem;">
                                            <option value="after" <?= $val === 'after' ? 'selected' : '' ?>>بعد الرقم (مثال: 5,000 <?= htmlspecialchars(appCurrency()) ?>)</option>
                                            <option value="before" <?= $val === 'before' ? 'selected' : '' ?>>قبل الرقم (مثال: <?= htmlspecialchars(appCurrency()) ?> 5,000)</option>
                                        </select>
                                    <?php elseif (in_array($k, $imageKeys, true)): 
                                        $defImgVal = $imageDefaultMap[$k] ?? 'img/fashion.png';
                                        $defPreviewUrl = heroImageUrl($defImgVal);
                                    ?>
                                        <div style="display: flex; gap: 1rem; align-items: center; background: #fff; border: 1px solid #CBD5E1; border-radius: 8px; padding: 0.75rem; flex-wrap: wrap;">
                                            <div style="width: 80px; height: 80px; border-radius: 6px; overflow: hidden; background: #F8FAFC; border: 1px solid #E2E8F0; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                                                <img id="preview_<?= $k ?>" src="<?= heroImageUrl($val) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                            </div>
                                            <div style="flex: 1; min-width: 240px;">
                                                <label style="font-size: 0.78rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.25rem;">رفع صورة جديدة (PNG / JPG / WebP — يُفضل مفرغة للبانر):</label>
                                                <input type="file" name="<?= $k ?>_file" id="file_<?= $k ?>" accept="image/png,image/jpeg,image/webp" class="form-control" style="font-size: 0.8rem; padding: 0.35rem 0.5rem; margin-bottom: 0.45rem;" onchange="previewHeroFile(this, 'preview_<?= $k ?>')">
                                                <div style="display: flex; gap: 0.45rem; align-items: center;">
                                                    <input type="text" name="settings[<?= htmlspecialchars($k) ?>]" id="val_<?= $k ?>" value="<?= htmlspecialchars($val) ?>" class="form-control" style="font-size: 0.76rem; font-family: monospace; padding: 0.28rem 0.5rem;" placeholder="اسم الملف أو رابط الصورة">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" style="white-space: nowrap; font-size: 0.74rem; padding: 0.3rem 0.6rem;" onclick="resetVisualImage('<?= $k ?>', '<?= htmlspecialchars($defImgVal, ENT_QUOTES) ?>', '<?= htmlspecialchars($defPreviewUrl, ENT_QUOTES) ?>')" title="استعادة الصورة الافتراضية">
                                                        <i class="fas fa-rotate-left"></i> افتراضي
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php elseif (str_contains($k, 'description')): ?>
                                        <textarea name="settings[<?= htmlspecialchars($k) ?>]" rows="3" class="form-control" style="font-family: inherit; font-size: 0.84rem; line-height: 1.6;"><?= htmlspecialchars($val) ?></textarea>
                                    <?php elseif (str_contains($k, 'title')): ?>
                                        <input type="text" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="font-weight: 700; font-size: 0.88rem;">
                                    <?php elseif (str_contains($k, 'percentage') || str_contains($k, 'rate')): ?>
                                        <div style="position: relative;">
                                            <input type="number" step="0.1" min="0" max="100" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="padding-left: 2rem; font-size: 0.85rem;">
                                            <span style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); font-weight: 700; color: #64748B; font-size: 0.85rem;">%</span>
                                        </div>
                                    <?php elseif (str_contains($k, 'price') || str_contains($k, 'amount')): ?>
                                        <div style="position: relative;">
                                            <input type="number" step="100" min="0" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="padding-left: 2.8rem; font-size: 0.85rem;">
                                            <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-weight: 700; color: #64748B; font-size: 0.78rem;"><?= htmlspecialchars(appCurrency()) ?></span>
                                        </div>
                                    <?php elseif (str_contains($k, 'days')): ?>
                                        <div style="position: relative;">
                                            <input type="number" step="1" min="1" max="365" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="padding-left: 2.5rem; font-size: 0.85rem;">
                                            <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-weight: 600; color: #64748B; font-size: 0.78rem;">أيام</span>
                                        </div>
                                    <?php elseif (str_contains($k, 'minutes')): ?>
                                        <div style="position: relative;">
                                            <input type="number" step="1" min="5" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="padding-left: 3rem; font-size: 0.85rem;">
                                            <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-weight: 600; color: #64748B; font-size: 0.78rem;">دقائق</span>
                                        </div>
                                    <?php elseif (str_contains($k, 'hours')): ?>
                                        <div style="position: relative;">
                                            <input type="number" step="1" min="1" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="padding-left: 3rem; font-size: 0.85rem;">
                                            <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-weight: 600; color: #64748B; font-size: 0.78rem;">ساعات</span>
                                        </div>
                                    <?php elseif (str_contains($k, 'email')): ?>
                                        <input type="email" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" dir="ltr" style="text-align: right; font-size: 0.85rem;">
                                    <?php elseif (str_contains($k, 'phone')): ?>
                                        <input type="tel" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" dir="ltr" style="text-align: right; font-size: 0.85rem;">
                                    <?php else: ?>
                                        <input type="text" name="settings[<?= htmlspecialchars($k) ?>]" class="form-control" value="<?= htmlspecialchars($val) ?>" style="font-size: 0.85rem;">
                                    <?php endif; ?>
                                </div>

                                <div style="font-size: 0.68rem; font-family: monospace; color: #94A3B8; margin-top: 0.5rem; border-top: 1px dashed #E2E8F0; padding-top: 0.35rem;">
                                    معرّف المعيار: <code><?= htmlspecialchars($k) ?></code>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Footer Action Buttons inside Panel -->
                <div style="padding: 1rem 1.25rem; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem;">
                    <button type="button" class="btn btn-outline-secondary" onclick="confirmDiscardSettings()" style="background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569; padding: 0.6rem 1.25rem; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.45rem; border-radius: 6px; cursor: pointer;">
                        <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i>
                        <span>تراجع وإلغاء</span>
                    </button>
                    <button type="submit" class="btn btn-primary" style="background: #612147; border-color: #612147; color: #FFFFFF; padding: 0.6rem 1.5rem; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.45rem; border-radius: 6px; cursor: pointer;">
                        <i class="fas fa-check"></i>
                        <span>حفظ وتطبيق المعايير</span>
                    </button>
                </div>

            </div>

        </div>
    <?php endforeach; ?>

</form>

<script>
// Switch Active Settings Tab
function switchSettingsTab(tabKey) {
    // 1. Hide all tab panes
    document.querySelectorAll('.settings-tab-pane').forEach(function(pane) {
        pane.style.display = 'none';
        pane.classList.remove('active');
    });

    // 2. Deactivate all tab buttons
    document.querySelectorAll('.settings-tab-btn').forEach(function(btn) {
        btn.classList.remove('active');
        btn.style.background = 'transparent';
        btn.style.color = '#64748B';
        btn.style.fontWeight = '600';
        btn.style.borderColor = 'transparent';
        btn.style.borderBottomColor = 'transparent';
        const badge = btn.querySelector('.tab-count-badge');
        if (badge) {
            badge.style.background = '#F1F5F9';
            badge.style.color = '#94A3B8';
        }
    });

    // 3. Activate target pane
    const targetPane = document.getElementById('pane-' + tabKey);
    if (targetPane) {
        targetPane.style.display = 'block';
        targetPane.classList.add('active');
    }

    // 4. Activate target button
    const targetBtn = document.querySelector('.settings-tab-btn[data-tab="' + tabKey + '"]');
    if (targetBtn) {
        targetBtn.classList.add('active');
        targetBtn.style.background = '#F8FAFC';
        targetBtn.style.color = '#612147';
        targetBtn.style.fontWeight = '700';
        targetBtn.style.borderColor = '#E2E8F0';
        targetBtn.style.borderBottomColor = '#612147';
        const badge = targetBtn.querySelector('.tab-count-badge');
        if (badge) {
            badge.style.background = '#F3E8FF';
            badge.style.color = '#612147';
        }
    }

    // 5. Update hidden form input & location hash
    const input = document.getElementById('activeTabInput');
    if (input) {
        input.value = tabKey;
    }
    if (history.replaceState) {
        history.replaceState(null, null, '#tab-' + tabKey);
    }
}

// Confirm and Discard Changes
function confirmDiscardSettings() {
    if (confirm('هل أنت متأكد من رغبتك في التراجع عن تعديلات الإعدادات؟ سيتم إلغاء كافة التغييرات والعودة للقيم المحفوظة.')) {
        const form = document.getElementById('settingsForm');
        if (form) {
            form.reset();
        }
        window.location.reload();
    }
}

// Live Image Preview for Hero & Auth Visuals
function previewHeroFile(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById(previewId);
            if (previewImg) {
                previewImg.src = e.target.result;
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Reset an interface image setting back to built-in default
function resetVisualImage(key, defaultVal, defaultPreviewUrl) {
    const valInput = document.getElementById('val_' + key);
    const fileInput = document.getElementById('file_' + key);
    const previewImg = document.getElementById('preview_' + key);
    if (valInput) valInput.value = defaultVal;
    if (fileInput) fileInput.value = '';
    if (previewImg) previewImg.src = defaultPreviewUrl;
}

// Initial Hookup on DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // 1. Header Save Button click
    const btnSave = document.getElementById('btnHeaderSave');
    if (btnSave) {
        btnSave.addEventListener('click', function(e) {
            e.preventDefault();
            const form = document.getElementById('settingsForm');
            if (form) {
                form.submit();
            }
        });
    }

    // 2. Header Discard Button click
    const btnDiscard = document.getElementById('btnHeaderDiscard');
    if (btnDiscard) {
        btnDiscard.addEventListener('click', function(e) {
            e.preventDefault();
            confirmDiscardSettings();
        });
    }

    // 3. Check for URL Hash on load
    const hash = window.location.hash;
    if (hash && hash.startsWith('#tab-')) {
        const tabKey = hash.replace('#tab-', '');
        if (document.getElementById('pane-' + tabKey)) {
            switchSettingsTab(tabKey);
        }
    } else if (hash && hash.startsWith('#')) {
        const tabKey = hash.replace('#', '');
        if (document.getElementById('pane-' + tabKey)) {
            switchSettingsTab(tabKey);
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
