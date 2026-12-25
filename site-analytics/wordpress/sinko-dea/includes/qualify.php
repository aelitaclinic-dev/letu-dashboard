<?php
/**
 * Квалификация оптового лида, карточка для менеджера и одно уведомление.
 * Битрикс24 не является условием сохранения карточки.
 */

function sinko_dea_qual_statuses() {
    return array(
        'new' => 'Новая',
        'clarify' => 'Нужно уточнить',
        'qualified' => 'Квал-лид',
    );
}

function sinko_dea_qual_role($text) {
    $norm = function_exists('sinko_dea_norm') ? sinko_dea_norm($text) : strtolower((string) $text);
    if (strpos($norm, 'дистриб') !== false) {
        return 'дистрибьютор';
    }
    if (strpos($norm, 'магазин') !== false) {
        return 'магазин';
    }
    if (strpos($norm, 'салон') !== false) {
        return 'салон';
    }
    if (strpos($norm, 'мастер') !== false || strpos($norm, 'парикмахер') !== false || strpos($norm, 'колорист') !== false) {
        return 'мастер';
    }
    return '';
}

function sinko_dea_qual_purchase($text) {
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    $norm = function_exists('sinko_dea_norm') ? sinko_dea_norm($text) : strtolower($text);
    if (strpos($norm, 'не знаю') !== false || strpos($norm, 'пока не') !== false) {
        return 'пока не знаю';
    }
    return $text;
}

function sinko_dea_qual_amount($text) {
    if (preg_match('/(\d[\d\s]{2,})\s*(₽|руб)/ui', (string) $text, $match)) {
        return (int) preg_replace('/\D/', '', $match[1]);
    }
    if (preg_match('/^\d[\d\s]*$/', trim((string) $text))) {
        return (int) preg_replace('/\D/', '', (string) $text);
    }
    if (preg_match('/(?:сумма|закупк[аи]|бюджет|на)\s*(\d[\d\s]{3,})/ui', (string) $text, $match)) {
        return (int) preg_replace('/\D/', '', $match[1]);
    }
    return 0;
}

function sinko_dea_qual_missing($card) {
    $missing = array();
    if (sinko_dea_qual_role(isset($card['business']) ? $card['business'] : '') === '' && sinko_dea_qual_role(isset($card['role']) ? $card['role'] : '') === '') {
        $missing[] = 'кто обращается: мастер, салон, магазин или дистрибьютор';
    }
    if (trim((string) (isset($card['city']) ? $card['city'] : '')) === '') {
        $missing[] = 'город';
    }
    $interest = trim((string) (isset($card['interest']) ? $card['interest'] : (isset($card['positions']) ? $card['positions'] : '')));
    if ($interest === '' || $interest === 'оптовый прайс') {
        $missing[] = 'интересующие продукты';
    }
    if (trim((string) (isset($card['purchase_guide']) ? $card['purchase_guide'] : '')) === '') {
        $missing[] = 'ориентир по закупке: сумма, объём или «пока не знаю»';
    }
    return $missing;
}

function sinko_dea_qual_evaluate($card) {
    $card = is_array($card) ? $card : array();
    if (!empty($card['qual_manual']) && !empty($card['qual_status'])) {
        return array(
            'status' => $card['qual_status'],
            'basis' => isset($card['qual_basis']) ? $card['qual_basis'] : 'Статус исправлен вручную.',
        );
    }
    $role = sinko_dea_qual_role(isset($card['role']) && $card['role'] !== '' ? $card['role'] : (isset($card['business']) ? $card['business'] : ''));
    $city = trim((string) (isset($card['city']) ? $card['city'] : ''));
    $interest = trim((string) (isset($card['interest']) ? $card['interest'] : ''));
    $purchase = trim((string) (isset($card['purchase_guide']) ? $card['purchase_guide'] : ''));
    $missing = sinko_dea_qual_missing($card);
    $contacts = trim((string) (isset($card['phone_norm']) ? $card['phone_norm'] : (isset($card['phone']) ? $card['phone'] : ''))) !== ''
        && trim((string) (isset($card['email_norm']) ? $card['email_norm'] : (isset($card['email']) ? $card['email'] : ''))) !== '';
    if (!$contacts) {
        return array('status' => 'new', 'basis' => 'Контакты ещё не получены.');
    }
    if ($missing) {
        return array(
            'status' => 'clarify',
            'basis' => 'Контакты получены. Не хватает: ' . implode(', ', $missing) . '.',
        );
    }
    if ($purchase === 'пока не знаю') {
        return array('status' => 'clarify', 'basis' => 'Профиль и запрос есть, но ориентир по закупке пока не назван.');
    }
    $amount = sinko_dea_qual_amount($purchase);
    if ($amount > 0 && $amount < 10000) {
        return array('status' => 'clarify', 'basis' => 'Ориентир по закупке ниже действующего опта от 10 000 ₽.');
    }
    if ($role === '') {
        return array('status' => 'clarify', 'basis' => 'Профессиональный профиль не подтверждён.');
    }
    $volume_ok = $amount === 0 && preg_match('/\d/', $purchase) && !preg_match('/₽|руб/ui', $purchase);
    $purchase_ok = $amount >= 10000 || $volume_ok;
    if (!$purchase_ok) {
        return array('status' => 'clarify', 'basis' => 'Ориентир по закупке пока не похож на сумму или объём.');
    }
    return array(
        'status' => 'qualified',
        'basis' => 'Подтверждены роль «' . $role . '», город, интерес и ориентир по закупке, который соответствует опту от 10 000 ₽.',
    );
}

