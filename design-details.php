<?php
/**
 * AROVA — Design Details View
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$designId = (int)($_GET['id'] ?? 0);
$db = getDBConnection();

$stmt = $db->prepare("
    SELECT d.*, t.id AS tailor_id, t.shop_name, t.city, t.specialization, t.rating_avg, t.rating_count, u.full_name AS tailor_user_name, u.phone_number
    FROM designs d
    JOIN tailors t ON d.tailor_id = t.id
    JOIN users u ON t.user_id = u.id
    WHERE d.id = :id AND d.is_active = 1
");
$stmt->execute(['id' => $designId]);
$design = $stmt->fetch();

$galleryImages = [];
$allImages = [];

if ($design) {
    // 1. Primary image is the first gallery item
    if (!empty($design['primary_image'])) {
        $allImages[] = [
            'path' => $design['primary_image'],
            'caption' => 'الإطلالة الرئيسية الكاملة'
        ];
    }

    // 2. Additional gallery images
    $imgStmt = $db->prepare("SELECT image_path, caption FROM design_images WHERE design_id = :id ORDER BY id ASC");
    $imgStmt->execute(['id' => $designId]);
    $galleryImages = $imgStmt->fetchAll();

    foreach ($galleryImages as $gImg) {
        if ($gImg['image_path'] !== $design['primary_image']) {
            $allImages[] = [
                'path' => $gImg['image_path'],
                'caption' => $gImg['caption'] ?: 'معاينة تفاصيل التصميم'
            ];
        }
    }
}

$pageTitle = $design ? $design['title'] : 'تفاصيل التصميم';
$activeNav = 'designs';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'التصاميم', 'url' => getBaseUrl('designs.php')],
    ['title' => $design ? $design['title'] : 'تفاصيل التصميم', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 0.09rem;">
    <div class="container">

        <?php if ($design): ?>
            <div class="details-layout">
                
                <!-- Left: Media Gallery (Full Image, Multiple Angles & Interactive Switcher) -->
                <div class="details-gallery">
                    <div class="details-main-image">
                        <?php if (!empty($allImages)): ?>
                            <img id="mainDisplayImage" src="<?= designImageUrl($allImages[0]['path']) ?>" alt="<?= htmlspecialchars($design['title']) ?>">
                            <span class="card-badge-top" id="mainImageCaption" style="top: 0.85rem; right: 0.85rem; background: rgba(36,26,30,0.8);">
                                <?= htmlspecialchars($allImages[0]['caption']) ?>
                            </span>
                        <?php else: ?>
                            <div class="card-img-placeholder" style="padding: 3rem;">
                                <i class="fa-solid fa-image" style="font-size: 2.5rem; color: #CBD5E1;"></i>
                                <span style="font-size: 0.9rem; margin-top: 0.75rem;">معاينة التصميم الحصري</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Thumbnails Row for Multiple Views -->
                    <?php if (count($allImages) > 1): ?>
                        <div style="margin-top: 0.25rem;">
                            <!-- <div style="font-size: 0.74rem; font-weight: 700; color: #64748B; margin-bottom: 0.4rem; display: flex; align-items: center; justify-content: space-between;">
                                <span>زوايا وتفاصيل الفستان (<?= count($allImages) ?> لقطات):</span>
                                <span style="font-size: 0.7rem; color: #94A3B8;">انقري للتبديل</span>
                            </div> -->
                            <div class="details-thumbs-list">
                                <?php foreach ($allImages as $idx => $imgItem): ?>
                                    <button type="button" class="details-thumb-btn <?= $idx === 0 ? 'active' : '' ?>"
                                            data-full="<?= designImageUrl($imgItem['path']) ?>"
                                            data-caption="<?= htmlspecialchars($imgItem['caption']) ?>"
                                            onclick="selectDesignImage(this)"
                                            title="<?= htmlspecialchars($imgItem['caption']) ?>">
                                        <img src="<?= designImageUrl($imgItem['path']) ?>" alt="<?= htmlspecialchars($imgItem['caption']) ?>">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right: Information & Action (Compact Typography) -->
                <div class="details-info">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <span class="brand-badge" style="font-size: 0.74rem;"><?= htmlspecialchars($design['category']) ?></span>
                        <span style="font-size: 1.25rem; font-weight: 800; color: var(--color-primary);">
                            <?= formatPrice($design['base_price']) ?>
                        </span>
                    </div>

                    <h1 class="details-title"><?= htmlspecialchars($design['title']) ?></h1>

                    <div style="font-size: 0.85rem; color: #475569; line-height: 1.7;">
                        <?= nl2br(htmlspecialchars($design['description'])) ?>
                    </div>

                    <!-- Technical Specs Grid -->
                    <div class="spec-list">
                        <div>
                            <div class="spec-item-lbl">الخياط المشرف</div>
                            <div class="spec-item-val"><?= htmlspecialchars($design['shop_name']) ?></div>
                        </div>
                        <div>
                            <div class="spec-item-lbl">المدينة</div>
                            <div class="spec-item-val"><?= htmlspecialchars($design['city']) ?></div>
                        </div>
                        <div>
                            <div class="spec-item-lbl">المدة المتوقعة للإنجاز</div>
                            <div class="spec-item-val"><?= (int)$design['estimated_days'] ?> أيام عمل</div>
                        </div>
                        <div>
                            <div class="spec-item-lbl">تقييم الخياط</div>
                            <div class="spec-item-val"><?= number_format($design['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i> (<?= (int)$design['rating_count'] ?> تقييم)</div>
                        </div>
                    </div>

                    <!-- Tailor Profile Quick Box -->
                    <div style="padding: 0.85rem 1rem; background-color: var(--color-beige-light); border: 1px solid var(--color-beige); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: space-between; gap: 0.85rem;">
                        <div>
                            <div style="font-size: 0.72rem; color: var(--color-primary-dark); font-weight: 700;">منفذ بواسطة خياط</div>
                            <div style="font-size: 0.95rem; font-weight: 800; color: var(--color-text);"><?= htmlspecialchars($design['shop_name']) ?></div>
                            <div style="font-size: 0.78rem; color: var(--color-text-muted);"><?= htmlspecialchars($design['specialization'] ?: 'تفصيل راقي') ?></div>
                        </div>
                        <a href="<?= getBaseUrl('tailor-profile.php?id=' . $design['tailor_id']) ?>" class="btn btn-outline" style="background: #fff; font-size: 0.78rem; padding: 0.4rem 0.75rem;">زيارة الخياط</a>
                    </div>

                    <!-- Actions -->
                    <div style="display: flex; gap: 0.65rem; margin-top: 0.5rem; flex-wrap: wrap;">
                        <?php if (isLoggedIn() && getCurrentUserRole() === ROLE_CUSTOMER): ?>
                            <a href="<?= getBaseUrl('modules/customer/dashboard.php?action=create_order&design_id=' . $design['id']) ?>" class="btn btn-primary" style="padding: 0.65rem 1.5rem; flex: 1; font-size: 0.84rem;">
                                البدء في تفصيل هذا التصميم
                            </a>
                        <?php elseif (isLoggedIn()): ?>
                            <a href="<?= getRoleDashboardUrl(getCurrentUserRole()) ?>" class="btn btn-primary" style="padding: 0.65rem 1.5rem; flex: 1; font-size: 0.84rem;">
                                العودة إلى لوحة التحكم
                            </a>
                        <?php else: ?>
                            <a href="<?= getBaseUrl('auth/login.php?return_url=' . urlencode('design-details.php?id=' . $design['id'])) ?>" class="btn btn-primary" style="padding: 0.65rem 1.5rem; flex: 1; font-size: 0.84rem;">
                                تسجيل الدخول لطلب التفصيل
                            </a>
                        <?php endif; ?>
                        
                        <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-outline" style="padding: 0.65rem 1.15rem; font-size: 0.84rem;">
                            العودة للتصاميم
                        </a>
                    </div>

                </div>

            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-circle-exclamation" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">عذراً، التصميم المطلوب غير متاح</h3>
                <p class="empty-state-text">قد يكون تم إلغاء تفعيل هذا التصميم أو نقل الرابط. يمكنكِ العودة إلى  واستعراض التصاميم المتاحة.</p>
                <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-primary">استعراض التصاميم</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<script>
function selectDesignImage(btn) {
    if (!btn) return;
    const fullSrc = btn.getAttribute('data-full');
    const caption = btn.getAttribute('data-caption');
    const mainImg = document.getElementById('mainDisplayImage');
    const capSpan = document.getElementById('mainImageCaption');

    if (mainImg && fullSrc) {
        mainImg.style.opacity = '0.2';
        mainImg.style.transform = 'scale(0.97)';
        setTimeout(() => {
            mainImg.src = fullSrc;
            mainImg.style.opacity = '1';
            mainImg.style.transform = 'scale(1)';
        }, 120);
    }

    if (capSpan && caption) {
        capSpan.textContent = caption;
    }

    document.querySelectorAll('.details-thumb-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

