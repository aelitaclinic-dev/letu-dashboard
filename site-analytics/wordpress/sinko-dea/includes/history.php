<?php
/**
 * Полная история диалогов Деи.
 * Сообщения посетителя и Деи хранятся в защищённой опции WordPress.
 */

function sinko_dea_history_option_key() {
    return 'sinko_dea_dialogs_v1';
}

function sinko_dea_history_empty_store() {
    return array(
        'schemaVersion' => 1,
        'dialogs' => array(),
    );
}

function sinko_dea_history_normalize($data) {
    $base = sinko_dea_history_empty_store();
    if (!is_array($data)) {
        return $base;
    }
    if (!isset($data['dialogs']) || !is_array($data['dialogs'])) {
        $data['dialogs'] = array();
    }
    $data['schemaVersion'] = 1;
    return $data;
}

function sinko_dea_history_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        return sinko_dea_history_normalize(get_option(sinko_dea_history_option_key(), array()));
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        if (!isset($GLOBALS['sinko_dea_history_memory_store']) || !is_array($GLOBALS['sinko_dea_history_memory_store'])) {
            $GLOBALS['sinko_dea_history_memory_store'] = sinko_dea_history_empty_store();
        }
        return sinko_dea_history_normalize($GLOBALS['sinko_dea_history_memory_store']);
    }
    return sinko_dea_history_empty_store();
}

function sinko_dea_history_errors_option_key() {
    return 'sinko_dea_history_errors_v1';
}

function sinko_dea_history_pending_option_key() {
    return 'sinko_dea_history_pending_v1';
}

function sinko_dea_history_text_is_test($text) {
    $text = (string) $text;
    if (function_exists('mb_stripos')) {
        return mb_stripos($text, 'тест', 0, 'UTF-8') !== false;
    }
    return stripos($text, 'тест') !== false || strpos($text, 'ТЕСТ') !== false || strpos($text, 'Тест') !== false;
}

function sinko_dea_history_dialog_is_test($dialog) {
    $dialog = is_array($dialog) ? $dialog : array();
    if (!empty($dialog['is_test'])) {
        return true;
    }
    if (!empty($dialog['customer_id']) && function_exists('sinko_dea_crm_get_customer')) {
        $card = sinko_dea_crm_get_customer($dialog['customer_id']);
        if (is_array($card) && !empty($card['is_test'])) {
            return true;
        }
    }
    $messages = isset($dialog['messages']) && is_array($dialog['messages']) ? $dialog['messages'] : array();
    foreach ($messages as $message) {
        if (!is_array($message) || empty($message['role']) || $message['role'] !== 'visitor') {
            continue;
        }
        if (sinko_dea_history_text_is_test(isset($message['text']) ? $message['text'] : '')) {
            return true;
        }
    }
    return false;
}

function sinko_dea_history_write($store) {
    $store = sinko_dea_history_normalize($store);
    if (!empty($GLOBALS['sinko_dea_history_fail_writes'])) {
        $left = (int) $GLOBALS['sinko_dea_history_fail_writes'];
        if ($left > 0) {
            $GLOBALS['sinko_dea_history_fail_writes'] = $left - 1;
            return false;
        }
    }
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_history_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_history_option_key(), $store, '', false);
        } else {
            update_option(sinko_dea_history_option_key(), $store, false);
        }
        $saved = sinko_dea_history_read();
        return wp_json_encode($saved['dialogs']) === wp_json_encode($store['dialogs']);
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        $GLOBALS['sinko_dea_history_memory_store'] = $store;
        $saved = sinko_dea_history_read();
        return json_encode($saved['dialogs']) === json_encode($store['dialogs']);
    }
    return false;
}

function sinko_dea_history_errors_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $data = get_option(sinko_dea_history_errors_option_key(), array());
        return is_array($data) ? $data : array();
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        if (!isset($GLOBALS['sinko_dea_history_errors']) || !is_array($GLOBALS['sinko_dea_history_errors'])) {
            $GLOBALS['sinko_dea_history_errors'] = array();
        }
        return $GLOBALS['sinko_dea_history_errors'];
    }
    return array();
}

function sinko_dea_history_errors_write($log) {
    $log = is_array($log) ? array_values($log) : array();
    if (count($log) > 300) {
        $log = array_slice($log, -300);
    }
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_history_errors_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_history_errors_option_key(), $log, '', false);
            return true;
        }
        update_option(sinko_dea_history_errors_option_key(), $log, false);
        return true;
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        $GLOBALS['sinko_dea_history_errors'] = $log;
        return true;
    }
    return false;
}

