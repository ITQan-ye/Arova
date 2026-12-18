<?php
/**
 * AROVA — Official Homepage
 * A bespoke, luxury fashion portal for custom women's tailoring.
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';

$pageTitle = 'المنصة الرائدة لتفصيل الأزياء النسائية الفاخرة';
$activeNav = 'home';

// Fetch dynamic data from database
$db = getDBConnection();

// Fetch featured tailors
$tailorsStmt = $db->query("
    SELECT t.id, t.shop_name, t.city, t.specialization, t.years_of_experience, t.rating_avg, t.rating_count, u.full_name, u.avatar
    FROM tailors t
    JOIN users u ON t.user_id = u.id
    WHERE t.is_verified = 1
    ORDER BY t.rating_avg DESC
    LIMIT 4
");
$tailors = $tailorsStmt->fetchAll();

// Fetch featured fabric shops
$shopsStmt = $db->query("
    SELECT s.id, s.shop_name, s.city, s.rating_avg, s.rating_count, u.full_name, u.avatar
    FROM fabric_shops s
    JOIN users u ON s.user_id = u.id
    WHERE s.is_verified = 1
    ORDER BY s.rating_avg DESC
    LIMIT 4
");
$fabricShops = $shopsStmt->fetchAll();

// Fetch featured designs
$designsStmt = $db->query("
    SELECT d.id, d.title, d.category, d.base_price, d.estimated_days, d.primary_image, t.shop_name AS tailor_name
    FROM designs d
    JOIN tailors t ON d.tailor_id = t.id
    WHERE d.is_active = 1
    ORDER BY d.id DESC
    LIMIT 4
");
$designs = $designsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. Hero Section (Full Slider, Pure Cutout Images, Drag/Swipe Support, No Arrow Buttons) -->
<section class="hero-section" id="heroSection">
    <div class="hero-pattern"></div>
    <div class="hero-slider-wrapper" id="heroSlider">
        <div class="hero-slider-track" id="heroSliderTrack">
            
            <!-- Slide 1 -->
            <div class="hero-slide active" data-index="0">
                <div class="hero-container">
                    <div class="hero-content">
                        <div class="hero-badge">
                            <i class="fa-solid fa-sparkles text-gold" style="margin-left: 6px;"></i>
                            <span><?= htmlspecialchars(getSystemSetting('hero_badge', 'تجربة استثنائية في تفصيل الأزياء النسائية')) ?></span>
                        </div>
                        <h1 class="hero-title">
                            <?= getSystemSetting('hero_title', 'إبداع في التصميم، <span>ودقة متناهية</span> في التفصيل') ?>
                        </h1>
                        <p class="hero-description">
                            <?= nl2br(htmlspecialchars(getSystemSetting('hero_description', 'تربط منصة AROVA بين نخبة الخياطين المحترفين ومتاجر الأقمشة الفاخرة والعميلات، لتقديم دورة طلب متكاملة ومحمية تبدأ من اختيار التصميم والقماش وحتى تسليم القطعة بأعلى مقاييس الإتقان.'))) ?>
                        </p>
                        <div class="hero-buttons">
                            <a href="<?= getBaseUrl(getSystemSetting('hero_btn1_url', 'designs.php')) ?>" class="btn btn-hero-primary"><?= htmlspecialchars(getSystemSetting('hero_btn1_text', 'استكشاف التصاميم')) ?></a>
                            <a href="<?= getBaseUrl(getSystemSetting('hero_btn2_url', 'tailors.php')) ?>" class="btn btn-hero-secondary"><?= htmlspecialchars(getSystemSetting('hero_btn2_text', 'دليل الخياطين')) ?></a>
                            <a href="<?= getBaseUrl('how-it-works.php') ?>" class="btn btn-hero-secondary">كيف تعمل المنصة؟</a>
                        </div>
                    </div>
                    <div class="hero-visual">
                        <img src="<?= heroImageUrl(getSystemSetting('hero_image')) ?>" alt="أزياء راقية" class="hero-cutout-img">
                    </div>
                </div>
            </div>

            <!-- Slide 2 -->
            <div class="hero-slide" data-index="1">
                <div class="hero-container">
                    <div class="hero-content">
                        <div class="hero-badge">
                            <i class="fa-solid fa-sparkles text-gold" style="margin-left: 6px;"></i>
                            <span><?= htmlspecialchars(getSystemSetting('hero_slide2_badge', 'حرفية وإتقان بأعلى المقاييس')) ?></span>
                        </div>
                        <h1 class="hero-title">
                            <?= getSystemSetting('hero_slide2_title', 'خياطة يدوية فاخرة، <span>بإشراف نخبة الخياطين</span>') ?>
                        </h1>
                        <p class="hero-description">
                            <?= nl2br(htmlspecialchars(getSystemSetting('hero_slide2_description', 'تصاميم حصرية تنفذ بأيدي أمهر الخياطين ومصممي الأزياء المحترفين، مع عناية فائقة بأدق تفاصيل القياسات، التطريز، والقصات الملكية.'))) ?>
                        </p>
                        <div class="hero-buttons">
                            <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-hero-primary">اختيار الخياط</a>
                            <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-hero-secondary">أحدث الموديلات</a>
                            <a href="<?= getBaseUrl('contact.php') ?>" class="btn btn-hero-secondary">طلب خاص</a>
                        </div>
                    </div>
                    <div class="hero-visual">
                        <img src="<?= heroImageUrl(getSystemSetting('hero_slide2_image', 'img/fashion2.png')) ?>" alt="تفصيل يدوي بإشراف نخبة الخياطين" class="hero-cutout-img">
                    </div>
                </div>
            </div>

            <!-- Slide 3 -->
            <div class="hero-slide" data-index="2">
                <div class="hero-container">
                    <div class="hero-content">
                        <div class="hero-badge">
                            <i class="fa-solid fa-sparkles text-gold" style="margin-left: 6px;"></i>
                            <span><?= htmlspecialchars(getSystemSetting('hero_slide3_badge', 'أقمشة أصلية وخامات حصرية')) ?></span>
                        </div>
                        <h1 class="hero-title">
                            <?= getSystemSetting('hero_slide3_title', 'أفخر أنواع الحرير <span>والدانتيل والأقمشة العالمية</span>') ?>
                        </h1>
                        <p class="hero-description">
                            <?= nl2br(htmlspecialchars(getSystemSetting('hero_slide3_description', 'تنسيق مباشر ومضمون مع كبرى متاجر الأقمشة لتوريد الخامة المختارة لخياط التفصيل مع فحص دقيق للجودة والمواصفات.'))) ?>
                        </p>
                        <div class="hero-buttons">
                            <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-hero-primary">متاجر الأقمشة</a>
                            <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-hero-secondary">تصفح التصاميم</a>
                            <a href="<?= getBaseUrl('faq.php') ?>" class="btn btn-hero-secondary">الأسئلة الشائعة</a>
                        </div>
                    </div>
                    <div class="hero-visual">
                        <img src="<?= htmlspecialchars(heroImageUrl(getSystemSetting('hero_slide3_image', 'img/f3.png'))) ?>"
                             alt="أفخر خامات الأقمشة والحرير"
                             class="hero-cutout-img"
                             onerror="this.onerror=null; this.src='<?= asset('img/f3.png') ?>';">
                    </div>
                </div>
            </div>

        </div>

        <!-- Indicator Dots Only (No Left/Right Buttons) -->
        <div class="hero-slider-dots" id="heroSliderDots">
            <button type="button" class="hero-slider-dot active" data-slide="0" aria-label="الشريحة 1"></button>
            <button type="button" class="hero-slider-dot" data-slide="1" aria-label="الشريحة 2"></button>
            <button type="button" class="hero-slider-dot" data-slide="2" aria-label="الشريحة 3"></button>
        </div>
    </div>
</section>

<!-- 2. Workflow Section -->
<section class="section-wrapper">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">دورة العمل</span>
            <h2 class="section-title">رحلة تفصيل فستانكِ بأربعة خطوات بسيطة</h2>
            <p class="section-subtitle">صممنا تجربة رقمية منظمة ومريحة تُغنيكِ عن عناء التنقل المتكرر وتضمن لكِ نتيجة تطابق تطلعاتكِ.</p>
        </div>

        <!-- Desktop Grid / Mobile Hand-Scrollable Carousel with Next/Prev and Autoplay -->
        <div class="design-carousel-wrapper" id="workflowCarouselWrapper">

            <!-- Mobile Navigation Controls (Visible on small screens) -->
            <div class="carousel-mobile-controls">
                <button type="button" class="carousel-nav-btn" id="workflowPrevBtn" title="الخطوة السابقة" aria-label="الخطوة السابقة"><i class="fa-solid fa-chevron-right"></i></button>
                <span class="carousel-counter" id="workflowCounter">1 / 4</span>
                <button type="button" class="carousel-nav-btn" id="workflowNextBtn" title="الخطوة التالية" aria-label="الخطوة التالية"><i class="fa-solid fa-chevron-left"></i></button>
            </div>

            <div class="card-grid design-cards-track" id="workflowCardsTrack">
                <div class="step-card design-card-slide">
                    <div class="step-number">01</div>
                    <h3 class="step-title">اختيار التصميم والخياط</h3>
                    <p class="step-desc">تصفحي تشكيلة من أحدث التصاميم أو قدمي تصميمكِ الخاص، واختاري الخياط المتخصص بناءً على تقييماته وأعماله السابقة.</p>
                </div>
                <div class="step-card design-card-slide">
                    <div class="step-number">02</div>
                    <h3 class="step-title">تحديد القماش الفاخر</h3>
                    <p class="step-desc">اختاري القماش الملائم لتصميمكِ مباشرة من متاجر الأقمشة داخل المنصة، أو أحضري قماشكِ الخاص بمطابقة الأمتار المطلوبة.</p>
                </div>
                <div class="step-card design-card-slide">
                    <div class="step-number">03</div>
                    <h3 class="step-title">تسجيل القياسات والتجربة</h3>
                    <p class="step-desc">سجلي مقاساتكِ في ملفكِ أو احجزي موعداً مع الخياط لأخذ القياسات وحضور جلسة التجربة والتأكد من دقة الملاءمة.</p>
                </div>
                <div class="step-card design-card-slide">
                    <div class="step-number">04</div>
                    <h3 class="step-title">الاستلام والمصادقة</h3>
                    <p class="step-desc">استلمي قطعتكِ مكتملة في الموعد المحدد، وشاركي تقييمكِ لتجربتكِ مع الخياط والمتجر.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. Featured Designs Section -->
<section class="section-wrapper bg-alt">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">التصاميم</span>
            <h2 class="section-title">تصاميم مختارة بعناية</h2>
            <p class="section-subtitle">إطلالات مبتكرة مستوحاة من أحدث صيحات الموضة للأفراح والمناسبات الراقية.</p>
        </div>

        <?php if (!empty($designs)): ?>
            <!-- Desktop Grid / Mobile Hand-Scrollable Carousel with Next/Prev and Autoplay -->
            <div class="design-carousel-wrapper" id="designsCarouselWrapper">
                
                <!-- Mobile Navigation Controls (Visible on small screens) -->
                <div class="carousel-mobile-controls">
                    <button type="button" class="carousel-nav-btn" id="designsPrevBtn" title="التصميم السابق" aria-label="التصميم السابق"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="carousel-counter" id="designsCounter">1 / <?= count($designs) ?></span>
                    <button type="button" class="carousel-nav-btn" id="designsNextBtn" title="التصميم التالي" aria-label="التصميم التالي"><i class="fa-solid fa-chevron-left"></i></button>
                </div>

                <div class="card-grid design-cards-track" id="designsCardsTrack">
                    <?php foreach ($designs as $design): ?>
                        <a href="<?= getBaseUrl('design-details.php?id=' . $design['id']) ?>" class="catalog-card design-card-slide">
                            <div class="card-img-wrapper">
                                <?php if (!empty($design['primary_image'])): ?>
                                    <img src="<?= designImageUrl($design['primary_image']) ?>" alt="<?= htmlspecialchars($design['title']) ?>">
                                <?php else: ?>
                                    <div class="card-img-placeholder">
                                        <i class="fa-solid fa-image" style="font-size: 2rem; color: #CBD5E1;"></i>
                                        <span>تصميم حصري</span>
                                    </div>
                                <?php endif; ?>
                                <span class="card-badge-top"><?= htmlspecialchars($design['category']) ?></span>
                            </div>
                            <div class="card-body">
                                <span class="card-category">بإشراف: <?= htmlspecialchars($design['tailor_name']) ?></span>
                                <h3 class="card-title"><?= htmlspecialchars($design['title']) ?></h3>
                                <div class="card-meta">
                                    <span>مدة التنفيذ: <?= (int)$design['estimated_days'] ?> أيام</span>
                                    <span class="card-price"><?= formatPrice($design['base_price']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="text-align: center; margin-top: 2.5rem;">
                <a href="<?= getBaseUrl('designs.php') ?>" class="btn btn-outline">استعراض كافة التصاميم</a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-inbox" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">التصاميم قيد التحديث</h3>
                <p class="empty-state-text">يقوم خياطونا حالياً برفع وإعداد أحدث مجموعات الأزياء لموسم هذا العام. سيتم إدراج التصاميم قريباً.</p>
                <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-primary">تصفح الخياطين الان</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. Featured Tailors Section -->
<section class="section-wrapper">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">الخياطون</span>
            <h2 class="section-title">نخبة خياطي الأزياء النسائية</h2>
            <p class="section-subtitle">خياطين محترفة وخياطون ون يملكون سنوات طويلة من الخبرة في تفصيل الفساتين والعبايات.</p>
        </div>

        <?php if (!empty($tailors)): ?>
            <!-- Desktop Grid / Mobile Hand-Scrollable Carousel with Next/Prev and Autoplay -->
            <div class="design-carousel-wrapper" id="tailorsCarouselWrapper">
                
                <!-- Mobile Navigation Controls (Visible on small screens) -->
                <div class="carousel-mobile-controls">
                    <button type="button" class="carousel-nav-btn" id="tailorsPrevBtn" title="الخياط السابق" aria-label="الخياط السابق"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="carousel-counter" id="tailorsCounter">1 / <?= count($tailors) ?></span>
                    <button type="button" class="carousel-nav-btn" id="tailorsNextBtn" title="الخياط التالي" aria-label="الخياط التالي"><i class="fa-solid fa-chevron-left"></i></button>
                </div>

                <div class="card-grid design-cards-track" id="tailorsCardsTrack">
                    <?php foreach ($tailors as $tailor): ?>
                        <a href="<?= getBaseUrl('tailor-profile.php?id=' . $tailor['id']) ?>" class="catalog-card design-card-slide card-clickable">
                            <div class="tailor-card-header">
                                <div class="tailor-avatar-circle">
                                    <?= mb_substr($tailor['shop_name'], 0, 1, 'UTF-8') ?>
                                </div>
                                <div class="tailor-header-info">
                                    <h3><?= htmlspecialchars($tailor['shop_name']) ?></h3>
                                    <div class="tailor-city-badge">
                                        <i class="fa-solid fa-location-dot" style="font-size: 0.8rem; margin-left: 4px;"></i>
                                        <?= htmlspecialchars($tailor['city']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.5; margin-bottom: 0.5rem;">
                                    <?= htmlspecialchars($tailor['specialization'] ?: 'تفصيل نسائي راقي') ?>
                                </p>
                                <div class="tailor-stats-row">
                                    <div>
                                        <div class="tailor-stat-val"><?= number_format($tailor['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i></div>
                                        <div class="tailor-stat-lbl">التقييم (<?= (int)$tailor['rating_count'] ?>)</div>
                                    </div>
                                    <div>
                                        <div class="tailor-stat-val"><?= (int)$tailor['years_of_experience'] ?> سنوات</div>
                                        <div class="tailor-stat-lbl">الخبرة</div>
                                    </div>
                                </div>
                                <!-- <div style="margin-top: auto; padding-top: 0.75rem;">
                                    <span class="btn btn-outline" style="width: 100%; display: block; text-align: center;">عرض الملف والطلب</span>
                                </div> -->
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="text-align: center; margin-top: 2.5rem;">
                <a href="<?= getBaseUrl('tailors.php') ?>" class="btn btn-outline">استعراض كافة الخياطين</a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-inbox" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">لا يوجد خياطون متاحون حالياً</h3>
                <p class="empty-state-text">يجري حالياً مراجعة واعتماد طلبات انضمام الخياطين لضمان جودة الخدمة.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 5. Featured Fabric Shops Section -->
<section class="section-wrapper bg-alt">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">الأقمشة</span>
            <h2 class="section-title">متاجر الأقمشة الشريكة</h2>
            <p class="section-subtitle">أجود أنواع الحرير والدانتيل والأقمشة الإيطالية والفرنسية متوفرة مباشرة عبر شركائنا الين.</p>
        </div>

        <?php if (!empty($fabricShops)): ?>
            <!-- Desktop Grid / Mobile Hand-Scrollable Carousel with Next/Prev and Autoplay -->
            <div class="design-carousel-wrapper" id="shopsCarouselWrapper">
                
                <!-- Mobile Navigation Controls (Visible on small screens) -->
                <div class="carousel-mobile-controls">
                    <button type="button" class="carousel-nav-btn" id="shopsPrevBtn" title="المتجر السابق" aria-label="المتجر السابق"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="carousel-counter" id="shopsCounter">1 / <?= count($fabricShops) ?></span>
                    <button type="button" class="carousel-nav-btn" id="shopsNextBtn" title="المتجر التالي" aria-label="المتجر التالي"><i class="fa-solid fa-chevron-left"></i></button>
                </div>

                <div class="card-grid design-cards-track" id="shopsCardsTrack">
                    <?php foreach ($fabricShops as $shop): ?>
                        <a href="<?= getBaseUrl('shop-details.php?id=' . $shop['id']) ?>" class="catalog-card design-card-slide card-clickable">
                            <div class="tailor-card-header">
                                <div class="tailor-avatar-circle" style="background-color: #E1F5FE; border-color: #B3E5FC; color: #0288D1;">
                                    <?= mb_substr($shop['shop_name'], 0, 1, 'UTF-8') ?>
                                </div>
                                <div class="tailor-header-info">
                                    <h3><?= htmlspecialchars($shop['shop_name']) ?></h3>
                                    <div class="tailor-city-badge">
                                        <i class="fa-solid fa-location-dot" style="font-size: 0.8rem; margin-left: 4px;"></i>
                                        <?= htmlspecialchars($shop['city']) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.5; margin-bottom: 0.5rem;">
                                    متجر موثق لتوريد أفخر خامات الأقمشة النسائية للفساتين والسهرات.
                                </p>
                                <div class="tailor-stats-row">
                                    <div>
                                        <div class="tailor-stat-val"><?= number_format($shop['rating_avg'], 1) ?> <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i></div>
                                        <div class="tailor-stat-lbl">التقييم (<?= (int)$shop['rating_count'] ?>)</div>
                                    </div>
                                    <div>
                                        <div class="tailor-stat-val">موثق</div>
                                        <div class="tailor-stat-lbl">حالة التوثيق</div>
                                    </div>
                                </div>
                                <!-- <div style="margin-top: auto; padding-top: 0.75rem;">
                                    <span class="btn btn-outline" style="width: 100%; display: block; text-align: center;">استعراض أقمشة المتجر</span>
                                </div> -->
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="text-align: center; margin-top: 2.5rem;">
                <a href="<?= getBaseUrl('fabric-shops.php') ?>" class="btn btn-outline">استعراض كافة متاجر الأقمشة</a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-inbox" style="font-size: 2rem; color: #94A3B8;"></i></div>
                <h3 class="empty-state-title">لا توجد متاجر أقمشة معروضة حالياً</h3>
                <p class="empty-state-text">نعمل على إضافة نخبة من متاجر الأقمشة المرموقة لتوفير أوسع تشكيلة خامات.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 6. Call To Action Banner -->
<section style="background-color: var(--color-primary); color: #fff; padding: 4.5rem 1.5rem; text-align: center;">
    <div class="container" style="max-width: 720px;">
        <h2 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 1rem; color: #fff;">جاهزة لبدء تفصيل فستانكِ القادم؟</h2>
        <p style="font-size: 1.1rem; line-height: 1.7; color: rgba(255,255,255,0.88); margin-bottom: 2rem;">
            انضمي إلى AROVA واستمتعي بتجربة تفصيل راقية تمنحكِ الراحة والاطمئنان في كل خطوة.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?= getBaseUrl('auth/register.php') ?>" class="btn btn-hero-primary" style="padding: 0.85rem 2rem;">إنشاء حساب عميلة الآن</a>
            <a href="<?= getBaseUrl('contact.php') ?>" class="btn btn-hero-secondary" style="padding: 0.85rem 2rem;">تواصل مع فريق الدعم</a>
        </div>
    </div>
</section>

<?php 
$extraJs = [asset('js/public/slider.js')];
require_once __DIR__ . '/includes/footer.php'; 
?>
