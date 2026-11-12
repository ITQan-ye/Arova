<?php
/**
 * AROVA — How It Works Page
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'كيف تعمل منصة AROVA — دورة الطلب المتكاملة';
$activeNav = 'how';

$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')],
    ['title' => 'كيف تعمل المنصة', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/public-subnav.php';
?>

<div class="section-wrapper" style="padding-top: 1rem;">
    <div class="container" style="max-width: 960px;">

        <!-- Step by Step Detailed Journey -->
        <div style="display: flex; flex-direction: column; gap: 2.5rem;">

            <!-- Step 1 -->
            <div style="display: flex; gap: 2rem; align-items: flex-start; background: #fff; padding: 2.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="width: 54px; height: 54px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; flex-shrink: 0;">
                    1
                </div>
                <div>
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">اختيار التصميم وتحديد الخياط</h2>
                    <p style="font-size: 0.95rem; color: var(--color-text-muted); line-height: 1.8; margin-bottom: 0.75rem;">
                        يمكنكِ تصفح التصاميم الجاهزة المرفوعة من قبل الخياطين، أو رفع صور ومواصفات تصميمكِ الخاص. تختارين الخياط المناسب بناءً على تقييماته، سنوات خبرته، موقعه الجغرافي، وأسعاره.
                    </p>
                    <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700;">الميزات: إمكانية إرفاق صور متعددة للتصميم وإضافة ملاحظات دقيقة.</div>
                </div>
            </div>

            <!-- Step 2 -->
            <div style="display: flex; gap: 2rem; align-items: flex-start; background: #fff; padding: 2.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="width: 54px; height: 54px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; flex-shrink: 0;">
                    2
                </div>
                <div>
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">تنسيق وتوريد القماش</h2>
                    <p style="font-size: 0.95rem; color: var(--color-text-muted); line-height: 1.8; margin-bottom: 0.75rem;">
                        تتيح لكِ المنصة خيارين: إما اختيار القماش المطلوب مباشرة من أحد متاجر الأقمشة ليقوم المتجر بتجهيزه وتوصيله للخياط المشرف، أو اختيار إحضار قماشكِ الخاص وفق كمية الأمتار المحددة في تفاصيل التصميم.
                    </p>
                    <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700;">الميزات: فحص جودة القماش قبل القص وإشعار فوري باستلام الخياط له.</div>
                </div>
            </div>

            <!-- Step 3 -->
            <div style="display: flex; gap: 2rem; align-items: flex-start; background: #fff; padding: 2.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="width: 54px; height: 54px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; flex-shrink: 0;">
                    3
                </div>
                <div>
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">إدخال القياسات أو حجز موعد مع الخياط</h2>
                    <p style="font-size: 0.95rem; color: var(--color-text-muted); line-height: 1.8; margin-bottom: 0.75rem;">
                        تحتفظين بملف قياساتكِ ال في حسابكِ، أو تقومين بتسجيل القياسات المطلوبة للطلب، مع إمكانية حجز موعد مع الخياط لأخذ القياسات بدقة في الخياط قبل البدء.
                    </p>
                    <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700;">الميزات: إرشادات مصورة للقياس الصحيح (محيط الصدر، الخصر، الطول، الأكمام).</div>
                </div>
            </div>

            <!-- Step 4 -->
            <div style="display: flex; gap: 2rem; align-items: flex-start; background: #fff; padding: 2.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="width: 54px; height: 54px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; flex-shrink: 0;">
                    4
                </div>
                <div>
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">بدء التنفيذ وجلسة التجربة</h2>
                    <p style="font-size: 0.95rem; color: var(--color-text-muted); line-height: 1.8; margin-bottom: 0.75rem;">
                        يقوم الخياط بتحديث حالة الطلب (قص، تجميع، خياطة أولية). عند جاهزية الفستان للبروفة، يتم إشعاركِ لحضور موعد التجربة وتجربة القطعة للتأكد من المقاس والتفاصيل.
                    </p>
                    <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700;">الميزات: إمكانية طلب تعديلات مجانية في حال الحاجة لأي تضييق أو تعديل.</div>
                </div>
            </div>

            <!-- Step 5 -->
            <div style="display: flex; gap: 2rem; align-items: flex-start; background: #fff; padding: 2.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="width: 54px; height: 54px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; flex-shrink: 0;">
                    5
                </div>
                <div>
                    <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem;">الاستلام النهائي وتقييم التجربة</h2>
                    <p style="font-size: 0.95rem; color: var(--color-text-muted); line-height: 1.8; margin-bottom: 0.75rem;">
                        بعد اكتمال التشطيب النهائي والمكواة والتغليف الفاخر، تستلمين فستانكِ وتؤكدين استلامه عبر المنصة لتحرير المستحقات وتقييم مستوى خدمة الخياط والمتجر.
                    </p>
                    <div style="font-size: 0.85rem; color: var(--color-primary); font-weight: 700;">الميزات: حماية متكاملة ومتابعة مباشرة من إدارة المنصة لحل أي ملاحظة.</div>
                </div>
            </div>

        </div>

        <div style="text-align: center; margin-top: 3.5rem;">
            <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-primary" style="padding: 0.9rem 2.5rem; font-size: 1.05rem;">ابدئي تجربتكِ الآن</a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

