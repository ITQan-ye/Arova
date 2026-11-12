<?php
/**
 * AROVA — Floating Smart AI Assistant Widget
 * Available across Customer, Tailor, Fabric Shop, and Admin Portals.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

$aiUser = getCurrentUser();
$aiRole = $aiUser['role'] ?? 'guest';
$aiUserName = $aiUser['full_name'] ?? 'زائرنا الكريم';

// Role-tailored chips
$quickChips = [
    'customer' => [
        'طريقة أخذ المقاسات بدقة',
        'كم متر قماش أحتاج لفستان كلوش؟',
        'أفضل خامات الأقمشة لفساتين السهرة',
        'كيف تعمل جلسات البروفة؟'
    ],
    'tailor' => [
        'حساب أمتار قماش دبل كلوش',
        'صيغة مواصفات خياطة فستان خطوبة',
        'نصيحة لضبط قصة الصدر والخصر',
        'كيفية إدارة مواعيد البروفات'
    ],
    'fabric_shop' => [
        'نصائح تخزين وعرض قماش الحرير',
        'أكثر الأقمشة طلباً لموسم الأعراس',
        'إرشادات جرد أمتار الأقمشة'
    ],
    'admin' => [
        'نظرة عامة على مؤشرات المنصة',
        'معايير ضبط جودة خياطي المنصة'
    ],
    'guest' => [
        'ما هي خدمات منصة AROVA؟',
        'كيف أطلب تفصيل فستان خاص بي؟',
        'كيفية الانضمام كخياط أو متجر أقمشة'
    ]
][$aiRole] ?? [
    'طريقة أخذ المقاسات بدقة',
    'كم متر قماش أحتاج لفستان كلوش؟',
    'أفضل خامات الأقمشة لفساتين السهرة'
];
?>

<style>
/* AROVA Smart AI Assistant Floating Widget */
.AROVA-ai-trigger {
    position: fixed;
    bottom: 24px;
    left: 24px;
    z-index: 9998;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 0.95rem;
    background: linear-gradient(135deg, #612147 0%, #831843 50%, #9D174D 100%);
    color: #FFFFFF;
    border-radius: 50px;
    box-shadow: 0 4px 18px rgba(97, 33, 71, 0.35);
    cursor: pointer;
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    font-family: inherit;
    font-weight: 700;
    font-size: 0.84rem;
}

.AROVA-ai-trigger:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(97, 33, 71, 0.45);
    background: linear-gradient(135deg, #702452 0%, #9D174D 100%);
}

.AROVA-ai-trigger-pulse {
    width: 8px;
    height: 8px;
    background: #10B981;
    border-radius: 50%;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.3);
    animation: aiPulse 2s infinite;
}

@keyframes aiPulse {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6); }
    70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.AROVA-ai-window {
    position: fixed;
    bottom: 80px;
    left: 24px;
    width: 380px;
    max-width: calc(100vw - 32px);
    height: 520px;
    max-height: calc(100vh - 120px);
    background: #FFFFFF;
    border-radius: 12px;
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.18);
    border: 1px solid #E2E8F0;
    display: flex;
    flex-direction: column;
    z-index: 9999;
    overflow: hidden;
    transform: scale(0.92) translateY(20px);
    opacity: 0;
    pointer-events: none;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

.AROVA-ai-window.is-open {
    transform: scale(1) translateY(0);
    opacity: 1;
    pointer-events: auto;
}

