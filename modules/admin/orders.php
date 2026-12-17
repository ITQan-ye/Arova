<?php
/**
 * AROVA — Master Admin: Platform Orders Ledger
 * Monitor custom orders across all tailors, shops, and customers.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Order Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $oId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'delete_order' && $oId > 0) {
        $ordNum = $db->query("SELECT order_number FROM orders WHERE id = {$oId}")->fetchColumn();
        try {
            deleteOrderCascade($db, $oId);
            logAdminActivity($db, $adminId, 'delete_order', "حذف الطلب {$ordNum} (معرف: {$oId}) وكافة سجلاته وملحقاته");
            $_SESSION['flash_success'] = "تم حذف الطلب ({$ordNum}) وكافة سجلاته بنجاح.";
        } catch (Exception $e) {
            error_log("[AROVA Delete Order Error] " . $e->getMessage());
            $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الطلب: " . $e->getMessage();
        }
    }

    header("Location: orders.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$tailorFilter = (int)($_GET['tailor_id'] ?? 0);

$sql = "
    SELECT o.*,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
           t.shop_name AS tailor_shop_name,
           fs.shop_name AS fabric_shop_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1
    LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR u_cust.full_name LIKE ? OR t.shop_name LIKE ? OR o.item_type LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($statusFilter !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}

if ($tailorFilter > 0) {
    $sql .= " AND o.tailor_id = ?";
    $params[] = $tailorFilter;
}

$sql .= " ORDER BY o.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$ordersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$countsStmt = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status NOT IN ('completed','cancelled','rejected','draft') THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
        SUM(CASE WHEN status = 'alteration_requested' THEN 1 ELSE 0 END) AS alterations_count
    FROM orders
");
$counts = $countsStmt->fetch(PDO::FETCH_ASSOC);

$tailors = $db->query("SELECT id, shop_name FROM tailors ORDER BY shop_name ASC")->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'orders';
$pageTitle = 'سجل ومتابعة طلبات التفصيل المركزية';
$pageSubtitle = 'مراقبة كافة الطلبات عبر الخياطين، حالة التنفيذ، وتدفق المراحل الحرفية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'العمليات والطلبات', 'url' => '']
];

$pageActions = '
    <a href="orders.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="orders.php" class="tab-item <?= ($statusFilter === '') ? 'active' : '' ?>">
        <span>كافة الطلبات</span>
        <span class="tab-badge"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="orders.php?status=in_progress" class="tab-item <?= ($statusFilter === 'in_progress') ? 'active' : '' ?>">
        <span><i class="fas fa-clock" style="color: #D97706;"></i> قيد التنفيذ </span>
        <span class="tab-badge"><?= (int)$counts['active_count'] ?></span>
    </a>
    <a href="orders.php?status=completed" class="tab-item <?= ($statusFilter === 'completed') ? 'active' : '' ?>">
        <span><i class="fas fa-check-double" style="color: #059669;"></i> الطلبات المكتملة</span>
        <span class="tab-badge"><?= (int)$counts['completed_count'] ?></span>
    </a>
    <a href="orders.php?status=alteration_requested" class="tab-item <?= ($statusFilter === 'alteration_requested') ? 'active' : '' ?>">
        <span><i class="fas fa-pen-ruler" style="color: #DC2626;"></i> طلبات تعديل </span>
        <?php if ($counts['alterations_count'] > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= (int)$counts['alterations_count'] ?></span>
        <?php endif; ?>
    </a>
</div>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <?php if ($statusFilter !== ''): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <?php endif; ?>

        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث برقم الطلب، اسم العميلة، الخياط، أو نوع الفستان..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 180px;">
            <select name="tailor_id" class="form-control" onchange="this.form.submit()">
                <option value="0">كافة الخياطين</option>
                <?php foreach ($tailors as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $tailorFilter === (int)$t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['shop_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $statusFilter !== '' || $tailorFilter > 0): ?>
            <a href="orders.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>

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

<!-- Orders Excel Table -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 100px;">رقم الطلب</th>
                    <th>العميلة والاتصال</th>
                    <th>الخياط المكلف</th>
                    <th>نوع القطعة</th>
                    <th>مصدر القماش</th>
                    <th>سعر الخياطة</th>
                    <th>الحالة التشغيلية</th>
                    <th>تاريخ الطلب</th>
                    <th style="text-align: center; width: 60px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ordersList)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد طلبات تطابق معايير البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ordersList as $o): ?>
                        <tr data-href="order-details.php?id=<?= $o['id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #1E293B; font-size: 0.88rem;">
                                    <?= htmlspecialchars($o['order_number']) ?>
                                </strong>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($o['customer_name']) ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;"><bdi><?= htmlspecialchars($o['customer_phone']) ?></bdi></div>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: #6B21A8;">
                                    <?= htmlspecialchars($o['tailor_shop_name'] ?? 'غير محدد') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($o['item_type']) ?></td>
                            <td>
                                <?php if ($o['fabric_source'] === 'shop_purchase'): ?>
                                    <span style="color: #065F46; font-size: 0.76rem;">متجر شركاء</span>
                                <?php else: ?>
                                    <span style="color: #64748B; font-size: 0.76rem;">توفير العميلة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="color: #059669; font-size: 0.85rem;">
                                    <?= $o['tailoring_price'] ? number_format((float)$o['tailoring_price'], 2) . ' ر.ي' : '—' ?>
                                </strong>
                            </td>
                            <td><?= renderAdminOrderStatusBadge($o['status']) ?></td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($o['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="order-details.php?id=<?= $o['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تدقيق وتفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <!-- Delete Order Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الطلب نهائياً مع كافة سجلاته وملحقاته؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_order">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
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

<!-- Orders Responsive Cards View -->
<div id="viewCardsContainer" style="display: none; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php if (empty($ordersList)): ?>
        <div style="grid-column: 1 / -1; text-align: center; color: #94A3B8; padding: 2.5rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px;">
            لا توجد طلبات تطابق معايير البحث.
        </div>
    <?php else: ?>
        <?php foreach ($ordersList as $o): ?>
            <div class="detail-panel row-clickable" data-href="order-details.php?id=<?= $o['id'] ?>" style="margin-bottom: 0; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; cursor: pointer;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <strong style="font-family: monospace; color: #1E293B; font-size: 0.95rem; display: block;"><?= htmlspecialchars($o['order_number']) ?></strong>
                        <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($o['created_at'])) ?></span>
                    </div>
                    <div><?= renderAdminOrderStatusBadge($o['status']) ?></div>
                </div>

                <div style="font-size: 0.8rem; color: #334155; display: flex; flex-direction: column; gap: 0.35rem; border-top: 1px dashed #E2E8F0; padding-top: 0.6rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">العميلة:</span>
                        <strong><?= htmlspecialchars($o['customer_name']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الخياط:</span>
                        <strong style="color: #6B21A8;"><?= htmlspecialchars($o['tailor_shop_name'] ?? 'غير محدد') ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">نوع القطعة:</span>
                        <span><?= htmlspecialchars($o['item_type']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">سعر التفصيل:</span>
                        <strong style="color: #059669;"><?= $o['tailoring_price'] ? number_format((float)$o['tailoring_price'], 2) . ' ر.ي' : '—' ?></strong>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.6rem;" onclick="event.stopPropagation();">
                    <a href="order-details.php?id=<?= $o['id'] ?>" class="btn-icon-only" style="width: auto; padding: 0.3rem 0.75rem; font-size: 0.75rem;">
                        <i class="fas fa-eye"></i> التفاصيل
                    </a>
                    <form method="POST" action="" onsubmit="return confirm('تأكيد حذف الطلب نهائياً؟');"> <?= getCsrfField() ?>
                        <input type="hidden" name="action" value="delete_order">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
                            <i class="fas fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const viewTable = document.getElementById('viewTableContainer');
    const viewCards = document.getElementById('viewCardsContainer');

    if (btnTable && btnCards && viewTable && viewCards) {
        function setView(mode) {
            if (mode === 'cards') {
                viewTable.style.display = 'none';
                viewCards.style.display = 'grid';
                btnCards.classList.add('active');
                btnCards.style.background = '#FFFFFF';
                btnCards.style.color = '#475569';
                btnTable.classList.remove('active');
                btnTable.style.background = '#F8FAFC';
                btnTable.style.color = '#94A3B8';
                localStorage.setItem('AROVA_admin_orders_view', 'cards');
            } else {
                viewTable.style.display = 'block';
                viewCards.style.display = 'none';
                btnTable.classList.add('active');
                btnTable.style.background = '#FFFFFF';
                btnTable.style.color = '#475569';
                btnCards.classList.remove('active');
                btnCards.style.background = '#F8FAFC';
                btnCards.style.color = '#94A3B8';
                localStorage.setItem('AROVA_admin_orders_view', 'table');
            }
        }

        btnTable.addEventListener('click', function() { setView('table'); });
        btnCards.addEventListener('click', function() { setView('cards'); });

        const saved = localStorage.getItem('AROVA_admin_orders_view');
        if (saved === 'cards' || (window.innerWidth < 768 && !saved)) {
            setView('cards');
        } else {
            setView('table');
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

