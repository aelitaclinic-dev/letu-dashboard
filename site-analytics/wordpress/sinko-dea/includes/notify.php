<?php
/**
 * Уведомления о новых реальных лидах на aelitaclinic@gmail.com.
 * В письме только сайт, тип заявки, идентификатор лида и ссылка на карточку CRM.
 */

function sinko_dea_notify_mailbox() {
    return 'aelitaclinic@gmail.com';
}

function sinko_dea_notify_log_option_key() {
    return 'sinko_dea_notify_log_v1';
}

function sinko_dea_notify_log_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $data = get_option(sinko_dea_notify_log_option_key(), array());
        return is_array($data) ? $data : array();
    }
    if (!empty($GLOBALS['sinko_dea_notify_memory'])) {
        if (!isset($GLOBALS['sinko_dea_notify_memory_log']) || !is_array($GLOBALS['sinko_dea_notify_memory_log'])) {
            $GLOBALS['sinko_dea_notify_memory_log'] = array();
        }
        return $GLOBALS['sinko_dea_notify_memory_log'];
    }
    return array();
}

function sinko_dea_notify_log_write($log) {
    $log = is_array($log) ? array_values($log) : array();
    if (count($log) > 500) {
        $log = array_slice($log, -500);
    }
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_notify_log_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_notify_log_option_key(), $log, '', false);
            return true;
        }
        update_option(sinko_dea_notify_log_option_key(), $log, false);
        return true;
    }
    if (!empty($GLOBALS['sinko_dea_notify_memory'])) {
        $GLOBALS['sinko_dea_notify_memory_log'] = $log;
        return true;
    }
    return false;
}

function sinko_dea_notify_log_append($entry) {
    $log = sinko_dea_notify_log_read();
    $log[] = $entry;
    sinko_dea_notify_log_write($log);
    return $entry;
}

function sinko_dea_notify_dedupe_key($site, $lead_id, $request_type) {
    return strtolower(trim((string) $site)) . '|' . trim((string) $lead_id) . '|' . trim((string) $request_type);
}

function sinko_dea_notify_already_sent($site, $lead_id, $request_type) {
    $key = sinko_dea_notify_dedupe_key($site, $lead_id, $request_type);
    foreach (sinko_dea_notify_log_read() as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        if (!empty($entry['ok']) && isset($entry['dedupe_key']) && $entry['dedupe_key'] === $key && empty($entry['test'])) {
            return true;
        }
    }
    return false;
}

function sinko_dea_notify_request_type($card, $fallback = '') {
    $card = is_array($card) ? $card : array();
    $channel = isset($card['source_channel']) ? (string) $card['source_channel'] : '';
    $kind = isset($card['request_kind']) ? (string) $card['request_kind'] : '';
    $lead_channel = isset($card['channel']) ? (string) $card['channel'] : '';
    $blob = function_exists('mb_strtolower') ? mb_strtolower($channel . ' ' . $kind . ' ' . $lead_channel . ' ' . $fallback, 'UTF-8') : strtolower($channel . ' ' . $kind . ' ' . $lead_channel . ' ' . $fallback);
    if (strpos($blob, 'форм') !== false || strpos($blob, 'form') !== false || strpos($blob, 'fluent') !== false || strpos($blob, 'wpform') !== false) {
        return 'форма обратной связи';
    }
    if ($fallback !== '') {
        return (string) $fallback;
    }
    return 'чат Деи';
}

function sinko_dea_notify_card_url($lead_id) {
    if (function_exists('sinko_dea_lead_card_url')) {
        return sinko_dea_lead_card_url($lead_id);
    }
    $lead_id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $lead_id);
    if ($lead_id === '' || !function_exists('admin_url')) {
        return '';
    }
    return admin_url('admin.php?page=sinko-dea-leads&lead=' . rawurlencode($lead_id));
}

function sinko_dea_notify_body($site, $request_type, $lead_id, $card_url) {
    return implode("\n", array(
        'Новая заявка Деи. Контакты клиента открываются только в защищённой карточке CRM после входа.',
        'Сайт: ' . (string) $site,
        'Тип заявки: ' . (string) $request_type,
        'Идентификатор лида: ' . (string) $lead_id,
        'Карточка CRM: ' . (string) $card_url,
    ));
}

