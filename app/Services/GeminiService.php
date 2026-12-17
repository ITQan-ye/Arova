<?php
/**
 * AROVA — Smart AI Assistant Service (Google Gemini API + Contextual Fallback)
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

class GeminiService
{
    public const MAX_MESSAGE_LENGTH = 1000;
    public const RATE_LIMIT_MAX_REQUESTS = 12;
    public const RATE_LIMIT_WINDOW_SECONDS = 60;

    /**
     * Enforces per-session rate limiting to prevent abuse.
     *
     * @return array ['allowed' => bool, 'retry_after' => int]
     */
    public static function checkRateLimit(): array
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $now = time();
        $history = $_SESSION['ai_chat_requests'] ?? [];
        if (!is_array($history)) {
            $history = [];
        }

        // Keep only timestamps inside the active window
        $history = array_values(array_filter($history, static function ($ts) use ($now) {
            return is_int($ts) && ($now - $ts) < self::RATE_LIMIT_WINDOW_SECONDS;
        }));

        if (count($history) >= self::RATE_LIMIT_MAX_REQUESTS) {
            $oldest = (int)$history[0];
            $retryAfter = max(1, self::RATE_LIMIT_WINDOW_SECONDS - ($now - $oldest));
            $_SESSION['ai_chat_requests'] = $history;
            return ['allowed' => false, 'retry_after' => $retryAfter];
        }

        $history[] = $now;
        $_SESSION['ai_chat_requests'] = $history;
        return ['allowed' => true, 'retry_after' => 0];
    }

    /**
     * Resolves the Gemini API key from environment or .env
     */
    public static function resolveApiKey(): string
    {
        $apiKey = getenv('GEMINI_API_KEY') ?: (defined('GEMINI_API_KEY') ? (string)GEMINI_API_KEY : '');
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        if ($apiKey === '' && file_exists($root . '/.env')) {
            $envContent = (string)file_get_contents($root . '/.env');
            if (preg_match('/GEMINI_API_KEY\s*=\s*["\']?([^"\'\s]+)/', $envContent, $m)) {
                $apiKey = $m[1];
            }
        }
        return trim($apiKey);
    }

    /**
     * Sends a query to Google Gemini API with strict SSL verification.
     *
     * @return array ['success' => bool, 'reply' => string, 'error' => string]
     */
    public static function askGemini(string $message, string $systemPrompt): array
    {
        $apiKey = self::resolveApiKey();
        if ($apiKey === '' || $apiKey === 'your_gemini_api_key_here') {
            return ['success' => false, 'reply' => '', 'error' => 'مفتاح Gemini API غير مهيأ.'];
        }

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($apiKey);
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $message]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 800,
            ],
        ];

        $ch = curl_init($endpoint);
        if ($ch === false) {
            error_log('[AVORA GeminiService] Failed to initialize cURL.');
            return ['success' => false, 'reply' => '', 'error' => 'تعذر تهيئة اتصال الخدمة الذكية.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $res = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErrno !== 0) {
            error_log("[AVORA GeminiService cURL Error #{$curlErrno}] {$curlError}");
            return ['success' => false, 'reply' => '', 'error' => 'تعذر الاتصال الآمن بالخادم الخارجي: ' . $curlError];
        }

        if ($httpCode !== 200 || empty($res)) {
            error_log("[AVORA GeminiService HTTP {$httpCode}] Response: " . substr((string)$res, 0, 300));
            return ['success' => false, 'reply' => '', 'error' => "استجابة غير متوقعة من خدمة الذكاء الاصطناعي (HTTP {$httpCode})."];
        }

        $data = json_decode($res, true);
        $candidateText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (empty($candidateText)) {
            return ['success' => false, 'reply' => '', 'error' => 'لم يرجع النموذج رداً نصياً.'];
        }

        return ['success' => true, 'reply' => trim($candidateText), 'error' => ''];
    }
}
