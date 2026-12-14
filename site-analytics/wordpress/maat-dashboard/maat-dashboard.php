<?php
/**
 * Plugin Name: MAAT Dashboard Store
 * Description: Закрытый дашборд на /dashboard/. Закупки, прямые заказы и правки расходов хранятся на сервере после входа. На сайте этот файл подключён сниппетом, второй раз плагин включать не нужно.
 * Version: 1.0.0
 * Author: MA Distribution
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('maat_dash_can')) {

function maat_dash_can() {
    return current_user_can('manage_options');
}

function maat_dash_book($orders = array(), $movements = array()) {
    return array(
        'schemaVersion' => 1,
        'orders' => array_values($orders),
        'movements' => array_values($movements),
        'updatedAt' => null,
    );
}

function maat_dash_collection($name) {
    $stored = get_option($name);
    if (!is_array($stored)) {
        $stored = array('revision' => 0, 'updatedAt' => null);
    }
    $stored['revision'] = isset($stored['revision']) ? (int) $stored['revision'] : 0;
    return $stored;
}

function maat_dash_purchases() {
    $stored = maat_dash_collection('maat_dash_purchases');
    if (empty($stored['book']) || !is_array($stored['book'])) {
        $stored['book'] = maat_dash_book();
    }
    if (!isset($stored['book']['orders']) || !is_array($stored['book']['orders'])) {
        $stored['book']['orders'] = array();
    }
    if (!isset($stored['book']['movements']) || !is_array($stored['book']['movements'])) {
        $stored['book']['movements'] = array();
    }
    return $stored;
}

function maat_dash_direct() {
    $stored = maat_dash_collection('maat_dash_direct');
    if (empty($stored['book']) || !is_array($stored['book'])) {
        $stored['book'] = array('schemaVersion' => 1, 'orders' => array(), 'updatedAt' => null);
    }
    if (!isset($stored['book']['orders']) || !is_array($stored['book']['orders'])) {
        $stored['book']['orders'] = array();
    }
    return $stored;
}

function maat_dash_expenses() {
    $stored = maat_dash_collection('maat_dash_expenses');
    if (!isset($stored['records']) || !is_array($stored['records'])) {
        $stored['records'] = array();
    }
    return $stored;
}

function maat_dash_id($value) {
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || strlen($value) > 160) {
        return '';
    }
    return $value;
}

function maat_dash_fingerprint($value) {
    if (is_array($value)) {
        if (array_keys($value) === range(0, count($value) - 1)) {
            $parts = array();
            foreach ($value as $item) {
                $parts[] = maat_dash_fingerprint($item);
            }
            return '[' . implode(',', $parts) . ']';
        }
        $clean = $value;
        unset($clean['_sharedBase'], $clean['updatedAt']);
        ksort($clean);
        $parts = array();
        foreach ($clean as $key => $item) {
            $parts[] = json_encode((string) $key) . ':' . maat_dash_fingerprint($item);
        }
        return '{' . implode(',', $parts) . '}';
    }
    return wp_json_encode($value);
}

function maat_dash_brief($row) {
    if (!is_array($row)) {
        return '';
    }
    $parts = array();
    $labels = array(
        'received' => 'На складе',
        'transit' => 'В пути',
        'planned' => 'Запланировано',
        'unconfirmed' => 'Приёмка не подтверждена',
    );
    foreach (array('status', 'receivedDate', 'warehouse', 'date') as $field) {
        if (!empty($row[$field]) && is_string($row[$field])) {
            $parts[] = $labels[$row[$field]] ?? $row[$field];
        }
    }
    return implode(' · ', $parts);
}

function maat_dash_backup_purchases($stored) {
    if ((int) $stored['revision'] < 1 || get_option('maat_dash_purchases_backup')) {
        return;
    }
    update_option('maat_dash_purchases_backup', $stored, false);
}

function maat_dash_put_purchases($book, $expected) {
    $stored = maat_dash_purchases();
    if ((int) $stored['revision'] !== (int) $expected) {
        return new WP_Error('maat_dash_conflict', 'Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.', array('status' => 409));
    }
    if (!is_array($book) || (int) ($book['schemaVersion'] ?? 0) !== 1 || !is_array($book['orders'] ?? null) || !is_array($book['movements'] ?? null)) {
        return new WP_Error('maat_dash_book', 'Это не журнал закупок.', array('status' => 400));
    }
    if (count($book['orders']) > 10000 || count($book['movements']) > 30000) {
        return new WP_Error('maat_dash_book', 'Слишком много записей.', array('status' => 400));
    }
    $ids = array();
    foreach (array_merge($book['orders'], $book['movements']) as $row) {
        $id = is_array($row) ? maat_dash_id($row['id'] ?? '') : '';
        if ($id === '' || isset($ids[$id])) {
            return new WP_Error('maat_dash_book', 'Повторяется или пустой номер записи.', array('status' => 400));
        }
        $ids[$id] = true;
    }
    maat_dash_backup_purchases($stored);
    $stored['revision']++;
    $stored['updatedAt'] = gmdate('c');
    $book['updatedAt'] = $stored['updatedAt'];
    $book['schemaVersion'] = 1;
    $stored['book'] = $book;
    update_option('maat_dash_purchases', $stored, false);
    return $stored;
}

function maat_dash_merge_rows($rows, $incoming, &$added, &$skipped, &$conflicts) {
    $by_id = array();
    foreach ($rows as $row) {
        $id = is_array($row) ? maat_dash_id($row['id'] ?? '') : '';
        if ($id !== '') {
            $by_id[$id] = $row;
        }
    }
    foreach ($incoming as $row) {
        if (!is_array($row)) {
            continue;
        }
        $id = maat_dash_id($row['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $row['id'] = $id;
        unset($row['_sharedBase']);
        if (!isset($by_id[$id])) {
            $by_id[$id] = $row;
            $added[] = $id;
            continue;
        }
        if (maat_dash_fingerprint($by_id[$id]) === maat_dash_fingerprint($row)) {
            $skipped[] = $id;
            continue;
        }
        $conflicts[] = array(
            'id' => $id,
            'reference' => is_string($row['reference'] ?? null) ? $row['reference'] : $id,
            'server' => maat_dash_brief($by_id[$id]),
            'incoming' => maat_dash_brief($row),
        );
    }
    return array_values($by_id);
}

add_action('rest_api_init', function () {
    register_rest_route('maat/v1', '/dashboard/purchases', array(
        array(
            'methods' => 'GET',
            'permission_callback' => 'maat_dash_can',
            'callback' => function () {
                $stored = maat_dash_purchases();
                $conflicts = get_option('maat_dash_conflicts');
                return array(
                    'revision' => $stored['revision'],
                    'updatedAt' => $stored['updatedAt'],
                    'book' => $stored['book'],
                    'backup' => (bool) get_option('maat_dash_purchases_backup'),
                    'conflicts' => is_array($conflicts) ? $conflicts : array(),
                );
            },
        ),
        array(
            'methods' => 'PUT',
            'permission_callback' => 'maat_dash_can',
            'callback' => function (WP_REST_Request $request) {
                $body = $request->get_json_params();
                $saved = maat_dash_put_purchases(array(
                    'schemaVersion' => 1,
                    'orders' => is_array($body['orders'] ?? null) ? $body['orders'] : array(),
                    'movements' => is_array($body['movements'] ?? null) ? $body['movements'] : array(),
                ), $body['baseRevision'] ?? -1);
                if (is_wp_error($saved)) {
                    return $saved;
                }
                return array('revision' => $saved['revision'], 'updatedAt' => $saved['updatedAt']);
            },
        ),
    ));

    register_rest_route('maat/v1', '/dashboard/direct-orders', array(
        array(
            'methods' => 'GET',
            'permission_callback' => 'maat_dash_can',
            'callback' => function () {
                $stored = maat_dash_direct();
                return array('revision' => $stored['revision'], 'updatedAt' => $stored['updatedAt'], 'book' => $stored['book']);
            },
        ),
        array(
            'methods' => 'PUT',
            'permission_callback' => 'maat_dash_can',
            'callback' => function (WP_REST_Request $request) {
                $body = $request->get_json_params();
                $stored = maat_dash_direct();
                if ((int) $stored['revision'] !== (int) ($body['baseRevision'] ?? -1)) {
                    return new WP_Error('maat_dash_conflict', 'Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.', array('status' => 409));
                }
                $orders = is_array($body['orders'] ?? null) ? $body['orders'] : null;
                if ($orders === null || count($orders) > 10000) {
                    return new WP_Error('maat_dash_book', 'Это не журнал прямых заказов.', array('status' => 400));
                }
                $ids = array();
                foreach ($orders as $row) {
                    $id = is_array($row) ? maat_dash_id($row['id'] ?? '') : '';
                    if ($id === '' || isset($ids[$id])) {
                        return new WP_Error('maat_dash_book', 'Повторяется или пустой номер заказа.', array('status' => 400));
                    }
                    $ids[$id] = true;
                }
                $stored['revision']++;
                $stored['updatedAt'] = gmdate('c');
                $stored['book'] = array('schemaVersion' => 1, 'orders' => array_values($orders), 'updatedAt' => $stored['updatedAt']);
                update_option('maat_dash_direct', $stored, false);
                return array('revision' => $stored['revision'], 'updatedAt' => $stored['updatedAt']);
            },
        ),
    ));

    register_rest_route('maat/v1', '/dashboard/expenses', array(
        array(
            'methods' => 'GET',
            'permission_callback' => 'maat_dash_can',
            'callback' => function () {
                $stored = maat_dash_expenses();
                return array('revision' => $stored['revision'], 'updatedAt' => $stored['updatedAt'], 'records' => $stored['records']);
            },
        ),
        array(
            'methods' => 'PUT',
            'permission_callback' => 'maat_dash_can',
            'callback' => function (WP_REST_Request $request) {
                $body = $request->get_json_params();
                $stored = maat_dash_expenses();
                if ((int) $stored['revision'] !== (int) ($body['baseRevision'] ?? -1)) {
                    return new WP_Error('maat_dash_conflict', 'Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.', array('status' => 409));
                }
                $records = is_array($body['records'] ?? null) ? $body['records'] : null;
                if ($records === null || count($records) > 10000) {
                    return new WP_Error('maat_dash_book', 'Это не список расходов.', array('status' => 400));
                }
                $stored['revision']++;
                $stored['updatedAt'] = gmdate('c');
                $stored['records'] = array_values($records);
                update_option('maat_dash_expenses', $stored, false);
                return array('revision' => $stored['revision'], 'updatedAt' => $stored['updatedAt'], 'records' => $stored['records']);
            },
        ),
    ));

    register_rest_route('maat/v1', '/dashboard/migrate', array(
        'methods' => 'POST',
        'permission_callback' => 'maat_dash_can',
        'callback' => function (WP_REST_Request $request) {
            $body = $request->get_json_params();
            $collection = sanitize_key($body['collection'] ?? '');
            if ($collection === 'purchases') {
                $stored = maat_dash_purchases();
                $added = array();
                $skipped = array();
                $conflicts = array();
                $orders = maat_dash_merge_rows($stored['book']['orders'], is_array($body['orders'] ?? null) ? $body['orders'] : array(), $added, $skipped, $conflicts);
                $movements = maat_dash_merge_rows($stored['book']['movements'], is_array($body['movements'] ?? null) ? $body['movements'] : array(), $added, $skipped, $conflicts);
                if ($added) {
                    $saved = maat_dash_put_purchases(maat_dash_book($orders, $movements), $stored['revision']);
                    if (is_wp_error($saved)) {
                        return $saved;
                    }
                    $stored = $saved;
                }
                if ($conflicts) {
                    update_option('maat_dash_conflicts', $conflicts, false);
                }
                return array(
                    'revision' => $stored['revision'],
                    'added' => $added,
                    'skipped' => $skipped,
                    'conflicts' => $conflicts,
                    'book' => $stored['book'],
                );
            }
            if ($collection === 'direct-orders') {
                $stored = maat_dash_direct();
                $added = array();
                $skipped = array();
                $conflicts = array();
                $orders = maat_dash_merge_rows($stored['book']['orders'], is_array($body['orders'] ?? null) ? $body['orders'] : array(), $added, $skipped, $conflicts);
                if ($added) {
                    if ((int) $stored['revision'] > 0 && !get_option('maat_dash_direct_backup')) {
                        update_option('maat_dash_direct_backup', $stored, false);
                    }
                    $stored['revision']++;
                    $stored['updatedAt'] = gmdate('c');
                    $stored['book'] = array('schemaVersion' => 1, 'orders' => $orders, 'updatedAt' => $stored['updatedAt']);
                    update_option('maat_dash_direct', $stored, false);
                }
                return array('revision' => $stored['revision'], 'added' => $added, 'skipped' => $skipped, 'conflicts' => $conflicts, 'book' => $stored['book']);
            }
            if ($collection === 'expenses') {
                $stored = maat_dash_expenses();
                $added = array();
                $skipped = array();
                $conflicts = array();
                $records = maat_dash_merge_rows($stored['records'], is_array($body['records'] ?? null) ? $body['records'] : array(), $added, $skipped, $conflicts);
                if ($added) {
                    $stored['revision']++;
                    $stored['updatedAt'] = gmdate('c');
                    $stored['records'] = $records;
                    update_option('maat_dash_expenses', $stored, false);
                }
                return array('revision' => $stored['revision'], 'added' => $added, 'skipped' => $skipped, 'conflicts' => $conflicts, 'records' => $stored['records']);
            }
            return new WP_Error('maat_dash_collection', 'Неизвестный раздел.', array('status' => 400));
        },
    ));
});

function maat_dash_page_id() {
    $page = get_page_by_path('dashboard');
    return $page ? (int) $page->ID : 0;
}

function maat_dash_strip_menu($page_id) {
    if (!$page_id) {
        return;
    }
    $posts = get_posts(array(
        'post_type' => 'nav_menu_item',
        'post_status' => 'any',
        'numberposts' => 20,
        'meta_key' => '_menu_item_object_id',
        'meta_value' => (string) $page_id,
    ));
    foreach ($posts as $item) {
        if (get_post_meta($item->ID, '_menu_item_object', true) === 'page') {
            wp_delete_post($item->ID, true);
        }
    }
}

add_action('init', function () {
    $page_id = maat_dash_page_id();
    if ($page_id) {
        maat_dash_strip_menu($page_id);
    }
    if (get_option('maat_dash_page_ready')) {
        return;
    }
    if ($page_id) {
        update_option('maat_dash_page_ready', $page_id, false);
        return;
    }
    remove_action('transition_post_status', '_wp_auto_add_pages_to_menu', 10);
    $id = wp_insert_post(array(
        'post_title' => 'Дашборд',
        'post_name' => 'dashboard',
        'post_status' => 'publish',
        'post_type' => 'page',
        'post_content' => '[maat_dashboard]',
    ));
    add_action('transition_post_status', '_wp_auto_add_pages_to_menu', 10, 3);
    if ($id && !is_wp_error($id)) {
        update_option('maat_dash_page_ready', (int) $id, false);
        maat_dash_strip_menu((int) $id);
    }
}, 20);

add_action('wp_update_nav_menu_item', function ($menu_id, $item_id, $args) {
    $page_id = maat_dash_page_id();
    $object_id = isset($args['menu-item-object-id']) ? (int) $args['menu-item-object-id'] : 0;
    $object = isset($args['menu-item-object']) ? (string) $args['menu-item-object'] : '';
    if ($page_id && $object === 'page' && $object_id === $page_id) {
        wp_delete_post((int) $item_id, true);
    }
}, 20, 3);

function maat_dash_document() {
    $origin = 'https://aelitaclinic-dev.github.io/letu-dashboard/';
    $version = '20261202-server';
    $settings = wp_json_encode(array(
        'purchases' => rest_url('maat/v1/dashboard/purchases'),
        'directOrders' => rest_url('maat/v1/dashboard/direct-orders'),
        'expenses' => rest_url('maat/v1/dashboard/expenses'),
        'migrate' => rest_url('maat/v1/dashboard/migrate'),
        'leads' => rest_url('maat/v1/wholesale-leads'),
        'deaCrm' => rest_url('maat/v1/dea-crm'),
        'rest_url' => rest_url(),
        'nonce' => wp_create_nonce('wp_rest'),
        'origin' => $origin,
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>MA Distribution — дашборд</title>';
    echo '<link rel="stylesheet" href="' . esc_url($origin . 'app.css?v=20261119-site') . '">';
    echo '<link rel="stylesheet" href="' . esc_url($origin . 'purchases.css?v=20261128-leads-review') . '">';
    echo '<link rel="stylesheet" href="' . esc_url($origin . 'ozon.css?v=20261116-ozon-ooo') . '">';
    echo '</head><body><header class="top"><h1><a class="brand-home" href="#overview">MA Distribution</a></h1><p id="page-context">Закрытый дашборд</p></header>';
    echo '<nav class="market-nav" aria-label="Площадки"><a href="#overview">Обзор бизнеса</a><a href="#letu">Л’Этуаль</a><a href="#wb/all/summary">Wildberries</a><a href="#ozon/all/summary">Ozon</a><a href="#purchases">Закупки и склад</a><a href="#unit">Юнит-экономика</a><a href="#bank/ooo">Банк ООО</a><a href="#expenses">Расходы ИП / ООО</a><a href="#leads">Оптовые заявки</a><a href="#site">Сайт</a><a href="#dea">DE — ДЕЯ</a></nav>';
    echo '<nav class="menu" aria-label="Разделы Л’Этуаль" hidden><a class="on" href="#letu">Сводка</a><a href="#year">Месяцы</a><a href="#profit">Прибыль</a><a href="#unit">Юнит-экономика</a><a href="#stock">Остатки</a></nav>';
    echo '<main id="top"><details class="fold" id="freshness"><summary><span id="fresh-visible">Данные загружаются после входа</span></summary><p id="fresh-more"></p></details><div id="screen"></div>';
    echo '<footer class="foot">Сводки площадок читаются из прежних отчётов. Закупки, склад, прямые заказы и правки расходов записываются на сервер.</footer></main>';
    echo '<script>window.MAAT_DASH=' . $settings . ';window.MAAT_DASH.request=function(method,url,body){var xhr=new XMLHttpRequest();xhr.open(method,url,false);xhr.withCredentials=true;xhr.setRequestHeader("Content-Type","application/json");xhr.setRequestHeader("X-WP-Nonce",window.MAAT_DASH.nonce);xhr.send(body?JSON.stringify(body):null);var data={};try{data=JSON.parse(xhr.responseText||"{}");}catch(e){}return {status:xhr.status,data:data};};var nativeFetch=window.fetch.bind(window);window.fetch=function(input,init){if(typeof input==="string"&&!/^[a-z]+:/i.test(input)&&input.charAt(0)!=="/"){input=window.MAAT_DASH.origin+input;}return nativeFetch(input,init);};</script>';
    foreach (array('data.js?v=20261127-skuk502-2080', 'letu-finance.js?v=20261121-letu-reports', 'purchases.js?v=' . $version, 'direct-orders.js?v=' . $version, 'wholesale-leads.js?v=20261128-leads-review', 'dea-crm.js?v=20261214-dea-crm', 'bank.js?v=20261116-duty', 'ozon.js?v=20261127-october', 'site.js?v=20261119-site', 'app.js?v=' . $version) as $file) {
        echo '<script src="' . esc_url($origin . $file) . '"></script>';
    }
    echo '<script>(function(){function openLeads(){if((location.hash||"")!=="#leads"||!window.WholesaleLeads)return;var screen=document.getElementById("screen");if(!screen||screen.querySelector("#wl-root"))return;window.WholesaleLeads.mount(screen,{demo:false,api:window.MAAT_DASH.leads,nonce:window.MAAT_DASH.nonce});}function openDea(){if((location.hash||"")!=="#dea"||!window.DeaCrm)return;var screen=document.getElementById("screen");if(!screen)return;var api=window.DeaCrm.apiBase?window.DeaCrm.apiBase():"";window.DeaCrm.mount(screen,window.MAAT_DASH&&api?{demo:false,api:api,nonce:window.MAAT_DASH.nonce}:{demo:true});}window.addEventListener("hashchange",function(){setTimeout(openLeads,0);setTimeout(openDea,0);});setTimeout(openLeads,0);setTimeout(openDea,0);})();</script></body></html>';
}

add_action('template_redirect', function () {
    if (!is_page('dashboard')) {
        return;
    }
    if (!is_user_logged_in()) {
        auth_redirect();
    }
    if (!maat_dash_can()) {
        status_header(403);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Нет доступа</title></head><body><p>Дашборд открывается только сотруднику с правом управлять сайтом.</p></body></html>';
        exit;
    }
    maat_dash_document();
    exit;
});

}
