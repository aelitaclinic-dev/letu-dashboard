<?php
/**
 * Собственная CRM Деи: сессии, карточки клиентов, задачи и журнал функций.
 * WordPress хранит данные в опции maat_dea_crm_v1. Без WordPress — файл или память для CLI.
 * Персональные данные в журнал пишутся только в маскированном виде.
 */

function sinko_dea_crm_option_key() {
    return 'maat_dea_crm_v1';
}

function sinko_dea_crm_stages() {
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

function sinko_dea_crm_stage_alias($stage) {
    $stage = (string) $stage;
    $aliases = array(
        'new' => '01_new',
        'consulting' => '02_need',
        'need' => '02_need',
        'interested' => '03_interested',
        'contact_requested' => '03_interested',
        'contact_received' => '04_contact_received',
        '05_contact_received' => '04_contact_received',
        'qualified' => '05_qualified',
        '06_qualified' => '05_qualified',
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
    if (isset($aliases[$stage])) {
        return $aliases[$stage];
    }
    $stages = sinko_dea_crm_stages();
    return isset($stages[$stage]) ? $stage : '';
}

function sinko_dea_crm_empty_store() {
    return array(
        'schemaVersion' => 1,
        'customers' => array(),
        'sessions' => array(),
        'tasks' => array(),
        'function_logs' => array(),
        'seq' => 1,
    );
}

function sinko_dea_crm_store_path() {
    if (!empty($GLOBALS['sinko_dea_crm_store_path'])) {
        return (string) $GLOBALS['sinko_dea_crm_store_path'];
    }
    return dirname(__DIR__, 3) . '/tests/fixtures/dea-crm-store.json';
}

function sinko_dea_crm_use_memory() {
    return !empty($GLOBALS['sinko_dea_crm_memory']);
}

function sinko_dea_crm_normalize_store($data) {
    $base = sinko_dea_crm_empty_store();
    if (!is_array($data)) {
        return $base;
    }
    foreach (array('customers', 'sessions', 'tasks', 'function_logs') as $key) {
        if (!isset($data[$key]) || !is_array($data[$key])) {
            $data[$key] = array();
        }
    }
    $data['schemaVersion'] = 1;
    $data['seq'] = isset($data['seq']) ? (int) $data['seq'] : 1;
    return $data;
}

function sinko_dea_crm_expire_sessions($store) {
    $limit = time() - 14 * 86400;
    foreach ($store['sessions'] as $id => $session) {
        if (!is_array($session) || empty($session['anonymous'])) {
            continue;
        }
        $stamp = isset($session['updated_at']) ? strtotime((string) $session['updated_at']) : 0;
        if ($stamp && $stamp < $limit) {
            unset($store['sessions'][$id]);
        }
    }
    return $store;
}

function sinko_dea_crm_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        return sinko_dea_crm_expire_sessions(sinko_dea_crm_normalize_store(get_option(sinko_dea_crm_option_key(), array())));
    }
    if (sinko_dea_crm_use_memory()) {
        if (!isset($GLOBALS['sinko_dea_crm_memory_store']) || !is_array($GLOBALS['sinko_dea_crm_memory_store'])) {
            $GLOBALS['sinko_dea_crm_memory_store'] = sinko_dea_crm_empty_store();
        }
        return sinko_dea_crm_normalize_store($GLOBALS['sinko_dea_crm_memory_store']);
    }
    $path = sinko_dea_crm_store_path();
    if (!is_file($path)) {
        return sinko_dea_crm_empty_store();
    }
    $decoded = json_decode((string) file_get_contents($path), true);
    return sinko_dea_crm_normalize_store($decoded);
}

function sinko_dea_crm_write($store) {
    if (!empty($GLOBALS['sinko_dea_crm_fail'])) {
        return false;
    }
    $store = sinko_dea_crm_normalize_store($store);
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_crm_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_crm_option_key(), $store, '', false);
            return true;
        }
        update_option(sinko_dea_crm_option_key(), $store, false);
        return true;
    }
    if (sinko_dea_crm_use_memory()) {
        $GLOBALS['sinko_dea_crm_memory_store'] = $store;
        return true;
    }
    $path = sinko_dea_crm_store_path();
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $json = json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

function sinko_dea_crm_reset_store() {
    $GLOBALS['sinko_dea_crm_fail'] = false;
    if (sinko_dea_crm_use_memory()) {
        $GLOBALS['sinko_dea_crm_memory_store'] = sinko_dea_crm_empty_store();
        return true;
    }
    $path = sinko_dea_crm_store_path();
    if (is_file($path)) {
        unlink($path);
    }
    return sinko_dea_crm_write(sinko_dea_crm_empty_store());
}

function sinko_dea_crm_next_id(&$store, $prefix) {
    $seq = isset($store['seq']) ? (int) $store['seq'] : 1;
    $store['seq'] = $seq + 1;
    return $prefix . '-' . $seq;
}

function sinko_dea_crm_mask_phone($phone) {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    $keep = substr($digits, -2);
    return str_repeat('*', max(0, strlen($digits) - 2)) . $keep;
}

function sinko_dea_crm_mask_email($email) {
    $email = trim((string) $email);
    if ($email === '' || strpos($email, '@') === false) {
        return $email === '' ? '' : '***';
    }
    list($local, $domain) = explode('@', $email, 2);
    $head = function_exists('mb_substr') ? mb_substr($local, 0, 1, 'UTF-8') : substr($local, 0, 1);
    return $head . '***@' . $domain;
}

function sinko_dea_crm_mask_text($text) {
    $text = (string) $text;
    $text = preg_replace_callback('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', function ($match) {
        return sinko_dea_crm_mask_email($match[0]);
    }, $text);
    $text = preg_replace_callback('/\+?\d[\d\s\-()]{8,}\d/', function ($match) {
        return sinko_dea_crm_mask_phone($match[0]);
    }, $text);
    return (string) $text;
}

