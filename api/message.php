<?php
ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: text/plain; charset=UTF-8');

require __DIR__ . '/ChatGPTClass.php';
if (file_exists(__DIR__ . '/config.php')) {
    @include __DIR__ . '/config.php';
}

function getConfigValue(array $keys, $default = '') {
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false && trim($val) !== '') {
            return trim($val);
        }
        if (!empty($_ENV[$key]) && trim((string) $_ENV[$key]) !== '') {
            return trim((string) $_ENV[$key]);
        }
        if (!empty($_SERVER[$key]) && trim((string) $_SERVER[$key]) !== '') {
            return trim((string) $_SERVER[$key]);
        }
        if (defined($key) && trim((string) constant($key)) !== '') {
            return trim((string) constant($key));
        }
    }
    return $default;
}

$defaultSystemMsg = 'Sen Kodpoint ekibi tarafından geliştirilen yapay zeka asistanısın. Kodpoint; web sitesi tasarımı ve kurulumu, yazılım destek hizmetleri, SEO, dijital pazarlama ve CRM çözümleri sunar. Kullanıcılara Türkçe, samimi, net ve yardımcı yanıtlar ver.';

$apiKey = getConfigValue(['GEMINI_API_KEY', 'GOOGLE_API_KEY'], '');
$model  = getConfigValue(['GEMINI_MODEL'], 'gemini-3.5-flash-lite');
$sysMsg = getConfigValue(['CHATBOT_SYSTEM_MSG'], $defaultSystemMsg);

$cumle = isset($_POST['soru']) ? trim((string) $_POST['soru']) : '';

if ($cumle === '') {
    echo 'Lütfen bir mesaj yazın.';
    exit;
}

if ($apiKey === '' || strpos($apiKey, 'YOUR') !== false) {
    error_log('[Kodpoint Chatbot] GEMINI_API_KEY tanımlı değil.');
    echo 'Yapay zeka servisi henüz yapılandırılmadı. Lütfen Vercel ortam değişkenlerine GEMINI_API_KEY ekleyin.';
    exit;
}

try {
    $chatBot = new ChatGPT($apiKey, $model, $sysMsg);
    $result = $chatBot->sendMessage($cumle);

    $httpCode = $result['http_code'] ?? 0;
    $decoded = json_decode($result['body'] ?? '', true);

    if ($httpCode === 200 && !empty($decoded['candidates'][0]['content']['parts'])) {
        $textParts = [];
        foreach ($decoded['candidates'][0]['content']['parts'] as $part) {
            if (!empty($part['thought'])) {
                continue;
            }
            if (isset($part['text'])) {
                $textParts[] = $part['text'];
            }
        }

        $reply = trim(implode("\n", $textParts));
        if ($reply !== '') {
            echo $reply;
            exit;
        }
    }

    $apiError = $decoded['error']['message'] ?? 'Bilinmeyen API yanıtı';
    error_log("[Kodpoint Chatbot] Gemini API Hatası (HTTP $httpCode): $apiError");

    if ($httpCode === 400 && stripos($apiError, 'API key') !== false) {
        echo 'API anahtarı geçersiz görünüyor. Lütfen GEMINI_API_KEY değerini kontrol edin.';
    } elseif ($httpCode === 429) {
        echo 'Şu anda yoğunluk nedeniyle yanıt veremiyorum. Lütfen birkaç saniye sonra tekrar deneyin.';
    } else {
        echo 'Üzgünüm, şu anda yanıt oluşturulamadı. Lütfen tekrar deneyin.';
    }
} catch (Throwable $e) {
    error_log('[Kodpoint Chatbot] İstisna: ' . $e->getMessage());
    echo 'Üzgünüm, sunucu bağlantısında geçici bir sorun oluştu. Lütfen tekrar deneyin.';
}
?>