function sinko_dea_history_error_append($entry) {
    $entry = is_array($entry) ? $entry : array();
    $safe = array(
        'at' => isset($entry['at']) ? (string) $entry['at'] : gmdate('c'),
        'session_id' => isset($entry['session_id']) ? preg_replace('/[^a-f0-9]/', '', (string) $entry['session_id']) : '',
        'reason' => isset($entry['reason']) ? (string) $entry['reason'] : 'write',
        'attempts' => isset($entry['attempts']) ? (int) $entry['attempts'] : 0,
        'pending' => !empty($entry['pending']),
    );
    $log = sinko_dea_history_errors_read();
    $log[] = $safe;
    sinko_dea_history_errors_write($log);
    return $safe;
}

function sinko_dea_history_pending_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $data = get_option(sinko_dea_history_pending_option_key(), array());
        return is_array($data) ? $data : array();
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        if (!isset($GLOBALS['sinko_dea_history_pending']) || !is_array($GLOBALS['sinko_dea_history_pending'])) {
            $GLOBALS['sinko_dea_history_pending'] = array();
        }
        return $GLOBALS['sinko_dea_history_pending'];
    }
    return array();
}

function sinko_dea_history_pending_write($items) {
    $items = is_array($items) ? array_values($items) : array();
    if (count($items) > 200) {
        $items = array_slice($items, -200);
    }
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_history_pending_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_history_pending_option_key(), $items, '', false);
            return true;
        }
        update_option(sinko_dea_history_pending_option_key(), $items, false);
        return true;
    }
    if (!empty($GLOBALS['sinko_dea_history_memory'])) {
        $GLOBALS['sinko_dea_history_pending'] = $items;
        return true;
    }
    return false;
}

function sinko_dea_history_pending_push($item) {
    $items = sinko_dea_history_pending_read();
    $items[] = $item;
    return sinko_dea_history_pending_write($items);
}

function sinko_dea_history_reset() {
    $GLOBALS['sinko_dea_history_memory_store'] = sinko_dea_history_empty_store();
    return sinko_dea_history_write(sinko_dea_history_empty_store());
}

function sinko_dea_history_clock($iso = '') {
    $stamp = $iso !== '' ? strtotime((string) $iso) : time();
    if (!$stamp) {
        $stamp = time();
    }
    try {
        $moment = new DateTime('@' . $stamp);
        $moment->setTimezone(new DateTimeZone('Europe/Moscow'));
    } catch (Exception $error) {
        return array(
            'at' => gmdate('c', $stamp),
            'date' => gmdate('Y-m-d', $stamp),
            'time' => gmdate('H:i:s', $stamp),
            'tz' => 'UTC',
        );
    }
    return array(
        'at' => gmdate('c', $stamp),
        'date' => $moment->format('Y-m-d'),
        'time' => $moment->format('H:i:s'),
        'tz' => 'Europe/Moscow',
    );
}

function sinko_dea_history_clip($text) {
    $text = trim((string) $text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, 4000, 'UTF-8');
    }
    return substr($text, 0, 4000);
}

function sinko_dea_history_needs($state) {
    $state = is_array($state) ? $state : array();
    $parts = array();
    foreach (array('positions', 'product_label', 'product_query', 'category', 'direction', 'intent', 'purchase_guide', 'business', 'city') as $key) {
        $value = isset($state[$key]) ? trim((string) $state[$key]) : '';
        if ($value !== '' && !in_array($value, $parts, true)) {
            $parts[] = $value;
        }
    }
    return sinko_dea_history_clip(implode('; ', $parts));
}

function sinko_dea_history_contacts($state) {
    $state = is_array($state) ? $state : array();
    $contacts = array();
    foreach (array('name', 'surname', 'phone', 'email') as $key) {
        $value = isset($state[$key]) ? trim((string) $state[$key]) : '';
        if ($value !== '') {
            $contacts[$key] = $value;
        }
    }
    return $contacts;
}

