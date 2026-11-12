<?php
/**
 * AROVA — Customer Portal: Fabric Shops Directory
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'fabric-shops';
$pageTitle = 'متاجر الأقمشة والشراكات';
$pageSubtitle = 'شراكات مع أرقى متاجر وموردي الأقمشة الفاخرة لتوفير أقمشتكِ وشحنها مباشرة للخياط';
$breadcrumbs = [
    ['title' => 'متاجر الأقمشة', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

$search = trim($_GET['search'] ?? '');
$cityFilter = trim($_GET['city'] ?? '');

$where = ["u.status = 'active'"];
$params = [];

if ($search !== '') {
    $where[] = "(fs.shop_name LIKE :search OR fs.city LIKE :search OR fs.address LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($cityFilter !== '') {
    $where[] = "fs.city = :city";
    $params['city'] = $cityFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT fs.*, u.full_name AS owner_name, u.avatar AS user_avatar,
           (SELECT COUNT(*) FROM fabrics f WHERE f.shop_id = fs.id AND f.is_available = 1) AS fabric_count
    FROM fabric_shops fs
    JOIN users u ON fs.user_id = u.id
    WHERE {$whereClause}
    ORDER BY fs.rating_avg DESC, fs.id DESC
");
$stmt->execute($params);
$shops = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cities = $db->query("SELECT DISTINCT city FROM fabric_shops WHERE city IS NOT NULL AND city != '' ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="detail-panel" style="margin-bottom: 1.5rem;">
    <div class="detail-panel-body" style="padding: 1rem;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 2; min-width: 220px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="بحث باسم متجر الأقمشة أو المدينة..." class="form-control" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
            </div>

            <div style="flex: 1; min-width: 150px;">
                <select name="city" class="form-control searchable-select" style="width: 100%;">
                    <option value="">-- كل المدن --</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $cityFilter === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.88rem;">
                    <i class="fas fa-filter"></i>
                </button>
                <?php if ($search !== '' || $cityFilter !== ''): ?>
                    <a href="fabric-shops.php" class="btn btn-outline-secondary" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" title="إعادة ضبط">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if (empty($shops)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-store" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <p style="margin: 0; font-weight: 600;">لم يتم العثور على أي متاجر تطابق خيارات البحث</p>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.25rem;">
        <?php foreach ($shops as $s): 
            $sImg = shopImageUrl($s['shop_image'] ?: ($s['user_avatar'] ?? ''));
        ?>
            <div class="detail-panel" style="margin-bottom: 0; display: flex; flex-direction: column; overflow: hidden;">
                <div class="detail-panel-header" style="background: #F8FAFC;">
                    <div class="detail-panel-title">
                        <i class="fas fa-store" style="color: #059669;"></i>
                        <span><?= htmlspecialchars($s['shop_name']) ?></span>
                    </div>
                    <div>
                        <span style="font-weight: 700; color: #D97706; font-size: 0.9rem;">
                            <i class="fas fa-star" style="color: #F59E0B;"></i> <?= number_format($s['rating_avg'] ?? 5, 1) ?>
                        </span>
                    </div>
                </div>

                <div class="detail-panel-body" style="flex: 1;">
                    <div style="display: flex; gap: 0.85rem; align-items: center; margin-bottom: 0.85rem;">
                        <div style="width: 64px; height: 64px; border-radius: 8px; overflow: hidden; background: #fff; border: 2px solid #059669; flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                            <img src="<?= htmlspecialchars($sImg) ?>" 
                                 alt="<?= htmlspecialchars($s['shop_name']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='<?= asset('img/logo.png') ?>';">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 0.85rem; color: #64748B; margin-bottom: 0.25rem;">
                                <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($s['city'] ?? '') ?> — <?= htmlspecialchars($s['address'] ?? '') ?>
                            </div>
                            <div style="font-size: 0.82rem; color: #475569;">
                                <i class="fas fa-scroll" style="color: #059669;"></i> عدد الأقمشة المتوفرة: <strong><?= (int)$s['fabric_count'] ?> خامة</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="padding: 0.85rem 1.25rem; background: #F8FAFC; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <a href="fabric-shop-details.php?id=<?= $s['id'] ?>" class="btn btn-outline-secondary btn-sm" style="flex: 1; text-align: center;">
                        <i class="fas fa-eye"></i> تفاصيل المتجر
                    </a>
                    <a href="fabrics.php?shop_id=<?= $s['id'] ?>" class="btn btn-primary btn-sm" style="flex: 1; text-align: center; background: #059669; border-color: #059669;">
                        <i class="fas fa-scroll"></i> تصفح الأقمشة
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

