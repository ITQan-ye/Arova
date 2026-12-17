<?php
/**
 * AROVA — Tailor Portal: Document Visit Details & Measurements with Visual Anatomical Diagrams & Custom Fields
 * Use Case: UC-APP-03
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int)($_GET['order_id'] ?? 0);

// Fetch orders available for visit documentation
$ordersStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, o.status,
           u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    WHERE o.tailor_id = ? AND o.status IN ('accepted', 'awaiting_appointment', 'appointment_confirmed', 'visit_completed', 'awaiting_customer_approval', 'revision_requested', 'approved', 'in_progress')
    ORDER BY o.id DESC
");
$ordersStmt->execute([$tailorId]);
$availableOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$orderId && !empty($availableOrders)) {
    $orderId = (int)$availableOrders[0]['id'];
}

$selectedOrder = null;
$existingMeasurements = null;
$existingOrderDetails = null;
$activeOrderFabric = null;
$fabricShopCost = 0.0;
$savedMeasurementsList = [];
$customFieldsLoaded = [];

if ($orderId > 0) {
    $sel = $db->prepare("
        SELECT o.*, u_cust.full_name AS customer_name, u_cust.phone_number AS customer_phone, u_cust.email AS customer_email,
               d.title AS design_title, d.primary_image AS catalog_design_image
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN users u_cust ON c.user_id = u_cust.id
        LEFT JOIN designs d ON o.design_id = d.id
        WHERE o.id = ? AND o.tailor_id = ?
    ");
    $sel->execute([$orderId, $tailorId]);
    $selectedOrder = $sel->fetch(PDO::FETCH_ASSOC);

    if ($selectedOrder) {
        // Fetch order_measurements if exist
        $mStmt = $db->prepare("SELECT * FROM order_measurements WHERE order_id = ?");
        $mStmt->execute([$orderId]);
        $existingMeasurements = $mStmt->fetch(PDO::FETCH_ASSOC);

        // Fetch all customer's saved measurements for the import dropdown
        $sm = $db->prepare("SELECT * FROM measurements WHERE customer_id = ? ORDER BY id DESC");
        $sm->execute([$selectedOrder['customer_id']]);
        $savedMeasurementsList = $sm->fetchAll(PDO::FETCH_ASSOC);

        // Fallback to customer's global measurements if order_measurements is empty
        if (!$existingMeasurements && !empty($savedMeasurementsList)) {
            $existingMeasurements = $savedMeasurementsList[0];
        }

        if (!empty($existingMeasurements['custom_fields'])) {
            $customFieldsLoaded = json_decode($existingMeasurements['custom_fields'], true) ?: [];
        }

        // Fetch order_details
        $odStmt = $db->prepare("SELECT * FROM order_details WHERE order_id = ?");
        $odStmt->execute([$orderId]);
        $existingOrderDetails = $odStmt->fetch(PDO::FETCH_ASSOC);

        // Fetch active fabric from shop (if any) to compute total cost on customer
        $activeOrderFabric = getActiveOrderFabric($db, $orderId);
        if (
            $selectedOrder['fabric_source'] === 'shop_purchase'
            && $activeOrderFabric
            && !in_array($activeOrderFabric['status'], ['rejected_by_tailor', 'cancelled', 'replaced'], true)
        ) {
            $fabricShopCost = (float)($activeOrderFabric['total_price'] ?? 0);
        }
    }
}

// Handle Form Submission
$errors = [];
$fieldErrors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $selectedOrder) {
    $chest = (float)($_POST['chest'] ?? 0);
    $waist = (float)($_POST['waist'] ?? 0);
    $hips = (float)($_POST['hips'] ?? 0);
    $shoulderWidth = (float)($_POST['shoulder_width'] ?? 0);
    $sleeveLength = (float)($_POST['sleeve_length'] ?? 0);
    $dressLength = (float)($_POST['dress_length'] ?? 0);
    $measurementNotes = trim($_POST['measurement_notes'] ?? '');

    // Dynamic Custom Fields Parsing
    $customNames = $_POST['custom_meas_name'] ?? [];
    $customValues = $_POST['custom_meas_value'] ?? [];
    $customIcons = $_POST['custom_meas_icon'] ?? [];
    $customFields = [];
    if (is_array($customNames)) {
        for ($i = 0; $i < count($customNames); $i++) {
            $cName = trim($customNames[$i] ?? '');
            $cVal = (float)($customValues[$i] ?? 0);
            $cIcon = trim($customIcons[$i] ?? 'general');
            if (!empty($cName) && $cVal > 0) {
                $customFields[] = [
                    'name' => $cName,
                    'value' => $cVal,
                    'icon' => $cIcon
                ];
            }
        }
    }
    $customFieldsJson = !empty($customFields) ? json_encode($customFields, JSON_UNESCAPED_UNICODE) : null;

    $finalPrice = (float)($_POST['final_price'] ?? 0);
    $customerTotalPosted = isset($_POST['customer_total_cost']) && $_POST['customer_total_cost'] !== '' ? (float)$_POST['customer_total_cost'] : null;
    if ($customerTotalPosted !== null && $customerTotalPosted > 0 && $finalPrice <= 0 && $customerTotalPosted > $fabricShopCost) {
        $finalPrice = $customerTotalPosted - $fabricShopCost;
    }
    $fabricMeters = (float)($_POST['fabric_meters'] ?? 0);
    $deliveryDate = trim($_POST['delivery_date'] ?? '');
    $tailoringSpecs = trim($_POST['tailoring_specs'] ?? '');
    $specialInstructions = trim($_POST['special_instructions'] ?? '');
    $saveAsProfile = isset($_POST['save_as_profile']);

    if ($finalPrice <= 0) {
        $msg = 'يرجى تحديد أجرة الخياطة الصافية بشكل صحيح (أكبر من 0).';
        $errors[] = $msg;
        $fieldErrors['final_price'] = $msg;
    }
    if (empty($deliveryDate)) {
        $msg = 'يرجى تحديد تاريخ التسليم النهائي المتفق عليه.';
        $errors[] = $msg;
        $fieldErrors['delivery_date'] = $msg;
    }
    if ($fabricMeters <= 0) {
        $msg = 'يرجى تحديد كمية الأمتار المطلوبة لخياطة الموديل بدقة.';
        $errors[] = $msg;
        $fieldErrors['fabric_meters'] = $msg;
    }

    if (empty($errors)) {
        // 1. Save or Update order_measurements
        $checkM = $db->prepare("SELECT id FROM order_measurements WHERE order_id = ?");
        $checkM->execute([$orderId]);
        if ($checkM->fetchColumn()) {
            $updM = $db->prepare("
                UPDATE order_measurements 
                SET chest = ?, waist = ?, hips = ?, shoulder_width = ?, sleeve_length = ?, dress_length = ?, notes = ?, custom_fields = ?, agreed_at_visit = 1, updated_at = NOW()
                WHERE order_id = ?
            ");
            $updM->execute([$chest, $waist, $hips, $shoulderWidth, $sleeveLength, $dressLength, $measurementNotes, $customFieldsJson, $orderId]);
        } else {
            $insM = $db->prepare("
                INSERT INTO order_measurements (order_id, chest, waist, hips, shoulder_width, sleeve_length, dress_length, notes, custom_fields, agreed_at_visit, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
            ");
            $insM->execute([$orderId, $chest, $waist, $hips, $shoulderWidth, $sleeveLength, $dressLength, $measurementNotes, $customFieldsJson]);
        }

        // 2. Also update customer default measurements if selected
        if ($saveAsProfile) {
            $checkCM = $db->prepare("SELECT id FROM measurements WHERE customer_id = ?");
            $checkCM->execute([$selectedOrder['customer_id']]);
            if ($checkCM->fetchColumn()) {
                $updCM = $db->prepare("
                    UPDATE measurements 
                    SET chest = ?, waist = ?, hips = ?, shoulder_width = ?, sleeve_length = ?, dress_length = ?, notes = ?, custom_fields = ?, updated_at = NOW()
                    WHERE customer_id = ?
                ");
                $updCM->execute([$chest, $waist, $hips, $shoulderWidth, $sleeveLength, $dressLength, $measurementNotes, $customFieldsJson, $selectedOrder['customer_id']]);
            } else {
                $insCM = $db->prepare("
                    INSERT INTO measurements (customer_id, title, chest, waist, hips, shoulder_width, sleeve_length, dress_length, notes, custom_fields, created_at, updated_at)
                    VALUES (?, 'المقاس الموثق بالزيارة', ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $insCM->execute([$selectedOrder['customer_id'], $chest, $waist, $hips, $shoulderWidth, $sleeveLength, $dressLength, $measurementNotes, $customFieldsJson]);
            }
        }

        // 3. Save or Update order_details
        $checkD = $db->prepare("SELECT id FROM order_details WHERE order_id = ?");
        $checkD->execute([$orderId]);
        if ($checkD->fetchColumn()) {
            $updD = $db->prepare("
                UPDATE order_details 
                SET tailoring_specs = ?, meters_required = ?, special_instructions = ?, updated_by = ?, updated_at = NOW()
                WHERE order_id = ?
            ");
            $updD->execute([$tailoringSpecs, $fabricMeters, $specialInstructions, $userId, $orderId]);
        } else {
            $insD = $db->prepare("
                INSERT INTO order_details (order_id, tailoring_specs, meters_required, special_instructions, updated_by, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $insD->execute([$orderId, $tailoringSpecs, $fabricMeters, $specialInstructions, $userId]);
        }

        // 4. Update orders table to awaiting_customer_approval
        $updOrder = $db->prepare("
            UPDATE orders 
            SET tailoring_price = ?,
                delivery_date = ?,
                status = 'awaiting_customer_approval',
                updated_at = NOW()
            WHERE id = ? AND tailor_id = ?
        ");
        $updOrder->execute([$finalPrice, $deliveryDate, $orderId, $tailorId]);

        // 5. Mark linked appointment as completed if any
        $updApp = $db->prepare("UPDATE appointments SET status = 'completed' WHERE order_id = ? AND tailor_id = ? AND status IN ('pending', 'confirmed')");
        $updApp->execute([$orderId, $tailorId]);

        $totalCustomerDue = $finalPrice + $fabricShopCost;
        $curr = appCurrency();

        // 6. Log audit history
        $priceDesc = $fabricShopCost > 0
            ? "أجرة التفصيل: " . number_format($finalPrice, 2) . " {$curr} + قيمة القماش للمتجر: " . number_format($fabricShopCost, 2) . " {$curr} = إجمالي على العميلة: " . number_format($totalCustomerDue, 2) . " {$curr}"
            : "إجمالي التكلفة على العميلة: " . number_format($totalCustomerDue, 2) . " {$curr}";

        logOrderStatusChange(
            $db,
            $orderId,
            'awaiting_customer_approval',
            'none',
            'توثيق الزيارة والمقاسات التفصيلية وتحديد التكلفة النهائية',
            "تم توثيق مقاسات الزيارة ({$priceDesc})، والأمتار المطلوبة: {$fabricMeters} متر، وموعد التسليم: {$deliveryDate}. بانتظار اعتماد العميلة.",
            $userId
        );

        // 7. Dispatch notification to Customer
        notifyOrderParty(
            $db,
            $orderId,
            'customer',
            'تم توثيق مقاساتكِ وتحديد التكلفة النهائية',
            "قام الخياط بتوثيق مقاساتكِ الدقيقة وتحديد إجمالي التكلفة (" . number_format($totalCustomerDue, 2) . " {$curr}) وموعد التسليم المتوقع ({$deliveryDate}) للطلب رقم ({$selectedOrder['order_number']}). يُرجى الدخول لمراجعتها واعتماد الطلب للبدء.",
            "modules/customer/order-approval.php?id={$orderId}",
            'order'
        );

        $_SESSION['flash_success'] = 'تم توثيق الزيارة والمقاسات وتحديد التكلفة بنجاح! تم إرسال التفاصيل لحساب العميلة للاعتماد النهائي.';
        header("Location: order-details.php?id=" . $orderId);
        exit;
    }
}

$activeMenu = 'document-visit';
$pageTitle = 'توثيق الزيارة والمقاسات الدقيقة والسعر النهائي';
$pageSubtitle = 'تثبيت قياسات العميلة وتحديد تكلفة التفصيل وموعد التسليم لإرسالها للاعتماد';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المواعيد', 'url' => 'appointments.php'],
    ['title' => 'توثيق الزيارة والمقاسات', 'url' => '']
];

$pageActions = '
    <button type="submit" form="documentVisitForm" class="btn-icon-only btn-success" title="حفظ وتوثيق المقاسات"><i class="fas fa-save"></i></button>
    <a href="appointments.php" class="btn-icon-only btn-primary" title="جدول المواعيد وحجز زيارة جديدة"><i class="fas fa-calendar-plus"></i></a>
    <a href="orders.php" class="btn-icon-only btn-discard" data-discard="true" title="تراجع"><i class="fas fa-arrow-rotate-left"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<style>
/* Couture Atelier Measurement Diagram Card Styles */
.meas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1rem;
    margin-bottom: 1.25rem;
}

