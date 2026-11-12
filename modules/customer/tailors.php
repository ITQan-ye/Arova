<?php
/**
 * AROVA — Customer Portal: Tailors Directory
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'tailors';
$pageTitle = ' الخياطين والخياطين';
$pageSubtitle = 'استكشفي نخبة الخياطين والخياطين الحرفية في منطقتكِ';
$breadcrumbs = [
    ['title' => 'الخياطون', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// Search & Filters
$search = trim($_GET['search'] ?? '');
$cityFilter = trim($_GET['city'] ?? '');
$specFilter = trim($_GET['spec'] ?? '');

$where = ["u.status = 'active'"];
$params = [];

if ($search !== '') {
    $where[] = "(t.shop_name LIKE :search OR t.city LIKE :search OR t.specialization LIKE :search OR t.bio LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($cityFilter !== '') {
    $where[] = "t.city = :city";
    $params['city'] = $cityFilter;
}

if ($specFilter !== '') {
    $where[] = "t.specialization LIKE :spec";
    $params['spec'] = '%' . $specFilter . '%';
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT t.*, u.full_name AS owner_name, u.avatar AS user_avatar
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE {$whereClause}
    ORDER BY t.rating_avg DESC, t.id DESC
");
$stmt->execute($params);
$tailors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Distinct cities for filter
$cities = $db->query("SELECT DISTINCT city FROM tailors WHERE city IS NOT NULL AND city != '' ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- Filter Toolbar -->
<div class="detail-panel" style="margin-bottom: 1.5rem;">
    <div class="detail-panel-body" style="padding: 1rem;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 2; min-width: 200px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="بحث باسم الخياط، الخياط، أو التخصص..." class="form-control" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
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
                <?php if ($search !== '' || $cityFilter !== '' || $specFilter !== ''): ?>
                    <a href="tailors.php" class="btn btn-outline-secondary" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" title="إعادة ضبط">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Tailors Grid -->
<?php if (empty($tailors)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-scissors" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <p style="margin: 0; font-weight: 600;">لم يتم العثور على خياطين يطابقون خيارات البحث</p>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem;">
        <?php foreach ($tailors as $t): 
            $tImg = tailorImageUrl($t['shop_image'] ?: ($t['user_avatar'] ?? ''));
        ?>
            <div class="detail-panel" style="margin-bottom: 0; display: flex; flex-direction: column; overflow: hidden;">
                <div class="detail-panel-header" style="background: #F8FAFC;">
                    <div class="detail-panel-title">
                        <i class="fas fa-scissors" style="color: var(--color-primary);"></i>
                        <span><?= htmlspecialchars($t['shop_name']) ?></span>
                    </div>
                    <div>
                        <span style="font-weight: 700; color: #D97706; font-size: 0.9rem;">
                            <i class="fas fa-star" style="color: #F59E0B;"></i> <?= number_format($t['rating_avg'] ?? 5, 1) ?>
                        </span>
                    </div>
                </div>

                <div class="detail-panel-body" style="flex: 1;">
                    <div style="display: flex; gap: 0.85rem; align-items: flex-start; margin-bottom: 0.85rem;">
                        <div style="width: 68px; height: 68px; border-radius: 50%; overflow: hidden; background: #fff; border: 2px solid var(--color-primary); flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                            <img src="<?= htmlspecialchars($tImg) ?>" 
                                 alt="<?= htmlspecialchars($t['shop_name']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='<?= asset('img/fashion2.png') ?>';">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 0.85rem; color: #64748B; margin-bottom: 0.25rem;">
                                <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($t['city'] ?? '') ?> — <?= htmlspecialchars($t['address'] ?? '') ?>
                            </div>
                            <div style="font-size: 0.84rem; color: #1E293B; margin-bottom: 0.25rem;">
                                <strong>التخصص:</strong> <?= htmlspecialchars($t['specialization'] ?: 'فساتين سهرة وأزياء راقية') ?>
                            </div>
                            <?php if (!empty($t['years_of_experience'])): ?>
                                <div style="font-size: 0.8rem; color: #64748B;">
                                    <i class="fas fa-award" style="color: var(--color-gold);"></i> خبرة: <?= (int)$t['years_of_experience'] ?> سنوات
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($t['bio'])): ?>
                        <p style="font-size: 0.84rem; color: #475569; line-height: 1.5; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= htmlspecialchars($t['bio']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div style="padding: 0.85rem 1.25rem; background: #F8FAFC; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <a href="tailor-details.php?id=<?= $t['id'] ?>" class="btn btn-outline-secondary btn-sm" style="flex: 1; text-align: center;">
                        <i class="fas fa-eye"></i> الملف التعريفي
                    </a>
                    <a href="create-order.php?tailor_id=<?= $t['id'] ?>" class="btn btn-primary btn-sm" style="flex: 1; text-align: center;">
                        <i class="fas fa-plus"></i> تفصيل معه
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

