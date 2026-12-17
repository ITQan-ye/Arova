<?php
/**
 * AROVA — Master Admin: User Profile & Role Overview
 * Detailed two-column inspection of user account, role specifics, and audits.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    $_SESSION['flash_error'] = 'رقم المستخدم غير صالح.';
    header("Location: users.php");
    exit;
}

// Fetch user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['flash_error'] = 'المستخدم غير موجود.';
    header("Location: users.php");
    exit;
}

// Handle Status & Reset Password Actions (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    
    if ($action === 'toggle_status') {
        if ($user['id'] === $adminId) {
            $_SESSION['flash_error'] = 'لا يمكن إيقاف حسابك الإداري الحالي.';
        } else {
            $newStatus = ($user['status'] === 'active') ? 'suspended' : 'active';
            $upd = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $upd->execute([$newStatus, $userId]);
            $user['status'] = $newStatus;

            $statusAr = ($newStatus === 'active') ? 'تنشيط' : 'إيقاف';
            logAdminActivity($db, $adminId, 'toggle_user_status', "تم {$statusAr} حساب {$user['full_name']} ({$user['username']})");
            $_SESSION['flash_success'] = "تم تحديث حالة الحساب إلى ({$newStatus}).";
        }
    }

    if ($action === 'reset_password') {
        $defaultPass = $user['username'];
        $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
        $updP = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $updP->execute([$hash, $userId]);

        logAdminActivity($db, $adminId, 'reset_password', "إعادة تعيين كلمة المرور لرقم التسلسل الافتراضي للمستخدم {$user['full_name']} ({$user['username']})");
        $_SESSION['flash_success'] = "تمت إعادة تعيين كلمة المرور إلى الرقم التسلسلي الافتراضي: [{$defaultPass}].";
    }

    if ($action === 'delete_user') {
        if ($user['id'] === $adminId) {
            $_SESSION['flash_error'] = 'لا يمكن حذف حسابك الإداري الحالي.';
        } else {
            try {
                $uid = (int)$user['id'];
                deleteUserCascade($db, $uid);
                logAdminActivity($db, $adminId, 'delete_user', "حذف حساب المستخدم {$user['full_name']} ({$user['username']}) وكافة سجلاته المرتبطة به نهائياً");
                $_SESSION['flash_success'] = "تم حذف حساب المستخدم ({$user['full_name']}) وكافة السجلات والطلبات المرتبطة به بنجاح.";
                header("Location: users.php");
                exit;
            } catch (Exception $e) {
                error_log("[AROVA Delete User Error] " . $e->getMessage());
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف المستخدم: " . $e->getMessage();
            }
        }
    }

    header("Location: user-details.php?id=" . $userId);
    exit;
}

// Fetch Role Profile Information
$roleProfile = null;
$tailorStats = null;
$shopStats = null;
$customerStats = null;

if ($user['role'] === 'tailor') {
    $tStmt = $db->prepare("SELECT * FROM tailors WHERE user_id = ?");
    $tStmt->execute([$userId]);
    $roleProfile = $tStmt->fetch(PDO::FETCH_ASSOC);

    if ($roleProfile) {
        $tId = (int)$roleProfile['id'];
        $tailorStats = [
            'total_orders' => (int)$db->query("SELECT COUNT(*) FROM orders WHERE tailor_id = {$tId}")->fetchColumn(),
            'active_orders' => (int)$db->query("SELECT COUNT(*) FROM orders WHERE tailor_id = {$tId} AND status NOT IN ('completed','cancelled','rejected')")->fetchColumn(),
            'designs_count' => (int)$db->query("SELECT COUNT(*) FROM designs WHERE tailor_id = {$tId}")->fetchColumn(),
            'appointments_count' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE tailor_id = {$tId}")->fetchColumn()
        ];
    }
} elseif ($user['role'] === 'fabric_shop') {
    $sStmt = $db->prepare("SELECT * FROM fabric_shops WHERE user_id = ?");
    $sStmt->execute([$userId]);
    $roleProfile = $sStmt->fetch(PDO::FETCH_ASSOC);

    if ($roleProfile) {
        $sId = (int)$roleProfile['id'];
        $shopStats = [
            'fabrics_count' => (int)$db->query("SELECT COUNT(*) FROM fabrics WHERE shop_id = {$sId}")->fetchColumn(),
            'orders_count' => (int)$db->query("SELECT COUNT(DISTINCT order_id) FROM order_fabrics WHERE shop_id = {$sId}")->fetchColumn()
        ];
    }
} elseif ($user['role'] === 'customer') {
    $cStmt = $db->prepare("SELECT * FROM customers WHERE user_id = ?");
    $cStmt->execute([$userId]);
    $roleProfile = $cStmt->fetch(PDO::FETCH_ASSOC);

    if ($roleProfile) {
        $cId = (int)$roleProfile['id'];
        $customerStats = [
            'total_orders' => (int)$db->query("SELECT COUNT(*) FROM orders WHERE customer_id = {$cId}")->fetchColumn(),
            'completed_orders' => (int)$db->query("SELECT COUNT(*) FROM orders WHERE customer_id = {$cId} AND status = 'completed'")->fetchColumn(),
            'measurements_count' => (int)$db->query("SELECT COUNT(*) FROM measurements WHERE customer_id = {$cId}")->fetchColumn()
        ];
    }
} elseif ($user['role'] === 'employee') {
    $eStmt = $db->prepare("SELECT * FROM employees WHERE user_id = ?");
    $eStmt->execute([$userId]);
    $roleProfile = $eStmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch Historical Orders for this user record
$historicalOrders = [];
if ($user['role'] === 'tailor' && $roleProfile) {
    $tId = (int)$roleProfile['id'];
    $hoStmt = $db->prepare("
        SELECT o.id, o.order_number, o.item_type, o.status, o.tailoring_price, o.created_at,
               u_cust.full_name AS counterpart_name
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        WHERE o.tailor_id = ?
        ORDER BY o.id DESC LIMIT 15
    ");
    $hoStmt->execute([$tId]);
    $historicalOrders = $hoStmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($user['role'] === 'customer' && $roleProfile) {
    $cId = (int)$roleProfile['id'];
    $hoStmt = $db->prepare("
        SELECT o.id, o.order_number, o.item_type, o.status, o.tailoring_price, o.created_at,
               t.shop_name AS counterpart_name
        FROM orders o
        LEFT JOIN tailors t ON o.tailor_id = t.id
        WHERE o.customer_id = ?
        ORDER BY o.id DESC LIMIT 15
    ");
    $hoStmt->execute([$cId]);
    $historicalOrders = $hoStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Historical Appointments for this user record
$historicalAppointments = [];
if ($user['role'] === 'tailor' && $roleProfile) {
    $tId = (int)$roleProfile['id'];
    $haStmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.status, a.cancellation_reason, o.order_number, u_cust.full_name AS counterpart_name
        FROM appointments a
        JOIN customers c ON a.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        LEFT JOIN orders o ON a.order_id = o.id
        WHERE a.tailor_id = ?
        ORDER BY a.appointment_date DESC LIMIT 15
    ");
    $haStmt->execute([$tId]);
    $historicalAppointments = $haStmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($user['role'] === 'customer' && $roleProfile) {
    $cId = (int)$roleProfile['id'];
    $haStmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.status, a.cancellation_reason, o.order_number, t.shop_name AS counterpart_name
        FROM appointments a
        JOIN tailors t ON a.tailor_id = t.id
        LEFT JOIN orders o ON a.order_id = o.id
        WHERE a.customer_id = ?
        ORDER BY a.appointment_date DESC LIMIT 15
    ");
    $haStmt->execute([$cId]);
    $historicalAppointments = $haStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Historical Payments for this user record
$historicalPayments = [];
$hpStmt = $db->prepare("
    SELECT p.*, o.order_number
    FROM payments p
    LEFT JOIN orders o ON p.order_id = o.id
    WHERE p.payer_user_id = ? OR p.receiver_user_id = ?
    ORDER BY p.id DESC LIMIT 15
");
$hpStmt->execute([$userId, $userId]);
$historicalPayments = $hpStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Activity & Audit Logs for this user
$logsStmt = $db->prepare("SELECT * FROM activity_logs WHERE user_id = ? OR details LIKE ? ORDER BY id DESC LIMIT 15");
$logsStmt->execute([$userId, "%{$user['username']}%"]);
$userLogs = $logsStmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'users';
$pageTitle = 'ملف المستخدم: ' . htmlspecialchars($user['full_name']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => $user['full_name'], 'url' => '']
];

$pageActions = '
    <a href="edit-user.php?id=' . $userId . '" class="btn-icon-only btn-primary" title="تعديل البيانات"><i class="fas fa-pen-to-square"></i></a>
    <a href="users.php" class="btn-icon-only" title="عودة للقائمة"><i class="fas fa-users"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Main Column: Profile & Role Specifics -->
    <div class="two-col-main">
        
        <!-- Account Overview Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-id-card" style="color: #6B21A8;"></i>
                    <span>بيانات الحساب </span>
                </h3>
                <div><?= renderUserStatusBadge($user['status']) ?></div>
            </div>
            
            <div class="detail-panel-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">الرقم التسلسلي (اسم المستخدم):</span>
                        <div style="font-size: 1.15rem; font-weight: 800; font-family: monospace; color: #612147; margin-top: 0.2rem;">
                            <?= htmlspecialchars($user['username']) ?>
                        </div>
                    </div>

                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">الاسم الكامل:</span>
                        <div style="font-weight: 700; color: #1E293B; margin-top: 0.2rem;">
                            <?= htmlspecialchars($user['full_name']) ?>
                        </div>
                    </div>

                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">الدور الوظيفي:</span>
                        <div style="margin-top: 0.2rem;"><?= renderUserRoleBadge($user['role']) ?></div>
                    </div>

                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">رقم الجوال:</span>
                        <div style="font-weight: 600; color: #1E293B; margin-top: 0.2rem;">
                            <bdi><?= htmlspecialchars($user['phone_number']) ?></bdi>
                        </div>
                    </div>

                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">البريد الإلكتروني:</span>
                        <div style="color: #334155; margin-top: 0.2rem;">
                            <?= htmlspecialchars($user['email'] ?? 'غير محدد') ?>
                        </div>
                    </div>

                    <div>
                        <span style="font-size: 0.76rem; color: #64748B;">تاريخ التسجيل:</span>
                        <div style="color: #64748B; margin-top: 0.2rem;">
                            <?= date('Y-m-d H:i', strtotime($user['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Role Specific Profile Section -->
        <?php if ($user['role'] === 'tailor' && $roleProfile): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-scissors" style="color: #6B21A8;"></i>
                        <span>بيانات الخياط </span>
                    </h3>
                    <div><?= renderVerificationBadge($roleProfile['is_verified']) ?></div>
                </div>
                <div class="detail-panel-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">اسم الخياط:</span>
                            <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($roleProfile['shop_name']) ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">المدينة:</span>
                            <div><?= htmlspecialchars($roleProfile['city'] ?? 'صنعاء') ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">التخصص:</span>
                            <div><?= htmlspecialchars($roleProfile['specialization'] ?: 'أزياء وفساتين راقية') ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">سنوات الخبرة:</span>
                            <div><?= (int)$roleProfile['years_of_experience'] ?> سنوات</div>
                        </div>
                    </div>

                    <?php if (!empty($roleProfile['address'])): ?>
                        <div style="margin-bottom: 0.75rem;">
                            <span style="font-size: 0.76rem; color: #64748B;">العنوان التفصيلي:</span>
                            <div style="color: #334155;"><?= htmlspecialchars($roleProfile['address']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($roleProfile['bio'])): ?>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">نبذة تعريفية:</span>
                            <div style="color: #475569; font-size: 0.82rem; line-height: 1.5;"><?= nl2br(htmlspecialchars($roleProfile['bio'])) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($tailorStats): ?>
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; margin-top: 1.25rem; border-top: 1px dashed #E2E8F0; padding-top: 1rem;">
                            <div style="text-align: center;">
                                <div style="font-size: 1.2rem; font-weight: 800; color: #612147;"><?= $tailorStats['total_orders'] ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;">إجمالي الطلبات</div>
                            </div>
                            <div style="text-align: center;">
                                <div style="font-size: 1.2rem; font-weight: 800; color: #D97706;"><?= $tailorStats['active_orders'] ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;">طلبات نشطة</div>
                            </div>
                            <div style="text-align: center;">
                                <div style="font-size: 1.2rem; font-weight: 800; color: #0284C7;"><?= $tailorStats['designs_count'] ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;">التصاميم الخاصة</div>
                            </div>
                            <div style="text-align: center;">
                                <div style="font-size: 1.2rem; font-weight: 800; color: #059669;"><?= $tailorStats['appointments_count'] ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;">المواعيد</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($user['role'] === 'fabric_shop' && $roleProfile): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-store" style="color: #065F46;"></i>
                        <span>بيانات متجر الأقمشة</span>
                    </h3>
                    <div><?= renderVerificationBadge($roleProfile['is_verified']) ?></div>
                </div>
                <div class="detail-panel-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">اسم المتجر:</span>
                            <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($roleProfile['shop_name']) ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">المدينة:</span>
                            <div><?= htmlspecialchars($roleProfile['city'] ?? 'صنعاء') ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">مندوب المبيعات:</span>
                            <div><?= htmlspecialchars($roleProfile['contact_person'] ?? '—') ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">أصناف الأقمشة:</span>
                            <div style="font-weight: 700; color: #065F46;"><?= $shopStats['fabrics_count'] ?? 0 ?> صنف</div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($user['role'] === 'customer' && $roleProfile): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-female" style="color: #9A3412;"></i>
                        <span>ملخص نشاط العميلة</span>
                    </h3>
                </div>
                <div class="detail-panel-body">
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; text-align: center;">
                        <div>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #612147;"><?= $customerStats['total_orders'] ?></div>
                            <div style="font-size: 0.75rem; color: #64748B;">إجمالي الطلبات</div>
                        </div>
                        <div>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #059669;"><?= $customerStats['completed_orders'] ?></div>
                            <div style="font-size: 0.75rem; color: #64748B;">طلبات مكتملة</div>
                        </div>
                        <div>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #0284C7;"><?= $customerStats['measurements_count'] ?></div>
                            <div style="font-size: 0.75rem; color: #64748B;">القياسات المحفوظة</div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($user['role'] === 'employee' && $roleProfile): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-user-tie" style="color: #1E40AF;"></i>
                        <span>بيانات الوظيفة والتشغيل</span>
                    </h3>
                </div>
                <div class="detail-panel-body">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">المسمى الوظيفي:</span>
                            <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($roleProfile['job_title']) ?></div>
                        </div>
                        <div>
                            <span style="font-size: 0.76rem; color: #64748B;">الإدارة / القسم:</span>
                            <div style="font-weight: 700; color: #1E40AF;"><?= htmlspecialchars($roleProfile['department']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Historical Orders Ledger Section -->
        <?php if (!empty($historicalOrders)): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-clipboard-list" style="color: #6B21A8;"></i>
                        <span>السجل التاريخي للطلبات المرتبطة بهذا الحساب</span>
                    </h3>
                    <span style="font-size: 0.75rem; color: #64748B;"><?= count($historicalOrders) ?> طلبات مسجلة</span>
                </div>
                <div class="table-responsive">
                    <table class="table-excel">
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>الطرف الآخر</th>
                                <th>نوع القطعة</th>
                                <th>سعر التفصيل</th>
                                <th>الحالة</th>
                                <th>تاريخ الطلب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historicalOrders as $ho): ?>
                                <tr data-href="order-details.php?id=<?= $ho['id'] ?>" class="row-clickable">
                                    <td><strong style="font-family: monospace; color: #1E293B;"><?= htmlspecialchars($ho['order_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($ho['counterpart_name'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($ho['item_type']) ?></td>
                                    <td><strong style="color: #059669;"><?= $ho['tailoring_price'] ? number_format((float)$ho['tailoring_price'], 2) . ' ر.ي' : '—' ?></strong></td>
                                    <td><?= renderAdminOrderStatusBadge($ho['status']) ?></td>
                                    <td><span style="font-size: 0.72rem; color: #64748B;"><?= date('Y-m-d', strtotime($ho['created_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Historical Appointments Section -->
        <?php if (!empty($historicalAppointments)): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-calendar-check" style="color: #0284C7;"></i>
                        <span>السجل التاريخي للمواعيد وجلسات التجربة</span>
                    </h3>
                    <span style="font-size: 0.75rem; color: #64748B;"><?= count($historicalAppointments) ?> مواعيد</span>
                </div>
                <div class="table-responsive">
                    <table class="table-excel">
                        <thead>
                            <tr>
                                <th>رقم الموعد</th>
                                <th>رقم الطلب</th>
                                <th>الطرف المقابل</th>
                                <th>تاريخ الموعد</th>
                                <th>الحالة</th>
                                <th>سبب الإلغاء / ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historicalAppointments as $ha): ?>
                                <tr>
                                    <td><strong style="font-family: monospace; color: #0284C7;">#<?= $ha['id'] ?></strong></td>
                                    <td><span style="font-family: monospace;"><?= htmlspecialchars($ha['order_number'] ?? '—') ?></span></td>
                                    <td><strong><?= htmlspecialchars($ha['counterpart_name'] ?? '—') ?></strong></td>
                                    <td><span style="font-size: 0.76rem; color: #1E293B;"><?= date('Y-m-d H:i', strtotime($ha['appointment_date'])) ?></span></td>
                                    <td>
                                        <?php if ($ha['status'] === 'confirmed'): ?>
                                            <span style="color: #059669; font-weight: 700;">مؤكد</span>
                                        <?php elseif ($ha['status'] === 'pending'): ?>
                                            <span style="color: #D97706; font-weight: 700;">قيد الانتظار</span>
                                        <?php elseif ($ha['status'] === 'completed'): ?>
                                            <span style="color: #1E40AF; font-weight: 700;">تمت المقابلة</span>
                                        <?php else: ?>
                                            <span style="color: #64748B;"><?= htmlspecialchars($ha['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($ha['cancellation_reason'] ?: '—') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Historical Payments & Financial Ledger -->
        <?php if (!empty($historicalPayments)): ?>
            <div class="detail-panel">
                <div class="detail-panel-header">
                    <h3 class="detail-panel-title">
                        <i class="fas fa-receipt" style="color: #059669;"></i>
                        <span>السجل التاريخي للمقبوضات والعمليات المالية</span>
                    </h3>
                    <span style="font-size: 0.75rem; color: #64748B;"><?= count($historicalPayments) ?> حركات</span>
                </div>
                <div class="table-responsive">
                    <table class="table-excel">
                        <thead>
                            <tr>
                                <th>رقم السند</th>
                                <th>رقم الطلب</th>
                                <th>نوع الدفعة</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historicalPayments as $hp): ?>
                                <tr>
                                    <td><strong style="font-family: monospace; color: #059669;">REC-<?= str_pad((string)$hp['id'], 6, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td><span style="font-family: monospace;"><?= htmlspecialchars($hp['order_number'] ?? '—') ?></span></td>
                                    <td><?= $hp['payment_for'] === 'tailoring' ? 'أجرة تفصيل' : 'شراء قماش' ?></td>
                                    <td><strong style="color: #059669;"><?= number_format((float)$hp['amount'], 2) ?> ر.ي</strong></td>
                                    <td>
                                        <?php if ($hp['status'] === 'paid'): ?>
                                            <span style="color: #059669; font-weight: 700;">مسدد وموثق</span>
                                        <?php elseif ($hp['status'] === 'unpaid'): ?>
                                            <span style="color: #DC2626; font-weight: 700;">غير مسدد</span>
                                        <?php else: ?>
                                            <span style="color: #64748B;">غير مطلوب</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="font-size: 0.72rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($hp['recorded_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Activity History Log -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-clock-rotate-left" style="color: #475569;"></i>
                    <span>سجل النشاطات والأحداث الأخيرة للحساب</span>
                </h3>
            </div>
            <div class="table-responsive">
                <table class="table-excel">
                    <thead>
                        <tr>
                            <th>النشاط</th>
                            <th>التفاصيل</th>
                            <th>عنوان IP</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($userLogs)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #94A3B8; padding: 1.5rem;">لا توجد سجلات مسجلة لهذا الحساب بعد.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($userLogs as $l): ?>
                                <tr>
                                    <td><strong style="color: #1E293B;"><?= htmlspecialchars($l['action']) ?></strong></td>
                                    <td><span style="font-size: 0.78rem; color: #475569;"><?= htmlspecialchars($l['details']) ?></span></td>
                                    <td><span style="font-family: monospace; font-size: 0.72rem; color: #64748B;"><?= htmlspecialchars($l['ip_address'] ?? '127.0.0.1') ?></span></td>
                                    <td><span style="font-size: 0.72rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($l['created_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Side Column: Actions & Security Controls -->
    <div class="two-col-side">
        
        <!-- Credential Quick Access -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-key" style="color: #6B21A8;"></i>
                    <span>بيانات الدخول الافتراضية</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569;">
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem; margin-bottom: 0.75rem;">
                    <div style="font-size: 0.72rem; color: #64748B;">اسم المستخدم:</div>
                    <strong style="font-family: monospace; font-size: 1rem; color: #612147;"><?= htmlspecialchars($user['username']) ?></strong>
                    
                    <div style="font-size: 0.72rem; color: #64748B; margin-top: 0.5rem;">كلمة المرور الافتراضية:</div>
                    <strong style="font-family: monospace; font-size: 1rem; color: #D97706;"><?= htmlspecialchars($user['username']) ?></strong>
                </div>

                <button type="button" class="btn btn-copy-cred" style="width: 100%; padding: 0.45rem; font-size: 0.78rem; font-weight: 700; color: #1E40AF;" 
                        data-copy="بيانات دخولك إلى منصة <?= APP_NAME ?>:&#10;الرقم التسلسلي (اسم المستخدم): <?= $user['username'] ?>&#10;كلمة المرور الافتراضية: <?= $user['username'] ?>&#10;رابط الدخول: <?= getBaseUrl('auth/login.php') ?>">
                    <i class="fas fa-copy"></i> نسخ بيانات الدخول للمستخدم
                </button>
            </div>
        </div>

        <!-- Security Operations -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #6B21A8;"></i>
                    <span>إجراءات الأمان والتحكم</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 0.65rem;">
                
                <a href="edit-user.php?id=<?= $user['id'] ?>" class="btn" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700; color: #1E293B;">
                    <i class="fas fa-pen-to-square"></i> تعديل بيانات الحساب
                </a>

                <!-- Reset Password to Sequence -->
                <form method="POST" action="" onsubmit="return confirm('هل أنت متأكد من إعادة تعيين كلمة المرور إلى الرقم التسلسلي (<?= $user['username'] ?>)؟');"> <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <button type="submit" class="btn" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700; color: #D97706; border-color: #FDE68A; background: #FFFBEB;">
                        <i class="fas fa-key"></i> استعادة كلمة المرور الافتراضية
                    </button>
                </form>

                <!-- Toggle Account Status -->
                <?php if ($user['id'] !== $adminId): ?>
                    <form method="POST" action="" onsubmit="return confirm('تأكيد تغيير حالة الحساب؟');"> <?= getCsrfField() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <?php if ($user['status'] === 'active'): ?>
                            <button type="submit" class="btn" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700; color: #DC2626; border-color: #FECACA; background: #FEF2F2;">
                                <i class="fas fa-ban"></i> إيقاف وتعليق الحساب
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700; color: #047857; background: #ECFDF5; border-color: #A7F3D0;">
                                <i class="fas fa-check"></i> تنشيط وتفعيل الحساب
                            </button>
                        <?php endif; ?>
                    </form>

                    <!-- Delete Account Button -->
                    <form method="POST" action="" onsubmit="return confirm('هل أنت متأكد تماماً من حذف هذا الحساب نهائياً من النظام؟ لا يمكن التراجع عن هذا الإجراء.');"> <?= getCsrfField() ?>
                        <input type="hidden" name="action" value="delete_user">
                        <button type="submit" class="btn btn-danger" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 700;">
                            <i class="fas fa-trash-can"></i> حذف الحساب نهائياً
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