.meas-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 0.85rem;
    display: flex;
    flex-direction: column;
    position: relative;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.meas-card:focus-within,
.meas-card:hover {
    border-color: #CBD5E1;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}

.meas-card-top {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.65rem;
}

.meas-diagram-box {
    width: 48px;
    height: 48px;
    border-radius: 6px;
    background: #FFF1F2;
    border: 1px solid #FBCFE8;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.meas-diagram-svg {
    width: 36px;
    height: 36px;
}

.meas-card-info {
    flex: 1;
    min-width: 0;
}

.meas-card-title {
    font-size: 0.86rem;
    font-weight: 700;
    color: #1E293B;
    margin: 0 0 2px 0;
}

.meas-card-hint {
    font-size: 0.7rem;
    color: #64748B;
    line-height: 1.3;
}

.meas-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.meas-input-wrap .form-control {
    padding-left: 2.2rem;
    font-size: 0.95rem;
    font-weight: 700;
    color: #1E293B;
}

.meas-unit-tag {
    position: absolute;
    left: 0.65rem;
    font-size: 0.75rem;
    font-weight: 700;
    color: #94A3B8;
    pointer-events: none;
}

.btn-remove-custom {
    position: absolute;
    top: 6px;
    left: 6px;
    background: transparent;
    border: none;
    color: #94A3B8;
    cursor: pointer;
    font-size: 0.78rem;
    padding: 3px 6px;
    border-radius: 4px;
}

.btn-remove-custom:hover {
    color: #DC2626;
    background: #FEE2E2;
}

.quick-template-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.65rem;
    border-radius: 20px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    font-size: 0.76rem;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s;
    user-select: none;
}

