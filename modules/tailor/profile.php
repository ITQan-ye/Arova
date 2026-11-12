<?php
/**
 * AROVA — Tailor Portal: Atelier Profile & Settings
 * Use Case: UC-AUTH-06
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $shopName = trim($_POST['shop_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $yearsExperience = (int)($_POST['years_of_experience'] ?? 0);
    $bio = trim($_POST['bio'] ?? '');
    $contactName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');

    if (empty($shopName)) {
        $errors[] = 'يرجى إدخال اسم خياط الخياطة.';
    }
    if (empty($city)) {
        $errors[] = 'يرجى تحديد المدينة.';
    }

    if (empty($errors)) {
        // Handle Profile / Atelier Image Upload
        $shopImage = $tailor['shop_image'] ?? null;
        if (isset($_FILES['shop_image']) && $_FILES['shop_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['shop_image'];
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts) && $file['size'] <= 5 * 1024 * 1024) {
                $dir = ROOT_PATH . '/uploads/tailors/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $filename = 'tailor_' . $tailorId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
                    $shopImage = $filename;
                    // Also mirror to public/uploads
                    $pubDir = ROOT_PATH . '/public/uploads/tailors/';
                    if (!is_dir($pubDir)) @mkdir($pubDir, 0777, true);
                    @copy($dir . $filename, $pubDir . $filename);
                }
            }
        }

        // Update Tailor Table
        $updT = $db->prepare("
            UPDATE tailors 
            SET shop_name = ?, city = ?, address = ?, specialization = ?, years_of_experience = ?, bio = ?, shop_image = ?
            WHERE id = ?
        ");
        $updT->execute([$shopName, $city, $address, $specialization, $yearsExperience, $bio, $shopImage, $tailorId]);

        // Update Users Table
        $updU = $db->prepare("UPDATE users SET full_name = ?, phone_number = ?, avatar = COALESCE(?, avatar), updated_at = NOW() WHERE id = ?");
        $updU->execute([$contactName, $phone, $shopImage, $userId]);

        $_SESSION['flash_success'] = 'تم تحديث الملف المهني للخياط بنجاح!';
        header("Location: profile.php");
        exit;
    }
}

// Fetch refreshed tailor & user info
$tailor = getCurrentTailor($db, $userId);
$uStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$userId]);
$userRow = $uStmt->fetch(PDO::FETCH_ASSOC);

$activeMenu = 'profile';
$pageTitle = 'الملف المهني لخياط الخياطة';
$pageSubtitle = 'إدارة الهوية المهنية، التخصص، سنوات الخبرة، ومعلومات التواصل المعروضة للعميلات';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'الملف المهني', 'url' => '']
];

$pageActions = '
    <button type="submit" form="tailorProfileForm" class="btn-icon-only btn-success" title="حفظ تعديلات الملف"><i class="fas fa-save"></i></button>
    <button type="button" class="btn-icon-only btn-discard" data-discard="true" data-message="هل تريدين التراجع عن تعديل الملف المهني؟ سيتم إلغاء التغييرات والعودة للقيم المحفوظة." title="تراجع"><i class="fas fa-arrow-rotate-left"></i></button>
    <a href="' . htmlspecialchars(getBaseUrl('tailor-profile.php?id=' . $tailorId)) . '" class="btn-icon-only" title="معاينة الملف العام" target="_blank"><i class="fas fa-arrow-up-right-from-square"></i></a>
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
                    <i class="fas fa-store" style="color: var(--color-primary);"></i>
                    <span>تعديل بيانات الخياط والتخصص</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <form method="POST" action="" id="tailorProfileForm" enctype="multipart/form-data">
                    
                    <!-- Avatar / Atelier Image Preview & Upload -->
                    <div style="display: flex; gap: 1.25rem; align-items: center; margin-bottom: 1.5rem; background: #F8FAFC; padding: 1rem; border-radius: 8px; border: 1px solid #E2E8F0;">
                        <div style="width: 90px; height: 90px; border-radius: 50%; overflow: hidden; background: #fff; border: 2px solid var(--color-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                            <img id="tailorImgPreview" 
                                 src="<?= tailorImageUrl($tailor['shop_image'] ?: ($userRow['avatar'] ?? '')) ?>" 
                                 alt="<?= htmlspecialchars($tailor['shop_name']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='<?= asset('img/fashion2.png') ?>';">
                        </div>
                        <div style="flex: 1;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.88rem; color: #1E293B; margin-bottom: 0.25rem;">
                                صورة الخياط / شعار المشغل
                            </label>
                            <p style="font-size: 0.78rem; color: #64748B; margin: 0 0 0.5rem 0;">
                                تظهر هذه الصورة في بطاقة الخياط عند تصفح العميلات للمشاغل وطلب التفصيل.
                            </p>
                            <input type="file" name="shop_image" id="shopImageInput" accept="image/png,image/jpeg,image/webp" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.6rem; max-width: 320px;" onchange="previewImage(this, 'tailorImgPreview');">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                اسم الخياط التجاري <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="shop_name" class="form-control" value="<?= htmlspecialchars($tailor['shop_name']) ?>" required>
                        </div>

                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                المدينة <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($tailor['city']) ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                التخصص الرئيسي
                            </label>
                            <input type="text" name="specialization" class="form-control" 
                                   value="<?= htmlspecialchars($tailor['specialization'] ?? 'فساتين سهرة وأعراس وكوتور راقي') ?>" 
                                   placeholder="مثلاً: فساتين سهرة وزفاف، كوتور، عبايات مطرزة">
                        </div>

                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                سنوات الخبرة
                            </label>
                            <input type="number" min="0" max="60" name="years_of_experience" class="form-control" 
                                   value="<?= htmlspecialchars((int)$tailor['years_of_experience']) ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                اسم المسؤول / الخياط المشرف
                            </label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($userRow['full_name']) ?>" required>
                        </div>

                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                                رقم الجوال للتواصل واستقبال الطلبات
                            </label>
                            <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($userRow['phone_number']) ?>" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                            العنوان والموقع الدقيق للخياط:
                        </label>
                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($tailor['address']) ?>" placeholder="الشارع، المبنى، الدور، المعلم القريب...">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #1E293B;">
                            نبذة عن الخياط وخبراته وإمكانياته الفنية (تظهر بالملف العام):
                        </label>
                        <textarea name="bio" class="form-control" rows="4" placeholder="اكتبي نبذة تعريفية عن مسيرة الخياط وتميزه في خياطة وتطريز أحدث صيحات الموضة النسائية..."><?= htmlspecialchars($tailor['bio']) ?></textarea>
                    </div>

                    <div style="display: flex; gap: 0.75rem; align-items: center;">
                        <button type="submit" class="btn btn-primary" style="font-size: 0.88rem; padding: 0.65rem 1.75rem; font-weight: 700;">
                            <i class="fas fa-save"></i> حفظ التحديثات
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Left Column: Verification & Trust Sidebar -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>حالة التوثيق والاعتماد</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1rem; font-size: 0.85rem;">
                <div style="text-align: center; margin-bottom: 1rem; padding-bottom: 0.85rem; border-bottom: 1px solid #F1F5F9;">
                    <div class="tailor-avatar-circle" style="width: 65px; height: 65px; font-size: 1.6rem; margin: 0 auto 0.5rem; background: #F8FAFC; color: var(--color-primary); border: 2px solid #E2E8F0; font-weight: 800; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                        <?= mb_substr($tailor['shop_name'], 0, 1, 'UTF-8') ?>
                    </div>
                    <strong style="color: #1E293B; font-size: 1rem; display: block;"><?= htmlspecialchars($tailor['shop_name']) ?></strong>
                    <span class="badge badge-success" style="font-size: 0.75rem; margin-top: 0.35rem;">
                        <i class="fas fa-circle-check"></i> خياط
                    </span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">التقييم العام:</span>
                        <strong>
                            <?= number_format($tailor['rating_avg'], 1) ?> 
                            <i class="fas fa-star" style="color: #F59E0B; font-size: 0.75rem;"></i>
                            (<?= (int)$tailor['rating_count'] ?> تقييم)
                        </strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">الرقم التسلسلي:</span>
                        <strong><?= htmlspecialchars($userRow['username']) ?></strong>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.45rem; border-top: 1px solid #F1F5F9; padding-top: 0.85rem;">
                    <a href="<?= htmlspecialchars(getBaseUrl('tailor-profile.php?id=' . $tailorId)) ?>" class="btn btn-outline-secondary btn-sm" style="font-size: 0.82rem; text-align: center;" target="_blank">
                        <i class="fas fa-external-link-alt"></i> فتح الملف المهني العام
                    </a>
                    <a href="change-password.php" class="btn btn-outline-secondary btn-sm" style="font-size: 0.82rem; text-align: center;">
                        <i class="fas fa-key"></i> تغيير كلمة المرور
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function previewImage(input, targetId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById(targetId).src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