function sinko_dea_history_lock() {
    if (!empty($GLOBALS['sinko_dea_history_memory']) || !function_exists('add_option')) {
        return true;
    }
    global $wpdb;
    if (isset($wpdb) && is_object($wpdb) && method_exists($wpdb, 'get_var')) {
        $got = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', 'sinko_dea_history_v1', 8));
        if ((string) $got === '1') {
            $GLOBALS['sinko_dea_history_lock_mode'] = 'mysql';
            return true;
        }
        if ($got !== null) {
            return false;
        }
    }
    $key = 'sinko_dea_history_lock';
    for ($attempt = 0; $attempt < 80; $attempt++) {
        $held = function_exists('get_option') ? get_option($key, null) : null;
        if ($held !== null && (time() - (int) $held) > 20) {
            delete_option($key);
        }
        if (add_option($key, (string) time(), '', false)) {
            $GLOBALS['sinko_dea_history_lock_mode'] = 'option';
            return true;
        }
        usleep(50000);
    }
    return false;
}

function sinko_dea_history_unlock() {
    $mode = isset($GLOBALS['sinko_dea_history_lock_mode']) ? (string) $GLOBALS['sinko_dea_history_lock_mode'] : '';
    unset($GLOBALS['sinko_dea_history_lock_mode']);
    if ($mode === 'mysql') {
        global $wpdb;
        if (isset($wpdb) && is_object($wpdb) && method_exists($wpdb, 'get_var')) {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', 'sinko_dea_history_v1'));
        }
        return;
    }
    if (function_exists('delete_option')) {
        delete_option('sinko_dea_history_lock');
    }
}

function sinko_dea_history_record_turn($session_id, $visitor_text, $bot_messages, $state = array()) {
    $session_id = preg_replace('/[^a-f0-9]/', '', strtolower((string) $session_id));
    if ($session_id === '' || !preg_match('/^[a-f0-9]{32}$/', $session_id)) {
        return array('ok' => false, 'reason' => 'session');
    }
    $last = array('ok' => false, 'reason' => 'write', 'session_id' => $session_id);
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $last = sinko_dea_history_record_turn_once($session_id, $visitor_text, $bot_messages, $state);
        if (!empty($last['ok'])) {
            $last['attempts'] = $attempt;
            if (empty($GLOBALS['sinko_dea_history_flushing'])) {
                sinko_dea_history_flush_pending();
            }
            return $last;
        }
        if ($attempt < 3) {
            usleep(80000);
        }
    }
    sinko_dea_history_pending_push(array(
        'session_id' => $session_id,
        'visitor_text' => sinko_dea_history_clip($visitor_text),
        'bot_messages' => is_array($bot_messages) ? $bot_messages : array(),
        'state' => is_array($state) ? $state : array(),
        'queued_at' => gmdate('c'),
    ));
    sinko_dea_history_error_append(array(
        'session_id' => $session_id,
        'reason' => isset($last['reason']) ? $last['reason'] : 'write',
        'attempts' => 3,
        'pending' => true,
    ));
    $last['attempts'] = 3;
    $last['pending'] = true;
    return $last;
}

function sinko_dea_history_flush_pending() {
    if (!empty($GLOBALS['sinko_dea_history_flushing'])) {
        return 0;
    }
    $GLOBALS['sinko_dea_history_flushing'] = true;
    $pending = sinko_dea_history_pending_read();
    $left = array();
    $saved = 0;
    foreach ($pending as $item) {
        if (!is_array($item) || empty($item['session_id'])) {
            continue;
        }
        $result = sinko_dea_history_record_turn_once(
            $item['session_id'],
            isset($item['visitor_text']) ? $item['visitor_text'] : '',
            isset($item['bot_messages']) ? $item['bot_messages'] : array(),
            isset($item['state']) ? $item['state'] : array()
        );
        if (!empty($result['ok'])) {
            $saved++;
            continue;
        }
        $left[] = $item;
    }
    sinko_dea_history_pending_write($left);
    $GLOBALS['sinko_dea_history_flushing'] = false;
    return $saved;
}