.quick-template-chip:hover {
    background: #FDF2F8;
    border-color: #F472B6;
    color: #BE185D;
}
</style>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <i class="fas fa-circle-exclamation"></i>
        <div>
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (empty($availableOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-body" style="text-align: center; padding: 3rem 1.5rem; color: #94A3B8;">
            <i class="fas fa-ruler-combined" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
            <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد طلبات تتطلب توثيق مقاسات حالياً</h4>
            <p style="margin: 0 0 1rem 0; font-size: 0.85rem;">عند قبول طلبات جديدة أو تأكيد مواعيد زيارات، ستظهر هنا لتدوين المقاسات والسعر النهائي.</p>
            <a href="appointments.php" class="btn btn-primary btn-sm">
                <i class="fas fa-calendar-plus"></i> الانتقال لجدول المواعيد وحجز زيارة جديدة
            </a>
        </div>
    </div>
<?php else: ?>

    <div class="two-col-layout">
        
        <!-- Right Main Column: Form -->
        <div class="two-col-main">

            <!-- Order Selector Toolbar -->
            <div class="detail-panel" style="margin-bottom: 1.25rem; padding: 0.75rem 1rem;">
                <form method="GET" action="" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <label style="font-weight: 700; color: #1E293B; font-size: 0.85rem; white-space: nowrap;">
                        <i class="fas fa-list-check" style="color: var(--color-primary);"></i> اختيار الطلب المراد توثيقه:
                    </label>
                    <div style="flex: 1; min-width: 250px;">
                        <select name="order_id" onchange="this.form.submit();" class="form-control">
                            <?php foreach ($availableOrders as $ao): ?>
                                <option value="<?= $ao['id'] ?>" <?= $orderId == $ao['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ao['order_number']) ?> — <?= htmlspecialchars($ao['item_type']) ?> (<?= htmlspecialchars($ao['customer_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <a href="appointments.php" class="btn btn-outline-secondary btn-sm" title="حجز موعد جديد">
                        <i class="fas fa-plus"></i> موعد زيارة جديد
                    </a>
                </form>
            </div>

            <?php if ($selectedOrder): ?>
                
                <form method="POST" action="" id="documentVisitForm"> <?= getCsrfField() ?>
                    
                    <!-- Section 1: Standard Body Measurements with Visual Anatomical Diagrams -->
                    <div class="detail-panel" style="margin-bottom: 1.25rem;">
                        <div class="detail-panel-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                            <div class="detail-panel-title">
                                <i class="fas fa-ruler-combined" style="color: var(--color-primary);"></i>
                                <span>1. تسجيل المقاسات الميدانية مع الرسوم التوضيحية (بالسنتيمتر)</span>
                            </div>

                            <!-- Saved Measurements Dropdown for Customer -->
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <?php if (!empty($savedMeasurementsList)): ?>
                                    <div style="width: 240px;">
                                        <select id="savedMeasurementsSelect" class="form-control" style="font-size: 0.8rem;" onchange="loadSavedMeasurement(this)">
                                            <option value="">-- استيراد مقاس محفوظ للعميلة --</option>
                                            <?php foreach ($savedMeasurementsList as $smItem): ?>
                                                <option value="<?= htmlspecialchars(json_encode($smItem)) ?>">
                                                    <?= htmlspecialchars($smItem['title'] ?: 'مقاس مسجل') ?> (<?= date('Y-m-d', strtotime($smItem['updated_at'] ?: $smItem['created_at'])) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 0.76rem; color: #94A3B8;">(لا توجد مقاسات مسجلة مسبقاً)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="detail-panel-body" style="padding: 1.25rem;">
                            
                            <!-- Standard Fashion Anatomical Measurements Grid -->
                            <div class="meas-grid">
                                
                                <!-- 1. Chest / Bust (محيط الصدر) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M16 16 C18 36, 46 36, 48 16 C40 10, 24 10, 16 16 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="12" y1="26" x2="52" y2="26" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="32" cy="26" r="3" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">محيط الصدر</h5>
                                            <span class="meas-card-hint">أبرز نقطة حول الصدر أفقياً</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="20" max="250" name="chest" id="field_chest" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['chest'] ?? 0) ?: '') ?>" placeholder="مثلاً: 94">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                                <!-- 2. Waist (محيط الخصر) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M18 12 L22 32 L16 52 L48 52 L42 32 L46 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="16" y1="32" x2="48" y2="32" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="32" cy="32" r="3" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">محيط الخصر</h5>
                                            <span class="meas-card-hint">أضيق جزء من الجذع فوق السرة</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="20" max="250" name="waist" id="field_waist" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['waist'] ?? 0) ?: '') ?>" placeholder="مثلاً: 72">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                                <!-- 3. Hips (محيط الورك / الأرداف) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M22 12 L16 32 C14 48, 50 48, 48 32 L42 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="14" y1="34" x2="50" y2="34" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="32" cy="34" r="3" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">محيط الأرداف / الورك</h5>
                                            <span class="meas-card-hint">أعرض محيط حول منطقة الحوض</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="20" max="250" name="hips" id="field_hips" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['hips'] ?? 0) ?: '') ?>" placeholder="مثلاً: 102">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                                <!-- 4. Shoulder Width (عرض الكتفين) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M12 24 Q32 14 52 24 L48 40 Q32 28 16 40 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="12" y1="22" x2="52" y2="22" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="12" cy="22" r="2.5" fill="#9333EA"/>
                                                <circle cx="52" cy="22" r="2.5" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">عرض الكتفين</h5>
                                            <span class="meas-card-hint">من عظمة الكتف الأيمن إلى الأيسر</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="15" max="100" name="shoulder_width" id="field_shoulder_width" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['shoulder_width'] ?? 0) ?: '') ?>" placeholder="مثلاً: 39">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                                <!-- 5. Sleeve Length (طول الكم) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M20 12 L36 12 L48 48 L36 52 L20 12 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="28" y1="12" x2="42" y2="50" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="42" cy="50" r="3" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">طول الكم</h5>
                                            <span class="meas-card-hint">من رأس الكتف حتى المعصم</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="10" max="120" name="sleeve_length" id="field_sleeve_length" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['sleeve_length'] ?? 0) ?: '') ?>" placeholder="مثلاً: 60">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                                <!-- 6. Dress Length (طول الفستان الكلي) -->
                                <div class="meas-card">
                                    <div class="meas-card-top">
                                        <div class="meas-diagram-box">
                                            <svg viewBox="0 0 64 64" class="meas-diagram-svg">
                                                <path d="M24 10 L40 10 L48 54 L16 54 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
                                                <line x1="32" y1="10" x2="32" y2="54" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
                                                <circle cx="32" cy="54" r="3" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="meas-card-info">
                                            <h5 class="meas-card-title">طول الفستان الكلي</h5>
                                            <span class="meas-card-hint">من أعلى الكتف حتى حاشية الفستان</span>
                                        </div>
                                    </div>
                                    <div class="meas-input-wrap">
                                        <input type="number" step="0.5" min="40" max="250" name="dress_length" id="field_dress_length" class="form-control" 
                                               value="<?= htmlspecialchars((float)($existingMeasurements['dress_length'] ?? 0) ?: '') ?>" placeholder="مثلاً: 145">
                                        <span class="meas-unit-tag">سم</span>
                                    </div>
                                </div>

                            </div>

                            <!-- Dynamic Custom Measurements Section (مقاسات تفصيلية مخصصة إضافية) -->
                            <div style="border-top: 1px dashed #CBD5E1; padding-top: 1.25rem; margin-top: 0.5rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <h5 style="margin: 0; font-size: 0.9rem; font-weight: 700; color: #1E293B;">
                                            <i class="fas fa-plus-circle" style="color: var(--color-primary);"></i>
                                            قياسات تفصيلية مخصصة إضافية (اختياري)
                                        </h5>
                                        <span style="font-size: 0.74rem; color: #64748B;">يمكنكِ إضافة أي حقول إضافية مثل الرقبة، الذراع، المعصم، أو طول الصدر مع الرسوم التوضيحية الخاصة بها.</span>
                                    </div>
                                    
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addNewCustomField('', 0, 'neck')" style="font-size: 0.78rem;">
                                        <i class="fas fa-plus"></i> إضافة حقل قياس جديد
                                    </button>
                                </div>

                                <!-- Quick Templates Chips -->
                                <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: center;">
                                    <span style="font-size: 0.74rem; color: #64748B; font-weight: 600;">نماذج جاهزة سريعة:</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('محيط الرقبة', '', 'neck')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط الرقبة</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('محيط الذراع / العضد', '', 'arm')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط الذراع</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('محيط المعصم', '', 'wrist')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> محيط المعصم</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('طول الصدر الأمامي', '', 'bust')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> طول الصدر الأمامي</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('عرض الظهر', '', 'back')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> عرض الظهر</span>
                                    <span class="quick-template-chip" onclick="addNewCustomField('طول التنورة', '', 'skirt')"><i class="fas fa-circle-dot" style="color:#EC4899;"></i> طول التنورة</span>
                                </div>

                                <!-- Dynamic Container for Custom Fields -->
                                <div class="meas-grid" id="customMeasurementsContainer"></div>
                            </div>

                            <div style="margin-top: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.84rem; color: #1E293B;">ملاحظات تفصيلية حول بنية المقاس وقصة الفستان:</label>
                                <textarea name="measurement_notes" id="field_measurement_notes" class="form-control" rows="2" 
                                          placeholder="مثلاً: الخصر مشدود قليلاً مع زمّ خفيف عند الكتف، والكم ضيق من المعصم..."><?= htmlspecialchars($existingMeasurements['notes'] ?? '') ?></textarea>
                            </div>

                            <!-- Auto-save to customer profile checkbox -->
                            <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 6px; padding: 0.65rem 0.85rem; margin-top: 0.75rem;">
                                <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.82rem; color: #334155; cursor: pointer; margin: 0;">
                                    <input type="checkbox" name="save_as_profile" value="1" checked style="accent-color: var(--color-primary); width: 16px; height: 16px;">
                                    <span>حفظ / تحديث هذه المقاسات في السجل الدائم للعميلة للاستفادة منها مستقبلاً</span>
                                </label>
                            </div>

                        </div>
                    </div>

                    <!-- Section 2: Final Price, Fabric Meters & Delivery Date -->
                    <div class="detail-panel" style="margin-bottom: 1.25rem;">
                        <div class="detail-panel-header">
                            <div class="detail-panel-title">
                                <i class="fas fa-hand-holding-dollar" style="color: var(--color-primary);"></i>
                                <span>2. الاتفاق المالي النهائي والأمتار وموعد التسليم</span>
                            </div>
                        </div>
                        <div class="detail-panel-body" style="padding: 1.25rem;">
                            
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        أجرة الخياطة والتفصيل (<?= htmlspecialchars(appCurrency()) ?>) <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="number" step="0.01" min="1" name="final_price" id="tailoringFeeInput" class="form-control <?= isset($fieldErrors['final_price']) ? 'is-invalid' : '' ?>" 
                                           value="<?= htmlspecialchars((string)($_POST['final_price'] ?? ($selectedOrder['tailoring_price'] ?? ''))) ?>" required>
                                    <?php if (isset($fieldErrors['final_price'])): ?>
                                        <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['final_price']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">أتعاب الخياطة والتفصيل المستحقة لمشغلك.</div>
                                </div>

                                <?php if ($fabricShopCost > 0): ?>
                                    <div>
                                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                            تكلفة القماش من المتجر (<?= htmlspecialchars(appCurrency()) ?>)
                                        </label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars(number_format($fabricShopCost, 2)) ?>" readonly style="background: #F1F5F9; font-weight: 700; color: #059669;">
                                        <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">
                                            متجر: <?= htmlspecialchars($activeOrderFabric['shop_name'] ?? 'متجر أقمشة') ?> (تُضاف تلقائياً لإجمالي العميلة وتُسدد للمتجر).
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        إجمالي التكلفة على العميلة (<?= htmlspecialchars(appCurrency()) ?>)
                                    </label>
                                    <?php
                                    $initTailoring = (float)($_POST['final_price'] ?? ($selectedOrder['tailoring_price'] ?? 0));
                                    $initCustTotal = $initTailoring > 0 ? ($initTailoring + $fabricShopCost) : ($fabricShopCost > 0 ? $fabricShopCost : '');
                                    ?>
                                    <input type="number" step="0.01" min="<?= $fabricShopCost > 0 ? htmlspecialchars((string)($fabricShopCost + 1)) : '1' ?>" name="customer_total_cost" id="customerTotalInput" class="form-control"
                                           value="<?= htmlspecialchars((string)($_POST['customer_total_cost'] ?? $initCustTotal)) ?>"
                                           style="background: #FFFBEB; border-color: #F59E0B; font-weight: 800; color: #92400E;">
                                    <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">المبلغ الإجمالي المطلوب من العميلة (الخياطة + القماش).</div>
                                </div>

                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        كمية الأمتار المطلوبة للتصميم <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="number" step="0.1" min="0.5" max="30" name="fabric_meters" class="form-control <?= isset($fieldErrors['fabric_meters']) ? 'is-invalid' : '' ?>" 
                                           value="<?= htmlspecialchars((string)($_POST['fabric_meters'] ?? ($existingOrderDetails['meters_required'] ?? 3.5))) ?>" required>
                                    <?php if (isset($fieldErrors['fabric_meters'])): ?>
                                        <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['fabric_meters']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">لتوجيه العميلة لشراء أو إحضار القماش.</div>
                                </div>

                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                        تاريخ التسليم النهائي المؤكد <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="date" name="delivery_date" class="form-control <?= isset($fieldErrors['delivery_date']) ? 'is-invalid' : '' ?>" 
                                           min="<?= date('Y-m-d') ?>"
                                           value="<?= htmlspecialchars($_POST['delivery_date'] ?? ($selectedOrder['delivery_date'] ?: date('Y-m-d', strtotime('+10 days')))) ?>" required>
                                    <?php if (isset($fieldErrors['delivery_date'])): ?>
                                        <div class="field-error-text"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($fieldErrors['delivery_date']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.25rem;">الموعد الموثق بالاتفاق.</div>
                                </div>
                            </div>
                            <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const feeEl = document.getElementById('tailoringFeeInput');
                                const totalEl = document.getElementById('customerTotalInput');
                                const fabCost = <?= json_encode((float)$fabricShopCost) ?>;
                                if (feeEl && totalEl) {
                                    feeEl.addEventListener('input', function() {
                                        const fee = parseFloat(this.value) || 0;
                                        totalEl.value = fee > 0 ? (fee + fabCost).toFixed(2) : '';
                                    });
                                    totalEl.addEventListener('input', function() {
                                        const tot = parseFloat(this.value) || 0;
                                        const net = tot - fabCost;
                                        feeEl.value = net > 0 ? net.toFixed(2) : '';
                                    });
                                }
                            });
                            </script>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    المواصفات الفنية للخياطة والتطريز (Tailoring Specs):
                                </label>
                                <textarea name="tailoring_specs" class="form-control" rows="3" 
                                          placeholder="مثلاً: قصة الفستان كلوش واسع، بطانة داخلية كاملة، تطريز على الياقة والأكمام بخيوط الحرير..."><?= htmlspecialchars($existingOrderDetails['tailoring_specs'] ?? '') ?></textarea>
                            </div>

                            <div style="margin-bottom: 1.25rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                    تعليمات ومواعيد البروفات والتجربة:
                                </label>
                                <textarea name="special_instructions" class="form-control" rows="2" 
                                          placeholder="مثلاً: جلسة بروفة أولى بعد 5 أيام من بدء الخياطة..."><?= htmlspecialchars($existingOrderDetails['special_instructions'] ?? '') ?></textarea>
                            </div>

                            <div style="display: flex; gap: 0.75rem; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 1rem;">
                                <button type="submit" class="btn btn-primary" style="font-size: 0.9rem; padding: 0.65rem 1.75rem; font-weight: 800;">
                                    حفظ التفاصيل وإرسالها للاعتماد النهائي
                                </button>
                                <a href="order-details.php?id=<?= $selectedOrder['id'] ?>" class="btn btn-outline-secondary btn-sm">إلغاء</a>
                            </div>

                        </div>
                    </div>

                </form>

            <?php endif; ?>

        </div>

        <!-- Left Column: Snapshot Sidebar -->
        <div class="two-col-side">
            <?php if ($selectedOrder): ?>
                
                <div class="detail-panel" style="position: sticky; top: 1rem;">
                    <div class="detail-panel-header">
                        <div class="detail-panel-title">
                            <i class="fas fa-file-invoice" style="color: var(--color-primary);"></i>
                            <span>ملخص الطلب</span>
                        </div>
                    </div>
                    <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.55rem; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">رقم الطلب:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['order_number']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">العميلة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['customer_name']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">الهاتف:</span>
                                <strong><bdi><?= htmlspecialchars($selectedOrder['customer_phone']) ?></bdi></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">نوع القطعة:</span>
                                <strong style="color: #1E293B;"><?= htmlspecialchars($selectedOrder['item_type']) ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748B;">الحالة الراهنة:</span>
                                <?= renderTailorOrderStatusBadge($selectedOrder['status']) ?>
                            </div>
                        </div>

                        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.65rem 0.85rem; font-size: 0.78rem; color: #475569; line-height: 1.5;">
                            بمجرد حفظ هذا النموذج، ستتحول حالة الطلب إلى <strong>بانتظار اعتماد العميلة</strong>، وستصلها إشعار فوري لمراجعة المقاسات والسعر وتأكيد الاعتماد.
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

