<?php
/**
 * AROVA — Customer Portal: Fabrics Catalog
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'fabrics';
$pageTitle = 'معرض الأقمشة والخامات';
$pageSubtitle = 'اختاري أرقى خامات الحرير، الكريب، والدانتيل لتفصيل فستانكِ';
$breadcrumbs = [
    ['title' => 'الأقمشة', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// Context: Selecting fabric for an existing order?
$targetOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$targetOrder = null;
if ($targetOrderId > 0) {
    $tStmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
    $tStmt->execute([$targetOrderId, $customerId]);
    $targetOrder = $tStmt->fetch(PDO::FETCH_ASSOC);
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$shopFilter = !empty($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
$typeFilter = trim($_GET['type'] ?? '');

$where = ["f.is_available = 1"];
$params = [];

if ($search !== '') {
    $where[] = "(f.name LIKE :search OR f.fabric_type LIKE :search OR f.color LIKE :search OR fs.shop_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($shopFilter > 0) {
    $where[] = "f.shop_id = :shop_id";
    $params['shop_id'] = $shopFilter;
}

if ($typeFilter !== '') {
    $where[] = "f.fabric_type = :type";
    $params['type'] = $typeFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT f.*, fs.shop_name, fs.city AS shop_city
    FROM fabrics f
    JOIN fabric_shops fs ON f.shop_id = fs.id
    WHERE {$whereClause}
    ORDER BY f.id DESC
");
$stmt->execute($params);
$fabrics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Distinct Types & Shops for dropdowns
$types = $db->query("SELECT DISTINCT fabric_type FROM fabrics WHERE is_available = 1 AND fabric_type IS NOT NULL AND fabric_type != '' ORDER BY fabric_type ASC")->fetchAll(PDO::FETCH_COLUMN);
$shops = $db->query("SELECT id, shop_name FROM fabric_shops ORDER BY shop_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Target Order Context Alert -->
<?php if ($targetOrder): ?>
    <div class="action-alert" style="background: #ECFDF5; border-color: #A7F3D0; border-right-color: #10B981;">
        <div class="action-alert-content">
            <i class="fas fa-scroll" style="color: #059669;"></i>
            <div>
                <strong>اختيار قماش للطلب رقم <?= htmlspecialchars($targetOrder['order_number']) ?> (<?= htmlspecialchars($targetOrder['item_type']) ?>):</strong>
                تصفحي الأقمشة أدناه واضغطي "اختيار للطلب" لربط الخامة مباشرة بالطلب وشحنها للخياط.
            </div>
        </div>
        <a href="order-details.php?id=<?= $targetOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">العودة للطلب</a>
    </div>
<?php endif; ?>

<!-- Filter Toolbar -->
<div class="detail-panel" style="margin-bottom: 1.5rem;">
    <div class="detail-panel-body" style="padding: 1rem;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <?php if ($targetOrderId > 0): ?>
                <input type="hidden" name="order_id" value="<?= $targetOrderId ?>">
            <?php endif; ?>

            <div style="flex: 2; min-width: 200px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="بحث باسم القماش، اللون، أو المتجر..." class="form-control" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
            </div>

            <div style="flex: 1; min-width: 150px;">
                <select name="type" class="form-control searchable-select" style="width: 100%;">
                    <option value="">-- كل الخامات --</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 150px;">
                <select name="shop_id" class="form-control searchable-select" style="width: 100%;">
                    <option value="0">-- جميع المتاجر --</option>
                    <?php foreach ($shops as $sh): ?>
                        <option value="<?= $sh['id'] ?>" <?= $shopFilter == $sh['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sh['shop_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.88rem;">
                    <i class="fas fa-filter"></i>
                </button>
                <?php if ($search !== '' || $typeFilter !== '' || $shopFilter > 0): ?>
                    <a href="fabrics.php<?= $targetOrderId ? '?order_id=' . $targetOrderId : '' ?>" class="btn btn-outline-secondary" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" title="إعادة ضبط">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Fabrics Grid -->
<?php if (empty($fabrics)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-scroll" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <p style="margin: 0; font-weight: 600;">لم يتم العثور على أي أقمشة تطابق معايير البحث</p>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.25rem;">
        <?php foreach ($fabrics as $f): ?>
            <div class="detail-panel" style="margin-bottom: 0; display: flex; flex-direction: column; overflow: hidden;">
                <div style="position: relative;">
                    <img src="<?= htmlspecialchars(fabricImageUrl($f['image_path'])) ?>" 
                         alt="<?= htmlspecialchars($f['name']) ?>" 
                         style="width: 100%; height: 200px; object-fit: cover; background: #F8FAFC;"
                         onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                    <span class="badge badge-info" style="position: absolute; top: 10px; right: 10px; font-size: 0.72rem;">
                        <?= htmlspecialchars($f['fabric_type']) ?>
                    </span>
                </div>

                <div class="detail-panel-body" style="flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h3 style="font-size: 1rem; font-weight: 700; color: #1E293B; margin: 0 0 0.35rem;">
                            <?= htmlspecialchars($f['name']) ?>
                        </h3>
                        <div style="font-size: 0.8rem; color: #64748B; margin-bottom: 0.25rem;">
                            اللون: <strong><?= htmlspecialchars($f['color']) ?></strong>
                        </div>
                        <div style="font-size: 0.8rem; color: #64748B; margin-bottom: 0.5rem;">
                            <i class="fas fa-store"></i> المتجر: <?= htmlspecialchars($f['shop_name']) ?> (<?= htmlspecialchars($f['shop_city']) ?>)
                        </div>
                    </div>

                    <div style="border-top: 1px solid #F1F5F9; padding-top: 0.75rem; margin-top: 0.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <div style="font-weight: 800; color: #059669; font-size: 1.1rem;">
                                <?= formatPrice($f['price_per_meter']) ?> / متر
                            </div>
                            <small style="color: #94A3B8;">متوفر: <?= (float)$f['available_meters'] ?> م</small>
                        </div>

                        <div style="display: flex; gap: 0.35rem;">
                            <a href="fabric-details.php?id=<?= $f['id'] ?><?= $targetOrderId ? '&order_id=' . $targetOrderId : '' ?>" class="btn btn-outline-secondary btn-sm" style="flex: 1; text-align: center;">
                                تفاصيل
                            </a>
                            <?php if ($targetOrderId > 0): ?>
                                <a href="select-fabric.php?fabric_id=<?= $f['id'] ?>&order_id=<?= $targetOrderId ?>" class="btn btn-primary btn-sm" style="flex: 1; text-align: center; background: #059669; border-color: #059669;">
                                    اختيار للطلب
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

