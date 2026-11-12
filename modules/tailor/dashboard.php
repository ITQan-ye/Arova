<?php
/**
 * AROVA — Tailor & Atelier Dashboard Overview
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Order Cascade
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'delete_order' && $orderId > 0) {
        $chk = $db->prepare("SELECT order_number FROM orders WHERE id = ? AND tailor_id = ?");
        $chk->execute([$orderId, $tailorId]);
        $ordNum = $chk->fetchColumn();

        if ($ordNum) {
            try {
                deleteOrderCascade($db, $orderId);
                logAdminActivity($db, $userId, 'delete_order', "حذف الطلب رقم {$ordNum} (معرف: {$orderId}) من لوحة الخياط");
                $_SESSION['flash_success'] = "تم حذف الطلب ({$ordNum}) وكافة سجلاته بنجاح.";
            } catch (Exception $e) {
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الطلب: " . $e->getMessage();
            }
        }
    }
    header("Location: dashboard.php");
    exit;
}

$activeMenu = 'dashboard';
$pageTitle = 'لوحة إدارة خياط الخياطة';
$pageSubtitle = 'متابعة طلبات التفصيل الواردة، مراحل التنفيذ، مواعيد التجربة، وتصاميم الخياط';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => '']
];

// Fetch Real Statistics
$newOrdersStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE tailor_id = ? AND status = 'pending_tailor_review'");
$newOrdersStmt->execute([$tailorId]);
$newOrdersCount = (int)$newOrdersStmt->fetchColumn();

$inProgressStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE tailor_id = ? AND status IN ('awaiting_fabric', 'ready_to_start', 'in_progress', 'ready_for_fitting')");
$inProgressStmt->execute([$tailorId]);
$inProgressCount = (int)$inProgressStmt->fetchColumn();

$designsStmt = $db->prepare("SELECT COUNT(*) FROM designs WHERE tailor_id = ?");
$designsStmt->execute([$tailorId]);
$myDesignsCount = (int)$designsStmt->fetchColumn();

$appStmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE tailor_id = ? AND status IN ('pending', 'confirmed') AND appointment_date >= CURDATE()");
$appStmt->execute([$tailorId]);
$appointmentsCount = (int)$appStmt->fetchColumn();

// Fetch Completed Orders Count & Revenue
$revStmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments p JOIN orders o ON p.order_id = o.id WHERE o.tailor_id = ? AND p.status = 'paid'");
$revStmt->execute([$tailorId]);
$totalRevenue = (float)$revStmt->fetchColumn();

// Fetch Recent Orders (Top 8)
$ordStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status, o.execution_stage,
           COALESCE(o.tailoring_price, 0) AS tailoring_price, o.delivery_date, o.created_at,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ?
    ORDER BY o.id DESC
    LIMIT 8
");
$ordStmt->execute([$tailorId]);
$recentOrders = $ordStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Upcoming Appointments (Top 5)
$appoListStmt = $db->prepare("
    SELECT a.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, o.order_number
    FROM appointments a
    JOIN customers c ON a.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN orders o ON a.order_id = o.id
    WHERE a.tailor_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date ASC
    LIMIT 5
");
$appoListStmt->execute([$tailorId]);
$upcomingAppointments = $appoListStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Analytics Data for Tailor Dashboard Charts
$monthNamesAr = [
    '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
    '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
    '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
];

// 1. Orders by Execution Stage
$stagesMap = [
    'pending' => ['label' => 'بانتظار البدء والمراجعة', 'count' => 0],
    'cutting' => ['label' => 'قص وتجهيز القماش', 'count' => 0],
    'sewing' => ['label' => 'الخياطة والتجميع', 'count' => 0],
    'fitting' => ['label' => 'جاهز للبروفة والمعاينة', 'count' => 0],
    'finishing' => ['label' => 'التشطيب والكي النهائي', 'count' => 0],
    'completed' => ['label' => 'مكتمل ومسلّم', 'count' => 0],
];
$stageStmt = $db->prepare("
    SELECT execution_stage, status, COUNT(*) as cnt 
    FROM orders 
    WHERE tailor_id = ? 
    GROUP BY execution_stage, status
");
$stageStmt->execute([$tailorId]);
foreach ($stageStmt->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
    $st = $sRow['status'];
    $es = $sRow['execution_stage'];
    if ($st === 'completed') {
        $stagesMap['completed']['count'] += (int)$sRow['cnt'];
    } elseif ($es === 'cutting') {
        $stagesMap['cutting']['count'] += (int)$sRow['cnt'];
    } elseif ($es === 'sewing') {
        $stagesMap['sewing']['count'] += (int)$sRow['cnt'];
    } elseif ($st === 'ready_for_fitting' || $es === 'fitting') {
        $stagesMap['fitting']['count'] += (int)$sRow['cnt'];
    } elseif ($es === 'finishing' || $st === 'completed_pending_delivery') {
        $stagesMap['finishing']['count'] += (int)$sRow['cnt'];
    } else {
        $stagesMap['pending']['count'] += (int)$sRow['cnt'];
    }
}
$tailorStageLabels = array_column(array_values($stagesMap), 'label');
$tailorStageCounts = array_column(array_values($stagesMap), 'count');

// 2. Monthly Revenue and Activity (Last 6 Months)
$tailorMonthsMap = [];
for ($i = 5; $i >= 0; $i--) {
    $mKey = date('Y-m', strtotime("-$i months"));
    $mNum = date('m', strtotime("-$i months"));
    $mYear = date('Y', strtotime("-$i months"));
    $tailorMonthsMap[$mKey] = [
        'label' => ($monthNamesAr[$mNum] ?? date('M', strtotime("-$i months"))) . " {$mYear}",
        'revenue' => 0.0,
        'orders' => 0
    ];
}

$revMonthsStmt = $db->prepare("
    SELECT DATE_FORMAT(p.recorded_at, '%Y-%m') AS ym, COALESCE(SUM(p.amount), 0) AS total_rev, COUNT(DISTINCT o.id) AS total_orders
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    WHERE o.tailor_id = ? AND p.status = 'paid' AND p.recorded_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym
    ORDER BY ym ASC
");
$revMonthsStmt->execute([$tailorId]);
foreach ($revMonthsStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($tailorMonthsMap[$r['ym']])) {
        $tailorMonthsMap[$r['ym']]['revenue'] = (float)$r['total_rev'];
        $tailorMonthsMap[$r['ym']]['orders'] = (int)$r['total_orders'];
    }
}
$tailorRevLabels = array_column(array_values($tailorMonthsMap), 'label');
$tailorRevData = array_column(array_values($tailorMonthsMap), 'revenue');
$tailorOrderData = array_column(array_values($tailorMonthsMap), 'orders');

$pageActions = '
    <a href="dashboard.php" class="btn-icon-only" title="تحديث البيانات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="' . htmlspecialchars(getBaseUrl('tailor-profile.php?id=' . $tailorId)) . '" class="btn-icon-only" title="معاينة الملف المهني العام" target="_blank"><i class="fas fa-arrow-up-right-from-square"></i></a>
    <a href="add-design.php" class="btn-icon-only btn-primary" title="إضافة تصميم جديد"><i class="fas fa-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Quick Stats Summary Grid -->
<div class="stats-grid">
    <div class="stat-box">
        <div class="stat-title">
            <span>طلبات بانتظار المراجعة</span>
            <i class="fas fa-inbox" style="color: #DC2626; font-size: 1rem;"></i>
        </div>
        <div class="stat-value" style="color: #DC2626;"><?= number_format($newOrdersCount) ?></div>
        <div class="stat-desc">تتطلب مراجعة وقبول الخياط للبدء</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">
            <span>طلبات قيد التنفيذ والقص</span>
            <i class="fas fa-scissors" style="color: var(--color-primary); font-size: 1rem;"></i>
        </div>
        <div class="stat-value" style="color: var(--color-primary);"><?= number_format($inProgressCount) ?></div>
        <div class="stat-desc">مراحل الخياطة والتجربة الجارية</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">
            <span>مواعيد التجربة القادمة</span>
            <i class="fas fa-calendar-check" style="color: #0284C7; font-size: 1rem;"></i>
        </div>
        <div class="stat-value" style="color: #0284C7;"><?= number_format($appointmentsCount) ?></div>
        <div class="stat-desc">جلسات قياس ومعاينة مجدولة بالخياط</div>
    </div>
    <div class="stat-box">
        <div class="stat-title">
            <span>إجمالي المقبوضات الموثقة</span>
            <i class="fas fa-sack-dollar" style="color: #059669; font-size: 1rem;"></i>
        </div>
        <div class="stat-value" style="color: #059669; font-size: 1.45rem;"><?= number_format($totalRevenue, 2) ?> <small style="font-size: 0.72rem;">ر.ي</small></div>
        <div class="stat-desc">مدفوعات العرابين والأجرة المسجلة</div>
    </div>
</div>

<!-- Alert for Pending Orders if any -->
<?php if ($newOrdersCount > 0): ?>
    <div style="background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 8px; padding: 0.85rem 1.15rem; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-bell" style="font-size: 1.25rem; color: #D97706;"></i>
            <div>
                <strong style="color: #92400E; font-size: 0.9rem;">لديكِ <?= $newOrdersCount ?> طلب تفصيل جديد بانتظار المراجعة والقبول!</strong>
                <p style="margin: 0; color: #B45309; font-size: 0.82rem;">يرجى مراجعة تفاصيل التصاميم والمواعيد المقترحة وتأكيد القبول أو الاعتذار للعميلة.</p>
            </div>
        </div>
        <a href="orders.php?status=pending_tailor_review" class="btn btn-primary" style="font-size: 0.82rem; padding: 0.45rem 1rem;">
            <i class="fas fa-eye"></i> مراجعة الطلبات الجديدة
        </a>
    </div>
<?php endif; ?>

<!-- Tailor Analytics & Operational Flow Charts -->
<div class="charts-grid">
    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-column" style="color: var(--color-primary);"></i>
                <span>توزيع الطلبات حسب مراحل التنفيذ الحرفية بالخياط</span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">المراحل الجارية</span>
        </div>
        <div class="chart-card-body">
            <canvas id="tailorStageChart"></canvas>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-area" style="color: #059669;"></i>
                <span>المقبوضات والإنتاجية الشهرية</span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">آخر 6 أشهر</span>
        </div>
        <div class="chart-card-body">
            <canvas id="tailorRevChart"></canvas>
        </div>
    </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="quick-actions-bar">
    <span style="font-weight: 700; color: #1E293B; font-size: 0.85rem; margin-left: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
        <i class="fas fa-bolt" style="color: var(--color-primary);"></i> إجراءات سريعة:
    </span>
    <a href="orders.php?status=pending_tailor_review" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-inbox"></i> مراجعة الطلبات الواردة (<?= $newOrdersCount ?>)
    </a>
    <a href="document-visit.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-ruler-combined"></i> توثيق المقاسات والسعر
    </a>
    <a href="add-design.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-plus"></i> نشر تصميم جديد
    </a>
    <a href="record-payment.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-hand-holding-dollar"></i> تسجيل سند قبض
    </a>
    <a href="schedule-settings.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-clock"></i> ضبط مواعيد الاستقبال
    </a>
</div>

<!-- Two-Column Workspace: Left: Recent Orders | Right: Upcoming Appointments -->
<div class="two-col-layout">
    
    <!-- Right Column: Recent Orders Table -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-clipboard-list" style="color: var(--color-primary);"></i>
                    <span>أحدث طلبات التفصيل الواردة للخياط</span>
                </h3>
                <a href="orders.php" style="font-size: 0.8rem; color: var(--color-primary); font-weight: 700; text-decoration: none;">
                    عرض كافة الطلبات <i class="fas fa-arrow-left" style="font-size: 0.7rem;"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table-excel">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>العميلة</th>
                            <th>نوع القطعة</th>
                            <th>الحالة</th>
                            <th>مرحلة الخياطة</th>
                            <th>تاريخ التسليم</th>
                            <th style="text-align: center;">إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد طلبات تفصيل واردة حتى الآن.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ro): ?>
                                <tr class="row-clickable" data-href="<?= $ro['status'] === 'pending_tailor_review' ? 'order-review.php?id=' . $ro['id'] : 'order-details.php?id=' . $ro['id'] ?>">
                                    <td>
                                        <strong style="color: #1E293B;"><?= htmlspecialchars($ro['order_number']) ?></strong>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #1E293B;"><?= htmlspecialchars($ro['customer_name']) ?></div>
                                        <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($ro['customer_phone']) ?></bdi></div>
                                    </td>
                                    <td><?= htmlspecialchars($ro['item_type']) ?></td>
                                    <td><?= renderTailorOrderStatusBadge($ro['status']) ?></td>
                                    <td>
                                        <span style="font-size: 0.76rem; color: #475569;">
                                            <?= renderTailorExecutionStageLabel($ro['execution_stage']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $ro['delivery_date'] ? date('Y-m-d', strtotime($ro['delivery_date'])) : '<span style="color:#94A3B8;">قيد التحديد</span>' ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;" onclick="event.stopPropagation();">
                                            <?php if ($ro['status'] === 'pending_tailor_review'): ?>
                                                <a href="order-review.php?id=<?= $ro['id'] ?>" class="btn-icon-only btn-sm btn-warning" title="مراجعة واعتماد الطلب">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="order-details.php?id=<?= $ro['id'] ?>" class="btn-icon-only btn-sm" title="تفاصيل الطلب">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            <?php endif; ?>
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('تأكيد حذف الطلب رقم <?= htmlspecialchars($ro['order_number']) ?> وكافة سجلاته نهائياً؟');">
                                                <input type="hidden" name="action" value="delete_order">
                                                <input type="hidden" name="order_id" value="<?= $ro['id'] ?>">
                                                <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف نهائي للطلب">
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
        </div>
    </div>

    <!-- Left Column: Upcoming Appointments & Atelier Quick Info -->
    <div class="two-col-side">
        
        <!-- Upcoming Appointments Card -->
        <div class="detail-panel" style="margin-bottom: 1.25rem;">
            <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="detail-panel-title">
                    <i class="fas fa-calendar-check" style="color: var(--color-primary);"></i>
                    <span>مواعيد التجربة القادمة</span>
                </div>
                <a href="appointments.php" style="font-size: 0.75rem; color: var(--color-primary); font-weight: 700;">الكل</a>
            </div>
            <div class="detail-panel-body" style="padding: 0.75rem 1rem;">
                <?php if (empty($upcomingAppointments)): ?>
                    <div style="text-align: center; padding: 1.5rem 0; color: #94A3B8;">
                        <i class="fas fa-calendar-xmark" style="font-size: 1.5rem; color: #CBD5E1; margin-bottom: 0.35rem;"></i>
                        <p style="margin: 0; font-size: 0.82rem;">لا توجد مواعيد بروفات قادمة مجدولة.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                        <?php foreach ($upcomingAppointments as $ua): ?>
                            <div style="padding: 0.65rem 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 0.82rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                    <strong style="color: #1E293B;"><?= htmlspecialchars($ua['customer_name']) ?></strong>
                                    <?= renderAppointmentStatusBadge($ua['status']) ?>
                                </div>
                                <div style="display: flex; justify-content: space-between; color: #64748B; font-size: 0.76rem;">
                                    <span><i class="fas fa-calendar"></i> <?= date('Y-m-d', strtotime($ua['appointment_date'])) ?></span>
                                    <span><i class="fas fa-clock"></i> <?= date('h:i A', strtotime($ua['appointment_time'?? ''])) ?></span>
                                </div>
                                <?php if (!empty($ua['notes'])): ?>
                                    <div style="color: #475569; font-size: 0.75rem; margin-top: 0.25rem;">
                                        <?= htmlspecialchars(mb_strimwidth($ua['notes'], 0, 45, '...')) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Atelier Profile Snapshot Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-store" style="color: var(--color-primary);"></i>
                    <span>بيانات الخياط</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">اسم الخياط:</span>
                        <strong style="color: #1E293B;"><?= htmlspecialchars($tailor['shop_name']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">المدينة:</span>
                        <span><?= htmlspecialchars($tailor['city']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">التقييم العام:</span>
                        <span>
                            <?= number_format($tailor['rating_avg'], 1) ?> 
                            <i class="fas fa-star" style="color: #F59E0B; font-size: 0.75rem;"></i> 
                            (<?= (int)$tailor['rating_count'] ?>)
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">التصاميم المنشورة:</span>
                        <strong><?= $myDesignsCount ?> تصاميم</strong>
                    </div>
                </div>

                <div style="margin-top: 1rem; border-top: 1px solid #F1F5F9; padding-top: 0.75rem;">
                    <a href="profile.php" class="btn btn-outline-secondary btn-sm" style="width: 100%; text-align: center; font-size: 0.82rem; display: block;">
                        <i class="fas fa-pen"></i> تعديل بيانات الخياط
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;

    // 1. Orders by Execution Stage (Bar Chart)
    const ctxStage = document.getElementById('tailorStageChart');
    if (ctxStage) {
        new Chart(ctxStage, {
            type: 'bar',
            data: {
                labels: <?= json_encode($tailorStageLabels) ?>,
                datasets: [{
                    label: 'عدد الطلبات',
                    data: <?= json_encode($tailorStageCounts) ?>,
                    backgroundColor: [
                        'rgba(217, 119, 6, 0.75)',
                        'rgba(2, 132, 199, 0.75)',
                        'rgba(97, 33, 71, 0.75)',
                        'rgba(147, 51, 234, 0.75)',
                        'rgba(16, 185, 129, 0.75)',
                        'rgba(5, 150, 105, 0.85)'
                    ],
                    borderColor: [
                        '#D97706',
                        '#0284C7',
                        '#612147',
                        '#9333EA',
                        '#10B981',
                        '#059669'
                    ],
                    borderWidth: 1.5,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        rtl: true,
                        titleFont: { family: 'Tajawal, sans-serif' },
                        bodyFont: { family: 'Tajawal, sans-serif' }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Tajawal, sans-serif', size: 10.5 } }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 5,
                        ticks: { precision: 0, font: { family: 'Tajawal, sans-serif', size: 11 } },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }

    // 2. Monthly Revenue Trend (Line / Area Chart)
    const ctxRev = document.getElementById('tailorRevChart');
    if (ctxRev) {
        new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: <?= json_encode($tailorRevLabels) ?>,
                datasets: [
                    {
                        label: 'المقبوضات (ر.ي)',
                        data: <?= json_encode($tailorRevData) ?>,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.12)',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#059669',
                        pointBorderColor: '#FFFFFF',
                        pointRadius: 4,
                        fill: true,
                        tension: 0.35,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        rtl: true,
                        labels: {
                            font: { family: 'Tajawal, sans-serif', size: 11 },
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
                        ticks: { font: { family: 'Tajawal, sans-serif', size: 10.5 } }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 1000,
                        ticks: {
                            precision: 0,
                            font: { family: 'Tajawal, sans-serif', size: 11 },
                            callback: function(val) { return val.toLocaleString('ar-EG') + ' ر.ي'; }
                        },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
