<?php
/**
 * AROVA — Tailor Portal: Portfolio & Previous Works Showcase
 * Fully aligned with AQ Admin Design System & designs.php
 * Multiple images & custom category support
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Handle Add / Delete Portfolio Item (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'add_portfolio') {
        $title = trim($_POST['title'] ?? '');
        
        // Category resolution
        $category = trim($_POST['category'] ?? '');
        $customCat = trim($_POST['custom_category'] ?? '');
        if ($category === '__custom__' || !empty($customCat)) {
            if (!empty($customCat)) {
                $category = $customCat;
            }
        }

        $description = trim($_POST['description'] ?? '');

        $imageName = null;
        if (isset($_FILES['portfolio_image']) && $_FILES['portfolio_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['portfolio_image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $uploadDir = ROOT_PATH . '/uploads/portfolios/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $pubDir = ROOT_PATH . '/public/uploads/portfolios/';
                if (!is_dir($pubDir)) {
                    mkdir($pubDir, 0755, true);
                }

                $imageName = 'port_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $imageName)) {
                    @copy($uploadDir . $imageName, $pubDir . $imageName);
                }
            }
        }

        if (!empty($title) && $imageName) {
            $ins = $db->prepare("INSERT INTO portfolios (tailor_id, title, category, description, image_path, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $ins->execute([$tailorId, $title, $category, $description, $imageName]);
            $newPortfolioId = (int)$db->lastInsertId();

            // Handle Multiple Gallery Images
            if (!empty($_FILES['gallery_images']['name'][0])) {
                $gFiles = $_FILES['gallery_images'];
                $uploadDir = ROOT_PATH . '/uploads/portfolios/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $pubDir = ROOT_PATH . '/public/uploads/portfolios/';
                if (!is_dir($pubDir)) {
                    mkdir($pubDir, 0755, true);
                }

                for ($i = 0; $i < count($gFiles['name']); $i++) {
                    if ($gFiles['error'][$i] === UPLOAD_ERR_OK) {
                        $gExt = strtolower(pathinfo($gFiles['name'][$i], PATHINFO_EXTENSION));
                        if (in_array($gExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                            $gName = 'port_gal_' . time() . '_' . uniqid() . '_' . $i . '.' . $gExt;
                            if (move_uploaded_file($gFiles['tmp_name'][$i], $uploadDir . $gName)) {
                                @copy($uploadDir . $gName, $pubDir . $gName);
                                $insGal = $db->prepare("INSERT INTO portfolio_images (portfolio_id, image_path, caption) VALUES (?, ?, ?)");
                                $insGal->execute([$newPortfolioId, $gName, 'تفاصيل وزوايا العمل']);
                            }
                        }
                    }
                }
            }

            $_SESSION['flash_success'] = 'تمت إضافة العمل إلى معرض أعمالكِ بنجاح!';
        } else {
            $_SESSION['flash_error'] = 'يرجى إدخال عنوان العمل ورفع صورته الرئيسية.';
        }
        header("Location: portfolio.php");
        exit;

    } elseif ($action === 'delete_portfolio') {
        $pId = (int)($_POST['portfolio_id'] ?? 0);
        $del = $db->prepare("DELETE FROM portfolios WHERE id = ? AND tailor_id = ?");
        $del->execute([$pId, $tailorId]);
        $_SESSION['flash_success'] = 'تم حذف العمل من المعرض بنجاح.';
        header("Location: portfolio.php");
        exit;
    }
}

// Search and Category Filters
$search = trim($_GET['search'] ?? '');
$catFilter = trim($_GET['cat'] ?? '');

$sql = "
    SELECT p.*,
           (SELECT COUNT(*) FROM portfolio_images WHERE portfolio_id = p.id) AS gallery_count
    FROM portfolios p
    WHERE p.tailor_id = ?
";
$params = [$tailorId];

if ($catFilter !== '') {
    $sql .= " AND p.category = ?";
    $params[] = $catFilter;
}

if ($search !== '') {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$portfolioItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Distinct Categories from designs + portfolios + defaults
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

$activeMenu = 'portfolio';
$pageTitle = 'معرض أعمال وسوابق إنجازات الخياط';
$pageSubtitle = 'عرض فساتين وموديلات منفذة سابقاً لتعزيز ثقة العميلات واختيارهن لخياطكِ';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'معرض الأعمال', 'url' => '']
];

$pageActions = '
    <button type="button" onclick="toggleAddPortfolioForm()" class="btn-icon-only btn-primary" title="إضافة عمل جديد للمعرض"><i class="fas fa-plus"></i></button>
    <a href="designs.php" class="btn-icon-only" title="تصاميم الخياط"><i class="fas fa-vest"></i></a>
    <a href="portfolio.php" class="btn-icon-only" title="تحديث القائمة"><i class="fas fa-arrows-rotate"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- Collapsible Add New Portfolio Item Panel -->
<div id="addPortfolioPanel" class="detail-panel" style="display: none; margin-bottom: 1.5rem; border: 1px solid var(--color-primary);">
    <div class="detail-panel-header" style="background: rgba(97, 33, 71, 0.04);">
        <div class="detail-panel-title">
            <i class="fas fa-plus-circle" style="color: var(--color-primary);"></i>
            <span>إضافة عمل ومنجز جديد لمعرض الأعمال</span>
        </div>
        <button type="button" class="btn-icon-only" onclick="toggleAddPortfolioForm()" title="إغلاق"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="detail-panel-body" style="padding: 1.25rem;">
        <form method="POST" action="" enctype="multipart/form-data" id="addPortfolioForm">
            <input type="hidden" name="action" value="add_portfolio">

            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">
                        عنوان العمل أو الموديل: <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="text" name="title" class="form-control" placeholder="مثال: فستان زفاف مطرز بالكريستال" required>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        التصنيف: <span style="color: #DC2626;">*</span>
                    </label>
                    <select name="category" id="portfolioCategorySelect" class="form-control" onchange="checkPortfolioCategory(this)">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__">+ إضافة تصنيف جديد...</option>
                    </select>
                    <div id="portfolioCustomCategoryGroup" style="margin-top: 0.5rem; display: none;">
                        <input type="text" name="custom_category" id="portfolioCustomCategoryInput" class="form-control" placeholder="اكتبي اسم التصنيف الجديد هنا...">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        نبذة عن القطعة والتشطيب:
                    </label>
                    <input type="text" name="description" class="form-control" placeholder="تفاصيل التطريز، نوع القماش، ومدة التنفيذ...">
                </div>
            </div>

            <!-- Images Upload Box -->
            <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
                <div class="form-grid-2">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">
                            <i class="fas fa-image" style="color: var(--color-primary);"></i> الصورة الرئيسية للعمل: <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="file" name="portfolio_image" class="form-control" accept="image/*" required onchange="previewPortSingleImage(this)">
                        <div id="portPrimaryPreview" style="margin-top: 0.5rem; display: none;">
                            <img id="portPrimaryPreviewImg" src="" style="width: 70px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #CBD5E1;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">
                            <i class="fas fa-images" style="color: var(--color-primary);"></i> صور إضافية للقطعة (لقطات متعددة):
                        </label>
                        <input type="file" name="gallery_images[]" class="form-control" accept="image/*" multiple onchange="previewPortGalleryImages(this)">
                        <div id="portGalleryPreviews" style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.5rem;"></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.5rem; font-weight: 700;">
                    نشر العمل بالمعرض
                </button>
                <button type="button" onclick="toggleAddPortfolioForm()" class="btn btn-outline-secondary" style="padding: 0.55rem 1.25rem;">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Toolbar: Filter and View Switcher -->
<div class="detail-panel" style="padding: 0.75rem 1rem; margin-bottom: 1.25rem;">
    <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap;">
        <form method="GET" action="" style="display: flex; gap: 0.75rem; align-items: center; flex: 1; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 220px; position: relative;">
                <i class="fas fa-search" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #94A3B8; font-size: 0.85rem;"></i>
                <input type="text" name="search" class="form-control" placeholder="ابحث بعنوان العمل أو تفاصيل القطعة..." 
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
                <a href="portfolio.php" class="btn-icon-only" title="إلغاء التصفية"><i class="fas fa-xmark"></i></a>
            <?php endif; ?>
        </form>

        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <button type="button" onclick="toggleAddPortfolioForm()" class="btn btn-primary btn-sm" style="font-weight: 700;">
                <i class="fas fa-plus"></i> إضافة عمل جديد
            </button>
            <div class="view-switcher" style="display: inline-flex; border: 1px solid #CBD5E1; border-radius: 6px; overflow: hidden;">
                <button type="button" class="btn btn-sm active" id="btnViewTable" title="عرض جدول" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #FFFFFF; color: #475569; cursor: pointer;">
                    <i class="fas fa-table-list"></i>
                </button>
                <button type="button" class="btn btn-sm" id="btnViewCards" title="عرض بطاقات" style="padding: 0.35rem 0.65rem; border: none; border-radius: 0; background: #F8FAFC; color: #94A3B8; cursor: pointer;">
                    <i class="fas fa-grip"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Mode 1: Table View -->
<div id="viewTableContainer" class="detail-panel" style="padding: 0; overflow: hidden; margin-bottom: 1.5rem;">
    <div class="table-responsive">
        <table class="table-excel">
            <thead>
                <tr>
                    <th style="width: 70px;">الصورة</th>
                    <th>عنوان العمل</th>
                    <th>التصنيف</th>
                    <th>نبذة عن القطعة</th>
                    <th>تاريخ الإضافة</th>
                    <th style="text-align: center; width: 100px;">الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($portfolioItems)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #94A3B8; padding: 2.5rem;">
                            لا توجد أعمال منشورة في المعرض تطابق البحث.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($portfolioItems as $pi): ?>
                        <tr>
                            <td>
                                <div style="width: 52px; height: 60px; border-radius: 4px; overflow: hidden; background: #F8FAFC; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center;">
                                    <img src="<?= uploadUrl('portfolios/' . $pi['image_path']) ?>" alt="<?= htmlspecialchars($pi['title']) ?>" style="max-width: 100%; max-height: 100%; object-fit: cover;">
                                </div>
                                <div style="font-size: 0.68rem; color: #64748B; text-align: center; margin-top: 2px; font-weight: 600;">
                                    <?= 1 + (int)$pi['gallery_count'] ?> صور
                                </div>
                            </td>
                            <td>
                                <strong style="color: #1E293B; font-size: 0.9rem;"><?= htmlspecialchars($pi['title']) ?></strong>
                            </td>
                            <td>
                                <span style="color: #0284C7; font-weight: 700; font-size: 0.8rem;"><?= htmlspecialchars($pi['category'] ?: 'عام') ?></span>
                            </td>
                            <td>
                                <span style="color: #475569; font-size: 0.82rem;">
                                    <?= !empty($pi['description']) ? htmlspecialchars(mb_strimwidth($pi['description'], 0, 75, '...')) : '—' ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-size: 0.78rem; color: #94A3B8;"><?= date('Y-m-d', strtotime($pi['created_at'])) ?></span>
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" action="" onsubmit="return confirm('تأكيد حذف هذا العمل نهائياً من المعرض؟');" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_portfolio">
                                    <input type="hidden" name="portfolio_id" value="<?= $pi['id'] ?>">
                                    <button type="submit" class="btn-icon-only btn-sm btn-danger" title="حذف العمل من المعرض">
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

<!-- Mode 2: Cards View -->
<div id="viewCardsContainer" class="card-grid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php foreach ($portfolioItems as $pi): ?>
        <div class="catalog-card" style="background: #fff; border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column;">
            <div style="height: 200px; background: #F8FAFC; overflow: hidden; position: relative;">
                <img src="<?= uploadUrl('portfolios/' . $pi['image_path']) ?>" alt="<?= htmlspecialchars($pi['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <span class="card-badge-top" style="font-size: 0.74rem;"><?= htmlspecialchars($pi['category'] ?: 'عام') ?></span>
                <span style="position: absolute; bottom: 6px; right: 6px; background: rgba(15,23,42,0.7); color: #fff; padding: 2px 7px; border-radius: 4px; font-size: 0.68rem; font-weight: 700;">
                    <i class="fas fa-camera"></i> <?= 1 + (int)$pi['gallery_count'] ?>
                </span>
            </div>
            <div style="padding: 1rem; display: flex; flex-direction: column; flex: 1;">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: #1E293B; margin: 0 0 0.4rem 0;"><?= htmlspecialchars($pi['title']) ?></h4>
                <?php if (!empty($pi['description'])): ?>
                    <p style="color: #64748B; font-size: 0.8rem; line-height: 1.5; margin: 0 0 0.75rem 0;">
                        <?= htmlspecialchars(mb_strimwidth($pi['description'], 0, 75, '...')) ?>
                    </p>
                <?php endif; ?>
                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 0.65rem; margin-top: auto;">
                    <span style="font-size: 0.74rem; color: #94A3B8;"><?= date('Y-m-d', strtotime($pi['created_at'])) ?></span>
                    <form method="POST" action="" onsubmit="return confirm('تأكيد حذف هذا العمل نهائياً من المعرض؟');" style="margin: 0;">
                        <input type="hidden" name="action" value="delete_portfolio">
                        <input type="hidden" name="portfolio_id" value="<?= $pi['id'] ?>">
                        <button type="submit" class="btn btn-outline-secondary btn-sm" style="font-size: 0.74rem; padding: 0.2rem 0.5rem; color: #DC2626; border-color: #FECACA;">
                            حذف
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function toggleAddPortfolioForm() {
    const panel = document.getElementById('addPortfolioPanel');
    if (panel.style.display === 'none' || panel.style.display === '') {
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        panel.style.display = 'none';
    }
}

function checkPortfolioCategory(select) {
    const wrap = document.getElementById('portfolioCustomCategoryGroup');
    const input = document.getElementById('portfolioCustomCategoryInput');
    if (select.value === '__custom__') {
        wrap.style.display = 'block';
        input.focus();
        input.required = true;
    } else {
        wrap.style.display = 'none';
        input.required = false;
    }
}

function previewPortSingleImage(input) {
    const wrap = document.getElementById('portPrimaryPreview');
    const img = document.getElementById('portPrimaryPreviewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewPortGalleryImages(input) {
    const container = document.getElementById('portGalleryPreviews');
    container.innerHTML = '';
    if (input.files) {
        Array.from(input.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const box = document.createElement('div');
                box.style.width = '60px';
                box.style.height = '70px';
                box.style.borderRadius = '6px';
                box.style.overflow = 'hidden';
                box.style.border = '1px solid #CBD5E1';
                box.style.flexShrink = '0';
                
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                
                box.appendChild(img);
                container.appendChild(box);
            };
            reader.readAsDataURL(file);
        });
    }
}

// View Mode Toggle (Table vs Cards)
document.addEventListener('DOMContentLoaded', function() {
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const viewTable = document.getElementById('viewTableContainer');
    const viewCards = document.getElementById('viewCardsContainer');

    if (btnTable && btnCards && viewTable && viewCards) {
        btnTable.addEventListener('click', function() {
            viewTable.style.display = 'block';
            viewCards.style.display = 'none';
            btnTable.style.background = '#FFFFFF';
            btnTable.style.color = '#475569';
            btnCards.style.background = '#F8FAFC';
            btnCards.style.color = '#94A3B8';
        });

        btnCards.addEventListener('click', function() {
            viewTable.style.display = 'none';
            viewCards.style.display = 'grid';
            btnCards.style.background = '#FFFFFF';
            btnCards.style.color = '#475569';
            btnTable.style.background = '#F8FAFC';
            btnTable.style.color = '#94A3B8';
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
