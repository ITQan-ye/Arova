<?php
/**
 * AROVA — Customer Portal: Alterations Requests List
 * Use Cases: UC-1.11, UC-1.12
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Delete Alteration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_alteration_id'])) {
    $delAltId = (int)$_POST['delete_alteration_id'];
    $chk = $db->prepare("SELECT id FROM alteration_requests WHERE id = ? AND customer_id = ?");
    $chk->execute([$delAltId, $customerId]);
    if ($chk->fetchColumn()) {
        $db->prepare("DELETE FROM alteration_requests WHERE id = ?")->execute([$delAltId]);
        $_SESSION['flash_success'] = 'تم حذف سجل طلب التعديل بنجاح.';
        header("Location: alterations.php");
        exit;
    }
}

$activeMenu = 'my-orders';
$pageTitle = 'طلبات تعديلات التجربة';
$pageSubtitle = 'متابعة ملاحظات وتعديلات المقاسات والقصة بعد جلسة التجربة';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'تعديلات التجربة', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';

// Fetch customer alterations
$stmt = $db->prepare("
    SELECT ar.*, o.order_number, o.item_type, t.shop_name AS tailor_name
    FROM alteration_requests ar
    JOIN orders o ON ar.order_id = o.id
    JOIN tailors t ON o.tailor_id = t.id
    WHERE ar.customer_id = ?
    ORDER BY ar.created_at DESC
");
$stmt->execute([$customerId]);
$alterations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-scissors" style="color: #E11D48;"></i>
            <span>سجل طلبات التعديل</span>
        </div>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table class="table-excel" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: right;">
                        <th style="padding: 0.75rem 1rem;">الطلب</th>
                        <th style="padding: 0.75rem 1rem;">الخياط</th>
                        <th style="padding: 0.75rem 1rem;">وصف التعديل المطلوب</th>
                        <th style="padding: 0.75rem 1rem;">رد الخياط</th>
                        <th style="padding: 0.75rem 1rem;">حالة التعديل</th>
                        <th style="padding: 0.75rem 1rem;">التاريخ</th>
                        <th style="padding: 0.75rem 1rem; text-align: center;">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alterations)): ?>
                        <tr>
                            <td colspan="7" style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                                لا توجد أي طلبات تعديل مسجلة حالياً
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alterations as $alt): ?>
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 0.75rem 1rem; font-weight: 700; color: #1E293B;">
                                    <a href="order-details.php?id=<?= $alt['order_id'] ?>" style="color: var(--color-primary); text-decoration: none;"><?= htmlspecialchars($alt['order_number']) ?></a>
                                    <div style="font-size: 0.8rem; color: #64748B; font-weight: normal;"><?= htmlspecialchars($alt['item_type']) ?></div>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #334155;">
                                    <?= htmlspecialchars($alt['tailor_name']) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; max-width: 300px;">
                                    <?= nl2br(htmlspecialchars($alt['description'])) ?>
                                    <?php if (!empty($alt['image_path'])): ?>
                                        <div style="margin-top: 0.25rem;">
                                            <a href="<?= htmlspecialchars(uploadUrl($alt['image_path'])) ?>" target="_blank" style="font-size: 0.8rem; color: #2563EB;">
                                                <i class="fas fa-image"></i> عرض الصورة المرفقة
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; color: #475569; font-size: 0.88rem;">
                                    <?= $alt['tailor_response'] ? nl2br(htmlspecialchars($alt['tailor_response'])) : '<span style="color:#94A3B8;">بانتظار الرد</span>' ?>
                                </td>
                                <td style="padding: 0.75rem 1rem;">
                                    <?php if ($alt['status'] === 'resolved'): ?>
                                        <span style="color: #059669; font-weight: 700;">تم التعديل</span>
                                    <?php elseif ($alt['status'] === 'in_progress'): ?>
                                        <span style="color: #0284C7; font-weight: 700;">قيد التعديل</span>
                                    <?php elseif ($alt['status'] === 'rejected'): ?>
                                        <span style="color: #DC2626; font-weight: 700;">مرفوض</span>
                                    <?php else: ?>
                                        <span style="color: #D97706; font-weight: 700;">قيد المراجعة</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; font-size: 0.85rem; color: #64748B;">
                                    <?= date('Y-m-d', strtotime($alt['created_at'])) ?>
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center; justify-content: center;">
                                        <a href="order-details.php?id=<?= $alt['order_id'] ?>" class="btn-icon-only btn-sm" title="تفاصيل الطلب">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                        <form method="POST" action="" onsubmit="return confirm('تأكيد حذف طلب التعديل هذا نهائياً؟');" style="display: inline;"> <?= getCsrfField() ?>
                                            <input type="hidden" name="delete_alteration_id" value="<?= $alt['id'] ?>">
                                            <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف طلب التعديل">
                                                <i class="fas fa-trash-alt"></i>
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
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

