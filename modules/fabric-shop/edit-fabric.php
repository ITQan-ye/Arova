<?php
/**
 * AROVA — Fabric Shop Portal: Edit Fabric
 * 2-Column Layout, Header Action Buttons, Image Replacement, Stock Meters
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$fabId = (int)($_GET['id'] ?? 0);

// Fetch Fabric record
$stmt = $db->prepare("SELECT * FROM fabrics WHERE id = ? AND shop_id = ?");
$stmt->execute([$fabId, $shopId]);
$fabric = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fabric) {
    $_SESSION['flash_error'] = 'القماش المطلوب غير موجود أو لا يتبع متجرك.';
    header("Location: fabrics.php");
    exit;
}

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
        $errors[] = 'يرجى تحديد سعر المتر بالريال بشكل صحيح.';
    }
    if ($availableMeters < 0) {
        $errors[] = 'يرجى تحديد رصيد الأمتار المتوفرة بالمخزون.';
    }

    // Handle Image Replacement (MIME + getimagesize verified)
    $imagePath = $fabric['image_path'];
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
            $upd = $db->prepare("
                UPDATE fabrics 
                SET category_id = ?, name = ?, fabric_type = ?, color = ?, price_per_meter = ?, available_meters = ?, image_path = ?, description = ?, is_available = ?
                WHERE id = ? AND shop_id = ?
            ");
            $upd->execute([
                $categoryId ?: null,
                $name,
                $fabricType,
                $color,
                $pricePerMeter,
                $availableMeters,
                $imagePath,
                $description,
                $isAvailable,
                $fabId,
                $shopId
            ]);

            logAdminActivity($db, $userId, 'edit_fabric', "تعديل بيانات القماش '{$name}' بالمعرف #{$fabId}");
            $_SESSION['flash_success'] = "تم تحديث بيانات القماش ({$name}) بنجاح!";
            header("Location: fabrics.php");
            exit;
        } catch (Exception $e) {
            $errors[] = 'حدث خطأ أثناء حفظ التعديلات: ' . $e->getMessage();
        }
    }
}

// Categories list
$categories = $db->query("SELECT * FROM fabric_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Orders count for this fabric
$ordersCountStmt = $db->prepare("SELECT COUNT(*) FROM order_fabrics WHERE fabric_id = ?");
$ordersCountStmt->execute([$fabId]);
$ordersCount = (int)$ordersCountStmt->fetchColumn();

$activeMenu = 'fabrics';
$pageTitle = 'تعديل خامة القماش: ' . htmlspecialchars($fabric['name']);
$pageSubtitle = 'تحديث مواصفات الخامة، سعر المتر، وتعديل كمية الأمتار المتوفرة بالمخزون';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الأقمشة', 'url' => 'fabrics.php'],
    ['title' => 'تعديل قماش', 'url' => '']
];

$pageActions = '
    <button type="submit" form="editFabricForm" class="btn-icon-only btn-success" title="حفظ التعديلات"><i class="fas fa-save"></i></button>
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

<form method="POST" action="" enctype="multipart/form-data" id="editFabricForm"> <?= getCsrfField() ?>
    <div class="two-col-layout">
        
        <!-- Main Column: Fabric Data -->
        <div class="two-col-main">
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-pen-to-square" style="color: #059669;"></i>
                        <span>تعديل تفاصيل ومواصفات القماش</span>
                    </h3>
                </div>
                <div class="detail-panel-body" style="padding: 1.25rem;">
                    
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">
                                اسم القماش التجاري <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $fabric['name']) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">التصنيف</label>
                            <select name="category_id" class="form-control searchable-select">
                                <option value="">-- اختر التصنيف --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ((int)($_POST['category_id'] ?? $fabric['category_id'])) === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">نوع الخامة / النسيج</label>
                            <input type="text" name="fabric_type" class="form-control" value="<?= htmlspecialchars($_POST['fabric_type'] ?? $fabric['fabric_type']) ?>">
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">اللون / التدرج</label>
                            <input type="text" name="color" class="form-control" value="<?= htmlspecialchars($_POST['color'] ?? $fabric['color']) ?>">
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; color: #1E293B;">
                                سعر المتر (<?= htmlspecialchars(appCurrency()) ?>) <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="number" step="0.01" min="1" name="price_per_meter" class="form-control" value="<?= htmlspecialchars($_POST['price_per_meter'] ?? $fabric['price_per_meter']) ?>" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; color: #1E293B;">
                            رصيد الأمتار المتوفرة بالمخزون <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="number" step="0.1" min="0" name="available_meters" class="form-control" value="<?= htmlspecialchars($_POST['available_meters'] ?? $fabric['available_meters']) ?>" required>
                        <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">الرصيد الفعلي الحالي بالمتر في مستودع المتجر.</div>
                    </div>

                    <div style="margin-bottom: 0.5rem;">
                        <label class="form-label" style="font-weight: 700; color: #1E293B;">وصف الخامة والمميزات</label>
                        <textarea name="description" rows="3" class="form-control"><?= htmlspecialchars($_POST['description'] ?? $fabric['description'] ?? '') ?></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; border-top: 1px solid #E2E8F0; padding-top: 1rem;">
                        <a href="fabrics.php" class="btn btn-outline-secondary btn-discard" data-discard="true">
                            <i class="fas fa-arrow-rotate-left"></i> إلغاء والتراجع
                        </a>
                        <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.75rem; font-weight: 700;">
                            <i class="fas fa-check"></i> حفظ التعديلات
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
                    <div style="width: 100%; height: 160px; border-radius: 8px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center; margin-bottom: 0.85rem;">
                        <img id="editFabricImgPreview" src="<?= !empty($fabric['image_path']) ? uploadUrl('fabrics/' . $fabric['image_path']) : '' ?>" alt="" style="<?= !empty($fabric['image_path']) ? 'width: 100%; height: 100%; object-fit: cover;' : 'display: none; width: 100%; height: 100%; object-fit: cover;' ?>">
                        <?php if (empty($fabric['image_path'])): ?>
                            <i id="editFabricImgPlaceholder" class="fas fa-scroll" style="font-size: 2.5rem; color: #94A3B8;"></i>
                        <?php endif; ?>
                    </div>
                    <label style="font-size: 0.78rem; color: #64748B; margin-bottom: 0.35rem; display: block;">استبدال الصورة الحالية:</label>
                    <input type="file" name="image" class="form-control" accept="image/png,image/jpeg,image/webp" onchange="previewEditFabricImage(this)">
                </div>
            </div>

            <div class="detail-panel" style="margin-bottom: 1.25rem;">
                <div class="detail-panel-header">
                    <h4 class="detail-panel-title">
                        <i class="fas fa-toggle-on" style="color: #059669;"></i>
                        <span>حالة العرض والتوفر</span>
                    </h4>
                </div>
                <div class="detail-panel-body" style="padding: 1rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #1E293B; cursor: pointer;">
                        <input type="checkbox" name="is_available" value="1" <?= $fabric['is_available'] ? 'checked' : '' ?>>
                        <span>متاح ومفعل للطلب من قبل الخياطين والعميلات</span>
                    </label>
                </div>
            </div>

            <!-- Stats Snapshot -->
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h4 class="detail-panel-title">
                        <i class="fas fa-chart-line" style="color: #475569;"></i>
                        <span>إحصائيات الاستهلاك</span>
                    </h4>
                </div>
                <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; display: flex; flex-direction: column; gap: 0.45rem; padding: 0.85rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>إجمالي الطلبات المؤكدة:</span>
                        <strong style="color: #059669;"><?= $ordersCount ?> طلبات</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>تاريخ الإضافة:</span>
                        <span style="font-size: 0.74rem;"><?= date('Y-m-d', strtotime($fabric['created_at'])) ?></span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</form>

<script>
function previewEditFabricImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById('editFabricImgPreview');
            const ph = document.getElementById('editFabricImgPlaceholder');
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
