<?php
/**
 * AROVA — Customer Portal: Measurements Management
 * Use Case: UC-1.8
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'measurements';
$pageTitle = 'سجل مقاساتي الشخصية';
$pageSubtitle = 'حفظ أبعاد ومقاسات الجسم لتسهيل اختيارها عند تقديم طلبات التفصيل';
$breadcrumbs = [
    ['title' => 'مقاساتي', 'url' => '']
];

$pageActions = '
    <a href="edit-measurements.php" class="btn-icon-only btn-primary" title="إضافة ملف مقاس جديد">
        <i class="fas fa-plus"></i>
    </a>
';

// Handle Delete Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    $del = $db->prepare("DELETE FROM measurements WHERE id = ? AND customer_id = ?");
    $del->execute([$delId, $customerId]);
    $_SESSION['flash_success'] = 'تم حذف ملف المقاس بنجاح.';
    header("Location: measurements.php");
    exit;
}

// Fetch all profiles
$stmt = $db->prepare("SELECT * FROM measurements WHERE customer_id = ? ORDER BY id DESC");
$stmt->execute([$customerId]);
$profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (empty($profiles)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748B;">
            <i class="fas fa-ruler-combined" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h3 style="font-size: 1.1rem; color: #1E293B; margin-bottom: 0.5rem;">لا توجد أي مقاسات شخصية محفوظة</h3>
            <p style="margin: 0 0 1.25rem;">يمكنكِ حفظ مقاساتكِ الشخصية لتوفير الوقت واستخدامها بضغطة زر عند تفصيل أي قطعة جديدة.</p>
            <a href="edit-measurements.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> إضافة أول ملف مقاسات
            </a>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem;">
        <?php foreach ($profiles as $p): ?>
            <div class="detail-panel" style="margin-bottom: 0; display: flex; flex-direction: column;">
                <div class="detail-panel-header">
                    <div class="detail-panel-title">
                        <i class="fas fa-ruler-vertical" style="color: var(--color-primary);"></i>
                        <span><?= htmlspecialchars($p['title']) ?></span>
                    </div>
                    <div style="display: flex; gap: 0.35rem;">
                        <a href="edit-measurements.php?id=<?= $p['id'] ?>" class="btn-icon-only" title="تعديل المقاسات">
                            <i class="fas fa-pencil"></i>
                        </a>
                        <form method="POST" action="" onsubmit="return confirm('هل ترغبين بحذف هذا الملف؟');" style="display: inline;"> <?= getCsrfField() ?>
                            <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn-icon-only" title="حذف" style="color: #EF4444; border-color: #FECACA;">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="detail-panel-body" style="flex: 1;">
                    <div class="form-grid-3" style="text-align: center; margin-bottom: 1rem;">
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">الصدر</span>
                            <strong style="color: #0F172A;"><?= $p['chest'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">الخصر</span>
                            <strong style="color: #0F172A;"><?= $p['waist'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">الأرداف</span>
                            <strong style="color: #0F172A;"><?= $p['hips'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">الكتف</span>
                            <strong style="color: #0F172A;"><?= $p['shoulder_width'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">طول الكم</span>
                            <strong style="color: #0F172A;"><?= $p['sleeve_length'] ?: '--' ?> سم</strong>
                        </div>
                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.5rem; border-radius: 6px;">
                            <span style="font-size: 0.7rem; color: #64748B; display: block;">طول الفستان</span>
                            <strong style="color: #0F172A;"><?= $p['dress_length'] ?: '--' ?> سم</strong>
                        </div>
                    </div>

                    <?php if (!empty($p['custom_fields'])):
                        $cFields = json_decode($p['custom_fields'], true) ?: [];
                        if (!empty($cFields)): ?>
                            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.75rem;">
                                <?php foreach ($cFields as $cf): ?>
                                    <span style="font-size: 0.74rem; background: #FFF1F2; border: 1px solid #FBCFE8; color: #BE185D; padding: 2px 7px; border-radius: 4px; font-weight: 700;">
                                        <?= htmlspecialchars($cf['name']) ?>: <?= (float)$cf['value'] ?> سم
                                    </span>
                                <?php endforeach; ?>
                            </div>
                    <?php endif; endif; ?>

                    <?php if (!empty($p['notes'])): ?>
                        <div style="font-size: 0.85rem; color: #475569; background: #F8FAFC; padding: 0.5rem 0.75rem; border-radius: 4px;">
                            <?= htmlspecialchars($p['notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="padding: 0.65rem 1.25rem; background: #F8FAFC; border-top: 1px solid #F1F5F9; font-size: 0.75rem; color: #94A3B8;">
                    آخر تحديث: <?= date('Y-m-d', strtotime($p['updated_at'] ?? $p['created_at'])) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