function sinko_dea_crm_mask_payload($value) {
    if (is_array($value)) {
        $out = array();
        foreach ($value as $key => $item) {
            $name = strtolower((string) $key);
            if (in_array($name, array('phone', 'phone_norm'), true)) {
                $out[$key] = sinko_dea_crm_mask_phone(is_array($item) ? '' : $item);
            } elseif (in_array($name, array('email', 'email_norm'), true)) {
                $out[$key] = sinko_dea_crm_mask_email(is_array($item) ? '' : $item);
            } else {
                $out[$key] = sinko_dea_crm_mask_payload($item);
            }
        }
        return $out;
    }
    if (is_string($value)) {
        return sinko_dea_crm_mask_text($value);
    }
    return $value;
}

function sinko_dea_normalize_phone($phone) {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
        return '7' . substr($digits, 1);
    }
    if (strlen($digits) === 10 && $digits[0] === '9') {
        return '7' . $digits;
    }
    return strlen($digits) >= 10 ? $digits : '';
}

function sinko_dea_normalize_email($email) {
    $email = strtolower(trim((string) $email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    return $email;
}

function sinko_dea_log_function_call($name, $input, $result, $ok = true) {
    $store = sinko_dea_crm_read();
    $input_arr = is_array($input) ? $input : array();
    $result_arr = is_array($result) ? $result : array();
    $session_id = '';
    foreach (array('session_id', 'id') as $key) {
        if ($session_id === '' && !empty($input_arr[$key]) && strpos((string) $input_arr[$key], 'ses') === 0) {
            $session_id = (string) $input_arr[$key];
        }
    }
    if ($session_id === '' && !empty($input_arr['session_id'])) {
        $session_id = (string) $input_arr['session_id'];
    }
    $customer_id = '';
    foreach (array('customer_id', 'id') as $key) {
        if ($customer_id === '' && !empty($input_arr[$key]) && strpos((string) $input_arr[$key], 'cus') === 0) {
            $customer_id = (string) $input_arr[$key];
        }
    }
    if ($customer_id === '' && !empty($result_arr['id']) && strpos((string) $result_arr['id'], 'cus') === 0) {
        $customer_id = (string) $result_arr['id'];
    }
    $error = '';
    if (!$ok) {
        $error = isset($result_arr['reason']) ? (string) $result_arr['reason'] : 'error';
    }
    $store['function_logs'][] = array(
        'id' => sinko_dea_crm_next_id($store, 'log'),
        'at' => gmdate('c'),
        'session_id' => $session_id,
        'function' => (string) $name,
        'reason' => isset($input_arr['reason']) ? (string) $input_arr['reason'] : (string) $name,
        'customer_id' => $customer_id,
        'from_stage' => isset($result_arr['from']) ? (string) $result_arr['from'] : '',
        'to_stage' => isset($input_arr['stage']) ? (string) $input_arr['stage'] : (isset($result_arr['to']) ? (string) $result_arr['to'] : ''),
        'ok' => (bool) $ok,
        'status' => $ok ? 'SUCCESS' : 'ERROR',
        'error' => $error,
        'input' => sinko_dea_crm_mask_payload($input),
        'result' => sinko_dea_crm_mask_payload($result),
    );
    if (count($store['function_logs']) > 500) {
        $store['function_logs'] = array_slice($store['function_logs'], -500);
    }
    sinko_dea_crm_write($store);
    return end($store['function_logs']);
}

function sinko_dea_create_session($meta = array()) {
    $store = sinko_dea_crm_read();
    $id = !empty($meta['session_id']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $meta['session_id']) : '';
    if ($id === '') {
        $id = sinko_dea_crm_next_id($store, 'ses');
    }
    if (isset($store['sessions'][$id]) && is_array($store['sessions'][$id])) {
        sinko_dea_log_function_call('create_session', array('session_id' => $id), array('id' => $id, 'reused' => true));
        return $store['sessions'][$id];
    }
    $session = array(
        'id' => $id,
        'anonymous' => true,
        'customer_id' => '',
        'site' => isset($meta['site']) ? (string) $meta['site'] : '',
        'intent' => '',
        'stage' => '01_new',
        'contact_refused' => false,
        'created_at' => gmdate('c'),
        'updated_at' => gmdate('c'),
    );
    $store['sessions'][$id] = $session;
    $ok = sinko_dea_crm_write($store);
    sinko_dea_log_function_call('create_session', array('site' => $session['site']), array('id' => $id, 'anonymous' => true), $ok);
    return $session;
}

function sinko_dea_detect_intent($text, $state = array()) {
    $text = (string) $text;
    $norm = function_exists('sinko_dea_norm') ? sinko_dea_norm($text) : strtolower($text);
    $intent = 'consult';
    if (function_exists('sinko_dea_wants_price_list') && sinko_dea_wants_price_list($text)) {
        $intent = 'wholesale_price';
    } elseif (function_exists('sinko_dea_detect_channel') && sinko_dea_detect_channel($text) === 'wholesale') {
        $intent = 'wholesale';
    } elseif (preg_match('/заявк|перезвон|свяжитесь|менеджер/ui', $text)) {
        $intent = 'contact';
    } elseif (function_exists('sinko_dea_detect_channel') && sinko_dea_detect_channel($text) === 'retail') {
        $intent = 'retail';
    } elseif (!empty($state['intent'])) {
        $intent = (string) $state['intent'];
    }
    sinko_dea_log_function_call('detect_intent', array('text' => $norm), array('intent' => $intent));
    return $intent;
}

function sinko_dea_validate_contact($data, $kind = 'retail') {
    $data = is_array($data) ? $data : array();
    $name = trim((string) (isset($data['name']) ? $data['name'] : (isset($data['first_name']) ? $data['first_name'] : '')));
    $surname = trim((string) (isset($data['surname']) ? $data['surname'] : (isset($data['last_name']) ? $data['last_name'] : '')));
    $phone = sinko_dea_normalize_phone(isset($data['phone']) ? $data['phone'] : '');
    $email = sinko_dea_normalize_email(isset($data['email']) ? $data['email'] : '');
    $consent = !empty($data['consent']) || !empty($data['crm_consent']);
    $errors = array();
    if ($name === '') {
        $errors[] = 'name';
    }
    if ($kind === 'wholesale') {
        if ($surname === '') {
            $errors[] = 'surname';
        }
        if ($phone === '') {
            $errors[] = 'phone';
        }
        if ($email === '') {
            $errors[] = 'email';
        }
    } else {
        if ($phone === '' && $email === '') {
            $errors[] = 'phone_or_email';
        }
        if (isset($data['phone']) && trim((string) $data['phone']) !== '' && $phone === '') {
            $errors[] = 'phone';
        }
        if (isset($data['email']) && trim((string) $data['email']) !== '' && $email === '') {
            $errors[] = 'email';
        }
    }
    if (!$consent) {
        $errors[] = 'consent';
    }
    $result = array(
        'ok' => !$errors,
        'errors' => $errors,
        'name' => $name,
        'surname' => $surname,
        'phone' => $phone,
        'email' => $email,
        'consent' => $consent,
        'kind' => $kind === 'wholesale' ? 'wholesale' : 'retail',
    );
    sinko_dea_log_function_call('validate_contact', array(
        'kind' => $kind,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'consent' => $consent,
    ), array('ok' => $result['ok'], 'errors' => $errors), $result['ok']);
    return $result;
}

function sinko_dea_record_consent($session_id, $consent, $marketing = false) {
    $store = sinko_dea_crm_read();
    $session_id = (string) $session_id;
    if ($session_id !== '' && isset($store['sessions'][$session_id])) {
        $store['sessions'][$session_id]['consent'] = (bool) $consent;
        $store['sessions'][$session_id]['marketing_consent'] = (bool) $marketing;
        $store['sessions'][$session_id]['consent_at'] = gmdate('c');
        $store['sessions'][$session_id]['updated_at'] = gmdate('c');
        sinko_dea_crm_write($store);
    }
    $result = array(
        'recorded' => (bool) $consent,
        'marketing' => (bool) $marketing,
        'session_id' => $session_id,
    );
    sinko_dea_log_function_call('record_consent', array('session_id' => $session_id, 'consent' => (bool) $consent), $result, (bool) $consent);
    return $result;
}

function sinko_dea_find_customer($phone = '', $email = '') {
    $phone = sinko_dea_normalize_phone($phone);
    $email = sinko_dea_normalize_email($email);
    $store = sinko_dea_crm_read();
    $by_phone = null;
    $by_email = null;
    foreach ($store['customers'] as $customer) {
        if (!is_array($customer)) {
            continue;
        }
        if ($phone !== '' && !empty($customer['phone_norm']) && $customer['phone_norm'] === $phone) {
            $by_phone = $customer;
        }
        if ($email !== '' && !empty($customer['email_norm']) && $customer['email_norm'] === $email) {
            $by_email = $customer;
        }
    }
    $conflict = $by_phone && $by_email && isset($by_phone['id'], $by_email['id']) && $by_phone['id'] !== $by_email['id'];
    $found = $conflict ? null : ($by_phone ? $by_phone : $by_email);
    sinko_dea_log_function_call('find_customer', array('phone' => $phone, 'email' => $email), array(
        'found' => $found ? $found['id'] : '',
        'conflict' => (bool) $conflict,
    ));
    return array(
        'customer' => $found,
        'by_phone' => $by_phone,
        'by_email' => $by_email,
        'conflict' => (bool) $conflict,
    );
}

function sinko_dea_classify_customer($customer) {
    $customer = is_array($customer) ? $customer : array();
    $kind = isset($customer['kind']) ? (string) $customer['kind'] : '';
    $format = isset($customer['purchase_format']) ? (string) $customer['purchase_format'] : '';
    if ($kind === '' && ($format === 'wholesale' || $format === 'опт')) {
        $kind = 'wholesale';
    }
    if ($kind !== 'wholesale') {
        $kind = 'retail';
    }
    $customer['kind'] = $kind;
    $blob = strtolower(implode(' ', array(
        isset($customer['business']) ? (string) $customer['business'] : '',
        isset($customer['positions']) ? (string) $customer['positions'] : '',
        isset($customer['summary']) ? (string) $customer['summary'] : '',
        isset($customer['request_kind']) ? (string) $customer['request_kind'] : '',
        isset($customer['client_type']) ? (string) $customer['client_type'] : '',
    )));
    $roles = array();
    $rules = array(
        'частный мастер' => '/частн\w*\s+мастер/u',
        'парикмахер' => '/парикмахер/u',
        'колорист' => '/колорист/u',
        'мастер по кератину' => '/кератин/u',
        'салон красоты' => '/салон/u',
        'профессиональный магазин' => '/профессион\w*\s+магазин|профмагазин/u',
        'дистрибьютор' => '/дистриб/u',
        'потенциальный эксклюзивный партнёр' => '/эксклюзив/u',
    );
    foreach ($rules as $label => $pattern) {
        if (preg_match($pattern, $blob)) {
            $roles[] = $label;
        }
    }
    if ($kind === 'wholesale') {
        $roles[] = 'оптовый покупатель';
    } elseif (!$roles) {
        $roles[] = 'розничный покупатель';
    }
    $customer['roles'] = array_values(array_unique($roles));
    $customer['client_type'] = implode(', ', $customer['roles']);
    $customer['classification'] = $customer['client_type'];
    sinko_dea_log_function_call('classify_customer', array('kind' => $kind), array('classification' => $customer['classification'], 'roles' => $customer['roles']));
    return $customer;
}

function sinko_dea_calculate_lead_score($customer) {
    $customer = is_array($customer) ? $customer : array();
    $score = 0;
    $kind = isset($customer['kind']) ? $customer['kind'] : '';
    if ($kind === 'wholesale') {
        $score += 25;
    }
    $request = isset($customer['request_kind']) ? (string) $customer['request_kind'] : '';
    $blob = strtolower($request . ' ' . (isset($customer['positions']) ? (string) $customer['positions'] : '') . ' ' . (isset($customer['roles']) && is_array($customer['roles']) ? implode(' ', $customer['roles']) : ''));
    if ($request === 'оптовый прайс' || $request === 'price' || preg_match('/дистриб|эксклюзив|коммерческ|купить|заказ/u', $blob)) {
        $score += 40;
    } elseif (preg_match('/цен|налич|сравн|применен/u', $blob)) {
        $score += 20;
    }
    if (!empty($customer['phone_norm']) && !empty($customer['email_norm'])) {
        $score += 15;
    } elseif (!empty($customer['phone_norm']) || !empty($customer['email_norm'])) {
        $score += 8;
    }
    if (!empty($customer['consent'])) {
        $score += 10;
    }
    if (!empty($customer['categories']) || !empty($customer['skus'])) {
        $score += 10;
    }
    if (!empty($customer['surname'])) {
        $score += 5;
    }
    if ($score > 100) {
        $score = 100;
    }
    $temperature = 'cold';
    if ($score >= 60) {
        $temperature = 'hot';
    } elseif ($score >= 30) {
        $temperature = 'warm';
    }
    $result = array('score' => $score, 'temperature' => $temperature);
    sinko_dea_log_function_call('calculate_lead_score', array('kind' => $kind, 'request_kind' => $request), $result);
    return $result;
}

function sinko_dea_move_lead_stage($customer_id, $stage) {
    $stage = sinko_dea_crm_stage_alias($stage);
    $store = sinko_dea_crm_read();
    if ($stage === '' || empty($store['customers'][$customer_id]) || !is_array($store['customers'][$customer_id])) {
        sinko_dea_log_function_call('move_lead_stage', array('id' => $customer_id, 'stage' => $stage), array('ok' => false), false);
        return array('ok' => false, 'reason' => 'not_found');
    }
    $from = isset($store['customers'][$customer_id]['stage']) ? $store['customers'][$customer_id]['stage'] : '';
    $store['customers'][$customer_id]['stage'] = $stage;
    $store['customers'][$customer_id]['updated_at'] = gmdate('c');
    $history = isset($store['customers'][$customer_id]['history']) && is_array($store['customers'][$customer_id]['history'])
        ? $store['customers'][$customer_id]['history'] : array();
    $history[] = array('at' => gmdate('c'), 'kind' => 'stage', 'from' => $from, 'to' => $stage);
    $store['customers'][$customer_id]['history'] = array_slice($history, -40);
    $ok = sinko_dea_crm_write($store);
    sinko_dea_log_function_call('move_lead_stage', array('id' => $customer_id, 'stage' => $stage), array('ok' => $ok, 'from' => $from), $ok);
    return array('ok' => $ok, 'customer' => $store['customers'][$customer_id]);
}

function sinko_dea_save_dialog_summary($customer_id, $summary) {
    $store = sinko_dea_crm_read();
    if (empty($store['customers'][$customer_id])) {
        sinko_dea_log_function_call('save_dialog_summary', array('id' => $customer_id), array('ok' => false), false);
        return array('ok' => false);
    }
    $text = sinko_dea_crm_mask_text(trim((string) $summary));
    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, 1000, 'UTF-8');
    } else {
        $text = substr($text, 0, 1000);
    }
    $store['customers'][$customer_id]['summary'] = $text;
    $store['customers'][$customer_id]['updated_at'] = gmdate('c');
    $ok = sinko_dea_crm_write($store);
    sinko_dea_log_function_call('save_dialog_summary', array('id' => $customer_id), array('ok' => $ok), $ok);
    return array('ok' => $ok, 'summary' => $text);
}

