<?php
/**
 * AROVA — Tailor Portal: Alterations & Revisions Management
 * Use Case: UC-EXE-03
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Quick Status Update & Delete (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $altId = (int)($_POST['alteration_id'] ?? 0);
    $action = trim($_POST['action'] ?? '');
    $newStatus = trim($_POST['status'] ?? '');
    $tailorNotes = trim($_POST['tailor_notes'] ?? '');

    if ($altId > 0 && $action === 'delete') {
        $stmt = $db->prepare("
            DELETE a FROM alteration_requests a
            JOIN orders o ON a.order_id = o.id
            WHERE a.id = ? AND o.tailor_id = ?
        ");
        $stmt->execute([$altId, $tailorId]);
        $_SESSION['flash_success'] = 'تم حذف طلب التعديل بنجاح.';
        header("Location: alterations.php");
        exit;
    }

    if ($altId > 0 && in_array($newStatus, ['in_progress', 'resolved', 'rejected'])) {
        $stmt = $db->prepare("
            UPDATE alteration_requests a
            JOIN orders o ON a.order_id = o.id
            SET a.status = ?, a.tailor_response = ?, a.resolved_at = CASE WHEN ? IN ('resolved','rejected') THEN NOW() ELSE a.resolved_at END
            WHERE a.id = ? AND o.tailor_id = ?
        ");
        $stmt->execute([$newStatus, $tailorNotes, $newStatus, $altId, $tailorId]);

        // If resolved, update order status
        if ($newStatus === 'resolved') {
            $ordStmt = $db->prepare("SELECT order_id FROM alteration_requests WHERE id = ?");
            $ordStmt->execute([$altId]);
            $oId = (int)$ordStmt->fetchColumn();

            if ($oId > 0) {
                $updO = $db->prepare("UPDATE orders SET status = 'ready_for_fitting', updated_at = NOW() WHERE id = ? AND tailor_id = ?");
                $updO->execute([$oId, $tailorId]);

                logOrderStatusChange(
                    $db,
                    $oId,
                    'ready_for_fitting',
                    'alteration_requested',
                    'إنجاز التعديلات المطلوبة والجاهزية لجلسة بروفة ثانية',
                    $tailorNotes ?: 'تم إنهاء كافة التعديلات المطلوبة على القطعة بنجاح.',
                    $userId
                );

                notifyOrderParty(
                    $db,
                    $oId,
                    'customer',
                    'تم إنجاز تعديلات الفستان المطلوبة',
                    "أنجز الخياط التعديلات المطلوبة على فستانكِ، وهو جاهز الآن لجلسة تجربة ثانية أو الاستلام.",
                    "modules/customer/order-details.php?id={$oId}",
                    'order'
                );
            }
        }

        $_SESSION['flash_success'] = 'تم تحديث حالة طلب التعديل بنجاح!';
    }
    header("Location: alterations.php");
    exit;
}

$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT a.*, o.order_number, o.item_type, o.status AS order_status,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM alteration_requests a
    JOIN orders o ON a.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ?
";
$params = [$tailorId];

if ($statusFilter !== '') {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY a.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$alterations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$cntStmt = $db->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN a.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
        SUM(CASE WHEN a.status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
    FROM alteration_requests a
    JOIN orders o ON a.order_id = o.id
    WHERE o.tailor_id = ?
");
$cntStmt->execute([$tailorId]);
$counts = $cntStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'alterations';
$pageTitle = 'إدارة ومتابعة طلبات التعديل بعد التجربة';
$pageSubtitle = 'معالجة ملاحظات العميلات بعد تجربة القطعة، وتوثيق التعديلات الحرفية المنفذة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'طلبات التعديل', 'url' => '']
];

$pageActions = '<a href="alterations.php" class="btn-icon-only" title="تحديث"><i class="fas fa-arrows-rotate"></i></a>';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Nav -->
<div class="tabs-nav" style="margin-bottom: 1.25rem;">
    <a href="alterations.php" class="tab-item <?= $statusFilter === '' ? 'active' : '' ?>">
        <span>كافة طلبات التعديل</span>
        <span class="tab-badge"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="alterations.php?status=pending" class="tab-item <?= $statusFilter === 'pending' ? 'active' : '' ?>">
        <span>بانتظار المراجعة</span>
        <?php if ($counts['pending_count'] > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= (int)$counts['pending_count'] ?></span>
        <?php else: ?>
            <span class="tab-badge">0</span>
        <?php endif; ?>
    </a>
    <a href="alterations.php?status=in_progress" class="tab-item <?= $statusFilter === 'in_progress' ? 'active' : '' ?>">
        <span>جاري تنفيذ التعديل</span>
        <span class="tab-badge"><?= (int)$counts['in_progress_count'] ?></span>
    </a>
    <a href="alterations.php?status=resolved" class="tab-item <?= $statusFilter === 'resolved' ? 'active' : '' ?>">
        <span>مكتملة ومعدلة</span>
        <span class="tab-badge"><?= (int)($counts['resolved_count'] ?? 0) ?></span>
    </a>
</div>

    <div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
        <div class="table-responsive">
            <table class="table-excel">
                <thead>
                    <tr>
                        <th style="width: 110px;">رقم الطلب</th>
                        <th>العميلة والاتصال</th>
                        <th>نوع القطعة</th>
                        <th>التعديلات المطلوبة</th>
                        <th>الحالة</th>
                        <th>تاريخ الطلب</th>
                        <th style="text-align: center; width: 180px;">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alterations)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                                لا توجد طلبات تعديل مسجلة حالياً.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alterations as $alt): ?>
                            <tr>
                                <td>
                                    <strong style="color: #1E293B; font-size: 0.88rem;"><?= htmlspecialchars($alt['order_number']) ?></strong>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($alt['customer_name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #64748B;"><bdi><?= htmlspecialchars($alt['customer_phone']) ?></bdi></div>
                                </td>
                                <td><?= htmlspecialchars($alt['item_type']) ?></td>
                                <td>
                                    <div style="max-width: 280px; font-size: 0.82rem; color: #334155; line-height: 1.5;">
                                        <?= htmlspecialchars(mb_strimwidth($alt['description'] ?? '', 0, 90, '...')) ?>
                                    </div>
                                </td>
                                <td>
                                    <?= renderAlterationStatusBadge($alt['status']) ?>
                                </td>
                                <td>
                                    <span style="font-size: 0.76rem; color: #64748B;"><?= date('Y-m-d', strtotime($alt['created_at'])) ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">
                                        <?php if ($alt['status'] === 'pending'): ?>
                                            <form method="POST" action="" style="display: inline;"> <?= getCsrfField() ?>
                                                <input type="hidden" name="alteration_id" value="<?= $alt['id'] ?>">
                                                <input type="hidden" name="status" value="in_progress">
                                                <button type="submit" class="btn-icon-only btn-sm btn-primary" title="بدء تنفيذ التعديل">
                                                    <i class="fas fa-play"></i>
                                                </button>
                                            </form>
                                        <?php elseif ($alt['status'] === 'in_progress'): ?>
                                            <form method="POST" action="" style="display: inline;"> <?= getCsrfField() ?>
                                                <input type="hidden" name="alteration_id" value="<?= $alt['id'] ?>">
                                                <input type="hidden" name="status" value="resolved">
                                                <button type="submit" class="btn-icon-only btn-sm btn-success" title="تم إنجاز التعديل">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="order-details.php?id=<?= $alt['order_id'] ?>" class="btn-icon-only btn-sm" title="عرض تفاصيل الطلب">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف طلب التعديل هذا نهائياً؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="alteration_id" value="<?= $alt['id'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف طلب التعديل">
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
