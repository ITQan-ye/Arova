<?php
/**
 * AROVA — Customer Portal: Help Center & Workflow Guide
 * Use Case: UC-1.20
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'help';
$pageTitle = 'مركز المساعدة و الاستخدام';
$pageSubtitle = 'إرشادات دورة تفصيل الأزياء، الأسئلة الشائعة، وسياسات الضمان والتجربة';
$breadcrumbs = [
    ['title' => 'المساعدة', 'url' => '']
];

require_once __DIR__ . '/includes/layout-start.php';
?>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">

    <!-- Left: Guide & FAQs -->
    <div>

        <!-- Workflow Guide Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-route" style="color: var(--color-primary);"></i>
                    <span>دورة حياة طلب التفصيل في AROVA (8 خطوات موثقة)</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">1</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">إنشاء الطلب واختيار الخياط والتصميم:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">يمكنكِ رفع صورة فستان من هاتفكِ أو اختيار تصميم من معرض المنصة، وتحديد الخياط المناسب ونوع القماش.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">2</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">مراجعة وقبول الخياط وحجز موعد الزيارة:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">يراجع الخياط إمكانية التنفيذ. عند القبول، تحجزين موعد زيارة الخياط من جدول مواعيده المتاحة.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">3</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">جلسة القياس وتوثيق المواصفات:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">تزورين الخياط لأخذ المقاسات بدقة، وتحديد أمتار القماش المطلوبة وتكلفة الخياطة النهائية وموعد التسليم.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #D97706; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">4</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">اعتماد العميلة للتفاصيل والتسعير:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">تراجعين المقاسات والسعر داخل لوحة تحكمكِ، وتضغطين على "اعتماد وبدء التنفيذ" أو تطلبين تعديلاً.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">5</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">توفير القماش واستلام الخياط:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">إذا اخترتِ شراء القماش من متجر  بالمنصة، يتم شحنه وتأكيد استلامه في خياط الخياط.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">6</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">مراحل القص والخياطة الحرفية:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">يتم تحديث مرحلة الإنجاز (القص، الخياطة، التجميع) وتستطيعين متابعتها لحظياً من شاشة التتبع.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--color-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">7</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">جلسة التجربة والمعاينة والتعديل:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">تجربين الفستان، ويمكنكِ طلب أي تعديلات تضييق أو تقصير حتى يصبح ملائماً تماماً.</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: start;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">8</div>
                        <div>
                            <strong style="color: #1E293B; font-size: 0.95rem;">التسليم النهائي وتأكيد الاستلام والتقييم:</strong>
                            <p style="margin: 0.25rem 0 0; color: #64748B; font-size: 0.88rem; line-height: 1.5;">تستلمين الفستان مكوي ومغلف، وتؤكدين الاستلام وتقيمين تجربتكِ مع الخياط.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQs Panel -->
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-circle-question" style="color: #2563EB;"></i>
                    <span>الأسئلة الشائعة (FAQ)</span>
                </div>
            </div>
            <div class="detail-panel-body" style="display: flex; flex-direction: column; gap: 1rem;">
                <details style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.85rem 1rem; border-radius: 6px; cursor: pointer;">
                    <summary style="font-weight: 700; color: #1E293B;">هل يمكنني طلب تعديلات على الفستان بعد جلسة التجربة؟</summary>
                    <p style="margin: 0.5rem 0 0; color: #475569; font-size: 0.88rem; line-height: 1.6;">نعم بالتأكيد! تتيح المنصة جلسة بروفة مخصصة لمعاينة الفستان وتجربته، ويمكنكِ رفع طلب تعديل وتحديد الملاحظات مع صورة توضيحية ليقوم الخياط بضبطها.</p>
                </details>

                <details style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.85rem 1rem; border-radius: 6px; cursor: pointer;">
                    <summary style="font-weight: 700; color: #1E293B;">كيف يتم الفصل بين أجرة الخياطة وثمن القماش؟</summary>
                    <p style="margin: 0.5rem 0 0; color: #475569; font-size: 0.88rem; line-height: 1.6;">تعتمد AROVA فواتير منفصلة وشفافة: أجرة الخياطة تُدفع لصالح الخياط، بينما قيمة القماش تذهب مباشرة لمتجر الأقمشة الذي قمتِ باختيار الخامة منه.</p>
                </details>

                <details style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 0.85rem 1rem; border-radius: 6px; cursor: pointer;">
                    <summary style="font-weight: 700; color: #1E293B;">ماذا أفعل في حال حدوث خلاف مع الخياط؟</summary>
                    <p style="margin: 0.5rem 0 0; color: #475569; font-size: 0.88rem; line-height: 1.6;">يمكنكِ فتح تذكرة شكوى رسمية عبر قسم "الشكاوى والشكاوي" وسيتدخل فريق إدارة المنصة فوراً للتحقيق بالرجوع للمقاسات والمواصفات الموثقة وحل الشكوى.</p>
                </details>
            </div>
        </div>

    </div>

    <!-- Right: Quick Support & Policies -->
    <div>
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-headset" style="color: #EF4444;"></i>
                    <span>الدعم والمساندة</span>
                </div>
            </div>
            <div class="detail-panel-body">
                <p style="color: #64748B; font-size: 0.88rem; line-height: 1.6; margin: 0 0 1rem;">
                    فريق دعم AROVA جاهز دائماً لمساعدتكِ في أي مرحلة من مراحل طلبكِ.
                </p>
                <a href="create-complaint.php" class="btn btn-primary" style="width: 100%; text-align: center; display: block; padding: 0.65rem;">
                    <i class="fas fa-envelope"></i> فتح تذكرة دعم أو استفسار
                </a>
            </div>
        </div>

        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-shield-halved" style="color: #10B981;"></i>
                    <span>ضمان AROVA</span>
                </div>
            </div>
            <div class="detail-panel-body" style="font-size: 0.85rem; color: #475569; line-height: 1.6;">
                <p style="margin: 0 0 0.5rem;">نضمن لكِ:</p>
                <ul style="margin: 0; padding-right: 1.25rem;">
                    <li>حرفية ومصداقية الخياطين والخياطين.</li>
                    <li>توثيق رسمي للمقاسات قبل القص.</li>
                    <li>جلسة بروفة لضمان الملاءمة والراحة.</li>
                    <li>متابعة حية من إدارة المنصة حتى التسليم.</li>
                </ul>
            </div>
        </div>
    </div>

</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns: 2fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>
