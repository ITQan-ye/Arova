<?php
/**
 * AROVA — Operations Employee Dashboard
 * Strict implementation of AQ Admin Design System.
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

// Strict Role Guard
requireRole(ROLE_EMPLOYEE);

$currentUser = getCurrentUser();
$db = getDBConnection();

$pageTitle = 'لوحة المتابعة والتشغيل';
$pageSubtitle = 'متابعة دورة الطلبات وتنسيق مراحل التنفيذ بين العميلات والخياطين';
$activeMenu = 'dashboard';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'فريق التشغيل', 'url' => getBaseUrl('modules/employee/dashboard.php')],
    ['title' => 'المتابعة اليومية', 'url' => '']
];

// Fetch Real Statistics
$activeOrdersCount = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('completed', 'cancelled')")->fetchColumn();
$verifiedTailorsCount = (int)$db->query("SELECT COUNT(*) FROM tailors WHERE is_verified = 1")->fetchColumn();
$complaintsCount = (int)$db->query("SELECT COUNT(*) FROM complaints WHERE status = 'open'")->fetchColumn();
$designsCount = (int)$db->query("SELECT COUNT(*) FROM designs WHERE is_active = 1")->fetchColumn();

// Fetch Recent Orders for Operations Monitoring
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT o.id, o.order_number, o.status, COALESCE(o.tailoring_price, 0) AS tailoring_price, o.created_at, 
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone,
           t.shop_name AS tailor_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE :search OR u_cust.full_name LIKE :search OR t.shop_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($statusFilter !== '') {
    $sql .= " AND o.status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY o.id DESC LIMIT 20";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageActionsHtml = '
    <a href="' . getBaseUrl('modules/employee/dashboard.php') . '" class="aq-btn aq-btn-secondary aq-btn-icon" title="تحديث السجلات" aria-label="تحديث"><i class="fa-solid fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/../../includes/dashboard-layout-start.php';
require_once __DIR__ . '/../../includes/dashboard-page-header.php';
?>

<!-- KPI Stats Grid -->
<div class="stats-grid">
    <div class="stat-box">
        <div class="stat-title">الطلبات قيد المتابعة والتشغيل</div>
        <div class="stat-value"><?= number_format($activeOrdersCount) ?></div>
        <div class="stat-desc">طلبات جارية تتطلب متابعة مستمرة</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">الخياطين الموثقين النشطة</div>
        <div class="stat-value"><?= number_format($verifiedTailorsCount) ?></div>
        <div class="stat-desc">جاهزة لاستقبال وتفصيل الطلبات</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">الشكاوى المفتوحة</div>
        <div class="stat-value" style="color: #DC2626;"><?= number_format($complaintsCount) ?></div>
        <div class="stat-desc">تتطلب تدخلاً ومعالجة من المشرف</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">التصاميم المنشورة</div>
        <div class="stat-value"><?= number_format($designsCount) ?></div>
        <div class="stat-desc">متاحة في  العام</div>
    </div>
</div>

<!-- Toolbar: Filter & View Switcher -->
<form method="GET" action="<?= getBaseUrl('modules/employee/dashboard.php') ?>" class="toolbar">
    <div class="toolbar-filters">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" name="search" placeholder="بحث برقم الطلب، العميلة، أو الخياط..." value="<?= htmlspecialchars($search) ?>">
        </div>

        <select name="status" class="select" onchange="this.form.submit()">
            <option value="">كافة حالات الطلب</option>
            <option value="pending_tailor_review" <?= $statusFilter === 'pending_tailor_review' ? 'selected' : '' ?>>قيد مراجعة الخياط</option>
            <option value="awaiting_fabric" <?= $statusFilter === 'awaiting_fabric' ? 'selected' : '' ?>>بانتظار توريد القماش</option>
            <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>قيد التفصيل</option>
            <option value="ready_for_fitting" <?= $statusFilter === 'ready_for_fitting' ? 'selected' : '' ?>>جاهز للبروفة</option>
            <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>مكتمل</option>
        </select>

        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <a href="<?= getBaseUrl('modules/employee/dashboard.php') ?>" class="btn btn-secondary btn-sm">إلغاء التصفية</a>
        <?php endif; ?>
    </div>

    <!-- Phase 4: View Switcher -->
    <?php
    $viewKey = 'employee_orders';
    $tableTargetId = 'employeeOrdersTable';
    $cardTargetId = 'employeeOrdersCard';
    $defaultView = 'table';
    require __DIR__ . '/../../includes/dashboard-view-switcher.php';
    ?>
</form>

<?php if (!empty($orders)): ?>

    <!-- Table View -->
    <div id="employeeOrdersTable" class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 110px;">رقم الطلب</th>
                    <th>العميلة</th>
                    <th>الخياط المشرف</th>
                    <th>سعر الخياطة</th>
                    <th>حالة الطلب</th>
                    <th>تاريخ الإنشاء</th>
                    <th style="text-align: left;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td style="font-weight: 700; color: var(--color-primary); font-family: monospace;">
                            <?= htmlspecialchars($ord['order_number']) ?>
                        </td>
                        <td style="font-weight: 600;">
                            <?= htmlspecialchars($ord['customer_name']) ?>
                            <div style="font-size: 0.75rem; color: #64748B;" dir="ltr"><?= htmlspecialchars($ord['customer_phone']) ?></div>
                        </td>
                        <td>
                            <?= htmlspecialchars($ord['tailor_name'] ?: '—') ?>
                        </td>
                        <td style="font-weight: 700;">
                            <?= number_format($ord['tailoring_price'], 2) ?> ر.ي
                        </td>
                        <td>
                            <span class="badgebadge-neutral">
                                <?= htmlspecialchars($ord['status']) ?>
                            </span>
                        </td>
                        <td style="color: #64748B; font-size: 0.8rem;">
                            <?= date('Y-m-d H:i', strtotime($ord['created_at'])) ?>
                        </td>
                        <td style="text-align: left;">
                            <div class="row-actions" style="justify-content: flex-end;">
                                <button type="button" class="btn-icon-only btn-sm" title="متابعة مسار الطلب" onclick="alert('متابعة مسار الطلب: <?= htmlspecialchars($ord['order_number']) ?>')"><i class="fas fa-route"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="pagination">
            <div>عرض <?= count($orders) ?> طلب</div>
            <div>الصفحة 1 من 1</div>
        </div>
    </div>

    <!-- Card View (Phase 4) -->
    <div id="employeeOrdersCard" class="card-grid-view" style="display: none;">
        <?php foreach ($orders as $ord): ?>
            <div class="item-card">
                <div class="item-card-header">
                    <div>
                        <div class="item-card-title"><?= htmlspecialchars($ord['order_number']) ?></div>
                        <div style="font-size: 0.8rem; color: #64748B;"><?= htmlspecialchars($ord['customer_name']) ?></div>
                    </div>
                    <span class="badgebadge-neutral"><?= htmlspecialchars($ord['status']) ?></span>
                </div>
                <div class="item-card-body">
                    <div class="card-field-row">
                        <span class="card-field-label">الخياط:</span>
                        <span class="card-field-value"><?= htmlspecialchars($ord['tailor_name'] ?: 'قيد التعيين') ?></span>
                    </div>
                    <div class="card-field-row">
                        <span class="card-field-label">سعر الخياطة:</span>
                        <span class="card-field-value"><?= number_format($ord['tailoring_price'], 2) ?> ر.ي</span>
                    </div>
                    <div class="card-field-row">
                        <span class="card-field-label">تاريخ الإنشاء:</span>
                        <span class="card-field-value"><?= date('Y-m-d', strtotime($ord['created_at'])) ?></span>
                    </div>
                </div>
                <div class="item-card-actions">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="alert('تفاصيل: <?= htmlspecialchars($ord['order_number']) ?>')">متابعة المسار</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <div class="empty-state">
        <div class="empty-icon"><i class="fa-solid fa-inbox" style="font-size: 1.5rem; color: #94A3B8;"></i></div>
        <div class="empty-title">لا توجد طلبات جارية حالياً</div>
        <div class="empty-text">لا توجد سجلات طلبات تتطابق مع معايير البحث المحددة أو لم يتم إنشاء طلبات بعد.</div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/dashboard-layout-end.php'; ?>
