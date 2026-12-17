<?php
/**
 * AROVA — Master Admin: Users & Accounts Directory
 * Search, filter, status toggle, and password reset to sequence.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Actions (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);

    if ($targetUserId > 0) {
        $uStmt = $db->prepare("SELECT id, username, full_name, role, status FROM users WHERE id = ?");
        $uStmt->execute([$targetUserId]);
        $targetUser = $uStmt->fetch(PDO::FETCH_ASSOC);

        if ($targetUser) {
            // 1. Toggle Status (Active / Suspended)
            if ($action === 'toggle_status') {
                if ($targetUser['id'] === $adminId) {
                    $_SESSION['flash_error'] = 'لا يمكن تعطيل أو إيقاف حسابك الإداري الحالي.';
                } else {
                    $newStatus = ($targetUser['status'] === 'active') ? 'suspended' : 'active';
                    $upd = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $upd->execute([$newStatus, $targetUserId]);

                    $statusAr = ($newStatus === 'active') ? 'تنشيط' : 'إيقاف وتعليق';
                    logAdminActivity($db, $adminId, 'toggle_user_status', "تم {$statusAr} حساب المستخدم {$targetUser['full_name']} ({$targetUser['username']})");
                    $_SESSION['flash_success'] = "تم تغيير حالة الحساب إلى ({$newStatus}) بنجاح.";
                }
            }

            // 2. Reset Password to Sequence
            if ($action === 'reset_password_to_sequence') {
                $defaultPassword = $targetUser['username'];
                $hash = password_hash($defaultPassword, PASSWORD_DEFAULT);
                $updP = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $updP->execute([$hash, $targetUserId]);

                logAdminActivity($db, $adminId, 'reset_password', "إعادة تعيين كلمة المرور للرقم التسلسلي الافتراضي للمستخدم {$targetUser['full_name']} ({$targetUser['username']})");
                $_SESSION['flash_success'] = "تمت إعادة تعيين كلمة المرور للمستخدم ({$targetUser['full_name']}) إلى الرقم التسلسلي الافتراضي: [{$defaultPassword}].";
            }

            // 3. Delete User (Full Cascade Cleanup)
            if ($action === 'delete_user') {
                if ($targetUser['id'] === $adminId) {
                    $_SESSION['flash_error'] = 'لا يمكن حذف حسابك الإداري الحالي.';
                } else {
                    try {
                        $uid = (int)$targetUser['id'];
                        deleteUserCascade($db, $uid);
                        logAdminActivity($db, $adminId, 'delete_user', "حذف حساب المستخدم {$targetUser['full_name']} ({$targetUser['username']}) وكافة السجلات المرتبطة به نهائياً");
                        $_SESSION['flash_success'] = "تم حذف حساب المستخدم ({$targetUser['full_name']}) وكافة سجلاته وطلباته المرتبطة به بنجاح.";
                    } catch (Exception $e) {
                        error_log("[AROVA Delete User Error] " . $e->getMessage());
                        $_SESSION['flash_error'] = "حدث خطأ أثناء حذف المستخدم: " . $e->getMessage();
                    }
                }
            }
        }
    }

    header("Location: users.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

// Filters & Search
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT u.*,
           t.shop_name AS tailor_shop_name,
           fs.shop_name AS fabric_shop_name,
           e.job_title AS employee_job_title
    FROM users u
    LEFT JOIN tailors t ON u.id = t.user_id AND u.role = 'tailor'
    LEFT JOIN fabric_shops fs ON u.id = fs.user_id AND u.role = 'fabric_shop'
    LEFT JOIN employees e ON u.id = e.user_id AND u.role = 'employee'
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.phone_number LIKE ? OR u.email LIKE ? OR t.shop_name LIKE ? OR fs.shop_name LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}

if ($roleFilter !== '') {
    $sql .= " AND u.role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter !== '') {
    $sql .= " AND u.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY u.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$usersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts by Role
$countsStmt = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN role = 'tailor' THEN 1 ELSE 0 END) AS tailors_count,
        SUM(CASE WHEN role = 'fabric_shop' THEN 1 ELSE 0 END) AS shops_count,
        SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) AS customers_count,
        SUM(CASE WHEN role = 'employee' THEN 1 ELSE 0 END) AS employees_count,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins_count,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended_count
    FROM users
");
$roleCounts = $countsStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'users';
$pageTitle = 'دليل وإدارة حسابات المستخدمين';
$pageSubtitle = 'استعراض الحسابات المسجلة، التحكم بالحالة، وإعادة تعيين كلمات المرور الافتراضية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'إدارة المستخدمين', 'url' => '']
];

$pageActions = '
    <a href="users.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="add-user.php" class="btn-icon-only btn-primary" title="إضافة مستخدم جديد"><i class="fas fa-user-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation for Roles -->
<div class="tabs-nav">
    <a href="users.php" class="tab-item <?= ($roleFilter === '' && $statusFilter === '') ? 'active' : '' ?>">
        <span>كافة الحسابات</span>
        <span class="tab-badge"><?= (int)$roleCounts['total'] ?></span>
    </a>
    <a href="users.php?role=tailor" class="tab-item <?= $roleFilter === 'tailor' ? 'active' : '' ?>">
        <span><i class="fas fa-scissors"></i> الخياطون </span>
        <span class="tab-badge"><?= (int)$roleCounts['tailors_count'] ?></span>
    </a>
    <a href="users.php?role=fabric_shop" class="tab-item <?= $roleFilter === 'fabric_shop' ? 'active' : '' ?>">
        <span><i class="fas fa-store"></i> متاجر الأقمشة</span>
        <span class="tab-badge"><?= (int)$roleCounts['shops_count'] ?></span>
    </a>
    <a href="users.php?role=customer" class="tab-item <?= $roleFilter === 'customer' ? 'active' : '' ?>">
        <span><i class="fas fa-female"></i> العملاء</span>
        <span class="tab-badge"><?= (int)$roleCounts['customers_count'] ?></span>
    </a>
    <a href="users.php?role=employee" class="tab-item <?= $roleFilter === 'employee' ? 'active' : '' ?>">
        <span><i class="fas fa-user-tie"></i> الموظفين</span>
        <span class="tab-badge"><?= (int)$roleCounts['employees_count'] ?></span>
    </a>
    <a href="users.php?status=suspended" class="tab-item <?= $statusFilter === 'suspended' ? 'active' : '' ?>">
        <span><i class="fas fa-ban"></i>الموقفين</span>
        <?php if ($roleCounts['suspended_count'] > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= (int)$roleCounts['suspended_count'] ?></span>
        <?php else: ?>
            <span class="tab-badge">0</span>
        <?php endif; ?>
    </a>
</div>

<!-- Search & Filter Toolbar -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <?php if ($roleFilter !== ''): ?>
            <input type="hidden" name="role" value="<?= htmlspecialchars($roleFilter) ?>">
        <?php endif; ?>

        <div style="flex: 1; min-width: 220px; position: relative;">
            <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
            <input type="text" name="search" class="form-control" style="padding-right: 32px;" 
                   placeholder="بحث بالاسم، الرقم التسلسلي، الجوال، الخياط، أو المتجر..." 
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <div style="width: 170px;">
            <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">كافة الحالات</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>مفعل</option>
                <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>غير مفعل</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>قيد المراجعة</option>
            </select>
        </div>

        <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

        <?php if ($search !== '' || $statusFilter !== '' || $roleFilter !== ''): ?>
            <a href="users.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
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

<!-- Users Excel Table -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 100px;">الرقم التسلسلي</th>
                    <th>الاسم الكامل</th>
                    <th>الكيان / النشاط التابع</th>
                    <th>رقم الجوال</th>
                    <th>الدور الوظيفي</th>
                    <th>الحالة</th>
                    <th>تاريخ التسجيل</th>
                    <th style="text-align: center; width: 140px;">الإجراءات السريعة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usersList)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد حسابات تطابق معايير البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usersList as $u): ?>
                        <tr data-href="user-details.php?id=<?= $u['id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #612147; font-size: 0.88rem;">
                                    <?= htmlspecialchars($u['username']) ?>
                                </strong>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($u['full_name']) ?></div>
                                <?php if (!empty($u['email'])): ?>
                                    <div style="font-size: 0.72rem; color: #64748B;"><bdi><?= htmlspecialchars($u['email']) ?></bdi></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['role'] === 'tailor' && !empty($u['tailor_shop_name'])): ?>
                                    <span style="font-weight: 600; color: #6B21A8;"><?= htmlspecialchars($u['tailor_shop_name']) ?></span>
                                <?php elseif ($u['role'] === 'fabric_shop' && !empty($u['fabric_shop_name'])): ?>
                                    <span style="font-weight: 600; color: #065F46;"><?= htmlspecialchars($u['fabric_shop_name']) ?></span>
                                <?php elseif ($u['role'] === 'employee' && !empty($u['employee_job_title'])): ?>
                                    <span style="font-weight: 600; color: #1E40AF;"><?= htmlspecialchars($u['employee_job_title']) ?></span>
                                <?php else: ?>
                                    <span style="color: #94A3B8;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <bdi style="font-size: 0.78rem; font-weight: 600; color: #334155;"><?= htmlspecialchars($u['phone_number']) ?></bdi>
                            </td>
                            <td><?= renderUserRoleBadge($u['role']) ?></td>
                            <td><?= renderUserStatusBadge($u['status']) ?></td>
                            <td>
                                <span style="font-size: 0.74rem; color: #64748B;"><?= date('Y-m-d', strtotime($u['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="user-details.php?id=<?= $u['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="عرض الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <a href="edit-user.php?id=<?= $u['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>

                                    <!-- Reset Password to Sequence Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من إعادة تعيين كلمة المرور لهذا المستخدم إلى رقمه التسلسلي (<?= $u['username'] ?>)؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="reset_password_to_sequence">
                                        <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #D97706;" title="إعادة تعيين كلمة المرور للرقم التسلسلي">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    </form>

                                    <!-- Toggle Status Button -->
                                    <?php if ($u['id'] !== $adminId): ?>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد تغيير حالة الحساب؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                            <?php if ($u['status'] === 'active'): ?>
                                                <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="إيقاف الحساب">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #059669;" title="تفعيل الحساب">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>

                                        <!-- Delete User Button -->
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('هل أنت متأكد تماماً من حذف هذا الحساب نهائياً؟');"> <?= getCsrfField() ?>
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Users Responsive Cards View -->
<div id="viewCardsContainer" style="display: none; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php if (empty($usersList)): ?>
        <div style="grid-column: 1 / -1; text-align: center; color: #94A3B8; padding: 2.5rem; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px;">
            لا توجد حسابات تطابق معايير البحث.
        </div>
    <?php else: ?>
        <?php foreach ($usersList as $u): ?>
            <div class="detail-panel row-clickable" data-href="user-details.php?id=<?= $u['id'] ?>" style="margin-bottom: 0; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; cursor: pointer;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <strong style="font-family: monospace; color: #612147; font-size: 1rem; display: block;"><?= htmlspecialchars($u['username']) ?></strong>
                        <strong style="color: #1E293B; font-size: 0.9rem;"><?= htmlspecialchars($u['full_name']) ?></strong>
                    </div>
                    <div><?= renderUserStatusBadge($u['status']) ?></div>
                </div>

                <div style="font-size: 0.8rem; color: #334155; display: flex; flex-direction: column; gap: 0.35rem; border-top: 1px dashed #E2E8F0; padding-top: 0.6rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الدور:</span>
                        <?= renderUserRoleBadge($u['role']) ?>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الجوال:</span>
                        <bdi><?= htmlspecialchars($u['phone_number']) ?></bdi>
                    </div>
                    <?php if (!empty($u['tailor_shop_name']) || !empty($u['fabric_shop_name'])): ?>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748B;">المنشأة:</span>
                            <strong><?= htmlspecialchars($u['tailor_shop_name'] ?? $u['fabric_shop_name']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.6rem;" onclick="event.stopPropagation();">
                    <a href="user-details.php?id=<?= $u['id'] ?>" class="btn-icon-only" style="width: auto; padding: 0.3rem 0.75rem; font-size: 0.75rem;">
                        <i class="fas fa-eye"></i> الملف
                    </a>
                    <div style="display: flex; gap: 0.35rem;">
                        <a href="edit-user.php?id=<?= $u['id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                            <i class="fas fa-pen-to-square"></i>
                        </a>
                        <?php if ($u['id'] !== $adminId): ?>
                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف الحساب نهائياً؟');"> <?= getCsrfField() ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="target_user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </form>
                        <?php endif; ?>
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
                localStorage.setItem('AROVA_admin_users_view', 'cards');
            } else {
                viewTable.style.display = 'block';
                viewCards.style.display = 'none';
                btnTable.classList.add('active');
                btnTable.style.background = '#FFFFFF';
                btnTable.style.color = '#475569';
                btnCards.classList.remove('active');
                btnCards.style.background = '#F8FAFC';
                btnCards.style.color = '#94A3B8';
                localStorage.setItem('AROVA_admin_users_view', 'table');
            }
        }

        btnTable.addEventListener('click', function() { setView('table'); });
        btnCards.addEventListener('click', function() { setView('cards'); });

        const saved = localStorage.getItem('AROVA_admin_users_view');
        if (saved === 'cards' || (window.innerWidth < 768 && !saved)) {
            setView('cards');
        } else {
            setView('table');
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