function sinko_dea_history_record_turn_once($session_id, $visitor_text, $bot_messages, $state = array()) {
    $session_id = preg_replace('/[^a-f0-9]/', '', strtolower((string) $session_id));
    if ($session_id === '' || !preg_match('/^[a-f0-9]{32}$/', $session_id)) {
        return array('ok' => false, 'reason' => 'session');
    }
    $locked = sinko_dea_history_lock();
    if (!$locked) {
        return array('ok' => false, 'reason' => 'lock', 'session_id' => $session_id);
    }
    $state = is_array($state) ? $state : array();
    $bot_messages = is_array($bot_messages) ? $bot_messages : array();
    $store = sinko_dea_history_read();
    $clock = sinko_dea_history_clock();
    $site = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    if (!isset($store['dialogs'][$session_id]) || !is_array($store['dialogs'][$session_id])) {
        $store['dialogs'][$session_id] = array(
            'session_id' => $session_id,
            'site' => $site,
            'source' => 'чат Деи',
            'created_at' => $clock['at'],
            'created_date' => $clock['date'],
            'created_time' => $clock['time'],
            'updated_at' => $clock['at'],
            'needs' => '',
            'contacts' => array(),
            'customer_id' => '',
            'messages' => array(),
        );
    }
    $dialog = $store['dialogs'][$session_id];
    $visitor_text = sinko_dea_history_clip($visitor_text);
    if ($visitor_text !== '') {
        $dialog['messages'][] = array(
            'at' => $clock['at'],
            'date' => $clock['date'],
            'time' => $clock['time'],
            'tz' => $clock['tz'],
            'role' => 'visitor',
            'text' => $visitor_text,
            'source' => 'чат Деи',
            'session_id' => $session_id,
            'site' => $site,
        );
    }
    foreach ($bot_messages as $message) {
        $text = sinko_dea_history_clip($message);
        if ($text === '') {
            continue;
        }
        $dialog['messages'][] = array(
            'at' => $clock['at'],
            'date' => $clock['date'],
            'time' => $clock['time'],
            'tz' => $clock['tz'],
            'role' => 'dea',
            'text' => $text,
            'source' => 'чат Деи',
            'session_id' => $session_id,
            'site' => $site,
        );
    }
    $needs = sinko_dea_history_needs($state);
    if ($needs !== '') {
        $dialog['needs'] = $needs;
    }
    $contacts = sinko_dea_history_contacts($state);
    if ($contacts) {
        $dialog['contacts'] = $contacts;
    }
    if (!empty($state['customer_id'])) {
        $dialog['customer_id'] = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $state['customer_id']);
    }
    $dialog['site'] = $site !== '' ? $site : (isset($dialog['site']) ? $dialog['site'] : '');
    $dialog['source'] = 'чат Деи';
    $dialog['updated_at'] = $clock['at'];
    $dialog['updated_date'] = $clock['date'];
    $dialog['updated_time'] = $clock['time'];
    if (sinko_dea_history_text_is_test($visitor_text) || sinko_dea_history_dialog_is_test($dialog)) {
        $dialog['is_test'] = true;
    }
    $store['dialogs'][$session_id] = $dialog;
    $ok = sinko_dea_history_write($store);
    sinko_dea_history_unlock();
    if (!$ok) {
        return array('ok' => false, 'reason' => 'write', 'session_id' => $session_id, 'locked' => true);
    }
    return array('ok' => true, 'session_id' => $session_id, 'messages' => count($dialog['messages']), 'locked' => true);
}

function sinko_dea_history_list() {
    $store = sinko_dea_history_read();
    $items = array_values($store['dialogs']);
    usort($items, function ($left, $right) {
        $a = isset($left['updated_at']) ? (string) $left['updated_at'] : '';
        $b = isset($right['updated_at']) ? (string) $right['updated_at'] : '';
        return strcmp($b, $a);
    });
    return $items;
}

function sinko_dea_history_get($session_id) {
    $session_id = preg_replace('/[^a-f0-9]/', '', strtolower((string) $session_id));
    $store = sinko_dea_history_read();
    return isset($store['dialogs'][$session_id]) ? $store['dialogs'][$session_id] : null;
}

function sinko_dea_history_admin_menu() {
    add_submenu_page('sinko-dea-leads', 'Диалоги Деи', 'Диалоги Деи', 'manage_options', 'sinko-dea-dialogs', 'sinko_dea_history_admin_page');
}

