<?php
/**
 * Plugin Name: MAAT Dea CRM
 * Description: Закрытый REST собственной CRM Деи. Данные лежат в опции maat_dea_crm_v1, той же схеме, что пишет плагин sinko-dea.
 * Version: 1.0.0
 * Author: MA Distribution
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('maat_dea_crm_option')) {

function maat_dea_crm_option() {
    return 'maat_dea_crm_v1';
}

function maat_dea_crm_can() {
    return current_user_can('manage_options');
}

function maat_dea_crm_stages() {
    return array(
        '01_new' => '01 Новый диалог',
        '02_need' => '02 Потребность выявлена',
        '03_interested' => '03 Клиент заинтересован',
        '04_contact_received' => '04 Контакт получен',
        '05_qualified' => '05 Клиент квалифицирован',
        '06_offer' => '06 Коммерческое предложение или подборка предоставлены',
        '07_awaiting' => '07 Ожидается решение клиента',
        '08_ordered' => '08 Заказ оформлен',
        '09_purchased' => '09 Покупка совершена',
        '10_repeat' => '10 Повторная продажа',
        'contact_missing' => 'Контакт не получен',
        'nurture' => 'Отложенный спрос',
        'refused_contact' => 'Отказ клиента',
        'manager_help' => 'Требуется помощь менеджера',
        'needs_manual_review' => 'Нужна ручная проверка',
        'lost' => 'Отказ клиента',
    );
}

function maat_dea_crm_stage_alias($stage) {
    $aliases = array(
        'new' => '01_new',
        'consulting' => '02_need',
        'need' => '02_need',
        'interested' => '03_interested',
        'contact_requested' => '03_interested',
        'contact_received' => '04_contact_received',
        'qualified' => '05_qualified',
        'manager' => 'manager_help',
        'proposal' => '06_offer',
        'offer' => '06_offer',
        'negotiation' => '07_awaiting',
        'awaiting' => '07_awaiting',
        'ordered' => '08_ordered',
        'won' => '09_purchased',
        'purchased' => '09_purchased',
        'repeat' => '10_repeat',
    );
    $stage = (string) $stage;
    if (isset($aliases[$stage])) {
        return $aliases[$stage];
    }
    $stages = maat_dea_crm_stages();
    return isset($stages[$stage]) ? $stage : '';
}

function maat_dea_crm_read() {
    $stored = get_option(maat_dea_crm_option(), array());
    if (!is_array($stored)) {
        $stored = array();
    }
    foreach (array('customers', 'sessions', 'tasks', 'function_logs') as $key) {
        if (!isset($stored[$key]) || !is_array($stored[$key])) {
            $stored[$key] = array();
        }
    }
    $stored['schemaVersion'] = 1;
    $stored['seq'] = isset($stored['seq']) ? (int) $stored['seq'] : 1;
    return $stored;
}

function maat_dea_crm_write($store) {
    if (get_option(maat_dea_crm_option(), null) === null) {
        add_option(maat_dea_crm_option(), $store, '', false);
        return;
    }
    update_option(maat_dea_crm_option(), $store, false);
}

function maat_dea_crm_analytics($store) {
    $by_stage = array();
    foreach (array_keys(maat_dea_crm_stages()) as $stage) {
        $by_stage[$stage] = 0;
    }
    $by_temp = array('hot' => 0, 'warm' => 0, 'cold' => 0);
    $review = 0;
    foreach ($store['customers'] as $customer) {
        if (!is_array($customer)) {
            continue;
        }
        $stage = isset($customer['stage']) ? $customer['stage'] : '';
        if (!isset($by_stage[$stage])) {
            $by_stage[$stage] = 0;
        }
        $by_stage[$stage]++;
        $temp = isset($customer['temperature']) ? $customer['temperature'] : 'cold';
        if (!isset($by_temp[$temp])) {
            $by_temp[$temp] = 0;
        }
        $by_temp[$temp]++;
        if ((isset($customer['status']) && $customer['status'] === 'needs_manual_review') || $stage === 'needs_manual_review') {
            $review++;
        }
    }
    $open = 0;
    foreach ($store['tasks'] as $task) {
        if (is_array($task) && (isset($task['status']) ? $task['status'] : '') === 'open') {
            $open++;
        }
    }
    return array(
        'customers' => count($store['customers']),
        'sessions' => count($store['sessions']),
        'tasks_open' => $open,
        'logs' => count($store['function_logs']),
        'needs_manual_review' => $review,
        'by_stage' => $by_stage,
        'by_temperature' => $by_temp,
    );
}

add_action('rest_api_init', function () {
    register_rest_route('maat/v1', '/dea-crm/customers', array(
        'methods' => 'GET',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function () {
            $store = maat_dea_crm_read();
            return array('customers' => array_values($store['customers']), 'stages' => maat_dea_crm_stages());
        },
    ));
    register_rest_route('maat/v1', '/dea-crm/customers/(?P<id>[A-Za-z0-9_\-]+)', array(
        'methods' => 'GET',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function (WP_REST_Request $request) {
            $store = maat_dea_crm_read();
            $id = (string) $request['id'];
            if (empty($store['customers'][$id])) {
                return new WP_Error('maat_dea_crm_missing', 'Карточка не найдена.', array('status' => 404));
            }
            return array('customer' => $store['customers'][$id]);
        },
    ));
    register_rest_route('maat/v1', '/dea-crm/customers/(?P<id>[A-Za-z0-9_\-]+)/stage', array(
        'methods' => 'POST',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function (WP_REST_Request $request) {
            $store = maat_dea_crm_read();
            $id = (string) $request['id'];
            $stage = maat_dea_crm_stage_alias((string) $request->get_param('stage'));
            if ($stage === '' || empty($store['customers'][$id])) {
                return new WP_Error('maat_dea_crm_stage', 'Стадию сохранить нельзя.', array('status' => 400));
            }
            $from = isset($store['customers'][$id]['stage']) ? $store['customers'][$id]['stage'] : '';
            $store['customers'][$id]['stage'] = $stage;
            $store['customers'][$id]['updated_at'] = gmdate('c');
            $history = isset($store['customers'][$id]['history']) && is_array($store['customers'][$id]['history']) ? $store['customers'][$id]['history'] : array();
            $history[] = array('at' => gmdate('c'), 'kind' => 'stage', 'from' => $from, 'to' => $stage);
            $store['customers'][$id]['history'] = array_slice($history, -40);
            maat_dea_crm_write($store);
            return array('ok' => true, 'customer' => $store['customers'][$id]);
        },
    ));
    register_rest_route('maat/v1', '/dea-crm/logs', array(
        'methods' => 'GET',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function () {
            $store = maat_dea_crm_read();
            return array('logs' => array_values($store['function_logs']));
        },
    ));
    register_rest_route('maat/v1', '/dea-crm/analytics', array(
        'methods' => 'GET',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function () {
            return maat_dea_crm_analytics(maat_dea_crm_read());
        },
    ));
    register_rest_route('maat/v1', '/dea-crm/tasks', array(
        'methods' => 'GET',
        'permission_callback' => 'maat_dea_crm_can',
        'callback' => function () {
            $store = maat_dea_crm_read();
            return array('tasks' => array_values($store['tasks']));
        },
    ));
});

}