function sinko_dea_qual_draft($card) {
    $name = trim((string) (isset($card['name']) ? $card['name'] : ''));
    $hello = $name === '' ? 'Здравствуйте!' : ('Здравствуйте, ' . $name . '!');
    $city = trim((string) (isset($card['city']) ? $card['city'] : ''));
    $role = sinko_dea_qual_role(isset($card['role']) && $card['role'] !== '' ? $card['role'] : (isset($card['business']) ? $card['business'] : ''));
    $interest = trim((string) (isset($card['interest']) ? $card['interest'] : ''));
    $parts = array($hello, '');
    $who = array();
    if ($city !== '') {
        $who[] = 'из города ' . $city;
    }
    if ($role !== '') {
        $who[] = 'как ' . $role;
    }
    if ($who) {
        $parts[] = 'Вы обратились ' . implode(' ', $who) . '.';
    }
    if ($interest !== '') {
        $parts[] = 'По интересу «' . $interest . '» подготовлю оптовые условия.';
    } else {
        $parts[] = 'Напишите, какие продукты интересны, и я подготовлю оптовые условия.';
    }
    $parts[] = 'Оптовый прайс отправит менеджер.';
    $parts[] = '';
    $parts[] = 'Команда SINKO STYLING';
    return implode("\n", $parts);
}

function sinko_dea_lead_card_url($customer_id) {
    $customer_id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $customer_id);
    if ($customer_id === '' || !function_exists('admin_url')) {
        return '';
    }
    return admin_url('admin.php?page=sinko-dea-leads&lead=' . rawurlencode($customer_id));
}

function sinko_dea_qual_apply($customer_id, $patch) {
    $store = sinko_dea_crm_read();
    if (empty($store['customers'][$customer_id]) || !is_array($store['customers'][$customer_id])) {
        return array('ok' => false, 'reason' => 'not_found');
    }
    $card = $store['customers'][$customer_id];
    $patch = is_array($patch) ? $patch : array();
    foreach (array('city', 'business', 'role', 'interest', 'purchase_guide', 'positions', 'request_url', 'source_channel', 'submission_id') as $key) {
        if (!empty($patch[$key])) {
            $card[$key] = (string) $patch[$key];
        }
    }
    if (!empty($patch['submission_id'])) {
        $ids = isset($card['submission_ids']) && is_array($card['submission_ids']) ? $card['submission_ids'] : array();
        if (!in_array($patch['submission_id'], $ids, true)) {
            $ids[] = (string) $patch['submission_id'];
        }
        $card['submission_ids'] = $ids;
    }
    if (!empty($patch['history_note'])) {
        $history = isset($card['history']) && is_array($card['history']) ? $card['history'] : array();
        $history[] = array(
            'at' => gmdate('c'),
            'kind' => 'inquiry',
            'request' => function_exists('sinko_dea_crm_mask_text') ? sinko_dea_crm_mask_text((string) $patch['history_note']) : (string) $patch['history_note'],
            'site' => isset($patch['site']) ? (string) $patch['site'] : '',
            'channel' => isset($patch['source_channel']) ? (string) $patch['source_channel'] : '',
        );
        $card['history'] = array_slice($history, -40);
    }
    $before = isset($card['qual_status']) ? $card['qual_status'] : '';
    if (!empty($card['qual_manual']) && !empty($card['qual_status'])) {
        $eval = array(
            'status' => $card['qual_status'],
            'basis' => isset($card['qual_basis']) ? $card['qual_basis'] : 'Статус исправлен вручную.',
        );
    } else {
        $eval = sinko_dea_qual_evaluate($card);
    }
    $card['qual_status'] = $eval['status'];
    $card['qual_basis'] = $eval['basis'];
    $card['qual_label'] = sinko_dea_qual_statuses()[$eval['status']];
    $card['draft_reply'] = sinko_dea_qual_draft($card);
    $card['card_url'] = sinko_dea_lead_card_url($customer_id);
    $card['updated_at'] = gmdate('c');
    $store['customers'][$customer_id] = $card;
    $ok = sinko_dea_crm_write($store);
    return array('ok' => $ok, 'customer' => $card, 'became_qualified' => $before !== 'qualified' && $eval['status'] === 'qualified');
}