<script>
// SVG Diagrams for Custom Fields
const SVG_DIAGRAMS = {
    neck: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M22 10 Q32 15 42 10 L44 28 Q32 32 20 28 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="18" y1="28" x2="46" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    arm: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <rect x="22" y="10" width="20" height="44" rx="8" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="18" y1="28" x2="46" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    wrist: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <rect x="24" y="14" width="16" height="36" rx="5" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="20" y1="38" x2="44" y2="38" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="38" r="3" fill="#9333EA"/>
    </svg>`,
    bust: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M16 16 C18 36, 46 36, 48 16 C40 10, 24 10, 16 16 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="32" y1="12" x2="32" y2="38" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="38" r="3" fill="#9333EA"/>
    </svg>`,
    back: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M14 18 L50 18 L44 46 L20 46 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="14" y1="28" x2="50" y2="28" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="28" r="3" fill="#9333EA"/>
    </svg>`,
    skirt: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <path d="M24 14 L40 14 L50 52 L14 52 Z" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="32" y1="14" x2="32" y2="52" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="52" r="3" fill="#9333EA"/>
    </svg>`,
    general: `<svg viewBox="0 0 64 64" class="meas-diagram-svg">
        <circle cx="32" cy="32" r="22" fill="#FCE7F3" stroke="#DB2777" stroke-width="2"/>
        <line x1="14" y1="32" x2="50" y2="32" stroke="#9333EA" stroke-width="2.5" stroke-dasharray="3,2"/>
        <circle cx="32" cy="32" r="3" fill="#9333EA"/>
    </svg>`
};