.AROVA-ai-header {
    background: linear-gradient(135deg, #4A1E2D 0%, #612147 100%);
    color: #FFFFFF;
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}

.AROVA-ai-header-info {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

.AROVA-ai-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FBCFE8;
    font-size: 0.95rem;
    border: 1px solid rgba(255, 255, 255, 0.25);
}

.AROVA-ai-title {
    font-size: 0.88rem;
    font-weight: 700;
    margin: 0;
    color: #FFFFFF;
}

.AROVA-ai-subtitle {
    font-size: 0.7rem;
    color: #FBCFE8;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.AROVA-ai-close-btn {
    background: transparent;
    border: none;
    color: #FBCFE8;
    cursor: pointer;
    padding: 4px;
    font-size: 0.9rem;
    border-radius: 4px;
    transition: color 0.15s;
}

.AROVA-ai-close-btn:hover {
    color: #FFFFFF;
    background: rgba(255, 255, 255, 0.1);
}

.AROVA-ai-chips-bar {
    padding: 0.5rem 0.85rem;
    background: #F8FAFC;
    border-bottom: 1px solid #F1F5F9;
    display: flex;
    gap: 0.35rem;
    overflow-x: auto;
    white-space: nowrap;
    flex-shrink: 0;
    scrollbar-width: none;
}
.AROVA-ai-chips-bar::-webkit-scrollbar { display: none; }

.AROVA-ai-chip {
    display: inline-block;
    padding: 0.25rem 0.6rem;
    border-radius: 14px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    font-size: 0.72rem;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s;
    user-select: none;
}

.AROVA-ai-chip:hover {
    background: #FFF1F2;
    border-color: #F472B6;
    color: #BE185D;
}

.AROVA-ai-body {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    background: #FFFFFF;
}

.ai-bubble {
    max-width: 86%;
    padding: 0.65rem 0.85rem;
    border-radius: 10px;
    font-size: 0.82rem;
    line-height: 1.55;
    word-break: break-word;
}

.ai-bubble-bot {
    align-self: flex-start;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    color: #1E293B;
    border-bottom-right-radius: 2px;
}

.ai-bubble-bot p { margin: 0 0 0.4rem 0; }
.ai-bubble-bot p:last-child { margin-bottom: 0; }
.ai-bubble-bot ul { margin: 0 0 0.4rem 0; padding-right: 1.15rem; }

.ai-bubble-user {
    align-self: flex-end;
    background: var(--color-primary, #612147);
    color: #FFFFFF;
    border-bottom-left-radius: 2px;
}

.ai-typing-indicator {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 0.6rem 0.85rem;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    align-self: flex-start;
    width: fit-content;
}

.ai-typing-dot {
    width: 6px;
    height: 6px;
    background: #94A3B8;
    border-radius: 50%;
    animation: typingBounce 1.4s infinite ease-in-out both;
}
.ai-typing-dot:nth-child(1) { animation-delay: -0.32s; }
.ai-typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typingBounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}

.AROVA-ai-footer {
    padding: 0.65rem 0.85rem;
    border-top: 1px solid #F1F5F9;
    background: #FFFFFF;
    display: flex;
    gap: 0.5rem;
    align-items: center;
    flex-shrink: 0;
}

.AROVA-ai-input {
    flex: 1;
    border: 1px solid #CBD5E1;
    border-radius: 20px;
    padding: 0.45rem 0.85rem;
    font-size: 0.82rem;
    font-family: inherit;
    outline: none;
    transition: border-color 0.15s;
}

.AROVA-ai-input:focus {
    border-color: var(--color-primary, #612147);
}

.AROVA-ai-send-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--color-primary, #612147);
    color: #FFFFFF;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.15s;
    flex-shrink: 0;
}

.AROVA-ai-send-btn:hover {
    filter: brightness(0.9);
}

@media (max-width: 480px) {
    .AROVA-ai-trigger {
        bottom: 16px;
        left: 16px;
        padding: 0.5rem 0.75rem;
    }
    .AROVA-ai-window {
        bottom: 70px;
        left: 12px;
        width: calc(100vw - 24px);
        height: calc(100vh - 140px);
    }
}
</style>

<!-- Floating Trigger Button -->
<button type="button" class="AROVA-ai-trigger" id="AROVAAiTrigger" title="مساعد AROVA الذكي">
    <i class="fas fa-wand-magic-sparkles"></i>
    <span>AROVA AI</span>
    <!-- <span class="AROVA-ai-trigger-pulse"></span> -->
</button>

<!-- Floating Chat Drawer -->
<div class="AROVA-ai-window" id="AROVAAiWindow">
    <div class="AROVA-ai-header">
        <div class="AROVA-ai-header-info">
            <div class="AROVA-ai-avatar">
                <i class="fas fa-wand-magic-sparkles"></i>
            </div>
            <div>
                <h4 class="AROVA-ai-title">مساعد AROVA الذكي</h4>
                <div class="AROVA-ai-subtitle">
                    <span class="AROVA-ai-trigger-pulse" style="width: 6px; height: 6px;"></span>
                    <span>جاهز لخدمتكِ (<?= htmlspecialchars($aiRole) ?>)</span>
                </div>
            </div>
        </div>
        <button type="button" class="AROVA-ai-close-btn" id="AROVAAiCloseBtn" title="إغلاق">
            <i class="fas fa-xmark"></i>
        </button>
    </div>

    <!-- Quick Prompt Chips -->
    <div class="AROVA-ai-chips-bar">
        <?php foreach ($quickChips as $chip): ?>
            <span class="AROVA-ai-chip" onclick="sendAiQuickMessage('<?= htmlspecialchars(addslashes($chip)) ?>')"><?= htmlspecialchars($chip) ?></span>
        <?php endforeach; ?>
    </div>

    <!-- Chat Messages Stream -->
    <div class="AROVA-ai-body" id="AROVAAiBody">
        <div class="ai-bubble ai-bubble-bot">
            <p>أهلاً بكِ يا <strong><?= htmlspecialchars($aiUserName) ?></strong> في <strong>AROVA AI</strong>!</p>
            <p>أنا هنا لمساعدتكِ فوراً في أسئلة الخياطة، حساب أمتار الأقمشة، إرشادات المقاسات، وإدارة الطلبات. كيف يمكنني خدمتكِ اليوم؟</p>
        </div>
    </div>

    <!-- Input Footer -->
    <form class="AROVA-ai-footer" id="AROVAAiForm" onsubmit="event.preventDefault(); handleAiMessageSubmit();">
        <input type="text" class="AROVA-ai-input" id="AROVAAiInput" placeholder="اكتبي سؤالكِ هنا (مثلاً: حساب أمتار فستان)..." autocomplete="off">
        <button type="submit" class="AROVA-ai-send-btn" title="إرسال">
            <i class="fas fa-paper-plane" style="font-size: 0.8rem; transform: rotate(-45deg); margin-top: -2px; margin-right: 2px;"></i>
        </button>
    </form>
</div>

<script>
(function() {
    const trigger = document.getElementById('AROVAAiTrigger');
    const win = document.getElementById('AROVAAiWindow');
    const closeBtn = document.getElementById('AROVAAiCloseBtn');
    const input = document.getElementById('AROVAAiInput');
    const body = document.getElementById('AROVAAiBody');

    if (!trigger || !win) return;

    trigger.addEventListener('click', function() {
        win.classList.toggle('is-open');
        if (win.classList.contains('is-open')) {
            input.focus();
            body.scrollTop = body.scrollHeight;
        }
    });

    closeBtn.addEventListener('click', function() {
        win.classList.remove('is-open');
    });

    window.sendAiQuickMessage = function(text) {
        if (!win.classList.contains('is-open')) {
            win.classList.add('is-open');
        }
        input.value = text;
        handleAiMessageSubmit();
    };

    window.handleAiMessageSubmit = function() {
        const msg = input.value.trim();
        if (!msg) return;

        // Append User Bubble
        const userDiv = document.createElement('div');
        userDiv.className = 'ai-bubble ai-bubble-user';
        userDiv.textContent = msg;
        body.appendChild(userDiv);
        input.value = '';
        body.scrollTop = body.scrollHeight;

        // Append Typing Indicator
        const typingDiv = document.createElement('div');
        typingDiv.className = 'ai-typing-indicator';
        typingDiv.id = 'aiTypingIndicator';
        typingDiv.innerHTML = '<span class="ai-typing-dot"></span><span class="ai-typing-dot"></span><span class="ai-typing-dot"></span>';
        body.appendChild(typingDiv);
        body.scrollTop = body.scrollHeight;

        // Send to backend endpoint
        const endpointUrl = '<?= htmlspecialchars(getBaseUrl("actions/ai-chat.php")) ?>';
        fetch(endpointUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                message: msg,
                context: document.title || window.location.pathname
            })
        })
        .then(res => res.json())
        .then(data => {
            const typing = document.getElementById('aiTypingIndicator');
            if (typing) typing.remove();

            const botDiv = document.createElement('div');
            botDiv.className = 'ai-bubble ai-bubble-bot';

            if (data.success && data.reply) {
                // Convert basic markdown bullet points and bold
                let formatted = data.reply
                    .replace(/\n\n/g, '<br><br>')
                    .replace(/\n•\s*(.*?)(?=\n|$)/g, '<br>• <strong>$1</strong>')
                    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                    .replace(/\*(.*?)\*/g, '<em>$1</em>');
                botDiv.innerHTML = formatted;
            } else {
                botDiv.textContent = data.error || 'عذراً، حدث خطأ أثناء معالجة الرد. يرجى المحاولة مرة أخرى.';
            }

            body.appendChild(botDiv);
            body.scrollTop = body.scrollHeight;
        })
        .catch(err => {
            const typing = document.getElementById('aiTypingIndicator');
            if (typing) typing.remove();

            const botDiv = document.createElement('div');
            botDiv.className = 'ai-bubble ai-bubble-bot';
            botDiv.textContent = 'تعذر الاتصال بالمساعد الذكي حالياً. يرجى التحقق من الاتصال بالإنترنت.';
            body.appendChild(botDiv);
            body.scrollTop = body.scrollHeight;
        });
    };
})();
</script>

