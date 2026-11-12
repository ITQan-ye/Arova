<?php
/**
 * AROVA — Browse Fabric Shops Directory
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = ' متاجر الأقمشة';
$activeNav = 'shops';

$db = getDBConnection();

$city = trim($_GET['city'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT s.id, s.shop_name, s.city, s.address, s.contact_person, s.rating_avg, s.rating_count, s.is_verified, u.full_name, u.phone_number
    FROM fabric_shops s
    JOIN users u ON s.user_id = u.id
    WHERE s.is_verified = 1
";
$params = [];

if ($city !== '') {
    $sql .= " AND s.city = :city";
    $params['city'] = $city;
}

if ($search !== '') {
    $sql .= " AND (s.shop_name LIKE :search OR s.city LIKE :search OR u.full_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

$sql .= " ORDER BY s.rating_avg DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$shops = $stmt->fetchAll();

// Available cities
$cityStmt = $db->query("SELECT DISTINCT city FROM fabric_shops WHERE city IS NOT NULL AND city != ''");
$cities = $cityStmt->fetchAll(PDO::FETCH_COLUMN);

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'متاجر الأقمشة', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <!-- Search & Filter Toolbar -->
        <form method="GET" action="<?= getBaseUrl('fabric-shops.php') ?>" class="filter-toolbar">
            <div class="search-input-box">
                <i class="fa-solid fa-magnifying-glass search-icon-pos"></i>
                <input type="text" name="search" placeholder="ابحثي باسم متجر الأقمشة أو المدينة..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filter-selects-group">
                <select name="city" class="filter-select" onchange="this.form.submit()">
                    <option value="">كافة المدن</option>
                    <?php if (!empty($cities)): ?>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="صنعاء" <?= $city === 'صنعاء' ? 'selected' : '' ?>>صنعاء</option>
                        <option value="عدن" <?= $city === 'عدن' ? 'selected' : '' ?>>عدن</option>
                    <?php endif; ?>
                </select>

                <?php if ($search !== '' || $city !== ''): ?>
                    <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-outline" style="font-size: 0.85rem; padding: 0.55rem 1rem;">إعادة تعيين</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Shops Grid -->
        <?php if (!empty($shops)): ?>
            <div class="card-grid">
                <?php foreach ($shops as $shop): ?>
                    <a href="<?= getBaseUrl('shop-details.php?id=' . $shop['id']) ?>" class="catalog-card card-clickable">
                        <div class="tailor-card-header">
                            <div class="tailor-avatar-circle" style="background-color: #E1F5FE; border-color: #B3E5FC; color: #0288D1;">
                                <?= mb_substr($shop['shop_name'], 0, 1, 'UTF-8') ?>
                            </div>
                            <div class="tailor-header-info">
                                <h3><?= htmlspecialchars($shop['shop_name']) ?></h3>
                                <div class="tailor-city-badge">
                                    <i class="fa-solid fa-location-dot" style="font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?= htmlspecialchars($shop['city']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <p style="font-size: 0.88rem; color: var(--color-text-muted); line-height: 1.6; margin-bottom: 0.75rem; flex: 1;">
                                <?= htmlspecialchars($shop['address'] ?: 'متجر موثق لتوفير أحدث تشكيلات الأقمشة النسائية للأفراح والمناسبات.') ?>
                            </p>
                            <div class="tailor-stats-row">
                                <div>
                                    <div class="tailor-stat-val"><?= number_format($shop['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i></div>
                                    <div class="tailor-stat-lbl">التقييم (<?= (int)$shop['rating_count'] ?>)</div>
                                </div>
                                <div>
                                    <div class="tailor-stat-val" style="color: var(--color-success);">موثق</div>
                                    <div class="tailor-stat-lbl">التوثيق</div>
                                </div>
                            </div>
                            <div style="margin-top: auto; padding-top: 0.75rem;">
                                <span class="btn btn-outline" style="width: 100%; display: block; text-align: center;">استعراض الأقمشة المتاحة</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-store" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">لا توجد متاجر أقمشة مطابقة</h3>
                <p class="empty-state-text">يرجى تجربة البحث باسم آخر أو إزالة التصفية لمشاهدة جميع المتاجر المسجلة.</p>
                <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-primary">إعادة تعيين البحث</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

