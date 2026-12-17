<?php
/**
 * AROVA — Fabric Shop Portal: Inventory Management
 * Stock balance, meters adjustments, low-stock warnings
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Quick Stock Adjustments
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_stock') {
    $fabId = (int)($_POST['fabric_id'] ?? 0);
    $newMeters = (float)($_POST['new_meters'] ?? 0);
    if ($fabId > 0 && $newMeters >= 0) {
        $upd = $db->prepare("UPDATE fabrics SET available_meters = ?, is_available = IF(? > 0, 1, 0) WHERE id = ? AND shop_id = ?");
        $upd->execute([$newMeters, $newMeters, $fabId, $shopId]);
        logAdminActivity($db, $userId, 'stock_adjust', "تعديل رصيد القماش #{$fabId} إلى {$newMeters} متر");
        $_SESSION['flash_success'] = 'تم تحديث رصيد المخزون بنجاح!';
    }
    header("Location: inventory.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$stockFilter = trim($_GET['stock'] ?? '');

$sql = "
    SELECT f.*, fc.name AS category_name,
           (SELECT COALESCE(SUM(of.meters_ordered), 0) FROM order_fabrics of WHERE of.fabric_id = f.id AND of.status IN ('sent_to_tailor', 'received_by_tailor')) AS total_meters_sold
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
if ($stockFilter === 'out') {
    $sql .= " AND f.available_meters <= 0";
} elseif ($stockFilter === 'low') {
    $sql .= " AND f.available_meters > 0 AND f.available_meters < 10";
} elseif ($stockFilter === 'available') {
    $sql .= " AND f.available_meters >= 10";
}

$sql .= " ORDER BY f.available_meters ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$fabrics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$lowStockCount = 0;
$outOfStockCount = 0;
$totalMeters = 0;
foreach ($fabrics as $f) {
    $m = (float)$f['available_meters'];
    $totalMeters += $m;
    if ($m <= 0) $outOfStockCount++;
    elseif ($m < 10) $lowStockCount++;
}

$activeMenu = 'inventory';
$pageTitle = 'إدارة وجرد مخزون الأقمشة';
$pageSubtitle = 'متابعة رصيد الأمتار المتوفرة، تنبيهات قرب النفاد، وإعادة ضبط المخزون';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الأقمشة', 'url' => 'fabrics.php'],
    ['title' => 'جرد المخزون', 'url' => '']
];

$pageActions = '
    <a href="add-fabric.php" class="btn-icon-only btn-primary" title="إضافة قماش جديد"><i class="fas fa-plus"></i></a>
    <a href="inventory.php" class="btn-icon-only" title="تحديث البيانات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Metric Stats Grid -->
<div class="stats-grid" style="margin-bottom: 1.25rem;">
    <div class="stat-box">
        <div class="stat-title">إجمالي الأمتار بالمستودع</div>
        <div class="stat-value" style="color: #059669;"><?= number_format($totalMeters, 1) ?> م</div>
        <div class="stat-desc">رصيد الأمتار الكلي لجميع الأصناف</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">خامات شارف رصيدها على النفاد</div>
        <div class="stat-value" style="color: #D97706;"><?= $lowStockCount ?></div>
        <div class="stat-desc">رصيدها أقل من 10 أمتار</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">خامات نفدت تماماً</div>
        <div class="stat-value" style="color: #DC2626;"><?= $outOfStockCount ?></div>
        <div class="stat-desc">غير متاحة للطلب حالياً (0 متر)</div>
    </div>
</div>

<!-- Search & Filter Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث باسم القماش، نوع الخامة، أو اللون..." value="<?= htmlspecialchars($search) ?>" style="padding-right: 32px;">
        </div>

        <div style="width: 180px;">
            <select name="stock" class="form-control" onchange="this.form.submit()">
                <option value="">كافة مستويات المخزون</option>
                <option value="available" <?= $stockFilter === 'available' ? 'selected' : '' ?>>متوفر وكافٍ</option>
                <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>منخفض وقارب النفاد</option>
                <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>منتهي الرصيد (0 م)</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
        <?php if ($search !== '' || $stockFilter !== ''): ?>
            <a href="inventory.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="detail-panel-header">
        <h3 class="detail-panel-title">
            <i class="fas fa-boxes-stacked" style="color: #059669;"></i>
            <span>كشف جرد الأمتار الحالية للخامات</span>
        </h3>
        <span style="font-size: 0.75rem; color: #64748B;"><?= count($fabrics) ?> أصناف مسجلة</span>
    </div>

    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>الصورة</th>
                    <th>اسم القماش</th>
                    <th>التصنيف</th>
                    <th>سعر المتر</th>
                    <th>المخزون المتوفر</th>
                    <th>إجمالي الأمتار المباعة</th>
                    <th>الحالة</th>
                    <th style="text-align: center;">تعديل الرصيد السريع</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fabrics)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد أصناف تطابق البحث.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fabrics as $f): 
                        $m = (float)$f['available_meters'];
                    ?>
                        <tr>
                            <td style="width: 45px;">
                                <div style="width: 38px; height: 38px; border-radius: 6px; overflow: hidden; background: #F1F5F9; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($f['image_path'])): ?>
                                        <img src="<?= uploadUrl('fabrics/' . $f['image_path']) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <span style="font-size: 0.72rem; color: #94A3B8;">خامة</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($f['name']) ?></strong>
                                <div style="font-size: 0.72rem; color: #64748B;"><?= htmlspecialchars($f['color'] ?? '') ?></div>
                            </td>
                            <td><?= htmlspecialchars($f['category_name'] ?? 'خامة عامة') ?></td>
                            <td><strong style="color: #059669;"><?= formatPrice((float)$f['price_per_meter']) ?></strong></td>
                            <td>
                                <strong style="color: <?= $m <= 0 ? '#DC2626' : ($m < 10 ? '#D97706' : '#1E293B') ?>; font-size: 0.95rem;">
                                    <?= number_format($m, 1) ?> م
                                </strong>
                            </td>
                            <td><?= number_format((float)$f['total_meters_sold'], 1) ?> م</td>
                            <td>
                                <?php if ($m <= 0): ?>
                                    <span style="color: #DC2626; font-weight: 700;">منتهي الرصيد</span>
                                <?php elseif ($m < 10): ?>
                                    <span style="color: #D97706; font-weight: 700;">منخفض وقارب النفاد</span>
                                <?php else: ?>
                                    <span style="color: #059669; font-weight: 700;">متوفر وكافٍ</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" action="" style="display: inline-flex; gap: 0.35rem; align-items: center;" onsubmit="return confirm('تأكيد تحديث رصيد أمتار هذا القماش؟');"> <?= getCsrfField() ?>
                                    <input type="hidden" name="action" value="adjust_stock">
                                    <input type="hidden" name="fabric_id" value="<?= $f['id'] ?>">
                                    <input type="number" step="0.5" min="0" name="new_meters" value="<?= $m ?>" class="form-control" style="width: 80px; padding: 0.25rem 0.45rem; text-align: center; font-size: 0.8rem; font-weight: 700;">
                                    <button type="submit" class="btn-icon-only btn-sm btn-success" title="حفظ وتحديث الرصيد">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

