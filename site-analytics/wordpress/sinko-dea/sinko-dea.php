<?php
/**
 * Plugin Name: SINKO Дея
 * Description: Подключает чат Деи на витрине. Цены, остатки, тексты и заказы не меняет. Профиль сайта задаётся константой SINKO_DEA_PROFILE.
 * Version: 1.4.1
 * Author: SINKO STYLING
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/crm.php';
require_once __DIR__ . '/includes/engine.php';
require_once __DIR__ . '/includes/qualify.php';
require_once __DIR__ . '/includes/history.php';
require_once __DIR__ . '/includes/notify.php';
require_once __DIR__ . '/includes/report.php';

add_action('wp_enqueue_scripts', 'sinko_dea_enqueue');
add_action('rest_api_init', 'sinko_dea_register_routes');

function sinko_dea_enqueue() {
    $version = '1.4.1';
    $profile = sinko_dea_profile();
    wp_enqueue_style('sinko-dea', plugins_url('assets/widget.css', __FILE__), array(), $version);
    wp_enqueue_script('sinko-dea', plugins_url('assets/widget.js', __FILE__), array(), $version, true);
    wp_localize_script('sinko-dea', 'sinkoDea', array(
        'endpoint' => esc_url_raw(rest_url('sinko-dea/v1/message')),
        'speech' => esc_url_raw(rest_url('sinko-dea/v1/speech')),
        'speak' => esc_url_raw(rest_url('sinko-dea/v1/speak')),
        'invite' => $profile['invite'],
        'privacy' => esc_url_raw(get_privacy_policy_url()),
    ));
}

function sinko_dea_register_routes() {
    register_rest_route('sinko-dea/v1', '/message', array(
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'sinko_dea_rest_message',
    ));
    register_rest_route('sinko-dea/v1', '/speech', array(
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'sinko_dea_rest_speech',
    ));
    register_rest_route('sinko-dea/v1', '/speak', array(
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'sinko_dea_rest_speak',
    ));
    sinko_dea_register_crm_routes();
}

function sinko_dea_crm_rest_permission() {
    return sinko_dea_crm_can_manage();
}

function sinko_dea_register_crm_routes() {
    $auth = 'sinko_dea_crm_rest_permission';
    register_rest_route('sinko-dea/v1', '/crm/customers', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return array('customers' => sinko_dea_crm_list_customers(), 'stages' => sinko_dea_crm_stages());
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/customers/(?P<id>[A-Za-z0-9_\-]+)', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function ($request) {
            $card = sinko_dea_crm_get_customer((string) $request['id']);
            if (!$card) {
                return new WP_REST_Response(array('error' => 'not_found'), 404);
            }
            return array('customer' => $card);
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/customers/(?P<id>[A-Za-z0-9_\-]+)/stage', array(
        'methods' => 'POST',
        'permission_callback' => $auth,
        'callback' => function ($request) {
            $stage = (string) $request->get_param('stage');
            $moved = sinko_dea_move_lead_stage((string) $request['id'], $stage);
            if (empty($moved['ok'])) {
                return new WP_REST_Response(array('error' => isset($moved['reason']) ? $moved['reason'] : 'stage'), 400);
            }
            return $moved;
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/logs', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return array('logs' => sinko_dea_crm_list_logs());
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/analytics', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return sinko_dea_crm_analytics();
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/tasks', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return array('tasks' => sinko_dea_crm_list_tasks());
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/dialogs', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function ($request) {
            $session_id = (string) $request->get_param('session');
            if ($session_id !== '') {
                $dialog = sinko_dea_history_get($session_id);
                if (!$dialog) {
                    return new WP_REST_Response(array('error' => 'not_found'), 404);
                }
                return array('dialog' => $dialog);
            }
            return array('dialogs' => sinko_dea_history_list());
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/notify-log', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return array('log' => sinko_dea_notify_log_read(), 'mailbox' => sinko_dea_notify_mailbox());
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/notify-test', array(
        'methods' => 'POST',
        'permission_callback' => $auth,
        'callback' => function () {
            return sinko_dea_notify_send_test('тест');
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/daily-report', array(
        'methods' => 'GET',
        'permission_callback' => $auth,
        'callback' => function () {
            return sinko_dea_report_collect();
        },
    ));
    register_rest_route('sinko-dea/v1', '/crm/daily-report', array(
        'methods' => 'POST',
        'permission_callback' => $auth,
        'callback' => function ($request) {
            $test = (string) $request->get_param('test') !== '0';
            return sinko_dea_report_send('', array('test' => $test));
        },
    ));
}

function sinko_dea_speech_rate_ok() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
    $key = 'sinko_dea_voice_' . md5($ip);
    $hits = (int) get_transient($key);
    if ($hits > 30) {
        return false;
    }
    set_transient($key, $hits + 1, 10 * MINUTE_IN_SECONDS);
    return true;
}

function sinko_dea_rest_speech(WP_REST_Request $request) {
    if (!sinko_dea_speech_rate_ok()) {
        return new WP_REST_Response(array('error' => 'rate'), 429);
    }
    $payload = $request->get_json_params();
    $encoded = is_array($payload) && isset($payload['audio']) ? (string) $payload['audio'] : '';
    $pcm = base64_decode($encoded, true);
    if ($pcm === false) {
        return new WP_REST_Response(array('error' => 'audio'), 400);
    }
    $result = sinko_dea_speech_transcribe($pcm);
    if ($result['error'] !== '') {
        return new WP_REST_Response(array(
            'error' => $result['error'],
            'status' => $result['status'],
        ), $result['error'] === 'short' || $result['error'] === 'large' ? 400 : 200);
    }
    return array(
        'text' => $result['text'],
        'status' => $result['status'],
    );
}

function sinko_dea_rest_speak(WP_REST_Request $request) {
    if (!sinko_dea_speech_rate_ok()) {
        return new WP_REST_Response(array('error' => 'rate'), 429);
    }
    $text = trim((string) $request->get_param('text'));
    $result = sinko_dea_speech_synthesize($text);
    $transport = sinko_dea_speech_realtime_available();
    if ($result['error'] !== '') {
        return new WP_REST_Response(array(
            'error' => $result['error'],
            'status' => $result['status'],
            'transport' => $result['transport'],
            'realtime' => $transport,
        ), 200);
    }
    return array(
        'audio' => $result['audio'],
        'voice' => $result['voice'],
        'transport' => $result['transport'],
        'status' => $result['status'],
        'realtime' => $transport,
    );
}

function sinko_dea_bitrix_webhook() {
    return '';
}

function sinko_dea_bitrix_enabled() {
    return false;
}

function sinko_dea_make_crm() {
    return new Sinko_Dea_Own_Crm();
}

class Sinko_Dea_Maat_Inbox {
    public function submit($lead) {
        $record = array(
            'id' => 'dea-' . md5($lead['key'] . '|' . gmdate('YmdHis')),
            'externalId' => 'dea:' . $lead['key'],
            'receivedAt' => gmdate('c'),
            'name' => $lead['name'],
            'phone' => $lead['phone'],
            'email' => $lead['email'],
            'channel' => 'site-chat',
            'source' => 'site',
            'referrer' => 'dea',
            'request' => 'Заявка с maat-impera.ru. ' . $lead['positions'],
            'review' => 'inbox',
            'reviewReason' => 'Заявка Деи с maat-impera.ru',
        );
        $stored = maat_wl_store_new($record, 'dea');
        if (!is_array($stored) || empty($stored['lead']) || !is_array($stored['lead'])) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'add_failed', 'via' => 'maat');
        }
        $created = !empty($stored['created']);
        return array(
            'recorded' => true,
            'duplicate' => !$created,
            'reason' => $created ? 'recorded' : 'duplicate',
            'via' => 'maat',
        );
    }
}

class Sinko_Dea_Option_Attempts {
    public function bump($key) {
        $data = get_option('sinko_dea_attempts', array());
        if (!is_array($data)) {
            $data = array();
        }
        $data[$key] = (isset($data[$key]) ? (int) $data[$key] : 0) + 1;
        if (get_option('sinko_dea_attempts', null) === null) {
            add_option('sinko_dea_attempts', $data, '', false);
        } else {
            update_option('sinko_dea_attempts', $data, false);
        }
        return $data[$key];
    }
}

function sinko_dea_catalog() {
    $profile = sinko_dea_profile();
    $cache_key = 'sinko_dea_catalog_v1_' . $profile['id'];
    $cached = get_transient($cache_key);
    if (is_array($cached) && empty($cached['error']) && !empty($cached['sinko'])) {
        return $cached;
    }
    if ($profile['id'] === 'maat') {
        $products = sinko_dea_fetch_products($profile['origin']);
        if (!is_array($products) || !$products) {
            return array('sinko' => array(), 'maat' => array(), 'error' => true);
        }
        $catalog = array('sinko' => $products, 'maat' => $products, 'error' => false);
        if ($products) {
            set_transient($cache_key, $catalog, 10 * MINUTE_IN_SECONDS);
        }
        return $catalog;
    }
    $sinko = sinko_dea_fetch_products('https://sinkostyling.ru');
    $maat = sinko_dea_fetch_products('https://maat-impera.ru');
    $catalog = array('sinko' => is_array($sinko) ? $sinko : array(), 'maat' => is_array($maat) ? $maat : array(), 'error' => !is_array($sinko));
    if (is_array($sinko) && $sinko) {
        set_transient($cache_key, $catalog, 10 * MINUTE_IN_SECONDS);
    }
    return $catalog;
}

function sinko_dea_memory_token() {
    $token = isset($_COOKIE['sinko_dea_memory']) ? (string) $_COOKIE['sinko_dea_memory'] : '';
    return preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
}

function sinko_dea_memory_key($token) {
    return 'sinko_dea_mem_' . hash_hmac('sha256', $token, wp_salt('auth'));
}

function sinko_dea_memory_cookie($token, $expires) {
    if (!is_ssl() || headers_sent()) {
        return false;
    }
    return setcookie('sinko_dea_memory', $token, array(
        'expires' => $expires, 'path' => '/', 'secure' => true,
        'httponly' => true, 'samesite' => 'Strict',
    ));
}

function sinko_dea_memory_forget() {
    $token = sinko_dea_memory_token();
    if ($token !== '') {
        delete_transient(sinko_dea_memory_key($token));
    }
    sinko_dea_memory_cookie('', time() - 3600);
}

function sinko_dea_memory_load($state) {
    $token = sinko_dea_memory_token();
    $profile = $token === '' ? false : get_transient(sinko_dea_memory_key($token));
    if (is_array($profile)) {
        $state['saved_contact'] = array_intersect_key($profile, array_flip(array('name','surname','phone','email')));
    }
    return $state;
}

function sinko_dea_memory_save($state) {
    if (empty($state['remember_customer']) || empty($state['crm_consent']) || empty($state['lead_recorded']) || !is_ssl()) {
        return;
    }
    $token = sinko_dea_memory_token();
    if ($token === '') {
        $token = bin2hex(random_bytes(32));
    }
    if (!sinko_dea_memory_cookie($token, time() + 30 * DAY_IN_SECONDS)) {
        return;
    }
    $profile = array();
    foreach (array('name','surname','phone','email') as $field) {
        $profile[$field] = isset($state[$field]) ? (string) $state[$field] : '';
    }
    set_transient(sinko_dea_memory_key($token), $profile, 30 * DAY_IN_SECONDS);
}

function sinko_dea_rest_message(WP_REST_Request $request) {
    $text = trim((string) $request->get_param('text'));
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    $sid = (string) $request->get_param('session');
    if (!preg_match('/^[a-f0-9]{32}$/D', $sid)) { $sid = ''; }
    if ($length > 1000 || ($text === '' && $sid !== '')) {
        return new WP_REST_Response(array('error' => 'empty'), 400);
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
    $rate_key = 'sinko_dea_rl_' . md5($ip);
    $hits = (int) get_transient($rate_key);
    if ($hits > 40) {
        return new WP_REST_Response(array('error' => 'rate'), 429);
    }
    set_transient($rate_key, $hits + 1, 10 * MINUTE_IN_SECONDS);

    $state = $sid === '' ? false : get_transient('sinko_dea_s_' . $sid);
    if (!is_array($state)) {
        $sid = bin2hex(random_bytes(16));
        $state = sinko_dea_memory_load(sinko_dea_initial_state());
    }
    $state['session_id'] = $sid;
    if (preg_match('/^забудь мои контактные данные[.!]?$/ui', $text)) {
        sinko_dea_memory_forget();
        delete_transient('sinko_dea_s_' . $sid);
        return array('session' => '', 'messages' => array('Контакты забыты в этом браузере. Ранее отправленные заявки остаются в CRM.'), 'suggestions' => array(), 'products' => array(), 'form' => array(), 'source' => 'scenario');
    }
    $catalog = sinko_dea_catalog();
    $context = array(
        'sinko' => $catalog['sinko'],
        'maat' => $catalog['maat'],
        'catalog_error' => !empty($catalog['error']),
        'crm' => sinko_dea_make_crm(),
        'attempts' => new Sinko_Dea_Option_Attempts(),
        'prices' => sinko_dea_approved_prices(__DIR__ . '/wholesale-prices.json'),
    );
    $llm = sinko_dea_llm_connect();
    if ($llm) {
        $context['llm'] = $llm;
    }
    $out = sinko_dea_turn($state, $text, $context);
    if (function_exists('sinko_dea_history_record_turn')) {
        sinko_dea_history_record_turn($sid, $text, isset($out['messages']) ? $out['messages'] : array(), isset($out['state']) ? $out['state'] : $state);
    }
    set_transient('sinko_dea_s_' . $sid, $out['state'], 12 * HOUR_IN_SECONDS);
    if (empty($state['lead_recorded']) && !empty($out['state']['lead_recorded'])) {
        sinko_dea_memory_save($out['state']);
    }
    $source = isset($out['source']) ? $out['source'] : 'scenario';
    $diagnostics = isset($out['diagnostics']) && is_array($out['diagnostics'])
        ? $out['diagnostics']
        : sinko_dea_diagnostics($source, false, null);
    $diagnostics['source'] = $source;
    sinko_dea_trace($diagnostics);
    $response = array(
        'session' => $sid,
        'messages' => $out['messages'],
        'suggestions' => $out['suggestions'],
        'products' => $out['products'],
        'form' => isset($out['form']) ? $out['form'] : array(),
        'formKind' => isset($out['formKind']) ? $out['formKind'] : '',
        'formAction' => isset($out['formAction']) ? $out['formAction'] : '',
        'formDefaults' => isset($out['formDefaults']) && is_array($out['formDefaults']) ? $out['formDefaults'] : array(),
        'source' => $source,
        'diagnostics' => $diagnostics,
    );
    if (!empty($out['hold'])) {
        $response['hold'] = true;
        $response['contact_url'] = isset($out['contact_url']) ? $out['contact_url'] : '';
    }
    return $response;
}
