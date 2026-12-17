<?php
/**
 * AROVA — Master Admin: Edit User & Role Profile
 * Two-column form to update user details, contact info, and role specifics.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    $_SESSION['flash_error'] = 'رقم المستخدم غير صالح.';
    header("Location: users.php");
    exit;
}

// Fetch user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['flash_error'] = 'المستخدم غير موجود.';
    header("Location: users.php");
    exit;
}

// Fetch Role Profile
$roleProfile = null;
if ($user['role'] === 'tailor') {
    $rStmt = $db->prepare("SELECT * FROM tailors WHERE user_id = ?");
    $rStmt->execute([$userId]);
    $roleProfile = $rStmt->fetch(PDO::FETCH_ASSOC);
} elseif ($user['role'] === 'fabric_shop') {
    $rStmt = $db->prepare("SELECT * FROM fabric_shops WHERE user_id = ?");
    $rStmt->execute([$userId]);
    $roleProfile = $rStmt->fetch(PDO::FETCH_ASSOC);
} elseif ($user['role'] === 'employee') {
    $rStmt = $db->prepare("SELECT * FROM employees WHERE user_id = ?");
    $rStmt->execute([$userId]);
    $roleProfile = $rStmt->fetch(PDO::FETCH_ASSOC);
}

$errors = [];

// Handle Form Submission (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = trim($_POST['status'] ?? 'active');

    if (mb_strlen($fullName) < 3) {
        $errors[] = 'يرجى إدخال اسم صحيح يتكون من 3 أحرف على الأقل.';
    }
    if (empty($phone) || strlen($phone) < 8) {
        $errors[] = 'يرجى إدخال رقم جوال صحيح.';
    }

    // Phone uniqueness check
    if (empty($errors)) {
        $chkP = $db->prepare("SELECT id FROM users WHERE phone_number = ? AND id != ? LIMIT 1");
        $chkP->execute([$phone, $userId]);
        if ($chkP->fetch()) {
            $errors[] = 'رقم الجوال مسجل لحساب آخر.';
        }
    }

    // Email uniqueness check
    if (empty($errors) && !empty($email)) {
        $chkE = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $chkE->execute([$email, $userId]);
        if ($chkE->fetch()) {
            $errors[] = 'البريد الإلكتروني مسجل لحساب آخر.';
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Update users table
            $updU = $db->prepare("
                UPDATE users 
                SET full_name = ?, phone_number = ?, email = ?, status = ?
                WHERE id = ?
            ");
            $updU->execute([$fullName, $phone, $email ?: null, $status, $userId]);

            // Update role-specific table if applicable
            if ($user['role'] === 'tailor') {
                $shopName = trim($_POST['shop_name'] ?? '');
                $city = trim($_POST['city'] ?? 'صنعاء');
                $address = trim($_POST['address'] ?? '');
                $spec = trim($_POST['specialization'] ?? '');
                $exp = (int)($_POST['years_of_experience'] ?? 0);
                $bio = trim($_POST['bio'] ?? '');
                $isVerified = isset($_POST['is_verified']) ? 1 : 0;

                if ($roleProfile) {
                    $updT = $db->prepare("
                        UPDATE tailors 
                        SET shop_name = ?, city = ?, address = ?, specialization = ?, years_of_experience = ?, bio = ?, is_verified = ?
                        WHERE user_id = ?
                    ");
                    $updT->execute([$shopName, $city, $address, $spec, $exp, $bio, $isVerified, $userId]);
                } else {
                    $insT = $db->prepare("
                        INSERT INTO tailors (user_id, shop_name, city, address, specialization, years_of_experience, bio, is_verified, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $insT->execute([$userId, $shopName, $city, $address, $spec, $exp, $bio, $isVerified]);
                }
            } elseif ($user['role'] === 'fabric_shop') {
                $shopName = trim($_POST['shop_name'] ?? '');
                $city = trim($_POST['city'] ?? 'صنعاء');
                $address = trim($_POST['address'] ?? '');
                $contact = trim($_POST['contact_person'] ?? '');
                $isVerified = isset($_POST['is_verified']) ? 1 : 0;

                if ($roleProfile) {
                    $updS = $db->prepare("
                        UPDATE fabric_shops 
                        SET shop_name = ?, city = ?, address = ?, contact_person = ?, is_verified = ?
                        WHERE user_id = ?
                    ");
                    $updS->execute([$shopName, $city, $address, $contact, $isVerified, $userId]);
                } else {
                    $insS = $db->prepare("
                        INSERT INTO fabric_shops (user_id, shop_name, city, address, contact_person, is_verified, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $insS->execute([$userId, $shopName, $city, $address, $contact, $isVerified]);
                }
            } elseif ($user['role'] === 'employee') {
                $jobTitle = trim($_POST['job_title'] ?? '');
                $dept = trim($_POST['department'] ?? '');

                if ($roleProfile) {
                    $updE = $db->prepare("UPDATE employees SET job_title = ?, department = ? WHERE user_id = ?");
                    $updE->execute([$jobTitle, $dept, $userId]);
                } else {
                    $insE = $db->prepare("INSERT INTO employees (user_id, job_title, department, created_at) VALUES (?, ?, ?, NOW())");
                    $insE->execute([$userId, $jobTitle, $dept]);
                }
            }

            logAdminActivity($db, $adminId, 'edit_user', "تحديث بيانات المستخدم {$fullName} ({$user['username']})");
            $db->commit();

            $_SESSION['flash_success'] = 'تم تحديث بيانات المستخدم والملف بنجاح.';
            header("Location: user-details.php?id=" . $userId);
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[AROVA Edit User Error] " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء حفظ التعديلات: ' . $e->getMessage();
        }
    }
}

$activeMenu = 'users';
$pageTitle = 'تعديل بيانات المستخدم: ' . htmlspecialchars($user['full_name']);
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'المستخدمون', 'url' => 'users.php'],
    ['title' => $user['full_name'], 'url' => 'user-details.php?id=' . $userId],
    ['title' => 'تعديل البيانات', 'url' => '']
];

$pageActions = '
    <button type="submit" form="editUserForm" class="btn-icon-only btn-success" style="background-color: #059669; color: #FFFFFF;" title="حفظ التعديلات"><i class="fas fa-save"></i></button>
    <a href="user-details.php?id=' . $userId . '" class="btn-icon-only btn-discard" data-discard="true" title="تراجع وإلغاء"><i class="fas fa-arrow-rotate-left"></i></a>
    <a href="user-details.php?id=' . $userId . '" class="btn-icon-only" title="معاينة الملف"><i class="fas fa-eye"></i></a>
    <a href="users.php" class="btn-icon-only" title="عودة للقائمة"><i class="fas fa-users"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.85rem 1rem; border-radius:6px; margin-bottom:1.25rem;">
        <ul style="margin: 0; padding-right: 1.25rem; font-size: 0.82rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Main Column: Edit Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-user-pen" style="color: #6B21A8;"></i>
                    <span>تعديل بيانات الحساب</span>
                </h3>
            </div>
            
            <div class="detail-panel-body">
                <form method="POST" action="" id="editUserForm"> <?= getCsrfField() ?>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label">الرقم التسلسلي (ثابت)</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="background: #F1F5F9; font-family: monospace; font-weight: 700;">
                        </div>

                        <div>
                            <label class="form-label">الاسم الكامل <span style="color: #DC2626;">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? $user['full_name']) ?>" required>
                        </div>

                        <div>
                            <label class="form-label">رقم الجوال <span style="color: #DC2626;">*</span></label>
                            <input type="tel" name="phone_number" class="form-control" value="<?= htmlspecialchars($_POST['phone_number'] ?? $user['phone_number']) ?>" dir="ltr" style="text-align: right;" required>
                        </div>

                        <div>
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? ($user['email'] ?? '')) ?>" dir="ltr" style="text-align: right;">
                        </div>

                        <div>
                            <label class="form-label">حالة الحساب</label>
                            <select name="status" class="form-control">
                                <option value="active" <?= ($user['status'] === 'active') ? 'selected' : '' ?>>مفعل</option>
                                <option value="suspended" <?= ($user['status'] === 'suspended') ? 'selected' : '' ?>>غير مفعل</option>
                                <option value="pending" <?= ($user['status'] === 'pending') ? 'selected' : '' ?>>قيد المراجعة</option>
                            </select>
                        </div>
                    </div>

                    <!-- Role-Specific Profile Section -->
                    <?php if ($user['role'] === 'tailor'): ?>
                        <div style="border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1.25rem;">
                            <div style="font-weight: 700; color: #6B21A8; margin-bottom: 0.75rem; font-size: 0.88rem;">
                                <i class="fas fa-scissors"></i> بيانات الخياط والخياطة
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label">اسم الخياط</label>
                                    <input type="text" name="shop_name" class="form-control" value="<?= htmlspecialchars($_POST['shop_name'] ?? ($roleProfile['shop_name'] ?? '')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">المدينة</label>
                                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city'] ?? ($roleProfile['city'] ?? 'صنعاء')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">التخصص</label>
                                    <input type="text" name="specialization" class="form-control" value="<?= htmlspecialchars($_POST['specialization'] ?? ($roleProfile['specialization'] ?? '')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">سنوات الخبرة</label>
                                    <input type="number" min="0" max="60" name="years_of_experience" class="form-control" value="<?= htmlspecialchars((string)($_POST['years_of_experience'] ?? ($roleProfile['years_of_experience'] ?? '5'))) ?>">
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label">العنوان التفصيلي</label>
                                <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($_POST['address'] ?? ($roleProfile['address'] ?? '')) ?>">
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label">النبذة التعريفية</label>
                                <textarea name="bio" class="form-control" rows="3"><?= htmlspecialchars($_POST['bio'] ?? ($roleProfile['bio'] ?? '')) ?></textarea>
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                                <input type="checkbox" name="is_verified" id="isVerifiedCheck" value="1" <?= (!empty($roleProfile['is_verified'])) ? 'checked' : '' ?> style="width: 16px; height: 16px;">
                                <label for="isVerifiedCheck" style="font-weight: 700; color: #047857; font-size: 0.82rem; cursor: pointer;">
                                    <i class="fas fa-badge-check"></i> حساب خياط موثق و رسمياً على المنصة
                                </label>
                            </div>
                        </div>

                    <?php elseif ($user['role'] === 'fabric_shop'): ?>
                        <div style="border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1.25rem;">
                            <div style="font-weight: 700; color: #065F46; margin-bottom: 0.75rem; font-size: 0.88rem;">
                                <i class="fas fa-store"></i> بيانات متجر الأقمشة
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label">اسم متجر الأقمشة</label>
                                    <input type="text" name="shop_name" class="form-control" value="<?= htmlspecialchars($_POST['shop_name'] ?? ($roleProfile['shop_name'] ?? '')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">المدينة</label>
                                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city'] ?? ($roleProfile['city'] ?? 'صنعاء')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">الشخص المسؤول / المندوب</label>
                                    <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($_POST['contact_person'] ?? ($roleProfile['contact_person'] ?? '')) ?>">
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label">العنوان التفصيلي للمتجر</label>
                                <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($_POST['address'] ?? ($roleProfile['address'] ?? '')) ?>">
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                                <input type="checkbox" name="is_verified" id="isVerifiedShopCheck" value="1" <?= (!empty($roleProfile['is_verified'])) ? 'checked' : '' ?> style="width: 16px; height: 16px;">
                                <label for="isVerifiedShopCheck" style="font-weight: 700; color: #047857; font-size: 0.82rem; cursor: pointer;">
                                    <i class="fas fa-badge-check"></i> متجر أقمشة شريك على المنصة
                                </label>
                            </div>
                        </div>

                    <?php elseif ($user['role'] === 'employee'): ?>
                        <div style="border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1.25rem;">
                            <div style="font-weight: 700; color: #1E40AF; margin-bottom: 0.75rem; font-size: 0.88rem;">
                                <i class="fas fa-user-tie"></i> بيانات الوظيفة والتشغيل
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label">المسمى الوظيفي</label>
                                    <input type="text" name="job_title" class="form-control" value="<?= htmlspecialchars($_POST['job_title'] ?? ($roleProfile['job_title'] ?? '')) ?>">
                                </div>
                                <div>
                                    <label class="form-label">الإدارة / القسم</label>
                                    <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($_POST['department'] ?? ($roleProfile['department'] ?? 'إدارة العمليات')) ?>">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; border-top: 1px solid #E2E8F0; padding-top: 1rem;">
                        <a href="user-details.php?id=<?= $userId ?>" class="btn-icon-only btn-discard" data-discard="true" data-message="هل أنت متأكد من رغبتك في التراجع عن تعديل بيانات هذا المستخدم؟ سيتم فقدان التغييرات والعودة لصفحة التفاصيل." style="width: auto; padding: 0.5rem 1.25rem;" title="تراجع عن التعديل">
                            <i class="fas fa-arrow-rotate-left" style="color: #D97706;"></i> تراجع وإلغاء
                        </a>
                        <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.5rem 1.5rem; font-weight: 700;">
                            <i class="fas fa-check"></i> حفظ التعديلات
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Side Column: Info & Actions -->
    <div class="two-col-side">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-circle-info" style="color: #64748B;"></i>
                    <span>ملاحظات إدارية</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; line-height: 1.6;">
                <p style="margin-top: 0;">
                    تعديل رقم الجوال أو البريد الإلكتروني سينعكس فوراً على إمكانية استلام الإشعارات وتنبيهات الطلبات.
                </p>
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 0.65rem; color: #92400E; font-size: 0.76rem;">
                    <i class="fas fa-lock"></i> الرقم التسلسلي ثابت ولا يمكن تعديله لضمان سلامة الروابط والعلاقات المرجعية للطلبات.
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

