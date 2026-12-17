<?php
/**
 * AROVA — Tailor Portal: Appointments Schedule & Visits Hub
 * Use Case: UC-APP-01 & UC-APP-02
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Actions (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');

    // 1. Create New Appointment Action
    if ($action === 'create_appointment') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $appDate = trim($_POST['appointment_date'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['pending', 'confirmed']) ? $_POST['status'] : 'confirmed';

        if ($orderId <= 0 || empty($appDate)) {
            $_SESSION['flash_error'] = 'يرجى اختيار الطلب وتحديد تاريخ ووقت الموعد بدقة.';
        } else {
            // Verify order belongs to this tailor
            $vStmt = $db->prepare("SELECT id, customer_id, order_number FROM orders WHERE id = ? AND tailor_id = ?");
            $vStmt->execute([$orderId, $tailorId]);
            $orderRow = $vStmt->fetch(PDO::FETCH_ASSOC);

            if ($orderRow) {
                $insApp = $db->prepare("
                    INSERT INTO appointments (order_id, customer_id, tailor_id, appointment_date, status, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $insApp->execute([$orderId, (int)$orderRow['customer_id'], $tailorId, $appDate, $status]);

                // Update order status if awaiting appointment
                $updOrd = $db->prepare("
                    UPDATE orders 
                    SET status = 'appointment_confirmed', updated_at = NOW() 
                    WHERE id = ? AND status IN ('accepted', 'awaiting_appointment')
                ");
                $updOrd->execute([$orderId]);

                logOrderStatusChange(
                    $db,
                    $orderId,
                    'appointment_confirmed',
                    'none',
                    'حجز موعد زيارة وتجربة',
                    'تم تحديد موعد زيارة وتجربة بتاريخ: ' . $appDate,
                    $userId
                );

                notifyOrderParty(
                    $db,
                    $orderId,
                    'customer',
                    'تم تحديد موعد زيارة وتجربة جديد',
                    "حدد الخياط موعد زيارة جديد لطلبكِ رقم ({$orderRow['order_number']}) بتاريخ: {$appDate}. نرحب بكِ في الموعد المحدد.",
                    "modules/customer/appointments.php",
                    'appointment'
                );

                $_SESSION['flash_success'] = 'تم حجز وتسجيل موعد الزيارة الجديد بنجاح للطلب رقم (' . $orderRow['order_number'] . ') وتم إشعار العميلة.';
            } else {
                $_SESSION['flash_error'] = 'تعذر تسجيل الموعد: الطلب المختار غير صحيح أو غير مرتبط بكِ.';
            }
        }
        header("Location: appointments.php");
        exit;
    }

    // 2. Quick Status Actions
    $appId = (int)($_POST['appointment_id'] ?? 0);
    if ($appId > 0) {
        $appFetch = $db->prepare("SELECT a.*, o.order_number FROM appointments a LEFT JOIN orders o ON a.order_id = o.id WHERE a.id = ? AND a.tailor_id = ?");
        $appFetch->execute([$appId, $tailorId]);
        $appRow = $appFetch->fetch(PDO::FETCH_ASSOC);

        if ($action === 'confirm' && $appRow) {
            $stmt = $db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$appId, $tailorId]);

            // Keep order status aligned
            $db->prepare("UPDATE orders SET status = 'appointment_confirmed', updated_at = NOW() WHERE id = ? AND status IN ('accepted', 'awaiting_appointment')")->execute([(int)$appRow['order_id']]);

            notifyOrderParty(
                $db,
                (int)$appRow['order_id'],
                'customer',
                'تم تأكيد موعد زيارتكِ',
                "أكد الخياط موعد الزيارة وأخذ المقاسات بتاريخ: " . date('Y-m-d h:i A', strtotime($appRow['appointment_date'])),
                "modules/customer/appointments.php",
                'appointment'
            );

            $_SESSION['flash_success'] = 'تم تأكيد موعد الزيارة بنجاح وإشعار العميلة!';
        } elseif ($action === 'complete' && $appRow) {
            $stmt = $db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$appId, $tailorId]);

            notifyOrderParty(
                $db,
                (int)$appRow['order_id'],
                'customer',
                'تمت الزيارة والقياس بنجاح',
                "تمت جلسة الزيارة وأخذ المقاسات لطلبكِ رقم ({$appRow['order_number']}) بنجاح. سيتم توثيق كافة التفاصيل والبدء في الخياطة.",
                "modules/customer/order-details.php?id=" . (int)$appRow['order_id'],
                'appointment'
            );

            $_SESSION['flash_success'] = 'تم تسجيل اكتمال الزيارة والتجربة بنجاح!';
        } elseif ($action === 'cancel' && $appRow) {
            $reason = trim($_POST['cancellation_reason'] ?? 'اعتذار الخياط عن الموعد');
            $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled', cancellation_reason = ? WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$reason, $appId, $tailorId]);

            notifyOrderParty(
                $db,
                (int)$appRow['order_id'],
                'customer',
                'تم إلغاء موعد الزيارة من الخياط',
                "تم إلغاء موعد الزيارة المحدد لطلبكِ رقم ({$appRow['order_number']}). السبب: {$reason}. يمكنكِ حجز موعد بديل في أي وقت.",
                "modules/customer/book-appointment.php?order_id=" . (int)$appRow['order_id'],
                'appointment'
            );

            $_SESSION['flash_success'] = 'تم إلغاء الموعد وتوثيق السبب وإشعار العميلة.';
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM appointments WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$appId, $tailorId]);
            $_SESSION['flash_success'] = 'تم حذف سجل الموعد بنجاح.';
        }
    }
    header("Location: appointments.php");
    exit;
}

$statusFilter = trim($_GET['status'] ?? '');
$searchFilter = trim($_GET['search'] ?? '');

$sql = "
    SELECT a.*, o.order_number, o.item_type, o.status AS order_status,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM appointments a
    JOIN customers c ON a.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN orders o ON a.order_id = o.id
    WHERE a.tailor_id = ?
";
$params = [$tailorId];

if ($statusFilter !== '') {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

if ($searchFilter !== '') {
    $sql .= " AND (u_cust.full_name LIKE ? OR u_cust.phone_number LIKE ? OR o.order_number LIKE ?)";
    $term = '%' . $searchFilter . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY a.appointment_date DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active orders for new appointment modal dropdown
$ordersQuery = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, u.full_name AS customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE o.tailor_id = ? AND o.status NOT IN ('cancelled', 'rejected', 'completed')
    ORDER BY o.id DESC
");
$ordersQuery->execute([$tailorId]);
$activeOrdersForApp = $ordersQuery->fetchAll(PDO::FETCH_ASSOC);

// Counts
$countStmt = $db->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count
    FROM appointments 
    WHERE tailor_id = ?
");
$countStmt->execute([$tailorId]);
$counts = $countStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'appointments';
$pageTitle = 'جدول مواعيد الزيارات والتجربة';
$pageSubtitle = 'متابعة وتأكيد مواعيد أخذ المقاسات وجلسات التجربة بالخياط';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'جدول المواعيد', 'url' => '']
];

$pageActions = '
    <button type="button" onclick="toggleNewAppointmentModal()" class="btn-icon-only btn-primary" title="تسجيل موعد زيارة جديد"><i class="fas fa-plus"></i></button>
    <a href="document-visit.php" class="btn-icon-only" title="توثيق مقاسات الزيارة"><i class="fas fa-ruler-combined"></i></a>
    <a href="schedule-settings.php" class="btn-icon-only" title="إعداد أوقات الاستقبال"><i class="fas fa-clock"></i></a>
    <a href="appointments.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Collapsible Modal / Panel: Add New Appointment -->
<div id="newAppointmentModal" class="detail-panel" style="display: none; margin-bottom: 1.5rem; border: 1px solid var(--color-primary); background: #FFFFFF;">
    <div class="detail-panel-header" style="background: rgba(97, 33, 71, 0.04);">
        <div class="detail-panel-title">
            <i class="fas fa-calendar-plus" style="color: var(--color-primary);"></i>
            <span>حجز وتسجيل موعد زيارة جديد</span>
        </div>
        <button type="button" class="btn-icon-only" onclick="toggleNewAppointmentModal()" title="إغلاق"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="detail-panel-body" style="padding: 1.25rem;">
        <form method="POST" action="" id="newAppointmentForm"> <?= getCsrfField() ?>
            <input type="hidden" name="action" value="create_appointment">

            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">
                        اختيار الطلب / العميلة: <span style="color: #DC2626;">*</span>
                    </label>
                    <select name="order_id" class="form-control" required>
                        <option value="">-- اختر الطلب المعني بالزيارة --</option>
                        <?php foreach ($activeOrdersForApp as $ord): ?>
                            <option value="<?= $ord['id'] ?>">
                                <?= htmlspecialchars($ord['order_number']) ?> — <?= htmlspecialchars($ord['customer_name']) ?> (<?= htmlspecialchars($ord['item_type']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        تاريخ ووقت الموعد: <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="datetime-local" name="appointment_date" class="form-control" 
                           value="<?= date('Y-m-d\TH:i', strtotime('+1 day 10:00')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        حالة الموعد الأولية:
                    </label>
                    <select name="status" class="form-control">
                        <option value="confirmed" selected>مؤكد مباشرة</option>
                        <option value="pending">بانتظار التأكيد</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center; margin-top: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.5rem; font-weight: 700;">
                    حفظ وتأكيد الموعد
                </button>
                <button type="button" onclick="toggleNewAppointmentModal()" class="btn btn-outline-secondary" style="padding: 0.55rem 1.25rem;">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Status Filter Tabs -->
<div class="tabs-nav" style="margin-bottom: 1.25rem;">
    <a href="appointments.php" class="tab-item <?= $statusFilter === '' ? 'active' : '' ?>">
        <span>كافة المواعيد</span>
        <span class="tab-badge"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="appointments.php?status=pending" class="tab-item <?= $statusFilter === 'pending' ? 'active' : '' ?>">
        <span>بانتظار التأكيد</span>
        <?php if ($counts['pending_count'] > 0): ?>
            <span class="tab-badge" style="background: #EF4444; color: #fff;"><?= (int)$counts['pending_count'] ?></span>
        <?php else: ?>
            <span class="tab-badge">0</span>
        <?php endif; ?>
    </a>
    <a href="appointments.php?status=confirmed" class="tab-item <?= $statusFilter === 'confirmed' ? 'active' : '' ?>">
        <span>مواعيد مؤكدة</span>
        <span class="tab-badge"><?= (int)$counts['confirmed_count'] ?></span>
    </a>
    <a href="appointments.php?status=completed" class="tab-item <?= $statusFilter === 'completed' ? 'active' : '' ?>">
        <span>مكتملة</span>
        <span class="tab-badge"><?= (int)$counts['completed_count'] ?></span>
    </a>
</div>

<!-- Toolbar: Filter and View Switcher -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex: 1; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 220px; position: relative;">
                <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
                <input type="text" name="search" class="form-control" placeholder="ابحث باسم العميلة أو رقم الهاتف أو رقم الطلب..." 
                       value="<?= htmlspecialchars($searchFilter) ?>" style="padding-right: 32px;">
            </div>

            <div style="width: 170px;">
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="">كافة الحالات</option>
                    <?php foreach (APPOINTMENT_STATUS_LABELS as $k => $lbl): ?>
                        <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

            <?php if ($statusFilter !== '' || $searchFilter !== ''): ?>
                <a href="appointments.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
            <?php endif; ?>
        </form>

        <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;">
            <button type="button" class="btn btn-sm active" id="btnViewTable" title="عرض جدول Excel" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                <i class="fas fa-table-list"></i>
            </button>
            <button type="button" class="btn btn-sm" id="btnViewCards" title="عرض بطاقات تفاعلية" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                <i class="fas fa-grip"></i>
            </button>
        </div>
    </div>
</div>

<!-- Table View -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th>رقم الموعد</th>
                    <th>تاريخ ووقت الموعد</th>
                    <th>العميلة والاتصال</th>
                    <th>الطلب المرتبط</th>
                    <th>الحالة</th>
                    <th style="text-align: center; width: 190px;">الإجراءات السريعة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appointments)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد مواعيد مطابقة لمعايير البحث.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><strong>#APP-<?= str_pad($a['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                            <td>
                                <strong style="color: #1E293B; font-size: 0.88rem;">
                                    <?= date('Y-m-d', strtotime($a['appointment_date'])) ?>
                                </strong>
                                <div style="font-size: 0.76rem; color: #64748B;">
                                    <?= date('h:i A', strtotime($a['appointment_date'])) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($a['customer_name']) ?></div>
                                <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($a['customer_phone']) ?></bdi></div>
                            </td>
                            <td>
                                <?php if (!empty($a['order_number'])): ?>
                                    <a href="order-details.php?id=<?= $a['order_id'] ?>" style="color: var(--color-primary); font-weight: 700; text-decoration: none;">
                                        <?= htmlspecialchars($a['order_number']) ?>
                                    </a>
                                    <div style="font-size: 0.75rem; color: #64748B;"><?= htmlspecialchars($a['item_type'] ?? '') ?></div>
                                <?php else: ?>
                                    <span style="color: #94A3B8;">استشارة عامة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $statusStyle = 'color: #64748B; font-weight: 700;';
                                if ($a['status'] === 'confirmed') $statusStyle = 'color: #0284C7; font-weight: 700;';
                                elseif ($a['status'] === 'completed') $statusStyle = 'color: #059669; font-weight: 700;';
                                elseif ($a['status'] === 'cancelled') $statusStyle = 'color: #DC2626; font-weight: 700;';
                                ?>
                                <span style="<?= $statusStyle ?>">
                                    <?= APPOINTMENT_STATUS_LABELS[$a['status']] ?? $a['status'] ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">
                                    <?php if ($a['status'] === 'pending'): ?>
                                        <form method="POST" action="" style="display: inline;"> <?= getCsrfField() ?>
                                            <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                            <input type="hidden" name="action" value="confirm">
                                            <button type="submit" class="btn-icon-only btn-sm btn-success" title="تأكيد الموعد">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($a['status'] === 'confirmed'): ?>
                                        <a href="document-visit.php?order_id=<?= $a['order_id'] ?>&appointment_id=<?= $a['id'] ?>" class="btn-icon-only btn-sm btn-primary" title="توثيق المقاسات للزيارة">
                                            <i class="fas fa-ruler-combined"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;"> <?= getCsrfField() ?>
                                            <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                            <input type="hidden" name="action" value="complete">
                                            <button type="submit" class="btn-icon-only btn-sm btn-success" title="تسجيل اكتمال الزيارة">
                                                <i class="fas fa-check-double"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($a['status'] !== 'cancelled' && $a['status'] !== 'completed'): ?>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('هل تريدين إلغاء هذا الموعد؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="btn-icon-only btn-sm" title="إلغاء الموعد">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سجل الموعد نهائياً؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف سجل الموعد">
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

<!-- Cards View -->
<div id="viewCardsContainer" class="card-grid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php foreach ($appointments as $a): ?>
        <div class="design-card" style="background: #fff; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1.25rem; display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                <div>
                    <span style="font-size: 0.75rem; color: #94A3B8; font-weight: 700;">#APP-<?= str_pad($a['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    <h4 style="font-size: 0.95rem; font-weight: 700; color: #1E293B; margin: 0.2rem 0;"><?= htmlspecialchars($a['customer_name']) ?></h4>
                    <div style="font-size: 0.78rem; color: #64748B;"><bdi><?= htmlspecialchars($a['customer_phone']) ?></bdi></div>
                </div>
                <span class="badge" style="font-size: 0.72rem;">
                    <?= APPOINTMENT_STATUS_LABELS[$a['status']] ?? $a['status'] ?>
                </span>
            </div>

            <div style="background: #F8FAFC; border: 1px solid #F1F5F9; border-radius: 6px; padding: 0.65rem 0.75rem; margin-bottom: 1rem; font-size: 0.82rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                    <span style="color: #64748B;">التاريخ:</span>
                    <strong><?= date('Y-m-d', strtotime($a['appointment_date'])) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                    <span style="color: #64748B;">الوقت:</span>
                    <strong><?= date('h:i A', strtotime($a['appointment_date'])) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #64748B;">الطلب:</span>
                    <?php if (!empty($a['order_number'])): ?>
                        <span style="color: var(--color-primary); font-weight: 700;"><?= htmlspecialchars($a['order_number']) ?></span>
                    <?php else: ?>
                        <span>استشارة عامة</span>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display: flex; gap: 0.4rem; margin-top: auto; border-top: 1px solid #F1F5F9; padding-top: 0.75rem;">
                <?php if ($a['status'] === 'confirmed'): ?>
                    <a href="document-visit.php?order_id=<?= $a['order_id'] ?>&appointment_id=<?= $a['id'] ?>" class="btn btn-primary btn-sm" style="flex: 1; text-align: center; font-size: 0.78rem;">
                        توثيق المقاسات
                    </a>
                <?php elseif ($a['status'] === 'pending'): ?>
                    <form method="POST" action="" style="flex: 1;"> <?= getCsrfField() ?>
                        <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="action" value="confirm">
                        <button type="submit" class="btn btn-success btn-sm" style="width: 100%; font-size: 0.78rem;">
                            تأكيد الموعد
                        </button>
                    </form>
                <?php else: ?>
                    <span style="font-size: 0.78rem; color: #94A3B8; margin: auto;">الموعد منتهي</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function toggleNewAppointmentModal() {
    const p = document.getElementById('newAppointmentModal');
    if (p) {
        p.style.display = (p.style.display === 'none' || p.style.display === '') ? 'block' : 'none';
        if (p.style.display === 'block') {
            p.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
