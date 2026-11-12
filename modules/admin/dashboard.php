<?php
/**
 * AROVA — Master Administrator Dashboard
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// 1. Fetch Real Database Statistics
$totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTailors = (int)$db->query("SELECT COUNT(*) FROM tailors")->fetchColumn();
$totalShops = (int)$db->query("SELECT COUNT(*) FROM fabric_shops")->fetchColumn();
$totalCustomers = (int)$db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$activeOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('completed', 'cancelled', 'rejected', 'draft')")->fetchColumn();
$totalRevenue = (float)$db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'")->fetchColumn();

// 2. Fetch Recent Registrations
$recentUsersStmt = $db->query("
    SELECT id, username, full_name, phone_number, role, status, created_at 
    FROM users 
    ORDER BY id DESC 
    LIMIT 6
");
$recentUsers = $recentUsersStmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Recent Platform Orders
$recentOrdersStmt = $db->query("
    SELECT o.id, o.order_number, o.item_type, o.status, o.tailoring_price, o.created_at,
           u_cust.full_name AS customer_name,
           t.shop_name AS tailor_shop_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN tailors t ON o.tailor_id = t.id
    ORDER BY o.id DESC 
    LIMIT 6
");
$recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Urgent Complaints Requiring Admin Intervention
$urgentComplaintsStmt = $db->query("
    SELECT c.*, u_from.full_name AS complainant_name, u_against.full_name AS against_name
    FROM complaints c
    JOIN users u_from ON c.complainant_user_id = u_from.id
    LEFT JOIN users u_against ON c.against_user_id = u_against.id
    WHERE c.status IN ('open', 'under_review')
    ORDER BY c.id DESC
    LIMIT 4
");
$urgentComplaints = $urgentComplaintsStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch Analytics Data for Interactive Charts
$monthsMap = [];
$monthNamesAr = [
    '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
    '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
    '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
];
for ($i = 5; $i >= 0; $i--) {
    $mKey = date('Y-m', strtotime("-$i months"));
    $mNum = date('m', strtotime("-$i months"));
    $mYear = date('Y', strtotime("-$i months"));
    $monthsMap[$mKey] = [
        'label' => ($monthNamesAr[$mNum] ?? date('M', strtotime("-$i months"))) . " {$mYear}",
        'orders' => 0,
        'revenue' => 0.0
    ];
}

$monthlyOrdersStmt = $db->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total_orders
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym
    ORDER BY ym ASC
");
foreach ($monthlyOrdersStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($monthsMap[$r['ym']])) {
        $monthsMap[$r['ym']]['orders'] = (int)$r['total_orders'];
    }
}

$monthlyRevStmt = $db->query("
    SELECT DATE_FORMAT(recorded_at, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total_revenue
    FROM payments
    WHERE status = 'paid' AND recorded_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym
    ORDER BY ym ASC
");
foreach ($monthlyRevStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($monthsMap[$r['ym']])) {
        $monthsMap[$r['ym']]['revenue'] = (float)$r['total_revenue'];
    }
}

$chartLabels = array_column(array_values($monthsMap), 'label');
$chartOrders = array_column(array_values($monthsMap), 'orders');
$chartRevenue = array_column(array_values($monthsMap), 'revenue');

// Accounts distribution by role
$totalEmployees = (int)$db->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'employee')")->fetchColumn();
$userDistribution = [
    'خياطين الخياطة' => $totalTailors,
    'متاجر الأقمشة' => $totalShops,
    'العميلات' => $totalCustomers,
    'فريق العمل والعمليات' => $totalEmployees
];

$activeMenu = 'dashboard';
$pageTitle = 'الرئيسية';
$pageSubtitle = 'المراقبة المركزية للمنصة، تدفق العمليات التشغيلية، ومؤشرات الأداء اللحظية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php']
];

// $pageActions = '
//     <a href="dashboard.php" class="btn-icon-only" title="تحديث المؤشرات"><i class="fas fa-arrows-rotate"></i></a>
//     <a href="add-user.php" class="btn-icon-only btn-primary" title="إضافة مستخدم جديد"><i class="fas fa-user-plus"></i></a>
// ';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- KPI Stats Grid -->
<div class="stats-grid-admin">
    <div class="stat-box-admin">
        <div class="stat-header">
            <span>إجمالي الحسابات</span>
            <i class="fas fa-users" style="color: #6B21A8;"></i>
        </div>
        <div class="stat-value"><?= number_format($totalUsers) ?></div>
        <div class="stat-footer">
            <?= $totalTailors ?> خياط • <?= $totalShops ?> متجر • <?= $totalCustomers ?> عميلة
        </div>
    </div>

    <div class="stat-box-admin">
        <div class="stat-header">
            <span>الطلبات النشطة حالياً</span>
            <i class="fas fa-clock" style="color: #D97706;"></i>
        </div>
        <div class="stat-value"><?= number_format($activeOrders) ?></div>
        <div class="stat-footer">
            من إجمالي <?= number_format($totalOrders) ?> طلب مسجل
        </div>
    </div>

    <div class="stat-box-admin">
        <div class="stat-header">
            <span>إجمالي المقبوضات </span>
            <i class="fas fa-sack-dollar" style="color: #059669;"></i>
        </div>
        <div class="stat-value"><?= number_format($totalRevenue, 2) ?> <small style="font-size: 0.8rem;">ر.ي</small></div>
        <div class="stat-footer">
            دفعات التفصيل والأقمشة 
        </div>
    </div>

    <div class="stat-box-admin">
        <div class="stat-header">
            <span>الشكاوى المفتوحة</span>
            <i class="fas fa-shield-halved" style="color: <?= $openComplaintsCount > 0 ? '#DC2626' : '#059669' ?>;"></i>
        </div>
        <div class="stat-value" style="color: <?= $openComplaintsCount > 0 ? '#DC2626' : '#059669' ?>;">
            <?= number_format($openComplaintsCount) ?>
        </div>
        <div class="stat-footer">
            <?= $totalPendingVerifications > 0 ? "يوجد {$totalPendingVerifications} حساب قيد المراجعة" : "تم الحل" ?>
        </div>
    </div>
</div>

<!-- Interactive Executive Analytics Charts -->
<div class="charts-grid">
    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-line" ></i>
                <span>مؤشر نمو الطلبات الشهرية </span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">آخر 6 أشهر</span>
        </div>
        <div class="chart-card-body">
            <canvas id="adminPlatformTrendChart"></canvas>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-pie"></i>
                <span>توزيع الحسابات </span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">حسب الدور</span>
        </div>
        <div class="chart-card-body">
            <canvas id="adminAccountsDoughnut"></canvas>
        </div>
    </div>
</div>

<?php if (!empty($urgentComplaints)): ?>
    <div class="detail-panel" style="margin-bottom: 1.25rem;">
        <div class="detail-panel-header" style="background: #FEF2F2;">
            <h3 class="detail-panel-title" style="color: #991B1B;">
                <i class="fas fa-triangle-exclamation"></i>
                <span>شكاوي جديدة</span>
            </h3>
            <a href="complaints.php" class="" style="text-decoration:underline; color: #991B1B;" title="كافة الشكاوى">الكل</a>
        </div>
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th>رقم الشكوى</th>
                        <th>مقدمة الشكوى</th>
                        <th>الطرف المشكو ضده</th>
                        <th>موضوع الشكوى</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th style="text-align: center;">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urgentComplaints as $cmp): ?>
                        <tr data-href="complaint-details.php?id=<?= $cmp['id'] ?>" class="row-clickable">
                            <td style="font-weight: 700; font-family: monospace; color: #DC2626;"><?= htmlspecialchars($cmp['complaint_number']) ?></td>
                            <td><strong><?= htmlspecialchars($cmp['complainant_name']) ?></strong></td>
                            <td><?= htmlspecialchars($cmp['against_name'] ?? 'المنصة') ?></td>
                            <td><?= htmlspecialchars(mb_strimwidth($cmp['subject'], 0, 45, '...')) ?></td>
                            <td><?= renderComplaintStatusBadge($cmp['status']) ?></td>
                            <td><span style="font-size: 0.75rem; color: #64748B;"><?= date('Y-m-d', strtotime($cmp['created_at'])) ?></span></td>
                            <td style="text-align: center;">
                                <a href="complaint-details.php?id=<?= $cmp['id'] ?>" class="btn-icon-only" title="معالجة وحل"><i class="fas fa-gavel"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Left Main Column: Recent Orders and Operations -->
    <div class="two-col-main">
        
        <!-- Recent Orders Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-clipboard-list"></i>
                    <span>أحدث الطلبات </span>
                </h3>
                <a href="orders.php" class="" style="text-decoration:underline;" title="كافة الطلبات">الكل</a>
            </div>
            
            <div class="table-responsive">
                <table class="table-excel">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>العميلة</th>
                            <th>الخياط</th>
                            <th>نوع القطعة</th>
                            <th>السعر</th>
                            <th>الحالة</th>
                            <th>تاريخ الطلب</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #94A3B8; padding: 2rem;">لا توجد طلبات مسجلة بعد.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ro): ?>
                                <tr data-href="order-details.php?id=<?= $ro['id'] ?>" class="row-clickable">
                                    <td style="font-weight: 700; font-family: monospace; color: #1E293B;"><?= htmlspecialchars($ro['order_number']) ?></td>
                                    <td><strong><?= htmlspecialchars($ro['customer_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($ro['tailor_shop_name'] ?? 'غير محدد') ?></td>
                                    <td><?= htmlspecialchars($ro['item_type']) ?></td>
                                    <td><strong style="color: #059669;"><?= $ro['tailoring_price'] ? number_format((float)$ro['tailoring_price'], 2) . ' ر.ي' : '—' ?></strong></td>
                                    <td><?= renderAdminOrderStatusBadge($ro['status']) ?></td>
                                    <td><span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($ro['created_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Registered Users Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-user-clock"></i>
                    <span>آخر الحسابات</span>
                </h3>
                <a href="users.php" class="" style="text-decoration:underline;" title="كافة المستخدمين">الكل</a>
            </div>
            
            <div class="table-responsive">
                <table class="table-excel">
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الاسم الكامل</th>
                            <th>رقم الجوال</th>
                            <th>الدور</th>
                            <th>الحالة</th>
                            <th>تاريخ الانضمام</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $ru): ?>
                            <tr data-href="user-details.php?id=<?= $ru['id'] ?>" class="row-clickable">
                                <td style="font-weight: 700; font-family: monospace; color: #612147;"><?= htmlspecialchars($ru['username']) ?></td>
                                <td><strong><?= htmlspecialchars($ru['full_name']) ?></strong></td>
                                <td><bdi style="font-size: 0.76rem; color: #64748B;"><?= htmlspecialchars($ru['phone_number']) ?></bdi></td>
                                <td><?= renderUserRoleBadge($ru['role']) ?></td>
                                <td><?= renderUserStatusBadge($ru['status']) ?></td>
                                <td><span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($ru['created_at'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Right Side Column: Fast Management Shortcuts & Audits -->
    <div class="two-col-side">
        
        <!-- Fast Actions Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-bolt"></i>
                    <span>إجراءات إدارية سريعة</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="padding: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem;">
                <a href="add-user.php" class="nav-item" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B;">
                    <i class="fas fa-user-plus" style="color: #6B21A8;"></i>
                    <span>إضافة خياط أو متجر جديد</span>
                </a>
                <a href="tailors.php?verified=0" class="nav-item" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B;">
                    <i class="fas fa-id-badge" style="color: #0284C7;"></i>
                    <span>مراجعة الحسابات </span>
                    <?php if ($unverifiedTailorsCount > 0): ?>
                        <span class="badge badge-info-count"><?= $unverifiedTailorsCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="complaints.php?status=open" class="nav-item" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B;">
                    <i class="fas fa-shield-halved" style="color: #DC2626;"></i>
                    <span>الشكاوي</span>
                    <?php if ($openComplaintsCount > 0): ?>
                        <span class="badge badge-count"><?= $openComplaintsCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="activity-logs.php" class="nav-item" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B;">
                    <i class="fas fa-list-check" style="color: #475569;"></i>
                    <span>مراجعة النشاط </span>
                </a>
                <a href="settings.php" class="nav-item" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B;">
                    <i class="fas fa-sliders" style="color: #64748B;"></i>
                    <span>اعدادات المنصة</span>
                </a>
            </div>
        </div>

        <!-- System Architecture & Security Snapshot
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-server" style="color: #10B981;"></i>
                    <span>حالة النظام والبيئة</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.78rem; color: #475569; display: flex; flex-direction: column; gap: 0.5rem;">
                <div style="display: flex; justify-content: space-between;">
                    <span>بيئة التشغيل:</span>
                    <strong style="color: #1E293B;">PHP Native <?= PHP_VERSION ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>قاعدة البيانات:</span>
                    <strong style="color: #1E293B;">MySQL (PDO)</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>حماية الحسابات:</span>
                    <strong style="color: #059669;"><i class="fas fa-shield-check"></i> نشطة (BCRYPT)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-top: 1px dashed #E2E8F0; padding-top: 0.4rem;">
                    <span>سلسلة الترقيم:</span>
                    <strong style="color: #6B21A8;">SequenceService Atomic</strong>
                </div>
            </div>
        </div> -->

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;

    // 1. Platform Monthly Trend Chart (Orders & Revenue)
    const ctxTrend = document.getElementById('adminPlatformTrendChart');
    if (ctxTrend) {
        new Chart(ctxTrend, {
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [
                    {
                        type: 'bar',
                        label: 'عدد الطلبات',
                        data: <?= json_encode($chartOrders) ?>,
                        backgroundColor: 'rgba(97, 33, 71, 0.7)',
                        hoverBackgroundColor: '#612147',
                        borderColor: '#612147',
                        borderWidth: 1,
                        borderRadius: 4,
                        barPercentage: 0.5,
                        yAxisID: 'yOrders'
                    },
                    {
                        type: 'line',
                        label: 'المقبوضات (ر.ي)',
                        data: <?= json_encode($chartRevenue) ?>,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.1)',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#059669',
                        pointBorderColor: '#FFFFFF',
                        pointRadius: 4,
                        fill: true,
                        tension: 0.35,
                        yAxisID: 'yRevenue'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'top',
                        rtl: true,
                        labels: {
                            font: { family: 'Tajawal, sans-serif', size: 12 },
                            usePointStyle: true,
                            boxWidth: 8
                        }
                    },
                    tooltip: {
                        rtl: true,
                        titleFont: { family: 'Tajawal, sans-serif' },
                        bodyFont: { family: 'Tajawal, sans-serif' }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Tajawal, sans-serif', size: 11 } }
                    },
                    yOrders: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        ticks: { precision: 0, font: { family: 'Tajawal, sans-serif', size: 11 } },
                        title: { display: true, text: 'الطلبات', font: { family: 'Tajawal, sans-serif', size: 11 } },
                        grid: { display: false }
                    },
                    yRevenue: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: { font: { family: 'Tajawal, sans-serif', size: 11 } },
                        title: { display: true, text: 'المقبوضات (ر.ي)', font: { family: 'Tajawal, sans-serif', size: 11 } },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }

    // 2. Accounts Distribution Doughnut Chart
    const ctxDoughnut = document.getElementById('adminAccountsDoughnut');
    if (ctxDoughnut) {
        new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($userDistribution)) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($userDistribution)) ?>,
                    backgroundColor: ['#612147', '#0284C7', '#D97706', '#10B981'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        rtl: true,
                        labels: {
                            font: { family: 'Tajawal, sans-serif', size: 11 },
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 12
                        }
                    },
                    tooltip: {
                        rtl: true,
                        titleFont: { family: 'Tajawal, sans-serif' },
                        bodyFont: { family: 'Tajawal, sans-serif' }
                    }
                },
                cutout: '68%'
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
