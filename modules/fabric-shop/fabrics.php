<?php
/**
 * AROVA — Fabric Shop Portal: Fabrics Catalog
 * Listing, Search, Filters, and Table / Cards View Switcher
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Fabric
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_fabric') {
    $fabId = (int)($_POST['fabric_id'] ?? 0);
    if ($fabId > 0) {
        try {
            $db->exec("SET FOREIGN_KEY_CHECKS = 0");
            $db->exec("DELETE FROM fabric_images WHERE fabric_id = {$fabId}");
            $db->exec("DELETE FROM order_fabrics WHERE fabric_id = {$fabId}");
            $db->exec("DELETE FROM fabrics WHERE id = {$fabId} AND shop_id = {$shopId}");
            $db->exec("SET FOREIGN_KEY_CHECKS = 1");
            logAdminActivity($db, $userId, 'delete_fabric', "حذف القماش معرف #{$fabId}");
            $_SESSION['flash_success'] = 'تم حذف القماش بنجاح من متجرك.';
        } catch (Exception $e) {
            $db->exec("SET FOREIGN_KEY_CHECKS = 1");
            $_SESSION['flash_error'] = 'حدث خطأ أثناء محاولة حذف القماش.';
        }
    }
    header("Location: fabrics.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$catFilter = (int)($_GET['category_id'] ?? 0);
$availFilter = $_GET['is_available'] ?? '';

// Build Query
$sql = "
    SELECT f.*, fc.name AS category_name,
           (SELECT COUNT(*) FROM order_fabrics of WHERE of.fabric_id = f.id) AS orders_count
    FROM fabrics f
    LEFT JOIN fabric_categories fc ON f.category_id = fc.id
    WHERE f.shop_id = ?
";
$params = [$shopId];

if ($search !== '') {
    $sql .= " AND (f.name LIKE ? OR f.fabric_type LIKE ? OR f.color LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($catFilter > 0) {
    $sql .= " AND f.category_id = ?";
    $params[] = $catFilter;
}
if ($availFilter !== '') {
    $sql .= " AND f.is_available = ?";
    $params[] = (int)$availFilter;
}

$sql .= " ORDER BY f.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$fabrics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch categories for filter dropdown
$categories = $db->query("SELECT * FROM fabric_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'fabrics';
$pageTitle = 'قائمة الأقمشة والخامات المعروضة';
$pageSubtitle = 'إدارة الخامات المتوفرة بالمتجر، أسعار الأمتار، وتحديث صور وألوان الأقمشة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الأقمشة', 'url' => '']
];

$pageActions = '
    <a href="add-fabric.php" class="btn-icon-only btn-primary" title="إضافة قماش جديد"><i class="fas fa-plus"></i></a>
    <a href="fabrics.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Toolbar: Filter and View Mode Switcher -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث باسم القماش، النوع، أو اللون..."
                   value="<?= htmlspecialchars($search) ?>" style="padding-right: 32px;">
        </div>

        <div style="width: 170px;">
            <select name="category_id" class="form-control" onchange="this.form.submit()">
                <option value="">كافة التصنيفات</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="width: 170px;">
            <select name="is_available" class="form-control" onchange="this.form.submit()">
                <option value="">كافة الحالات</option>
                <option value="1" <?= $availFilter === '1' ? 'selected' : '' ?>>متاح للطلب</option>
                <option value="0" <?= $availFilter === '0' ? 'selected' : '' ?>>غير متاح / نفد</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
        <?php if ($search !== '' || $catFilter > 0 || $availFilter !== ''): ?>
            <a href="fabrics.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>

        <!-- Table vs Cards Switcher -->
        <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; margin-right: auto;">
            <button type="button" class="btn btn-sm active" id="btnViewTable" title="عرض جدول Excel" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                <i class="fas fa-table-list"></i>
            </button>
            <button type="button" class="btn btn-sm" id="btnViewCards" title="عرض بطاقات تفاعلية" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                <i class="fas fa-grip"></i>
            </button>
        </div>
    </form>
</div>

<!-- Container 1: Table View -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>الصورة</th>
                    <th>اسم القماش والخامة</th>
                    <th>التصنيف</th>
                    <th>اللون</th>
                    <th>سعر المتر</th>
                    <th>المخزون المتوفر</th>
                    <th>حالة التوفر</th>
                    <th style="text-align: center;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fabrics)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد أقمشة مدرجة تطابق معايير البحث.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fabrics as $f): ?>
                        <tr data-href="edit-fabric.php?id=<?= $f['id'] ?>" class="row-clickable">
                            <td style="width: 50px;">
                                <div style="width: 40px; height: 40px; border-radius: 6px; overflow: hidden; background: #E2E8F0; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($f['image_path'])): ?>
                                        <img src="<?= uploadUrl('fabrics/' . $f['image_path']) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <span style="font-size: 0.72rem; color: #94A3B8;">خامة</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($f['name']) ?></strong>
                                <div style="font-size: 0.72rem; color: #64748B;"><?= htmlspecialchars($f['fabric_type'] ?? '') ?></div>
                            </td>
                            <td><?= htmlspecialchars($f['category_name'] ?? 'خامة عامة') ?></td>
                            <td><?= htmlspecialchars($f['color'] ?? '—') ?></td>
                            <td><strong style="color: #059669;"><?= formatPrice((float)$f['price_per_meter']) ?></strong></td>
                            <td>
                                <strong style="color: <?= (float)$f['available_meters'] < 10 ? '#DC2626' : '#1E293B' ?>;">
                                    <?= number_format((float)$f['available_meters'], 1) ?> م
                                </strong>
                            </td>
                            <td>
                                <?php if ($f['is_available'] && (float)$f['available_meters'] > 0): ?>
                                    <span style="color: #059669; font-weight: 700;">متاح للطلب</span>
                                <?php else: ?>
                                    <span style="color: #DC2626; font-weight: 700;">غير متاح / نفد</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: inline-flex; gap: 0.35rem;" onclick="event.stopPropagation();">
                                    <a href="edit-fabric.php?id=<?= $f['id'] ?>" class="btn-icon-only btn-sm" title="تعديل تفاصيل القماش">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف هذا القماش نهائياً من متجرك؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_fabric">
                                        <input type="hidden" name="fabric_id" value="<?= $f['id'] ?>">
                                        <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف القماش">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Container 2: Cards Grid View -->
<div id="viewCardsContainer" style="display: none; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.15rem;">
    <?php if (empty($fabrics)): ?>
        <div class="detail-panel" style="grid-column: 1 / -1; text-align: center; padding: 2.5rem; color: #94A3B8;">
            لا توجد أقمشة مدرجة تطابق معايير البحث.
        </div>
    <?php else: ?>
        <?php foreach ($fabrics as $f): ?>
            <div class="detail-panel" style="display: flex; flex-direction: column; overflow: hidden;">
                <div style="height: 160px; background: #F1F5F9; position: relative;">
                    <?php if (!empty($f['image_path'])): ?>
                        <img src="<?= uploadUrl('fabrics/' . $f['image_path']) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #94A3B8;">
                            <i class="fas fa-scroll" style="font-size: 2.5rem;"></i>
                        </div>
                    <?php endif; ?>
                    <span style="position: absolute; top: 0.5rem; right: 0.5rem; background: rgba(15, 23, 42, 0.75); color: #FFF; font-size: 0.7rem; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                        <?= htmlspecialchars($f['category_name'] ?? 'خامة عامة') ?>
                    </span>
                </div>
                <div class="detail-panel-body" style="padding: 1rem; flex: 1;">
                    <h4 style="margin: 0 0 0.4rem; font-size: 0.95rem; font-weight: 800; color: #0F172A;"><?= htmlspecialchars($f['name']) ?></h4>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.4rem;">
                        <span style="color: #64748B;">سعر المتر:</span>
                        <strong style="color: #059669;"><?= formatPrice((float)$f['price_per_meter']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem;">
                        <span style="color: #64748B;">المخزون المتوفر:</span>
                        <strong style="color: <?= (float)$f['available_meters'] < 10 ? '#DC2626' : '#1E293B' ?>;">
                            <?= number_format((float)$f['available_meters'], 1) ?> متر
                        </strong>
                    </div>
                </div>
                <div style="padding: 0.65rem 1rem; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: <?= ($f['is_available'] && (float)$f['available_meters'] > 0) ? '#059669' : '#DC2626' ?>;">
                        <?= ($f['is_available'] && (float)$f['available_meters'] > 0) ? 'متاح للطلب' : 'غير متاح / نفد' ?>
                    </span>
                    <div style="display: inline-flex; gap: 0.35rem;">
                        <a href="edit-fabric.php?id=<?= $f['id'] ?>" class="btn-icon-only btn-sm" title="تعديل تفاصيل القماش">
                            <i class="fas fa-pen-to-square"></i>
                        </a>
                        <form method="POST" action="" onsubmit="return confirm('تأكيد حذف هذا القماش نهائياً؟');" style="margin: 0;"> <?= getCsrfField() ?>
                            <input type="hidden" name="action" value="delete_fabric">
                            <input type="hidden" name="fabric_id" value="<?= $f['id'] ?>">
                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف القماش">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