function sinko_dea_submission_seen($submission_id) {
    $submission_id = (string) $submission_id;
    if ($submission_id === '') {
        return '';
    }
    $store = sinko_dea_crm_read();
    foreach ($store['customers'] as $card) {
        if (!is_array($card)) {
            continue;
        }
        $ids = isset($card['submission_ids']) && is_array($card['submission_ids']) ? $card['submission_ids'] : array();
        if (in_array($submission_id, $ids, true)) {
            return isset($card['id']) ? (string) $card['id'] : '';
        }
    }
    return '';
}

function sinko_dea_notify_recipient() {
    if (function_exists('maat_dea_notify_settings')) {
        $settings = maat_dea_notify_settings();
        $email_ok = !empty($settings['email_to']) && (function_exists('is_email') ? is_email($settings['email_to']) : (bool) filter_var($settings['email_to'], FILTER_VALIDATE_EMAIL));
        if (!empty($settings['email_enabled']) && $email_ok) {
            return array('channel' => 'email', 'to' => $settings['email_to'], 'confirmed' => !empty($settings['last_success_at']));
        }
    }
    if (function_exists('get_option')) {
        $admin = (string) get_option('admin_email');
        $admin_ok = $admin !== '' && (function_exists('is_email') ? is_email($admin) : (bool) filter_var($admin, FILTER_VALIDATE_EMAIL));
        if ($admin_ok) {
            return array('channel' => 'email', 'to' => $admin, 'confirmed' => false);
        }
    }
    return array('channel' => '', 'to' => '', 'confirmed' => false);
}

function sinko_dea_notify_text($card, $event) {
    $labels = sinko_dea_qual_statuses();
    $status = isset($card['qual_status']) ? $card['qual_status'] : 'new';
    $lines = array(
        $event === 'qualified' ? 'Лид стал квал-лидом.' : 'Новая оптовая заявка.',
        'Сайт: ' . (isset($card['site']) ? $card['site'] : ''),
        'Источник: ' . (isset($card['source_channel']) ? $card['source_channel'] : ''),
        'Имя: ' . trim((isset($card['surname']) ? $card['surname'] : '') . ' ' . (isset($card['name']) ? $card['name'] : '')),
        'Телефон: ' . (isset($card['phone']) ? $card['phone'] : ''),
        'Email: ' . (isset($card['email']) ? $card['email'] : ''),
        'Город: ' . (isset($card['city']) && $card['city'] !== '' ? $card['city'] : 'не указан'),
        'Роль: ' . (isset($card['role']) && $card['role'] !== '' ? $card['role'] : (isset($card['business']) && $card['business'] !== '' ? $card['business'] : 'не указана')),
        'Интерес: ' . (isset($card['interest']) && $card['interest'] !== '' ? $card['interest'] : 'не указан'),
        'Закупка: ' . (isset($card['purchase_guide']) && $card['purchase_guide'] !== '' ? $card['purchase_guide'] : 'не указана'),
        'Статус: ' . (isset($labels[$status]) ? $labels[$status] : $status),
        'Основание: ' . (isset($card['qual_basis']) ? $card['qual_basis'] : ''),
        'Карточка: ' . (isset($card['card_url']) ? $card['card_url'] : sinko_dea_lead_card_url(isset($card['id']) ? $card['id'] : '')),
    );
    if (!empty($card['is_test'])) {
        array_unshift($lines, 'ТЕСТ. Запись исключена из рабочих счётчиков.');
    }
    return implode("\n", $lines);
}

