<?php
/**
 * AROVA — Master Admin: Platform Reviews & Ratings Audit
 * Overview of customer ratings and feedback for tailors and fabric shops.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Review Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $fbId = (int)($_POST['feedback_id'] ?? 0);

    if ($action === 'delete_review' && $fbId > 0) {
        $db->exec("DELETE FROM feedback WHERE id = {$fbId}");
        logAdminActivity($db, $adminId, 'delete_review', "حذف تقييم رقم {$fbId}");
        $_SESSION['flash_success'] = "تم حذف التقييم بنجاح.";
    }

    header("Location: reviews.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$targetType = trim($_GET['type'] ?? '');

$sql = "
    SELECT fb.*,
           u_cust.full_name AS customer_name, u_cust.username AS customer_username,
           o.order_number,
           CASE 
               WHEN fb.target_type = 'tailor' THEN t.shop_name
               WHEN fb.target_type = 'fabric_shop' THEN fs.shop_name
               ELSE 'منصة AROVA'
           END AS target_name
    FROM feedback fb
    JOIN customers c ON fb.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN orders o ON fb.order_id = o.id
    LEFT JOIN tailors t ON fb.target_id = t.id AND fb.target_type = 'tailor'
    LEFT JOIN fabric_shops fs ON fb.target_id = fs.id AND fb.target_type = 'fabric_shop'
    WHERE 1=1
";
$params = [];

if ($targetType !== '') {
    $sql .= " AND fb.target_type = ?";
    $params[] = $targetType;
}

$sql .= " ORDER BY fb.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$feedbackList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeMenu = 'reviews';
$pageTitle = 'مراقبة تقييمات وآراء العميلات';
$pageSubtitle = 'متابعة جودة خدمات الخياطين ومتاجر الأقمشة ورضا العميلات على المنصة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الشكاوي والتقييمات', 'url' => ''],
    ['title' => 'التقييمات', 'url' => '']
];

$pageActions = '
    <a href="reviews.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="reviews.php" class="tab-item <?= ($targetType === '') ? 'active' : '' ?>">
        <span>كافة التقييمات</span>
        <span class="tab-badge"><?= count($feedbackList) ?></span>
    </a>
    <a href="reviews.php?type=tailor" class="tab-item <?= ($targetType === 'tailor') ? 'active' : '' ?>">
        <span><i class="fas fa-scissors"></i> تقييمات الخياطين</span>
    </a>
    <a href="reviews.php?type=fabric_shop" class="tab-item <?= ($targetType === 'fabric_shop') ? 'active' : '' ?>">
        <span><i class="fas fa-store"></i> تقييمات متاجر الأقمشة</span>
    </a>
</div>

<!-- Reviews Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 80px;">الرقم</th>
                    <th>العميلة المقيمة</th>
                    <th>الجهة المقيمة</th>
                    <th>نوع الجهة</th>
                    <th>رقم الطلب</th>
                    <th>التقييم</th>
                    <th>التعليق والملاحظات</th>
                    <th>التاريخ</th>
                    <th style="text-align: center; width: 60px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($feedbackList)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد تقييمات مسجلة بعد.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($feedbackList as $fb): ?>
                        <tr>
                            <td><strong style="color: #64748B;">#<?= $fb['id'] ?></strong></td>
                            <td>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($fb['customer_name']) ?></strong>
                            </td>
                            <td>
                                <strong style="color: #6B21A8;"><?= htmlspecialchars($fb['target_name']) ?></strong>
                            </td>
                            <td>
                                <?php if ($fb['target_type'] === 'tailor'): ?>
                                    <span style="color: #6B21A8; font-weight: 600;">خياط خياطة</span>
                                <?php elseif ($fb['target_type'] === 'fabric_shop'): ?>
                                    <span style="color: #065F46; font-weight: 600;">متجر أقمشة</span>
                                <?php else: ?>
                                    <span style="color: #1E40AF;">المنصة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($fb['order_number'])): ?>
                                    <span style="font-family: monospace; font-weight: 600; color: #64748B;"><?= htmlspecialchars($fb['order_number']) ?></span>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #D97706;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?= $i <= (int)$fb['rating'] ? '#F59E0B' : '#E2E8F0' ?>; font-size: 0.75rem;"></i>
                                    <?php endfor; ?>
                                </span>
                            </td>
                            <td>
                                <div style="max-width: 320px; font-size: 0.8rem; color: #334155; line-height: 1.5;">
                                    <?= htmlspecialchars($fb['comment'] ?? 'تقييم بدون تعليق مكتوب') ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 0.72rem; color: #64748B;"><?= date('Y-m-d', strtotime($fb['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف هذا التقييم؟');"> <?= getCsrfField() ?>
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="feedback_id" value="<?= $fb['id'] ?>">
                                    <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف التقييم">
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

