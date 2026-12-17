<?php
/**
 * AROVA — Master Admin: Tailors & Ateliers Management
 * Verification toggle, ratings, active orders, and profile inspection.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Quick Toggle Verification (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $tId = (int)($_POST['tailor_id'] ?? 0);

    if ($action === 'toggle_verify' && $tId > 0) {
        $curV = (int)$db->query("SELECT is_verified FROM tailors WHERE id = {$tId}")->fetchColumn();
        $newV = ($curV === 1) ? 0 : 1;
        $upd = $db->prepare("UPDATE tailors SET is_verified = ? WHERE id = ?");
        $upd->execute([$newV, $tId]);

        $vText = ($newV === 1) ? 'توثيق واعتماد' : 'إلغاء توثيق';
        $tName = $db->query("SELECT shop_name FROM tailors WHERE id = {$tId}")->fetchColumn();
        logAdminActivity($db, $adminId, 'tailor_verification', "تم {$vText} الخياط {$tName} (معرف: {$tId})");

        $_SESSION['flash_success'] = "تم تحديث حالة التوثيق للخياط بنجاح.";
    }

    if ($action === 'delete_tailor' && $tId > 0) {
        $uId = (int)$db->query("SELECT user_id FROM tailors WHERE id = {$tId}")->fetchColumn();
        $tName = $db->query("SELECT shop_name FROM tailors WHERE id = {$tId}")->fetchColumn();
        if ($uId > 0 && $uId !== $adminId) {
            try {
                deleteUserCascade($db, $uId);
                logAdminActivity($db, $adminId, 'delete_tailor', "حذف خياط الخياطة {$tName} (معرف: {$tId}) وكافة سجلاته وتصاميمه وطلباته نهائياً");
                $_SESSION['flash_success'] = "تم حذف الخياط ({$tName}) وحسابه وكافة سجلاته المرتبطة به بنجاح.";
            } catch (Exception $e) {
                error_log("[AROVA Delete Tailor Error] " . $e->getMessage());
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف الخياط: " . $e->getMessage();
            }
        }
    }

    header("Location: tailors.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$cityFilter = trim($_GET['city'] ?? '');
$verifiedFilter = $_GET['verified'] ?? '';

$sql = "
    SELECT t.*, u.username, u.full_name AS owner_name, u.phone_number, u.status AS user_status,
           (SELECT COUNT(*) FROM orders o WHERE o.tailor_id = t.id) AS total_orders,
           (SELECT COUNT(*) FROM orders o WHERE o.tailor_id = t.id AND o.status NOT IN ('completed','cancelled','rejected')) AS active_orders,
           (SELECT COUNT(*) FROM designs d WHERE d.tailor_id = t.id) AS total_designs
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (t.shop_name LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR u.phone_number LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($cityFilter !== '') {
    $sql .= " AND t.city = ?";
    $params[] = $cityFilter;
}

if ($verifiedFilter !== '') {
    $sql .= " AND t.is_verified = ?";
    $params[] = (int)$verifiedFilter;
}

$sql .= " ORDER BY t.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tailorsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cities = $db->query("SELECT DISTINCT city FROM tailors WHERE city IS NOT NULL AND city != ''")->fetchAll(PDO::FETCH_COLUMN);

$activeMenu = 'tailors';
$pageTitle = 'إدارة الخياطين والخياطين النسائية';
$pageSubtitle = 'متابعة الخياطين المسجلة، التحقق من التوثيق، ومراقبة حجم الطلبات النشطة';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => 'الخياطين', 'url' => '']
];

$pageActions = '
    <a href="tailors.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="add-user.php?role=tailor" class="btn-icon-only btn-primary" title="إضافة خياط جديد"><i class="fas fa-user-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="tailors.php" class="tab-item <?= ($verifiedFilter === '') ? 'active' : '' ?>">
        <span>كافة الخياطين</span>
        <span class="tab-badge"><?= count($tailorsList) ?></span>
    </a>
    <a href="tailors.php?verified=1" class="tab-item <?= ($verifiedFilter === '1') ? 'active' : '' ?>">
        <span><i class="fas fa-badge-check" style="color: #059669;"></i> الخياطين الموثقين</span>
    </a>
    <a href="tailors.php?verified=0" class="tab-item <?= ($verifiedFilter === '0') ? 'active' : '' ?>">
        <span><i class="fas fa-clock" style="color: #D97706;"></i> بانتظار التوثيق</span>
        <?php if ($unverifiedTailorsCount > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= $unverifiedTailorsCount ?></span>
        <?php endif; ?>
    </a>
</div>

<!-- Search & Filters Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <?php if ($verifiedFilter !== ''): ?>
            <input type="hidden" name="verified" value="<?= htmlspecialchars($verifiedFilter) ?>">
        <?php endif; ?>

        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث باسم الخياط، صاحب الحساب، الرقم التسلسلي، أو الجوال..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 160px;">
            <select name="city" class="form-control" onchange="this.form.submit()">
                <option value="">كافة المدن</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $cityFilter === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $cityFilter !== '' || $verifiedFilter !== ''): ?>
            <a href="tailors.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>

        <!-- View Switcher -->
        <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden; margin-right: auto;">
            <button type="button" id="btnViewTable" class="btn btn-sm active" title="عرض جدول" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                <i class="fas fa-table-list"></i>
            </button>
            <button type="button" id="btnViewCards" class="btn btn-sm" title="عرض بطاقات" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                <i class="fas fa-grip"></i>
            </button>
        </div>
    </form>
</div>

<!-- Tailors Excel Table -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 90px;">التسلسل</th>
                    <th>اسم الخياط</th>
                    <th>المسؤول</th>
                    <th>المدينة</th>
                    <th>الطلبات </th>
                    <th>التصاميم</th>
                    <th>التقييم</th>
                    <th>التوثيق</th>
                    <th style="text-align: center; width: 130px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tailorsList)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد خياطين مسجلة تطابق معايير البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tailorsList as $t): ?>
                        <tr data-href="user-details.php?id=<?= $t['user_id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #612147; font-size: 0.88rem;">
                                    <?= htmlspecialchars($t['username']) ?>
                                </strong>
                            </td>
                            <td>
                                <strong style="color: #1E293B; font-size: 0.88rem;"><?= htmlspecialchars($t['shop_name']) ?></strong>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;"><?= htmlspecialchars($t['owner_name']) ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;"><bdi><?= htmlspecialchars($t['phone_number']) ?></bdi></div>
                            </td>
                            <td><?= htmlspecialchars($t['city'] ?: 'صنعاء') ?></td>
                            <td>
                                <?php if ($t['active_orders'] > 0): ?>
                                    <span style="font-weight: 700; color: #D97706;"><?= $t['active_orders'] ?> طلب نشط</span>
                                <?php else: ?>
                                    <span style="color: #94A3B8;">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="color: #0284C7;"><?= $t['total_designs'] ?></strong>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #D97706;">
                                    <?= number_format((float)$t['rating_avg'], 1) ?> / 5
                                </span>
                                <span style="font-size: 0.7rem; color: #94A3B8;">(<?= (int)$t['rating_count'] ?>)</span>
                            </td>
                            <td><?= renderVerificationBadge($t['is_verified']) ?></td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="user-details.php?id=<?= $t['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="عرض الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <a href="edit-user.php?id=<?= $t['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>

                                    <!-- Quick Toggle Verification -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد تغيير حالة التوثيق للخياط؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="toggle_verify">
                                        <input type="hidden" name="tailor_id" value="<?= $t['id'] ?>">
                                        <?php if ($t['is_verified']): ?>
                                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="إلغاء التوثيق">
                                                <i class="fas fa-shield-xmark"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #059669;" title="توثيق الخياط">
                                                <i class="fas fa-shield-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- Delete Tailor Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الخياط نهائياً مع حسابه؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_tailor">
                                        <input type="hidden" name="tailor_id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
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

<!-- Tailors Responsive Cards View -->
<div id="viewCardsContainer" style="display: none; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php if (empty($tailorsList)): ?>
        <div style="grid-column: 1 / -1; text-align: center; color: #94A3B8; padding: 2.5rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px;">
            لا توجد خياطين مسجلة تطابق معايير البحث.
        </div>
    <?php else: ?>
        <?php foreach ($tailorsList as $t): ?>
            <div class="detail-panel row-clickable" data-href="user-details.php?id=<?= $t['user_id'] ?>" style="margin-bottom: 0; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; cursor: pointer;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <strong style="font-family: monospace; color: #612147; font-size: 0.95rem; display: block;"><?= htmlspecialchars($t['username']) ?></strong>
                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($t['shop_name']) ?></strong>
                    </div>
                    <div><?= renderVerificationBadge($t['is_verified']) ?></div>
                </div>

                <div style="font-size: 0.8rem; color: #334155; display: flex; flex-direction: column; gap: 0.35rem; border-top: 1px dashed #E2E8F0; padding-top: 0.6rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">المسؤول:</span>
                        <strong><?= htmlspecialchars($t['owner_name']) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">المدينة:</span>
                        <span><?= htmlspecialchars($t['city'] ?: 'صنعاء') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الطلبات النشطة:</span>
                        <strong style="color: #D97706;"><?= $t['active_orders'] ?> طلبات</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">التقييم:</span>
                        <strong style="color: #D97706;"><?= number_format((float)$t['rating_avg'], 1) ?> / 5 (<?= (int)$t['rating_count'] ?>)</strong>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.6rem;" onclick="event.stopPropagation();">
                    <a href="user-details.php?id=<?= $t['user_id'] ?>" class="btn-icon-only" style="width: auto; padding: 0.3rem 0.75rem; font-size: 0.75rem;">
                        <i class="fas fa-eye"></i> الملف
                    </a>
                    <div style="display: flex; gap: 0.35rem;">
                        <a href="edit-user.php?id=<?= $t['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                            <i class="fas fa-pen-to-square"></i>
                        </a>
                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الخياط نهائياً؟');"> <?= getCsrfField() ?>
                            <input type="hidden" name="action" value="delete_tailor">
                            <input type="hidden" name="tailor_id" value="<?= $t['id'] ?>">
                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const viewTable = document.getElementById('viewTableContainer');
    const viewCards = document.getElementById('viewCardsContainer');

    if (btnTable && btnCards && viewTable && viewCards) {
        function setView(mode) {
            if (mode === 'cards') {
                viewTable.style.display = 'none';
                viewCards.style.display = 'grid';
                btnCards.classList.add('active');
                btnCards.style.background = '#FFFFFF';
                btnCards.style.color = '#475569';
                btnTable.classList.remove('active');
                btnTable.style.background = '#F8FAFC';
                btnTable.style.color = '#94A3B8';
                localStorage.setItem('AROVA_admin_tailors_view', 'cards');
            } else {
                viewTable.style.display = 'block';
                viewCards.style.display = 'none';
                btnTable.classList.add('active');
                btnTable.style.background = '#FFFFFF';
                btnTable.style.color = '#475569';
                btnCards.classList.remove('active');
                btnCards.style.background = '#F8FAFC';
                btnCards.style.color = '#94A3B8';
                localStorage.setItem('AROVA_admin_tailors_view', 'table');
            }
        }

        btnTable.addEventListener('click', function() { setView('table'); });
        btnCards.addEventListener('click', function() { setView('cards'); });

        const saved = localStorage.getItem('AROVA_admin_tailors_view');
        if (saved === 'cards' || (window.innerWidth < 768 && !saved)) {
            setView('cards');
        } else {
            setView('table');
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

