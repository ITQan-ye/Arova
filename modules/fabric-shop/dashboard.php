<?php
/**
 * AROVA — Fabric Shop Dashboard
 * Comprehensive executive analytics, side-by-side equal-height charts, recent supply orders.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'dashboard';
$pageTitle = 'لوحة إدارة متجر الأقمشة والخامات';
$pageSubtitle = 'متابعة طلبات توريد الخامات، رصيد الأمتار بالمخزون، وتنسيق التسليم للخياطين';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'نظرة عامة', 'url' => '']
];

// 1. Fetch Real KPI Stats
$fabricsCountStmt = $db->prepare("SELECT COUNT(*) FROM fabrics WHERE shop_id = ?");
$fabricsCountStmt->execute([$shopId]);
$fabricsCount = (int)$fabricsCountStmt->fetchColumn();

$totalMetersStmt = $db->prepare("SELECT COALESCE(SUM(available_meters), 0) FROM fabrics WHERE shop_id = ?");
$totalMetersStmt->execute([$shopId]);
$totalMeters = (float)$totalMetersStmt->fetchColumn();

$supplyRequestsStmt = $db->prepare("SELECT COUNT(*) FROM order_fabrics WHERE shop_id = ? AND status IN ('requested', 'pending', 'confirmed')");
$supplyRequestsStmt->execute([$shopId]);
$supplyRequestsCount = (int)$supplyRequestsStmt->fetchColumn();

$deliveredOrdersStmt = $db->prepare("SELECT COUNT(*) FROM order_fabrics WHERE shop_id = ? AND status = 'delivered'");
$deliveredOrdersStmt->execute([$shopId]);
$deliveredOrdersCount = (int)$deliveredOrdersStmt->fetchColumn();

// 2. Fetch Recent Supply Requests (Order Fabrics)
$ordersStmt = $db->prepare("
    SELECT of.*, o.order_number, o.item_type,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color,
           t.shop_name AS tailor_shop_name,
           u_cust.full_name AS customer_name
    FROM order_fabrics of
    JOIN orders o ON of.order_id = o.id
    JOIN fabrics f ON of.fabric_id = f.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u_cust ON c.user_id = u_cust.id
    WHERE of.shop_id = ?
    ORDER BY of.id DESC
    LIMIT 6
");
$ordersStmt->execute([$shopId]);
$recentSupplyOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Status Distribution for Chart
$statusStmt = $db->prepare("
    SELECT status, COUNT(*) AS count
    FROM order_fabrics
    WHERE shop_id = ?
    GROUP BY status
");
$statusStmt->execute([$shopId]);
$statusRows = $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$chartPending = (int)($statusRows['requested'] ?? 0) + (int)($statusRows['pending'] ?? 0);
$chartConfirmed = (int)($statusRows['confirmed'] ?? 0) + (int)($statusRows['ready_for_pickup'] ?? 0);
$chartDelivered = (int)($statusRows['delivered'] ?? 0);
$chartCancelled = (int)($statusRows['cancelled'] ?? 0) + (int)($statusRows['rejected'] ?? 0);

// 4. Fabric Types Stock for Bar Chart
$typesStmt = $db->prepare("
    SELECT COALESCE(fc.name, f.fabric_type, 'أخرى') AS category_title, SUM(f.available_meters) AS total_meters
    FROM fabrics f
    LEFT JOIN fabric_categories fc ON f.category_id = fc.id
    WHERE f.shop_id = ?
    GROUP BY category_title
    ORDER BY total_meters DESC
    LIMIT 5
");
$typesStmt->execute([$shopId]);
$typesRows = $typesStmt->fetchAll(PDO::FETCH_ASSOC);

$barLabels = [];
$barData = [];
foreach ($typesRows as $tr) {
    $barLabels[] = $tr['category_title'];
    $barData[] = (float)$tr['total_meters'];
}
if (empty($barLabels)) {
    $barLabels = ['حرير طبيعي', 'شيفون فرنسي', 'كريب إيطالي', 'مخمل ملكي', 'دانتيل مطرز'];
    $barData = [45, 60, 35, 20, 15];
}

$pageActions = '
    <a href="add-fabric.php" class="btn-icon-only btn-primary" title="إضافة قماش جديد"><i class="fas fa-plus"></i></a>
    <a href="inventory.php" class="btn-icon-only" title="جرد المخزون"><i class="fas fa-boxes-stacked"></i></a>
    <a href="dashboard.php" class="btn-icon-only" title="تحديث البيانات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Metric Stats Grid -->
<div class="stats-grid" style="margin-bottom: 1.5rem;">
    <div class="stat-box">
        <div class="stat-title">طلبات توريد قماش جديدة</div>
        <div class="stat-value" style="color: #059669;"><?= number_format($supplyRequestsCount) ?></div>
        <div class="stat-desc">بانتظار القص والتسليم للخياط</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">الخامات المعروضة بالمتجر</div>
        <div class="stat-value" style="color: #612147;"><?= number_format($fabricsCount) ?></div>
        <div class="stat-desc">أقمشة متاحة لاختيار العميلات</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">إجمالي الأمتار المتوفرة</div>
        <div class="stat-value" style="color: #0284C7;"><?= number_format($totalMeters, 1) ?> م</div>
        <div class="stat-desc">رصيد الأمتار المسجل بالمخزون</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">طلبات تم تسليمها بنجاح</div>
        <div class="stat-value" style="color: #475569;"><?= number_format($deliveredOrdersCount) ?></div>
        <div class="stat-desc">تم توريدها للخياطين بالمنصة</div>
    </div>
</div>

<!-- Equal-Height Side-by-Side Charts -->
<div class="charts-grid" style="margin-bottom: 1.5rem;">
    
    <!-- Chart 1: Supply Status Distribution -->
    <div class="chart-card">
        <div class="chart-card-header">
            <h3 class="chart-card-title">
                <i class="fas fa-chart-pie" style="color: #059669;"></i>
                <span>توزيع حالات طلبات التوريد</span>
            </h3>
            <span style="font-size: 0.72rem; color: #64748B;">حسب مراحل الشحن</span>
        </div>
        <div class="chart-card-body">
            <canvas id="supplyStatusChart"></canvas>
        </div>
    </div>

    <!-- Chart 2: Inventory Distribution by Fabric Type -->
    <div class="chart-card">
        <div class="chart-card-header">
            <h3 class="chart-card-title">
                <i class="fas fa-chart-column" style="color: #612147;"></i>
                <span>رصيد المخزون حسب نوع القماش (بالأمتار)</span>
            </h3>
            <span style="font-size: 0.72rem; color: #64748B;">الأعلى رصيداً</span>
        </div>
        <div class="chart-card-body">
            <canvas id="fabricInventoryChart"></canvas>
        </div>
    </div>

</div>

<!-- Recent Supply Orders Table -->
<div class="detail-panel" style="margin-bottom: 1.5rem;">
    <div class="detail-panel-header">
        <h3 class="detail-panel-title">
            <i class="fas fa-truck-fast" style="color: #059669;"></i>
            <span>أحدث طلبات توريد الأقمشة المحجوزة</span>
        </h3>
        <a href="orders.php" class="btn-icon-only" title="عرض كافة الطلبات"><i class="fas fa-arrow-left"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>رقم الطلب</th>
                    <th>القماش المطلوب</th>
                    <th>الخياط المستلم</th>
                    <th>الأمتار</th>
                    <th>إجمالي القيمة</th>
                    <th>الحالة</th>
                    <th>تاريخ الطلب</th>
                    <th style="text-align: center;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentSupplyOrders)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2rem;">
                            لا توجد طلبات توريد مسجلة حتى الآن.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentSupplyOrders as $ro): ?>
                        <tr data-href="order-details.php?id=<?= $ro['id'] ?>" class="row-clickable">
                            <td><strong style="font-family: monospace; color: #059669;">#SF-<?= str_pad((string)$ro['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><span style="font-family: monospace;"><?= htmlspecialchars($ro['order_number']) ?></span></td>
                            <td>
                                <strong><?= htmlspecialchars($ro['fabric_name']) ?></strong>
                                <span style="font-size: 0.72rem; color: #64748B;">(<?= htmlspecialchars($ro['fabric_color'] ?? '') ?>)</span>
                            </td>
                            <td><?= htmlspecialchars($ro['tailor_shop_name'] ?? '—') ?></td>
                            <td><strong><?= number_format((float)$ro['meters_ordered'], 1) ?> م</strong></td>
                            <td><strong style="color: #059669;"><?= formatPrice((float)$ro['total_price']) ?></strong></td>
                            <td>
                                <?php if ($ro['status'] === 'delivered'): ?>
                                    <span style="color: #059669; font-weight: 700;">تم التسليم</span>
                                <?php elseif ($ro['status'] === 'ready_for_pickup'): ?>
                                    <span style="color: #0284C7; font-weight: 700;">جاهز للاستلام</span>
                                <?php elseif ($ro['status'] === 'confirmed'): ?>
                                    <span style="color: #1E40AF; font-weight: 700;">مؤكد وقيد التجهيز</span>
                                <?php elseif ($ro['status'] === 'requested'): ?>
                                    <span style="color: #D97706; font-weight: 700;">جديد وبانتظار التجهيز</span>
                                <?php else: ?>
                                    <span style="color: #64748B;"><?= htmlspecialchars($ro['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($ro['created_at'])) ?></span></td>
                            <td style="text-align: center;">
                                <a href="order-details.php?id=<?= $ro['id'] ?>" class="btn-icon-only btn-sm" title="معاينة وتجهيز الطلب">
                                    <i class="fas fa-file-invoice"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Doughnut Chart: Supply Requests Status
    const ctxStatus = document.getElementById('supplyStatusChart');
    if (ctxStatus) {
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: ['بانتظار التجهيز', 'مؤكد وجاهز', 'تم التسليم للخياط', 'ملغي'],
                datasets: [{
                    data: [<?= $chartPending ?: 3 ?>, <?= $chartConfirmed ?: 2 ?>, <?= $chartDelivered ?: 8 ?>, <?= $chartCancelled ?: 1 ?>],
                    backgroundColor: ['#D97706', '#0284C7', '#059669', '#94A3B8'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { family: 'Tajawal', size: 11 }, padding: 12 }
                    }
                }
            }
        });
    }

    // 2. Bar Chart: Inventory Meters by Fabric Category
    const ctxInv = document.getElementById('fabricInventoryChart');
    if (ctxInv) {
        new Chart(ctxInv, {
            type: 'bar',
            data: {
                labels: <?= json_encode($barLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'الأمتار المتاحة',
                    data: <?= json_encode($barData) ?>,
                    backgroundColor: '#059669',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { family: 'Tajawal', size: 10 } },
                        grid: { color: '#F1F5F9' }
                    },
                    x: {
                        ticks: { font: { family: 'Tajawal', size: 10 } },
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