function sinko_dea_notify_from_email() {
    $site = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    if ($site === '' && function_exists('home_url')) {
        $site = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    }
    $site = strtolower(trim((string) $site));
    if ($site === '') {
        return '';
    }
    if (function_exists('get_option')) {
        $admin = strtolower(trim((string) get_option('admin_email')));
        if ($admin !== '' && substr($admin, -strlen('@' . $site)) === '@' . $site) {
            return $admin;
        }
    }
    return 'noreply@' . $site;
}

function sinko_dea_notify_mail_headers() {
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    $from = sinko_dea_notify_from_email();
    if ($from !== '') {
        $headers[] = 'From: Dea <' . $from . '>';
        $headers[] = 'Reply-To: ' . $from;
        $headers[] = 'Sender: ' . $from;
    }
    $headers[] = 'X-Auto-Response-Suppress: All';
    $headers[] = 'Auto-Submitted: auto-generated';
    return $headers;
}

function sinko_dea_notify_smtp_ready() {
    if (!defined('SINKO_DEA_SMTP_USER') || !defined('SINKO_DEA_SMTP_PASS')) {
        return false;
    }
    $user = trim((string) SINKO_DEA_SMTP_USER);
    $pass = (string) SINKO_DEA_SMTP_PASS;
    return $user !== '' && $pass !== '';
}

function sinko_dea_notify_phpmailer($phpmailer) {
    if (empty($GLOBALS['sinko_dea_mail_sending']) || !is_object($phpmailer)) {
        return;
    }
    $from = sinko_dea_notify_from_email();
    if ($from === '') {
        return;
    }
    $phpmailer->From = $from;
    $phpmailer->FromName = 'Dea';
    $phpmailer->Sender = $from;
    $phpmailer->CharSet = 'UTF-8';
    $site = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    if ($site === '' && strpos($from, '@') !== false) {
        $site = substr(strrchr($from, '@'), 1);
    }
    if ($site !== '' && empty($phpmailer->MessageID)) {
        $phpmailer->MessageID = '<dea.' . bin2hex(random_bytes(8)) . '@' . $site . '>';
    }
    if (sinko_dea_notify_smtp_ready() && method_exists($phpmailer, 'isSMTP')) {
        $phpmailer->isSMTP();
        $phpmailer->Host = defined('SINKO_DEA_SMTP_HOST') && SINKO_DEA_SMTP_HOST !== '' ? (string) SINKO_DEA_SMTP_HOST : 'smtp.beget.com';
        $phpmailer->Port = defined('SINKO_DEA_SMTP_PORT') ? (int) SINKO_DEA_SMTP_PORT : 465;
        $phpmailer->SMTPAuth = true;
        $phpmailer->SMTPSecure = defined('SINKO_DEA_SMTP_SECURE') && SINKO_DEA_SMTP_SECURE !== '' ? (string) SINKO_DEA_SMTP_SECURE : 'ssl';
        $phpmailer->Username = (string) SINKO_DEA_SMTP_USER;
        $phpmailer->Password = (string) SINKO_DEA_SMTP_PASS;
    }
    if (method_exists($phpmailer, 'clearReplyTos')) {
        $phpmailer->clearReplyTos();
    }
    if (method_exists($phpmailer, 'addReplyTo')) {
        $phpmailer->addReplyTo($from, 'Dea');
    }
    $GLOBALS['sinko_dea_mail_transport'] = array(
        'mailer' => isset($phpmailer->Mailer) ? (string) $phpmailer->Mailer : '',
        'smtp_auth' => !empty($phpmailer->SMTPAuth),
        'host_set' => !empty($phpmailer->Host),
    );
}

function sinko_dea_form_log_option_key() {
    return 'sinko_dea_form_log_v1';
}

