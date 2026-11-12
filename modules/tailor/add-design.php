<?php
/**
 * AROVA — Tailor Portal: Add New Design
 * Use Case: UC-AUTH-06
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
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

    // Handle Primary Image Upload
    $primaryImageName = null;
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
                $errors[] = 'حدث خطأ أثناء حفظ الصورة الرئيسية.';
                $primaryImageName = null;
            } else {
                @copy($uploadDir . $primaryImageName, $pubDir . $primaryImageName);
            }
        }
    } else {
        $errors[] = 'يرجى رفع الصورة الرئيسية للتصميم.';
    }

    if (empty($errors)) {
        $ins = $db->prepare("
            INSERT INTO designs (tailor_id, category, title, description, base_price, estimated_days, primary_image, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([$tailorId, $category, $title, $description, $basePrice, $estimatedDays, $primaryImageName, $isActive]);
        $newDesignId = (int)$db->lastInsertId();

        // Handle Multiple Gallery Images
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
                            $insGal->execute([$newDesignId, $gName, 'تفاصيل وزوايا إضافية']);
                        }
                    }
                }
            }
        }

        $_SESSION['flash_success'] = 'تم نشر التصميم الجديد بنجاح في معروضات الخياط!';
        header("Location: designs.php");
        exit;
    }
}

$activeMenu = 'add-design';
$pageTitle = 'إضافة تصميم جديد للخياط';
$pageSubtitle = 'رفع صور الموديل وتحديد السعر المبدئي ومواصفات الخياطة ومدة الإنجاز';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'التصاميم', 'url' => 'designs.php'],
    ['title' => 'إضافة تصميم', 'url' => '']
];

$pageActions = '
    <button type="submit" form="addDesignForm" class="btn-icon-only btn-success" title="حفظ ونشر التصميم"><i class="fas fa-save"></i></button>
    <a href="designs.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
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
                    <i class="fas fa-plus-circle" style="color: var(--color-primary);"></i>
                    <span>بيانات ومواصفات التصميم الجديد</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.5rem;">
                <form method="POST" action="" enctype="multipart/form-data" id="addDesignForm">
                    
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                اسم / عنوان التصميم <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="title" class="form-control" placeholder="مثال: فستان سهرة كوتور مخملي ملكي" 
                                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                التصنيف <span style="color: #DC2626;">*</span>
                            </label>
                            <select name="category" id="designCategorySelect" class="form-control" onchange="checkCustomCategory(this)">
                                <?php foreach ($existingCategories as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>" <?= ($_POST['category'] ?? '') === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                                <?php endforeach; ?>
                                <option value="__custom__" <?= ($_POST['category'] ?? '') === '__custom__' ? 'selected' : '' ?>>+ إضافة تصنيف جديد...</option>
                            </select>
                            <div id="customCategoryGroup" style="margin-top: 0.5rem; display: <?= ($_POST['category'] ?? '') === '__custom__' ? 'block' : 'none' ?>;">
                                <input type="text" name="custom_category" id="customCategoryInput" class="form-control" 
                                       placeholder="اكتبي اسم التصنيف الجديد هنا..." 
                                       value="<?= htmlspecialchars($_POST['custom_category'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                السعر الأساسي التقديري (ر.ي) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" step="0.01" min="100" name="base_price" class="form-control" 
                                   placeholder="مثال: 25000" 
                                   value="<?= htmlspecialchars($_POST['base_price'] ?? '') ?>" required>
                            <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.3rem;">سعر مبدئي استرشادي للعميلات.</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                مدة التنفيذ المتوقعة (أيام عمل) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" min="1" max="90" name="estimated_days" class="form-control" 
                                   placeholder="مثال: 7" 
                                   value="<?= htmlspecialchars($_POST['estimated_days'] ?? 7) ?>" required>
                        </div>
                    </div>

                    <!-- Images Upload Box -->
                    <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label class="form-label">
                                <i class="fas fa-image" style="color: var(--color-primary);"></i> الصورة الرئيسية للتصميم <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="file" name="primary_image" id="primaryImageInput" class="form-control" accept="image/*" required onchange="previewSingleImage(this, 'primaryPreviewImg', 'primaryPreview')">
                            <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.3rem;">يفضل صورة فوتوغرافية رأسية واضحة ومضاءة جيداً بدقة عالية.</div>
                            <div id="primaryPreview" style="margin-top: 0.6rem; display: none;">
                                <img id="primaryPreviewImg" src="" style="width: 80px; height: 95px; object-fit: cover; border-radius: 6px; border: 1px solid #CBD5E1;">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">
                                <i class="fas fa-images" style="color: var(--color-primary);"></i> صور إضافية للمعرض (لقطات متعددة):
                            </label>
                            <input type="file" name="gallery_images[]" id="galleryImagesInput" class="form-control" accept="image/*" multiple onchange="previewGalleryImages(this, 'galleryPreviews')">
                            <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.3rem;">يمكنكِ تحديد أكثر من صورة معاً لإبراز التفاصيل والظهر والتطريز.</div>
                            <div id="galleryPreviews" style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.6rem;"></div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label class="form-label">
                            وصف التصميم والمواصفات الفنية:
                        </label>
                        <textarea name="description" class="form-control" rows="4" 
                                  placeholder="اكتبي وصفاً جذاباً للتصميم، قصة الفستان، الخامات المقترحة، أسلوب التطريز..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Active Checkbox -->
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.88rem; font-weight: 600; color: #1E293B; cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1" checked style="width: 17px; height: 17px; accent-color: var(--color-primary);">
                            <span>نشر التصميم ليكون متاحاً للعميلات في المنصة</span>
                        </label>
                    </div>

                    <div style="display: flex; gap: 0.75rem; align-items: center; border-top: 1px solid #E2E8F0; padding-top: 1.25rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.75rem; font-weight: 700;">
                            حفظ ونشر التصميم
                        </button>
                        <a href="designs.php" class="btn btn-outline-secondary btn-discard" data-discard="true" data-message="هل تريدين إلغاء إضافة هذا التصميم؟ سيتم إلغاء البيانات والعودة لمعرض التصاميم." style="padding: 0.55rem 1.25rem;">
                            تراجع
                        </a>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Tips Sidebar -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-lightbulb" style="color: #F59E0B;"></i>
                    <span>نصائح لجذب العميلات</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.84rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0 0 0.75rem 0;">
                    <strong>الصور الحقيقية:</strong> العميلات يفضلن مشاهدة تصاميم منفذة على أرض الواقع مع لقطات مقربة للتطريز والتشطيب الداخلي.
                </p>
                <p style="margin: 0 0 0.75rem 0;">
                    <strong>الوضوح في المدة:</strong> تحديد مدة إنجاز دقيقة يزيد من موثوقية خياطكِ ويرفع نسبة قبول الطلبات.
                </p>
                <div style="border-top: 1px dashed #E2E8F0; padding-top: 0.75rem; margin-top: 0.75rem;">
                    <a href="portfolio.php" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; display: block; font-size: 0.82rem;">
                        <i class="fas fa-images"></i> إدارة معرض الأعمال
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function checkCustomCategory(select) {
    const wrap = document.getElementById('customCategoryGroup');
    const input = document.getElementById('customCategoryInput');
    if (select.value === '__custom__') {
        wrap.style.display = 'block';
        input.focus();
        input.required = true;
    } else {
        wrap.style.display = 'none';
        input.required = false;
    }
}

function previewSingleImage(input, imgId, wrapId) {
    const wrap = document.getElementById(wrapId);
    const img = document.getElementById(imgId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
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
