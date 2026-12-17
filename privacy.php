<?php
/**
 * AROVA — Privacy Policy Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'سياسة الخصوصية — AROVA';
$activeNav = '';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'سياسة الخصوصية', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">
        <div style="max-width: 860px; margin: 0 auto;">
            <div style="background-color: #fff; border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 2.5rem; margin-bottom: 2.5rem;">
                <span class="section-badge" style="margin-bottom: 0.75rem; display: inline-block;">أمان وحماية البيانات</span>
                <h1 style="font-size: 1.7rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.5rem;">سياسة الخصوصية وحماية البيانات في AROVA</h1>

                <div style="display: flex; flex-direction: column; gap: 1.5rem; color: var(--color-text); line-height: 1.85; font-size: 0.96rem;">
                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">1. البيانات التي نجمعها</h3>
                        <p>تجمع منصة <strong>AROVA</strong> فقط البيانات الضرورية لتشغيل دورة التفصيل والتواصل الموثوق، وتشمل: الاسم الكامل، رقم الجوال، البريد الإلكتروني، المدينة والعنوان، بيانات المقاسات الشخصية، والصور المرفقة لطلبات التفصيل.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">2. خصوصية المقاسات والصور المرفوعة</h3>
                        <p>تُحفظ بيانات المقاسات وصور الموديلات الخاصة بالعميلة بسرية تامة، ولا يطلع عليها سوى الخياط المرتبط بالطلب المعني وإدارة المنصة عند الضرورة الرقابية أو معالجة النزاعات.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">3. تشفير وحماية الحسابات</h3>
                        <p>تُشفّر جميع كلمات المرور باستخدام خوارزمية <code>BCRYPT</code> القياسية ولا يتم تخزينها بصيغة نصية أبداً، كما تُحمى الجلسات والنماذج برموز تحقق آمنة (CSRF Protection) وعزل صلاحيات صارم لكل دور.</p>
                    </section>

                    <section>
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--color-primary-dark); margin-bottom: 0.5rem;">4. سجل التدقيق والاحتفاظ بالبيانات</h3>
                        <p>تحتفظ المنصة بسجل التحديثات التاريخي لحالات الطلبات، الأقمشة المستبدلة، والمدفوعات لضمان شفافية التعامل وحفظ حقوق العميلات والخياطين ومتاجر الأقمشة دون فقدان.</p>
                    </section>
                </div>

                <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--color-border); display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-primary">العودة إلى إنشاء الحساب</a>
                    <a href="<?= getBaseUrl('terms.php') ?>" class="btn btn-outline">الاطلاع على شروط الاستخدام</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
