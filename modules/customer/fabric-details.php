<?php
/**
 * AROVA — Customer Portal: Fabric Details
 * Strict Internal Navigation
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$fabricId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($fabricId <= 0) {
    header("Location: fabrics.php");
    exit;
}

$targetOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

$stmt = $db->prepare("
    SELECT f.*, fs.shop_name, fs.city AS shop_city, fs.address AS shop_address, fs.id AS fabric_shop_id
    FROM fabrics f
    JOIN fabric_shops fs ON f.shop_id = fs.id
    WHERE f.id = ? AND f.is_available = 1
");
$stmt->execute([$fabricId]);
$fabric = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fabric) {
    $pageTitle = 'قماش غير موجود';
    $breadcrumbs = [['title' => 'الأقمشة', 'url' => 'fabrics.php'], ['title' => 'خطأ', 'url' => '']];
    require_once __DIR__ . '/includes/layout-start.php';
    echo '<div class="alert alert-danger">القماش غير موجود.</div>';
    require_once __DIR__ . '/includes/layout-end.php';
    exit;
}

$activeMenu = 'fabrics';
$pageTitle = htmlspecialchars($fabric['name']);
$breadcrumbs = [
    ['title' => 'معرض الأقمشة', 'url' => 'fabrics.php' . ($targetOrderId ? '?order_id=' . $targetOrderId : '')],
    ['title' => $fabric['name'], 'url' => '']
];

$pageBadgeHtml = '<span class="badge badge-info" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">' . htmlspecialchars($fabric['fabric_type']) . '</span>';

if ($targetOrderId > 0) {
    $pageActions = '
        <a href="select-fabric.php?fabric_id=' . $fabricId . '&order_id=' . $targetOrderId . '" class="btn-icon-only btn-success" title="اختيار هذا القماش للطلب">
            <i class="fas fa-check"></i>
        </a>
    ';
}

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- 2-Column Split Layout for Fabric Details -->
<div class="two-col-layout">

    <!-- Right Column: Fabric Visual & Specifications (2fr) -->
    <div class="two-col-main">

        <!-- Fabric Image Card (Uncropped Full View) -->
        <div class="detail-panel" style="overflow: hidden; padding: 0;">
            <img src="<?= htmlspecialchars(fabricImageUrl($fabric['image_path'])) ?>" 
                 alt="<?= htmlspecialchars($fabric['name']) ?>" 
                 style="width: 100%; max-height: 480px; object-fit: contain; background: #F8FAFC; display: block;"
                 onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
        </div>

        <!-- Specifications & Description -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-clipboard-list" style="color: #059669;"></i>
                    <span>مواصفات الخامة والنسيج</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div class="form-grid-2" style="margin-bottom: 0.85rem;">
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem 0.85rem; border-radius: 4px;">
                        <span style="font-size: 11px; color: #64748B; display: block;">اللون:</span>
                        <strong style="color: #1E293B; font-size: 12.5px;"><?= htmlspecialchars($fabric['color']) ?></strong>
                    </div>
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.65rem 0.85rem; border-radius: 4px;">
                        <span style="font-size: 11px; color: #64748B; display: block;">النوع / الخامة:</span>
                        <strong style="color: #1E293B; font-size: 12.5px;"><?= htmlspecialchars($fabric['fabric_type']) ?></strong>
                    </div>
                </div>

                <?php if (!empty($fabric['description'])): ?>
                    <div>
                        <h4 style="font-size: 0.88rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">وصف الخامة وملمس القماش</h4>
                        <p style="margin: 0; color: #475569; line-height: 1.7; font-size: 0.88rem;"><?= nl2br(htmlspecialchars($fabric['description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Price, Shop & Selection CTA (1fr) -->
    <div class="two-col-side">

        <!-- Price & Action Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-tag" style="color: #059669;"></i>
                    <span>سعر وتوفر القماش</span>
                </div>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 0.85rem;">
                <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 0.85rem; text-align: center;">
                    <span style="font-size: 0.78rem; color: #065F46; display: block;">سعر المتر الواحد:</span>
                    <span style="font-size: 1.6rem; font-weight: 800; color: #047857;"><?= formatPrice($fabric['price_per_meter']) ?></span>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.65rem;">
                    <span style="color: #64748B;">الكمية المتوفرة بالمتجر:</span>
                    <strong style="color: #1E293B;"><?= (float)$fabric['available_meters'] ?> متر</strong>
                </div>

                <div>
                    <span style="font-size: 11px; color: #64748B; display: block; margin-bottom: 0.2rem;">المتجر المورد:</span>
                    <strong style="font-size: 13px; color: #1E293B;"><?= htmlspecialchars($fabric['shop_name']) ?></strong>
                    <div style="font-size: 11.5px; color: #64748B; margin-top: 0.15rem;">
                        <i class="fas fa-location-dot" style="color: #EF4444;"></i> <?= htmlspecialchars($fabric['shop_city'] . ' — ' . $fabric['shop_address']) ?>
                    </div>
                </div>

                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">

                <?php if ($targetOrderId > 0): ?>
                    <a href="select-fabric.php?fabric_id=<?= $fabric['id'] ?>&order_id=<?= $targetOrderId ?>" class="btn btn-primary" style="width: 100%; padding: 0.65rem; background: #059669; border-color: #059669; text-align: center; font-weight: 700;">
                        <i class="fas fa-check"></i> اختيار هذا القماش للطلب
                    </a>
                <?php else: ?>
                    <div style="background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 4px; padding: 0.65rem; font-size: 11.5px; color: #1E40AF; line-height: 1.5;">
                        <i class="fas fa-circle-info"></i> لاختيار هذا القماش، يمكنكِ تحديده أثناء إنشاء طلب تفصيل جديد أو من صفحة تفاصيل طلبكِ الحالي.
                    </div>
                <?php endif; ?>

                <a href="fabric-shop-details.php?id=<?= $fabric['fabric_shop_id'] ?>" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center;">
                    <i class="fas fa-store"></i> استعراض كافة أقمشة هذا المتجر
                </a>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