function sinko_dea_notify_wholesale($customer_id, $event, $submission_id) {
    $card = sinko_dea_crm_get_customer($customer_id);
    if (!is_array($card)) {
        return array('sent' => false, 'reason' => 'no_card');
    }
    if ($event === 'qualified') {
        return array('sent' => false, 'reason' => 'qualification_update');
    }
    if (!function_exists('sinko_dea_notify_new_lead')) {
        return array('sent' => false, 'reason' => 'notify_unavailable');
    }
    $type = function_exists('sinko_dea_notify_request_type') ? sinko_dea_notify_request_type($card, 'чат Деи') : 'чат Деи';
    $result = sinko_dea_notify_new_lead($customer_id, $type, array(
        'site' => isset($card['site']) ? $card['site'] : '',
    ));
    $store = sinko_dea_crm_read();
    if (!empty($store['customers'][$customer_id])) {
        $store['customers'][$customer_id]['notify_status'] = !empty($result['sent']) ? 'handed_to_mail' : (isset($result['reason']) ? $result['reason'] : 'mail_failed');
        sinko_dea_crm_write($store);
    }
    return $result;
}

function sinko_dea_after_wholesale_saved($customer_id, $payload) {
    $payload = is_array($payload) ? $payload : array();
    $submission_id = isset($payload['submission_id']) ? (string) $payload['submission_id'] : '';
    $seen = sinko_dea_submission_seen($submission_id);
    if ($seen !== '' && $seen !== (string) $customer_id) {
        $customer_id = $seen;
    }
    $already = $seen !== '';
    $applied = sinko_dea_qual_apply($customer_id, array(
        'city' => isset($payload['city']) ? $payload['city'] : '',
        'business' => isset($payload['business']) ? $payload['business'] : '',
        'role' => isset($payload['role']) ? $payload['role'] : '',
        'interest' => isset($payload['interest']) ? $payload['interest'] : '',
        'purchase_guide' => isset($payload['purchase_guide']) ? $payload['purchase_guide'] : '',
        'positions' => isset($payload['interest']) ? $payload['interest'] : '',
        'request_url' => isset($payload['request_url']) ? $payload['request_url'] : '',
        'source_channel' => isset($payload['source_channel']) ? $payload['source_channel'] : '',
        'submission_id' => $submission_id,
        'history_note' => $already ? '' : (isset($payload['history_note']) ? $payload['history_note'] : 'Оптовое обращение'),
        'site' => isset($payload['site']) ? $payload['site'] : '',
    ));
    if (empty($applied['ok'])) {
        return $applied;
    }
    $notify_created = !isset($payload['notify_created']) || !empty($payload['notify_created']);
    if (!$already && $notify_created) {
        sinko_dea_notify_wholesale($customer_id, 'created', $submission_id !== '' ? $submission_id : ('card-' . $customer_id));
    }
    if (!empty($applied['became_qualified'])) {
        sinko_dea_notify_wholesale($customer_id, 'qualified', $submission_id);
    }
    $applied['customer'] = sinko_dea_crm_get_customer($customer_id);
    $applied['replay'] = $already;
    return $applied;
}

