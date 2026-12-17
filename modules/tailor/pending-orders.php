<?php
/**
 * AROVA — Tailor Portal: Pending Orders Queue
 * Review and decide on incoming customer order requests
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT o.*, 
           u.full_name AS customer_name, u.phone_number AS customer_phone,
           (SELECT image_path FROM order_images oi WHERE oi.order_id = o.id LIMIT 1) AS sample_image
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE o.tailor_id = ? AND o.status = 'pending_tailor_review'
";
$params = [$tailorId];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR u.full_name LIKE ? OR o.item_type LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " ORDER BY o.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'pending-orders';
$pageTitle = 'الطلبات بانتظار المراجعة والقبول';
$pageSubtitle = 'مراجعة الموديلات المطلوبة، تقديم عروض الأسعار التقديرية، أو الاعتذار عن التنفيذ';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الطلبات', 'url' => 'orders.php'],
    ['title' => 'بانتظار المراجعة', 'url' => '']
];

$pageActions = '
    <div class="view-switch-btn-group">
        <button type="button" class="btn-icon-only active" id="btnViewTable" title="عرض جدول"><i class="fas fa-table-list"></i></button>
        <button type="button" class="btn-icon-only" id="btnViewCards" title="عرض بطاقات"><i class="fas fa-grip"></i></button>
    </div>
    <a href="orders.php" class="btn-icon-only" title="كافة الطلبات"><i class="fas fa-list"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Metric Summary Cards
<div class="stats-grid" style="margin-bottom: 1.25rem;">
    <div class="stat-box">
        <div class="stat-title">طلبات بانتظار قرارك</div>
        <div class="stat-value" style="color: #D97706;"><?= count($orders) ?></div>
        <div class="stat-desc">تتطلب دراسة الموديل وتقديم عرض السعر</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">متوسط زمن الاستجابة الموصى به</div>
        <div class="stat-value" style="color: #059669;">24 ساعة</div>
        <div class="stat-desc">لزيادة ثقة العميلات ونسبة اعتماد الطلب</div>
    </div>
</div> -->

<!-- Toolbar -->
<div class="toolbar" style="margin-bottom: 1.25rem;">
    <div class="toolbar-right">
        <form method="GET" action="" style="display: flex; gap: 0.5rem; align-items: center; width: 100%;">
            <input type="text" name="search" class="form-control" placeholder="بحث برقم الطلب، اسم العميلة، أو نوع الفستان..." value="<?= htmlspecialchars($search) ?>" style="min-width: 280px;">
            <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>
            <?php if ($search !== ''): ?>
                <a href="pending-orders.php" class="btn-icon-only btn-filter-reset" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Container 1: Table View -->
<div id="viewTableContainer" style="display: block;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميلة</th>
                    <th>نوع الموديل</th>
                    <th>تاريخ الإرسال</th>
                    <th>الحالة</th>
                    <th style="text-align: center;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد طلبات جديدة بانتظار المراجعة حالياً.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr data-href="order-review.php?id=<?= $o['id'] ?>" class="row-clickable">
                            <td><strong style="font-family: monospace; color: #612147;"><?= htmlspecialchars($o['order_number']) ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($o['customer_name']) ?></strong>
                                <div style="font-size: 0.72rem; color: #64748B;"><?= htmlspecialchars($o['customer_phone'] ?? '') ?></div>
                            </td>
                            <td><?= htmlspecialchars($o['item_type']) ?></td>
                            <td><span style="font-size: 0.76rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($o['created_at'])) ?></span></td>
                            <td><span style="color: #D97706; font-weight: 700;">بانتظار مراجعتك</span></td>
                            <td style="text-align: center;">
                                <div style="display: inline-flex; gap: 0.35rem;" onclick="event.stopPropagation();">
                                    <a href="order-review.php?id=<?= $o['id'] ?>&decision=accept" class="btn-icon-only btn-success" style="width: 28px; height: 28px; font-size: 0.75rem; background:#059669 !important;border-color:#059669 !important;color:#fff !important;" title="قبول الطلب">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="order-review.php?id=<?= $o['id'] ?>&decision=reject" class="btn-icon-only btn-danger" style="width: 28px; height: 28px; font-size: 0.75rem;" title="رفض / اعتذار عن الطلب">
                                        <i class="fas fa-xmark"></i>
                                    </a>
                                    <a href="order-details.php?id=<?= $o['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تفاصيل كاملة">
                                        <i class="fas fa-eye"></i>
                                    </a>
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
                        <strong style="font-family: monospace; color: #612147; font-size: 0.95rem;"><?= htmlspecialchars($o['order_number']) ?></strong>
                        <div style="font-size: 0.75rem; color: #64748B;"><?= htmlspecialchars($o['customer_name']) ?></div>
                    </div>
                    <span style="color: #D97706; font-weight: 700; font-size: 0.78rem;">جديد</span>
                </div>
                <div class="detail-panel-body" style="padding: 1rem; flex: 1;">
                    <div style="font-size: 0.82rem; color: #1E293B; margin-bottom: 0.5rem;">
                        <strong>نوع الموديل:</strong> <?= htmlspecialchars($o['item_type']) ?>
                    </div>
                    <div style="font-size: 0.76rem; color: #64748B;">
                        تاريخ الطلب: <?= date('Y-m-d H:i', strtotime($o['created_at'])) ?>
                    </div>
                </div>
                <div style="padding: 0.75rem 1rem; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <a href="order-review.php?id=<?= $o['id'] ?>" class="btn btn-primary btn-sm" style="font-weight: 700; font-size: 0.8rem;">
                        <i class="fas fa-signature"></i> مراجعة والبت في الطلب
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
        localStorage.setItem('AROVA_tailor_pending_orders_view', mode);
    }

    const saved = localStorage.getItem('AROVA_tailor_pending_orders_view') || 'table';
    applyView(saved);

    if (btnTable) btnTable.addEventListener('click', () => applyView('table'));
    if (btnCards) btnCards.addEventListener('click', () => applyView('cards'));
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