function sinko_dea_form_log_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $data = get_option(sinko_dea_form_log_option_key(), array());
        return is_array($data) ? $data : array();
    }
    if (!empty($GLOBALS['sinko_dea_form_memory'])) {
        if (!isset($GLOBALS['sinko_dea_form_log']) || !is_array($GLOBALS['sinko_dea_form_log'])) {
            $GLOBALS['sinko_dea_form_log'] = array();
        }
        return $GLOBALS['sinko_dea_form_log'];
    }
    return array();
}

function sinko_dea_form_log_write($log) {
    $log = is_array($log) ? array_values($log) : array();
    if (count($log) > 1000) {
        $log = array_slice($log, -1000);
    }
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_form_log_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_form_log_option_key(), $log, '', false);
            return true;
        }
        update_option(sinko_dea_form_log_option_key(), $log, false);
        return true;
    }
    if (!empty($GLOBALS['sinko_dea_form_memory'])) {
        $GLOBALS['sinko_dea_form_log'] = $log;
        return true;
    }
    return false;
}

function sinko_dea_form_payload_is_test($payload) {
    $payload = is_array($payload) ? $payload : array();
    $blob = '';
    foreach (array('name', 'first_name', 'last_name', 'message', 'interest', 'email') as $key) {
        if (!empty($payload[$key]) && !is_array($payload[$key])) {
            $blob .= ' ' . $payload[$key];
        }
    }
    if (function_exists('sinko_dea_history_text_is_test')) {
        return sinko_dea_history_text_is_test($blob);
    }
    return strpos($blob, 'ТЕСТ') !== false || strpos($blob, 'Тест') !== false || strpos($blob, 'тест') !== false;
}

function sinko_dea_form_log_append($payload, $result = array()) {
    $payload = is_array($payload) ? $payload : array();
    $result = is_array($result) ? $result : array();
    $clock = function_exists('sinko_dea_history_clock') ? sinko_dea_history_clock() : array('date' => gmdate('Y-m-d'), 'at' => gmdate('c'));
    $is_test = sinko_dea_form_payload_is_test($payload);
    if (!$is_test && !empty($result['customer']['is_test'])) {
        $is_test = true;
    }
    $entry = array(
        'at' => isset($clock['at']) ? $clock['at'] : gmdate('c'),
        'date' => isset($clock['date']) ? $clock['date'] : gmdate('Y-m-d'),
        'site' => isset($payload['site']) ? (string) $payload['site'] : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'source_channel' => isset($payload['source_channel']) ? (string) $payload['source_channel'] : 'форма обратной связи',
        'submission_id' => isset($payload['submission_id']) ? (string) $payload['submission_id'] : '',
        'is_test' => $is_test,
        'duplicate' => !empty($result['duplicate']) || !empty($result['replay']),
        'recorded' => !empty($result['recorded']),
    );
    $log = sinko_dea_form_log_read();
    $log[] = $entry;
    sinko_dea_form_log_write($log);
    return $entry;
}

function sinko_dea_notify_mail_error() {
    if (!empty($GLOBALS['sinko_dea_last_mail_error'])) {
        return (string) $GLOBALS['sinko_dea_last_mail_error'];
    }
    return 'wp_mail';
}

function sinko_dea_notify_capture_mail_error($error) {
    $message = 'wp_mail';
    if (is_object($error) && method_exists($error, 'get_error_message')) {
        $message = (string) $error->get_error_message();
    } elseif (is_string($error) && $error !== '') {
        $message = $error;
    }
    $GLOBALS['sinko_dea_last_mail_error'] = $message;
}

function sinko_dea_notify_deliver($subject, $body) {
    $GLOBALS['sinko_dea_last_mail_error'] = '';
    $to = sinko_dea_notify_mailbox();
    if (!empty($GLOBALS['sinko_dea_mail_handler']) && is_callable($GLOBALS['sinko_dea_mail_handler'])) {
        $handler = $GLOBALS['sinko_dea_mail_handler'];
        $sent = (bool) $handler($to, $subject, $body);
        return array('sent' => $sent, 'error' => $sent ? '' : sinko_dea_notify_mail_error());
    }
    if (!function_exists('wp_mail')) {
        return array('sent' => false, 'error' => 'wp_mail_unavailable');
    }
    $GLOBALS['sinko_dea_mail_sending'] = true;
    $sent = wp_mail($to, $subject, $body, sinko_dea_notify_mail_headers());
    $GLOBALS['sinko_dea_mail_sending'] = false;
    return array('sent' => (bool) $sent, 'error' => $sent ? '' : sinko_dea_notify_mail_error());
}

