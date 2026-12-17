<?php
/**
 * AROVA — Customer Portal Dashboard
 * Strict implementation of AQ Admin Design System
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
                logAdminActivity($db, $userId, 'delete_order', "حذف الطلب رقم {$ordNum} (معرف: {$orderId}) من لوحة تحكم العميلة");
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
$pageTitle = 'لوحة التحكم';
$pageSubtitle = 'متابعة مراحل تفصيل فساتينكِ، مواعيد الزيارات، واعتماد الطلبات';
$breadcrumbs = [
    ['title' => 'لوحة التحكم', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// 1. Fetch Real Statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
$stmt->execute([$customerId]);
$totalOrders = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status IN ('ready_to_start', 'in_progress', 'ready_for_fitting', 'alteration_requested')");
$stmt->execute([$customerId]);
$inProgressOrders = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status = 'awaiting_customer_approval'");
$stmt->execute([$customerId]);
$awaitingApprovalOrders = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE customer_id = ? AND status IN ('pending', 'confirmed') AND appointment_date >= NOW()");
$stmt->execute([$customerId]);
$upcomingAppointments = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status = 'completed'");
$stmt->execute([$customerId]);
$completedOrders = (int)$stmt->fetchColumn();

// 2. Fetch Pending Action Orders (Awaiting Approval or Awaiting Appointment)
$actionStmt = $db->prepare("
    SELECT o.id, o.order_number, o.status, o.item_type, t.shop_name AS tailor_name
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    WHERE o.customer_id = ? AND o.status IN ('awaiting_customer_approval', 'accepted', 'ready_for_fitting')
    ORDER BY o.updated_at DESC
    LIMIT 3
");
$actionStmt->execute([$customerId]);
$actionOrders = $actionStmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Recent Orders (Limit 8)
$recentOrdersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.status, o.execution_stage, o.item_type, o.fabric_source,
           COALESCE(o.tailoring_price, 0) AS tailoring_price, o.delivery_date, o.created_at,
           t.shop_name AS tailor_name, t.city AS tailor_city,
           d.title AS design_title, d.primary_image AS design_image
    FROM orders o
    LEFT JOIN tailors t ON o.tailor_id = t.id
    LEFT JOIN designs d ON o.design_id = d.id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC
    LIMIT 8
");
$recentOrdersStmt->execute([$customerId]);
$recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Next Appointment
$nextAppStmt = $db->prepare("
    SELECT a.id, a.order_id, a.appointment_date, a.status,
           t.shop_name AS tailor_name, t.city AS tailor_city, t.address AS tailor_address,
           o.order_number
    FROM appointments a
    JOIN tailors t ON a.tailor_id = t.id
    JOIN orders o ON a.order_id = o.id
    WHERE a.customer_id = ? AND a.status IN ('pending', 'confirmed') AND a.appointment_date >= NOW()
    ORDER BY a.appointment_date ASC
    LIMIT 1
");
$nextAppStmt->execute([$customerId]);
$nextAppointment = $nextAppStmt->fetch(PDO::FETCH_ASSOC);

// 5. Fetch Analytics Data for Customer Dashboard Charts
$monthNamesAr = [
    '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
    '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
    '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
];

$custStatusMap = [
    'بانتظار الاعتماد' => $awaitingApprovalOrders,
    'قيد الخياطة والقص' => $inProgressOrders,
    'مكتملة ومسلّمة' => $completedOrders,
    'طلبات أخرى' => max(0, $totalOrders - ($awaitingApprovalOrders + $inProgressOrders + $completedOrders))
];

$custMonthsMap = [];
for ($i = 5; $i >= 0; $i--) {
    $mKey = date('Y-m', strtotime("-$i months"));
    $mNum = date('m', strtotime("-$i months"));
    $mYear = date('Y', strtotime("-$i months"));
    $custMonthsMap[$mKey] = [
        'label' => ($monthNamesAr[$mNum] ?? date('M', strtotime("-$i months"))) . " {$mYear}",
        'spend' => 0.0,
        'orders' => 0
    ];
}

$custSpendStmt = $db->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COALESCE(SUM(tailoring_price), 0) AS total_spend, COUNT(*) AS total_orders
    FROM orders
    WHERE customer_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym
    ORDER BY ym ASC
");
$custSpendStmt->execute([$customerId]);
foreach ($custSpendStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if (isset($custMonthsMap[$r['ym']])) {
        $custMonthsMap[$r['ym']]['spend'] = (float)$r['total_spend'];
        $custMonthsMap[$r['ym']]['orders'] = (int)$r['total_orders'];
    }
}
$custMonthsLabels = array_column(array_values($custMonthsMap), 'label');
$custMonthsSpend = array_column(array_values($custMonthsMap), 'spend');
$custMonthsOrders = array_column(array_values($custMonthsMap), 'orders');
?>

<!-- Action Alerts for Immediate Attention -->
<?php foreach ($actionOrders as $act): ?>
    <?php if ($act['status'] === 'awaiting_customer_approval'): ?>
        <div class="action-alert">
            <div class="action-alert-content">
                <i class="fas fa-file-signature"></i>
                <div>
                    <strong>طلب اعتماد التفاصيل والتكلفة:</strong>
                    أنهى الخياط <strong><?= htmlspecialchars($act['tailor_name']) ?></strong> توثيق المقاسات والتسعير للطلب 
                    <strong><?= htmlspecialchars($act['order_number']) ?></strong> (<?= htmlspecialchars($act['item_type']) ?>).
                </div>
            </div>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-approval.php?id=' . $act['id'])) ?>" class="btn btn-primary" style="padding: 0.4rem 0.9rem; font-size: 0.85rem; white-space: nowrap;">
                <i class="fas fa-check-double"></i> مراجعة واعتماد
            </a>
        </div>
    <?php elseif ($act['status'] === 'accepted'): ?>
        <div class="action-alert" style="background: #EFF6FF; border-color: #BFDBFE;">
            <div class="action-alert-content">
                <i class="fas fa-calendar-plus" style="color: #2563EB;"></i>
                <div>
                    <strong>طلب مقبول بانتظار حجز الموعد:</strong>
                    وافق الخياط <strong><?= htmlspecialchars($act['tailor_name']) ?></strong> على طلبك 
                    <strong><?= htmlspecialchars($act['order_number']) ?></strong>. يُرجى حجز موعد الزيارة وأخذ المقاسات.
                </div>
            </div>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/book-appointment.php?order_id=' . $act['id'])) ?>" class="btn btn-primary" style="background:#2563EB; border-color:#2563EB; padding: 0.4rem 0.9rem; font-size: 0.85rem; white-space: nowrap;">
                <i class="fas fa-calendar-check"></i> حجز موعد
            </a>
        </div>
    <?php elseif ($act['status'] === 'ready_for_fitting'): ?>
        <div class="action-alert" style="background: #FDF4FF; border-color: #F0ABFC;">
            <div class="action-alert-content">
                <i class="fas fa-vest-patches" style="color: #A21CAF;"></i>
                <div>
                    <strong>القطعة جاهزة للبروفة والمعاينة:</strong>
                    الطلب <strong><?= htmlspecialchars($act['order_number']) ?></strong> جاهز للتجربة في خياط الخياط <strong><?= htmlspecialchars($act['tailor_name']) ?></strong>.
                </div>
            </div>
            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $act['id'])) ?>" class="btn btn-primary" style="background:#A21CAF; border-color:#A21CAF; padding: 0.4rem 0.9rem; font-size: 0.85rem; white-space: nowrap;">
                <i class="fas fa-eye"></i> تفاصيل التجربة
            </a>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<!-- Real KPI Statistics Grid -->
<div class="stats-grid">
    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">إجمالي الطلبات</div>
            <div class="metric-value"><?= number_format($totalOrders) ?></div>
            <div class="metric-sub">جميع الطلبات السابقة والجارية</div>
        </div>
        <div class="metric-icon burgundy">
            <i class="fas fa-shopping-bag"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">قيد التنفيذ والخياطة</div>
            <div class="metric-value" style="color: #2563EB;"><?= number_format($inProgressOrders) ?></div>
            <div class="metric-sub">بالمراحل الحرفية المختلفة</div>
        </div>
        <div class="metric-icon blue">
            <i class="fas fa-scissors"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">بانتظار اعتمادكِ</div>
            <div class="metric-value" style="color: <?= $awaitingApprovalOrders > 0 ? '#D97706' : '#64748B' ?>;"><?= number_format($awaitingApprovalOrders) ?></div>
            <div class="metric-sub">تفاصيل ومقاسات وتكلفة</div>
        </div>
        <div class="metric-icon gold">
            <i class="fas fa-signature"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-card-info">
            <div class="metric-title">المواعيد القادمة</div>
            <div class="metric-value" style="color: #10B981;"><?= number_format($upcomingAppointments) ?></div>
            <div class="metric-sub">جلسات القياس والتجربة</div>
        </div>
        <div class="metric-icon green">
            <i class="fas fa-calendar-check"></i>
        </div>
    </div>
</div>

<!-- Customer Activity & Orders Analytics Charts -->
<div class="charts-grid">
    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-pie" style="color: var(--color-primary, #4A1E2D);"></i>
                <span>حالة طلبات التفصيل الخاصة بكِ</span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">توزيع الحالات</span>
        </div>
        <div class="chart-card-body">
            <canvas id="customerOrdersChart"></canvas>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-card-header">
            <h4 class="chart-card-title">
                <i class="fas fa-chart-column" style="color: #059669;"></i>
                <span>إنفاقكِ الشهري على التفصيل</span>
            </h4>
            <span style="font-size: 0.72rem; color: #64748B;">آخر 6 أشهر</span>
        </div>
        <div class="chart-card-body">
            <canvas id="customerSpendingChart"></canvas>
        </div>
    </div>
</div>

<!-- Layout Split: Recent Orders (Main) + Sidebar Info (Next Appointment & Quick Links) -->
<div style="display: grid; grid-template-columns: 2.2fr 1fr; gap: 1.5rem; align-items: start;">

    <!-- Left Column: Recent Orders with View Switcher -->
    <div class="detail-panel">
        <div class="detail-panel-header">
            <div class="detail-panel-title">
                <i class="fas fa-clock-rotate-left" style="color: var(--color-primary, #4A1E2D);"></i>
                <span>أحدث طلبات التفصيل</span>
            </div>
            
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <!-- View Switcher -->
                <div class="btn-group" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;">
                    <button type="button" id="btnViewTable" class="btn btn-sm active" title="عرض جدول تفصيلي" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569;">
                        <i class="fas fa-table-cells"></i>
                    </button>
                    <button type="button" id="btnViewCards" class="btn btn-sm" title="عرض بطاقات مرئية" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569;">
                        <i class="fas fa-grip-vertical"></i>
                    </button>
                </div>
                
                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/my-orders.php')) ?>" class="btn btn-sm" style="font-size: 0.8rem; color: var(--color-primary); font-weight: 600;">
                    عرض الكل <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>
                </a>
            </div>
        </div>

        <div class="detail-panel-body" style="padding: 0;">
            <!-- 1. Table View (Excel Dense Style) -->
            <div id="viewTableContainer" style="overflow-x: auto;">
                <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                            <th style="padding: 0.75rem 1rem;">رقم الطلب</th>
                            <th style="padding: 0.75rem 1rem;">القطعة / التصميم</th>
                            <th style="padding: 0.75rem 1rem;">الخياط</th>
                            <th style="padding: 0.75rem 1rem;">الحالة</th>
                            <th style="padding: 0.75rem 1rem;">مرحلة التنفيذ</th>
                            <th style="padding: 0.75rem 1rem;">التكلفة</th>
                            <th style="padding: 0.75rem 1rem; text-align: center;">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="7" style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                                    لا توجد أي طلبات مسجلة حتى الآن
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ro): ?>
                                <tr class="row-clickable" data-href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $ro['id'])) ?>" style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                        <?= htmlspecialchars($ro['order_number']) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <div style="font-weight: 600; color: #334155;">
                                            <?= htmlspecialchars($ro['design_title'] ?: $ro['item_type']) ?>
                                        </div>
                                        <small style="color: #94A3B8;"><?= htmlspecialchars($ro['item_type']) ?></small>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <div style="color: #1E293B;"><?= htmlspecialchars($ro['tailor_name'] ?: 'لم يُحدد') ?></div>
                                        <small style="color: #94A3B8;"><?= htmlspecialchars($ro['tailor_city'] ?? '') ?></small>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <?= renderOrderStatusBadge($ro['status']) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #475569;">
                                        <?= renderOrderExecutionCell($ro['status'], $ro['execution_stage']) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-weight: 600; color: #0F172A;">
                                        <?= $ro['tailoring_price'] > 0 ? formatPrice($ro['tailoring_price']) : 'قيد التسعير' ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: center;">
                                        <div style="display: inline-flex; gap: 0.35rem; align-items: center; justify-content: center;" onclick="event.stopPropagation();">
                                            <?php if (in_array($ro['status'], ['rejected', 'cancelled'], true)): ?>
                                                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php?reorder_id=' . $ro['id'])) ?>" class="btn-icon-only btn-sm btn-primary" title="إعادة الطلب واختيار خياط آخر">
                                                    <i class="fas fa-rotate-right"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $ro['id'])) ?>" class="btn-icon-only btn-sm" title="تفاصيل الطلب">
                                                <i class="fas fa-file-invoice"></i>
                                            </a>
                                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-tracking.php?id=' . $ro['id'])) ?>" class="btn-icon-only btn-sm" title="تتبع مراحل الإنجاز">
                                                <i class="fas fa-route"></i>
                                            </a>
                                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الطلب <?= htmlspecialchars($ro['order_number']) ?> نهائياً؟');"> <?= getCsrfField() ?>
                                                <input type="hidden" name="action" value="delete_order">
                                                <input type="hidden" name="order_id" value="<?= $ro['id'] ?>">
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
                <?php foreach ($recentOrders as $ro): ?>
                    <div class="order-catalog-card">
                            <div class="card-head">
                                <span style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($ro['order_number']) ?></span>
                                <?= renderOrderStatusBadge($ro['status']) ?>
                            </div>
                            <div class="card-body">
                                <div style="font-weight: 700; color: #0F172A; font-size: 1rem;">
                                    <?= htmlspecialchars($ro['design_title'] ?: $ro['item_type']) ?>
                                </div>
                                <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                    <i class="fas fa-scissors"></i>
                                    <span>الخياط: <?= htmlspecialchars($ro['tailor_name'] ?: 'غير محدد') ?></span>
                                </div>
                                <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                    <i class="fas fa-layer-group"></i>
                                    <span>المرحلة: <?= renderOrderExecutionCell($ro['status'], $ro['execution_stage']) ?></span>
                                </div>
                                <div style="font-size: 0.85rem; color: #64748B; display: flex; align-items: center; gap: 0.4rem;">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>السعر: <strong><?= $ro['tailoring_price'] > 0 ? formatPrice($ro['tailoring_price']) : 'قيد التسعير' ?></strong></span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <?php if (in_array($ro['status'], ['rejected', 'cancelled'], true)): ?>
                                    <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/create-order.php?reorder_id=' . $ro['id'])) ?>" class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
                                        <i class="fas fa-rotate-right"></i> إعادة الطلب
                                    </a>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-details.php?id=' . $ro['id'])) ?>" class="btn btn-sm btn-outline-secondary" style="font-size: 0.8rem;">
                                    <i class="fas fa-eye"></i> التفاصيل
                                </a>
                                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/order-tracking.php?id=' . $ro['id'])) ?>" class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
                                    <i class="fas fa-route"></i> تتبع الطلب
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
        </div>
    </div>

    <!-- Right Column: Next Appointment & Quick Discoveries -->
    <div>
        <!-- Next Appointment Widget -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-calendar-alt" style="color: #2563EB;"></i>
                    <span>الموعد القادم</span>
                </div>
                <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/appointments.php')) ?>" class="btn btn-sm" style="font-size: 0.8rem; color: var(--color-primary); font-weight: 600;">
                    كل المواعيد
                </a>
            </div>
            <div class="detail-panel-body">
                <?php if ($nextAppointment): ?>
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1rem; text-align: center;">
                        <div style="font-size: 0.85rem; color: #64748B; margin-bottom: 0.25rem;">
                            طلب رقم: <strong><?= htmlspecialchars($nextAppointment['order_number']) ?></strong>
                        </div>
                        <div style="font-size: 1.2rem; font-weight: 800; color: #1E293B; margin-bottom: 0.5rem;">
                            <?= date('d M Y — h:i A', strtotime($nextAppointment['appointment_date'])) ?>
                        </div>
                        <div style="display: inline-block; margin-bottom: 0.75rem;">
                            <?= renderAppointmentStatusBadge($nextAppointment['status']) ?>
                        </div>
                        <div style="font-size: 0.85rem; color: #475569; border-top: 1px solid #E2E8F0; padding-top: 0.75rem; text-align: right;">
                            <div><i class="fas fa-cut" style="color:#C5A059;"></i> الخياط: <?= htmlspecialchars($nextAppointment['tailor_name']) ?></div>
                            <div><i class="fas fa-location-dot" style="color:#EF4444;"></i> <?= htmlspecialchars($nextAppointment['tailor_city'] . ' - ' . $nextAppointment['tailor_address']) ?></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; color: #94A3B8; padding: 1.5rem 0;">
                        <i class="fas fa-calendar-xmark" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0; font-size: 0.9rem;">لا توجد مواعيد قادمة مجدولة</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Access Shortcuts -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-compass" style="color: var(--color-gold, #C5A059);"></i>
                    <span>استكشاف واختيار</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 0.5rem 1rem;">
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.5rem;">
                    <li>
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/tailors.php')) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.75rem; border-radius: 6px; text-decoration: none; color: #1E293B; background: #F8FAFC; transition: background 0.2s;">
                            <span style="display: flex; align-items: center; gap: 0.65rem; font-weight: 600; font-size: 0.88rem;">
                                <i class="fas fa-scissors" style="color: var(--color-primary);"></i>
                                 الخياطين والخياطين
                            </span>
                            <i class="fas fa-chevron-left" style="font-size: 0.75rem; color: #94A3B8;"></i>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/designs.php')) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.75rem; border-radius: 6px; text-decoration: none; color: #1E293B; background: #F8FAFC; transition: background 0.2s;">
                            <span style="display: flex; align-items: center; gap: 0.65rem; font-weight: 600; font-size: 0.88rem;">
                                <i class="fas fa-layer-group" style="color: #2563EB;"></i>
                                معرض تصاميم المنصة
                            </span>
                            <i class="fas fa-chevron-left" style="font-size: 0.75rem; color: #94A3B8;"></i>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/fabric-shops.php')) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.75rem; border-radius: 6px; text-decoration: none; color: #1E293B; background: #F8FAFC; transition: background 0.2s;">
                            <span style="display: flex; align-items: center; gap: 0.65rem; font-weight: 600; font-size: 0.88rem;">
                                <i class="fas fa-store" style="color: #059669;"></i>
                                متاجر الأقمشة المتوفرة
                            </span>
                            <i class="fas fa-chevron-left" style="font-size: 0.75rem; color: #94A3B8;"></i>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/measurements.php')) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.75rem; border-radius: 6px; text-decoration: none; color: #1E293B; background: #F8FAFC; transition: background 0.2s;">
                            <span style="display: flex; align-items: center; gap: 0.65rem; font-weight: 600; font-size: 0.88rem;">
                                <i class="fas fa-ruler-combined" style="color: #D97706;"></i>
                                إدارة مقاساتي المحفوظة
                            </span>
                            <i class="fas fa-chevron-left" style="font-size: 0.75rem; color: #94A3B8;"></i>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;

    // 1. Orders Status Distribution (Doughnut Chart)
    const ctxOrders = document.getElementById('customerOrdersChart');
    if (ctxOrders) {
        new Chart(ctxOrders, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($custStatusMap)) ?>,
                datasets: [{
                    data: <?= json_encode(array_values($custStatusMap)) ?>,
                    backgroundColor: [
                        '#D97706',
                        '#2563EB',
                        '#059669',
                        '#94A3B8'
                    ],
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
                            padding: 10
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

    // 2. Monthly Spending (Bar Chart)
    const ctxSpend = document.getElementById('customerSpendingChart');
    if (ctxSpend) {
        new Chart(ctxSpend, {
            type: 'bar',
            data: {
                labels: <?= json_encode($custMonthsLabels) ?>,
                datasets: [
                    {
                        label: 'الإنفاق (ر.ي)',
                        data: <?= json_encode($custMonthsSpend) ?>,
                        backgroundColor: 'rgba(5, 150, 105, 0.75)',
                        hoverBackgroundColor: '#059669',
                        borderColor: '#059669',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        barPercentage: 0.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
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
                        ticks: { font: { family: 'Tajawal, sans-serif', size: 11 } },
                        title: { display: true, text: 'ر.ي', font: { family: 'Tajawal, sans-serif', size: 11 } },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }
});
</script>

<style>
@media (max-width: 992px) {
    div[style*="grid-template-columns: 2.2fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
