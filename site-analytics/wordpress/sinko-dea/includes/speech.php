<?php
/**
 * Голос Деи. Ключ Яндекса остаётся на сервере.
 * Запись с телефона приходит как LPCM 16 кГц: его понимают и iPhone, и Android.
 * Живой поток Speech TTS — двусторонний gRPC. На этом хостинге расширения grpc нет,
 * поэтому озвучка идёт обычным запросом SpeechKit REST.
 */

function sinko_dea_speech_limits() {
    return array(
        'max_bytes' => 640000,
        'min_bytes' => 3200,
        'max_text' => 900,
    );
}

function sinko_dea_speech_plain($text) {
    $text = sinko_dea_canonical_product_names($text);
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    $text = preg_replace('#https?://\S+#u', 'ссылка под сообщением', $text);
    $text = str_replace('₽', ' рублей', $text);
    $spoken = array(
        '/\bFM\s*-?\s*FREE\b/ui' => 'эф эм фри',
        '/\bFM\s*-?\s*4\s*%/ui' => 'эф эм четыре процента',
        '/\bFM\s*4\b/ui' => 'эф эм четыре',
        '/SINKO(?:\s+STYLING)?/ui' => 'Синко',
        '/Brazilian/ui' => 'бразильский',
        '/Keratin/ui' => 'кератин',
        '/Treatment/ui' => 'состав',
        '/Botox/ui' => 'ботокс',
        '/Protein/ui' => 'протеин',
    );
    foreach ($spoken as $pattern => $russian) {
        $text = preg_replace($pattern, $russian, $text);
    }
    $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '', $text);
    $text = preg_replace('/(?:\+7|8|7)[\s\-(]*\d{3}[\s\-)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/u', '', $text);
    $limit = sinko_dea_speech_limits()['max_text'];
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $limit) {
        $text = mb_substr($text, 0, $limit, 'UTF-8');
    } elseif (strlen($text) > $limit) {
        $text = substr($text, 0, $limit);
    }
    return trim($text);
}

function sinko_dea_speech_pcm_error($pcm) {
    $limits = sinko_dea_speech_limits();
    $size = strlen((string) $pcm);
    if ($size < $limits['min_bytes']) {
        return 'short';
    }
    if ($size > $limits['max_bytes']) {
        return 'large';
    }
    return '';
}

function sinko_dea_speech_realtime_available() {
    return array(
        'available' => false,
        'reason' => extension_loaded('grpc') ? 'grpc-stream-not-used' : 'php-grpc-missing',
        'transport' => 'rest-v1',
        'voice' => 'alena',
    );
}

function sinko_dea_speech_request($url, $body, $content_type) {
    $config = sinko_dea_llm_config();
    if ($config['key'] === '' || !function_exists('curl_init')) {
        return array('status' => 0, 'body' => '', 'error' => 'unconfigured');
    }
    $headers = array(
        'Authorization: Api-Key ' . $config['key'],
        'Accept: application/json',
        'Content-Type: ' . $content_type,
    );
    if (!empty($config['folder'])) {
        $headers[] = 'x-folder-id: ' . $config['folder'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
    ));
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false) {
        return array('status' => 0, 'body' => '', 'error' => 'timeout');
    }
    return array('status' => $status, 'body' => (string) $response, 'error' => '');
}

function sinko_dea_speech_transcribe($pcm) {
    $problem = sinko_dea_speech_pcm_error($pcm);
    if ($problem !== '') {
        return array('text' => '', 'error' => $problem, 'status' => 0);
    }
    $url = 'https://stt.api.cloud.yandex.net/speech/v1/stt:recognize?lang=ru-RU&format=lpcm&sampleRateHertz=16000';
    $result = sinko_dea_speech_request($url, $pcm, 'application/octet-stream');
    if ($result['error'] !== '') {
        return array('text' => '', 'error' => $result['error'], 'status' => $result['status']);
    }
    $decoded = json_decode($result['body'], true);
    if ($result['status'] < 200 || $result['status'] >= 300 || !is_array($decoded)) {
        $error = $result['status'] === 403 ? 'forbidden' : 'provider';
        return array('text' => '', 'error' => $error, 'status' => $result['status']);
    }
    $text = isset($decoded['result']) ? trim((string) $decoded['result']) : '';
    if ($text === '') {
        return array('text' => '', 'error' => 'empty', 'status' => $result['status']);
    }
    return array('text' => $text, 'error' => '', 'status' => $result['status']);
}

function sinko_dea_speech_synthesize($text) {
    $plain = sinko_dea_speech_plain($text);
    if ($plain === '') {
        return array('audio' => '', 'error' => 'empty', 'status' => 0, 'transport' => 'rest-v1', 'voice' => 'alena');
    }
    $config = sinko_dea_llm_config();
    $fields = array(
        'text' => $plain,
        'lang' => 'ru-RU',
        'voice' => 'alena',
        'format' => 'mp3',
        'speed' => '1.0',
    );
    if (!empty($config['folder'])) {
        $fields['folderId'] = $config['folder'];
    }
    $result = sinko_dea_speech_request(
        'https://tts.api.cloud.yandex.net/speech/v1/tts:synthesize',
        http_build_query($fields),
        'application/x-www-form-urlencoded'
    );
    if ($result['error'] !== '') {
        return array('audio' => '', 'error' => $result['error'], 'status' => $result['status'], 'transport' => 'rest-v1', 'voice' => 'alena');
    }
    if ($result['status'] < 200 || $result['status'] >= 300 || strlen($result['body']) < 64) {
        $error = $result['status'] === 403 ? 'forbidden' : 'provider';
        return array('audio' => '', 'error' => $error, 'status' => $result['status'], 'transport' => 'rest-v1', 'voice' => 'alena');
    }
    return array(
        'audio' => base64_encode($result['body']),
        'error' => '',
        'status' => $result['status'],
        'transport' => 'rest-v1',
        'voice' => 'alena',
    );
}
