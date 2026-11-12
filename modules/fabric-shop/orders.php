<?php
/**
 * AROVA — Fabric Shop Portal: Supply Orders
 * Tracking Fabric Delivery & Cutting Requests from Tailors and Customers
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Supply Record
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete_supply') {
    $supId = (int)($_POST['supply_id'] ?? 0);
    $chk = $db->prepare("SELECT id FROM order_fabrics WHERE id = ? AND shop_id = ?");
    $chk->execute([$supId, $shopId]);
    if ($chk->fetchColumn()) {
        $db->prepare("DELETE FROM order_fabrics WHERE id = ?")->execute([$supId]);
        $_SESSION['flash_success'] = 'تم حذف سجل توريد القماش بنجاح.';
        header("Location: orders.php");
        exit;
    }
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT of.*, o.order_number, o.item_type, o.status AS main_order_status,
           f.name AS fabric_name, f.fabric_type, f.color AS fabric_color, f.image_path AS fabric_image,
           t.shop_name AS tailor_shop_name,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM order_fabrics of
    JOIN orders o ON of.order_id = o.id
    JOIN fabrics f ON of.fabric_id = f.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u_cust ON c.user_id = u_cust.id
    WHERE of.shop_id = ?
";
$params = [$shopId];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR f.name LIKE ? OR t.shop_name LIKE ? OR u_cust.full_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($statusFilter !== '') {
    $sql .= " AND of.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY of.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts by status
$cStmt = $db->prepare("SELECT status, COUNT(*) AS cnt FROM order_fabrics WHERE shop_id = ? GROUP BY status");
$cStmt->execute([$shopId]);
$statusCounts = $cStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$countAll = array_sum($statusCounts);
$countRequested = (int)($statusCounts['requested'] ?? 0);
$countConfirmed = (int)($statusCounts['confirmed'] ?? 0) + (int)($statusCounts['ready_for_pickup'] ?? 0);
$countDelivered = (int)($statusCounts['delivered'] ?? 0);

$activeMenu = 'orders';
$pageTitle = 'طلبات توريد وتسليم الأقمشة';
$pageSubtitle = 'متابعة أذونات قص الأقمشة وتجهيزها وتسليمها إلى الخياطين المشرفين على التفصيل';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التوريد', 'url' => '']
];

$pageActions = '
    <div class="view-switch-btn-group">
        <button type="button" class="btn-icon-only active" id="btnViewTable" title="عرض جدول"><i class="fas fa-table-list"></i></button>
        <button type="button" class="btn-icon-only" id="btnViewCards" title="عرض بطاقات"><i class="fas fa-grip"></i></button>
    </div>
    <a href="orders.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Status Filter Tabs -->
<div class="tabs-nav">
    <a href="orders.php" class="tab-item <?= empty($statusFilter) ? 'active' : '' ?>">
        <span>كافة الطلبات</span>
        <span class="tab-badge"><?= $countAll ?></span>
    </a>
    <a href="orders.php?status=requested" class="tab-item <?= $statusFilter === 'requested' ? 'active' : '' ?>">
        <span>بانتظار التجهيز</span>
        <span class="tab-badge"><?= $countRequested ?></span>
    </a>
    <a href="orders.php?status=ready_for_pickup" class="tab-item <?= $statusFilter === 'ready_for_pickup' ? 'active' : '' ?>">
        <span>جاهز للاستلام</span>
        <span class="tab-badge"><?= $countConfirmed ?></span>
    </a>
    <a href="orders.php?status=delivered" class="tab-item <?= $statusFilter === 'delivered' ? 'active' : '' ?>">
        <span>تم التسليم للخياط</span>
        <span class="tab-badge"><?= $countDelivered ?></span>
    </a>
</div>

<!-- Search Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; width: 100%; flex-wrap: wrap;">
        <?php if (!empty($statusFilter)): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <?php endif; ?>
        <div style="flex: 1; min-width: 260px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="بحث برقم الطلب، اسم القماش، اسم الخياط، أو العميلة..." value="<?= htmlspecialchars($search) ?>" style="padding-right: 32px;">
        </div>
        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
        <?php if ($search !== ''): ?>
            <a href="orders.php<?= !empty($statusFilter) ? '?status=' . urlencode($statusFilter) : '' ?>" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Container 1: Table View -->
<div id="viewTableContainer" style="display: block;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>رقم الطلب</th>
                    <th>القماش والخامة</th>
                    <th>الخياط المستلم</th>
                    <th>العميلة</th>
                    <th>الأمتار</th>
                    <th>القيمة الإجمالية</th>
                    <th>حالة التوريد</th>
                    <th>تاريخ الطلب</th>
                    <th style="text-align: center;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد طلبات توريد تطابق الفلتر الحالي.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr data-href="order-details.php?id=<?= $o['id'] ?>" class="row-clickable">
                            <td><strong style="font-family: monospace; color: #059669;">#SF-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><span style="font-family: monospace; font-weight: 700;"><?= htmlspecialchars($o['order_number']) ?></span></td>
                            <td>
                                <strong><?= htmlspecialchars($o['fabric_name']) ?></strong>
                                <div style="font-size: 0.72rem; color: #64748B;"><?= htmlspecialchars($o['fabric_color'] ?? '') ?></div>
                            </td>
                            <td><?= htmlspecialchars($o['tailor_shop_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($o['customer_name'] ?? '—') ?></td>
                            <td><strong><?= number_format((float)$o['meters_ordered'], 1) ?> م</strong></td>
                            <td><strong style="color: #059669;"><?= formatPrice((float)$o['total_price']) ?></strong></td>
                            <td>
                                <?php if ($o['status'] === 'delivered'): ?>
                                    <span style="color: #059669; font-weight: 700;">تم التسليم للخياط</span>
                                <?php elseif ($o['status'] === 'ready_for_pickup'): ?>
                                    <span style="color: #0284C7; font-weight: 700;">جاهز للاستلام والتسليم</span>
                                <?php elseif ($o['status'] === 'confirmed'): ?>
                                    <span style="color: #1E40AF; font-weight: 700;">مؤكد وقيد القص</span>
                                <?php elseif ($o['status'] === 'requested'): ?>
                                    <span style="color: #D97706; font-weight: 700;">بانتظار التجهيز</span>
                                <?php else: ?>
                                    <span style="color: #64748B;"><?= htmlspecialchars($o['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($o['created_at'])) ?></span></td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="order-details.php?id=<?= $o['id'] ?>" class="btn-icon-only btn-sm" title="معاينة وتجهيز الطلب">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سجل توريد القماش نهائياً؟');">
                                        <input type="hidden" name="action" value="delete_supply">
                                        <input type="hidden" name="supply_id" value="<?= $o['id'] ?>">
                                        <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف السجل">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Container 2: Cards Grid View -->
<div id="viewCardsContainer" style="display: none;">
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem;">
        <?php foreach ($orders as $o): ?>
            <div class="detail-panel" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div class="detail-panel-header" style="background: #FAFAFA;">
                    <div>
                        <strong style="font-family: monospace; color: #059669;">#SF-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></strong>
                        <div style="font-size: 0.75rem; color: #64748B;">طلب تفصيل: <?= htmlspecialchars($o['order_number']) ?></div>
                    </div>
                    <?php if ($o['status'] === 'delivered'): ?>
                        <span style="color: #059669; font-weight: 700; font-size: 0.78rem;">مكتمل</span>
                    <?php elseif ($o['status'] === 'requested'): ?>
                        <span style="color: #D97706; font-weight: 700; font-size: 0.78rem;">جديد</span>
                    <?php else: ?>
                        <span style="color: #0284C7; font-weight: 700; font-size: 0.78rem;"><?= htmlspecialchars($o['status']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="detail-panel-body" style="padding: 1rem; flex: 1;">
                    <div style="font-size: 0.88rem; font-weight: 700; color: #0F172A; margin-bottom: 0.35rem;">
                        <?= htmlspecialchars($o['fabric_name']) ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #475569; margin-bottom: 0.25rem;">
                        <strong>الخياط المستلم:</strong> <?= htmlspecialchars($o['tailor_shop_name'] ?? '—') ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #475569; margin-bottom: 0.4rem;">
                        <strong>الكمية:</strong> <?= number_format((float)$o['meters_ordered'], 1) ?> متر (<?= formatPrice((float)$o['total_price']) ?>)
                    </div>
                    <div style="font-size: 0.74rem; color: #64748B;">
                        تاريخ الطلب: <?= date('Y-m-d H:i', strtotime($o['created_at'])) ?>
                    </div>
                </div>
                <div style="padding: 0.75rem 1rem; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: flex-end;">
                    <a href="order-details.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm" style="font-weight: 700; font-size: 0.8rem; background: #059669; border-color: #059669;">
                        <i class="fas fa-boxes-packing"></i> تجهيز وتسليم القماش
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const tableContainer = document.getElementById('viewTableContainer');
    const cardsContainer = document.getElementById('viewCardsContainer');

    function applyView(mode) {
        if (mode === 'cards') {
            tableContainer.style.display = 'none';
            cardsContainer.style.display = 'block';
            btnCards.classList.add('active');
            btnTable.classList.remove('active');
        } else {
            tableContainer.style.display = 'block';
            cardsContainer.style.display = 'none';
            btnTable.classList.add('active');
            btnCards.classList.remove('active');
        }
        localStorage.setItem('AROVA_shop_orders_view', mode);
    }

    const saved = localStorage.getItem('AROVA_shop_orders_view') || 'table';
    applyView(saved);

    if (btnTable) btnTable.addEventListener('click', () => applyView('table'));
    if (btnCards) btnCards.addEventListener('click', () => applyView('cards'));
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

