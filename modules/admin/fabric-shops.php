<?php
/**
 * AROVA — Master Admin: Fabric Shops Management
 * Verification toggle, inventory metrics, orders, and contact directory.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Quick Toggle Verification (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $sId = (int)($_POST['shop_id'] ?? 0);

    if ($action === 'toggle_verify' && $sId > 0) {
        $curV = (int)$db->query("SELECT is_verified FROM fabric_shops WHERE id = {$sId}")->fetchColumn();
        $newV = ($curV === 1) ? 0 : 1;
        $upd = $db->prepare("UPDATE fabric_shops SET is_verified = ? WHERE id = ?");
        $upd->execute([$newV, $sId]);

        $vText = ($newV === 1) ? 'توثيق واعتماد' : 'إلغاء توثيق';
        $sName = $db->query("SELECT shop_name FROM fabric_shops WHERE id = {$sId}")->fetchColumn();
        logAdminActivity($db, $adminId, 'shop_verification', "تم {$vText} متجر الأقمشة {$sName} (معرف: {$sId})");

        $_SESSION['flash_success'] = "تم تحديث حالة التوثيق لمتجر الأقمشة بنجاح.";
    }

    if ($action === 'delete_shop' && $sId > 0) {
        $uId = (int)$db->query("SELECT user_id FROM fabric_shops WHERE id = {$sId}")->fetchColumn();
        $sName = $db->query("SELECT shop_name FROM fabric_shops WHERE id = {$sId}")->fetchColumn();
        if ($uId > 0 && $uId !== $adminId) {
            try {
                deleteUserCascade($db, $uId);
                logAdminActivity($db, $adminId, 'delete_fabric_shop', "حذف متجر الأقمشة {$sName} (معرف: {$sId}) وكافة أقمشته وطلباته نهائياً");
                $_SESSION['flash_success'] = "تم حذف متجر الأقمشة ({$sName}) وحسابه وكافة سجلاته بنجاح.";
            } catch (Exception $e) {
                error_log("[AROVA Delete Fabric Shop Error] " . $e->getMessage());
                $_SESSION['flash_error'] = "حدث خطأ أثناء حذف المتجر: " . $e->getMessage();
            }
        }
    }

    header("Location: fabric-shops.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

$search = trim($_GET['search'] ?? '');
$cityFilter = trim($_GET['city'] ?? '');
$verifiedFilter = $_GET['verified'] ?? '';

$sql = "
    SELECT fs.*, u.username, u.full_name AS owner_name, u.phone_number, u.status AS user_status,
           (SELECT COUNT(*) FROM fabrics f WHERE f.shop_id = fs.id) AS fabrics_count,
           (SELECT COUNT(DISTINCT order_id) FROM order_fabrics ofb WHERE ofb.shop_id = fs.id) AS orders_supplied
    FROM fabric_shops fs
    JOIN users u ON fs.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (fs.shop_name LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR u.phone_number LIKE ? OR fs.contact_person LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

if ($cityFilter !== '') {
    $sql .= " AND fs.city = ?";
    $params[] = $cityFilter;
}

if ($verifiedFilter !== '') {
    $sql .= " AND fs.is_verified = ?";
    $params[] = (int)$verifiedFilter;
}

$sql .= " ORDER BY fs.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$shopsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cities = $db->query("SELECT DISTINCT city FROM fabric_shops WHERE city IS NOT NULL AND city != ''")->fetchAll(PDO::FETCH_COLUMN);

$activeMenu = 'fabric-shops';
$pageTitle = 'إدارة متاجر الأقمشة الشريكة';
$pageSubtitle = 'متابعة المتاجر المسجلة، التحقق من التوثيق، ومراقبة المخزون والتوريد';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => 'متاجر الأقمشة', 'url' => '']
];

$pageActions = '
    <a href="fabric-shops.php" class="btn-icon-only" title="تحديث السجلات"><i class="fas fa-arrows-rotate"></i></a>
    <a href="add-user.php?role=fabric_shop" class="btn-icon-only btn-primary" title="إضافة متجر جديد"><i class="fas fa-user-plus"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Tabs Navigation -->
<div class="tabs-nav">
    <a href="fabric-shops.php" class="tab-item <?= ($verifiedFilter === '') ? 'active' : '' ?>">
        <span>كافة المتاجر</span>
        <span class="tab-badge"><?= count($shopsList) ?></span>
    </a>
    <a href="fabric-shops.php?verified=1" class="tab-item <?= ($verifiedFilter === '1') ? 'active' : '' ?>">
        <span><i class="fas fa-badge-check" style="color: #059669;"></i> المتاجر الموثقة</span>
    </a>
    <a href="fabric-shops.php?verified=0" class="tab-item <?= ($verifiedFilter === '0') ? 'active' : '' ?>">
        <span><i class="fas fa-clock" style="color: #D97706;"></i> بانتظار التوثيق</span>
        <?php if ($unverifiedShopsCount > 0): ?>
            <span class="tab-badge" style="background:#EF4444; color:#fff;"><?= $unverifiedShopsCount ?></span>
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
                   placeholder="بحث باسم المتجر، المسؤول، الرقم التسلسلي، أو الجوال..." 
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
            <a href="fabric-shops.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>
    </form>
</div>

<!-- Fabric Shops Excel Table -->
<div class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 90px;">التسلسل</th>
                    <th>اسم متجر الأقمشة</th>
                    <th>المسؤول / المندوب</th>
                    <th>المدينة</th>
                    <th>أصناف الأقمشة</th>
                    <th>الطلبات الموردة</th>
                    <th>التقييم</th>
                    <th>التوثيق</th>
                    <th style="text-align: center; width: 130px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($shopsList)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94A3B8; padding: 2.5rem;">لا توجد متاجر أقمشة مسجلة تطابق البحث.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($shopsList as $s): ?>
                        <tr data-href="user-details.php?id=<?= $s['user_id'] ?>" class="row-clickable">
                            <td>
                                <strong style="font-family: monospace; color: #612147; font-size: 0.88rem;">
                                    <?= htmlspecialchars($s['username']) ?>
                                </strong>
                            </td>
                            <td>
                                <strong style="color: #065F46; font-size: 0.88rem;"><?= htmlspecialchars($s['shop_name']) ?></strong>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;"><?= htmlspecialchars($s['contact_person'] ?: $s['owner_name']) ?></div>
                                <div style="font-size: 0.72rem; color: #64748B;"><bdi><?= htmlspecialchars($s['phone_number']) ?></bdi></div>
                            </td>
                            <td><?= htmlspecialchars($s['city'] ?: 'صنعاء') ?></td>
                            <td>
                                <strong style="color: #0284C7;"><?= $s['fabrics_count'] ?> صنف</strong>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #1E293B;"><?= $s['orders_supplied'] ?></span>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #D97706;">
                                    <i class="fas fa-star" style="font-size: 0.75rem;"></i> <?= number_format((float)$s['rating_avg'], 1) ?>
                                </span>
                                <span style="font-size: 0.7rem; color: #94A3B8;">(<?= (int)$s['rating_count'] ?>)</span>
                            </td>
                            <td><?= renderVerificationBadge($s['is_verified']) ?></td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center;" onclick="event.stopPropagation();">
                                    <a href="user-details.php?id=<?= $s['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="عرض الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <a href="edit-user.php?id=<?= $s['user_id'] ?>" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem;" title="تعديل">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>

                                    <!-- Quick Toggle Verification -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد تغيير حالة التوثيق للمتجر؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="toggle_verify">
                                        <input type="hidden" name="shop_id" value="<?= $s['id'] ?>">
                                        <?php if ($s['is_verified']): ?>
                                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="إلغاء التوثيق">
                                                <i class="fas fa-shield-xmark"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #059669;" title="توثيق المتجر">
                                                <i class="fas fa-badge-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- Delete Shop Button -->
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف متجر الأقمشة نهائياً مع حسابه؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete_shop">
                                        <input type="hidden" name="shop_id" value="<?= $s['id'] ?>">
                                        <button type="submit" class="btn-icon-only" style="width: 28px; height: 28px; font-size: 0.75rem; color: #DC2626;" title="حذف نهائي">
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

