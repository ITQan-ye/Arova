<?php
/**
 * AROVA — Fabric Shop Details & Available Fabrics
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$shopId = (int)($_GET['id'] ?? 0);
$db = getDBConnection();

$stmt = $db->prepare("
    SELECT s.*, u.full_name, u.phone_number, u.email, u.avatar
    FROM fabric_shops s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = :id AND s.is_verified = 1
");
$stmt->execute(['id' => $shopId]);
$shop = $stmt->fetch();

$selectedCategory = trim($_GET['cat'] ?? '');
$searchFabric = trim($_GET['q'] ?? '');

$fabrics = [];
$categories = [];

if ($shop) {
    // Categories for filter
    $catStmt = $db->query("SELECT id, name FROM fabric_categories ORDER BY id ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fabrics in this shop
    $query = "
        SELECT f.*, fc.name AS category_name
        FROM fabrics f
        LEFT JOIN fabric_categories fc ON f.category_id = fc.id
        WHERE f.shop_id = :id AND f.is_available = 1
    ";
    $params = ['id' => $shopId];

    if ($selectedCategory !== '') {
        $query .= " AND (fc.name = :cat OR f.fabric_type = :cat2)";
        $params['cat'] = $selectedCategory;
        $params['cat2'] = $selectedCategory;
    }

    if ($searchFabric !== '') {
        $query .= " AND (f.name LIKE :search OR f.fabric_type LIKE :search OR f.color LIKE :search)";
        $params['search'] = '%' . $searchFabric . '%';
    }

    $query .= " ORDER BY f.id DESC";
    $fStmt = $db->prepare($query);
    $fStmt->execute($params);
    $fabrics = $fStmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = $shop ? $shop['shop_name'] : 'تفاصيل متجر الأقمشة';
$activeNav = 'shops';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'متاجر الأقمشة', 'url' => getBaseUrl('fabric-shops.php')],
    ['title' => $shop ? $shop['shop_name'] : 'تفاصيل المتجر', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <?php if ($shop): ?>
            <div class="tailor-profile-layout">
                
                <!-- Side: Shop Info Card -->
                <aside class="tailor-side-card">
                    
                    <div class="tailor-side-header">
                        <div class="tailor-avatar-circle tailor-avatar-lg" style="background-color: #F8FAFC; border-color: #E2E8F0; color: var(--color-primary); font-weight: 800;">
                            <?= mb_substr($shop['shop_name'], 0, 1, 'UTF-8') ?>
                        </div>
                        <h2 class="tailor-shop-name"><?= htmlspecialchars($shop['shop_name']) ?></h2>
                        <div class="tailor-specialization">
                            <span class="badge badge-success" style="font-size: 0.76rem; padding: 0.25rem 0.65rem; border-radius: 999px;">
                                <i class="fas fa-circle-check"></i> متجر موثق في AROVA
                            </span>
                        </div>
                    </div>

                    <div class="tailor-stats-row tailor-stats-box">
                        <div>
                            <div class="tailor-stat-val">
                                <?= number_format($shop['rating_avg'], 1) ?> 
                                <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i>
                            </div>
                            <div class="tailor-stat-lbl">التقييم (<?= (int)$shop['rating_count'] ?>)</div>
                        </div>
                        <div>
                            <div class="tailor-stat-val" style="color: var(--color-primary);"><?= count($fabrics) ?></div>
                            <div class="tailor-stat-lbl">أقمشة معروضة</div>
                        </div>
                    </div>

                    <div class="tailor-info-list">
                        <div class="tailor-info-row">
                            <i class="fa-solid fa-location-dot tailor-info-icon"></i>
                            <span>المدينة: <strong><?= htmlspecialchars($shop['city']) ?></strong></span>
                        </div>
                        <div class="tailor-info-row">
                            <i class="fa-solid fa-map-pin tailor-info-icon"></i>
                            <span>العنوان: <?= htmlspecialchars($shop['address'] ?: 'العنوان مسجل وموثق') ?></span>
                        </div>
                        <?php if (!empty($shop['contact_person'])): ?>
                            <div class="tailor-info-row">
                                <i class="fa-solid fa-user-tie tailor-info-icon"></i>
                                <span>المسؤول: <?= htmlspecialchars($shop['contact_person']) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($shop['phone_number'])): ?>
                            <div class="tailor-info-row">
                                <i class="fa-solid fa-phone tailor-info-icon"></i>
                                <span>الهاتف: <bdi><?= htmlspecialchars($shop['phone_number']) ?></bdi></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.5rem;">
                        <?php if (isLoggedIn() && getCurrentUserRole() === ROLE_CUSTOMER): ?>
                            <a href="<?= getBaseUrl('modules/customer/select-fabric.php?shop_id=' . $shop['id']) ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-shopping-bag"></i> اختيار قماش لطلب تفصيل
                            </a>
                        <?php else: ?>
                            <a href="<?= getBaseUrl('auth/login.php?return_url=' . urlencode('shop-details.php?id=' . $shop['id'])) ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-arrow-right-to-bracket"></i> تسجيل الدخول للطلب
                            </a>
                        <?php endif; ?>

                        <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-outline btn-block" style="font-size: 0.85rem;">
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                </aside>

                <!-- Main: Shop Details & Fabric Catalog -->
                <main class="tailor-main-content">
                    
                    <!-- Shop Guarantee & Overview Banner -->
                    <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.75rem;">
                        <h3 style="font-size: 1.25rem; font-weight: 800; color: #1E293B; margin-bottom: 0.75rem;">
                            ضمان جودة الأقمشة من <?= htmlspecialchars($shop['shop_name']) ?>
                        </h3>
                        <p style="font-size: 0.92rem; color: #64748B; line-height: 1.8; margin-bottom: 1.25rem;">
                            يوفر هذا المتجر خامات وأقمشة نسائية فاخرة ومفحوصة تتطابق مع معايير التفصيل الراقي. يمكنكِ اختيار القماش مباشرة أثناء إنشاء طلب التفصيل ليتم توريده وفحصه وتسليمه لخياط الخياطة المحدد تلقائياً دون الحاجة لاستلامه شخصياً.
                        </p>

                        <!-- Feature Cards Grid -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem;">
                            <div style="padding: 0.85rem 1rem; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                                    <i class="fas fa-ruler-combined" style="color: var(--color-primary); font-size: 0.95rem;"></i>
                                    <strong style="font-size: 0.88rem; color: #1E293B;">فحص دقيق للأمتار</strong>
                                </div>
                                <div style="font-size: 0.8rem; color: #64748B; line-height: 1.5;">مطابقة الأمتار المطلوبة لخياطة التصميم بدقة قبل التسليم.</div>
                            </div>

                            <div style="padding: 0.85rem 1rem; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                                    <i class="fas fa-truck-fast" style="color: var(--color-primary); font-size: 0.95rem;"></i>
                                    <strong style="font-size: 0.88rem; color: #1E293B;">توريد مباشر للخياط</strong>
                                </div>
                                <div style="font-size: 0.8rem; color: #64748B; line-height: 1.5;">تنسيق فوري مع خياط الخياطة لتسليم القماش وبدء التنفيذ.</div>
                            </div>

                            <div style="padding: 0.85rem 1rem; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                                    <i class="fas fa-shield-halved" style="color: var(--color-primary); font-size: 0.95rem;"></i>
                                    <strong style="font-size: 0.88rem; color: #1E293B;">ضمان سلامة النسيج</strong>
                                </div>
                                <div style="font-size: 0.8rem; color: #64748B; line-height: 1.5;">خلو الخامات من أي عيوب أو سحب بالخيوط مع توثيق الحالة.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Fabrics Header & Filter Toolbar -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                        <div>
                            <h3 style="font-size: 1.25rem; font-weight: 800; color: #1E293B; margin: 0;">الأقمشة والخامات المتاحة</h3>
                            <span style="font-size: 0.82rem; color: #64748B;">إجمالي <?= count($fabrics) ?> نوع قماش متوفر في هذا المتجر</span>
                        </div>
                    </div>

                    <!-- Search and Category Filter -->
                    <form method="GET" action="" style="display: flex; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 1.5rem; background: #FFFFFF; padding: 0.75rem; border-radius: 8px; border: 1px solid #E2E8F0;">
                        <input type="hidden" name="id" value="<?= $shopId ?>">
                        <div style="flex: 1; min-width: 180px; position: relative;">
                            <i class="fas fa-magnifying-glass" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
                            <input type="text" name="q" placeholder="ابحثي عن نوع القماش أو اللون..." value="<?= htmlspecialchars($searchFabric) ?>" 
                                   style="width: 100%; padding: 0.45rem 2rem 0.45rem 0.75rem; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 0.85rem;">
                        </div>
                        <select name="cat" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 0.85rem; color: #334155;">
                            <option value="">كافة تصنيفات الأقمشة</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['name']) ?>" <?= $selectedCategory === $cat['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm" style="font-size: 0.82rem; padding: 0.45rem 1rem;">بحث</button>
                        <?php if ($searchFabric !== '' || $selectedCategory !== ''): ?>
                            <a href="shop-details.php?id=<?= $shopId ?>" class="btn btn-outline btn-sm" style="font-size: 0.82rem; padding: 0.45rem 0.75rem;">إلغاء الفلتر</a>
                        <?php endif; ?>
                    </form>

                    <!-- Fabrics Grid -->
                    <?php if (!empty($fabrics)): ?>
                        <div class="card-grid" style="grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 1.25rem;">
                            <?php foreach ($fabrics as $f): ?>
                                <div class="catalog-card card-clickable" style="cursor: pointer;" onclick="location.href='<?= getBaseUrl('modules/customer/select-fabric.php?fabric_id=' . $f['id']) ?>';">
                                    <div class="card-img-wrapper" style="height: 190px;">
                                        <?php if (!empty($f['image_path'])): ?>
                                            <img src="<?= uploadUrl('fabrics/' . $f['image_path']) ?>" alt="<?= htmlspecialchars($f['name']) ?>" style="object-fit: cover;">
                                        <?php else: ?>
                                            <div class="card-img-placeholder">
                                                <i class="fa-solid fa-layer-group" style="font-size: 2rem; color: #CBD5E1;"></i>
                                                <span style="font-size: 0.8rem; margin-top: 0.5rem;">خامة فاخرة</span>
                                            </div>
                                        <?php endif; ?>
                                        <span class="card-badge-top" style="font-size: 0.72rem;"><?= htmlspecialchars($f['fabric_type']) ?></span>
                                    </div>
                                    <div class="card-body" style="padding: 1rem;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                            <span style="font-size: 0.75rem; color: #64748B; background: #F1F5F9; padding: 0.15rem 0.45rem; border-radius: 4px;">
                                                <i class="fas fa-palette" style="margin-left: 3px;"></i> اللون: <?= htmlspecialchars($f['color']) ?>
                                            </span>
                                            <span style="font-size: 0.75rem; color: #059669; font-weight: 700;">
                                                متاح: <?= (float)$f['available_meters'] ?> م
                                            </span>
                                        </div>
                                        <h4 class="card-title" style="font-size: 0.95rem; margin-bottom: 0.5rem; line-height: 1.4;"><?= htmlspecialchars($f['name']) ?></h4>
                                        <div class="card-meta" style="margin-top: auto; padding-top: 0.5rem; border-top: 1px dashed #E2E8F0; display: flex; justify-content: space-between; align-items: center;">
                                            <span class="card-price" style="font-size: 0.95rem; color: var(--color-primary); font-weight: 800;">
                                                <?= number_format($f['price_per_meter'], 2) ?> <small style="font-size: 0.72rem;">ر.ي/متر</small>
                                            </span>
                                            <span class="btn btn-outline btn-sm" style="font-size: 0.74rem; padding: 0.25rem 0.55rem; border-radius: 4px;">
                                                اختيار <i class="fas fa-arrow-left" style="font-size: 0.68rem;"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 2.5rem 1.5rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; text-align: center;">
                            <div class="empty-state-icon" style="margin-bottom: 0.75rem;">
                                <i class="fa-solid fa-boxes-stacked" style="font-size: 2.25rem; color: #CBD5E1;"></i>
                            </div>
                            <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد أقمشة مطابقة</h4>
                            <p style="font-size: 0.85rem; color: #64748B; margin-bottom: 1rem;">لم نجد أقمشة تطابق معايير البحث الحالية في هذا المتجر.</p>
                            <a href="shop-details.php?id=<?= $shopId ?>" class="btn btn-secondary btn-sm" style="font-size: 0.82rem;">عرض كافة أقمشة المتجر</a>
                        </div>
                    <?php endif; ?>

                </main>

            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 3rem 1.5rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; text-align: center;">
                <div class="empty-state-icon" style="margin-bottom: 0.75rem;"><i class="fa-solid fa-circle-exclamation" style="font-size: 2.5rem; color: #EF4444;"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; color: #1E293B; margin-bottom: 0.5rem;">المتجر المطلوب غير متاح</h3>
                <p style="font-size: 0.88rem; color: #64748B; margin-bottom: 1.25rem;">لم يتم العثور على المتجر المطلوب أو تم نقل الرابط. يمكنكِ تصفح  متاجر الأقمشة.</p>
                <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-primary">تصفح  المتاجر</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