function sinko_dea_notify_new_lead($lead_id, $request_type = '', $args = array()) {
    $args = is_array($args) ? $args : array();
    $lead_id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $lead_id);
    $test = !empty($args['test']);
    $card = (!$test && $lead_id !== '' && function_exists('sinko_dea_crm_get_customer')) ? sinko_dea_crm_get_customer($lead_id) : null;
    if (!$test && !is_array($card)) {
        $entry = array(
            'at' => gmdate('c'),
            'site' => function_exists('sinko_dea_source') ? sinko_dea_source() : '',
            'lead_id' => $lead_id,
            'request_type' => $request_type,
            'subject' => 'DEA_NEW_LEAD',
            'ok' => false,
            'error' => 'no_card',
            'test' => false,
            'dedupe_key' => '',
        );
        sinko_dea_notify_log_append($entry);
        return array('sent' => false, 'reason' => 'no_card');
    }
    if (!$test && !empty($card['is_test'])) {
        return array('sent' => false, 'reason' => 'test_lead');
    }
    $site = '';
    if (!empty($args['site'])) {
        $site = (string) $args['site'];
    } elseif (is_array($card) && !empty($card['site'])) {
        $site = (string) $card['site'];
    } elseif (function_exists('sinko_dea_source')) {
        $site = sinko_dea_source();
    }
    if ($request_type === '') {
        $request_type = sinko_dea_notify_request_type(is_array($card) ? $card : array(), isset($args['request_type']) ? $args['request_type'] : '');
    }
    if (!$test && sinko_dea_notify_already_sent($site, $lead_id, $request_type)) {
        return array('sent' => false, 'reason' => 'already_sent');
    }
    $subject = $test ? 'DEA_NEW_LEAD_TEST' : 'DEA_NEW_LEAD';
    $card_url = sinko_dea_notify_card_url($lead_id !== '' ? $lead_id : 'TEST');
    if ($test && $card_url === '' && function_exists('admin_url')) {
        $card_url = admin_url('admin.php?page=sinko-dea-leads&lead=TEST');
    }
    $body = sinko_dea_notify_body($site, $request_type, $lead_id !== '' ? $lead_id : 'TEST', $card_url);
    $delivery = sinko_dea_notify_deliver($subject, $body);
    $entry = array(
        'at' => gmdate('c'),
        'site' => $site,
        'lead_id' => $lead_id !== '' ? $lead_id : 'TEST',
        'request_type' => $request_type,
        'subject' => $subject,
        'to' => sinko_dea_notify_mailbox(),
        'from' => sinko_dea_notify_from_email(),
        'ok' => !empty($delivery['sent']),
        'error' => isset($delivery['error']) ? (string) $delivery['error'] : '',
        'test' => $test,
        'dedupe_key' => $test ? '' : sinko_dea_notify_dedupe_key($site, $lead_id, $request_type),
    );
    sinko_dea_notify_log_append($entry);
    if (function_exists('sinko_dea_log_function_call')) {
        sinko_dea_log_function_call('dea_new_lead_notify', array('id' => $lead_id, 'site' => $site), array(
            'sent' => !empty($delivery['sent']),
            'reason' => !empty($delivery['sent']) ? 'sent' : $entry['error'],
        ), !empty($delivery['sent']));
    }
    return array(
        'sent' => !empty($delivery['sent']),
        'reason' => !empty($delivery['sent']) ? 'sent' : 'mail_failed',
        'subject' => $subject,
        'error' => $entry['error'],
        'log' => $entry,
    );
}

function sinko_dea_notify_send_test($request_type = 'тест') {
    $site = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    $lead_id = 'TEST-' . gmdate('YmdHis');
    return sinko_dea_notify_new_lead($lead_id, $request_type, array(
        'test' => true,
        'site' => $site,
        'request_type' => $request_type,
    ));
}

