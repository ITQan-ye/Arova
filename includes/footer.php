<?php
/**
 * AROVA — Master Public Footer
 */
defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
?>
</main>

<footer class="site-footer">
    <div class="footer-container">
        <!-- Brand column -->
        <div class="footer-brand">
            <h3><?= APP_NAME ?></h3>
            <p><?= APP_TAGLINE ?></p>
            <p style="margin-top: 1rem; font-size: 0.85rem; color: #8c8086;">
                منظومة رقمية تضمن أعلى معايير الجودة والدقة في تفصيل وخياطة الأزياء النسائية وربط العميلات بنخبة الخياطين ومتاجر الأقمشة.
            </p>
        </div>

        <!-- Quick Links -->
        <div class="footer-col">
            <h4>استكشاف المنصة</h4>
            <ul class="footer-links">
                <li><a href="<?= getBaseUrl('designs.php') ?>">التصاميم</a></li>
                <li><a href="<?= getBaseUrl('tailors.php') ?>"> الخياطين والخياطين</a></li>
                <li><a href="<?= getBaseUrl('fabric-shops.php') ?>">متاجر الأقمشة</a></li>
                <li><a href="<?= getBaseUrl('how-it-works.php') ?>">دورة حياة الطلب</a></li>
            </ul>
        </div>

        <!-- Platform Info -->
        <div class="footer-col">
            <h4>عن AROVA</h4>
            <ul class="footer-links">
                <li><a href="<?= getBaseUrl('about.php') ?>">من نحن ورؤيتنا</a></li>
                <li><a href="<?= getBaseUrl('faq.php') ?>">الأسئلة الشائعة والمساعدة</a></li>
                <li><a href="<?= getBaseUrl('contact.php') ?>">الدعم الفني والتواصل</a></li>
                <li><a href="<?= getBaseUrl('auth/login.php') ?>">بوابة تسجيل الدخول</a></li>
            </ul>
        </div>

        <!-- Working Hours & Contact -->
        <div class="footer-col">
            <h4>ساعات الخدمة</h4>
            <ul class="footer-links">
                <li style="color: #b8acb3; font-size: 0.88rem;">السبت – الخميس: 9:00 ص – 10:00 م</li>
                <li style="color: #b8acb3; font-size: 0.88rem;">الجمعة: 4:00 م – 10:00 م</li>
                <li style="margin-top: 0.75rem;"><a href="mailto:support@AROVA.com">support@AROVA.com</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div>&copy; <?= date('Y') ?> منصة <?= APP_NAME ?>. كافة الحقوق محفوظة.</div>
    </div>
</footer>

<script>
// Mobile Navigation Toggle
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('mobileNavToggle');
    const nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function() {
            nav.classList.toggle('mobile-active');
        });
    }
});
</script>
<script src="<?= asset('js/public/animations.js') ?>"></script>
<script src="<?= asset('js/base/modal-dialogs.js') ?>"></script>
<?php if (!empty($extraJs)): ?>
    <?php foreach ($extraJs as $jsPath): ?>
        <script src="<?= $jsPath ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

<!-- AROVA Smart AI Assistant Widget -->
<?php require_once ROOT_PATH . '/includes/ai-assistant-widget.php'; ?>
</body>
</html>

