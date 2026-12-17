<?php
/**
 * AROVA — Tailor Portal: Notifications Center
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'notifications';
$pageTitle = 'مركز التنبيهات والإشعارات';
$pageSubtitle = 'إشعارات الطلبات الجديدة، اعتمادات العميلات، طلبات المراجعة، ومواعيد الزيارات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الإشعارات', 'url' => '']
];

$pageActions = '
    <form method="POST" action="" style="display:inline;"> <?= getCsrfField() ?>
        <input type="hidden" name="mark_all_read" value="1">
        <button type="submit" class="btn-icon-only" title="تحديد جميع التنبيهات كمقروءة">
            <i class="fas fa-check-double"></i>
        </button>
    </form>
';

// Handle Mark All Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
    $_SESSION['flash_success'] = 'تم تحديد جميع الإشعارات كمقروءة بنجاح.';
    header("Location: notifications.php");
    exit;
}

// Fetch all notifications for this tailor user
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 60");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-bell" style="color: var(--color-primary);"></i>
            <span>قائمة التنبيهات والإشعارات الواردة</span>
        </div>
        <span style="font-size: 0.85rem; color: #64748B;">إجمالي الإشعارات: <?= count($notifications) ?></span>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <?php if (empty($notifications)): ?>
            <div style="padding: 3.5rem 1.5rem; text-align: center; color: #64748B;">
                <i class="fas fa-bell-slash" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
                <p style="margin: 0; font-weight: 600;">لا توجد أي إشعارات جديدة حالياً</p>
                <span style="font-size: 0.82rem; color: #94A3B8;">ستصلكِ التنبيهات فور وصول طلب جديد، أو اعتماد العميلة للمقاسات، أو حجز موعد جديد.</span>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column;">
                <?php foreach ($notifications as $n): ?>
                    <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #F1F5F9; background: <?= $n['is_read'] ? '#FFFFFF' : '#FFFBEB' ?>; display: flex; align-items: start; justify-content: space-between; gap: 1rem;">
                        <div style="display: flex; align-items: start; gap: 0.85rem;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; background: <?= $n['is_read'] ? '#F1F5F9' : '#FEF3C7' ?>; color: <?= $n['is_read'] ? '#64748B' : '#D97706' ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1rem;">
                                <i class="fas <?= $n['type'] === 'appointment' ? 'fa-calendar-check' : ($n['type'] === 'complaint' ? 'fa-headset' : ($n['type'] === 'alteration' ? 'fa-scissors' : 'fa-bell')) ?>"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 0.95rem; font-weight: 700; color: #1E293B; margin: 0 0 0.25rem;">
                                    <?= htmlspecialchars($n['title']) ?>
                                </h4>
                                <p style="margin: 0 0 0.35rem; color: #475569; font-size: 0.88rem; line-height: 1.5;">
                                    <?= nl2br(htmlspecialchars($n['message'])) ?>
                                </p>
                                <small style="color: #94A3B8; font-size: 0.75rem;"><?= date('Y-m-d — h:i A', strtotime($n['created_at'])) ?></small>
                            </div>
                        </div>

                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= htmlspecialchars(getBaseUrl($n['link'])) ?>" class="btn btn-outline-secondary btn-sm" style="white-space: nowrap;">
                                عرض التفاصيل <i class="fas fa-chevron-left" style="font-size: 0.65rem;"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