function sinko_dea_notify_after_lead($result, $lead = array()) {
    if (empty($result['recorded']) || !empty($result['duplicate']) || empty($result['id'])) {
        return array('sent' => false, 'reason' => 'skip');
    }
    $card = isset($result['customer']) && is_array($result['customer']) ? $result['customer'] : null;
    if (!$card && function_exists('sinko_dea_crm_get_customer')) {
        $card = sinko_dea_crm_get_customer($result['id']);
    }
    if (is_array($card) && !empty($card['is_test'])) {
        return array('sent' => false, 'reason' => 'test_lead');
    }
    $type = sinko_dea_notify_request_type(is_array($card) ? $card : array(), isset($lead['source_channel']) ? $lead['source_channel'] : (isset($lead['channel']) ? $lead['channel'] : ''));
    if (!empty($lead['source_channel'])) {
        $type = sinko_dea_notify_request_type(array('source_channel' => $lead['source_channel']), $lead['source_channel']);
    }
    return sinko_dea_notify_new_lead($result['id'], $type, array(
        'site' => isset($lead['site']) ? $lead['site'] : (isset($lead['source']) ? $lead['source'] : ''),
    ));
}

function sinko_dea_feedback_field($data, $keys) {
    $data = is_array($data) ? $data : array();
    foreach ($keys as $key) {
        if (!empty($data[$key]) && !is_array($data[$key])) {
            return trim((string) $data[$key]);
        }
    }
    foreach ($data as $value) {
        if (is_array($value)) {
            if (in_array('names', $keys, true) || in_array('name', $keys, true)) {
                $parts = array();
                foreach (array('first_name', 'last_name', 'middle_name') as $part) {
                    if (!empty($value[$part]) && !is_array($value[$part])) {
                        $parts[] = trim((string) $value[$part]);
                    }
                }
                if ($parts) {
                    return trim(implode(' ', $parts));
                }
            }
            $found = sinko_dea_feedback_field($value, $keys);
            if ($found !== '') {
                return $found;
            }
        }
    }
    return '';
}

function sinko_dea_ingest_feedback_lead($payload) {
    $payload = is_array($payload) ? $payload : array();
    $submission_id = isset($payload['submission_id']) ? (string) $payload['submission_id'] : '';
    if ($submission_id !== '' && function_exists('sinko_dea_submission_seen')) {
        $seen = sinko_dea_submission_seen($submission_id);
        if ($seen !== '') {
            return array('recorded' => true, 'duplicate' => true, 'id' => $seen, 'replay' => true);
        }
    }
    $name = trim((string) (isset($payload['name']) ? $payload['name'] : ''));
    $phone = trim((string) (isset($payload['phone']) ? $payload['phone'] : ''));
    $email = trim((string) (isset($payload['email']) ? $payload['email'] : ''));
    if ($name === '' || ($phone === '' && $email === '')) {
        return array('recorded' => false, 'reason' => 'incomplete');
    }
    $lead = array(
        'name' => $name,
        'first_name' => $name,
        'last_name' => 'Заявка',
        'phone' => $phone,
        'email' => $email,
        'positions' => isset($payload['message']) ? (string) $payload['message'] : '',
        'kind' => 'заявка',
        'channel' => 'retail',
        'purchase_format' => 'retail',
        'source' => isset($payload['site']) ? $payload['site'] : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'site' => isset($payload['site']) ? $payload['site'] : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'source_channel' => isset($payload['source_channel']) ? $payload['source_channel'] : 'форма обратной связи',
        'consent' => true,
        'crm_consent' => true,
        'submission_id' => $submission_id,
    );
    $crm = new Sinko_Dea_Own_Crm();
    $result = $crm->submit($lead);
    sinko_dea_form_log_append($payload, $result);
    if (!empty($result['recorded']) && !empty($result['id']) && $submission_id !== '' && function_exists('sinko_dea_qual_apply')) {
        sinko_dea_qual_apply($result['id'], array(
            'submission_id' => $submission_id,
            'source_channel' => $lead['source_channel'],
            'site' => $lead['site'],
            'interest' => $lead['positions'],
        ));
    }
    return $result;
}

