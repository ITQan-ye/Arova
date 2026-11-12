<?php
/**
 * AROVA — Customer Portal: Fabric Shop Profile & Products
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$shopId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($shopId <= 0) {
    header("Location: fabric-shops.php");
    exit;
}

// Fetch Shop details
$stmt = $db->prepare("
    SELECT fs.*, u.full_name AS owner_name, u.email, u.phone_number AS phone, u.avatar AS user_avatar
    FROM fabric_shops fs
    JOIN users u ON fs.user_id = u.id
    WHERE fs.id = ?
");
$stmt->execute([$shopId]);
$shop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$shop) {
    $pageTitle = 'متجر غير موجود';
    $breadcrumbs = [['title' => 'متاجر الأقمشة', 'url' => 'fabric-shops.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">متجر الأقمشة غير موجود.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

// Fetch Fabrics available in this shop
$fStmt = $db->prepare("SELECT * FROM fabrics WHERE shop_id = ? AND is_available = 1 ORDER BY id DESC");
$fStmt->execute([$shopId]);
$fabrics = $fStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'fabric-shops';
$pageTitle = htmlspecialchars($shop['shop_name']);
$breadcrumbs = [
    ['title' => 'متاجر الأقمشة', 'url' => 'fabric-shops.php'],
    ['title' => $shop['shop_name'], 'url' => '']
];

$pageBadgeHtml = '<span class="badge badge-warning" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;"><i class="fas fa-star" style="color: #F59E0B;"></i> ' . number_format($shop['rating_avg'] ?? 5, 1) . ' (' . (int)$shop['rating_count'] . ')</span>';

$pageActions = '
    <a href="fabrics.php?shop_id=' . $shopId . '" class="btn-icon-only btn-primary" title="استعراض كافة أقمشة هذا المتجر">
        <i class="fas fa-scroll"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Fabric Shop Details -->
<div class="two-col-layout">

    <!-- Right Column: Fabrics Available in Shop (2fr) -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: #059669;"></i>
                    <span>الأقمشة المعروضة في المتجر (<?= count($fabrics) ?>)</span>
                </div>
            </div>

            <div class="detail-panel-body">
                <?php if (empty($fabrics)): ?>
                    <p style="text-align: center; color: #94A3B8; margin: 1.5rem 0; font-size: 12px;">لا توجد أقمشة معروضة حالياً في هذا المتجر.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 0.85rem;">
                        <?php foreach ($fabrics as $f): ?>
                            <div style="border: 1px solid #E2E8F0; border-radius: 6px; overflow: hidden; display: flex; flex-direction: column; background: #FFFFFF;">
                                <?php if (!empty($f['image_path'])): ?>
                                    <img src="<?= htmlspecialchars(fabricImageUrl($f['image_path'])) ?>" alt="" style="width: 100%; height: 140px; object-fit: cover; background: #F8FAFC;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                <?php endif; ?>
                                <div style="padding: 0.75rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                    <div>
                                        <span class="badge badge-info" style="font-size: 0.65rem;"><?= htmlspecialchars($f['fabric_type']) ?></span>
                                        <h4 style="font-size: 0.88rem; margin: 0.25rem 0; color: #1E293B; font-weight: 700;"><?= htmlspecialchars($f['name']) ?></h4>
                                        <div style="font-size: 11px; color: #64748B;">اللون: <?= htmlspecialchars($f['color']) ?></div>
                                        <div style="font-weight: 800; color: #059669; font-size: 0.95rem; margin-top: 0.25rem;">
                                            <?= formatPrice($f['price_per_meter']) ?> <small style="font-weight: normal; font-size: 10.5px; color: #64748B;">/ متر</small>
                                        </div>
                                    </div>
                                    <div style="margin-top: 0.65rem;">
                                        <a href="fabric-details.php?id=<?= $f['id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; font-size: 11px;">
                                            معاينة القماش
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Left Column: Sticky Shop Card (1fr) -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-store" style="color: var(--color-primary);"></i>
                    <span>بطاقة المتجر</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; gap: 0.85rem; align-items: center;">
                    <div style="width: 70px; height: 70px; border-radius: 8px; overflow: hidden; background: #fff; border: 2px solid #059669; flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                        <img src="<?= htmlspecialchars(shopImageUrl($shop['shop_image'] ?: ($shop['user_avatar'] ?? ''))) ?>" 
                             alt="<?= htmlspecialchars($shop['shop_name']) ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;"
                             onerror="this.onerror=null; this.src='<?= asset('img/logo.png') ?>';">
                    </div>
                    <div>
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #1E293B; margin: 0 0 0.25rem;"><?= htmlspecialchars($shop['shop_name']) ?></h3>
                        <div style="color: #64748B; font-size: 0.78rem;">
                            <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($shop['city']) ?>
                        </div>
                    </div>
                </div>

                <div style="border-top: 1px solid #F1F5F9; padding-top: 0.65rem; display: flex; flex-direction: column; gap: 0.4rem;">
                    <div><strong>العنوان:</strong> <?= htmlspecialchars($shop['address']) ?></div>
                    <div><strong>المسؤول:</strong> <?= htmlspecialchars($shop['contact_person'] ?: $shop['owner_name']) ?></div>
                    <div><strong>التقييم العام:</strong> <span style="color: #D97706; font-weight: 700;"><i class="fas fa-star" style="color: #F59E0B;"></i> <?= number_format($shop['rating_avg'] ?? 5, 1) ?></span> من 5</div>
                    <?php if (!empty($shop['phone'])): ?>
                        <div><strong>هاتف التواصل:</strong> <span dir="ltr"><?= htmlspecialchars($shop['phone']) ?></span></div>
                    <?php endif; ?>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <a href="fabrics.php?shop_id=<?= $shop['id'] ?>" class="btn btn-primary" style="width: 100%; text-align: center; padding: 0.55rem; font-weight: 700;">
                    <i class="fas fa-scroll"></i> تصفح جميع أقمشة المتجر
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
