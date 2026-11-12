<?php
/**
 * AROVA — Customer Portal: Complaints & Disputes
 * Use Case: UC-1.15
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'complaints';
$pageTitle = 'الشكاوى والشكاوي';
$pageSubtitle = 'متابعة بلاغات الشكاوي وحماية حقوق العميلات تحت إشراف إدارة المنصة';
$breadcrumbs = [
    ['title' => 'الشكاوى', 'url' => '']
];

$pageActions = '
    <a href="create-complaint.php" class="btn-icon-only btn-danger" title="تقديم شكوى جديدة">
        <i class="fas fa-plus"></i>
    </a>
';

require_once __DIR__ . '/includes/layout-start.php';

// Fetch Customer Complaints
$stmt = $db->prepare("
    SELECT c.*, o.order_number, o.item_type,
           u_ag.full_name AS against_name, u_ag.role AS against_role
    FROM complaints c
    LEFT JOIN orders o ON c.order_id = o.id
    LEFT JOIN users u_ag ON c.against_user_id = u_ag.id
    WHERE c.complainant_user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$currentUser['id']]);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

function renderComplaintBadge(string $status): string {
    $labels = [
        'open'         => ['label' => 'مفتوحة / جديدة', 'class' => 'badge-warning'],
        'under_review' => ['label' => 'قيد المراجعة والتحقيق', 'class' => 'badge-info'],
        'action_taken' => ['label' => 'تم اتخاذ إجراء', 'class' => 'badge-info'],
        'resolved'     => ['label' => 'تم الحل والتسوية', 'class' => 'badge-success'],
        'closed'       => ['label' => 'مغلقة', 'class' => 'badge-neutral']
    ];
    $item = $labels[$status] ?? ['label' => $status, 'class' => 'badge-neutral'];
    return '<span class="badge ' . htmlspecialchars($item['class']) . '">' . htmlspecialchars($item['label']) . '</span>';
}
?>

<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-headset" style="color: #EF4444;"></i>
            <span>تذاكر الشكاوى المفتوحة والمغلقة</span>
        </div>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <?php if (empty($complaints)): ?>
            <div style="padding: 3.5rem 1.5rem; text-align: center; color: #64748B;">
                <i class="fas fa-shield-check" style="font-size: 2.5rem; color: #10B981; margin-bottom: 0.75rem;"></i>
                <h3 style="font-size: 1.1rem; color: #1E293B; margin-bottom: 0.5rem;">لا توجد أي شكاوى مسجلة بحسابكِ</h3>
                <p style="margin: 0 0 1.25rem;">فريق إدارة AROVA يحرص دائماً على تقديم أفضل تجربة تفصيل راقية وحفظ حقوقكِ.</p>
                <a href="create-complaint.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-pen"></i> فتح تذكرة دعم أو شكوى
                </a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                            <th style="padding: 0.75rem 1rem;">رقم التذكرة</th>
                            <th style="padding: 0.75rem 1rem;">موضوع الشكوى</th>
                            <th style="padding: 0.75rem 1rem;">الطلب المرتبط</th>
                            <th style="padding: 0.75rem 1rem;">الجهة المشكو بحقها</th>
                            <th style="padding: 0.75rem 1rem;">الحالة</th>
                            <th style="padding: 0.75rem 1rem;">تاريخ الفتح</th>
                            <th style="padding: 0.75rem 1rem; text-align: center;">إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $c): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                    <?= htmlspecialchars($c['complaint_number']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-weight: 600; color: #334155;">
                                    <?= htmlspecialchars($c['subject']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #64748B;">
                                    <?= $c['order_number'] ? htmlspecialchars($c['order_number']) : 'شكوى عامة' ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #475569;">
                                    <?= htmlspecialchars($c['against_name'] ?: 'المنصة') ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?= renderComplaintBadge($c['status']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #64748B;">
                                    <?= date('Y-m-d', strtotime($c['created_at'])) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center;">
                                    <a href="complaint-details.php?id=<?= $c['id'] ?>" class="btn-icon-only" title="متابعة التذكرة">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