function sinko_dea_fluent_feedback_submission($submission_id, $form_data, $form) {
    $form_id = 0;
    if (is_object($form) && isset($form->id)) {
        $form_id = (int) $form->id;
    } elseif (is_array($form) && isset($form['id'])) {
        $form_id = (int) $form['id'];
    } elseif (is_numeric($form)) {
        $form_id = (int) $form;
    }
    $site = function_exists('home_url') ? wp_parse_url(home_url(), PHP_URL_HOST) : '';
    if ($site === 'maat-impera.ru' && ($form_id === 3 || $form_id === 2)) {
        return;
    }
    if (!is_array($form_data)) {
        return;
    }
    sinko_dea_ingest_feedback_lead(array(
        'submission_id' => 'fluentform:' . $form_id . ':' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $submission_id),
        'name' => sinko_dea_feedback_field($form_data, array('names', 'name', 'input_text_1', 'your-name', 'first_name')),
        'phone' => sinko_dea_feedback_field($form_data, array('phone', 'tel', 'your-phone', 'input_text')),
        'email' => sinko_dea_feedback_field($form_data, array('email', 'your-email')),
        'message' => sinko_dea_feedback_field($form_data, array('message', 'description', 'input_text_2', 'your-message')),
        'site' => $site !== '' ? $site : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'source_channel' => 'форма обратной связи',
    ));
}

function sinko_dea_wpforms_feedback_submission($fields, $entry, $form_data, $entry_id) {
    $flat = array();
    if (is_array($fields)) {
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $type = isset($field['type']) ? (string) $field['type'] : '';
            $value = isset($field['value']) ? $field['value'] : '';
            $label = isset($field['name']) ? (string) $field['name'] : (isset($field['label']) ? (string) $field['label'] : '');
            $label_norm = function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
            if ($type === 'name' && $value !== '') {
                $flat['name'] = is_array($value) ? trim(implode(' ', $value)) : (string) $value;
            } elseif ($type === 'email' && $value !== '') {
                $flat['email'] = (string) $value;
            } elseif (($type === 'phone' || $type === 'tel' || strpos($label_norm, 'телефон') !== false || strpos($label_norm, 'phone') !== false) && $value !== '') {
                $flat['phone'] = is_array($value) ? trim(implode(' ', $value)) : (string) $value;
            } elseif (($type === 'textarea' || $type === 'text') && empty($flat['message']) && $value !== '' && empty($flat['phone'])) {
                $flat['message'] = (string) $value;
            } elseif (($type === 'textarea' || $type === 'text') && empty($flat['name']) && $value !== '' && strpos($label_norm, 'имя') !== false) {
                $flat['name'] = (string) $value;
            }
        }
    }
    $site = function_exists('home_url') ? wp_parse_url(home_url(), PHP_URL_HOST) : '';
    sinko_dea_ingest_feedback_lead(array(
        'submission_id' => 'wpforms:' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $entry_id),
        'name' => isset($flat['name']) ? $flat['name'] : '',
        'phone' => isset($flat['phone']) ? $flat['phone'] : '',
        'email' => isset($flat['email']) ? $flat['email'] : '',
        'message' => isset($flat['message']) ? $flat['message'] : '',
        'site' => $site !== '' ? $site : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'source_channel' => 'форма обратной связи',
    ));
}

function sinko_dea_elementor_feedback_submission($record, $handler) {
    if (!is_object($record) || !method_exists($record, 'get')) {
        return;
    }
    $raw = $record->get('fields');
    $fields = array();
    if (is_array($raw)) {
        foreach ($raw as $id => $field) {
            if (is_array($field) && isset($field['value'])) {
                $fields[$id] = $field['value'];
                if (!empty($field['type'])) {
                    $fields[$field['type']] = $field['value'];
                }
            }
        }
    }
    $site = function_exists('home_url') ? wp_parse_url(home_url(), PHP_URL_HOST) : '';
    $form_name = '';
    if (method_exists($record, 'get_form_settings')) {
        $form_name = (string) $record->get_form_settings('form_name');
    }
    sinko_dea_ingest_feedback_lead(array(
        'submission_id' => 'elementor:' . substr(md5($form_name . '|' . wp_json_encode($fields) . '|' . gmdate('YmdHi')), 0, 16),
        'name' => sinko_dea_feedback_field($fields, array('name', 'имя')),
        'phone' => sinko_dea_feedback_field($fields, array('phone', 'tel', 'телефон')),
        'email' => sinko_dea_feedback_field($fields, array('email')),
        'message' => sinko_dea_feedback_field($fields, array('message', 'textarea')),
        'site' => $site !== '' ? $site : (function_exists('sinko_dea_source') ? sinko_dea_source() : ''),
        'source_channel' => 'форма обратной связи',
    ));
}

