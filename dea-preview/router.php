<?php

require_once dirname(__DIR__) . '/sinko-dea/includes/engine.php';

$uri = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$root = dirname(__DIR__);

if ($uri === '/widget.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    readfile($root . '/sinko-dea/assets/widget.js');
    exit;
}
if ($uri === '/widget.css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile($root . '/sinko-dea/assets/widget.css');
    exit;
}
if ($uri === '/api/message' && $method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $payload = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload = array();
    }
    $text = trim(isset($payload['text']) ? (string) $payload['text'] : '');
    $dir = sys_get_temp_dir() . '/sinko-dea-preview';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $sid = preg_replace('/[^a-zA-Z0-9]/', '', isset($payload['session']) ? (string) $payload['session'] : '');
    $session_path = $dir . '/session-' . $sid . '.json';
    if (strlen($sid) < 16 || !is_file($session_path)) {
        $sid = bin2hex(random_bytes(16));
        $state = sinko_dea_initial_state();
    } else {
        $state = json_decode((string) file_get_contents($session_path), true);
        if (!is_array($state)) {
            $state = sinko_dea_initial_state();
        }
    }
    $catalog_path = $dir . '/catalog.json';
    if (is_file($catalog_path) && (time() - filemtime($catalog_path)) < 600) {
        $catalog = json_decode((string) file_get_contents($catalog_path), true);
    } else {
        $catalog = array(
            'sinko' => sinko_dea_fetch_products('https://sinkostyling.ru'),
            'maat' => sinko_dea_fetch_products('https://maat-impera.ru'),
        );
        if (!empty($catalog['sinko'])) {
            file_put_contents($catalog_path, json_encode($catalog, JSON_UNESCAPED_UNICODE));
        }
    }
    if (!is_array($catalog)) {
        $catalog = array('sinko' => array(), 'maat' => array());
    }
    $out = sinko_dea_turn($state, $text, array(
        'sinko' => isset($catalog['sinko']) ? $catalog['sinko'] : array(),
        'maat' => isset($catalog['maat']) ? $catalog['maat'] : array(),
        'crm' => new Sinko_Dea_Disabled_Crm(),
        'attempts' => new Sinko_Dea_File_Attempts($dir . '/attempts.json'),
        'prices' => array(),
    ));
    file_put_contents($dir . '/session-' . $sid . '.json', json_encode($out['state'], JSON_UNESCAPED_UNICODE));
    echo json_encode(array(
        'session' => $sid,
        'messages' => $out['messages'],
        'suggestions' => $out['suggestions'],
        'products' => $out['products'],
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/index.html');
