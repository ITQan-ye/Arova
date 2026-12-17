<?php
/**
 * AROVA — Master Admin: Complaints & Disputes Center
 * Resolution and mediation workbench for disputes between customers, tailors, and shops.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Complaint Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $cId = (int)($_POST['complaint_id'] ?? 0);

    if ($action === 'delete_complaint' && $cId > 0) {
        $cNum = $db->query("SELECT complaint_number FROM complaints WHERE id = {$cId}")->fetchColumn();
        $db->beginTransaction();
        $db->exec("DELETE FROM complaint_updates WHERE complaint_id = {$cId}");
        $db->exec("DELETE FROM complaints WHERE id = {$cId}");
        logAdminActivity($db, $adminId, 'delete_complaint', "حذف الشكوى رقم {$cNum} (معرف: {$cId})");
        $db->commit();
        $_SESSION['flash_success'] = "تم حذف الشكوى بنجاح.";
    }

    header("Location: complaints.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT c.*, o.order_number,
           u_from.full_name AS complainant_name, u_from.username AS complainant_username, u_from.phone_number AS complainant_phone,
           u_against.full_name AS against_name, u_against.username AS against_username, u_against.role AS against_role
    FROM complaints c
    LEFT JOIN orders o ON c.order_id = o.id
    JOIN users u_from ON c.complainant_user_id = u_from.id
    LEFT JOIN users u_against ON c.against_user_id = u_against.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (c.complaint_number LIKE ? OR c.subject LIKE ? OR u_from.full_name LIKE ? OR u_against.full_name LIKE ? OR o.order_number LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

if ($statusFilter !== '') {
    $sql .= " AND c.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY c.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$complaintsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$cntStmt = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) AS review_count,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
    FROM complaints
");
$counts = $cntStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'complaints';
$pageTitle = 'مركز فض الشكاوي والشكاوى';
$pageSubtitle = 'التحقيق في شكاوى وملاحظات العميلات والخياطين، والوساطة لحل الخلافات وضمان الجودة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الشكاوي والتقييمات', 'url' => ''],
    ['title' => 'الشكاوى', 'url' => '']
];

$pageActions = '
    <a href="complaints.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="complaints.php" class="tab-item <?= ($statusFilter === '') ? 'active' : '' ?>">
        <span>كافة الشكاوي</span>
        <span class="tab-badge"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="complaints.php?status=open" class="tab-item <?= ($statusFilter === 'open') ? 'active' : '' ?>">
        <span><i class="fas fa-folder-open" style="color: #DC2626;"></i> شكاوى جديدة مفتوحة</span>
        <?php if ($counts['open_count'] > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= (int)$counts['open_count'] ?></span>
        <?php else: ?>
            <span class="tab-badge">0</span>
        <?php endif; ?>
    </a>
    <a href="complaints.php?status=under_review" class="tab-item <?= ($statusFilter === 'under_review') ? 'active' : '' ?>">
        <span><i class="fas fa-magnifying-glass" style="color: #D97706;"></i> قيد التحقيق والمراجعة</span>
        <span class="tab-badge"><?= (int)$counts['review_count'] ?></span>
    </a>
    <a href="complaints.php?status=resolved" class="tab-item <?= ($statusFilter === 'resolved') ? 'active' : '' ?>">
        <span><i class="fas fa-check-double" style="color: #059669;"></i> تم الحل والتسوية</span>
        <span class="tab-badge"><?= (int)$counts['resolved_count'] ?></span>
    </a>
</div>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <?php if ($statusFilter !== ''): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <?php endif; ?>

        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث برقم الشكوى، الموضوع، صاحب الشكوى، أو الطرف المشكو ضده..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <a href="complaints.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Complaints Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 100px;">رقم الشكوى</th>
                    <th>مقدمة الشكوى</th>
                    <th>الطرف المشكو ضده</th>
                    <th>رقم الطلب المرتبط</th>
                    <th>موضوع الشكوى</th>
                    <th>الحالة</th>
                    <th>تاريخ القيد</th>
                    <th style="text-align: center; width: 80px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaintsList)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد شكاوى مسجلة تطابق البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($complaintsList as $c): ?>
                        <tr data-href="complaint-details.php?id=<?= $c['id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #DC2626; font-size: 0.88rem;">
                                    <?= htmlspecialchars($c['complaint_number']) ?>
                                </strong>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($c['complainant_name']) ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;"><bdi><?= htmlspecialchars($c['complainant_phone']) ?></bdi></div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">
                                    <?= htmlspecialchars($c['against_name'] ?? 'إدارة المنصة') ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($c['order_number'])): ?>
                                    <span style="font-family: monospace; font-weight: 600; color: #612147;"><?= htmlspecialchars($c['order_number']) ?></span>
                                <?php else: ?>
                                    <span style="color: #94A3B8;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="color: #1E293B;"><?= htmlspecialchars(mb_strimwidth($c['subject'], 0, 50, '...')) ?></strong>
                            </td>
                            <td><?= renderComplaintStatusBadge($c['status']) ?></td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d H:i', strtotime($c['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="complaint-details.php?id=<?= $c['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="التحقيق والحل">
                                        <i class="fas fa-gavel"></i>
                                    </a>
                                    <!-- Delete Complaint Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف ملف هذه الشكوى نهائياً؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_complaint">
                                        <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف الشكوى">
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

