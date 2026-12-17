<?php
/**
 * AROVA — Tailor Portal: Atelier Designs Management
 * Use Case: UC-AUTH-06
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Toggle Active / Delete (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');
    $designId = (int)($_POST['design_id'] ?? 0);

    if ($designId > 0) {
        if ($action === 'toggle_active') {
            $stmt = $db->prepare("UPDATE designs SET is_active = NOT is_active WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$designId, $tailorId]);
            $_SESSION['flash_success'] = 'تم تحديث حالة تفعيل التصميم بنجاح!';
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM designs WHERE id = ? AND tailor_id = ?");
            $stmt->execute([$designId, $tailorId]);
            $_SESSION['flash_success'] = 'تم حذف التصميم من قائمة معروضاتكِ.';
        }
    }
    header("Location: designs.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$catFilter = trim($_GET['cat'] ?? '');

$sql = "
    SELECT d.*, 
           (SELECT COUNT(*) FROM design_images WHERE design_id = d.id) AS gallery_count
    FROM designs d 
    WHERE d.tailor_id = ?
";
$params = [$tailorId];

if ($catFilter !== '') {
    $sql .= " AND d.category = ?";
    $params[] = $catFilter;
}

if ($search !== '') {
    $sql .= " AND (d.title LIKE ? OR d.description LIKE ?)";
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY d.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$designs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Distinct categories (from designs + portfolios + defaults)
$catStmt = $db->query("
    SELECT DISTINCT category FROM (
        SELECT category FROM designs WHERE tailor_id = {$tailorId} AND category IS NOT NULL AND category != ''
        UNION
        SELECT category FROM portfolios WHERE tailor_id = {$tailorId} AND category IS NOT NULL AND category != ''
        UNION SELECT 'فساتين سهرة'
        UNION SELECT 'فساتين زفاف وأعراس'
        UNION SELECT 'عبايات وجلابيات راقية'
        UNION SELECT 'أطقم كوتور ومناسبات'
    ) as catTable ORDER BY category ASC
");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$activeMenu = 'designs';
$pageTitle = 'إدارة تصاميم الخياط المنشورة';
$pageSubtitle = 'عرض وتعديل التصاميم المعروضة للعميلات في منصة AROVA وتحديد الأسعار وفترات الإنجاز';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'تصاميم الخياط', 'url' => '']
];

$pageActions = '
    <a href="add-design.php" class="btn-icon-only btn-primary" title="إضافة تصميم جديد"><i class="fas fa-plus"></i></a>
    <a href="portfolio.php" class="btn-icon-only" title="معرض الأعمال وسوابق الإنجازات"><i class="fas fa-images"></i></a>
    <a href="designs.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Toolbar: Search, Filter and View Mode Switcher -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex: 1; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 220px; position: relative;">
                <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
                <input type="text" name="search" class="form-control" placeholder="ابحث باسم التصميم أو الكلمات الدلالية..." 
                       value="<?= htmlspecialchars($search) ?>" style="padding-right: 32px;">
            </div>

            <div style="width: 170px;">
                <select name="cat" class="form-control" onchange="this.form.submit()">
                    <option value="">كافة التصنيفات</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn-icon-only" title="بحث"><i class="fas fa-search"></i></button>

            <?php if ($search !== '' || $catFilter !== ''): ?>
                <a href="designs.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
            <?php endif; ?>
        </form>

        <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;">
            <button type="button" class="btn btn-sm active" id="btnViewTable" title="عرض جدول Excel" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                <i class="fas fa-table-list"></i>
            </button>
            <button type="button" class="btn btn-sm" id="btnViewCards" title="عرض بطاقات تفاعلية" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                <i class="fas fa-grip"></i>
            </button>
        </div>
    </div>
</div>

<!-- Table View -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 70px;">الصورة</th>
                    <th>اسم التصميم</th>
                    <th>التصنيف</th>
                    <th>السعر الأساسي</th>
                    <th>مدة الإنجاز</th>
                    <th>الحالة</th>
                    <th style="text-align: center; width: 170px;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($designs)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد تصاميم مسجلة حالياً.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($designs as $d): ?>
                        <tr>
                            <td>
                                <div style="width: 52px; height: 60px; border-radius: 4px; overflow: hidden; background: #F8FAFC; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center;">
                                    <img src="<?= designImageUrl($d['primary_image']) ?>" 
                                         alt="<?= htmlspecialchars($d['title']) ?>" 
                                         style="max-width: 100%; max-height: 100%; object-fit: cover;"
                                         onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                                </div>
                                <div style="font-size: 0.68rem; color: #64748B; text-align: center; margin-top: 2px; font-weight: 600;">
                                    <?= 1 + (int)$d['gallery_count'] ?> صور
                                </div>
                            </td>
                            <td>
                                <strong style="color: #1E293B; font-size: 0.9rem;"><?= htmlspecialchars($d['title']) ?></strong>
                                <div style="font-size: 0.75rem; color: #94A3B8;">تم النشر: <?= date('Y-m-d', strtotime($d['created_at'])) ?></div>
                            </td>
                            <td>
                                <span style="color: #0284C7; font-weight: 700; font-size: 0.8rem;"><?= htmlspecialchars($d['category'] ?: 'سهرة') ?></span>
                            </td>
                            <td>
                                <strong style="color: var(--color-primary); font-size: 0.9rem;"><?= number_format($d['base_price'], 2) ?> ر.ي</strong>
                            </td>
                            <td>
                                <span style="color: #475569; font-size: 0.82rem;"><?= (int)$d['estimated_days'] ?> أيام عمل</span>
                            </td>
                            <td>
                                <?php if ($d['is_active']): ?>
                                    <span style="color: #059669; font-weight: 700;">نشط ومعروض</span>
                                <?php else: ?>
                                    <span style="color: #64748B; font-weight: 700;">معطل مؤقتاً</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">
                                    <a href="edit-design.php?id=<?= $d['id'] ?>" class="btn-icon-only btn-sm" title="تعديل التصميم">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>
                                    <form method="POST" action="" style="display: inline;"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="design_id" value="<?= $d['id'] ?>">
                                        <button type="submit" class="btn-icon-only btn-sm" title="<?= $d['is_active'] ? 'تعطيل العرض' : 'تفعيل العرض' ?>">
                                            <i class="fas fa-<?= $d['is_active'] ? 'eye-slash' : 'eye' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('تأكيد حذف هذا التصميم نهائياً من قائمتكِ؟');"> <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="design_id" value="<?= $d['id'] ?>">
                                        <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف التصميم">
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

<!-- Cards View -->
<div id="viewCardsContainer" class="card-grid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php foreach ($designs as $d): ?>
        <div class="design-card" style="background: #fff; border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column;">
            <div style="height: 200px; background: #F8FAFC; overflow: hidden; position: relative;">
                <img src="<?= designImageUrl($d['primary_image']) ?>" 
                     alt="<?= htmlspecialchars($d['title']) ?>" 
                     style="width: 100%; height: 100%; object-fit: cover;"
                     onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                <span class="card-badge-top" style="font-size: 0.74rem;"><?= htmlspecialchars($d['category'] ?: 'سهرة') ?></span>
                <span style="position: absolute; bottom: 6px; right: 6px; background: rgba(15,23,42,0.7); color: #fff; padding: 2px 7px; border-radius: 4px; font-size: 0.68rem; font-weight: 700;">
                    <?= 1 + (int)$d['gallery_count'] ?> صور
                </span>
            </div>
            <div style="padding: 1rem; display: flex; flex-direction: column; flex: 1;">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: #1E293B; margin: 0 0 0.5rem 0;"><?= htmlspecialchars($d['title']) ?></h4>
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; margin-bottom: 0.75rem;">
                    <span style="color: #64748B;">المدة: <?= (int)$d['estimated_days'] ?> أيام</span>
                    <strong style="color: var(--color-primary); font-size: 0.95rem;"><?= number_format($d['base_price'], 2) ?> ر.ي</strong>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.65rem; margin-top: auto;">
                    <span class="badge <?= $d['is_active'] ? 'badge-success' : 'badge-neutral' ?>" style="font-size: 0.72rem;">
                        <?= $d['is_active'] ? 'نشط' : 'معطل' ?>
                    </span>
                    <div style="display: flex; gap: 0.35rem;">
                        <a href="edit-design.php?id=<?= $d['id'] ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.74rem;">
                            تعديل
                        </a>
                        <a href="<?= htmlspecialchars(getBaseUrl('design-details.php?id=' . $d['id'])) ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.74rem;" target="_blank">
                            معاينة
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
