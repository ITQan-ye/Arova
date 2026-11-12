<?php
/**
 * AROVA — Tailor Public Profile & Portfolio
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$tailorId = (int)($_GET['id'] ?? 0);
$db = getDBConnection();

$stmt = $db->prepare("
    SELECT t.*, u.full_name, u.phone_number, u.email, u.avatar
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = :id AND t.is_verified = 1
");
$stmt->execute(['id' => $tailorId]);
$tailor = $stmt->fetch();

$designs = [];
$portfolios = [];

if ($tailor) {
    $dStmt = $db->prepare("SELECT * FROM designs WHERE tailor_id = :id AND is_active = 1 ORDER BY id DESC LIMIT 6");
    $dStmt->execute(['id' => $tailorId]);
    $designs = $dStmt->fetchAll();

    $pStmt = $db->prepare("SELECT * FROM portfolios WHERE tailor_id = :id ORDER BY id DESC LIMIT 6");
    $pStmt->execute(['id' => $tailorId]);
    $portfolios = $pStmt->fetchAll();
}

$pageTitle = $tailor ? $tailor['shop_name'] : 'الملف المهني للخياط';
$activeNav = 'tailors';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => ' الخياطين', 'url' => getBaseUrl('tailors.php')],
    ['title' => $tailor ? $tailor['shop_name'] : 'الملف المهني', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <?php if ($tailor): ?>
            <div class="tailor-profile-layout">

                <!-- Tailor Info Card (Side) -->
                <aside class="tailor-side-card">

                    <div class="tailor-side-header">
                        <div class="tailor-avatar-circle tailor-avatar-lg">
                            <?= mb_substr($tailor['shop_name'], 0, 1, 'UTF-8') ?>
                        </div>
                        <h2 class="tailor-shop-name"><?= htmlspecialchars($tailor['shop_name']) ?></h2>
                        <div class="tailor-specialization">
                            <?= htmlspecialchars($tailor['specialization'] ?: 'أزياء وتفصيل راقي') ?>
                        </div>
                    </div>

                    <div class="tailor-stats-row tailor-stats-box">
                        <div>
                            <div class="tailor-stat-val"><?= number_format($tailor['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i></div>
                            <div class="tailor-stat-lbl">التقييم (<?= (int)$tailor['rating_count'] ?>)</div>
                        </div>
                        <div>
                            <div class="tailor-stat-val"><?= (int)$tailor['years_of_experience'] ?> سنة</div>
                            <div class="tailor-stat-lbl">الخبرة</div>
                        </div>
                    </div>

                    <div class="tailor-info-list">
                        <div class="tailor-info-row">
                            <i class="fa-solid fa-location-dot tailor-info-icon"></i>
                            <span>المدينة: <strong><?= htmlspecialchars($tailor['city']) ?></strong></span>
                        </div>
                        <div class="tailor-info-row">
                            <i class="fa-solid fa-circle-info tailor-info-icon"></i>
                            <span>العنوان: <?= htmlspecialchars($tailor['address'] ?: 'العنوان مسجل وموثق لدى المنصة') ?></span>
                        </div>
                        <div class="tailor-info-row">
                            <i class="fa-solid fa-certificate tailor-info-icon tailor-info-icon-success"></i>
                            <span>حالة التوثيق: <strong class="text-success">خياط</strong></span>
                        </div>
                    </div>

                    <?php if (isLoggedIn() && getCurrentUserRole() === ROLE_CUSTOMER): ?>
                        <a href="<?= getBaseUrl('modules/customer/dashboard.php?action=create_order&tailor_id=' . $tailor['id']) ?>" class="btn btn-primary btn-block">
                            طلب تفصيل مع هذا الخياط
                        </a>
                    <?php else: ?>
                        <a href="<?= getBaseUrl('auth/login.php?return_url=' . urlencode('tailor-profile.php?id=' . $tailor['id'])) ?>" class="btn btn-primary btn-block">
                            تسجيل الدخول لبدء الطلب
                        </a>
                    <?php endif; ?>

                </aside>

                <!-- Main Content: Bio & Works -->
                <main class="tailor-main-content">

                    <h3 class="tailor-section-title">نبذة عن الخياط والخبرات</h3>
                    <p class="tailor-bio-text">
                        <?= nl2br(htmlspecialchars($tailor['bio'] ?? 'خياط خياطة موثق متخصص في تصميم وخياطة الأزياء النسائية الراقية، فساتين السهرة، فساتين الأعراس والزفاف، والعبايات بتطريزات ولمسات احترافية تناسب كافة المناسبات الخاصة.')) ?>
                    </p>

                    <!-- Designs by Tailor -->
                    <h3 class="tailor-section-title">تصاميم الخياط في المنصة</h3>
                    <?php if (!empty($designs)): ?>
<div class="design-carousel-wrapper" id="tailorDesignsCarouselWrapper">
    <div class="carousel-mobile-controls">
        <button type="button" class="carousel-nav-btn" id="tailorDesignsPrevBtn" title="السابق" aria-label="السابق"><i class="fa-solid fa-chevron-right"></i></button>
        <span class="carousel-counter" id="tailorDesignsCounter">1 / <?= count($designs) ?></span>
        <button type="button" class="carousel-nav-btn" id="tailorDesignsNextBtn" title="التالي" aria-label="التالي"><i class="fa-solid fa-chevron-left"></i></button>
    </div>

                            <div class="card-grid design-cards-track" data-carousel-track="tailorDesigns">
                                <?php foreach ($designs as $d): ?>
                                    <a href="<?= getBaseUrl('design-details.php?id=' . $d['id']) ?>" class="catalog-card design-card-slide">
                                        <div class="card-img-wrapper card-img-sm">
                                            <?php if (!empty($d['primary_image'])): ?>
                                                <img src="<?= designImageUrl($d['primary_image']) ?>" alt="<?= htmlspecialchars($d['title']) ?>">
                                            <?php else: ?>
                                                <div class="card-img-placeholder">
                                                    <i class="fa-solid fa-image placeholder-icon"></i>
                                                    <span class="placeholder-text">تصميم متاح</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body card-body-sm">
                                            <h4 class="card-title-sm"><?= htmlspecialchars($d['title']) ?></h4>
                                            <div class="card-price"><?= formatPrice($d['base_price']) ?></div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state empty-state-compact">
                            <div class="empty-state-icon">
                                <i class="fa-solid fa-vest-patches"></i>
                            </div>
                            <h4 class="empty-state-title-sm">لم يتم رفع تصاميم جاهزة بعد</h4>
                            <p class="empty-state-text-sm">يقبل هذا الخياط الطلبات المخصصة والتصاميم الخاصة المرفوعة من العميلات.</p>
                        </div>
                    <?php endif; ?>

                </main>

            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
                <h3 class="empty-state-title">الخياط المطلوب غير موجود</h3>
                <p class="empty-state-text">لم يتم العثور على الخياط أو الخياط المطلوب. يرجى تصفح  الخياطين.</p>
                <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-primary"> الخياطين</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>