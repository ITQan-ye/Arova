<?php
/**
 * AROVA — Terms & Conditions Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'شروط الاستخدام — AROVA';
$activeNav = '';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'شروط الاستخدام', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">
        <div style="max-width: 860px; margin: 0 auto;">
            <div style="background-color: #fff; border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 2.5rem; margin-bottom: 2.5rem;">
                <span class="section-badge" style="margin-bottom: 0.75rem; display: inline-block;">الضوابط القانونية والتنظيمية</span>
                <h1 style="font-size: 1.7rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.5rem;">شروط وأحكام استخدام منصة AROVA</h1>

                <div style="display: flex; flex-direction: column; gap: 1.5rem; color: var(--color-text); line-height: 1.85; font-size: 0.96rem;">
                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">1. قبول الشروط وأهلية الحساب</h3>
                        <p>باستخدامكِ لمنصة <strong>AROVA</strong> أو إنشاء حساب جديد كعميلة، خياط، أو متجر أقمشة، فإنكِ تقرين بالموافقة الكاملة على هذه الشروط والأحكام، والالتزام بتقديم بيانات صحيحة ودقيقة لرقم الجوال والاسم الكامل والرقم التسلسلي المخصص لكِ.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">2. دورة طلبات التفصيل والاعتماد</h3>
                        <p>تمر كل طلبات التفصيل بمرحلة المراجعة المبدئية من الخياط، ثم جلسة الزيارة وأخذ المقاسات الفعلية، وتوثيق التكلفة النهائية وموعد التسليم. لا يبدأ التنفيذ الفعلي قبل اعتماد العميلة للتسعير وتأكيد الخياط استلام وفحص القماش.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">3. توفير الأقمشة والاستبدال</h3>
                        <p>في حال شراء القماش من أحد متاجر المنصة، يخضع القماش لفحص الخياط عند استلامه. إذا تبيّن للخياط أن القماش غير مناسب فنياً للتصميم، يحق له توثيق سبب عدم الملاءمة وإشعار العميلة لاختيار قماش بديل مع حفظ كامل سجل الطلب والمدفوعات السابقة.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">4. التعديلات والشكاوى والالتزام بالمواعيد</h3>
                        <p>تتيح المنصة للعميلة حضور جلسة البروفة والتجربة قبل التشطيب النهائي وتقديم طلبات التعديل ضمن الضوابط المحددة في إعدادات المنصة. كما تخضع أي نزاعات أو شكاوى لمراجعة إدارة المنصة وفق سجل التحديثات الموثق.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">5. الملكية الفكرية والاستخدام المشروع</h3>
                        <p>تحترم المنصة حقوق التصاميم والصور المنشورة من قبل الخياطين والعميلات، ويُمنع نسخ أو استغلال تصاميم الأعضاء أو محتوى المنصة لأغراض غير مصرح بها.</p>
                    </section>
                </div>

                <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--color-border); display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-primary">العودة إلى إنشاء الحساب</a>
                    <a href="<?= getBaseUrl('privacy.php') ?>" class="btn btn-outline">الاطلاع على سياسة الخصوصية</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
