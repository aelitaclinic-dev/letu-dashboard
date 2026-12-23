<?php
/**
 * Plugin Name: SINKO Дея
 * Description: Подключает чат Деи на витрине. Цены, остатки, тексты и заказы не меняет.
 * Version: 1.0.1
 * Author: SINKO STYLING
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/engine.php';

add_action('wp_enqueue_scripts', 'sinko_dea_enqueue');
add_action('rest_api_init', 'sinko_dea_register_routes');

function sinko_dea_enqueue() {
    $version = '1.0.1';
    wp_enqueue_style('sinko-dea', plugins_url('assets/widget.css', __FILE__), array(), $version);
    wp_enqueue_script('sinko-dea', plugins_url('assets/widget.js', __FILE__), array(), $version, true);
    wp_localize_script('sinko-dea', 'sinkoDea', array(
        'endpoint' => esc_url_raw(rest_url('sinko-dea/v1/message')),
    ));
}

function sinko_dea_register_routes() {
    register_rest_route('sinko-dea/v1', '/message', array(
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'sinko_dea_rest_message',
    ));
}

function sinko_dea_make_crm() {
    $hook = '';
    if (defined('SINKO_DEA_BITRIX_CRM_WEBHOOK')) {
        $hook = trim((string) SINKO_DEA_BITRIX_CRM_WEBHOOK);
    }
    if ($hook === '') {
        $from_env = getenv('SINKO_DEA_BITRIX_CRM_WEBHOOK');
        $hook = $from_env ? trim((string) $from_env) : '';
    }
    if ($hook === '') {
        return new Sinko_Dea_Disabled_Crm();
    }
    return new Sinko_Dea_Bitrix_Crm($hook);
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
    $cached = get_transient('sinko_dea_catalog_v1');
    if (is_array($cached) && !empty($cached['sinko'])) {
        return $cached;
    }
    $sinko = sinko_dea_fetch_products('https://sinkostyling.ru');
    $maat = sinko_dea_fetch_products('https://maat-impera.ru');
    $catalog = array('sinko' => $sinko, 'maat' => $maat);
    if ($sinko) {
        set_transient('sinko_dea_catalog_v1', $catalog, 10 * MINUTE_IN_SECONDS);
    }
    return $catalog;
}

function sinko_dea_rest_message(WP_REST_Request $request) {
    $text = trim((string) $request->get_param('text'));
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($text === '' || $length > 1000) {
        return new WP_REST_Response(array('error' => 'empty'), 400);
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
    $rate_key = 'sinko_dea_rl_' . md5($ip);
    $hits = (int) get_transient($rate_key);
    if ($hits > 40) {
        return new WP_REST_Response(array('error' => 'rate'), 429);
    }
    set_transient($rate_key, $hits + 1, 10 * MINUTE_IN_SECONDS);

    $sid = preg_replace('/[^a-zA-Z0-9]/', '', (string) $request->get_param('session'));
    if (strlen($sid) < 16) {
        $sid = bin2hex(random_bytes(16));
        $state = sinko_dea_initial_state();
    } else {
        $state = get_transient('sinko_dea_s_' . $sid);
        if (!is_array($state)) {
            $state = sinko_dea_initial_state();
        }
    }
    $catalog = sinko_dea_catalog();
    $out = sinko_dea_turn($state, $text, array(
        'sinko' => $catalog['sinko'],
        'maat' => $catalog['maat'],
        'crm' => sinko_dea_make_crm(),
        'attempts' => new Sinko_Dea_Option_Attempts(),
        'prices' => sinko_dea_approved_prices(__DIR__ . '/wholesale-prices.json'),
    ));
    set_transient('sinko_dea_s_' . $sid, $out['state'], 12 * HOUR_IN_SECONDS);
    return array(
        'session' => $sid,
        'messages' => $out['messages'],
        'suggestions' => $out['suggestions'],
        'products' => $out['products'],
    );
}
