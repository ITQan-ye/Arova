<?php
/**
 * AROVA — Customer Portal: Create Tailoring Order
 * Use Cases: UC-1.1, UC-1.2, UC-1.3, UC-1.4
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'create-order';
$pageTitle = 'إنشاء طلب تفصيل جديد';
$breadcrumbs = [
    ['title' => 'طلباتي', 'url' => 'my-orders.php'],
    ['title' => 'طلب تفصيل جديد', 'url' => '']
];

$pageActions = '
    <button type="submit" form="createOrderForm" class="btn-icon-only btn-primary" title="إرسال طلب التفصيل للخياط">
        <i class="fas fa-paper-plane"></i>
    </button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن إنشاء الطلب؟ سيتم إلغاء البيانات المدخلة." title="تراجع">
        <i class="fas fa-arrow-rotate-left"></i>
    </button>
';

// Check incoming pre-selections or Reorder request
$selectedDesignId = isset($_GET['design_id']) ? (int)$_GET['design_id'] : 0;
$selectedTailorId = isset($_GET['tailor_id']) ? (int)$_GET['tailor_id'] : 0;
$reorderId = isset($_GET['reorder_id']) ? (int)$_GET['reorder_id'] : (isset($_POST['reorder_from_id']) ? (int)$_POST['reorder_from_id'] : 0);

$reorderOrder = null;
$reorderDetails = null;
$reorderImages = [];
$rejectedByTailorId = 0;

if ($reorderId > 0) {
    $roStmt = $db->prepare("
        SELECT o.*, t.shop_name AS prev_tailor_name
        FROM orders o
        LEFT JOIN tailors t ON o.tailor_id = t.id
        WHERE o.id = ? AND o.customer_id = ?
    ");
    $roStmt->execute([$reorderId, $customerId]);
    $reorderOrder = $roStmt->fetch(PDO::FETCH_ASSOC);

    if ($reorderOrder) {
        $rejectedByTailorId = (int)($reorderOrder['tailor_id'] ?? 0);
        if (!$selectedDesignId && !empty($reorderOrder['design_id'])) {
            $selectedDesignId = (int)$reorderOrder['design_id'];
        }
        $rdStmt = $db->prepare("SELECT * FROM order_details WHERE order_id = ? LIMIT 1");
        $rdStmt->execute([$reorderId]);
        $reorderDetails = $rdStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $riStmt = $db->prepare("SELECT * FROM order_images WHERE order_id = ? ORDER BY id ASC");
        $riStmt->execute([$reorderId]);
        $reorderImages = $riStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$preselectedDesign = null;
if ($selectedDesignId > 0) {
    $dStmt = $db->prepare("SELECT d.*, t.shop_name AS tailor_name FROM designs d LEFT JOIN tailors t ON d.tailor_id = t.id WHERE d.id = ? AND d.is_active = 1");
    $dStmt->execute([$selectedDesignId]);
    $preselectedDesign = $dStmt->fetch(PDO::FETCH_ASSOC);
    // When reordering a rejected order, do NOT force the rejected tailor; let customer pick another!
    if ($preselectedDesign && !$selectedTailorId && !empty($preselectedDesign['tailor_id']) && (int)$preselectedDesign['tailor_id'] !== $rejectedByTailorId) {
        $selectedTailorId = (int)$preselectedDesign['tailor_id'];
    }
}

// Fetch active tailors for selection
$tailorsStmt = $db->query("
    SELECT t.id, t.shop_name, t.city, t.specialization, t.rating_avg, t.shop_image, t.user_id, u.avatar AS user_avatar 
    FROM tailors t 
    JOIN users u ON t.user_id = u.id 
    WHERE u.status = 'active' 
    ORDER BY t.shop_name ASC
");
$tailorsList = $tailorsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active fabric shops for selection
$shopsStmt = $db->query("
    SELECT fs.id, fs.shop_name, fs.city, fs.address, fs.rating_avg, fs.shop_image, u.avatar AS user_avatar,
           (SELECT COUNT(*) FROM fabrics f WHERE f.shop_id = fs.id AND f.is_available = 1) AS fabric_count
    FROM fabric_shops fs 
    JOIN users u ON fs.user_id = u.id 
    WHERE u.status = 'active' 
    ORDER BY fs.shop_name ASC
");
$fabricShopsList = $shopsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all available fabrics
$fabricsStmt = $db->query("
    SELECT f.id, f.shop_id, f.name, f.fabric_type, f.color, f.price_per_meter, f.available_meters, f.image_path, fs.shop_name
    FROM fabrics f
    JOIN fabric_shops fs ON f.shop_id = fs.id
    WHERE f.is_available = 1 AND f.available_meters > 0
    ORDER BY fs.shop_name ASC, f.name ASC
");
$allAvailableFabrics = $fabricsStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedFabricId = isset($_GET['fabric_id']) ? (int)$_GET['fabric_id'] : 0;
$selectedShopId = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;

if ($reorderOrder && !$selectedFabricId && $reorderOrder['fabric_source'] === 'shop_purchase') {
    $rfRow = getActiveOrderFabric($db, (int)$reorderOrder['id']);
    if ($rfRow && !empty($rfRow['fabric_id'])) {
        $selectedFabricId = (int)$rfRow['fabric_id'];
        $selectedShopId = (int)($rfRow['shop_id'] ?? 0);
    }
}

if ($selectedFabricId > 0) {
    foreach ($allAvailableFabrics as $fab) {
        if ((int)$fab['id'] === $selectedFabricId) {
            $selectedShopId = (int)$fab['shop_id'];
            break;
        }
    }
}

// Fetch customer's saved measurements profiles
$measStmt = $db->prepare("SELECT id, title, created_at FROM measurements WHERE customer_id = ? ORDER BY id DESC");
$measStmt->execute([$customerId]);
$savedMeasurements = $measStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$fieldErrors = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $designSource = $_POST['design_source'] ?? 'custom_upload';
    $designId = !empty($_POST['design_id']) ? (int)$_POST['design_id'] : null;
    $tailorId = !empty($_POST['tailor_id']) ? (int)$_POST['tailor_id'] : 0;
    $itemType = trim($_POST['item_type'] ?? '');
    $fabricSource = $_POST['fabric_source'] ?? 'customer_provided';
    $fabricId = !empty($_POST['fabric_id']) ? (int)$_POST['fabric_id'] : 0;
    $shopId = !empty($_POST['shop_id']) ? (int)$_POST['shop_id'] : 0;
    $designDesc = trim($_POST['design_description'] ?? '');
    $specialInstructions = trim($_POST['special_instructions'] ?? '');
    $fabricTypeRequired = trim($_POST['fabric_type_required'] ?? '');
    $metersRequired = !empty($_POST['meters_required_shop']) ? (float)$_POST['meters_required_shop'] : (!empty($_POST['meters_required']) ? (float)$_POST['meters_required'] : null);
    $deliveryDate = !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : null;
    $measurementProfileId = !empty($_POST['measurement_profile_id']) ? (int)$_POST['measurement_profile_id'] : 0;

    // Field-level Validation
    if ($tailorId <= 0) {
        $msg = 'يُرجى اختيار الخياط أو المشغل المطلوب للتنفيذ.';
        $errors[] = $msg;
        $fieldErrors['tailor_id'] = $msg;
    }
    if (empty($itemType)) {
        $msg = 'يُرجى تحديد نوع القطعة أو الموديل.';
        $errors[] = $msg;
        $fieldErrors['item_type'] = $msg;
    }
    if (empty($designDesc) && !$designId) {
        $msg = 'يُرجى كتابة وصف موجز للتصميم والتفاصيل المرغوبة.';
        $errors[] = $msg;
        $fieldErrors['design_description'] = $msg;
    }
    if ($fabricSource === 'shop_purchase' && $fabricId <= 0) {
        $msg = 'عند اختيار الشراء من متاجر المنصة، يُرجى تحديد القماش المطلوب من القائمة.';
        $errors[] = $msg;
        $fieldErrors['fabric_id'] = $msg;
    }

    // Process image upload if custom upload (MIME + getimagesize verified)
    $uploadedImagePath = null;
    if (isset($_FILES['custom_image']) && $_FILES['custom_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upRes = uploadValidatedImage($_FILES['custom_image'], 'orders', 'order', 5, false);
        if ($upRes['success']) {
            $uploadedImagePath = $upRes['relative_path'];
        } else {
            $errors[] = $upRes['error'];
            $fieldErrors['custom_image'] = $upRes['error'];
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $orderNumber = generateOrderNumber($db);

            // Insert master order
            $orderInsert = $db->prepare("
                INSERT INTO orders (
                    order_number, customer_id, tailor_id, design_id, design_source,
                    item_type, fabric_source, status, execution_stage,
                    delivery_date, notes, created_at, updated_at
                ) VALUES (
                    :order_number, :customer_id, :tailor_id, :design_id, :design_source,
                    :item_type, :fabric_source, 'pending_tailor_review', 'none',
                    :delivery_date, :notes, NOW(), NOW()
                )
            ");
            $orderInsert->execute([
                'order_number'  => $orderNumber,
                'customer_id'   => $customerId,
                'tailor_id'     => $tailorId,
                'design_id'     => $designId,
                'design_source' => ($designId ? 'platform_design' : 'custom_upload'),
                'item_type'     => $itemType,
                'fabric_source' => $fabricSource,
                'delivery_date' => $deliveryDate,
                'notes'         => $specialInstructions
            ]);
            $orderId = (int)$db->lastInsertId();

            // Insert order details
            $detailsInsert = $db->prepare("
                INSERT INTO order_details (
                    order_id, design_description, tailoring_specs,
                    fabric_type_required, meters_required, special_instructions,
                    updated_by, updated_at
                ) VALUES (
                    :order_id, :design_desc, :specs,
                    :fabric_type, :meters, :instructions,
                    :updated_by, NOW()
                )
            ");
            $detailsInsert->execute([
                'order_id'      => $orderId,
                'design_desc'   => $designDesc,
                'specs'         => "الموديل: {$itemType} | مصدر القماش: " . ($fabricSource === 'shop_purchase' ? 'شراء من متجر بالمنصة' : 'من طرف العميلة'),
                'fabric_type'   => $fabricTypeRequired,
                'meters'        => $metersRequired,
                'instructions'  => $specialInstructions,
                'updated_by'    => $currentUser['id']
            ]);

            // If an image was uploaded, store in order_images; otherwise carry over reorder reference images if any
            if ($uploadedImagePath) {
                $imgInsert = $db->prepare("
                    INSERT INTO order_images (order_id, image_path, caption, stage, uploaded_by, created_at)
                    VALUES (?, ?, ?, 'customer_reference', ?, NOW())
                ");
                $imgInsert->execute([$orderId, $uploadedImagePath, 'صورة التصميم المرفقة من العميلة', $currentUser['id']]);
            } elseif (!empty($reorderImages)) {
                $imgInsert = $db->prepare("
                    INSERT INTO order_images (order_id, image_path, caption, stage, uploaded_by, created_at)
                    VALUES (?, ?, ?, 'customer_reference', ?, NOW())
                ");
                foreach ($reorderImages as $rImg) {
                    $imgInsert->execute([$orderId, $rImg['image_path'], $rImg['caption'] ?: 'صورة مرجعية من الطلب السابق', $currentUser['id']]);
                }
            }

            // If measurement profile was selected, snapshot it
            if ($measurementProfileId > 0) {
                $pStmt = $db->prepare("SELECT * FROM measurements WHERE id = ? AND customer_id = ?");
                $pStmt->execute([$measurementProfileId, $customerId]);
                $prof = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($prof) {
                    $mInsert = $db->prepare("
                        INSERT INTO order_measurements (
                            order_id, chest, waist, hips, shoulder_width, sleeve_length, dress_length, notes, agreed_at_visit, is_locked, updated_at
                        ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, NOW()
                        )
                    ");
                    $mInsert->execute([
                        $orderId, $prof['chest'], $prof['waist'], $prof['hips'],
                        $prof['shoulder_width'], $prof['sleeve_length'], $prof['dress_length'],
                        "منسوخ من الملف الشخصي: " . $prof['title']
                    ]);
                }
            }

            // If fabric purchased from a platform shop, record in order_fabrics
            if ($fabricSource === 'shop_purchase' && $fabricId > 0) {
                $fabStmt = $db->prepare("SELECT * FROM fabrics WHERE id = ?");
                $fabStmt->execute([$fabricId]);
                $fab = $fabStmt->fetch(PDO::FETCH_ASSOC);
                if ($fab) {
                    $actualShopId = (int)$fab['shop_id'];
                    $actualMeters = $metersRequired ?: 3.5;
                    $unitPrice = (float)$fab['price_per_meter'];
                    $totalPrice = $unitPrice * $actualMeters;

                    $ofIns = $db->prepare("
                        INSERT INTO order_fabrics (
                            order_id, fabric_id, shop_id, meters_ordered, unit_price, total_price, status, is_active, created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, 'awaiting_shop_review', 1, NOW(), NOW())
                    ");
                    $ofIns->execute([$orderId, $fab['id'], $actualShopId, $actualMeters, $unitPrice, $totalPrice]);
                    $newOfId = (int)$db->lastInsertId();

                    logFabricOrderStatusChange(
                        $db,
                        $newOfId,
                        null,
                        'awaiting_shop_review',
                        "تم اختيار القماش ({$fab['name']}) بكمية {$actualMeters} متر عند إنشاء الطلب",
                        (int)$currentUser['id']
                    );

                    // Notify Fabric Shop
                    $sUserStmt = $db->prepare("SELECT user_id FROM fabric_shops WHERE id = ?");
                    $sUserStmt->execute([$actualShopId]);
                    $shopUserId = (int)$sUserStmt->fetchColumn();
                    if ($shopUserId) {
                        createNotification(
                            $db,
                            $shopUserId,
                            'طلب توريد قماش جديد',
                            "تم اختيار قماش من متجركِ ({$fab['name']}) للطلب رقم ({$orderNumber}).",
                            "modules/fabric-shop/orders.php",
                            'order'
                        );
                    }
                }
            }

            // Log status history
            $createLogTitle = $reorderOrder ? 'إعادة تقديم طلب مرفوض' : 'إنشاء طلب تفصيل جديد';
            $createLogNote = $reorderOrder
                ? "تم إعادة إرسال الطلب استناداً للطلب السابق ({$reorderOrder['order_number']}) مع اختيار خياط جديد، وهو بانتظار المراجعة."
                : 'تم إنشاء الطلب بنجاح وهو بانتظار مراجعة وموافقة الخياط';
            logOrderStatusHistory(
                $db,
                $orderId,
                null,
                'pending_tailor_review',
                $createLogTitle,
                $createLogNote,
                $currentUser['id']
            );

            // Notify Tailor
            $tUserStmt = $db->prepare("SELECT user_id FROM tailors WHERE id = ?");
            $tUserStmt->execute([$tailorId]);
            $tailorUserId = (int)$tUserStmt->fetchColumn();
            if ($tailorUserId) {
                createNotification(
                    $db,
                    $tailorUserId,
                    'طلب تفصيل جديد بانتظار موافقتك',
                    "وصلكِ طلب تفصيل جديد برقم {$orderNumber} للقطعة ({$itemType}) من العميلة {$currentUser['full_name']}.",
                    "modules/tailor/order-details.php?id={$orderId}",
                    'order'
                );
            }

            $db->commit();

            $_SESSION['flash_success'] = "تم إرسال طلب التفصيل برقم ({$orderNumber}) بنجاح إلى الخياط!";
            header("Location: " . getBaseUrl("modules/customer/order-details.php?id={$orderId}"));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء حفظ الطلب: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1rem;">
        <ul style="margin: 0; padding-right: 1.25rem;">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($reorderOrder): ?>
    <div class="detail-panel" style="border: 2px solid #0284C7; background: #F0F9FF; margin-bottom: 1.25rem;">
        <div class="detail-panel-body" style="padding: 1rem 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: #E0F2FE; color: #0284C7; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0;">
                <i class="fas fa-rotate-right"></i>
            </div>
            <div>
                <h4 style="margin: 0 0 0.25rem; font-size: 1rem; font-weight: 800; color: #0369A1;">
                    إعادة تقديم الطلب رقم (<?= htmlspecialchars($reorderOrder['order_number']) ?>) لدى خياط آخر
                </h4>
                <p style="margin: 0; font-size: 0.85rem; color: #0C4A6E;">
                    تمت تعبئة مواصفات الموديل والقماش والصور المرفقة مسبقاً. كل ما عليكِ الآن هو <strong>اختيار خياط بديل</strong> من الخطوة 4 ثم إرسال الطلب.
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data" id="createOrderForm"> <?= getCsrfField() ?>
<?php if ($reorderOrder): ?>
    <input type="hidden" name="reorder_from_id" value="<?= (int)$reorderOrder['id'] ?>">
<?php endif; ?>
<div class="two-col-layout">

    <!-- Right Column: Main Steps Form (2fr) -->
    <div class="two-col-main">

        <!-- Step 1: Design Choice -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-layer-group" style="color: var(--color-primary);"></i>
                    <span>1. التصميم أو الصورة المرفقة</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php if ($preselectedDesign): ?>
                    <div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 6px; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.85rem;">
                        <?php if (!empty($preselectedDesign['primary_image'])): ?>
                            <img src="<?= htmlspecialchars(designImageUrl($preselectedDesign['primary_image'])) ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px; background: #fff;" onerror="this.onerror=null; this.src='<?= asset('img/fashion.png') ?>';">
                        <?php endif; ?>
                        <div>
                            <span class="badge badge-info" style="margin-bottom: 0.2rem;">تصميم من المنصة</span>
                            <div style="font-weight: 700; color: #0F172A; font-size: 0.95rem;"><?= htmlspecialchars($preselectedDesign['title']) ?></div>
                            <small style="color: #64748B;">الخياط: <?= htmlspecialchars($preselectedDesign['tailor_name']) ?> | السعر المبدئي: <?= formatPrice($preselectedDesign['base_price']) ?></small>
                        </div>
                    </div>
                    <input type="hidden" name="design_source" value="platform_design">
                    <input type="hidden" name="design_id" value="<?= $preselectedDesign['id'] ?>">
                <?php else: ?>
                    <div class="form-grid-2">
                        <div>
                            <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                                إرفاق صورة فوتوغرافية للتصميم أو الموديل (اختياري)
                            </label>
                            <input type="file" name="custom_image" accept="image/*" class="form-control <?= isset($fieldErrors['custom_image']) ? 'is-invalid' : '' ?>" style="width: 100%; padding: 0.35rem;">
                            <?php if (isset($fieldErrors['custom_image'])): ?>
                                <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['custom_image']) ?></div>
                            <?php endif; ?>
                            <small style="color: #94A3B8; font-size: 0.72rem;">يمكنك رفع صورة من هاتفك أو صورة موديل تفضلينه (JPG, PNG, WEBP)</small>
                        </div>
                        <div>
                            <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                                أو اختاري تصميماً جاهزاً
                            </label>
                            <a href="<?= htmlspecialchars(getBaseUrl('modules/customer/designs.php')) ?>" class="btn btn-outline-secondary" style="width: 100%; height: 34px;">
                                <i class="fas fa-layer-group"></i> استعراض معرض التصاميم بالمنصة
                            </a>
                        </div>
                    </div>
                    <input type="hidden" name="design_source" value="custom_upload">
                <?php endif; ?>
            </div>
        </div>

        <!-- Step 2: Piece Specifications -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-vest" style="color: var(--color-primary);"></i>
                    <span>2. مواصفات القطعة والموديل</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div class="form-grid-2" style="margin-bottom: 0.75rem;">
                    <div>
                        <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                            نوع القطعة <span style="color: #EF4444;">*</span>
                        </label>
                        <select name="item_type" required class="form-control searchable-select <?= isset($fieldErrors['item_type']) ? 'is-invalid' : '' ?>" style="width: 100%;">
                            <?php $curItemType = $_POST['item_type'] ?? ($reorderOrder['item_type'] ?? (($preselectedDesign['category'] ?? '') === 'سهرة' ? 'فستان سهرة' : (($preselectedDesign['category'] ?? '') === 'زفاف' ? 'فستان زفاف' : (($preselectedDesign['category'] ?? '') === 'عبايات' ? 'عباية مناسبات' : '')))); ?>
                            <option value="">-- اختاري نوع القطعة --</option>
                            <option value="فستان سهرة" <?= $curItemType === 'فستان سهرة' ? 'selected' : '' ?>>فستان سهرة</option>
                            <option value="فستان زفاف" <?= $curItemType === 'فستان زفاف' ? 'selected' : '' ?>>فستان زفاف / خطوبة</option>
                            <option value="عباية مناسبات" <?= $curItemType === 'عباية مناسبات' ? 'selected' : '' ?>>عباية فاخرة / بشت</option>
                            <option value="جلابية خليجية" <?= $curItemType === 'جلابية خليجية' ? 'selected' : '' ?>>جلابية خليجية راقية</option>
                            <option value="قفطان مغربي" <?= $curItemType === 'قفطان مغربي' ? 'selected' : '' ?>>قفطان مغربي مطرز</option>
                            <option value="فستان ناعم" <?= $curItemType === 'فستان ناعم' ? 'selected' : '' ?>>فستان ناعم / يومي</option>
                            <option value="أخرى" <?= $curItemType === 'أخرى' ? 'selected' : '' ?>>قطعة مخصصة أخرى</option>
                        </select>
                        <?php if (isset($fieldErrors['item_type'])): ?>
                            <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['item_type']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                            تاريخ التسليم المستهدف / موعد المناسبة (اختياري)
                        </label>
                        <input type="date" name="delivery_date" value="<?= htmlspecialchars($_POST['delivery_date'] ?? '') ?>" min="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="form-control" style="width: 100%;">
                    </div>
                </div>

                <div>
                    <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                        وصف التفصيل والتعديلات المرغوبة <span style="color: #EF4444;">*</span>
                    </label>
                    <textarea name="design_description" rows="3" required placeholder="اذكري تفاصيل القصة، الأكمام، طول الفستان، نوع الياقة، وأي تفضيلات شخصية..." class="form-control <?= isset($fieldErrors['design_description']) ? 'is-invalid' : '' ?>" style="width: 100%; font-family: inherit;"><?= htmlspecialchars($_POST['design_description'] ?? ($reorderDetails['design_description'] ?? ($preselectedDesign['description'] ?? ''))) ?></textarea>
                    <?php if (isset($fieldErrors['design_description'])): ?>
                        <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['design_description']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Step 3: Fabric Source -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scroll" style="color: #059669;"></i>
                    <span>3. توفير القماش</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <?php $curFabricSource = $_POST['fabric_source'] ?? ($reorderOrder['fabric_source'] ?? (($selectedFabricId > 0) ? 'shop_purchase' : 'customer_provided')); ?>
                <div style="display: flex; gap: 1.5rem; margin-bottom: 1rem; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: #F8FAFC; padding: 0.6rem 1rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
                        <input type="radio" name="fabric_source" value="customer_provided" id="radioCustomerProvided" <?= ($curFabricSource !== 'shop_purchase') ? 'checked' : '' ?> onchange="toggleFabricSourceSection()">
                        <span><strong>أنا سأوفر القماش بنفسي</strong></span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; background: #F8FAFC; padding: 0.6rem 1rem; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 0.88rem;">
                        <input type="radio" name="fabric_source" value="shop_purchase" id="radioShopPurchase" <?= ($curFabricSource === 'shop_purchase') ? 'checked' : '' ?> onchange="toggleFabricSourceSection()">
                        <span><strong style="color: #059669;"><i class="fas fa-store"></i> شراء القماش من متاجر المنصة</strong></span>
                    </label>
                </div>

                <!-- Case A: Customer Provided Fabric -->
                <div id="customerProvidedSection" style="<?= ($curFabricSource === 'shop_purchase') ? 'display: none;' : '' ?>">
                    <div class="form-grid-2">
                        <div>
                            <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                                نوع القماش الذي ستوفرينه (مثال: حرير، كريب، شيفون، دانتيل)
                            </label>
                            <input type="text" name="fabric_type_required" value="<?= htmlspecialchars($_POST['fabric_type_required'] ?? ($reorderDetails['fabric_type_required'] ?? '')) ?>" placeholder="مثال: كريب إيطالي ملكي" class="form-control" style="width: 100%;">
                        </div>
                        <div>
                            <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                                الأمتار المقدرة لديكِ (بالمتر)
                            </label>
                            <input type="number" step="0.25" min="1" max="50" name="meters_required" id="metersInputCust" value="<?= htmlspecialchars((string)($_POST['meters_required'] ?? ($reorderDetails['meters_required'] ?? ''))) ?>" placeholder="مثال: 3.5" class="form-control" style="width: 100%;">
                        </div>
                    </div>
                </div>

                <!-- Case B: Purchase Fabric from Platform Shops -->
                <div id="shopPurchaseSection" style="<?= ($curFabricSource === 'shop_purchase') ? '' : 'display: none;' ?>">
                    <div class="form-grid-2" style="margin-bottom: 1rem;">
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                                <i class="fas fa-shop" style="color: #059669;"></i> اختاري متجر الأقمشة <span style="color: #EF4444;">*</span>
                            </label>
                            <select name="shop_id" id="fabricShopSelect" class="form-control" style="width: 100%;" onchange="filterFabricsByShop()">
                                <option value="">-- اختاري متجر الأقمشة من القائمة --</option>
                                <?php foreach ($fabricShopsList as $fs): ?>
                                    <option value="<?= $fs['id'] ?>" <?= $selectedShopId == $fs['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($fs['shop_name']) ?> (<?= htmlspecialchars($fs['city']) ?>) — <?= (int)$fs['fabric_count'] ?> خامات متوفرة
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($fieldErrors['fabric_id'])): ?>
                                <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['fabric_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                                <i class="fas fa-scroll" style="color: #059669;"></i> اختاري القماش المطلوب <span style="color: #EF4444;">*</span>
                            </label>
                            <select name="fabric_id" id="fabricSelect" class="form-control <?= isset($fieldErrors['fabric_id']) ? 'is-invalid' : '' ?>" style="width: 100%;" onchange="updateSelectedFabricPreview()">
                                <option value="" data-price="0" data-shop="" data-name="" data-type="" data-color="" data-image="">-- اختاري القماش المطلوب --</option>
                                <?php foreach ($allAvailableFabrics as $fab): 
                                    $fabImg = fabricImageUrl($fab['image_path']);
                                ?>
                                    <option value="<?= $fab['id'] ?>" 
                                            data-shop="<?= $fab['shop_id'] ?>" 
                                            data-name="<?= htmlspecialchars($fab['name']) ?>" 
                                            data-type="<?= htmlspecialchars($fab['fabric_type']) ?>" 
                                            data-color="<?= htmlspecialchars($fab['color']) ?>" 
                                            data-price="<?= (float)$fab['price_per_meter'] ?>" 
                                            data-image="<?= htmlspecialchars($fabImg) ?>"
                                            <?= $selectedFabricId == $fab['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($fab['name']) ?> — [<?= htmlspecialchars($fab['fabric_type']) ?> - لون <?= htmlspecialchars($fab['color']) ?>] (<?= formatPrice($fab['price_per_meter']) ?>/متر)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($fieldErrors['fabric_id'])): ?>
                                <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['fabric_id']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: start;">
                        <div>
                            <label style="font-size: 0.82rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                                عدد الأمتار المطلوبة للفستان
                            </label>
                            <input type="number" step="0.25" min="1" max="50" name="meters_required_shop" id="metersInputShop" value="3.5" placeholder="مثال: 3.5" class="form-control" style="width: 100%;" oninput="calculateFabricTotal()">
                        </div>

                        <!-- Fabric Preview Card -->
                        <div id="fabricPreviewCard" style="display: none; background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; padding: 0.75rem 1rem;">
                            <div style="display: flex; gap: 0.85rem; align-items: center;">
                                <div style="width: 54px; height: 54px; border-radius: 6px; overflow: hidden; background: #fff; border: 1px solid #86EFAC; flex-shrink: 0;">
                                    <img id="fabricPreviewImg" src="<?= asset('img/fashion.png') ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <strong id="fabricPreviewName" style="color: #166534; font-size: 0.88rem; display: block;"></strong>
                                    <div style="font-size: 0.78rem; color: #15803D;">
                                        <span id="fabricPreviewType"></span> | اللون: <span id="fabricPreviewColor"></span>
                                    </div>
                                    <div style="font-size: 0.85rem; font-weight: 800; color: #166534; margin-top: 0.2rem;">
                                        السعر التقديري: <span id="fabricCalculatedTotal">0.00</span> <?= appCurrency() ?>
                                        <small style="font-weight: normal; color: #15803D;">(<span id="fabricPreviewUnitPrice">0</span> <?= appCurrency() ?> × <span id="fabricPreviewMeters">3.5</span> م)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 4: Tailor Selection (Searchable Select) -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-scissors" style="color: var(--color-primary);"></i>
                    <span>4. اختيار الخياط / الخياط <span style="color: #EF4444;">*</span></span>
                </div>
            </div>
            <div class="detail-panel-body">
                <select name="tailor_id" id="tailorSelect" required class="form-control searchable-select <?= isset($fieldErrors['tailor_id']) ? 'is-invalid' : '' ?>" style="width: 100%;">
                    <option value="">-- اختاري الخياط الجديد من القائمة --</option>
                    <?php $curTailorId = (int)($_POST['tailor_id'] ?? $selectedTailorId); ?>
                    <?php foreach ($tailorsList as $t): 
                        $wasRejectedByThisTailor = ($rejectedByTailorId > 0 && (int)$t['id'] === $rejectedByTailorId);
                    ?>
                        <option value="<?= $t['id'] ?>" <?= $curTailorId == $t['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['shop_name']) ?> — <?= htmlspecialchars($t['city']) ?> (تخصص: <?= htmlspecialchars($t['specialization'] ?: 'فساتين نسائية') ?> - تقييم <?= number_format($t['rating_avg'] ?? 5, 1) ?> من 5)<?= $wasRejectedByThisTailor ? ' [اعتذر عن الطلب السابق]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($rejectedByTailorId > 0): ?>
                    <small style="display: block; margin-top: 0.4rem; color: #0369A1; font-weight: 600;">
                        <i class="fas fa-circle-info"></i> يُرجى اختيار خياط بديل غير الخياط الذي اعتذر عن الطلب السابق.
                    </small>
                <?php endif; ?>
                <?php if (isset($fieldErrors['tailor_id'])): ?>
                    <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['tailor_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Step 5: Measurements Selection (Searchable Select) -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-ruler-combined" style="color: #D97706;"></i>
                    <span>5. القياسات الشخصية</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div class="form-grid-2">
                    <div>
                        <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                            اختيار من ملفات القياسات المحفوظة
                        </label>
                        <select name="measurement_profile_id" class="form-control searchable-select" style="width: 100%;">
                            <option value="0">-- تفضيل أخذ القياسات بدقة خلال جلسة الزيارة بالخياط --</option>
                            <?php foreach ($savedMeasurements as $sm): ?>
                                <option value="<?= $sm['id'] ?>">ملف: <?= htmlspecialchars($sm['title']) ?> (مسجل بتاريخ <?= date('Y-m-d', strtotime($sm['created_at'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem; display: block;">
                            ملاحظات خاصة بالمقاس والراحة
                        </label>
                        <input type="text" name="special_instructions" value="<?= htmlspecialchars($_POST['special_instructions'] ?? ($reorderOrder['notes'] ?? ($reorderDetails['special_instructions'] ?? ''))) ?>" placeholder="مثال: يفضل وسع إضافي في منطقة الخصر..." class="form-control" style="width: 100%;">
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Left Column: Sticky Sidebar Summary & Guarantees (1fr) -->
    <div class="two-col-side">

        <!-- Live Order Summary Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-clipboard-check" style="color: var(--color-primary);"></i>
                    <span>ملخص طلب التفصيل</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12.5px; display: flex; flex-direction: column; gap: 0.75rem;">
                <div>
                    <div style="color: #64748B; font-size: 11px;">نوع القطعة:</div>
                    <div id="sideItemType" style="font-weight: 700; color: #1E293B; font-size: 13px;">فستان سهرة</div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">الخياط المسؤول:</div>
                    <div id="sideTailorName" style="font-weight: 700; color: #1E293B;">
                        <?= $preselectedDesign ? htmlspecialchars($preselectedDesign['tailor_name']) : 'اختاري الخياط' ?>
                    </div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">مصدر التصميم:</div>
                    <div style="font-weight: 700; color: #1E293B;">
                        <?= $preselectedDesign ? 'تصميم مختار من المنصة' : 'تصميم مرفق من العميلة' ?>
                    </div>
                </div>
                <div>
                    <div style="color: #64748B; font-size: 11px;">توفير القماش:</div>
                    <div id="sideFabricSource" style="font-weight: 700; color: #059669;">توفير شخصي من العميلة</div>
                </div>
                <hr style="border:none; border-top:1px solid #E2E8F0; margin: 0.25rem 0;">
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.6rem; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fas fa-paper-plane"></i>
                    <span>إرسال طلب التفصيل للخياط</span>
                </button>
                <a href="my-orders.php" class="btn btn-outline-secondary" style="width: 100%; text-align: center; font-size: 11.5px; padding: 0.35rem;">
                    إلغاء والعودة للطلبات
                </a>
            </div>
        </div>

        <!-- AROVA Guarantee Card -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>ضمانات ومراحل AROVA</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 12px; color: #475569; display: flex; flex-direction: column; gap: 0.65rem;">
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-check-circle" style="color: #10B981; margin-top: 2px;"></i>
                    <div><strong>الموافقة المبدئية:</strong> يراجع الخياط طلبكِ ويحدد إمكانية التنفيذ خلال 24 ساعة.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-calendar-check" style="color: #2563EB; margin-top: 2px;"></i>
                    <div><strong>حجز جلسة القياس:</strong> تحديد موعد للزيارة وتوثيق القياسات داخل الخياط.</div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <i class="fas fa-file-invoice-dollar" style="color: #D97706; margin-top: 2px;"></i>
                    <div><strong>اعتماد التكلفة والمدة:</strong> لا يبدأ التفصيل الفعلي إلا بعد موافقتكِ على التسعير.</div>
                </div>
            </div>
        </div>

    </div>

</div>
</form>

<script>
function toggleFabricSourceSection() {
    const isShop = document.getElementById('radioShopPurchase').checked;
    const custSec = document.getElementById('customerProvidedSection');
    const shopSec = document.getElementById('shopPurchaseSection');
    const side = document.getElementById('sideFabricSource');

    if (isShop) {
        custSec.style.display = 'none';
        shopSec.style.display = 'block';
        if (side) side.textContent = 'شراء من متاجر المنصة';
        filterFabricsByShop();
    } else {
        custSec.style.display = 'block';
        shopSec.style.display = 'none';
        if (side) side.textContent = 'توفير شخصي من العميلة';
    }
}

function filterFabricsByShop() {
    const shopSelect = document.getElementById('fabricShopSelect');
    const fabricSelect = document.getElementById('fabricSelect');
    if (!shopSelect || !fabricSelect) return;

    const selectedShopId = shopSelect.value;
    const options = fabricSelect.options;

    let hasMatch = false;
    for (let i = 1; i < options.length; i++) {
        const optShopId = options[i].getAttribute('data-shop');
        if (!selectedShopId || optShopId === selectedShopId) {
            options[i].style.display = '';
            if (!hasMatch && fabricSelect.value === options[i].value) {
                hasMatch = true;
            }
        } else {
            options[i].style.display = 'none';
            if (fabricSelect.value === options[i].value) {
                fabricSelect.value = '';
            }
        }
    }
    updateSelectedFabricPreview();
}

function updateSelectedFabricPreview() {
    const fabricSelect = document.getElementById('fabricSelect');
    const previewCard = document.getElementById('fabricPreviewCard');
    if (!fabricSelect || !previewCard) return;

    const opt = fabricSelect.options[fabricSelect.selectedIndex];
    if (opt && opt.value) {
        previewCard.style.display = 'block';
        document.getElementById('fabricPreviewName').textContent = opt.getAttribute('data-name') || '';
        document.getElementById('fabricPreviewType').textContent = opt.getAttribute('data-type') || '';
        document.getElementById('fabricPreviewColor').textContent = opt.getAttribute('data-color') || '';
        
        const price = parseFloat(opt.getAttribute('data-price') || 0);
        document.getElementById('fabricPreviewUnitPrice').textContent = price.toLocaleString('en-US', {minimumFractionDigits: 2});
        
        const img = opt.getAttribute('data-image');
        if (img) {
            document.getElementById('fabricPreviewImg').src = img;
        }

        calculateFabricTotal();
    } else {
        previewCard.style.display = 'none';
    }
}

function calculateFabricTotal() {
    const fabricSelect = document.getElementById('fabricSelect');
    const metersInput = document.getElementById('metersInputShop');
    if (!fabricSelect || !metersInput) return;

    const opt = fabricSelect.options[fabricSelect.selectedIndex];
    const price = parseFloat(opt ? (opt.getAttribute('data-price') || 0) : 0);
    const meters = parseFloat(metersInput.value || 0);
    const total = price * meters;

    const totalEl = document.getElementById('fabricCalculatedTotal');
    const metersEl = document.getElementById('fabricPreviewMeters');
    if (totalEl) totalEl.textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2});
    if (metersEl) metersEl.textContent = meters;
}

document.addEventListener('DOMContentLoaded', function() {
    const itemSelect = document.querySelector('select[name="item_type"]');
    const tailorSelect = document.querySelector('select[name="tailor_id"]');
    
    if (itemSelect) {
        itemSelect.addEventListener('change', function() {
            const side = document.getElementById('sideItemType');
            if (side) side.textContent = this.value || 'فستان سهرة';
        });
    }
    if (tailorSelect) {
        tailorSelect.addEventListener('change', function() {
            const side = document.getElementById('sideTailorName');
            const opt = this.options[this.selectedIndex];
            if (side) side.textContent = (opt && opt.value) ? opt.text.split('—')[0].trim() : 'اختاري الخياط';
        });
    }

    // Initialize fabric sections on load if fabric was preselected
    if (document.getElementById('radioShopPurchase') && document.getElementById('radioShopPurchase').checked) {
        toggleFabricSourceSection();
        updateSelectedFabricPreview();
    }
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