function sinko_dea_create_manager_task($customer_id, $title, $reason = '') {
    $store = sinko_dea_crm_read();
    if (empty($store['customers'][$customer_id])) {
        sinko_dea_log_function_call('create_manager_task', array('id' => $customer_id), array('ok' => false), false);
        return array('ok' => false);
    }
    $id = sinko_dea_crm_next_id($store, 'task');
    $task = array(
        'id' => $id,
        'customer_id' => $customer_id,
        'title' => trim((string) $title),
        'reason' => trim((string) $reason),
        'status' => 'open',
        'created_at' => gmdate('c'),
    );
    $store['tasks'][$id] = $task;
    $ok = sinko_dea_crm_write($store);
    sinko_dea_log_function_call('create_manager_task', array('customer_id' => $customer_id, 'title' => $title), array('ok' => $ok, 'id' => $id), $ok);
    if ($ok) {
        sinko_dea_notify_manager($task);
    }
    return array('ok' => $ok, 'task' => $task);
}

function sinko_dea_notify_manager($task) {
    $task = is_array($task) ? $task : array();
    $entry = array(
        'stub' => true,
        'task_id' => isset($task['id']) ? $task['id'] : '',
        'customer_id' => isset($task['customer_id']) ? $task['customer_id'] : '',
        'title' => isset($task['title']) ? $task['title'] : '',
    );
    sinko_dea_log_function_call('notify_manager', $entry, array('logged' => true));
    return array('notified' => false, 'logged' => true, 'via' => 'stub');
}

