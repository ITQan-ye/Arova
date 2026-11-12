<?php
/**
 * AROVA — Fabric Shop Portal: Store Profile
 * Strict implementation of AQ Admin Design System
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $shopName = trim($_POST['shop_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');

    if (empty($shopName)) {
        $errors[] = 'يرجى إدخال اسم متجر الأقمشة.';
    }
    if (empty($city)) {
        $errors[] = 'يرجى تحديد المدينة.';
    }

    if (empty($errors)) {
        // Handle Store Logo / Image Upload
        $shopImage = $shop['shop_image'] ?? null;
        if (isset($_FILES['shop_image']) && $_FILES['shop_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['shop_image'];
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts) && $file['size'] <= 5 * 1024 * 1024) {
                $dir = ROOT_PATH . '/uploads/shops/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $filename = 'shop_' . $shopId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
                    $shopImage = $filename;
                    $pubDir = ROOT_PATH . '/public/uploads/shops/';
                    if (!is_dir($pubDir)) @mkdir($pubDir, 0777, true);
                    @copy($dir . $filename, $pubDir . $filename);
                }
            }
        }

        // Update Fabric Shop details
        $updS = $db->prepare("
            UPDATE fabric_shops 
            SET shop_name = ?, city = ?, address = ?, contact_person = ?, shop_image = ?
            WHERE id = ?
        ");
        $updS->execute([$shopName, $city, $address, $contactPerson, $shopImage, $shopId]);

        // Update User contact details
        $updU = $db->prepare("UPDATE users SET full_name = ?, phone_number = ?, avatar = COALESCE(?, avatar), updated_at = NOW() WHERE id = ?");
        $updU->execute([$contactPerson, $phone, $shopImage, $userId]);

        $_SESSION['flash_success'] = 'تم تحديث بيانات ملف متجر الأقمشة وشعاره بنجاح!';
        header("Location: profile.php");
        exit;
    }
}

// Fetch refreshed shop & user info
$sStmt = $db->prepare("SELECT * FROM fabric_shops WHERE id = ?");
$sStmt->execute([$shopId]);
$shop = $sStmt->fetch(PDO::FETCH_ASSOC);

$uStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$userId]);
$userRow = $uStmt->fetch(PDO::FETCH_ASSOC);

// Metrics for side summary
$totalFabrics = (int)$db->query("SELECT COUNT(*) FROM fabrics WHERE shop_id = {$shopId}")->fetchColumn();
$totalSupplied = (int)$db->query("SELECT COUNT(*) FROM order_fabrics WHERE shop_id = {$shopId} AND status IN ('delivered', 'confirmed')")->fetchColumn();

$activeMenu = 'profile';
$pageTitle = 'الملف التعريفي لمتجر الأقمشة';
$pageSubtitle = 'إدارة الهوية التجارية، عنوان المتجر، وبيانات الاتصال المعروضة للخياطين والعملاء';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الملف التعريفي', 'url' => '']
];

$pageActions = '
    <button type="submit" form="shopProfileForm" class="btn-icon-only btn-success" title="حفظ بيانات المتجر"><i class="fas fa-save"></i></button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريد التراجع عن تعديل الملف التعريفي؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." title="تراجع"><i class="fas fa-arrow-rotate-left"></i></button>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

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

<div class="two-col-layout">
    
    <!-- Right Main Column: Profile Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-store" style="color: #059669;"></i>
                    <span>تعديل بيانات المتجر والاتصال</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <form method="POST" action="" id="shopProfileForm" enctype="multipart/form-data">
                    
                    <!-- Store Logo / Image Preview & Upload -->
                    <div style="display: flex; gap: 1.25rem; align-items: center; margin-bottom: 1.5rem; background: #F8FAFC; padding: 1rem; border-radius: 8px; border: 1px solid #E2E8F0;">
                        <div style="width: 90px; height: 90px; border-radius: 8px; overflow: hidden; background: #fff; border: 2px solid #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                            <img id="shopImgPreview" 
                                 src="<?= shopImageUrl($shop['shop_image'] ?: ($userRow['avatar'] ?? '')) ?>" 
                                 alt="<?= htmlspecialchars($shop['shop_name'] ?? '') ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='<?= asset('img/logo.png') ?>';">
                        </div>
                        <div style="flex: 1;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.88rem; color: #1E293B; margin-bottom: 0.25rem;">
                                شعار / صورة متجر الأقمشة
                            </label>
                            <p style="font-size: 0.78rem; color: #64748B; margin: 0 0 0.5rem 0;">
                                تظهر هذه الصورة في دليل متاجر الأقمشة عند تسوق العميلات واختيار الأقمشة للطلبات.
                            </p>
                            <input type="file" name="shop_image" id="shopImageInput" accept="image/png,image/jpeg,image/webp" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.6rem; max-width: 320px;" onchange="previewShopImage(this);">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                اسم المتجر التجاري <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="shop_name" class="form-control" value="<?= htmlspecialchars($shop['shop_name'] ?? '') ?>" required>
                        </div>

                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                المدينة <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($shop['city'] ?? 'صنعاء') ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                مسؤول التواصل / المدير المسؤول
                            </label>
                            <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($shop['contact_person'] ?? $userRow['full_name']) ?>" required>
                        </div>

                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                رقم الهاتف الجوال
                            </label>
                            <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($userRow['phone_number'] ?? '') ?>" dir="ltr" style="text-align: right;">
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                            البريد الإلكتروني للحساب (للدخول والمراسلات)
                        </label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($userRow['email'] ?? '') ?>" readonly style="background-color: #F8FAFC; color: #64748B;">
                        <small style="color: #64748B; font-size: 0.75rem;">لتغيير البريد الإلكتروني الرسمي، يرجى التواصل مع إدارة المنصة.</small>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                            العنوان التفصيلي وموقع المتجر
                        </label>
                        <textarea name="address" class="form-control" rows="3" placeholder="الشارع، الحي، المعالم البارزة لتسهيل وصول مندوبي التوريد"><?= htmlspecialchars($shop['address'] ?? '') ?></textarea>
                    </div>

                    <div style="display: flex; gap: 0.75rem; justify-content: flex-end; padding-top: 1rem; border-top: 1px solid var(--color-border);">
                        <button type="button" class="btn btn-secondary btn-discard" data-discard="true">
                            <i class="fas fa-arrow-rotate-left"></i> إلغاء التغييرات
                        </button>
                        <button type="submit" class="btn btn-success" style="background-color: #059669; border-color: #059669; color: #FFF;">
                            <i class="fas fa-save"></i> حفظ بيانات المتجر
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Left Side Column: Verification & Metrics -->
    <div class="two-col-side">
        <!-- Verification Card -->
        <div class="detail-panel" style="margin-bottom: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>حالة المتجر في المنصة</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem; text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background-color: #ECFDF5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin: 0 auto 0.75rem auto;">
                    <i class="fas fa-store"></i>
                </div>
                <h4 style="margin: 0 0 0.25rem 0; font-size: 1.1rem; color: #1E293B;"><?= htmlspecialchars($shop['shop_name'] ?? '') ?></h4>
                <div style="margin-bottom: 1rem;">
                    <?php if (!empty($shop['is_verified'])): ?>
                        <span style="color: #059669; font-weight: 700; font-size: 0.85rem;">
                            <i class="fas fa-circle-check"></i> متجر موثق ومفعل
                        </span>
                    <?php else: ?>
                        <span style="color: #D97706; font-weight: 700; font-size: 0.85rem;">
                            <i class="fas fa-clock"></i> بانتظار استكمال التوثيق
                        </span>
                    <?php endif; ?>
                </div>

                <div style="border-top: 1px solid var(--color-border); padding-top: 0.75rem; text-align: right; font-size: 0.85rem; color: #64748B; display: flex; flex-direction: column; gap: 0.5rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>تاريخ الانضمام:</span>
                        <strong style="color: #1E293B;"><?= date('Y/m/d', strtotime($shop['created_at'] ?? 'now')) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>معرف المتجر (ID):</span>
                        <strong style="color: #1E293B;">#<?= $shopId ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>التقييم العام:</span>
                        <strong style="color: #D97706;"><?= number_format((float)($shop['rating_avg'] ?? 0), 1) ?> / 5.0 (<?= (int)($shop['rating_count'] ?? 0) ?> تقييم)</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Overview -->
        <div class="detail-panel" style="margin-bottom: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-chart-line" style="color: #059669;"></i>
                    <span>نشاط المتجر</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <span style="color: #64748B; font-size: 0.85rem;">الأقمشة المعروضة:</span>
                    <strong style="color: #1E293B; font-size: 1rem;"><?= $totalFabrics ?> صنف</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <span style="color: #64748B; font-size: 0.85rem;">طلبات تم توريدها:</span>
                    <strong style="color: #059669; font-size: 1rem;"><?= $totalSupplied ?> طلب</strong>
                </div>
                <div style="border-top: 1px solid var(--color-border); padding-top: 0.75rem;">
                    <a href="change-password.php" class="btn btn-secondary" style="width: 100%; text-align: center; justify-content: center; font-size: 0.85rem;">
                        <i class="fas fa-key"></i> تغيير كلمة المرور
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function previewShopImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('shopImgPreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

