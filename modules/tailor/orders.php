<?php
/**
 * AROVA — Tailor Portal: Orders List & Management
 * Use Case: UC-ORD-03
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../../includes/admin-helpers.php';

// Handle Delete Order Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    $oId = (int)($_POST['order_id'] ?? 0);
    if ($oId > 0) {
        $check = $db->prepare("SELECT id, order_number FROM orders WHERE id = ? AND tailor_id = ?");
        $check->execute([$oId, $tailorId]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            try {
                deleteOrderCascade($db, $oId);
                $_SESSION['flash_success'] = "تم حذف الطلب رقم ({$row['order_number']}) وكافة ملحقاته بنجاح.";
            } catch (Exception $e) {
                $_SESSION['flash_error'] = "تعذر حذف الطلب: " . $e->getMessage();
            }
        }
    }
    header("Location: orders.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$activeMenu = (isset($_GET['status']) && $_GET['status'] === 'pending_tailor_review') ? 'pending-orders' : 'orders';
$pageTitle = ($activeMenu === 'pending-orders') ? 'طلبات بانتظار مراجعة وقبول الخياط' : 'إدارة ومتابعة طلبات التفصيل';
$pageSubtitle = 'عرض شامل لكافة الطلبات الواردة، تصفية الحالات، ومتابعة مسار التنفيذ';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => '']
];

// Filters
$statusFilter = trim($_GET['status'] ?? '');
$searchFilter = trim($_GET['search'] ?? '');
$stageFilter = trim($_GET['stage'] ?? '');

// Counts by Status
$countsStmt = $db->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending_tailor_review' THEN 1 ELSE 0 END) AS pending_review,
        SUM(CASE WHEN status IN ('awaiting_fabric', 'ready_to_start', 'in_progress', 'ready_for_fitting') THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
    FROM orders 
    WHERE tailor_id = ?
");
$countsStmt->execute([$tailorId]);
$counts = $countsStmt->fetch(PDO::FETCH_ASSOC);

// Query Orders
$sql = "
    SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
           d.title AS design_title, d.primary_image AS design_image,
           (SELECT COUNT(*) FROM order_status_history WHERE order_id = o.id) AS history_count
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN designs d ON o.design_id = d.id
    WHERE o.tailor_id = ?
";
$params = [$tailorId];

if ($statusFilter !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}

if ($stageFilter !== '') {
    $sql .= " AND o.execution_stage = ?";
    $params[] = $stageFilter;
}

if ($searchFilter !== '') {
    $sql .= " AND (o.order_number LIKE ? OR u_cust.full_name LIKE ? OR u_cust.phone_number LIKE ? OR o.item_type LIKE ?)";
    $term = '%' . $searchFilter . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY o.id DESC";
$ordersStmt = $db->prepare($sql);
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$pageActions = '
    <a href="orders.php?status=pending_tailor_review" class="btn-icon-only btn-primary" title="طلبات بانتظار المراجعة (' . (int)$counts['pending_review'] . ')"><i class="fas fa-inbox"></i></a>
    <a href="orders.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Status Filter Tabs / KPI Badges -->
<div class="tabs-nav" style="margin-bottom: 1.25rem;">
    <a href="orders.php" class="tab-item <?= $statusFilter === '' ? 'active' : '' ?>">
        <span>جميع الطلبات</span>
        <span class="tab-badge"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="orders.php?status=pending_tailor_review" class="tab-item <?= $statusFilter === 'pending_tailor_review' ? 'active' : '' ?>">
        <span>بانتظار المراجعة</span>
        <?php if ($counts['pending_review'] > 0): ?>
            <span class="tab-badge" style="background: #EF4444; color: #fff;"><?= (int)$counts['pending_review'] ?></span>
        <?php else: ?>
            <span class="tab-badge">0</span>
        <?php endif; ?>
    </a>
    <a href="orders.php?status=in_progress" class="tab-item <?= $statusFilter === 'in_progress' ? 'active' : '' ?>">
        <span>قيد التنفيذ والقص</span>
        <span class="tab-badge"><?= (int)$counts['in_progress'] ?></span>
    </a>
    <a href="orders.php?status=completed" class="tab-item <?= $statusFilter === 'completed' ? 'active' : '' ?>">
        <span>مكتملة ومسلّمة</span>
        <span class="tab-badge"><?= (int)$counts['completed'] ?></span>
    </a>
</div>

<!-- Toolbar: Filter and View Mode Switcher -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" placeholder="ابحث برقم الطلب، اسم العميلة، أو رقم الجوال..." 
                   value="<?= htmlspecialchars($searchFilter) ?>" style="padding-right: 32px;">
        </div>

        <div style="width: 170px;">
            <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">كافة الحالات</option>
                <?php foreach (TAILOR_ORDER_STATUS_LABELS as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="width: 170px;">
            <select name="stage" class="form-control" onchange="this.form.submit()">
                <option value="">كافة مراحل الخياطة</option>
                <?php foreach (TAILOR_EXEC_STAGES as $sk => $slbl): ?>
                    <option value="<?= $sk ?>" <?= $stageFilter === $sk ? 'selected' : '' ?>><?= $slbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($statusFilter !== '' || $searchFilter !== '' || $stageFilter !== ''): ?>
            <a href="orders.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>

        <!-- Table vs Cards Switcher -->
        <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; margin-right: auto;">
            <button type="button" class="btn btn-sm active" id="btnViewTable" title="عرض جدول Excel" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                <i class="fas fa-table-list"></i>
            </button>
            <button type="button" class="btn btn-sm" id="btnViewCards" title="عرض بطاقات تفاعلية" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                <i class="fas fa-grip"></i>
            </button>
        </div>
    </form>
</div>

    <!-- Mode 1: Excel Advanced Table -->
    <div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th style="width: 120px;">رقم الطلب</th>
                        <th>العميلة والاتصال</th>
                        <th>نوع القطعة</th>
                        <th>مصدر التصميم</th>
                        <th>حالة الطلب</th>
                        <th>مرحلة الخياطة</th>
                        <th>تاريخ التسليم</th>
                        <th>الأجرة الإجمالية</th>
                        <th style="text-align: center; width: 140px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                                لا توجد طلبات تطابق معايير الفلترة المحددة.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr class="row-clickable" data-href="<?= $o['status'] === 'pending_tailor_review' ? 'order-review.php?id=' . $o['id'] : 'order-details.php?id=' . $o['id'] ?>">
                                <td>
                                    <strong style="color: #1E293B; font-size: 0.88rem;"><?= htmlspecialchars($o['order_number']) ?></strong>
                                    <div style="font-size: 0.72rem; color: #94A3B8;"><?= date('Y-m-d', strtotime($o['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($o['customer_name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($o['customer_phone']) ?></bdi></div>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: #334155;"><?= htmlspecialchars($o['item_type']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($o['design_title'])): ?>
                                        <span style="font-size: 0.8rem; color: var(--color-primary); font-weight: 600;">
                                            <?= htmlspecialchars(mb_strimwidth($o['design_title'], 0, 24, '...')) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #64748B; font-size: 0.78rem;">تصميم مخصص مرفوع</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= renderTailorOrderStatusBadge($o['status']) ?>
                                </td>
                                <td>
                                    <span style="font-size: 0.78rem; color: #475569;">
                                        <?= renderTailorExecutionStageLabel($o['execution_stage']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $o['delivery_date'] ? date('Y-m-d', strtotime($o['delivery_date'])) : '<span style="color:#94A3B8;">قيد التحديد</span>' ?>
                                </td>
                                <td>
                                    <?php if (!empty($o['tailoring_price']) && $o['tailoring_price'] > 0): ?>
                                        <strong style="color: #059669; font-size: 0.88rem;"><?= formatPrice($o['tailoring_price']) ?></strong>
                                    <?php else: ?>
                                        <span style="color: #94A3B8;">لم تحدد بعد</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                        <?php if ($o['status'] === 'pending_tailor_review'): ?>
                                            <a href="order-review.php?id=<?= $o['id'] ?>" class="btn-icon-only btn-sm btn-primary" title="مراجعة وقبول الطلب">
                                                <i class="fas fa-file-pen"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="order-details.php?id=<?= $o['id'] ?>" class="btn-icon-only btn-sm" title="عرض التفاصيل الكاملة">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('تأكيد حذف الطلب رقم <?= htmlspecialchars($o['order_number']) ?> وكافة سجلاته وملحقاته نهائياً؟');">
                                            <input type="hidden" name="action" value="delete_order">
                                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف نهائي للطلب">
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

    <!-- Mode 2: Responsive Visual Cards -->
    <div id="viewCardsContainer" class="card-grid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <?php foreach ($orders as $o): ?>
            <div class="panel-card card-clickable" onclick="location.href='<?= $o['status'] === 'pending_tailor_review' ? 'order-review.php?id=' . $o['id'] : 'order-details.php?id=' . $o['id'] ?>';" style="cursor: pointer; padding: 1rem; background: #fff; border: 1px solid #E2E8F0; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.65rem;">
                    <div>
                        <strong style="color: #1E293B; font-size: 0.92rem;"><?= htmlspecialchars($o['order_number']) ?></strong>
                        <div style="font-size: 0.74rem; color: #94A3B8;"><?= date('Y-m-d', strtotime($o['created_at'])) ?></div>
                    </div>
                    <?= renderTailorOrderStatusBadge($o['status']) ?>
                </div>

                <div style="margin-bottom: 0.75rem; border-bottom: 1px dashed #E2E8F0; padding-bottom: 0.65rem;">
                    <div style="font-size: 0.88rem; font-weight: 700; color: #1E293B; margin-bottom: 0.2rem;">
                        <i class="fas fa-user" style="color: var(--color-primary); font-size: 0.8rem;"></i> <?= htmlspecialchars($o['customer_name']) ?>
                    </div>
                    <div style="font-size: 0.76rem; color: #64748B;">
                        هاتف: <bdi><?= htmlspecialchars($o['customer_phone']) ?></bdi>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.82rem; margin-bottom: 0.85rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">نوع القطعة:</span>
                        <strong style="color: #1E293B;"><?= htmlspecialchars($o['item_type']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">مرحلة الخياطة:</span>
                        <span style="color: #334155; font-weight: 600;"><?= renderTailorExecutionStageLabel($o['execution_stage']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">تاريخ التسليم:</span>
                        <span><?= $o['delivery_date'] ? date('Y-m-d', strtotime($o['delivery_date'])) : 'قيد التحديد' ?></span>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.65rem; margin-top: auto;">
                    <div>
                        <?php if (!empty($o['tailoring_price']) && $o['tailoring_price'] > 0): ?>
                            <span style="font-size: 0.95rem; font-weight: 800; color: #059669;"><?= formatPrice($o['tailoring_price']) ?></span>
                        <?php else: ?>
                            <span style="font-size: 0.78rem; color: #94A3B8;">السعر قيد التحديد</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($o['status'] === 'pending_tailor_review'): ?>
                            <a href="order-review.php?id=<?= $o['id'] ?>" class="btn btn-warning btn-sm" style="font-size: 0.74rem;">
                                <i class="fas fa-signature"></i> مراجعة
                            </a>
                        <?php else: ?>
                            <a href="order-details.php?id=<?= $o['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.74rem;">
                                التفاصيل <i class="fas fa-arrow-left"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