function sinko_dea_match_order($customer_id, $order = array()) {
    $order = is_array($order) ? $order : array();
    $card = sinko_dea_crm_get_customer($customer_id);
    $phone = sinko_dea_normalize_phone(isset($order['phone']) ? $order['phone'] : '');
    $email = sinko_dea_normalize_email(isset($order['email']) ? $order['email'] : '');
    $matched = false;
    if (is_array($card) && !empty($order['id']) && (
        ($phone !== '' && !empty($card['phone_norm']) && $card['phone_norm'] === $phone)
        || ($email !== '' && !empty($card['email_norm']) && $card['email_norm'] === $email)
    )) {
        $matched = true;
        $store = sinko_dea_crm_read();
        $orders = isset($store['customers'][$customer_id]['orders']) && is_array($store['customers'][$customer_id]['orders'])
            ? $store['customers'][$customer_id]['orders'] : array();
        $orders[] = array('id' => (string) $order['id'], 'status' => isset($order['status']) ? (string) $order['status'] : '');
        $store['customers'][$customer_id]['orders'] = $orders;
        $status = isset($order['status']) ? (string) $order['status'] : '';
        if (in_array($status, array('processing', 'on-hold', 'pending'), true)) {
            $store['customers'][$customer_id]['stage'] = '08_ordered';
        }
        if (in_array($status, array('completed'), true)) {
            $store['customers'][$customer_id]['stage'] = '09_purchased';
        }
        sinko_dea_crm_write($store);
    }
    $result = array(
        'matched' => $matched,
        'customer_id' => (string) $customer_id,
        'reason' => $matched ? 'matched' : 'no_confirmed_order',
    );
    sinko_dea_log_function_call('match_order', array('customer_id' => $customer_id), $result, true);
    return $result;
}

