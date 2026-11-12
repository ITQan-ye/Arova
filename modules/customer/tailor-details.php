<?php
/**
 * AROVA — Customer Portal: Tailor Profile & Catalog
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$tailorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($tailorId <= 0) {
    header("Location: tailors.php");
    exit;
}

// Fetch Tailor details
$stmt = $db->prepare("
    SELECT t.*, u.full_name AS owner_name, u.email, u.phone_number AS phone, u.avatar AS user_avatar
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$tailorId]);
$tailor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tailor) {
    $pageTitle = 'خياط غير موجود';
    $breadcrumbs = [['title' => 'الخياطون', 'url' => 'tailors.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">الخياط غير موجود.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

// Fetch designs created by this tailor
$dStmt = $db->prepare("SELECT * FROM designs WHERE tailor_id = ? AND is_active = 1 ORDER BY id DESC");
$dStmt->execute([$tailorId]);
$tailorDesigns = $dStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch reviews for this tailor
$rStmt = $db->prepare("
    SELECT f.*, u.full_name AS customer_name
    FROM feedback f
    JOIN customers c ON f.customer_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE f.target_type = 'tailor' AND f.target_id = ?
    ORDER BY f.created_at DESC
");
$rStmt->execute([$tailorId]);
$reviews = $rStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'tailors';
$pageTitle = htmlspecialchars($tailor['shop_name']);
$breadcrumbs = [
    ['title' => 'الخياطين', 'url' => 'tailors.php'],
    ['title' => $tailor['shop_name'], 'url' => '']
];

$pageBadgeHtml = '<span class="badge badge-warning" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;"><i class="fas fa-star" style="color: #F59E0B;"></i> ' . number_format($tailor['rating_avg'] ?? 5, 1) . ' (' . (int)$tailor['rating_count'] . ')</span>';

$pageActions = '
    <a href="create-order.php?tailor_id=' . $tailorId . '" class="btn-icon-only btn-primary" title="بدء طلب تفصيل مع هذا الخياط">
        <i class="fas fa-scissors"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Tailor Details -->
<div class="two-col-layout">

    <!-- Right Column: Designs Gallery & Reviews (2fr) -->
    <div class="two-col-main">

        <?php if (!empty($tailor['bio'])): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-circle-info" style="color: var(--color-primary);"></i>
                        <span>نبذة عن الخياط والحرفية</span>
                    </div>
                </div>
                <div class="detail-panel-body">
                    <p style="margin: 0; line-height: 1.7; color: #334155; font-size: 0.88rem;"><?= nl2br(htmlspecialchars($tailor['bio'])) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tailor Designs -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-layer-group" style="color: var(--color-primary);"></i>
                    <span>تصاميم الخياط الخاصة (<?= count($tailorDesigns) ?>)</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php if (empty($tailorDesigns)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1rem 0; font-size: 12px;">لا توجد تصاميم منشورة حالياً لهذا الخياط في المعرض.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 0.85rem;">
                        <?php foreach ($tailorDesigns as $d): ?>
                            <div style="border: 1px solid #E2E8F0; border-radius: 6px; overflow: hidden; display: flex; flex-direction: column; background: #FFFFFF;">
                                <?php if (!empty($d['primary_image'])): ?>
                                    <img src="<?= htmlspecialchars(designImageUrl($d['primary_image'])) ?>" alt="" style="width: 100%; height: 160px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                <?php endif; ?>
                                <div style="padding: 0.75rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                    <div>
                                        <span class="badge badge-neutral" style="font-size: 0.68rem;"><?= htmlspecialchars($d['category']) ?></span>
                                        <h4 style="font-size: 0.88rem; margin: 0.25rem 0; color: #1E293B; font-weight: 700;"><?= htmlspecialchars($d['title']) ?></h4>
                                        <div style="font-weight: 800; color: var(--color-primary); font-size: 0.9rem;">
                                            <?= number_format($d['base_price'], 2) ?> ر.س
                                        </div>
                                    </div>
                                    <div style="margin-top: 0.65rem;">
                                        <a href="create-order.php?design_id=<?= $d['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; text-align: center; font-size: 11px;">
                                            اختيار هذا الموديل
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Customer Reviews -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-star" style="color: #F59E0B;"></i>
                    <span>تقييمات وتجارب العميلات (<?= count($reviews) ?>)</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php if (empty($reviews)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1rem 0; font-size: 12px;">لا توجد تقييمات منشورة بعد لهذا الخياط.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($reviews as $rev): ?>
                            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                    <span style="font-weight: 700; color: #1E293B; font-size: 12px;"><?= htmlspecialchars($rev['customer_name']) ?></span>
                                    <div style="color: #F59E0B; font-size: 11px;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?= $i <= (int)$rev['rating'] ? '' : '-half-alt' ?>" style="<?= $i <= (int)$rev['rating'] ? '' : 'color:#CBD5E1;' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p style="margin: 0; color: #475569; font-size: 12px; line-height: 1.5;"><?= htmlspecialchars($rev['comment'] ?: 'تقييم ممتاز لتجربة التفصيل.') ?></p>
                                <small style="color: #94A3B8; font-size: 10.5px;"><?= date('d M Y', strtotime($rev['created_at'])) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Tailor Profile & Order CTA (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-store" style="color: var(--color-primary);"></i>
                    <span>بطاقة الخياط</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; gap: 0.85rem; align-items: center;">
                    <div style="width: 72px; height: 72px; border-radius: 50%; overflow: hidden; background: #fff; border: 2px solid var(--color-primary); flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                        <img src="<?= htmlspecialchars(tailorImageUrl($tailor['shop_image'] ?: ($tailor['user_avatar'] ?? ''))) ?>" 
                             alt="<?= htmlspecialchars($tailor['shop_name']) ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.onerror=null; this.src='<?= asset('img/fashion2.png') ?>';">
                    </div>
                    <div>
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #1E293B; margin: 0 0 0.25rem;"><?= htmlspecialchars($tailor['shop_name']) ?></h3>
                        <div style="color: #64748B; font-size: 0.78rem;">
                            <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($tailor['city']) ?>
                        </div>
                    </div>
                </div>

                <div style="border-top: 1px solid #F1F5F9; padding-top: 0.65rem; display: flex; flex-direction: column; gap: 0.4rem;">
                    <div><strong>العنوان:</strong> <?= htmlspecialchars($tailor['address']) ?></div>
                    <div><strong>التخصص:</strong> <?= htmlspecialchars($tailor['specialization'] ?: 'فساتين نسائية راقية') ?></div>
                    <div><strong>سنوات الخبرة:</strong> <?= (int)$tailor['years_of_experience'] ?> سنوات</div>
                    <div><strong>التقييم العام:</strong> <span style="color: #D97706; font-weight: 700;"><i class="fas fa-star" style="color: #F59E0B;"></i> <?= number_format($tailor['rating_avg'] ?? 5, 1) ?></span> من 5</div>
                    <?php if (!empty($tailor['phone'])): ?>
                        <div><strong>هاتف الخياط:</strong> <span dir="ltr"><?= htmlspecialchars($tailor['phone']) ?></span></div>
                    <?php endif; ?>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <a href="create-order.php?tailor_id=<?= $tailor['id'] ?>" class="btn btn-primary" style="width: 100%; text-align: center; padding: 0.6rem; font-weight: 700;">
                    <i class="fas fa-plus"></i> بدء طلب تفصيل مع هذا الخياط
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