function sinko_dea_ingest_wholesale_lead($payload) {
    $payload = is_array($payload) ? $payload : array();
    $submission_id = isset($payload['submission_id']) ? (string) $payload['submission_id'] : '';
    $seen = sinko_dea_submission_seen($submission_id);
    if ($seen !== '') {
        return array('recorded' => true, 'duplicate' => true, 'id' => $seen, 'replay' => true, 'customer' => sinko_dea_crm_get_customer($seen));
    }
    $name = trim((string) (isset($payload['name']) ? $payload['name'] : ''));
    $parts = preg_split('/\s+/u', $name);
    $first = isset($payload['first_name']) && $payload['first_name'] !== '' ? $payload['first_name'] : (count($parts) > 1 ? $parts[count($parts) - 1] : $name);
    $last = isset($payload['last_name']) && $payload['last_name'] !== '' ? $payload['last_name'] : (count($parts) > 1 ? $parts[0] : 'Заявка');
    $lead = array(
        'name' => $name !== '' ? $name : trim($last . ' ' . $first),
        'first_name' => $first,
        'last_name' => $last,
        'phone' => isset($payload['phone']) ? $payload['phone'] : '',
        'email' => isset($payload['email']) ? $payload['email'] : '',
        'city' => isset($payload['city']) ? $payload['city'] : '',
        'business' => isset($payload['role']) ? $payload['role'] : '',
        'positions' => isset($payload['interest']) ? $payload['interest'] : '',
        'kind' => 'оптовый прайс',
        'channel' => 'wholesale',
        'purchase_format' => 'wholesale',
        'source' => isset($payload['site']) ? $payload['site'] : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'site' => isset($payload['site']) ? $payload['site'] : '',
        'source_channel' => isset($payload['source_channel']) ? $payload['source_channel'] : 'форма обратной связи',
        'consent' => true,
        'crm_consent' => true,
    );
    $crm = new Sinko_Dea_Own_Crm();
    $result = $crm->submit($lead);
    if (function_exists('sinko_dea_form_log_append')) {
        sinko_dea_form_log_append($payload, $result);
    }
    if (empty($result['recorded']) || empty($result['id'])) {
        return $result;
    }
    $payload['history_note'] = !empty($result['duplicate'])
        ? 'Повторное обращение по совпадающему телефону или email.'
        : 'Оптовое обращение';
    $after = sinko_dea_after_wholesale_saved($result['id'], $payload);
    $result['customer'] = isset($after['customer']) ? $after['customer'] : $result['customer'];
    $result['replay'] = false;
    return $result;
}

function sinko_dea_qual_question($card) {
    $missing = sinko_dea_qual_missing(is_array($card) ? $card : array());
    if (!$missing) {
        return '';
    }
    return 'Чтобы передать запрос менеджеру, уточните: ' . implode('; ', $missing) . '.';
}

function sinko_dea_qual_parse_answer($text) {
    $text = trim((string) $text);
    $out = array();
    $role = sinko_dea_qual_role($text);
    if ($role !== '') {
        $out['role'] = $role;
        $out['business'] = $role;
    }
    if (preg_match('/город\s*[:\-]?\s*([A-Za-zА-Яа-яЁё\- ]{2,40})/ui', $text, $match)) {
        $out['city'] = trim($match[1], " \t,.");
    }
    if (preg_match('/(?:интерес|продукт[ыа]?|нужн[ыао])\s*[:\-]?\s*([^,;]+)/ui', $text, $match)) {
        $out['interest'] = trim($match[1]);
    }
    $purchase = sinko_dea_qual_purchase($text);
    if ($purchase === 'пока не знаю') {
        $out['purchase_guide'] = $purchase;
    } elseif (preg_match('/(?:закупк[аи]|сумма|объ[её]м|бюджет)\s*[:\-]?\s*([^,;]+)/ui', $text, $match)) {
        $out['purchase_guide'] = sinko_dea_qual_purchase($match[1]);
    } elseif (preg_match('/\d[\d\s]{2,}\s*(?:₽|руб)?/u', $text, $match) || preg_match('/\d+\s*(?:шт|флакон|упаков)/ui', $text, $match)) {
        $out['purchase_guide'] = trim($match[0]);
    }
    $parts = preg_split('/\s*,\s*/u', $text);
    if (is_array($parts)) {
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (empty($out['role']) && sinko_dea_qual_role($part) !== '') {
                $out['role'] = sinko_dea_qual_role($part);
                $out['business'] = $out['role'];
                continue;
            }
            if (empty($out['city']) && preg_match('/^[A-Za-zА-Яа-яЁё\-]{2,30}$/u', $part) && sinko_dea_qual_role($part) === '') {
                $out['city'] = $part;
                continue;
            }
            if (empty($out['purchase_guide']) && (sinko_dea_qual_purchase($part) === 'пока не знаю' || preg_match('/\d/', $part))) {
                $out['purchase_guide'] = sinko_dea_qual_purchase($part);
                continue;
            }
            if (empty($out['interest']) && !preg_match('/\d/', $part) && sinko_dea_qual_role($part) === '') {
                $out['interest'] = $part;
            }
        }
    }
    if (empty($out['interest']) && preg_match('/fm|шампун|маск|кератин|бальзам|оксид|красит/ui', $text)) {
        $out['interest'] = $text;
    }
    return $out;
}

