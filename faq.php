<?php
/**
 * AROVA — Frequently Asked Questions (FAQ)
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'الأسئلة الشائعة والمساعدة';
$activeNav = 'faq';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'الأسئلة الشائعة', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container">

        <div class="faq-list">

            <!-- Item 1 -->
            <div class="faq-item open">
                <button type="button" class="faq-question">
                    <span>كيف أبدأ بطلب تفصيل فستان عبر المنصة؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    يمكنكِ البدء بإنشاء حساب عميلة مجاناً عبر رقم جوالكِ، ثم استعراض التصاميم الجاهزة أو اختيار خياط معين ورفع صور فكرتكِ الخاصة. بعد تحديد الخياط والقماش، يتم تسجيل قياساتكِ واعتماد الطلب لبدء دورة التفصيل.
                </div>
            </div>

            <!-- Item 2 -->
            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>هل يمكنني إحضار قماشي الخاص أم يجب الشراء من متاجر المنصة؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    لكِ كامل الحرية! توفر المنصة خيار شراء القماش مباشرة من أحد متاجر الأقمشة ليتم تسليمه للخياط، كما يمكنكِ اختيار إحضار قماشكِ الخاص وتسليمه لخياط الخياطة وفق كمية الأمتار المطلوبة في مواصفات التصميم.
                </div>
            </div>

            <!-- Item 3 -->
            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>كيف يتم ضمان دقة القياسات وملاءمة الفستان؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    نوفر نظام قياسات إلكتروني دقيق مع شرح مصور لكل مقاس. بالإضافة إلى ذلك، تتيح المنصة إمكانية حجز موعد مع الخياط لأخذ القياسات بالخياط، وجلسة بروفة مخصصة لتجربة الفستان قبل إنهاء التشطيب النهائي للتأكد من الملاءمة التامة.
                </div>
            </div>

            <!-- Item 4 -->
            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>ماذا لو احتجت إلى تعديل على الفستان بعد التجربة أو الاستلام؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    تتضمن سياسة AROVA جلسات تعديل مجانية وفق الاتفاق الأولي ومقاسات الطلب المسجلة. يمكنكِ تقديم طلب تعديل (Alteration Request) عبر لوحة تحكمكِ وتحديد التعديل المطلوب وتاريخ استلام القطعة المعدلة.
                </div>
            </div>

            <!-- Item 5 -->
            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>كيف يعمل نظام الدفع المرحلي المحمي؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    يتم تقسيم قيمة الطلب إلى مراحل محددة (دفعة أولى عند بدء التفصيل وتوريد القماش، ودفعة عند التجربة، والمتبقي عند الاستلام النهائي). تظل المبالغ محمية في المنصة ولا تُصرف لخياط الخياطة أو المتجر إلا بعد إنجاز المرحلة ومصادقة العميلة.
                </div>
            </div>

            <!-- Item 6 -->
            <div class="faq-item">
                <button type="button" class="faq-question">
                    <span>كيف يتم توثيق واعتماد الخياطين ومتاجر الأقمشة؟</span>
                    <i class="fa-solid fa-chevron-down faq-icon"></i>
                </button>
                <div class="faq-answer">
                    تخضع جميع الخياطين والمتاجر لزيارة ميدانية وفحص لجودة الخياطة وسنوات الخبرة والسجل التجاري قبل منحهم شارة التوثيق الرسمية في المنصة، مع متابعة دورية مستمرة لتقييمات العميلات.
                </div>
            </div>

        </div>

        <div style="text-align: center; margin-top: 3.5rem;">
            <p style="font-size: 1rem; color: var(--color-text-muted); margin-bottom: 1rem;">لم تجدي إجابة لسؤالكِ؟ يسعدنا مساعدتكِ مباشرة.</p>
            <a href="<?= getBaseUrl('contact.php') ?>" class="btn btn-primary">تواصل مع فريق الدعم</a>
        </div>

    </div>
</div>

<script>
// FAQ Accordion Interaction
document.addEventListener('DOMContentLoaded', function() {
    const questions = document.querySelectorAll('.faq-question');
    questions.forEach(q => {
        q.addEventListener('click', function() {
            const item = this.parentElement;
            const isOpen = item.classList.contains('open');
            
            // Close all
            document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
            
            // Toggle clicked
            if (!isOpen) {
                item.classList.add('open');
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

