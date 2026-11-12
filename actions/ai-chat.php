<?php
/**
 * AROVA — Smart AI Assistant API Endpoint
 * Handles conversational queries for Customers, Tailors, Fabric Shops, and Admins.
 * Connectable to Gemini API / external LLMs with local domain intelligence fallback.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$currentUser = getCurrentUser();
$role = $currentUser['role'] ?? 'guest';
$userName = $currentUser['full_name'] ?? 'ضيفنا الكريم';

// Read JSON input
$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?: [];
$message = trim($input['message'] ?? '');
$pageContext = trim($input['context'] ?? '');

if (empty($message)) {
    echo json_encode([
        'success' => false,
        'error' => 'يرجى إرسال رسالة للمساعد الذكي.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. Role-based System Instructions
$roleArabic = [
    'customer' => 'عميلة منصة AROVA',
    'tailor' => 'خياط / مصمم أزياء في المنصة',
    'fabric_shop' => 'متجر أقمشة شريك في المنصة',
    'admin' => 'مدير النظام في منصة AROVA',
    'guest' => 'زائر مهتم بمنصة AROVA'
][$role] ?? 'مستخدم المنصة';

$systemPrompt = "أنت «مساعد AROVA الذكي» (AROVA AI)، المساعد الرقمي الاحترافي المتخصص في منصة AROVA للأزياء النسائية الراقية، الخياطة والتفصيل، وتوريد الأقمشة في اليمن.
المستخدم الحالي هو: {$userName}، ودوره في المنصة هو: {$roleArabic}.
الصفحة الحالية: {$pageContext}.

تعليماتك:
1. التحدث بلغة عربية راقية، مهنية، واضحة ومباشرة وودودة.
2. تقديم إجابات عملية، خطوات دقيقة وموجزة مع استخدام النقاط (Bullet points) عند الحاجة.
3. التخصص في:
   - للعميلة: إرشادات أخذ المقاسات الدقيقة، اختيار الأقمشة والموديلات المناسبة للمناسبات، تتبع الطلبات وجلسات البروفة.
   - للخياط: حساب كميات الأمتار اللازمة لمختلف قصات الفساتين (كلوش، ميرميد، مستقيم، عباية)، كتابة مواصفات الخياطة، نصائح التعامل مع تعديلات المقاسات بعد البروفة.
   - لمتجر الأقمشة: معلومات خامات الأقمشة (كريب، حرير، شيفون، مخمل، دانتيل، تفته)، العناية بالأقمشة، وإدارة مخزون الأمتار.
4. إذا سأل المستخدم عن حساب كمية القماش أو المقاسات، قدم أرقاماً تقديرية نموذجية دقيقة مستندة إلى خبرات الخياطة الاحترافية في AROVA.
5. الإيجاز والتركيز دون حشو، وكن داعماً ومفيداً دائماً.";

// 2. Check for Gemini API Key in Environment or Constants
$apiKey = getenv('GEMINI_API_KEY') ?: (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '');
if (empty($apiKey) && file_exists(ROOT_PATH . '/.env')) {
    $envContent = file_get_contents(ROOT_PATH . '/.env');
    if (preg_match('/GEMINI_API_KEY\s*=\s*["\']?([^"\'\s]+)/', $envContent, $m)) {
        $apiKey = $m[1];
    }
}

$reply = null;
$provider = 'local_engine';

// Try External Gemini API if key exists
if (!empty($apiKey)) {
    try {
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($apiKey);
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $message]]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 800
            ]
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $res) {
            $data = json_decode($res, true);
            $candidateText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if (!empty($candidateText)) {
                $reply = trim($candidateText);
                $provider = 'gemini';
            }
        }
    } catch (Exception $e) {
        $reply = null;
    }
}

// 3. Fallback: Intelligent Contextual Domain Expert Engine
if (empty($reply)) {
    $q = mb_strtolower($message, 'UTF-8');

    // Scenario A: Fabric Calculation (حساب كمية الأمتار)
    if (preg_match('/(كم متر|حساب.*قماش|أمتار|قماش.*فستان|كمية القماش|كم يحتاج)/u', $q)) {
        if (preg_match('/(كلوش|دبل كلوش)/u', $q)) {
            $reply = "لحساب كمية القماش لفستان **كلوش واسع**:\n\n"
                   . "• **كلوش عادي:** يحتاج من **3.5 إلى 4 أمتار** بعرض 150 سم.\n"
                   . "• **دبل كلوش (ملكي واسع):** يحتاج من **5.5 إلى 6.5 أمتار** بعرض 150 سم.\n"
                   . "• **إضافات الأكمام والذيل:** يضاف من 0.75 إلى 1.5 متر للأكمام المنفوخة أو الذيل الممتد.\n\n"
                   . "💡 *نصيحة AROVA:* تأكدي من عرض لفة القماش (عرض 150 سم يوفر كثيراً مقارنة بعرض 110 سم).";
        } elseif (preg_match('/(عباي|جلابي)/u', $q)) {
            $reply = "لحساب قماش **العباية أو الجلابية الخليجية/اليمنية**:\n\n"
                   . "• **عباية قصة عادية / مستقيمة:** تحتاج **3 إلى 3.5 أمتار** بعرض 150 سم.\n"
                   . "• **عباية كلوش أو فراشة (بشت واسع):** تحتاج **4 إلى 4.5 أمتار**.\n"
                   . "• **طرحة متطابقة:** تضاف **1.5 إلى 2 متر** لقماش الشيفون أو الليزر.";
        } else {
            $reply = "لحساب كمية الأمتار التقريبية لتصميم فستان:\n\n"
                   . "1. **فستان سهرة مستقيم (سك / ميرميد):** 3 إلى 3.5 أمتار.\n"
                   . "2. **فستان كلوش أو فستان مناسبات واسع:** 4 إلى 5 أمتار.\n"
                   . "3. **فستان زفاف / برنسيس مع ذيل:** 7 إلى 10 أمتار (بالإضافة إلى قماش البطانة والتول الداخلي 3-4 أمتار).\n"
                   . "4. **الفساتين المكسرة (بليسيه) أو بكشاكش:** تزيد الكمية بمقدار الضعف في الأجزاء المكشكشة.";
        }
    }
    // Scenario B: Measurement Guidance (أخذ المقاسات)
    elseif (preg_match('/(مقاس|قياس|صدر|خصر|أرداف|كتف|كم|طول|شريط)/u', $q)) {
        $reply = "إليكِ الإرشادات الدقيقة لأخذ المقاسات وفق معايير **AROVA**:\n\n"
               . "• **محيط الصدر:** مرري شريط القياس حول أوسع نقطة في الصدر أفقياً، مع ترك راحة تنفس (إصبعين خلف الشريط).\n"
               . "• **محيط الخصر:** قيسي أضيق نقطة طبيعية في الجذع (فوق السرة بـ 2 إلى 3 سم تقريباً).\n"
               . "• **محيط الأرداف (الورك):** أوسع نقطة حول الحوض في المنتصف وقوفاً بشكل مستقيم.\n"
               . "• **عرض الكتفين:** من عظمة الكتف الأيمن مروراً بأسفل الرقبة إلى عظمة الكتف الأيسر.\n"
               . "• **طول الفستان الكلي:** من أعلى نقطة في الكتف بمحاذاة الرقبة مروراً بقمة الصدر وحتى الأرض، ويفضل ارتداء حذاء بنفس ارتفاع الكعب المرغوب للمناسبة.\n\n"
               . "✨ يمكنكِ حفظ مقاساتكِ وتعديلها في قسم **«مقاساتي»** أو طلب تدقيقها أثناء زيارة الخياط.";
    }
    // Scenario C: Fabric Selection & Materials (أنواع الأقمشة)
    elseif (preg_match('/(حرير|شيفون|كريب|مخمل|ساتان|تفته|أورجانزا|دانتيل|قماش.*سهرة)/u', $q)) {
        $reply = "دليل الخامات المقترحة من **AROVA** لأرقى المناسبات:\n\n"
               . "• **الكريب الحريري / باربي:** خامة انسيابية رائعة، غير شفافة، ممتازة للفساتين المستقيمة وفساتين الكوكتيل والعبايات الراقية.\n"
               . "• **التفته (Taffeta):** تتميز بقوام متماسك ولمعة خفيفة أنيقة، مثالية للموديلات المنفوخة وقصة البرنسيس.\n"
               . "• **المخمل (Velvet):** فخامة ملكية شتوية، يتطلب خياطة دقيقة باتجاه الوبرة، ملائم للمناسبات المسائية.\n"
               . "• **الشيفون والجورجيت:** خامات هوائية ناعمة للطبقات المنسدلة والتطريزات الناعمة وتتطلب بطانة داخلية (ساتان ناعم).\n"
               . "• **الساتان الحريري (Duchess Satin):** لمعة غنية وثبات فخم لفساتين السهرة والخطوبة.";
    }
    // Scenario D: Tailor Operations & Specifications (للخياط)
    elseif (preg_match('/(مواصفات|بروفة|تسعير|خياطة|تعديل|زيارة|موعد)/u', $q) && $role === 'tailor') {
        $reply = "نصائح تشغيلية لتفوق خياطكِ في منصة **AROVA**:\n\n"
               . "• **توثيق المقاسات بالزيارة:** استخدمي ميزة «الرسوم التوضيحية» لإضافة المقاسات الدقيقة والمقاسات الإضافية (مثل الرقبة أو محيط الذراع) لتجنب أي تعديلات لاحقة.\n"
               . "• **مواصفات الخياطة (Tailoring Specs):** اذكري نوع التبطين (كامل/نصفي)، أسلوب السحاب (مخفي/ظاهر)، ونوع الخيوط والتثبيت الداخلي.\n"
               . "• **جلسات البروفة:** حددي موعد البروفة الأولى بعد مرحلة القص والتجميع الأساسي وقبل التشطيب النهائي لضبط التجسيم بارتياح العميلة.\n"
               . "• **تحديث المراحل:** تحديث مرحلة الخياطة أولاً بأول يرسل إشعاراً فورياً للعميلة ويبني ثقة عالية في الخياط.";
    }
    // Scenario E: Fabric Shop Inquiries (لمتجر الأقمشة)
    elseif ($role === 'fabric_shop') {
        $reply = "مرحباً بك في لوحة متجر الأقمشة! نصائح لإدارة مبيعات وتوريد الأقمشة في **AROVA**:\n\n"
               . "• **جرد الأمتار:** احرص على تحديث رصيد الأمتار المتوفرة لكل طاقة قماش لتجنب قبول طلبات تفوق المتوفر.\n"
               . "• **طلبات التوريد الواردة:** عند استلام إشعار طلب قماش لخياط، قم بتجهيز وقص الأمتار وتحديث الحالة إلى «جاهز للاستلام».\n"
               . "• **تسعير المتر:** أضف ألوان وخامات متعددة لكل صنف لزيادة فرص اختيار أقمشتك من قبل العميلات والخياطين.";
    }
    // Default Helpful Assistant
    else {
        $reply = "أهلاً بكِ في **AROVA AI**! أنا هنا لمساعدتكِ في كل ما يخص عالم الأزياء والخياطة الراقية:\n\n"
               . "• 👗 **للعميلات:** أساعدكِ في معرفة مقاساتكِ بدقة، اختيار أفضل خامات الأقمشة، ومتابعة مراحل طلبكِ.\n"
               . "• ✂️ **للخياطين:** أقدم لكِ حسابات دقيقة للأمتار، صياغة مواصفات التفصيل، وإرشادات جلسات البروفة.\n"
               . "• 🧵 **لمتاجر الأقمشة:** نصائح لإدارة مخزون الأمتار وتوريد الخامات للأوردرات.\n\n"
               . "ما الذي تودين الاستفسار عنه اليوم؟";
    }
}

echo json_encode([
    'success' => true,
    'reply' => $reply,
    'provider' => $provider,
    'role' => $role
], JSON_UNESCAPED_UNICODE);
