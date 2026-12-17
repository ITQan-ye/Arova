<?php
/**
 * AROVA — Customer Portal: My Orders List
 * Strict adherence to AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Order Cascade
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'delete_order' && $orderId > 0) {
        $chk = $db->prepare("SELECT order_number FROM orders WHERE id = ? AND customer_id = ?");
        $chk->execute([$orderId, $customerId]);
        $ordNum = $chk->fetchColumn();

        if ($ordNum) {
            try {
                deleteOrderCascade($db, $orderId);
                logAdminActivity($db, $userId, 'delete_order', "حذف الطلب رقم {$ordNum} (معرف: {$orderId}) من حساب العميلة");
                $_SESSION['flash_success'] = "تم حذف الطلب ({$ordNum}) وكافة سجلاته بنجاح.";
            } catch (Exception $e) {
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الطلب: " . $e->getMessage();
            }
        }
    }
    header("Location: my-orders.php");
    exit;
}

$activeMenu = 'my-orders';
$pageTitle = 'جميع طلباتي';
$pageSubtitle = 'إدارة ومتابعة كافة طلبات التفصيل، سجل المراحل الحرفية، والمدفوعات';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => '']
];

$pageActions = '
    <div style="display: flex; align-items: center; gap: 0.4rem;">
        <div class="btn-group" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 4px; overflow: hidden;">
            <button type="button" id="btnViewTable" class="btn btn-sm active" title="عرض جدول تفصيلي" style="padding: 0.35rem 0.55rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; font-size: 0.8rem;">
                <i class="fas fa-table-cells"></i>
            </button>
            <button type="button" id="btnViewCards" class="btn btn-sm" title="عرض بطاقات مرئية" style="padding: 0.35rem 0.55rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; font-size: 0.8rem;">
                <i class="fas fa-grip-vertical"></i>
            </button>
        </div>
        <a href="create-order.php" class="btn-icon-only btn-primary" title="إنشاء طلب تفصيل جديد">
            <i class="fas fa-plus"></i>
        </a>
    </div>
';

require_once __DIR__ . '/includes/layout-start.php';

// Search & Filter Parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$tailorFilter = !empty($_GET['tailor_id']) ? (int)$_GET['tailor_id'] : 0;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Base query builder
$where = ["o.customer_id = :cid"];
$params = ['cid' => $customerId];

if ($search !== '') {
    $where[] = "(o.order_number LIKE :search OR o.item_type LIKE :search OR t.shop_name LIKE :search OR d.title LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($statusFilter !== '') {
    if ($statusFilter === 'active') {
        $where[] = "o.status NOT IN ('completed', 'cancelled', 'rejected')";
    } elseif ($statusFilter === 'in_progress') {
        $where[] = "o.status IN ('ready_to_start', 'in_progress', 'ready_for_fitting', 'alteration_requested')";
    } else {
        $where[] = "o.status = :status";
        $params['status'] = $statusFilter;
    }
}

if ($tailorFilter > 0) {
    $where[] = "o.tailor_id = :tid";
    $params['tid'] = $tailorFilter;
}

$whereClause = implode(' AND ', $where);

// Count total
$countStmt = $db->prepare("
    SELECT COUNT(*) 
    FROM orders o 
    LEFT JOIN tailors t ON o.tailor_id = t.id 
    LEFT JOIN designs d ON o.design_id = d.id 
    WHERE {$whereClause}
");
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Fetch records
$query = "
    SELECT o.id, o.order_number, o.status, o.execution_stage, o.item_type, o.fabric_source,
           COALESCE(o.tailoring_price, 0) AS tailoring_price, o.delivery_date, o.created_at,
           t.id AS tailor_id, t.shop_name AS tailor_name, t.city AS tailor_city,
           d.title AS design_title, d.primary_image AS design_image
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN designs d ON o.design_id = d.id
    WHERE {$whereClause}
    ORDER BY o.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tailors list for filter dropdown
$tailorsList = $db->query("SELECT id, shop_name FROM tailors ORDER BY shop_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Search and Filter Bar -->
<div class="detail-panel" style="margin-bottom: 1.25rem;">
    <div class="detail-panel-body" style="padding: 1rem;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 2; min-width: 220px; position: relative;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="بحث برقم الطلب، القطعة، أو اسم الخياط..." class="form-control" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
            </div>

            <div style="flex: 1; min-width: 160px;">
                <select name="status" class="form-control searchable-select" style="width: 100%;">
                    <option value="">-- كل الحالات --</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>الطلبات النشطة فقط</option>
                    <option value="pending_tailor_review" <?= $statusFilter === 'pending_tailor_review' ? 'selected' : '' ?>>بانتظار موافقة الخياط</option>
                    <option value="accepted" <?= $statusFilter === 'accepted' ? 'selected' : '' ?>>مقبولة (بانتظار الموعد)</option>
                    <option value="awaiting_customer_approval" <?= $statusFilter === 'awaiting_customer_approval' ? 'selected' : '' ?>>بانتظار اعتمادكِ</option>
                    <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>قيد الخياطة والتنفيذ</option>
                    <option value="ready_for_fitting" <?= $statusFilter === 'ready_for_fitting' ? 'selected' : '' ?>>جاهزة للبروفة</option>
                    <option value="ready_for_delivery" <?= $statusFilter === 'ready_for_delivery' ? 'selected' : '' ?>>جاهزة للتسليم</option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>مكتملة ومستلمة</option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>ملغاة</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 160px;">
                <select name="tailor_id" class="form-control searchable-select" style="width: 100%;">
                    <option value="0">-- جميع الخياطين --</option>
                    <?php foreach ($tailorsList as $tl): ?>
                        <option value="<?= $tl['id'] ?>" <?= $tailorFilter == $tl['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tl['shop_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.88rem;">
                    <i class="fas fa-filter"></i>
                </button>
                <?php if ($search !== '' || $statusFilter !== '' || $tailorFilter > 0): ?>
                    <a href="my-orders.php" class="btn btn-outline-secondary" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" title="إعادة ضبط الفلاتر">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>

            <!-- View Switcher -->
            <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; margin-right: auto;">
                <button type="button" id="btnViewTable" class="btn btn-sm active" title="عرض جدول" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                    <i class="fas fa-table-list"></i>
                </button>
                <button type="button" id="btnViewCards" class="btn btn-sm" title="عرض بطاقات" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                    <i class="fas fa-grip"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Orders Container -->
<div class="detail-panel">
    <div class="detail-panel-body" style="padding: 0;">
        <!-- 1. Table View -->
        <div id="viewTableContainer" style="overflow-x: auto;">
            <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                        <th style="padding: 0.75rem 1rem;">رقم الطلب</th>
                        <th style="padding: 0.75rem 1rem;">القطعة / التصميم</th>
                        <th style="padding: 0.75rem 1rem;">الخياط</th>
                        <th style="padding: 0.75rem 1rem;">حالة الطلب</th>
                        <th style="padding: 0.75rem 1rem;">مرحلة التنفيذ</th>
                        <th style="padding: 0.75rem 1rem;">أجرة الخياطة</th>
                        <th style="padding: 0.75rem 1rem;">تاريخ الإنشاء</th>
                        <th style="padding: 0.75rem 1rem; text-align: center;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                                لم يتم العثور على أي طلبات تطابق معايير البحث
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr class="row-clickable" data-href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $o['id'])) ?>" style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                    <?= htmlspecialchars($o['order_number']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <div style="font-weight: 600; color: #334155;">
                                        <?= htmlspecialchars($o['design_title'] ?: $o['item_type']) ?>
                                    </div>
                                    <small style="color: #94A3B8;"><?= htmlspecialchars($o['item_type']) ?></small>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <div style="color: #1E293B; font-weight: 500;"><?= htmlspecialchars($o['tailor_name'] ?: 'غير محدد') ?></div>
                                    <small style="color: #94A3B8;"><?= htmlspecialchars($o['tailor_city'] ?? '') ?></small>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?= renderOrderStatusBadge($o['status']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #475569;">
                                    <?= renderOrderExecutionCell($o['status'], $o['execution_stage']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0F172A;">
                                    <?= $o['tailoring_price'] > 0 ? formatPrice($o['tailoring_price']) : 'قيد التسعير' ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #64748B;">
                                    <?= date('Y-m-d', strtotime($o['created_at'])) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center; justify-content: center;" onclick="event.stopPropagation();">
                                        <?php if (in_array($o['status'], ['rejected', 'cancelled'], true)): ?>
                                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php?reorder_id=' . $o['id'])) ?>" class="btn-icon-only btn-sm btn-primary" title="إعادة الطلب واختيار خياط آخر">
                                                <i class="fas fa-rotate-right"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $o['id'])) ?>" class="btn-icon-only btn-sm" title="عرض التفاصيل">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-tracking.php?id=' . $o['id'])) ?>" class="btn-icon-only btn-sm" title="تتبع مراحل الإنجاز">
                                            <i class="fas fa-route"></i>
                                        </a>
                                        <?php if ($o['status'] === 'awaiting_customer_approval'): ?>
                                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-approval.php?id=' . $o['id'])) ?>" class="btn-icon-only btn-sm btn-warning" title="اعتماد التفاصيل والتسعير">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                        <?php endif; ?>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الطلب <?= htmlspecialchars($o['order_number']) ?> نهائياً؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="action" value="delete_order">
                                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف الطلب">
                                                <i class="fas fa-trash-alt"></i>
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

        <!-- 2. Responsive Card View -->
        <div id="viewCardsContainer" class="orders-card-grid" style="display: none; padding: 1rem;">
            <?php foreach ($orders as $o): ?>
                <div class="order-catalog-card">
                        <div class="card-head">
                            <span style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($o['order_number']) ?></span>
                            <?= renderOrderStatusBadge($o['status']) ?>
                        </div>
                        <div class="card-body">
                            <div style="font-weight: 700; color: #0F172A; font-size: 1rem;">
                                <?= htmlspecialchars($o['design_title'] ?: $o['item_type']) ?>
                            </div>
                            <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-scissors"></i>
                                <span>الخياط: <?= htmlspecialchars($o['tailor_name'] ?: 'غير محدد') ?> (<?= htmlspecialchars($o['tailor_city'] ?? '') ?>)</span>
                            </div>
                            <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-layer-group"></i>
                                <span>الحالة / المرحلة: <?= renderOrderExecutionCell($o['status'], $o['execution_stage']) ?></span>
                            </div>
                            <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>السعر: <strong><?= $o['tailoring_price'] > 0 ? formatPrice($o['tailoring_price']) : 'قيد التسعير' ?></strong></span>
                            </div>
                            <div style="font-size: 0.8rem; color: #94A3B8;">
                                <i class="fas fa-calendar-day"></i> مسجل بتاريخ: <?= date('Y-m-d', strtotime($o['created_at'])) ?>
                            </div>
                        </div>
                        <div class="card-footer">
                            <?php if (in_array($o['status'], ['rejected', 'cancelled'], true)): ?>
                                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php?reorder_id=' . $o['id'])) ?>" class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
                                    <i class="fas fa-rotate-right"></i> إعادة الطلب
                                </a>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $o['id'])) ?>" class="btn btn-sm btn-outline-secondary" style="font-size: 0.8rem;">
                                <i class="fas fa-eye"></i> التفاصيل
                            </a>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-tracking.php?id=' . $o['id'])) ?>" class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
                                <i class="fas fa-route"></i> تتبع الطلب
                            </a>
                            <?php if ($o['status'] === 'awaiting_customer_approval'): ?>
                                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-approval.php?id=' . $o['id'])) ?>" class="btn btn-sm" style="background:#D97706; color:#fff; font-size: 0.8rem;">
                                    <i class="fas fa-check-double"></i> اعتماد
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination Bar -->
            <?php if ($totalPages > 1): ?>
                <div style="padding: 1rem 1.25rem; border-top: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="font-size: 0.85rem; color: #64748B;">
                        عرض <strong><?= count($orders) ?></strong> من أصل <strong><?= $totalRecords ?></strong> طلب
                    </div>
                    <div style="display: flex; gap: 0.35rem;">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&tailor_id=<?= $tailorFilter ?>" 
                               class="btn btn-sm <?= $p == $page ? 'btn-primary' : 'btn-outline-secondary' ?>" 
                               style="min-width: 32px; text-align: center; font-weight: 600;">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

