<?php
/**
 * AROVA — Customer Portal: Design Details & Specifications
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$designId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($designId <= 0) {
    header("Location: designs.php");
    exit;
}

// Fetch Design with Tailor details
$stmt = $db->prepare("
    SELECT d.*, t.shop_name AS tailor_name, t.city AS tailor_city, t.address AS tailor_address, t.user_id AS tailor_user_id
    FROM designs d
    LEFT JOIN tailors t ON d.tailor_id = t.id
    WHERE d.id = ? AND d.is_active = 1
");
$stmt->execute([$designId]);
$design = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$design) {
    $pageTitle = 'تصميم غير موجود';
    $breadcrumbs = [['title' => 'التصاميم', 'url' => 'designs.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">التصميم غير موجود أو غير نشط.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

// Fetch additional images
$imagesStmt = $db->prepare("SELECT * FROM design_images WHERE design_id = ? ORDER BY id ASC");
$imagesStmt->execute([$designId]);
$additionalImages = $imagesStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'designs';
$pageTitle = htmlspecialchars($design['title']);
$breadcrumbs = [
    ['title' => 'التصاميم والموديلات', 'url' => 'designs.php'],
    ['title' => $design['title'], 'url' => '']
];

$pageBadgeHtml = '<span class="badge badge-info" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">' . htmlspecialchars($design['category']) . '</span>';

$pageActions = '
    <a href="create-order.php?design_id=' . $designId . '" class="btn-icon-only btn-primary" title="طلب تفصيل هذا التصميم">
        <i class="fas fa-cart-plus"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Design Details -->
<div class="two-col-layout">

    <!-- Right Column: Images Gallery & Full Specifications (2fr) -->
    <div class="two-col-main">

        <!-- Primary Full-View Image Card (Uncropped) -->
        <div class="detail-panel" style="overflow: hidden; padding: 0;">
            <img src="<?= htmlspecialchars(designImageUrl($design['primary_image'])) ?>" 
                 alt="<?= htmlspecialchars($design['title']) ?>" 
                 style="width: 100%; max-height: 520px; object-fit: contain; background: #F8FAFC; display: block;"
                 onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
        </div>

        <?php if (!empty($additionalImages)): ?>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
                <?php foreach ($additionalImages as $ai): ?>
                    <a href="<?= htmlspecialchars(designImageUrl($ai['image_path'])) ?>" target="_blank" style="border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; display: block;">
                        <img src="<?= htmlspecialchars(designImageUrl($ai['image_path'])) ?>" alt="" style="width: 76px; height: 76px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Description & Details -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-vest" style="color: var(--color-primary);"></i>
                    <span>وصف ومواصفات التصميم</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <p style="color: #334155; line-height: 1.8; font-size: 0.92rem; margin: 0;">
                    <?= nl2br(htmlspecialchars($design['description'])) ?>
                </p>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Price, Tailor & Order CTA (1fr) -->
    <div class="two-col-side">

        <!-- Price & Action Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-tag" style="color: var(--color-primary);"></i>
                    <span>تسعير الموديل</span>
                </div>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 0.85rem;">
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 0.85rem; text-align: center;">
                    <span style="font-size: 0.78rem; color: #92400E; display: block;">السعر التقديري للتفصيل:</span>
                    <span style="font-size: 1.6rem; font-weight: 800; color: #78350F;"><?= formatPrice($design['base_price']) ?></span>
                </div>

                <?php if (!empty($design['estimated_days'])): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.65rem;">
                        <span style="color: #64748B;">المدة المتوقعة للتفصيل:</span>
                        <strong style="color: #1E293B;"><i class="fas fa-clock" style="color: #D97706;"></i> <?= (int)$design['estimated_days'] ?> أيام عمل</strong>
                    </div>
                <?php endif; ?>

                <div>
                    <span style="font-size: 11px; color: #64748B; display: block; margin-bottom: 0.2rem;">الخياط المنفّذ:</span>
                    <strong style="font-size: 13px; color: #1E293B;"><?= htmlspecialchars($design['tailor_name']) ?></strong>
                    <div style="font-size: 11.5px; color: #64748B; margin-top: 0.15rem;">
                        <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($design['tailor_city'] . ' — ' . $design['tailor_address']) ?>
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <a href="create-order.php?design_id=<?= $design['id'] ?>" class="btn btn-primary" style="width: 100%; text-align: center; padding: 0.65rem; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fas fa-scissors"></i> طلب تفصيل هذا الموديل الآن
                </a>

                <?php if ($design['tailor_id']): ?>
                    <a href="tailor-details.php?id=<?= $design['tailor_id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center;">
                        <i class="fas fa-id-card"></i> زيارة ملف الخياط
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
