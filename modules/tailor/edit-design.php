<?php
/**
 * AROVA — Tailor Portal: Edit Existing Design
 * Use Case: UC-AUTH-06
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$designId = (int)($_GET['id'] ?? 0);

if ($designId <= 0) {
    header("Location: designs.php");
    exit;
}

// Fetch Design
$stmt = $db->prepare("SELECT * FROM designs WHERE id = ? AND tailor_id = ?");
$stmt->execute([$designId, $tailorId]);
$design = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$design) {
    $_SESSION['flash_error'] = 'عذراً، التصميم المطلوب غير موجود.';
    header("Location: designs.php");
    exit;
}

// Fetch Gallery Images
$gStmt = $db->prepare("SELECT * FROM design_images WHERE design_id = ? ORDER BY id ASC");
$gStmt->execute([$designId]);
$galleryImages = $gStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Tailor Existing Categories + Standard Defaults
$existingCategories = $db->query("
    SELECT DISTINCT category FROM (
        SELECT category FROM designs WHERE tailor_id = {$tailorId} AND category IS NOT NULL AND category != ''
        UNION
        SELECT category FROM portfolios WHERE tailor_id = {$tailorId} AND category IS NOT NULL AND category != ''
        UNION SELECT 'فساتين سهرة'
        UNION SELECT 'فساتين زفاف وأعراس'
        UNION SELECT 'عبايات وجلابيات راقية'
        UNION SELECT 'أطقم كوتور ومناسبات'
    ) as catTable ORDER BY category ASC
")->fetchAll(PDO::FETCH_COLUMN);

$errors = [];

// Handle Delete Gallery Image (POST AJAX / Action)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_gallery_image') {
    $imgId = (int)($_POST['image_id'] ?? 0);
    $delG = $db->prepare("DELETE FROM design_images WHERE id = ? AND design_id = ?");
    $delG->execute([$imgId, $designId]);
    $_SESSION['flash_success'] = 'تم حذف الصورة من المعرض.';
    header("Location: edit-design.php?id=" . $designId);
    exit;
}

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'save_design')) {
    $title = trim($_POST['title'] ?? '');
    
    // Category selection or custom creation
    $category = trim($_POST['category'] ?? '');
    $customCat = trim($_POST['custom_category'] ?? '');
    if ($category === '__custom__' || !empty($customCat)) {
        if (!empty($customCat)) {
            $category = $customCat;
        }
    }

    $basePrice = (float)($_POST['base_price'] ?? 0);
    $estimatedDays = (int)($_POST['estimated_days'] ?? 7);
    $description = trim($_POST['description'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title)) {
        $errors[] = 'يرجى إدخال اسم أو عنوان التصميم.';
    }
    if (empty($category)) {
        $errors[] = 'يرجى تحديد أو إدخال تصنيف للتصميم.';
    }
    if ($basePrice <= 0) {
        $errors[] = 'يرجى تحديد السعر الأساسي التقديري للتصميم.';
    }

    $primaryImageName = $design['primary_image'];
    if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['primary_image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            $errors[] = 'صيغة الصورة الرئيسية غير مدعومة. يرجى رفع ملف JPG أو PNG أو WEBP.';
        } else {
            $uploadDir = ROOT_PATH . '/uploads/designs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $pubDir = ROOT_PATH . '/public/uploads/designs/';
            if (!is_dir($pubDir)) {
                mkdir($pubDir, 0755, true);
            }

            $primaryImageName = 'design_' . time() . '_' . uniqid() . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $primaryImageName)) {
                $errors[] = 'حدث خطأ أثناء حفظ الصورة الجديدة.';
                $primaryImageName = $design['primary_image'];
            } else {
                @copy($uploadDir . $primaryImageName, $pubDir . $primaryImageName);
            }
        }
    }

    if (empty($errors)) {
        $upd = $db->prepare("
            UPDATE designs 
            SET title = ?, category = ?, base_price = ?, estimated_days = ?, description = ?, primary_image = ?, is_active = ?, updated_at = NOW()
            WHERE id = ? AND tailor_id = ?
        ");
        $upd->execute([$title, $category, $basePrice, $estimatedDays, $description, $primaryImageName, $isActive, $designId, $tailorId]);

        // Upload additional gallery images if any
        if (!empty($_FILES['gallery_images']['name'][0])) {
            $gFiles = $_FILES['gallery_images'];
            $uploadDir = ROOT_PATH . '/uploads/designs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $pubDir = ROOT_PATH . '/public/uploads/designs/';
            if (!is_dir($pubDir)) {
                mkdir($pubDir, 0755, true);
            }

            for ($i = 0; $i < count($gFiles['name']); $i++) {
                if ($gFiles['error'][$i] === UPLOAD_ERR_OK) {
                    $gExt = strtolower(pathinfo($gFiles['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($gExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $gName = 'design_gal_' . time() . '_' . uniqid() . '_' . $i . '.' . $gExt;
                        if (move_uploaded_file($gFiles['tmp_name'][$i], $uploadDir . $gName)) {
                            @copy($uploadDir . $gName, $pubDir . $gName);
                            $insGal = $db->prepare("INSERT INTO design_images (design_id, image_path, caption) VALUES (?, ?, ?)");
                            $insGal->execute([$designId, $gName, 'تفاصيل زاوية إضافية للتصميم']);
                        }
                    }
                }
            }
        }

        $_SESSION['flash_success'] = 'تم تحديث بيانات التصميم بنجاح!';
        header("Location: edit-design.php?id=" . $designId);
        exit;
    }
}

$activeMenu = 'designs';
$pageTitle = 'تعديل التصميم: ' . htmlspecialchars($design['title']);
$pageSubtitle = 'تحديث الصور والأسعار والمواصفات الفنية للتصميم';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'التصاميم', 'url' => 'designs.php'],
    ['title' => 'تعديل تصميم', 'url' => '']
];

$pageActions = '
    <button type="submit" form="editDesignForm" class="btn-icon-only btn-success" title="حفظ التعديلات"><i class="fas fa-save"></i></button>
    <a href="designs.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
    <a href="' . htmlspecialchars(getBaseUrl('design-details.php?id=' . $designId)) . '" class="btn-icon-only" title="معاينة في الموقع" target="_blank"><i class="fas fa-arrow-up-right-from-square"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-pen-to-square" style="color: var(--color-primary);"></i>
                    <span>تعديل تفاصيل التصميم</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.5rem;">
                <form method="POST" action="" enctype="multipart/form-data" id="editDesignForm">
                    <input type="hidden" name="action" value="save_design">

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                اسم / عنوان التصميم <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($design['title']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                التصنيف <span style="color: #DC2626;">*</span>
                            </label>
                            <select name="category" id="editDesignCategorySelect" class="form-control" onchange="checkEditCustomCategory(this)">
                                <?php foreach ($existingCategories as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>" <?= $design['category'] === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                                <?php endforeach; ?>
                                <option value="__custom__" <?= (!in_array($design['category'], $existingCategories)) ? 'selected' : '' ?>>+ إضافة تصنيف جديد...</option>
                            </select>
                            <div id="editCustomCategoryGroup" style="margin-top: 0.5rem; display: <?= (!in_array($design['category'], $existingCategories)) ? 'block' : 'none' ?>;">
                                <input type="text" name="custom_category" id="editCustomCategoryInput" class="form-control" 
                                       placeholder="اكتبي اسم التصنيف الجديد هنا..." 
                                       value="<?= (!in_array($design['category'], $existingCategories)) ? htmlspecialchars($design['category']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                السعر الأساسي التقديري (ر.ي) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" step="0.01" min="100" name="base_price" class="form-control" 
                                   value="<?= htmlspecialchars($design['base_price']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                مدة التنفيذ المتوقعة (أيام عمل) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" min="1" max="90" name="estimated_days" class="form-control" 
                                   value="<?= htmlspecialchars((int)$design['estimated_days']) ?>" required>
                        </div>
                    </div>

                    <!-- Primary Image Preview & Update -->
                    <div style="margin-bottom: 1.25rem; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px; padding: 1.25rem;">
                        <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1rem;">
                            <div style="width: 70px; height: 80px; border-radius: 6px; overflow: hidden; background: #fff; border: 1px solid #CBD5E1; flex-shrink: 0;">
                                <?php if (!empty($design['primary_image'])): ?>
                                    <img src="<?= uploadUrl('designs/' . $design['primary_image']) ?>" alt="معاينة" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1;">
                                <label class="form-label">
                                    تغيير الصورة الرئيسية للتصميم:
                                </label>
                                <input type="file" name="primary_image" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">
                                إضافة صور جديدة لمعرض التصميم (لقطات إضافية):
                            </label>
                            <input type="file" name="gallery_images[]" id="editGalleryInput" class="form-control" accept="image/*" multiple onchange="previewGalleryImages(this, 'editNewGalleryPreviews')">
                            <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.3rem;">يمكنكِ اختيار لقطات إضافية لتنضم للمعرض الحالي.</div>
                            <div id="editNewGalleryPreviews" style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.6rem;"></div>
                        </div>
                    </div>

                    <!-- Existing Gallery Images -->
                    <?php if (!empty($galleryImages)): ?>
                        <div style="margin-bottom: 1rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                صور المعرض الحالية (<?= count($galleryImages) ?> لقطات):
                            </label>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                <?php foreach ($galleryImages as $g): ?>
                                    <div style="position: relative; width: 80px; height: 95px; border-radius: 6px; overflow: hidden; border: 1px solid #CBD5E1;">
                                        <img src="<?= uploadUrl('designs/' . $g['image_path']) ?>" alt="معرض" style="width: 100%; height: 100%; object-fit: cover;">
                                        <button type="submit" form="delForm_<?= $g['id'] ?>" style="position: absolute; top: 3px; left: 3px; background: rgba(220,38,38,0.85); color: #fff; border: none; border-radius: 50%; width: 20px; height: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 0.65rem;" title="حذف الصورة">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Description -->
                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                            وصف التصميم والمواصفات:
                        </label>
                        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($design['description']) ?></textarea>
                    </div>

                    <!-- Active Checkbox -->
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #1E293B; cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1" <?= $design['is_active'] ? 'checked' : '' ?>>
                            <span>تفعيل التصميم ليكون متاحاً ومعروضاً للعميلات بالمنصة</span>
                        </label>
                    </div>

                    <div style="display: flex; gap: 0.75rem; align-items: center;">
                        <button type="submit" class="btn btn-primary" style="font-size: 0.88rem; padding: 0.65rem 1.75rem; font-weight: 700;">
                            <i class="fas fa-save"></i> حفظ التعديلات
                        </button>
                        <a href="designs.php" class="btn btn-outline-secondary btn-sm btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل التصميم؟ سيتم إلغاء التغييرات والعودة لقائمة التصاميم."><i class="fas fa-arrow-rotate-left"></i> تراجع وإلغاء</a>
                    </div>

                </form>

                <!-- Hidden forms for deleting gallery images -->
                <?php foreach ($galleryImages as $g): ?>
                    <form id="delForm_<?= $g['id'] ?>" method="POST" action="" onsubmit="return confirm('هل تريدين حذف هذه الصورة من المعرض؟');" style="display: none;">
                        <input type="hidden" name="action" value="delete_gallery_image">
                        <input type="hidden" name="image_id" value="<?= $g['id'] ?>">
                    </form>
                <?php endforeach; ?>

            </div>
        </div>
    </div>

    <!-- Left Column: Snapshot Sidebar -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-info-circle" style="color: var(--color-primary);"></i>
                    <span>بيانات العرض</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.84rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">حالة العرض:</span>
                        <?= $design['is_active'] ? '<span class="badge badge-success">معروض بالمنصة</span>' : '<span class="badge badge-neutral">معطل</span>' ?>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">تاريخ النشر:</span>
                        <span><?= date('Y-m-d', strtotime($design['created_at'])) ?></span>
                    </div>
                </div>

                <a href="<?= htmlspecialchars(getBaseUrl('design-details.php?id=' . $designId)) ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.82rem;" target="_blank">
                    <i class="fas fa-arrow-up-right-from-square"></i> معاينة التصميم في الموقع
                </a>
            </div>
        </div>
    </div>

</div>

<script>
function checkEditCustomCategory(select) {
    const wrap = document.getElementById('editCustomCategoryGroup');
    const input = document.getElementById('editCustomCategoryInput');
    if (select.value === '__custom__') {
        wrap.style.display = 'block';
        input.focus();
        input.required = true;
    } else {
        wrap.style.display = 'none';
        input.required = false;
    }
}

function previewGalleryImages(input, containerId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    if (input.files) {
        Array.from(input.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const box = document.createElement('div');
                box.style.width = '70px';
                box.style.height = '85px';
                box.style.borderRadius = '6px';
                box.style.overflow = 'hidden';
                box.style.border = '1px solid #CBD5E1';
                box.style.flexShrink = '0';
                
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                
                box.appendChild(img);
                container.appendChild(box);
            };
            reader.readAsDataURL(file);
        });
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
