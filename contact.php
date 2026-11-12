<?php
/**
 * AROVA — Contact Us Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$pageTitle = 'تواصل معنا — فريق دعم AROVA';
$activeNav = 'contact';

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'انتهت صلاحية جلسة الإرسال، يرجى المحاولة مرة أخرى.';
    } else {
        $senderName = trim($_POST['name'] ?? '');
        $senderEmail = trim($_POST['email'] ?? '');
        $senderPhone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($senderName) || empty($senderPhone) || empty($message)) {
            $errorMessage = 'يرجى ملء جميع الحقول الإلزامية (الاسم، الجوال، والرسالة).';
        } else {
            // Success response (can be logged or stored in feedback table)
            $successMessage = 'شكراً لتواصلكِ معنا! تم استلام رسالتكِ بنجاح وسيقوم فريق دعم العملاء بالرد عليكِ خلال 24 ساعة.';
        }
    }
}

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'تواصل معنا', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <div class="contact-grid">
            
            <!-- Contact Channels (Right) -->
            <div class="contact-info-card">
                <div>
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">قنوات الدعم المباشرة</h2>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.6;">
                        لا تترددي في التواصل معنا للاستفسار عن الخياطين، الأقمشة، أو تقديم مقترحات وشكاوى.
                    </p>
                </div>

                <div class="contact-method">
                    <div class="contact-method-icon">
                        <i class="fa-solid fa-phone" style="font-size: 1.25rem;"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--color-text-muted);">الهاتف وخدمة العملاء</div>
                        <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text);" dir="ltr">+967 771 001 001</div>
                    </div>
                </div>

                <div class="contact-method">
                    <div class="contact-method-icon">
                        <i class="fa-solid fa-envelope" style="font-size: 1.25rem;"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--color-text-muted);">البريد الإلكتروني المباشر</div>
                        <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-primary);">support@AROVA.com</div>
                    </div>
                </div>

                <div class="contact-method">
                    <div class="contact-method-icon">
                        <i class="fa-solid fa-clock" style="font-size: 1.25rem;"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.85rem; color: var(--color-text-muted);">أوقات عمل الدعم الفني</div>
                        <div style="font-size: 0.95rem; font-weight: 700; color: var(--color-text);">السبت – الخميس: 9:00 ص – 10:00 م</div>
                        <div style="font-size: 0.85rem; color: var(--color-text-muted);">الجمعة: 4:00 م – 10:00 م</div>
                    </div>
                </div>

                <div style="margin-top: auto; padding: 1rem; background-color: var(--color-beige-light); border-radius: var(--radius-sm); font-size: 0.85rem; color: var(--color-primary-dark); line-height: 1.6;">
                    <strong>ملاحظة للخياطين ومتاجر الأقمشة:</strong><br>
                    لطلب الانضمام كشريك ، يرجى التواصل عبر البريد: partners@AROVA.com
                </div>

            </div>

            <!-- Contact Form (Left) -->
            <div class="contact-form-card">
                <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">إرسال رسالة مباشرة</h2>
                <p style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">يرجى تعبئة النموذج وسيقوم مسؤول الدعم بمتابعة طلبكِ سريعاً.</p>

                <?php if ($successMessage): ?>
                    <div style="padding: 1rem 1.25rem; background-color: var(--color-success-bg); color: var(--color-success); border: 1px solid #C8E6C9; border-radius: var(--radius-sm); margin-bottom: 1.5rem; font-weight: 600;">
                        <?= htmlspecialchars($successMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage): ?>
                    <div style="padding: 1rem 1.25rem; background-color: var(--color-danger-bg); color: var(--color-danger); border: 1px solid #FFCDD2; border-radius: var(--radius-sm); margin-bottom: 1.5rem; font-weight: 600;">
                        <?= htmlspecialchars($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= getBaseUrl('contact.php') ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">الاسم الكامل *</label>
                            <input type="text" name="name" required style="width: 100%; padding: 0.7rem 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">رقم الجوال *</label>
                            <input type="tel" name="phone" placeholder="مثال: 770000000" dir="ltr" style="text-align: right; width: 100%; padding: 0.7rem 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); outline: none;" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">البريد الإلكتروني (اختياري)</label>
                            <input type="email" name="email" dir="ltr" style="text-align: right; width: 100%; padding: 0.7rem 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">موضوع الرسالة *</label>
                            <input type="text" name="subject" placeholder="مثال: استفسار عن تفصيل فستان سهرة" required style="width: 100%; padding: 0.7rem 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); outline: none;">
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">نص الرسالة أو الاستفسار *</label>
                        <textarea name="message" rows="5" required style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); outline: none; resize: vertical;" placeholder="اكتبي تفاصيل استفساركِ هنا..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="padding: 0.85rem 2rem; width: 100%;">
                        إرسال الرسالة الآن
                    </button>
                </form>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