function sinko_dea_request_contact($state, $kind = 'retail') {
    $state = is_array($state) ? $state : array();
    if (!empty($state['lead_recorded']) || !empty($state['contacts_saved'])) {
        sinko_dea_log_function_call('request_contact', array('kind' => $kind), array('skip' => 'already_saved'));
        return array('offer' => false, 'form' => array(), 'message' => '');
    }
    if (!empty($state['contact_refused'])) {
        sinko_dea_log_function_call('request_contact', array('kind' => $kind), array('skip' => 'refused'));
        return array('offer' => false, 'form' => array(), 'message' => '');
    }
    $kind = $kind === 'wholesale' ? 'wholesale' : 'retail';
    $form = $kind === 'wholesale'
        ? array('surname', 'name', 'phone', 'email', 'consent')
        : array('name', 'phone', 'email', 'consent');
    $message = $kind === 'wholesale'
        ? 'Если удобно, оставьте контакты в плашке ниже — передам запрос на оптовый прайс. Отчество не нужно.'
        : 'Если удобно, могу сохранить подборку: кратко заполните плашку ниже. Можно и без этого продолжить консультацию.';
    sinko_dea_log_function_call('request_contact', array('kind' => $kind), array('offer' => true));
    return array('offer' => true, 'form' => $form, 'message' => $message, 'kind' => $kind);
}

function sinko_dea_crm_customer_public($customer) {
    return is_array($customer) ? $customer : array();
}