function sinko_dea_history_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $session_id = isset($_GET['session']) ? preg_replace('/[^a-f0-9]/', '', (string) $_GET['session']) : '';
    echo '<div class="wrap"><h1>Диалоги Деи</h1>';
    if ($session_id !== '') {
        $dialog = sinko_dea_history_get($session_id);
        if (!$dialog) {
            echo '<p>Диалог не найден.</p></div>';
            return;
        }
        echo '<p><a href="' . esc_url(admin_url('admin.php?page=sinko-dea-dialogs')) . '">К списку</a></p>';
        echo '<p>Сессия: ' . esc_html($dialog['session_id']) . (!empty($dialog['is_test']) || sinko_dea_history_dialog_is_test($dialog) ? ' · ТЕСТ' : '') . '</p>';
        echo '<p>Сайт: ' . esc_html(isset($dialog['site']) ? $dialog['site'] : '') . ' · источник: ' . esc_html(isset($dialog['source']) ? $dialog['source'] : '') . '</p>';
        echo '<p>Начало: ' . esc_html((isset($dialog['created_date']) ? $dialog['created_date'] : '') . ' ' . (isset($dialog['created_time']) ? $dialog['created_time'] : '')) . '</p>';
        echo '<p>Потребности: ' . esc_html(isset($dialog['needs']) && $dialog['needs'] !== '' ? $dialog['needs'] : 'не указаны') . '</p>';
        $contacts = isset($dialog['contacts']) && is_array($dialog['contacts']) ? $dialog['contacts'] : array();
        if ($contacts) {
            echo '<p>Контакты: ' . esc_html(trim((isset($contacts['surname']) ? $contacts['surname'] : '') . ' ' . (isset($contacts['name']) ? $contacts['name'] : '') . ' ' . (isset($contacts['phone']) ? $contacts['phone'] : '') . ' ' . (isset($contacts['email']) ? $contacts['email'] : ''))) . '</p>';
        } else {
            echo '<p>Контакты: ещё не получены</p>';
        }
        if (!empty($dialog['customer_id'])) {
            $card = function_exists('sinko_dea_lead_card_url') ? sinko_dea_lead_card_url($dialog['customer_id']) : '';
            echo '<p>Лид: ' . esc_html($dialog['customer_id']);
            if ($card !== '') {
                echo ' · <a href="' . esc_url($card) . '">карточка CRM</a>';
            }
            echo '</p>';
        }
        echo '<h2>Сообщения</h2><ol>';
        $messages = isset($dialog['messages']) && is_array($dialog['messages']) ? $dialog['messages'] : array();
        foreach ($messages as $message) {
            $who = (isset($message['role']) && $message['role'] === 'visitor') ? 'Посетитель' : 'Дея';
            echo '<li><strong>' . esc_html($who) . '</strong> · ' . esc_html((isset($message['date']) ? $message['date'] : '') . ' ' . (isset($message['time']) ? $message['time'] : '')) . '<br>' . esc_html(isset($message['text']) ? $message['text'] : '') . '</li>';
        }
        echo '</ol></div>';
        return;
    }
    echo '<table class="widefat"><thead><tr><th>Сессия</th><th>Сайт</th><th>Обновлён</th><th>Сообщений</th><th>Контакты</th></tr></thead><tbody>';
    foreach (sinko_dea_history_list() as $dialog) {
        if (!is_array($dialog) || empty($dialog['session_id'])) {
            continue;
        }
        $url = admin_url('admin.php?page=sinko-dea-dialogs&session=' . rawurlencode($dialog['session_id']));
        $contacts = isset($dialog['contacts']) && is_array($dialog['contacts']) && $dialog['contacts'] ? 'есть' : 'нет';
        $count = isset($dialog['messages']) && is_array($dialog['messages']) ? count($dialog['messages']) : 0;
        echo '<tr><td><a href="' . esc_url($url) . '">' . esc_html($dialog['session_id']) . '</a></td>';
        echo '<td>' . esc_html(isset($dialog['site']) ? $dialog['site'] : '') . '</td>';
        echo '<td>' . esc_html((isset($dialog['updated_date']) ? $dialog['updated_date'] : '') . ' ' . (isset($dialog['updated_time']) ? $dialog['updated_time'] : '')) . '</td>';
        echo '<td>' . esc_html((string) $count) . '</td>';
        echo '<td>' . esc_html($contacts) . '</td></tr>';
    }
    echo '</tbody></table>';
    $errors = array_reverse(sinko_dea_history_errors_read());
    echo '<h2>Журнал ошибок записи</h2>';
    if (!$errors) {
        echo '<p>Ошибок записи нет.</p></div>';
        return;
    }
    echo '<table class="widefat"><thead><tr><th>Время</th><th>Сессия</th><th>Причина</th><th>Попытки</th><th>Очередь</th></tr></thead><tbody>';
    foreach ($errors as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        echo '<tr><td>' . esc_html(isset($entry['at']) ? $entry['at'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['session_id']) ? $entry['session_id'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['reason']) ? $entry['reason'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['attempts']) ? (string) $entry['attempts'] : '') . '</td>';
        echo '<td>' . esc_html(!empty($entry['pending']) ? 'сохранено для повтора' : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

if (defined('ABSPATH')) {
    add_action('admin_menu', 'sinko_dea_history_admin_menu', 20);
}