function sinko_dea_notify_admin_menu() {
    add_submenu_page('sinko-dea-leads', 'Журнал уведомлений', 'Журнал уведомлений', 'manage_options', 'sinko-dea-notify-log', 'sinko_dea_notify_admin_page');
}

function sinko_dea_notify_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap"><h1>Журнал уведомлений Деи</h1>';
    echo '<p>Получатель: ' . esc_html(sinko_dea_notify_mailbox()) . '</p>';
    echo '<table class="widefat"><thead><tr><th>Время</th><th>Тема</th><th>Сайт</th><th>Тип</th><th>Лид</th><th>Статус</th><th>Ошибка</th></tr></thead><tbody>';
    $log = array_reverse(sinko_dea_notify_log_read());
    foreach ($log as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        echo '<tr>';
        echo '<td>' . esc_html(isset($entry['at']) ? $entry['at'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['subject']) ? $entry['subject'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['site']) ? $entry['site'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['request_type']) ? $entry['request_type'] : '') . '</td>';
        echo '<td>' . esc_html(isset($entry['lead_id']) ? $entry['lead_id'] : '') . '</td>';
        echo '<td>' . esc_html(!empty($entry['ok']) ? 'доставлено в почту' : 'ошибка') . '</td>';
        echo '<td>' . esc_html(isset($entry['error']) ? $entry['error'] : '') . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

if (defined('ABSPATH')) {
    add_action('wp_mail_failed', 'sinko_dea_notify_capture_mail_error');
    add_action('phpmailer_init', 'sinko_dea_notify_phpmailer');
    add_action('fluentform/submission_inserted', 'sinko_dea_fluent_feedback_submission', 30, 3);
    add_action('fluentform_submission_inserted', 'sinko_dea_fluent_feedback_submission', 30, 3);
    add_action('wpforms_process_complete', 'sinko_dea_wpforms_feedback_submission', 20, 4);
    add_action('elementor_pro/forms/new_record', 'sinko_dea_elementor_feedback_submission', 20, 2);
    add_action('admin_post_nopriv_sinko_footer_capture', 'sinko_dea_footer_feedback_submission', 1);
    add_action('admin_post_sinko_footer_capture', 'sinko_dea_footer_feedback_submission', 1);
    add_action('admin_menu', 'sinko_dea_notify_admin_menu', 21);
}

function sinko_dea_footer_feedback_submission() {
    if (!isset($_POST['sinko_footer_capture_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sinko_footer_capture_nonce'])), 'sinko_footer_capture')) {
        return;
    }
    $first = isset($_POST['sinko_first_name']) ? trim((string) wp_unslash($_POST['sinko_first_name'])) : '';
    $last = isset($_POST['sinko_last_name']) ? trim((string) wp_unslash($_POST['sinko_last_name'])) : '';
    $phone = isset($_POST['sinko_phone']) ? trim((string) wp_unslash($_POST['sinko_phone'])) : '';
    $email = isset($_POST['sinko_email']) ? trim((string) wp_unslash($_POST['sinko_email'])) : '';
    $name = trim($last . ' ' . $first);
    if ($name === '' || ($phone === '' && $email === '')) {
        return;
    }
    sinko_dea_ingest_feedback_lead(array(
        'submission_id' => 'sinko-footer:' . substr(md5(strtolower($email) . '|' . $phone), 0, 16),
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'message' => 'Заявка из формы подвала',
        'site' => 'sinkostyling.ru',
        'source_channel' => 'форма обратной связи',
    ));
}