function sinko_dea_create_lead($data) {
    $data = is_array($data) ? $data : array();
    if (!empty($GLOBALS['sinko_dea_crm_fail'])) {
        sinko_dea_log_function_call('create_lead', $data, array('recorded' => false, 'reason' => 'crm_error'), false);
        return array('recorded' => false, 'duplicate' => false, 'reason' => 'crm_error', 'via' => 'own');
    }
    $kind = (!empty($data['kind']) && ($data['kind'] === 'wholesale' || $data['kind'] === 'оптовый прайс' || $data['kind'] === 'опт'))
        || (!empty($data['purchase_format']) && $data['purchase_format'] === 'wholesale')
        || (!empty($data['channel']) && $data['channel'] === 'wholesale')
        ? 'wholesale' : 'retail';
    if (!empty($data['kind']) && $data['kind'] === 'оптовый прайс') {
        $kind = 'wholesale';
    }
    $check = sinko_dea_validate_contact(array(
        'name' => isset($data['first_name']) && $data['first_name'] !== '' ? $data['first_name'] : (isset($data['name']) ? $data['name'] : ''),
        'surname' => isset($data['last_name']) ? $data['last_name'] : (isset($data['surname']) ? $data['surname'] : ''),
        'phone' => isset($data['phone']) ? $data['phone'] : '',
        'email' => isset($data['email']) ? $data['email'] : '',
        'consent' => !empty($data['consent']) || !empty($data['crm_consent']),
    ), $kind);
    if (!$check['ok']) {
        sinko_dea_log_function_call('create_lead', $data, array('recorded' => false, 'reason' => 'invalid_contact', 'errors' => $check['errors']), false);
        return array('recorded' => false, 'duplicate' => false, 'reason' => 'invalid_contact', 'via' => 'own', 'errors' => $check['errors']);
    }

    $found = sinko_dea_find_customer($check['phone'], $check['email']);
    $store = sinko_dea_crm_read();
    $now = gmdate('c');
    $display = trim($check['surname'] . ' ' . $check['name']);
    $test_blob = $display . ' ' . (isset($data['name']) ? $data['name'] : '') . ' ' . (isset($data['first_name']) ? $data['first_name'] : '') . ' ' . (isset($data['last_name']) ? $data['last_name'] : '');
    $test_norm = function_exists('mb_strtolower') ? mb_strtolower($test_blob, 'UTF-8') : strtolower($test_blob);
    if (!function_exists('mb_strtolower')) {
        $test_norm = str_replace(array('Т', 'Е', 'С'), array('т', 'е', 'с'), $test_norm);
    }
    $is_test = (strpos($test_norm, 'тест crm') !== false) || (strpos($test_norm, 'тест') !== false);

    if (!empty($found['conflict'])) {
        $id = sinko_dea_crm_next_id($store, 'cus');
        $card = array(
            'id' => $id,
            'name' => $check['name'],
            'surname' => $check['surname'],
            'phone' => $check['phone'],
            'email' => $check['email'],
            'phone_norm' => $check['phone'],
            'email_norm' => $check['email'],
            'stage' => 'needs_manual_review',
            'status' => 'needs_manual_review',
            'kind' => $kind,
            'site' => isset($data['site']) ? (string) $data['site'] : (isset($data['source']) ? (string) $data['source'] : ''),
            'session_id' => isset($data['session_id']) ? (string) $data['session_id'] : '',
            'categories' => isset($data['categories']) ? $data['categories'] : array(),
            'skus' => isset($data['skus']) ? $data['skus'] : array(),
            'purchase_format' => isset($data['purchase_format']) ? (string) $data['purchase_format'] : $kind,
            'consent' => true,
            'marketing_consent' => !empty($data['marketing_consent']),
            'consent_at' => $now,
            'request_kind' => isset($data['kind']) ? (string) $data['kind'] : '',
            'positions' => isset($data['positions']) ? (string) $data['positions'] : '',
            'summary' => '',
            'history' => array(array('at' => $now, 'kind' => 'conflict', 'phone_customer' => $found['by_phone']['id'], 'email_customer' => $found['by_email']['id'])),
            'conflict_ids' => array($found['by_phone']['id'], $found['by_email']['id']),
            'is_test' => $is_test,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $card = sinko_dea_classify_customer($card);
        $scored = sinko_dea_calculate_lead_score($card);
        $card['score'] = $scored['score'];
        $card['temperature'] = $scored['temperature'];
        $card['priority'] = $scored['temperature'];
        $store['customers'][$id] = $card;
        $ok = sinko_dea_crm_write($store);
        if (!$ok) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'crm_error', 'via' => 'own');
        }
        sinko_dea_log_function_call('create_lead', $data, array('recorded' => true, 'id' => $id, 'status' => 'needs_manual_review'));
        $created = array('recorded' => true, 'duplicate' => false, 'reason' => 'needs_manual_review', 'via' => 'own', 'id' => $id, 'status' => 'needs_manual_review', 'customer' => $card);
        if (function_exists('sinko_dea_notify_after_lead')) {
            sinko_dea_notify_after_lead($created, $data);
        }
        return $created;
    }

    if (!empty($found['customer']['id'])) {
        $id = $found['customer']['id'];
        $card = isset($store['customers'][$id]) ? $store['customers'][$id] : $found['customer'];
        if ($check['name'] !== '' && empty($card['name'])) {
            $card['name'] = $check['name'];
        }
        if ($check['surname'] !== '' && empty($card['surname'])) {
            $card['surname'] = $check['surname'];
        }
        if ($check['phone'] !== '' && empty($card['phone_norm'])) {
            $card['phone'] = $check['phone'];
            $card['phone_norm'] = $check['phone'];
        }
        if ($check['email'] !== '' && empty($card['email_norm'])) {
            $card['email'] = $check['email'];
            $card['email_norm'] = $check['email'];
        }
        $history = isset($card['history']) && is_array($card['history']) ? $card['history'] : array();
        $history[] = array(
            'at' => $now,
            'kind' => 'repeat',
            'request' => isset($data['positions']) ? sinko_dea_crm_mask_text((string) $data['positions']) : '',
            'site' => isset($data['source']) ? (string) $data['source'] : '',
        );
        $card['history'] = array_slice($history, -40);
        $card['updated_at'] = $now;
        if ($kind === 'wholesale') {
            $card['kind'] = 'wholesale';
        }
        $card = sinko_dea_classify_customer($card);
        $scored = sinko_dea_calculate_lead_score($card);
        $card['score'] = $scored['score'];
        $card['temperature'] = $scored['temperature'];
        $card['priority'] = $scored['temperature'];
        $store['customers'][$id] = $card;
        $ok = sinko_dea_crm_write($store);
        if (!$ok) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'crm_error', 'via' => 'own');
        }
        sinko_dea_log_function_call('create_lead', $data, array('recorded' => true, 'duplicate' => true, 'id' => $id));
        return array('recorded' => true, 'duplicate' => true, 'reason' => 'duplicate', 'via' => 'own', 'id' => $id, 'customer' => $card);
    }

    $id = sinko_dea_crm_next_id($store, 'cus');
    $card = array(
        'id' => $id,
        'name' => $check['name'],
        'surname' => $check['surname'],
        'phone' => $check['phone'],
        'email' => $check['email'],
        'phone_norm' => $check['phone'],
        'email_norm' => $check['email'],
        'stage' => '04_contact_received',
        'status' => 'open',
        'kind' => $kind,
        'site' => isset($data['site']) ? (string) $data['site'] : (isset($data['source']) ? (string) $data['source'] : ''),
        'session_id' => isset($data['session_id']) ? (string) $data['session_id'] : '',
        'categories' => isset($data['categories']) && is_array($data['categories']) ? $data['categories'] : array(),
        'skus' => isset($data['skus']) && is_array($data['skus']) ? $data['skus'] : array(),
        'purchase_format' => isset($data['purchase_format']) ? (string) $data['purchase_format'] : $kind,
        'consent' => true,
        'marketing_consent' => !empty($data['marketing_consent']),
        'consent_at' => $now,
        'request_kind' => isset($data['kind']) ? (string) $data['kind'] : '',
        'positions' => isset($data['positions']) ? (string) $data['positions'] : '',
        'city' => isset($data['city']) ? (string) $data['city'] : '',
        'business' => isset($data['business']) ? (string) $data['business'] : '',
            'source' => isset($data['source']) ? (string) $data['source'] : '',
        'source_channel' => isset($data['source_channel']) ? (string) $data['source_channel'] : 'чат Деи',
        'channel' => isset($data['channel']) ? (string) $data['channel'] : $kind,
        'brand' => isset($data['brand']) ? (string) $data['brand'] : '',
        'quantity' => isset($data['quantity']) ? (string) $data['quantity'] : '',
        'budget' => '',
        'needs' => isset($data['positions']) ? (string) $data['positions'] : '',
        'objections' => '',
        'priority' => '',
        'next_action' => '',
        'manager' => '',
        'consent_source' => 'widget',
        'orders' => array(),
        'first_seen' => $now,
        'last_seen' => $now,
        'summary' => '',
        'history' => array(array('at' => $now, 'kind' => 'created')),
        'is_test' => $is_test,
        'created_at' => $now,
        'updated_at' => $now,
    );
    $card = sinko_dea_classify_customer($card);
    $scored = sinko_dea_calculate_lead_score($card);
    $card['score'] = $scored['score'];
    $card['temperature'] = $scored['temperature'];
    $card['priority'] = $scored['temperature'];
    $card['next_action'] = $scored['temperature'] === 'hot' ? 'Связаться с клиентом' : '';
    $store['customers'][$id] = $card;
    if (!empty($card['session_id'])) {
        if (!isset($store['sessions'][$card['session_id']])) {
            $store['sessions'][$card['session_id']] = array(
                'id' => $card['session_id'],
                'anonymous' => false,
                'customer_id' => $id,
                'site' => $card['site'],
                'stage' => $card['stage'],
                'created_at' => $now,
                'updated_at' => $now,
            );
        } else {
            $store['sessions'][$card['session_id']]['anonymous'] = false;
            $store['sessions'][$card['session_id']]['customer_id'] = $id;
            $store['sessions'][$card['session_id']]['updated_at'] = $now;
        }
    }
    $ok = sinko_dea_crm_write($store);
    if (!$ok) {
        sinko_dea_log_function_call('create_lead', $data, array('recorded' => false, 'reason' => 'crm_error'), false);
        return array('recorded' => false, 'duplicate' => false, 'reason' => 'crm_error', 'via' => 'own');
    }
    sinko_dea_log_function_call('create_lead', $data, array('recorded' => true, 'id' => $id));
    $created = array('recorded' => true, 'duplicate' => false, 'reason' => 'recorded', 'via' => 'own', 'id' => $id, 'customer' => $card);
    if (function_exists('sinko_dea_notify_after_lead')) {
        sinko_dea_notify_after_lead($created, $data);
    }
    return $created;
}