function getDiagramForName(name) {
    if (/رقب/i.test(name)) return 'neck';
    if (/ذراع|عضد/i.test(name)) return 'arm';
    if (/معصم/i.test(name)) return 'wrist';
    if (/صدر/i.test(name)) return 'bust';
    if (/ظهر/i.test(name)) return 'back';
    if (/تنور/i.test(name)) return 'skirt';
    return 'general';
}

function addNewCustomField(name = '', value = '', iconType = 'neck') {
    const container = document.getElementById('customMeasurementsContainer');
    if (!container) return;

    if (!iconType || iconType === 'general') {
        iconType = getDiagramForName(name);
    }

    const card = document.createElement('div');
    card.className = 'meas-card';
    card.style.animation = 'fadeIn 0.2s ease-in-out';

    const svgHtml = SVG_DIAGRAMS[iconType] || SVG_DIAGRAMS.general;

    card.innerHTML = `
        <button type="button" class="btn-remove-custom" onclick="this.closest('.meas-card').remove();" title="حذف هذا القياس">
            <i class="fas fa-trash-can"></i>
        </button>
        <div class="meas-card-top">
            <div class="meas-diagram-box">
                ${svgHtml}
            </div>
            <div class="meas-card-info">
                <input type="text" name="custom_meas_name[]" class="form-control" 
                       value="${name.replace(/"/g, '&quot;')}" 
                       placeholder="اسم القياس (مثال: محيط الرقبة)" 
                       style="font-size: 0.84rem; font-weight: 700; padding: 0.3rem 0.5rem; margin-bottom: 2px;" required>
                <input type="hidden" name="custom_meas_icon[]" value="${iconType}">
                <span class="meas-card-hint">قياس مخصص بالسنتيمتر</span>
            </div>
        </div>
        <div class="meas-input-wrap">
            <input type="number" step="0.5" min="1" max="250" name="custom_meas_value[]" class="form-control" 
                   value="${value}" placeholder="مثلاً: 38" required>
            <span class="meas-unit-tag">سم</span>
        </div>
    `;

    container.appendChild(card);
    const input = card.querySelector('input[type="number"]');
    if (input) input.focus();
}

