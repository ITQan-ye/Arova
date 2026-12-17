<?php
/**
 * AROVA — Master Admin: Customers Directory
 * Search, view orders count, and account statuses.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Customer Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $cId = (int)($_POST['customer_id'] ?? 0);

    if ($action === 'delete_customer' && $cId > 0) {
        $uId = (int)$db->query("SELECT user_id FROM customers WHERE id = {$cId}")->fetchColumn();
        $cName = $db->query("SELECT full_name FROM users WHERE id = {$uId}")->fetchColumn();
        if ($uId > 0 && $uId !== $adminId) {
            try {
                deleteUserCascade($db, $uId);
                logAdminActivity($db, $adminId, 'delete_customer', "حذف حساب العميلة {$cName} (معرف: {$cId}) وكافة طلباتها ومقاساتها نهائياً");
                $_SESSION['flash_success'] = "تم حذف حساب العميلة ({$cName}) وكافة سجلاتها بنجاح.";
            } catch (Exception $e) {
                error_log("[AROVA Delete Customer Error] " . $e->getMessage());
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف العميلة: " . $e->getMessage();
            }
        }
    }

    header("Location: customers.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT c.*, u.username, u.full_name, u.phone_number, u.email, u.status AS user_status, u.created_at AS registered_at,
           (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS total_orders,
           (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.status = 'completed') AS completed_orders,
           (SELECT COUNT(*) FROM measurements m WHERE m.customer_id = c.id) AS measurements_count
    FROM customers c
    JOIN users u ON c.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.phone_number LIKE ? OR u.email LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($statusFilter !== '') {
    $sql .= " AND u.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY c.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$customersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'customers';
$pageTitle = 'إدارة حسابات العميلات';
$pageSubtitle = 'متابعة العميلات المسجلات، سجل طلباتهن، والتحكم بالحسابات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => 'العميلات', 'url' => '']
];

$pageActions = '
    <a href="customers.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="add-user.php?role=customer" class="btn-icon-only btn-primary" title="إضافة عميلة جديدة"><i class="fas fa-user-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث باسم العميلة، الرقم التسلسلي، أو الجوال..." 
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
            <a href="customers.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Customers Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 90px;">التسلسل</th>
                    <th>اسم العميلة</th>
                    <th>رقم الجوال</th>
                    <th>البريد الإلكتروني</th>
                    <th>إجمالي الطلبات</th>
                    <th>الطلبات المكتملة</th>
                    <th>القياسات</th>
                    <th>الحالة</th>
                    <th>تاريخ التسجيل</th>
                    <th style="text-align: center; width: 100px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customersList)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد عميلات مسجلات تطابق البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customersList as $c): ?>
                        <tr data-href="user-details.php?id=<?= $c['user_id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #612147; font-size: 0.88rem;">
                                    <?= htmlspecialchars($c['username']) ?>
                                </strong>
                            </td>
                            <td>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($c['full_name']) ?></strong>
                            </td>
                            <td>
                                <bdi style="font-size: 0.78rem; font-weight: 600; color: #334155;"><?= htmlspecialchars($c['phone_number']) ?></bdi>
                            </td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($c['email'] ?? '—') ?></span>
                            </td>
                            <td>
                                <strong style="color: #6B21A8;"><?= (int)$c['total_orders'] ?></strong>
                            </td>
                            <td>
                                <strong style="color: #059669;"><?= (int)$c['completed_orders'] ?></strong>
                            </td>
                            <td>
                                <span style="color: #0284C7; font-weight: 600;"><?= (int)$c['measurements_count'] ?></span>
                            </td>
                            <td><?= renderUserStatusBadge($c['user_status']) ?></td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($c['registered_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="user-details.php?id=<?= $c['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="عرض الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit-user.php?id=<?= $c['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>
                                    <!-- Delete Customer Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف حساب العميلة نهائياً؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_customer">
                                        <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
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

