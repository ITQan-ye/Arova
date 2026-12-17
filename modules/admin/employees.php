<?php
/**
 * AROVA — Master Admin: Employees & Operations Staff
 * Manage internal platform staff, job titles, and operational roles.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Employee Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $eId = (int)($_POST['employee_id'] ?? 0);

    if ($action === 'delete_employee' && $eId > 0) {
        $uId = (int)$db->query("SELECT user_id FROM employees WHERE id = {$eId}")->fetchColumn();
        $eName = $db->query("SELECT full_name FROM users WHERE id = {$uId}")->fetchColumn();
        if ($uId > 0 && $uId !== $adminId) {
            try {
                deleteUserCascade($db, $uId);
                logAdminActivity($db, $adminId, 'delete_employee', "حذف حساب الموظف {$eName} (معرف: {$eId}) وكافة سجلاته");
                $_SESSION['flash_success'] = "تم حذف حساب الموظف ({$eName}) بنجاح.";
            } catch (Exception $e) {
                error_log("[AROVA Delete Employee Error] " . $e->getMessage());
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الموظف: " . $e->getMessage();
            }
        }
    }

    header("Location: employees.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT e.*, u.username, u.full_name, u.phone_number, u.email, u.status AS user_status, u.created_at AS registered_at
    FROM employees e
    JOIN users u ON e.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.phone_number LIKE ? OR e.job_title LIKE ? OR e.department LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

if ($statusFilter !== '') {
    $sql .= " AND u.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY e.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$employeesList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'employees';
$pageTitle = 'إدارة موظفي التشغيل والعمليات';
$pageSubtitle = 'متابعة فريق العمل الداخلي، المهام الإدارية، وتوزيع الصلاحيات التشغيلية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => 'موظفو التشغيل', 'url' => '']
];

$pageActions = '
    <a href="employees.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="add-user.php?role=employee" class="btn-icon-only btn-primary" title="إضافة موظف جديد"><i class="fas fa-user-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث باسم الموظف، المسمى الوظيفي، القسم، أو الرقم التسلسلي..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 160px;">
            <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">كافة الحالات</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>نشط</option>
                <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>موقوف</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <a href="employees.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Employees Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 90px;">التسلسل</th>
                    <th>الاسم الكامل</th>
                    <th>المسمى الوظيفي</th>
                    <th>الإدارة / القسم</th>
                    <th>رقم الجوال</th>
                    <th>البريد الإلكتروني</th>
                    <th>الحالة</th>
                    <th>تاريخ التعيين</th>
                    <th style="text-align: center; width: 100px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employeesList)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا يوجد موظفون مسجلون يطابقون معايير البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employeesList as $emp): ?>
                        <tr data-href="user-details.php?id=<?= $emp['user_id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #612147; font-size: 0.88rem;">
                                    <?= htmlspecialchars($emp['username']) ?>
                                </strong>
                            </td>
                            <td>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($emp['full_name']) ?></strong>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #1E40AF;"><?= htmlspecialchars($emp['job_title'] ?: 'موظف تشغيل') ?></span>
                            </td>
                            <td>
                                <span style="color: #475569;"><?= htmlspecialchars($emp['department'] ?: 'العمليات') ?></span>
                            </td>
                            <td>
                                <bdi style="font-size: 0.78rem; font-weight: 600; color: #334155;"><?= htmlspecialchars($emp['phone_number']) ?></bdi>
                            </td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($emp['email'] ?? '—') ?></span>
                            </td>
                            <td><?= renderUserStatusBadge($emp['user_status']) ?></td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($emp['registered_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="user-details.php?id=<?= $emp['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="عرض الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit-user.php?id=<?= $emp['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>
                                    <!-- Delete Employee Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف حساب الموظف نهائياً؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_employee">
                                        <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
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

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