function sinko_dea_update_lead($customer_id, $patch) {
    $store = sinko_dea_crm_read();
    if (empty($store['customers'][$customer_id]) || !is_array($store['customers'][$customer_id])) {
        sinko_dea_log_function_call('update_lead', array('id' => $customer_id), array('ok' => false), false);
        return array('ok' => false, 'reason' => 'not_found');
    }
    $patch = is_array($patch) ? $patch : array();
    $allowed = array('summary', 'stage', 'status', 'temperature', 'score', 'categories', 'skus', 'positions', 'marketing_consent');
    foreach ($allowed as $key) {
        if (array_key_exists($key, $patch)) {
            $store['customers'][$customer_id][$key] = $patch[$key];
        }
    }
    $store['customers'][$customer_id]['updated_at'] = gmdate('c');
    $ok = sinko_dea_crm_write($store);
    sinko_dea_log_function_call('update_lead', array('id' => $customer_id, 'patch' => $patch), array('ok' => $ok), $ok);
    return array('ok' => $ok, 'customer' => $store['customers'][$customer_id]);
}

function sinko_dea_crm_list_customers() {
    $store = sinko_dea_crm_read();
    return array_values($store['customers']);
}

function sinko_dea_crm_get_customer($id) {
    $store = sinko_dea_crm_read();
    return isset($store['customers'][$id]) ? $store['customers'][$id] : null;
}

function sinko_dea_crm_list_logs() {
    $store = sinko_dea_crm_read();
    return array_values($store['function_logs']);
}

function sinko_dea_crm_list_tasks() {
    $store = sinko_dea_crm_read();
    return array_values($store['tasks']);
}