function sinko_dea_handle_qualify_answer($state, $text) {
    $customer_id = isset($state['customer_id']) ? (string) $state['customer_id'] : '';
    if ($customer_id === '') {
        return null;
    }
    $looks_like_contacts = function_exists('sinko_dea_phone') && sinko_dea_phone($text) !== '' && function_exists('sinko_dea_email') && sinko_dea_email($text) !== '';
    if ($looks_like_contacts) {
        $state['awaiting'] = 'qualify';
        return sinko_dea_reply(array('Заявка с этим телефоном уже записана. Вторую не создаю.', sinko_dea_qual_question(sinko_dea_crm_get_customer($customer_id))), array(), array(), $state, array());
    }
    $parsed = sinko_dea_qual_parse_answer($text);
    $parsed['submission_id'] = isset($state['session_id']) && $state['session_id'] !== '' ? ('chat-qual-' . $state['session_id'] . '-' . substr(md5($text), 0, 8)) : ('chat-qual-' . $customer_id . '-' . substr(md5($text), 0, 8));
    $parsed['history_note'] = 'Уточнение квалификации';
    $parsed['site'] = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    $parsed['source_channel'] = 'чат Деи';
    $parsed['notify_created'] = false;
    $applied = sinko_dea_after_wholesale_saved($customer_id, $parsed);
    $card = isset($applied['customer']) && is_array($applied['customer']) ? $applied['customer'] : sinko_dea_crm_get_customer($customer_id);
    $messages = array('Записала уточнение в карточку заявки.');
    $question = sinko_dea_qual_question($card);
    $status = is_array($card) && isset($card['qual_status']) ? $card['qual_status'] : '';
    if ($question !== '') {
        $messages[] = $question;
        $state['awaiting'] = 'qualify';
    } elseif ($status === 'qualified') {
        $messages[] = 'Данных достаточно. Менеджер отправит оптовый прайс на почту.';
        $state['awaiting'] = 'wholesale_done';
    } else {
        $messages[] = 'Запрос сохранён. Менеджер уточнит недостающие условия и отправит оптовый прайс.';
        $state['awaiting'] = 'qualify';
    }
    return sinko_dea_reply($messages, array(), array(), $state, array());
}

function sinko_dea_wholesale_saved_reply($reply, $customer_id, $payload) {
    $after = sinko_dea_after_wholesale_saved($customer_id, $payload);
    $card = isset($after['customer']) ? $after['customer'] : null;
    $question = sinko_dea_qual_question($card);
    if ($question !== '' && isset($reply['messages']) && is_array($reply['messages'])) {
        $reply['messages'][] = $question;
        $reply['state']['awaiting'] = 'qualify';
        $reply['state']['customer_id'] = $customer_id;
    }
    return $reply;
}

if (defined('ABSPATH')) {
    add_action('fluentform/submission_inserted', 'sinko_dea_fluent_wholesale_submission', 20, 3);
    add_action('fluentform_submission_inserted', 'sinko_dea_fluent_wholesale_submission', 20, 3);
    add_action('admin_menu', 'sinko_dea_leads_admin_menu');
    add_action('admin_post_sinko_dea_lead_update', 'sinko_dea_lead_admin_update');
}

function sinko_dea_fluent_wholesale_submission($submission_id, $form_data, $form) {
    $form_id = 0;
    if (is_object($form) && isset($form->id)) {
        $form_id = (int) $form->id;
    } elseif (is_array($form) && isset($form['id'])) {
        $form_id = (int) $form['id'];
    } elseif (is_numeric($form)) {
        $form_id = (int) $form;
    }
    if ($form_id !== 3 || !is_array($form_data)) {
        return;
    }
    $site = function_exists('home_url') ? wp_parse_url(home_url(), PHP_URL_HOST) : '';
    if ($site !== 'maat-impera.ru') {
        return;
    }
    sinko_dea_ingest_wholesale_lead(array(
        'submission_id' => 'fluentform:3:' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $submission_id),
        'name' => isset($form_data['input_text_1']) ? $form_data['input_text_1'] : '',
        'first_name' => isset($form_data['input_text_1']) ? $form_data['input_text_1'] : '',
        'last_name' => 'Заявка',
        'phone' => isset($form_data['input_text']) ? $form_data['input_text'] : '',
        'email' => isset($form_data['email']) ? $form_data['email'] : '',
        'city' => isset($form_data['sinko_city']) ? $form_data['sinko_city'] : '',
        'role' => isset($form_data['sinko_role']) ? $form_data['sinko_role'] : '',
        'interest' => !empty($form_data['sinko_interest']) ? $form_data['sinko_interest'] : (isset($form_data['input_text_2']) ? $form_data['input_text_2'] : ''),
        'purchase_guide' => isset($form_data['sinko_purchase']) ? $form_data['sinko_purchase'] : '',
        'site' => 'maat-impera.ru',
        'source_channel' => 'форма «Получить прайс»',
        'request_url' => admin_url('admin.php?page=fluent_forms&route=entries&form_id=3#/entries/' . rawurlencode((string) $submission_id)),
    ));
}

