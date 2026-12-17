<?php
/**
 * AROVA — Master Admin: Central Activity & Audit Logs
 * Comprehensive chronological audit trail of all platform activities and actor actions.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Activity Log Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $logId = (int)($_POST['log_id'] ?? 0);

    if ($action === 'delete_log' && $logId > 0) {
        $db->exec("DELETE FROM activity_logs WHERE id = {$logId}");
        $_SESSION['flash_success'] = "تم حذف سجل التدقيق بنجاح.";
    }

    header("Location: activity-logs.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action_name'] ?? '');

$sql = "
    SELECT l.*, u.username, u.full_name, u.role
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (l.action LIKE ? OR l.details LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR l.ip_address LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

if ($actionFilter !== '') {
    $sql .= " AND l.action = ?";
    $params[] = $actionFilter;
}

$sql .= " ORDER BY l.id DESC LIMIT 200";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$distinctActions = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

$activeMenu = 'activity-logs';
$pageTitle = 'سجل التدقيق والنشاطات المركزي';
$pageSubtitle = 'متابعة العمليات اللحظية، وتغييرات الحالة، وتوثيق دخول المستخدمين وعمليات النظام';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'النظام والأمان', 'url' => ''],
    ['title' => 'سجل التدقيق', 'url' => '']
];

$pageActions = '
    <a href="activity-logs.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث بالنشاط، التفاصيل، المستخدم، أو عنوان IP..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 200px;">
            <select name="action_name" class="form-control" onchange="this.form.submit()">
                <option value="">كافة أنواع الأنشطة</option>
                <?php foreach ($distinctActions as $act): ?>
                    <option value="<?= htmlspecialchars($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= htmlspecialchars($act) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $actionFilter !== ''): ?>
            <a href="activity-logs.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Logs Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 70px;">المعرف</th>
                    <th>نوع الإجراء / النشاط</th>
                    <th>التفاصيل والبيان</th>
                    <th>المستخدم المسؤول</th>
                    <th>الدور</th>
                    <th>عنوان IP</th>
                    <th>التاريخ والوقت</th>
                    <th style="text-align: center; width: 60px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logsList)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد سجلات تدقيق مسجلة تطابق البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logsList as $l): ?>
                        <tr>
                            <td><strong style="color: #64748B; font-family: monospace;">#<?= $l['id'] ?></strong></td>
                            <td>
                                <strong style="color: #1E293B; font-size: 0.82rem;"><?= htmlspecialchars($l['action']) ?></strong>
                            </td>
                            <td>
                                <div style="max-width: 450px; font-size: 0.8rem; color: #334155; line-height: 1.5;">
                                    <?= htmlspecialchars($l['details']) ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($l['full_name'])): ?>
                                    <div style="font-weight: 700; color: #612147;"><?= htmlspecialchars($l['full_name']) ?></div>
                                    <div style="font-size: 0.7rem; font-family: monospace; color: #64748B;"><?= htmlspecialchars($l['username']) ?></div>
                                <?php else: ?>
                                    <span style="color: #94A3B8;">النظام (زائر/غير مسجل)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($l['role']) ? renderUserRoleBadge($l['role']) : '—' ?>
                            </td>
                            <td>
                                <span style="font-family: monospace; font-size: 0.74rem; color: #64748B;"><?= htmlspecialchars($l['ip_address'] ?? '127.0.0.1') ?></span>
                            </td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i:s', strtotime($l['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف سجل التدقيق هذا؟');"> <?= getCsrfField() ?>
                                    <input type="hidden" name="action" value="delete_log">
                                    <input type="hidden" name="log_id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف السجل">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

