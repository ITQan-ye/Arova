<?php
/**
 * AROVA — About Us Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'من نحن — رؤية وهوية AROVA';
$activeNav = 'about';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'من نحن', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <div style="max-width: 860px; margin: 0 auto;">
            
            <div style="background-color: #fff; border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 3rem; margin-bottom: 3rem;">
                <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.25rem;">رؤيتنا ورسالتنا</h2>
                <p style="font-size: 1.05rem; color: var(--color-text); line-height: 1.9; margin-bottom: 1.5rem;">
                    انطلقت <strong>AROVA</strong> برؤية طموحة تهدف إلى إحداث نقلة نوعية في قطاع تصميم وتفصيل الأزياء النسائية. لقد وجدنا أن تجربة تفصيل الفساتين النسائية التقليدية تواجه تحديات عديدة من حيث عدم وضوح الأسعار، وصعوبة تنسيق الأقمشة الملائمة مع التصميم، وقلق العميلة بشأن دقة المواعيد والقياسات.
                </p>
                <p style="font-size: 1.05rem; color: var(--color-text); line-height: 1.9;">
                    لذلك صُممت منصة AROVA لتكون حلقة وصل رقمية محكمة تجمع أطراف المعادلة الثلاثة: <strong>العميلة الباحثة عن التميز</strong>، و<strong>الخياط المحترف الماهر</strong>، و<strong>متجر الأقمشة الفاخرة</strong>، ضمن بيئة تعاملات إلكترونية تضمن حقوق الجميع وتتابع أدق تفاصيل التنفيذ لحظة بلحظة.
                </p>
            </div>

            <div class="section-header" style="margin-bottom: 2rem;">
                <span class="section-badge">قيمنا الراسخة</span>
                <h2 class="section-title">المبادئ التي تقود كل خطوة في AROVA</h2>
            </div>

            <div class="about-values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-gem" style="font-size: 1.35rem; color: var(--color-primary-dark);"></i>
                    </div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">الجودة والإتقان</h3>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.6;">نعتمد معايير فحص صارمة لتوثيق الخياطين والتحقق من جودة الخياطة ونظافة التشطيب.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-scissors" style="font-size: 1.35rem; color: var(--color-primary-dark);"></i>
                    </div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">الشفافية الكاملة</h3>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.6;">تسعير مفصل لتكلفة الخياطة وتكلفة القماش، ومواعيد إنجاز واضحة وموثقة.</p>
                </div>

                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-shield-halved" style="font-size: 1.35rem; color: var(--color-primary-dark);"></i>
                    </div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">حماية حقوق الجميع</h3>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.6;">نظام دفع مرحلي  لا يحرر مستحقات الخياط والمتجر إلا بعد إنجاز كل مرحلة وموافقة العميلة.</p>
                </div>
            </div>

            <!-- Platform Highlights -->
            <div style="margin-top: 3.5rem; text-align: center; padding: 2.5rem; background-color: var(--color-beige-light); border-radius: var(--radius-md); border: 1px solid var(--color-beige);">
                <h3 style="font-size: 1.35rem; font-weight: 800; color: var(--color-primary-dark); margin-bottom: 0.75rem;">انضمي إلى مجتمع AROVA</h3>
                <p style="font-size: 0.95rem; color: var(--color-text); max-width: 580px; margin: 0 auto 1.5rem; line-height: 1.7;">
                    سواءً كنتِ عميلة تبحثين عن إطلالة لا تُنسى، أو خياطاً متمرساً، أو متجر أقمشة راقياً، مكانكِ محفوظ بيننا.
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-primary">إنشاء حساب جديد</a>
                    <a href="<?= getBaseUrl('contact.php') ?>" class="btn btn-outline">التواصل مع الإدارة</a>
                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

