<?php
/**
 * AROVA — Master Admin: Add New User & Actors Provisioning
 * Automatic Sequence Generator: Username is Serial, Default Password is the same Serial!
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$createdCreds = $_SESSION['new_user_created'] ?? null;
unset($_SESSION['new_user_created']);

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $role = trim($_POST['role'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = trim($_POST['status'] ?? 'active');

    // Role-specific inputs
    $shopName = trim($_POST['shop_name'] ?? '');
    $city = trim($_POST['city'] ?? 'صنعاء');
    $address = trim($_POST['address'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $experienceYears = (int)($_POST['years_of_experience'] ?? 0);
    $bio = trim($_POST['bio'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $jobTitle = trim($_POST['job_title'] ?? '');
    $department = trim($_POST['department'] ?? 'العمليات والمتابعة');

    // Basic Validation
    if (!in_array($role, [ROLE_TAILOR, ROLE_FABRIC_SHOP, ROLE_EMPLOYEE, ROLE_CUSTOMER, ROLE_ADMIN], true)) {
        $errors[] = 'يرجى اختيار نوع الحساب بشكل صحيح.';
    }
    if (mb_strlen($fullName) < 3) {
        $errors[] = 'يرجى إدخال الاسم الكامل (3 أحرف على الأقل).';
    }
    if (empty($phone) || strlen($phone) < 8) {
        $errors[] = 'يرجى إدخال رقم جوال صحيح للتواصل.';
    }

    if ($role === ROLE_TAILOR && empty($shopName)) {
        $errors[] = 'يرجى إدخال اسم الخياط أو العلامة التجارية للخياط.';
    }
    if ($role === ROLE_FABRIC_SHOP && empty($shopName)) {
        $errors[] = 'يرجى إدخال اسم متجر الأقمشة.';
    }

    // Check Phone Uniqueness
    if (empty($errors)) {
        $chkPhone = $db->prepare("SELECT id FROM users WHERE phone_number = ? LIMIT 1");
        $chkPhone->execute([$phone]);
        if ($chkPhone->fetch()) {
            $errors[] = 'رقم الجوال هذا مسجل مسبقاً لمستخدم آخر على المنصة.';
        }
    }

    // Check Email Uniqueness if provided
    if (empty($errors) && !empty($email)) {
        $chkEmail = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chkEmail->execute([$email]);
        if ($chkEmail->fetch()) {
            $errors[] = 'البريد الإلكتروني المدخل مسجل لحساب آخر.';
        }
    }

    // Process Provisioning in Atomic Transaction
    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // 1. Generate Atomic Serial Sequence
            $serialNumber = SequenceService::generateNextSerialNumber($db, $role);
            
            // 2. Default Credentials Policy:
            // Username = Serial Number
            // Default Password = Serial Number
            $username = $serialNumber;
            $defaultPassword = $serialNumber;
            $passwordHash = password_hash($defaultPassword, PASSWORD_DEFAULT);

            // 3. Insert into `users` table
            $insUser = $db->prepare("
                INSERT INTO users (username, full_name, phone_number, email, password_hash, role, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insUser->execute([
                $username,
                $fullName,
                $phone,
                $email ?: null,
                $passwordHash,
                $role,
                $status
            ]);
            $newUserId = (int)$db->lastInsertId();

            // 4. Insert into Role-Specific Profile Table
            if ($role === ROLE_TAILOR) {
                $insTailor = $db->prepare("
                    INSERT INTO tailors (user_id, shop_name, city, address, specialization, years_of_experience, bio, is_verified, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ");
                $insTailor->execute([
                    $newUserId,
                    $shopName ?: $fullName,
                    $city,
                    $address,
                    $specialization,
                    $experienceYears,
                    $bio
                ]);
            } elseif ($role === ROLE_FABRIC_SHOP) {
                $insShop = $db->prepare("
                    INSERT INTO fabric_shops (user_id, shop_name, city, address, contact_person, is_verified, created_at)
                    VALUES (?, ?, ?, ?, ?, 1, NOW())
                ");
                $insShop->execute([
                    $newUserId,
                    $shopName ?: $fullName,
                    $city,
                    $address,
                    $contactPerson ?: $fullName
                ]);
            } elseif ($role === ROLE_EMPLOYEE) {
                $insEmp = $db->prepare("
                    INSERT INTO employees (user_id, job_title, department, created_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $insEmp->execute([
                    $newUserId,
                    $jobTitle ?: 'موظف تشغيل',
                    $department
                ]);
            } elseif ($role === ROLE_CUSTOMER) {
                $insCust = $db->prepare("
                    INSERT INTO customers (user_id, created_at)
                    VALUES (?, NOW())
                ");
                $insCust->execute([$newUserId]);
            }

            // 5. Welcome Notification
            $notifTitle = "مرحباً بك في منصة " . APP_NAME;
            $notifMsg = "تم إنشاء حسابك الإداري برقم التسلسل ({$serialNumber}). كلمة مرورك الافتراضية هي نفس الرقم. يرجى تغييرها من إعدادات حسابك.";
            $insNotif = $db->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, ?, ?, 'welcome', NOW())");
            $insNotif->execute([$newUserId, $notifTitle, $notifMsg]);

            // 6. Log Admin Activity
            logAdminActivity(
                $db,
                $adminId,
                'create_user',
                "إضافة حساب جديد بالرقم التسلسلي {$serialNumber} والدور: {$role} للاسم: {$fullName}"
            );

            $db->commit();

            $_SESSION['new_user_created'] = [
                'user_id' => $newUserId,
                'role' => $role,
                'full_name' => $fullName,
                'phone' => $phone,
                'username' => $username,
                'default_password' => $defaultPassword,
                'shop_name' => $shopName
            ];

            $_SESSION['flash_success'] = "تم إنشاء الحساب بنجاح!";
            header("Location: add-user.php");
            exit;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("[AROVA Admin Add User Error] " . $e->getMessage());
            $errors[] = "حدث خطأ أثناء حفظ بيانات المستخدم في قاعدة البيانات: " . $e->getMessage();
        }
    }
}

$activeMenu = 'add-user';
$pageTitle = 'إضافة حساب جديد وتوليد بيانات الدخول';
$pageSubtitle = 'إنشاء حسابات الخياطين ومتاجر الأقمشة والموظفين والعميلات مع الرقم التسلسلي التلقائي وكلمة المرور الافتراضية';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'إدارة المستخدمين', 'url' => 'users.php'],
    ['title' => 'إضافة مستخدم جديد', 'url' => '']
];

$pageActions = '
    <a href="users.php" class="btn-icon-only" title="دليل كافة المستخدمين"><i class="fas fa-users"></i></a>
    <a href="add-user.php" class="btn-icon-only" title="تفريغ الحقول"><i class="fas fa-rotate"></i></a>
    <button type="submit" form="addUserForm" class="btn-icon-only btn-success" style="background-color: #059669; color:#ffff;">
    <i class="fas fa-save" title="حفظ"></i>
    </button>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<!-- If new user was just created, show copyable Credential Callout Box -->
<?php if (!empty($createdCreds)): ?>
    <div class="credential-box">
        <div class="cred-title">
            <i class="fas fa-circle-check" style="color: #059669; font-size: 1.2rem;"></i>
            <span>تم توليد الحساب وبيانات تسجيل الدخول بنجاح!</span>
        </div>
        <p style="font-size: 0.82rem; color: #1E3A8A; margin-bottom: 0.85rem;">
            يرجى نسخ بيانات الدخول التالية وإرسالها لصاحب الحساب (<strong><?= htmlspecialchars($createdCreds['full_name']) ?></strong>). يُلزم النظام المستخدم بتغيير كلمة المرور فور أول تسجيل دخول.
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem;">
            <div class="credential-item">
                <span style="color: #64748B; font-size: 0.78rem;">اسم المستخدم (الرقم التسلسلي):</span>
                <strong><?= htmlspecialchars($createdCreds['username']) ?></strong>
            </div>

            <div class="credential-item">
                <span style="color: #64748B; font-size: 0.78rem;">كلمة المرور :</span>
                <strong><?= htmlspecialchars($createdCreds['default_password']) ?></strong>
            </div>

            <div class="credential-item">
                <span style="color: #64748B; font-size: 0.78rem;">نوع الحساب:</span>
                <div><?= renderUserRoleBadge($createdCreds['role']) ?></div>
            </div>
        </div>

        <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
            <button type="button" class="btn-copy-cred btn-icon-only" style="width: auto; padding: 0.4rem 0.85rem; font-size: 0.8rem; font-weight: 700; color: #1E40AF;" 
                    data-copy="بيانات دخولك إلى منصة <?= APP_NAME ?>:&#10;الرقم التسلسلي (اسم المستخدم): <?= $createdCreds['username'] ?>&#10;كلمة المرور الافتراضية: <?= $createdCreds['default_password'] ?>&#10;رابط الدخول: <?= getBaseUrl('auth/login.php') ?>">
                <i class="fas fa-copy"></i> نسخ بيانات الدخول للمستخدم
            </button>
            <a href="user-details.php?id=<?= $createdCreds['user_id'] ?>" class="btn-icon-only" style="width: auto; padding: 0.4rem 0.85rem; font-size: 0.8rem; background: #1E40AF; color: #fff;" title="عرض الملف">
                <i class="fas fa-eye"></i> فتح الملف الشخصي
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:0.85rem 1rem; border-radius:6px; margin-bottom:1.25rem;">
        <div style="font-weight: 700; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-triangle-exclamation"></i> يرجى تصحيح الأخطاء التالية:
        </div>
        <ul style="margin: 0; padding-right: 1.25rem; font-size: 0.82rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="two-col-layout">
    
    <!-- Main Column: Provisioning Form -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h3 class="detail-panel-title">
                    <i class="fas fa-user-plus" style="color: #6B21A8;"></i>
                    <span>بيانات المستخدم الأساسية</span>
                </h3>
            </div>
            
            <div class="detail-panel-body">
                <form method="POST" action="" id="addUserForm"> <?= getCsrfField() ?>
                    
                    <!-- Role Selection -->
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 1rem; margin-bottom: 1.25rem;">
                        <label class="form-label" style="font-weight: 700; color: #0F172A; font-size: 0.88rem;">
                            نوع الحساب <span style="color: #DC2626;">*</span>
                        </label>
                        <select name="role" id="roleSelector" class="form-control" style="font-weight: 600; font-size: 0.88rem;" required>
                            <option value="<?= ROLE_TAILOR ?>" selected>خياط نسائي</option>
                            <option value="<?= ROLE_FABRIC_SHOP ?>">متجر أقمشة </option>
                            <option value="<?= ROLE_EMPLOYEE ?>">موظف</option>
                            <option value="<?= ROLE_CUSTOMER ?>">عميل جديد</option>
                            <option value="<?= ROLE_ADMIN ?>">مدير نظام</option>
                        </select>
                    </div>

                    <!-- Personal Information Grid -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label">الاسم الكامل للشخص المسؤول <span style="color: #DC2626;">*</span></label>
                            <input type="text" name="full_name" id="fullNameInput" class="form-control" placeholder="مثال: نورة أحمد السعيد" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                        </div>

                        <div>
                            <label class="form-label">رقم الجوال للتواصل والدخول <span style="color: #DC2626;">*</span></label>
                            <input type="tel" name="phone_number" id="phoneInput" class="form-control" placeholder="مثال: 771234567" value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>" dir="ltr" style="text-align: right;" required>
                        </div>

                        <div>
                            <label class="form-label">البريد الإلكتروني (اختياري)</label>
                            <input type="email" name="email" id="emailInput" class="form-control" placeholder="name@domain.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" dir="ltr" style="text-align: right;">
                        </div>

                        <div>
                            <label class="form-label">حالة الحساب الأولية</label>
                            <select name="status" id="statusInput" class="form-control">
                                <option value="active" selected>مفعلً</option>
                                <option value="pending">معلق بانتظار استكمال الوثائق</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tailor-Specific Fields -->
                    <div id="tailorFieldsSection" style="border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1rem;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #6B21A8; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-scissors"></i> بيانات الخياط والخياطة النسائية
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="form-label">اسم الخياط / العلامة التجارية <span style="color: #DC2626;">*</span></label>
                                <input type="text" name="shop_name" id="shopNameInput" class="form-control" placeholder="مثال: دار الأناقة للخياطة الراقية" value="<?= htmlspecialchars($_POST['shop_name'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="form-label">المدينة</label>
                                <select name="city" id="cityInput" class="form-control">
                                    <option value="صنعاء" selected>صنعاء</option>
                                    <option value="عدن">عدن</option>
                                    <option value="تعز">تعز</option>
                                    <option value="حضرموت">حضرموت</option>
                                    <option value="الحديدة">الحديدة</option>
                                    <option value="إب">إب</option>
                                </select>
                            </div>

                            <div>
                                <label class="form-label">التخصص </label>
                                <input type="text" name="specialization" class="form-control" placeholder="مثال: فساتين سهرة، عبايات، فساتين زفاف" value="<?= htmlspecialchars($_POST['specialization'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="form-label">سنوات الخبرة</label>
                                <input type="number" min="0" max="60" name="years_of_experience" class="form-control" placeholder="مثال: 8" value="<?= htmlspecialchars($_POST['years_of_experience'] ?? '5') ?>">
                            </div>
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <label class="form-label">عنوان الخياط بالتفصيل</label>
                            <input type="text" name="address" class="form-control" placeholder="الشارع، الحي، المعلم القريب" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <label class="form-label">نبذة تعريفية عن الخياط</label>
                            <textarea name="bio" class="form-control" rows="2" placeholder="وصف موجز للخياط والخدمات التي يقدمها..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Fabric Shop Specific Fields -->
                    <div id="shopFieldsSection" style="display: none; border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1rem;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #065F46; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-store"></i> بيانات متجر الأقمشة
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="form-label">اسم متجر الأقمشة <span style="color: #DC2626;">*</span></label>
                                <input type="text" name="shop_name_fabric" id="shopNameFabricInput" class="form-control" placeholder="مثال: أقمشة الشرق الفاخرة" value="<?= htmlspecialchars($_POST['shop_name'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="form-label">الشخص المسؤول / مندوب المبيعات</label>
                                <input type="text" name="contact_person" class="form-control" placeholder="مثال: الأخ / صالح محمد" value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Employee Specific Fields -->
                    <div id="employeeFieldsSection" style="display: none; border-top: 1px dashed #CBD5E1; padding-top: 1rem; margin-top: 1rem;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #1E40AF; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fas fa-user-tie"></i> بيانات الوظيفة والتشغيل
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="form-label">المسمى الوظيفي</label>
                                <input type="text" name="job_title" class="form-control" placeholder="مثال: منسق طلبات وتوثيق خياطين" value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="form-label">القسم / الإدارة</label>
                                <input type="text" name="department" class="form-control" placeholder="مثال: إدارة العمليات والجودة" value="<?= htmlspecialchars($_POST['department'] ?? 'إدارة العمليات') ?>">
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; border-top: 1px solid #E2E8F0; padding-top: 1rem;">
                        <a href="users.php" class="btn-icon-only btn-discard" data-discard="true" data-message="هل أنت متأكد من رغبتك في إلغاء إضافة الحساب؟ سيتم إلغاء البيانات المدخلة والعودة لقائمة المستخدمين." style="width: auto; padding: 0.5rem 1.25rem;" title="تراجع وإلغاء">
                            <i class="fas fa-arrow-rotate-left" title="تراجع" style="color: #D97706;"></i>
                        </a>
                        <button type="submit" class="btn-icon-only btn-primary" style="width: auto; padding: 0.5rem 1.5rem; font-weight: 700;">
                             إنشاء الحساب
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Side Column: Live Preview & Guidelines -->
    <div class="two-col-side">
        
        <!-- Live Preview Panel (replaces the serial numbering panel) -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-eye"></i>
                    <span>معاينة بيانات الحساب</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; line-height: 1.7;">

                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 0.75rem 0.9rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">نوع الحساب:</span>
                        <strong id="previewRole" style="color: #1E3A8A;">—</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">الاسم الكامل:</span>
                        <strong id="previewFullName" style="color: #0F172A; text-align: left;">—</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">رقم الجوال:</span>
                        <strong id="previewPhone" style="color: #0F172A; direction: ltr;">—</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">البريد الإلكتروني:</span>
                        <strong id="previewEmail" style="color: #0F172A; direction: ltr;">—</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">حالة الحساب:</span>
                        <strong id="previewStatus" style="color: #0F172A;">—</strong>
                    </div>
                    <div id="previewShopRow" style="display: none; justify-content: space-between; align-items: center; padding: 0.35rem 0; border-bottom: 1px dashed #E2E8F0;">
                        <span style="color: #64748B;">اسم المتجر/العلامة:</span>
                        <strong id="previewShop" style="color: #0F172A;">—</strong>
                    </div>
                </div>

                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 6px; padding: 0.65rem 0.75rem; margin-top: 0.75rem; color: #92400E; font-size: 0.76rem;">
                    <i class="fas fa-key"></i> <strong>تذكير:</strong> سيتم توليد الرقم التسلسلي وكلمة المرور الافتراضية تلقائياً عند الحفظ، ولا يمكن معاينتهما قبل ذلك لضمان فرادة الرقم.
                </div>
            </div>
        </div>

        <div class="detail-panel">
            <div class="detail-panel-header">
                <h4 class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #059669;"></i>
                    <span>إجراءات ما بعد الإنشاء</span>
                </h4>
            </div>
            <div class="detail-panel-body" style="font-size: 0.8rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0;">
                    بمجرد الحفظ، يظهر إشعار بالبيانات الكاملة مع زر نسخ جاهز لمشاركته مباشرة عبر WhatsApp أو الرسائل النصية مع صاحب الحساب.
                </p>
            </div>
        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelector = document.getElementById('roleSelector');
    const tailorSection = document.getElementById('tailorFieldsSection');
    const shopSection = document.getElementById('shopFieldsSection');
    const empSection = document.getElementById('employeeFieldsSection');
    const shopNameFabricInput = document.getElementById('shopNameFabricInput');

    // Preview elements
    const fullNameInput = document.getElementById('fullNameInput');
    const phoneInput = document.getElementById('phoneInput');
    const emailInput = document.getElementById('emailInput');
    const statusInput = document.getElementById('statusInput');
    const shopNameInput = document.getElementById('shopNameInput');

    const previewRole = document.getElementById('previewRole');
    const previewFullName = document.getElementById('previewFullName');
    const previewPhone = document.getElementById('previewPhone');
    const previewEmail = document.getElementById('previewEmail');
    const previewStatus = document.getElementById('previewStatus');
    const previewShopRow = document.getElementById('previewShopRow');
    const previewShop = document.getElementById('previewShop');

    const roleLabels = {
        'tailor': 'خياط نسائي',
        'fabric_shop': 'متجر أقمشة',
        'employee': 'موظف',
        'customer': 'عميل جديد',
        'admin': 'مدير نظام'
    };

    const statusLabels = {
        'active': 'مفعل',
        'pending': 'معلق بانتظار استكمال الوثائق'
    };

    function syncFields() {
        const role = roleSelector.value;
        tailorSection.style.display = (role === 'tailor') ? 'block' : 'none';
        shopSection.style.display = (role === 'fabric_shop') ? 'block' : 'none';
        empSection.style.display = (role === 'employee') ? 'block' : 'none';

        // Sync fabric shop name input into general shop_name
        if (role === 'fabric_shop' && shopNameFabricInput) {
            shopNameFabricInput.name = 'shop_name';
        }

        updatePreview();
    }

    function updatePreview() {
        const role = roleSelector.value;

        previewRole.textContent = roleLabels[role] || '—';

        previewFullName.textContent = (fullNameInput.value || '').trim() || '—';
        previewPhone.textContent = (phoneInput.value || '').trim() || '—';
        previewEmail.textContent = (emailInput.value || '').trim() || '—';
        previewStatus.textContent = statusLabels[statusInput.value] || statusInput.value || '—';

        // Shop name only for tailor/fabric_shop
        let shopVal = '';
        if (role === 'tailor') {
            shopVal = (shopNameInput.value || '').trim();
        } else if (role === 'fabric_shop') {
            shopVal = (shopNameFabricInput.value || '').trim();
        }

        if ((role === 'tailor' || role === 'fabric_shop') && shopVal) {
            previewShopRow.style.display = 'flex';
            previewShop.textContent = shopVal;
        } else {
            previewShopRow.style.display = 'none';
            previewShop.textContent = '—';
        }
    }

    roleSelector.addEventListener('change', syncFields);
    [fullNameInput, phoneInput, emailInput, statusInput, shopNameInput, shopNameFabricInput].forEach(function(el) {
        if (el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        }
    });

    syncFields();
});
</script>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>