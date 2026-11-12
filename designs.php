<?php
/**
 * AROVA — Browse Designs Catalog Grouped by Category with Mobile Swipe Carousels
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'التصاميم والأزياء';
$activeNav = 'designs';

$db = getDBConnection();

$category = trim($_GET['category'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');

$sql = "
    SELECT d.id, d.title, d.category, d.description, d.base_price, d.estimated_days, d.primary_image, t.id AS tailor_id, t.shop_name AS tailor_name, t.city AS tailor_city
    FROM designs d
    JOIN tailors t ON d.tailor_id = t.id
    WHERE d.is_active = 1
";
$params = [];

if ($category !== '') {
    $sql .= " AND d.category = :category";
    $params['category'] = $category;
}

if ($search !== '') {
    $sql .= " AND (d.title LIKE :search OR d.description LIKE :search OR t.shop_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($sort === 'price_asc') {
    $sql .= " ORDER BY d.base_price ASC";
} elseif ($sort === 'price_desc') {
    $sql .= " ORDER BY d.base_price DESC";
} else {
    $sql .= " ORDER BY d.id DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$designs = $stmt->fetchAll();

// Group designs by category
$designsByCategory = [];
foreach ($designs as $item) {
    $catName = $item['category'] ?: 'تصاميم عامة';
    $designsByCategory[$catName][] = $item;
}

// Distinct categories for filter dropdown
$catStmt = $db->query("SELECT DISTINCT category FROM designs WHERE is_active = 1 AND category IS NOT NULL AND category != ''");
$availableCategories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'التصاميم', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <!-- Search & Filter Toolbar -->
        <form method="GET" action="<?= getBaseUrl('designs.php') ?>" class="filter-toolbar">
            <div class="search-input-box">
                <i class="fa-solid fa-magnifying-glass search-icon-pos"></i>
                <input type="text" name="search" placeholder="ابحثي عن تصميم، فستان سهرة، أو خياط..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filter-selects-group">
                <select name="category" class="filter-select" onchange="this.form.submit()">
                    <option value="">كافة التصنيفات</option>
                    <?php if (!empty($availableCategories)): ?>
                        <?php foreach ($availableCategories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="فساتين سهرة" <?= $category === 'فساتين سهرة' ? 'selected' : '' ?>>فساتين سهرة</option>
                        <option value="فساتين أعراس" <?= $category === 'فساتين أعراس' ? 'selected' : '' ?>>فساتين أعراس</option>
                        <option value="عبايات راقية" <?= $category === 'عبايات راقية' ? 'selected' : '' ?>>عبايات راقية</option>
                        <option value="جلابيات ومناسبات" <?= $category === 'جلابيات ومناسبات' ? 'selected' : '' ?>>جلابيات ومناسبات</option>
                    <?php endif; ?>
                </select>

                <select name="sort" class="filter-select" onchange="this.form.submit()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>الأحدث أولاً</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>السعر: من الأقل للأعلى</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>السعر: من الأعلى للأقل</option>
                </select>

                <?php if ($search !== '' || $category !== '' || $sort !== 'newest'): ?>
                    <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-outline" style="font-size: 0.85rem; padding: 0.55rem 1rem;">إعادة تعيين</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (!empty($designsByCategory)): ?>
            
            <!-- Quick Category Anchor Navigation Pills -->
            <?php if (count($designsByCategory) > 1): ?>
                <div class="category-nav-pills" aria-label="الانتقال السريع للتصنيفات">
                    <?php $catIdx = 0; foreach ($designsByCategory as $cName => $items): $catIdx++; ?>
                        <a href="#cat-section-<?= $catIdx ?>" class="category-pill-btn">
                            <i class="fa-solid fa-sparkles text-gold"></i>
                            <span><?= htmlspecialchars($cName) ?></span>
                            <span class="category-block-count"><?= count($items) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Categorized Designs Sections -->
            <?php 
            $catIndex = 0;
            foreach ($designsByCategory as $cName => $cDesigns): 
                $catIndex++;
                $catCount = count($cDesigns);
                $wrapperId = "catWrapper_" . $catIndex;
                $trackId = "catTrack_" . $catIndex;
                $prevBtnId = "catPrev_" . $catIndex;
                $nextBtnId = "catNext_" . $catIndex;
                $counterId = "catCounter_" . $catIndex;
            ?>
                <section class="category-block" id="cat-section-<?= $catIndex ?>">
                    <!-- Category Block Header -->
                    <div class="category-block-header">
                        <div class="category-block-title-box">
                            <h2 class="category-block-title"><?= htmlspecialchars($cName) ?></h2>
                            <!-- <span class="category-block-count"><?= $catCount ?> تصاميم</span> -->
                        </div>
                        <?php if ($category === ''): ?>
                            <a href="<?= getBaseUrl('designs.php?category=' . urlencode($cName)) ?>"  style="font-size: 0.8rem;text-decoration: underline; text padding: 0.35rem 0.85rem;">
                                عرض الكل
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Carousel on Small Screens & Multi-Column Grid on Desktop -->
                    <div class="design-carousel-wrapper" id="<?= $wrapperId ?>">
                        
                        <!-- Mobile Navigation Controls (Visible on small screens) -->
                        <div class="carousel-mobile-controls">
                            <button type="button" class="carousel-nav-btn" id="<?= $prevBtnId ?>" title="التصميم السابق" aria-label="التصميم السابق">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                            <span class="carousel-counter" id="<?= $counterId ?>">1 / <?= $catCount ?></span>
                            <button type="button" class="carousel-nav-btn" id="<?= $nextBtnId ?>" title="التصميم التالي" aria-label="التصميم التالي">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                        </div>

                        <!-- Cards Track -->
                        <div class="card-grid design-cards-track" id="<?= $trackId ?>">
                            <?php foreach ($cDesigns as $item): ?>
                                <a href="<?= getBaseUrl('design-details.php?id=' . $item['id']) ?>" class="catalog-card design-card-slide card-clickable">
                                    <div class="card-img-wrapper">
                                        <?php if (!empty($item['primary_image'])): ?>
                                            <img src="<?= designImageUrl($item['primary_image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>">
                                        <?php else: ?>
                                            <div class="card-img-placeholder">
                                                <i class="fa-solid fa-image" style="font-size: 2rem; color: #CBD5E1;"></i>
                                                <span>صورة التصميم</span>
                                            </div>
                                        <?php endif; ?>
                                        <span class="card-badge-top"><?= htmlspecialchars($item['category']) ?></span>
                                    </div>
                                    <div class="card-body">
                                        <span class="card-category">الخياط: <?= htmlspecialchars($item['tailor_name']) ?></span>
                                        <h3 class="card-title"><?= htmlspecialchars($item['title']) ?></h3>
                                        <p style="font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.5; margin-bottom: 0.75rem; flex: 1;">
                                            <?= htmlspecialchars(mb_strimwidth($item['description'], 0, 95, '...')) ?>
                                        </p>
                                        <div class="card-meta">
                                            <span><?= (int)$item['estimated_days'] ?> أيام للتفصيل</span>
                                            <span class="card-price"><?= formatPrice($item['base_price']) ?></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-vest-patches" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">لا توجد تصاميم مطابقة حالياً</h3>
                <p class="empty-state-text">لم يتم العثور على أي تصميم يطابق معايير البحث الحالية أو لم يتم نشر تصاميم بعد في هذا التصنيف. يمكنكِ تجربة خيارات بحث أخرى أو تصفح الخياطين مباشرة.</p>
                <div style="display: flex; gap: 0.75rem; justify-content: center;">
                    <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-outline">عرض كل التصاميم</a>
                    <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-primary">تصفح الخياطين</a>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php 
$extraJs = [asset('js/public/slider.js')];
require_once __DIR__ . '/includes/footer.php'; 
?>
