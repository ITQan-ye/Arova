<?php
/**
 * AROVA — Customer Portal: Add/Edit Measurements Profile with Visual Anatomical Diagrams & Custom Fields
 * Use Case: UC-1.8
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$profileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$profile = null;
$customFieldsLoaded = [];

if ($profileId > 0) {
    $stmt = $db->prepare("SELECT * FROM measurements WHERE id = ? AND customer_id = ?");
    $stmt->execute([$profileId, $customerId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        $_SESSION['flash_error'] = 'الملف المطلوب غير موجود أو تم حذفه.';
        header("Location: measurements.php");
        exit;
    }

    if (!empty($profile['custom_fields'])) {
        $customFieldsLoaded = json_decode($profile['custom_fields'], true) ?: [];
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $chest = !empty($_POST['chest']) ? (float)$_POST['chest'] : null;
    $waist = !empty($_POST['waist']) ? (float)$_POST['waist'] : null;
    $hips = !empty($_POST['hips']) ? (float)$_POST['hips'] : null;
    $shoulder = !empty($_POST['shoulder_width']) ? (float)$_POST['shoulder_width'] : null;
    $sleeve = !empty($_POST['sleeve_length']) ? (float)$_POST['sleeve_length'] : null;
    $dressLength = !empty($_POST['dress_length']) ? (float)$_POST['dress_length'] : null;
    $notes = trim($_POST['notes'] ?? '');

    // Parse custom fields
    $customNames = $_POST['custom_meas_name'] ?? [];
    $customValues = $_POST['custom_meas_value'] ?? [];
    $customIcons = $_POST['custom_meas_icon'] ?? [];
    $customFields = [];
    if (is_array($customNames)) {
        for ($i = 0; $i < count($customNames); $i++) {
            $cName = trim($customNames[$i] ?? '');
            $cVal = (float)($customValues[$i] ?? 0);
            $cIcon = trim($customIcons[$i] ?? 'general');
            if (!empty($cName) && $cVal > 0) {
                $customFields[] = [
                    'name' => $cName,
                    'value' => $cVal,
                    'icon' => $cIcon
                ];
            }
        }
    }
    $customFieldsJson = !empty($customFields) ? json_encode($customFields, JSON_UNESCAPED_UNICODE) : null;

    if (empty($title)) {
        $errors[] = 'اسم ملف القياسات مطلوب (مثال: قياس فستان سهرة، قياس عباية...).';
    }

    if (empty($errors)) {
        try {
            if ($profileId > 0) {
                // Update
                $upd = $db->prepare("
                    UPDATE measurements
                    SET title = ?, chest = ?, waist = ?, hips = ?, shoulder_width = ?, sleeve_length = ?, dress_length = ?, notes = ?, custom_fields = ?, updated_at = NOW()
                    WHERE id = ? AND customer_id = ?
                ");
                $upd->execute([$title, $chest, $waist, $hips, $shoulder, $sleeve, $dressLength, $notes, $customFieldsJson, $profileId, $customerId]);
                $_SESSION['flash_success'] = 'تم تحديث ملف المقاسات والرسوم التوضيحية بنجاح.';
            } else {
                // Insert
                $ins = $db->prepare("
                    INSERT INTO measurements (customer_id, title, chest, waist, hips, shoulder_width, sleeve_length, dress_length, notes, custom_fields, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $ins->execute([$customerId, $title, $chest, $waist, $hips, $shoulder, $sleeve, $dressLength, $notes, $customFieldsJson]);
                $_SESSION['flash_success'] = 'تمت إضافة ملف المقاسات الجديد بنجاح.';
            }

            header("Location: measurements.php");
            exit;

        } catch (Exception $e) {
            $errors[] = 'حدث خطأ: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'measurements';
$pageTitle = $profileId ? 'تعديل ملف المقاسات' : 'إضافة ملف مقاسات جديد';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'مقاساتي', 'url' => 'measurements.php'],
    ['title' => $pageTitle, 'url' => '']
];

$pageActions = '
    <button type="submit" form="editMeasurementsForm" class="btn-icon-only btn-primary" title="حفظ ملف المقاسات">
        <i class="fas fa-save"></i>
    </button>
    <a href="measurements.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع">
        <i class="fas fa-arrow-rotate-left"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<style>
.meas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 1rem;
    margin-bottom: 1.25rem;
}

.meas-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 0.85rem;
    display: flex;
    flex-direction: column;
    position: relative;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.meas-card:focus-within,
.meas-card:hover {
    border-color: #CBD5E1;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}

.meas-card-top {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.65rem;
}

.meas-diagram-box {
    width: 44px;
    height: 44px;
    border-radius: 6px;
    background: #FFF1F2;
    border: 1px solid #FBCFE8;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.meas-diagram-svg {
    width: 32px;
    height: 32px;
}

.meas-card-info {
    flex: 1;
    min-width: 0;
}

.meas-card-title {
    font-size: 0.84rem;
    font-weight: 700;
    color: #1E293B;
    margin: 0 0 2px 0;
}

.meas-card-hint {
    font-size: 0.7rem;
    color: #64748B;
    line-height: 1.3;
}

.meas-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.meas-input-wrap .form-control {
    padding-left: 2.2rem;
    font-size: 0.95rem;
    font-weight: 700;
    color: #1E293B;
}

.meas-unit-tag {
    position: absolute;
    left: 0.65rem;
    font-size: 0.75rem;
    font-weight: 700;
    color: #94A3B8;
    pointer-events: none;
}

.btn-remove-custom {
    position: absolute;
    top: 6px;
    left: 6px;
    background: transparent;
    border: none;
    color: #94A3B8;
    cursor: pointer;
    font-size: 0.78rem;
    padding: 3px 6px;
    border-radius: 4px;
}

.btn-remove-custom:hover {
    color: #DC2626;
    background: #FEE2E2;
}

.quick-template-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.65rem;
    border-radius: 20px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    font-size: 0.76rem;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s;
    user-select: none;
}

.quick-template-chip:hover {
    background: #FDF2F8;
    border-color: #F472B6;
    color: #BE185D;
}
</style>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1rem;">
        <ul style="margin: 0; padding-right: 1.25rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- 2-Column Split Layout for Measurements -->
<div class="two-col-layout">

    <!-- Right Column: Measurement Fields -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: var(--color-primary);"></i>
                    <span>بيانات أبعاد ومقاسات الجسم مع الرسوم التوضيحية (cm)</span>
                </div>
            </div>

            <div class="detail-panel-body" style="padding: 1.25rem;">
                <form method="POST" action="" id="editMeasurementsForm"> <?= getCsrfField() ?>
                    
                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.85rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                            اسم الملف / المسمى <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? $profile['title'] ?? '') ?>" placeholder="مثال: قياس فستان سهرة، قياس عباية، مقاسات عامة..." class="form-control" style="width: 100%;">
                    </div>

                    <!-- Visual Grid of Anatomical Measurements -->
                    <div class="meas-grid">
                        
                        <!-- 1. Chest -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M16 16 C18 36, 46 36, 48 16 C40 10, 24 10, 16 16 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="12" y1="26" x2="52" y2="26" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="32" cy="26" r="3" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">محيط الصدر</h5>
                                    <span class="meas-card-hint">أبرز نقطة حول الصدر أفقياً</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="chest" value="<?= htmlspecialchars($_POST['chest'] ?? $profile['chest'] ?? '') ?>" placeholder="مثال: 92" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                        <!-- 2. Waist -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M18 12 L22 32 L16 52 L48 52 L42 32 L46 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="16" y1="32" x2="48" y2="32" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="32" cy="32" r="3" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">محيط الخصر</h5>
                                    <span class="meas-card-hint">أضيق جزء فوق السرة</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="waist" value="<?= htmlspecialchars($_POST['waist'] ?? $profile['waist'] ?? '') ?>" placeholder="مثال: 72" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                        <!-- 3. Hips -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M22 12 L16 32 C14 48, 50 48, 48 32 L42 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="14" y1="34" x2="50" y2="34" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="32" cy="34" r="3" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">محيط الأرداف</h5>
                                    <span class="meas-card-hint">أعرض محيط حول الحوض</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="hips" value="<?= htmlspecialchars($_POST['hips'] ?? $profile['hips'] ?? '') ?>" placeholder="مثال: 98" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                        <!-- 4. Shoulder -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M12 24 Q32 14 52 24 L48 40 Q32 28 16 40 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="12" y1="22" x2="52" y2="22" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="12" cy="22" r="2.5" fill="#9333EA"/>
                                        <circle cx="52" cy="22" r="2.5" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">عرض الكتفين</h5>
                                    <span class="meas-card-hint">من عظمة الكتف الأيمن للأيسر</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="shoulder_width" value="<?= htmlspecialchars($_POST['shoulder_width'] ?? $profile['shoulder_width'] ?? '') ?>" placeholder="مثال: 38" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                        <!-- 5. Sleeve -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M20 12 L36 12 L48 48 L36 52 L20 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="28" y1="12" x2="42" y2="50" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="42" cy="50" r="3" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">طول الكم</h5>
                                    <span class="meas-card-hint">من رأس الكتف حتى المعصم</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="sleeve_length" value="<?= htmlspecialchars($_POST['sleeve_length'] ?? $profile['sleeve_length'] ?? '') ?>" placeholder="مثال: 58" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                        <!-- 6. Dress Length -->
                        <div class="meas-card">
                            <div class="meas-card-top">
                                <div class="meas-diagram-box">
                                    <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                        <path d="M24 10 L40 10 L48 54 L16 54 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                        <line x1="32" y1="10" x2="32" y2="54" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                        <circle cx="32" cy="54" r="3" fill="#9333EA"/>
                                    </svg>
                                </div>
                                <div class="meas-card-info">
                                    <h5 class="meas-card-title">طول الفستان الكلي</h5>
                                    <span class="meas-card-hint">من أعلى الكتف حتى الحاشية</span>
                                </div>
                            </div>
                            <div class="meas-input-wrap">
                                <input type="number" step="0.5" name="dress_length" value="<?= htmlspecialchars($_POST['dress_length'] ?? $profile['dress_length'] ?? '') ?>" placeholder="مثال: 145" class="form-control">
                                <span class="meas-unit-tag">سم</span>
                            </div>
                        </div>

                    </div>

                    <!-- Custom Fields Section -->
                    <div style="border-top: 1px dashed #CBD5E1; padding-top: 1.25rem; margin-top: 0.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <h5 style="margin: 0; font-size: 0.88rem; font-weight: 700; color: #1E293B;">
                                    <i class="fas fa-plus-circle" style="color: var(--color-primary);"></i>
                                    قياسات إضافية مخصصة (كالرقبة، الذراع، المعصم...)
                                </h5>
                                <span style="font-size: 0.72rem; color: #64748B;">أضيفي أي قياسات ترغبين بتوثيقها لخياطكِ مع رسومها التوضيحية</span>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addNewCustomField('', '', 'neck')" style="font-size: 0.78rem;">
                                <i class="fas fa-plus"></i> إضافة قياس مخصص
                            </button>
                        </div>

                        <!-- Quick Template Chips -->
                        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: center;">
                            <span style="font-size: 0.74rem; color: #64748B; font-weight: 600;">نماذج سريعة:</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('محيط الرقبة', '', 'neck')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط الرقبة</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('محيط الذراع / العضد', '', 'arm')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط الذراع</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('محيط المعصم', '', 'wrist')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط المعصم</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('طول الصدر الأمامي', '', 'bust')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> طول الصدر الأمامي</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('عرض الظهر', '', 'back')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> عرض الظهر</span>
                            <span class="quick-template-chip" onclick="addNewCustomField('طول التنورة', '', 'skirt')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> طول التنورة</span>
                        </div>

                        <div class="meas-grid" id="customMeasurementsContainer"></div>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem; display: block;">ملاحظات خاصة بالمقاس والراحة</label>
                        <textarea name="notes" rows="2" placeholder="أي تفاصيل إضافية مثل تفضيل الوسع أو الطول مع الكعب..." class="form-control" style="width: 100%; font-family: inherit;"><?= htmlspecialchars($_POST['notes'] ?? $profile['notes'] ?? '') ?></textarea>
                    </div>

                    <div style="border-top: 1px solid #E2E8F0; padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <a href="measurements.php" class="btn btn-outline-secondary btn-discard" data-discard="true"><i class="fas fa-arrow-rotate-left"></i> إلغاء وتراجع</a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-save"></i> <?= $profileId ? 'حفظ التعديلات' : 'حفظ ملف المقاسات الجديد' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Measurement Tips -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-lightbulb" style="color: #D97706;"></i>
                    <span>إرشادات أخذ القياسات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 0.82rem; color: #475569; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-tape" style="color: #059669; margin-top: 2px;"></i>
                    <div><strong>شريط القياس:</strong> استخدمي شريط قياس مرن بالسنتيمتر، وثبتيه بشكل مستوٍ حول الجسم.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-person-dress" style="color: #4A1E2D; margin-top: 2px;"></i>
                    <div><strong>محيط الصدر والخصر:</strong> قيسي أوسع نقطة في الصدر، وأضيق نقطة طبيعية في الخصر.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-shoe-prints" style="color: #D97706; margin-top: 2px;"></i>
                    <div><strong>طول الفستان:</strong> يُفضل ارتداء حذاء بالكعب المعتاد أثناء قياس طول الفستان الإجمالي.</div>
                </div>
                <div style="background: #F1F5F9; border-radius: 4px; padding: 0.5rem 0.65rem; font-size: 11px; color: #334155;">
                    <i class="fas fa-circle-info" style="color: #2563EB;"></i> بإمكانكِ دائماً حجز موعد زيارة للخياط لتدقيق المقاسات بإشراف الخياط مباشرة.
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const SVG_DIAGRAMS = {
    neck: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M22 10 Q32 15 42 10 L44 28 Q32 32 20 28 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="18" y1="28" x2="46" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    arm: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <rect x="22" y="10" width="20" height="44" rx="8" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="18" y1="28" x2="46" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    wrist: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <rect x="24" y="14" width="16" height="36" rx="5" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="20" y1="38" x2="44" y2="38" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="38" r="3" fill="#9333EA"/>
    </svg>`,
    bust: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M16 16 C18 36, 46 36, 48 16 C40 10, 24 10, 16 16 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="32" y1="12" x2="32" y2="38" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="38" r="3" fill="#9333EA"/>
    </svg>`,
    back: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M14 18 L50 18 L44 46 L20 46 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="14" y1="28" x2="50" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    skirt: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M24 14 L40 14 L50 52 L14 52 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="32" y1="14" x2="32" y2="52" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="52" r="3" fill="#9333EA"/>
    </svg>`,
    general: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <circle cx="32" cy="32" r="22" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="14" y1="32" x2="50" y2="32" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="32" r="3" fill="#9333EA"/>
    </svg>`
};

function getDiagramForName(name) {
    if (/رقب/i.test(name)) return 'neck';
    if (/ذراع|عضد/i.test(name)) return 'arm';
    if (/معصم/i.test(name)) return 'wrist';
    if (/صدر/i.test(name)) return 'bust';
    if (/ظهر/i.test(name)) return 'back';
    if (/تنور/i.test(name)) return 'skirt';
    return 'general';
}

function addNewCustomField(name = '', value = '', iconType = 'neck') {
    const container = document.getElementById('customMeasurementsContainer');
    if (!container) return;

    if (!iconType || iconType === 'general') {
        iconType = getDiagramForName(name);
    }

    const card = document.createElement('div');
    card.className = 'meas-card';

    const svgHtml = SVG_DIAGRAMS[iconType] || SVG_DIAGRAMS.general;

    card.innerHTML = `
        <button type="button" class="btn-remove-custom" onclick="this.closest('.meas-card').remove();" title="حذف هذا القياس">
            <i class="fas fa-trash-can"></i>
        </button>
        <div class="meas-card-top">
            <div class="meas-diagram-box">
                ${svgHtml}
            </div>
            <div class="meas-card-info">
                <input type="text" name="custom_meas_name[]" class="form-control" 
                       value="${name.replace(/"/g, '&quot;')}" 
                       placeholder="اسم القياس (مثال: محيط الرقبة)" 
                       style="font-size: 0.84rem; font-weight: 700; padding: 0.3rem 0.5rem; margin-bottom: 2px;" required>
                <input type="hidden" name="custom_meas_icon[]" value="${iconType}">
                <span class="meas-card-hint">قياس مخصص بالسنتيمتر</span>
            </div>
        </div>
        <div class="meas-input-wrap">
            <input type="number" step="0.5" min="1" max="250" name="custom_meas_value[]" class="form-control" 
                   value="${value}" placeholder="مثلاً: 38" required>
            <span class="meas-unit-tag">سم</span>
        </div>
    `;

    container.appendChild(card);
    const input = card.querySelector('input[type="number"]');
    if (input) input.focus();
}

<?php if (!empty($customFieldsLoaded)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const preloaded = <?= json_encode($customFieldsLoaded) ?>;
        preloaded.forEach(item => {
            addNewCustomField(item.name || '', item.value || '', item.icon || 'general');
        });
    });
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