function sinko_dea_crm_analytics() {
    $store = sinko_dea_crm_read();
    $by_stage = array();
    foreach (array_keys(sinko_dea_crm_stages()) as $stage) {
        $by_stage[$stage] = 0;
    }
    $by_temp = array('hot' => 0, 'warm' => 0, 'cold' => 0);
    $review = 0;
    foreach ($store['customers'] as $customer) {
        if (!is_array($customer) || !empty($customer['is_test'])) {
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
    $open_tasks = 0;
    foreach ($store['tasks'] as $task) {
        if (!is_array($task) || (isset($task['status']) ? $task['status'] : '') !== 'open') {
            continue;
        }
        $task_customer = isset($task['customer_id']) ? (string) $task['customer_id'] : '';
        if ($task_customer !== '' && !empty($store['customers'][$task_customer]['is_test'])) {
            continue;
        }
        $open_tasks++;
    }
    $dialogs = count($store['sessions']);
    $interested = 0;
    $without_contact = 0;
    foreach ($store['sessions'] as $session) {
        if (!is_array($session)) {
            continue;
        }
        if (!empty($session['anonymous']) || empty($session['customer_id'])) {
            $without_contact++;
        }
        $stage = isset($session['stage']) ? $session['stage'] : '';
        if (in_array($stage, array('02_need', '03_interested', '04_contact_received'), true)) {
            $interested++;
        }
    }
    $contacts = 0;
    $wholesale = 0;
    $retail = 0;
    $distribution = 0;
    $orders = 0;
    $purchases = 0;
    foreach ($store['customers'] as $customer) {
        if (!is_array($customer) || !empty($customer['is_test'])) {
            continue;
        }
        $contacts++;
        if ((isset($customer['kind']) ? $customer['kind'] : '') === 'wholesale') {
            $wholesale++;
        } else {
            $retail++;
        }
        $roles = isset($customer['roles']) && is_array($customer['roles']) ? $customer['roles'] : array();
        if (in_array('дистрибьютор', $roles, true)) {
            $distribution++;
        }
        if (in_array(isset($customer['stage']) ? $customer['stage'] : '', array('08_ordered', '09_purchased', '10_repeat'), true)) {
            $orders++;
        }
        if (in_array(isset($customer['stage']) ? $customer['stage'] : '', array('09_purchased', '10_repeat'), true)) {
            $purchases++;
        }
        if (in_array(isset($customer['stage']) ? $customer['stage'] : '', array('03_interested', '04_contact_received', '05_qualified', '06_offer', '07_awaiting'), true)) {
            $interested++;
        }
    }
    return array(
        'customers' => $contacts,
        'sessions' => $dialogs,
        'dialogs' => $dialogs,
        'interested' => $interested,
        'contacts' => $contacts,
        'dialog_to_contact' => $dialogs ? round($contacts / $dialogs, 3) : 0,
        'wholesale_leads' => $wholesale,
        'retail_leads' => $retail,
        'distribution' => $distribution,
        'hot' => $by_temp['hot'],
        'orders' => $orders,
        'purchases' => $purchases,
        'contact_to_purchase' => $contacts ? round($purchases / $contacts, 3) : 0,
        'without_contact' => $without_contact,
        'tasks_open' => $open_tasks,
        'logs' => count($store['function_logs']),
        'needs_manual_review' => $review,
        'by_stage' => $by_stage,
        'by_temperature' => $by_temp,
    );
}

function sinko_dea_crm_refuse_contact($session_id) {
    $store = sinko_dea_crm_read();
    $session_id = (string) $session_id;
    if ($session_id !== '' && isset($store['sessions'][$session_id])) {
        $store['sessions'][$session_id]['contact_refused'] = true;
        $store['sessions'][$session_id]['stage'] = 'refused_contact';
        $store['sessions'][$session_id]['anonymous'] = true;
        $store['sessions'][$session_id]['updated_at'] = gmdate('c');
        sinko_dea_crm_write($store);
    }
    return array('refused' => true, 'customer_created' => false);
}

class Sinko_Dea_Own_Crm {
    public function submit($lead) {
        $lead = is_array($lead) ? $lead : array();
        if (empty($lead['consent']) && empty($lead['crm_consent'])) {
            $lead['consent'] = true;
        }
        if (empty($lead['first_name']) && !empty($lead['name'])) {
            $parts = preg_split('/\s+/u', trim((string) $lead['name']));
            if (empty($lead['last_name']) && count($parts) >= 2) {
                $lead['last_name'] = $parts[0];
                $lead['first_name'] = $parts[1];
            } else {
                $lead['first_name'] = $lead['name'];
            }
        }
        $result = sinko_dea_create_lead($lead);
        if (!empty($result['recorded']) && !empty($result['id']) && function_exists('maat_wl_store_new')) {
            $mapped = maat_wl_store_new(array(
                'id' => 'dea-' . $result['id'],
                'externalId' => 'dea:' . $result['id'],
                'receivedAt' => gmdate('c'),
                'name' => trim((isset($lead['last_name']) ? $lead['last_name'] : '') . ' ' . (isset($lead['first_name']) ? $lead['first_name'] : (isset($lead['name']) ? $lead['name'] : ''))),
                'phone' => isset($lead['phone']) ? $lead['phone'] : '',
                'email' => isset($lead['email']) ? $lead['email'] : '',
                'channel' => 'site-chat',
                'source' => 'site',
                'referrer' => 'dea',
                'request' => 'Заявка Деи. ' . (isset($lead['positions']) ? $lead['positions'] : ''),
                'review' => 'inbox',
                'reviewReason' => 'Заявка Деи',
            ), 'dea');
            if (!is_array($mapped) || empty($mapped['lead'])) {
                sinko_dea_log_function_call('maat_inbox_map', array('id' => $result['id']), array('mapped' => false), false);
            }
        }
        return array(
            'recorded' => !empty($result['recorded']),
            'duplicate' => !empty($result['duplicate']),
            'reason' => isset($result['reason']) ? $result['reason'] : 'crm_error',
            'via' => 'own',
            'id' => isset($result['id']) ? $result['id'] : '',
            'status' => isset($result['status']) ? $result['status'] : '',
            'customer' => isset($result['customer']) ? $result['customer'] : null,
        );
    }
}

class Sinko_Dea_Composite_Crm {
    private $own;
    private $bitrix;

    public function __construct($own, $bitrix = null) {
        $this->own = $own;
        $this->bitrix = $bitrix;
    }

    public function submit($lead) {
        $result = $this->own->submit($lead);
        if (empty($result['recorded'])) {
            return $result;
        }
        if ($this->bitrix && is_object($this->bitrix) && method_exists($this->bitrix, 'submit')) {
            $mirror = $this->bitrix->submit($lead);
            if (empty($mirror['recorded'])) {
                sinko_dea_log_function_call('bitrix_mirror', array(
                    'phone' => isset($lead['phone']) ? $lead['phone'] : '',
                    'email' => isset($lead['email']) ? $lead['email'] : '',
                ), array(
                    'mirrored' => false,
                    'reason' => isset($mirror['reason']) ? $mirror['reason'] : 'bitrix_failed',
                ), false);
                $result['bitrix_mirror'] = 'failed';
            } else {
                $result['bitrix_mirror'] = 'ok';
            }
        }
        return $result;
    }
}

function sinko_dea_crm_can_manage() {
    if (!defined('ABSPATH')) {
        return true;
    }
    return function_exists('current_user_can') && current_user_can('manage_options');
}

function sinko_dea_crm_rest_payload($route, $request = null) {
    if (!sinko_dea_crm_can_manage()) {
        return array('error' => 'forbidden', 'status' => 403);
    }
    if ($route === 'customers') {
        return array('customers' => sinko_dea_crm_list_customers(), 'stages' => sinko_dea_crm_stages());
    }
    if ($route === 'logs') {
        return array('logs' => sinko_dea_crm_list_logs());
    }
    if ($route === 'tasks') {
        return array('tasks' => sinko_dea_crm_list_tasks());
    }
    if ($route === 'analytics') {
        return sinko_dea_crm_analytics();
    }
    return array('error' => 'unknown', 'status' => 404);
}
