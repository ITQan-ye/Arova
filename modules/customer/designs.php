<?php
/**
 * AROVA — Customer Portal: Internal Designs Catalog
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'designs';
$pageTitle = 'معرض تصاميم الأزياء';
$pageSubtitle = 'تصفحي تشكيلة الفساتين والعبايات المصممة من قبل أمهر الخياطين واطلبي تفصيلها';
$breadcrumbs = [
    ['title' => 'التصاميم', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// Filter & Search
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$where = ["d.is_active = 1"];
$params = [];

if ($search !== '') {
    $where[] = "(d.title LIKE :search OR d.description LIKE :search OR t.shop_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($categoryFilter !== '') {
    $where[] = "d.category = :category";
    $params['category'] = $categoryFilter;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT d.*, t.shop_name AS tailor_name, t.city AS tailor_city
    FROM designs d
    LEFT JOIN tailors t ON d.tailor_id = t.id
    WHERE {$whereClause}
    ORDER BY d.id DESC
");
$stmt->execute($params);
$designs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Distinct Categories
$categories = $db->query("SELECT DISTINCT category FROM designs WHERE is_active = 1 AND category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- Filter Toolbar -->
<div class="detail-panel" style="margin-bottom: 1.5rem;">
    <div class="detail-panel-body" style="padding: 1rem;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 2; min-width: 220px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="بحث باسم الموديل أو الخياط..." class="form-control" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
            </div>

            <div style="flex: 1; min-width: 160px;">
                <select name="category" class="form-control searchable-select" style="width: 100%;">
                    <option value="">-- كل التصنيفات --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.88rem;">
                    <i class="fas fa-filter"></i>
                </button>
                <?php if ($search !== '' || $categoryFilter !== ''): ?>
                    <a href="designs.php" class="btn btn-outline-secondary" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" title="إعادة ضبط">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Designs Grid -->
<?php if (empty($designs)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-layer-group" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <p style="margin: 0; font-weight: 600;">لم يتم العثور على أي تصاميم تطابق خيارات البحث</p>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.25rem;">
        <?php foreach ($designs as $d): ?>
            <div class="detail-panel" style="margin-bottom: 0; display: flex; flex-direction: column; overflow: hidden;">
                <div style="position: relative;">
                    <img src="<?= htmlspecialchars(designImageUrl($d['primary_image'])) ?>" 
                         alt="<?= htmlspecialchars($d['title'] ?? '') ?>" 
                         style="width: 100%; height: 260px; object-fit: cover; background: #F8FAFC;"
                         onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                    <span class="badge badge-primary" style="position: absolute; top: 12px; right: 12px; font-size: 0.75rem;">
                        <?= htmlspecialchars($d['category']) ?>
                    </span>
                </div>

                <div class="detail-panel-body" style="flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h3 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin: 0 0 0.35rem;">
                            <?= htmlspecialchars($d['title']) ?>
                        </h3>
                        <div style="font-size: 0.85rem; color: #64748B; margin-bottom: 0.5rem;">
                            <i class="fas fa-scissors"></i> <?= htmlspecialchars($d['tailor_name'] ?: 'خياط ') ?> (<?= htmlspecialchars($d['tailor_city'] ?? '') ?>)
                        </div>
                        <?php if (!empty($d['estimated_days'])): ?>
                            <div style="font-size: 0.8rem; color: #64748B; margin-bottom: 0.75rem;">
                                <i class="fas fa-clock"></i> مدة التنفيذ التقريبية: <?= (int)$d['estimated_days'] ?> أيام
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.75rem; margin-top: 0.75rem;">
                        <div style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary);">
                            <?= formatPrice($d['base_price']) ?>
                        </div>
                        <div style="display: flex; gap: 0.35rem;">
                            <a href="design-details.php?id=<?= $d['id'] ?>" class="btn btn-outline-secondary btn-sm" title="تفاصيل التصميم">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="create-order.php?design_id=<?= $d['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> تفصيل
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

