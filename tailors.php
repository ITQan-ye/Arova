<?php
/**
 * AROVA — Browse Tailors Directory
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = ' الخياطين والخياطين';
$activeNav = 'tailors';

$db = getDBConnection();

$city = trim($_GET['city'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT t.id, t.shop_name, t.city, t.address, t.specialization, t.years_of_experience, t.bio, t.rating_avg, t.rating_count, t.is_verified, u.full_name, u.avatar
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE t.is_verified = 1
";
$params = [];

if ($city !== '') {
    $sql .= " AND t.city = :city";
    $params['city'] = $city;
}

if ($search !== '') {
    $sql .= " AND (t.shop_name LIKE :search OR t.specialization LIKE :search OR u.full_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

$sql .= " ORDER BY t.rating_avg DESC, t.years_of_experience DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$tailors = $stmt->fetchAll();

// Available cities
$cityStmt = $db->query("SELECT DISTINCT city FROM tailors WHERE city IS NOT NULL AND city != ''");
$cities = $cityStmt->fetchAll(PDO::FETCH_COLUMN);

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => ' الخياطين والخياطين', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <!-- Search & Filter Toolbar -->
        <form method="GET" action="<?= getBaseUrl('tailors.php') ?>" class="filter-toolbar">
            <div class="search-input-box">
                <i class="fa-solid fa-magnifying-glass search-icon-pos"></i>
                <input type="text" name="search" placeholder="ابحثي باسم الخياط، التخصص، أو الخياط..." value="<?= htmlspecialchars($search) ?>">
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
                        <option value="تعز" <?= $city === 'تعز' ? 'selected' : '' ?>>تعز</option>
                    <?php endif; ?>
                </select>

                <?php if ($search !== '' || $city !== ''): ?>
                    <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-outline" style="font-size: 0.85rem; padding: 0.55rem 1rem;">إعادة تعيين</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Tailors Grid -->
        <?php if (!empty($tailors)): ?>
            <div class="card-grid">
                <?php foreach ($tailors as $t): ?>
                    <a href="<?= getBaseUrl('tailor-profile.php?id=' . $t['id']) ?>" class="catalog-card card-clickable">
                        <div class="tailor-card-header">
                            <div class="tailor-avatar-circle">
                                <?= mb_substr($t['shop_name'], 0, 1, 'UTF-8') ?>
                            </div>
                            <div class="tailor-header-info">
                                <h3><?= htmlspecialchars($t['shop_name']) ?></h3>
                                <div class="tailor-city-badge">
                                    <i class="fa-solid fa-location-dot" style="font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?= htmlspecialchars($t['city']) ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700; margin-bottom: 0.35rem;">
                                <?= htmlspecialchars($t['specialization'] ?: 'أزياء نسائية راقية') ?>
                            </div>
                            <p style="font-size: 0.88rem; color: var(--color-text-muted); line-height: 1.6; margin-bottom: 0.75rem; flex: 1;">
                                <?= htmlspecialchars(mb_strimwidth($t['bio'] ?? 'خياط موثق لتقديم خدمات الخياطة والتفصيل النسائي الاحترافي وفق أعلى معايير الجودة والاتقان.', 0, 110, '...')) ?>
                            </p>
                            <div class="tailor-stats-row">
                                <div>
                                    <div class="tailor-stat-val"><?= number_format($t['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i></div>
                                    <div class="tailor-stat-lbl">التقييم (<?= (int)$t['rating_count'] ?>)</div>
                                </div>
                                <div>
                                    <div class="tailor-stat-val"><?= (int)$t['years_of_experience'] ?> سنة</div>
                                    <div class="tailor-stat-lbl">سنوات الخبرة</div>
                                </div>
                            </div>
                            <div style="margin-top: auto; padding-top: 0.75rem;">
                                <span class="btn btn-outline" style="width: 100%; display: block; text-align: center;">استعراض الملف والأعمال</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-scissors" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">لا يوجد خياطون مطابقون لمعايير البحث</h3>
                <p class="empty-state-text">يرجى تعديل خيارات البحث أو المدينة المختارة للاطلاع على قائمة الخياطين المسجلين.</p>
                <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-primary">إعادة تعيين البحث</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