// Initial populate of loaded custom fields if any
<?php if (!empty($customFieldsLoaded)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const preloaded = <?= json_encode($customFieldsLoaded) ?>;
        preloaded.forEach(item => {
            addNewCustomField(item.name || '', item.value || '', item.icon || 'general');
        });
    });
<?php endif; ?>

function loadSavedMeasurement(select) {
    if (!select.value) return;
    try {
        const data = JSON.parse(select.value);
        if (data.chest) document.getElementById('field_chest').value = data.chest;
        if (data.waist) document.getElementById('field_waist').value = data.waist;
        if (data.hips) document.getElementById('field_hips').value = data.hips;
        if (data.shoulder_width) document.getElementById('field_shoulder_width').value = data.shoulder_width;
        if (data.sleeve_length) document.getElementById('field_sleeve_length').value = data.sleeve_length;
        if (data.dress_length) document.getElementById('field_dress_length').value = data.dress_length;
        if (data.notes) document.getElementById('field_measurement_notes').value = data.notes;

        // Load custom fields if present
        const customContainer = document.getElementById('customMeasurementsContainer');
        if (customContainer && data.custom_fields) {
            customContainer.innerHTML = '';
            let parsed = [];
            if (typeof data.custom_fields === 'string') {
                try { parsed = JSON.parse(data.custom_fields); } catch(e){}
            } else if (Array.isArray(data.custom_fields)) {
                parsed = data.custom_fields;
            }
            parsed.forEach(c => {
                addNewCustomField(c.name || '', c.value || '', c.icon || 'general');
            });
        }

        if (typeof showAROVAAlert === 'function') {
            showAROVAAlert('تم استيراد كافة المقاسات والرسوم الموثقة بنجاح!', 'success');
        } else {
            alert('تم استيراد المقاسات المحفوظة بنجاح!');
        }
    } catch(e) {
        console.error(e);
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