function sinko_dea_leads_admin_menu() {
    add_menu_page('Лиды Деи', 'Лиды Деи', 'manage_options', 'sinko-dea-leads', 'sinko_dea_leads_admin_page', 'dashicons-id', 58);
}

function sinko_dea_leads_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $lead_id = isset($_GET['lead']) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $_GET['lead']) : '';
    echo '<div class="wrap"><h1>Лиды Деи</h1>';
    if ($lead_id !== '') {
        $card = sinko_dea_crm_get_customer($lead_id);
        if (!$card) {
            echo '<p>Карточка не найдена.</p></div>';
            return;
        }
        $labels = sinko_dea_qual_statuses();
        echo '<p><a href="' . esc_url(admin_url('admin.php?page=sinko-dea-leads')) . '">К списку</a></p>';
        echo '<h2>' . esc_html(trim($card['surname'] . ' ' . $card['name'])) . (!empty($card['is_test']) ? ' · ТЕСТ' : '') . '</h2>';
        echo '<p>ID ' . esc_html($card['id']) . ' · ' . esc_html(isset($card['created_at']) ? $card['created_at'] : '') . '</p>';
        echo '<p>' . esc_html($card['phone']) . ' · ' . esc_html($card['email']) . '</p>';
        echo '<p>Сайт: ' . esc_html(isset($card['site']) ? $card['site'] : '') . ' · источник: ' . esc_html(isset($card['source_channel']) ? $card['source_channel'] : '') . '</p>';
        echo '<p>Город: ' . esc_html(isset($card['city']) ? $card['city'] : '') . ' · роль: ' . esc_html(isset($card['role']) ? $card['role'] : '') . '</p>';
        echo '<p>Интерес: ' . esc_html(isset($card['interest']) ? $card['interest'] : '') . '</p>';
        echo '<p>Закупка: ' . esc_html(isset($card['purchase_guide']) ? $card['purchase_guide'] : '') . '</p>';
        echo '<p>Статус: ' . esc_html(isset($card['qual_label']) ? $card['qual_label'] : '') . '</p>';
        echo '<p>Основание: ' . esc_html(isset($card['qual_basis']) ? $card['qual_basis'] : '') . '</p>';
        if (!empty($card['request_url'])) {
            echo '<p>Заявка: <a href="' . esc_url($card['request_url']) . '">' . esc_html($card['request_url']) . '</a></p>';
        }
        echo '<p>Уведомление: ' . esc_html(isset($card['notify_status']) ? $card['notify_status'] : '') . '</p>';
        echo '<p>Ответ отправлен: ' . esc_html(!empty($card['reply_sent_at']) ? $card['reply_sent_at'] : 'нет') . ' · прайс отправлен: ' . esc_html(!empty($card['price_sent_at']) ? $card['price_sent_at'] : 'нет') . '</p>';
        echo '<h3>Черновик ответа</h3><pre style="white-space:pre-wrap;max-width:720px">' . esc_html(isset($card['draft_reply']) ? $card['draft_reply'] : '') . '</pre>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('sinko_dea_lead_update');
        echo '<input type="hidden" name="action" value="sinko_dea_lead_update">';
        echo '<input type="hidden" name="lead" value="' . esc_attr($card['id']) . '">';
        echo '<p><label>Статус <select name="qual_status">';
        foreach ($labels as $key => $label) {
            echo '<option value="' . esc_attr($key) . '"' . selected(isset($card['qual_status']) ? $card['qual_status'] : '', $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></label></p>';
        echo '<p><label>Город <input name="city" value="' . esc_attr(isset($card['city']) ? $card['city'] : '') . '"></label></p>';
        echo '<p><label>Роль <input name="role" value="' . esc_attr(isset($card['role']) ? $card['role'] : '') . '"></label></p>';
        echo '<p><label>Интерес <input name="interest" value="' . esc_attr(isset($card['interest']) ? $card['interest'] : '') . '"></label></p>';
        echo '<p><label>Закупка <input name="purchase_guide" value="' . esc_attr(isset($card['purchase_guide']) ? $card['purchase_guide'] : '') . '"></label></p>';
        echo '<p><button class="button button-primary" name="save_qual" value="1">Сохранить квалификацию</button> ';
        echo '<button class="button" name="mark_reply" value="1">Ответ отправлен</button> ';
        echo '<button class="button" name="mark_price" value="1">Прайс отправлен</button></p>';
        echo '</form>';
        $history = isset($card['history']) && is_array($card['history']) ? $card['history'] : array();
        echo '<h3>История</h3><ul>';
        foreach ($history as $item) {
            echo '<li>' . esc_html((isset($item['at']) ? $item['at'] : '') . ' ' . (isset($item['kind']) ? $item['kind'] : '') . ' ' . (isset($item['request']) ? $item['request'] : '')) . '</li>';
        }
        echo '</ul></div>';
        return;
    }
    echo '<table class="widefat"><thead><tr><th>Клиент</th><th>Статус</th><th>Источник</th><th>Сайт</th></tr></thead><tbody>';
    foreach (sinko_dea_crm_list_customers() as $card) {
        if (!is_array($card)) {
            continue;
        }
        $url = admin_url('admin.php?page=sinko-dea-leads&lead=' . rawurlencode($card['id']));
        echo '<tr><td><a href="' . esc_url($url) . '">' . esc_html(trim($card['surname'] . ' ' . $card['name'])) . (!empty($card['is_test']) ? ' · ТЕСТ' : '') . '</a></td>';
        echo '<td>' . esc_html(isset($card['qual_label']) ? $card['qual_label'] : '') . '</td>';
        echo '<td>' . esc_html(isset($card['source_channel']) ? $card['source_channel'] : '') . '</td>';
        echo '<td>' . esc_html(isset($card['site']) ? $card['site'] : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function sinko_dea_lead_admin_update() {
    if (!current_user_can('manage_options') || !check_admin_referer('sinko_dea_lead_update')) {
        wp_die('Недостаточно прав.');
    }
    $lead_id = isset($_POST['lead']) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $_POST['lead']) : '';
    $store = sinko_dea_crm_read();
    if ($lead_id === '' || empty($store['customers'][$lead_id])) {
        wp_die('Карточка не найдена.');
    }
    if (!empty($_POST['mark_reply'])) {
        $store['customers'][$lead_id]['reply_sent_at'] = gmdate('c');
    } elseif (!empty($_POST['mark_price'])) {
        $store['customers'][$lead_id]['price_sent_at'] = gmdate('c');
    } else {
        $status = isset($_POST['qual_status']) ? (string) $_POST['qual_status'] : '';
        if (isset(sinko_dea_qual_statuses()[$status])) {
            $store['customers'][$lead_id]['qual_status'] = $status;
            $store['customers'][$lead_id]['qual_label'] = sinko_dea_qual_statuses()[$status];
            $store['customers'][$lead_id]['qual_manual'] = true;
            $store['customers'][$lead_id]['qual_basis'] = 'Статус исправлен вручную.';
        }
        foreach (array('city', 'role', 'interest', 'purchase_guide') as $key) {
            if (isset($_POST[$key])) {
                $store['customers'][$lead_id][$key] = sanitize_text_field(wp_unslash($_POST[$key]));
            }
        }
        if (empty($store['customers'][$lead_id]['qual_manual'])) {
            $eval = sinko_dea_qual_evaluate($store['customers'][$lead_id]);
            $store['customers'][$lead_id]['qual_status'] = $eval['status'];
            $store['customers'][$lead_id]['qual_basis'] = $eval['basis'];
            $store['customers'][$lead_id]['qual_label'] = sinko_dea_qual_statuses()[$eval['status']];
        }
        $store['customers'][$lead_id]['draft_reply'] = sinko_dea_qual_draft($store['customers'][$lead_id]);
    }
    $store['customers'][$lead_id]['updated_at'] = gmdate('c');
    sinko_dea_crm_write($store);
    wp_safe_redirect(admin_url('admin.php?page=sinko-dea-leads&lead=' . rawurlencode($lead_id)));
    exit;
}
