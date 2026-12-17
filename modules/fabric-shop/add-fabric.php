<?php
/**
 * AROVA — Fabric Shop Portal: Add New Fabric
 * 2-Column Layout, Header Action Buttons, Image Upload, Stock Meters
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $fabricType = trim($_POST['fabric_type'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $pricePerMeter = (float)($_POST['price_per_meter'] ?? 0);
    $availableMeters = (float)($_POST['available_meters'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;

    if (mb_strlen($name) < 2) {
        $errors[] = 'يرجى إدخال اسم واضح للقماش والخامة.';
    }
    if ($pricePerMeter <= 0) {
        $errors[] = 'يرجى تحديد سعر المتر بشكل صحيح.';
    }
    if ($availableMeters < 0) {
        $errors[] = 'يرجى تحديد رصيد الأمتار المتوفرة بالمخزون.';
    }

    // Handle Image Upload (MIME + getimagesize verified)
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upRes = uploadValidatedImage($_FILES['image'], 'fabrics', 'fab', 5, true);
        if ($upRes['success']) {
            $imagePath = $upRes['filename'];
        } else {
            $errors[] = $upRes['error'];
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO fabrics (shop_id, category_id, name, fabric_type, color, price_per_meter, available_meters, image_path, description, is_available, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $shopId,
                $categoryId ?: null,
                $name,
                $fabricType,
                $color,
                $pricePerMeter,
                $availableMeters,
                $imagePath,
                $description,
                $isAvailable
            ]);
            $newFabId = (int)$db->lastInsertId();

            logAdminActivity($db, $userId, 'add_fabric', "إضافة خامة قماش جديدة '{$name}' بالمعرف #{$newFabId}");
            $_SESSION['flash_success'] = "تمت إضافة القماش ({$name}) بنجاح وعرضه بالمتجر!";
            header("Location: fabrics.php");
            exit;
        } catch (Exception $e) {
            $errors[] = 'حدث خطأ أثناء حفظ القماش: ' . $e->getMessage();
        }
    }
}

// Categories list
$categories = $db->query("SELECT * FROM fabric_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'add-fabric';
$pageTitle = 'إضافة خامة قماش جديدة للمتجر';
$pageSubtitle = 'إدراج أقمشة جديدة، تحديد سعر المتر، توثيق كمية الأمتار بالمخزون، ورفع صور العينات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الأقمشة', 'url' => 'fabrics.php'],
    ['title' => 'إضافة قماش', 'url' => '']
];

$pageActions = '
    <button type="submit" form="addFabricForm" class="btn-icon-only btn-success" title="حفظ وإدراج القماش"><i class="fas fa-save"></i></button>
    <a href="fabrics.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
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

<form method="POST" action="" enctype="multipart/form-data" id="addFabricForm"> <?= getCsrfField() ?>
    <div class="two-col-layout">
        
        <!-- Main Column: Fabric Data -->
        <div class="two-col-main">
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-scroll" style="color: #059669;"></i>
                        <span>المواصفات الأساسية للخامة</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">
                                اسم القماش التجاري <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="name" class="form-control" placeholder="مثال: حرير ياباني كريب مغسول عالي النعومة" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">التصنيف</label>
                            <select name="category_id" class="form-control searchable-select">
                                <option value="">-- اختر التصنيف --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ((int)($_POST['category_id'] ?? 0)) === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">نوع الخامة / النسيج</label>
                            <input type="text" name="fabric_type" class="form-control" placeholder="مثال: كريب، شيفون، مخمل..." value="<?= htmlspecialchars($_POST['fabric_type'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">اللون / التدرج</label>
                            <input type="text" name="color" class="form-control" placeholder="مثال: عنابي داكن، كحلي، زمردي..." value="<?= htmlspecialchars($_POST['color'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">
                                سعر المتر (<?= htmlspecialchars(appCurrency()) ?>) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" step="0.01" min="1" name="price_per_meter" class="form-control" placeholder="مثال: 4500" value="<?= htmlspecialchars($_POST['price_per_meter'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; color: #1E293B;">
                            رصيد الأمتار المتوفرة بالمخزون <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="number" step="0.1" min="0" name="available_meters" class="form-control" placeholder="مثال: 50.0" value="<?= htmlspecialchars($_POST['available_meters'] ?? '25') ?>" required>
                        <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">سيتم خصم الأمتار تلقائياً عند اعتماد طلبات التفصيل المرتبطة بهذه الخامة.</div>
                    </div>

                    <div style="margin-bottom: 0.5rem;">
                        <label class="form-label" style="font-weight: 700; color: #1E293B;">وصف الخامة والمميزات للمصممين والعميلات</label>
                        <textarea name="description" rows="3" class="form-control" placeholder="تفاصيل النسيج، ثقل القماش، مدى شفافيته، ومناسبته لفساتين السهرة أو الزفاف..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; border-top: 1px solid #E2E8F0; padding-top: 1rem;">
                        <a href="fabrics.php" class="btn btn-outline-secondary btn-discard" data-discard="true">
                            <i class="fas fa-arrow-rotate-left"></i> إلغاء والتراجع
                        </a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.75rem; font-weight: 700;">
                            <i class="fas fa-check"></i> حفظ وإدراج القماش
                        </button>
                    </div>

                </div>
            </div>
        </div>

        <!-- Side Column: Image Upload & Status -->
        <div class="two-col-side">
            
            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header">
                    <h4 class="detail-panel-title">
                        <i class="fas fa-image" style="color: #0284C7;"></i>
                        <span>صورة عينة القماش</span>
                    </h4>
                </div>
                <div class="detail-panel-body" style="padding: 1.15rem; text-align: center;">
                    <div id="fabricPreviewBox" style="width: 100%; height: 160px; border: 2px dashed #CBD5E1; border-radius: 8px; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #F8FAFC; margin-bottom: 0.85rem; overflow: hidden;">
                        <img id="fabricImgPreview" src="" alt="" style="display: none; width: 100%; height: 100%; object-fit: cover;">
                        <div id="fabricImgPlaceholder" style="display: flex; flex-direction: column; align-items: center;">
                            <i class="fas fa-cloud-arrow-up" style="font-size: 2rem; color: #94A3B8; margin-bottom: 0.5rem;"></i>
                            <span style="font-size: 0.78rem; color: #64748B;">اختر صورة واضحة ومقربة لنسيج القماش</span>
                        </div>
                    </div>
                    <input type="file" name="image" class="form-control" accept="image/png,image/jpeg,image/webp" onchange="previewFabricImage(this)">
                </div>
            </div>

            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h4 class="detail-panel-title">
                        <i class="fas fa-toggle-on" style="color: #059669;"></i>
                        <span>حالة العرض والتوفر</span>
                    </h4>
                </div>
                <div class="detail-panel-body" style="padding: 1rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #1E293B; cursor: pointer;">
                        <input type="checkbox" name="is_available" value="1" checked>
                        <span>متاح ومفعل للطلب من قبل الخياطين والعميلات بالمنصة</span>
                    </label>
                </div>
            </div>

        </div>

    </div>
</form>

<script>
function previewFabricImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById('fabricImgPreview');
            const ph = document.getElementById('fabricImgPlaceholder');
            if (img) {
                img.src = e.target.result;
                img.style.display = 'block';
            }
            if (ph) ph.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

