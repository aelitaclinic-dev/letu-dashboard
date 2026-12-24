<?php
/**
 * Ежедневный отчёт Деи без персональных данных.
 * Считает диалоги, фактические отправки форм, новые лиды и необработанные заявки.
 * Тестовые диалоги и заявки в рабочие счётчики не входят.
 */

function sinko_dea_report_option_key() {
    return 'sinko_dea_daily_report_v1';
}

function sinko_dea_report_closed_stages() {
    return array('08_ordered', '09_purchased', '10_repeat', 'lost', 'refused_contact');
}

function sinko_dea_report_moscow_now() {
    try {
        return new DateTime('now', new DateTimeZone('Europe/Moscow'));
    } catch (Exception $error) {
        return new DateTime('now');
    }
}

function sinko_dea_report_moscow_date($iso = '') {
    $clock = function_exists('sinko_dea_history_clock') ? sinko_dea_history_clock($iso) : array('date' => gmdate('Y-m-d'));
    return isset($clock['date']) ? (string) $clock['date'] : gmdate('Y-m-d');
}

function sinko_dea_report_previous_moscow_date() {
    $now = sinko_dea_report_moscow_now();
    $now->modify('-1 day');
    return $now->format('Y-m-d');
}

function sinko_dea_report_customer_date($customer) {
    $customer = is_array($customer) ? $customer : array();
    $stamp = '';
    if (!empty($customer['created_at'])) {
        $stamp = (string) $customer['created_at'];
    } elseif (!empty($customer['first_seen'])) {
        $stamp = (string) $customer['first_seen'];
    }
    return $stamp !== '' ? sinko_dea_report_moscow_date($stamp) : '';
}

function sinko_dea_report_is_form($customer) {
    $customer = is_array($customer) ? $customer : array();
    $channel = isset($customer['source_channel']) ? (string) $customer['source_channel'] : '';
    $blob = function_exists('mb_strtolower') ? mb_strtolower($channel, 'UTF-8') : strtolower($channel);
    return strpos($blob, 'форм') !== false || strpos($blob, 'form') !== false || strpos($blob, 'fluent') !== false || strpos($blob, 'wpform') !== false;
}

function sinko_dea_report_is_unprocessed($customer) {
    $customer = is_array($customer) ? $customer : array();
    if (!empty($customer['is_test'])) {
        return false;
    }
    $stage = isset($customer['stage']) ? (string) $customer['stage'] : '';
    if (in_array($stage, sinko_dea_report_closed_stages(), true)) {
        return false;
    }
    $status = isset($customer['status']) ? (string) $customer['status'] : 'open';
    if (in_array($status, array('closed', 'won', 'lost'), true)) {
        return false;
    }
    return true;
}

function sinko_dea_report_form_count($date) {
    $date = (string) $date;
    $logged = 0;
    $date_rows = 0;
    if (function_exists('sinko_dea_form_log_read')) {
        foreach (sinko_dea_form_log_read() as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if ((isset($entry['date']) ? (string) $entry['date'] : '') !== $date) {
                continue;
            }
            $date_rows++;
            if (empty($entry['is_test'])) {
                $logged++;
            }
        }
    }
    if ($date_rows > 0) {
        return $logged;
    }
    $forms = 0;
    $customers = function_exists('sinko_dea_crm_list_customers') ? sinko_dea_crm_list_customers() : array();
    foreach ($customers as $customer) {
        if (!is_array($customer) || !empty($customer['is_test'])) {
            continue;
        }
        if (sinko_dea_report_customer_date($customer) !== $date) {
            continue;
        }
        if (sinko_dea_report_is_form($customer)) {
            $forms++;
        }
    }
    return $forms;
}

function sinko_dea_report_collect($date = '') {
    $date = $date !== '' ? (string) $date : sinko_dea_report_previous_moscow_date();
    $site = function_exists('sinko_dea_source') ? sinko_dea_source() : '';
    $dialogs = 0;
    if (function_exists('sinko_dea_history_list')) {
        foreach (sinko_dea_history_list() as $dialog) {
            if (!is_array($dialog)) {
                continue;
            }
            if (function_exists('sinko_dea_history_dialog_is_test') && sinko_dea_history_dialog_is_test($dialog)) {
                continue;
            }
            if (!empty($dialog['is_test'])) {
                continue;
            }
            $updated = isset($dialog['updated_date']) ? (string) $dialog['updated_date'] : '';
            $created = isset($dialog['created_date']) ? (string) $dialog['created_date'] : '';
            if ($updated === $date || $created === $date) {
                $dialogs++;
            }
        }
    }
    $forms = sinko_dea_report_form_count($date);
    $leads = 0;
    $unprocessed = 0;
    $customers = function_exists('sinko_dea_crm_list_customers') ? sinko_dea_crm_list_customers() : array();
    foreach ($customers as $customer) {
        if (!is_array($customer) || !empty($customer['is_test'])) {
            continue;
        }
        if (sinko_dea_report_is_unprocessed($customer)) {
            $unprocessed++;
        }
        if (sinko_dea_report_customer_date($customer) !== $date) {
            continue;
        }
        $leads++;
    }
    return array(
        'site' => $site,
        'date' => $date,
        'dialogs' => $dialogs,
        'forms' => $forms,
        'leads' => $leads,
        'unprocessed' => $unprocessed,
        'generated_at' => gmdate('c'),
    );
}

function sinko_dea_report_body($report) {
    $report = is_array($report) ? $report : array();
    return implode("\n", array(
        'Ежедневный отчёт Деи. Персональные данные клиентов в письмо не входят.',
        'Сайт: ' . (isset($report['site']) ? $report['site'] : ''),
        'Дата: ' . (isset($report['date']) ? $report['date'] : ''),
        'Диалоги: ' . (isset($report['dialogs']) ? (int) $report['dialogs'] : 0),
        'Заполненные формы: ' . (isset($report['forms']) ? (int) $report['forms'] : 0),
        'Новые лиды: ' . (isset($report['leads']) ? (int) $report['leads'] : 0),
        'Необработанные заявки: ' . (isset($report['unprocessed']) ? (int) $report['unprocessed'] : 0),
    ));
}

function sinko_dea_report_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $data = get_option(sinko_dea_report_option_key(), array());
        return is_array($data) ? $data : array();
    }
    if (!empty($GLOBALS['sinko_dea_report_memory']) && isset($GLOBALS['sinko_dea_report_memory_store']) && is_array($GLOBALS['sinko_dea_report_memory_store'])) {
        return $GLOBALS['sinko_dea_report_memory_store'];
    }
    return array();
}

function sinko_dea_report_write($report) {
    $report = is_array($report) ? $report : array();
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (function_exists('get_option') && get_option(sinko_dea_report_option_key(), null) === null && function_exists('add_option')) {
            add_option(sinko_dea_report_option_key(), $report, '', false);
            return true;
        }
        update_option(sinko_dea_report_option_key(), $report, false);
        return true;
    }
    if (!empty($GLOBALS['sinko_dea_report_memory'])) {
        $GLOBALS['sinko_dea_report_memory_store'] = $report;
        return true;
    }
    return false;
}

function sinko_dea_report_already_sent($date) {
    $saved = sinko_dea_report_read();
    return !empty($saved['ok']) && empty($saved['test']) && isset($saved['date']) && (string) $saved['date'] === (string) $date;
}

function sinko_dea_report_send($date = '', $args = array()) {
    $args = is_array($args) ? $args : array();
    $date = $date !== '' ? (string) $date : sinko_dea_report_previous_moscow_date();
    if (empty($args['test']) && empty($args['force']) && sinko_dea_report_already_sent($date)) {
        $saved = sinko_dea_report_read();
        $saved['skipped'] = true;
        return $saved;
    }
    $report = sinko_dea_report_collect($date);
    $subject = !empty($args['test']) ? 'DEA_DAILY_REPORT_TEST' : 'DEA_DAILY_REPORT';
    $body = sinko_dea_report_body($report);
    $delivery = array('sent' => false, 'error' => 'notify_unavailable');
    if (function_exists('sinko_dea_notify_deliver')) {
        $delivery = sinko_dea_notify_deliver($subject, $body);
    }
    $report['subject'] = $subject;
    $report['ok'] = !empty($delivery['sent']);
    $report['error'] = isset($delivery['error']) ? (string) $delivery['error'] : '';
    $report['test'] = !empty($args['test']);
    if (empty($args['test']) || !sinko_dea_report_already_sent($date)) {
        sinko_dea_report_write($report);
    }
    if (function_exists('sinko_dea_notify_log_append')) {
        sinko_dea_notify_log_append(array(
            'at' => gmdate('c'),
            'site' => $report['site'],
            'lead_id' => '',
            'request_type' => 'ежедневный отчёт',
            'subject' => $subject,
            'to' => function_exists('sinko_dea_notify_mailbox') ? sinko_dea_notify_mailbox() : '',
            'from' => function_exists('sinko_dea_notify_from_email') ? sinko_dea_notify_from_email() : '',
            'ok' => !empty($delivery['sent']),
            'error' => $report['error'],
            'test' => !empty($args['test']),
            'dedupe_key' => '',
        ));
    }
    return $report;
}

function sinko_dea_report_next_run() {
    $now = sinko_dea_report_moscow_now();
    $next = clone $now;
    $next->setTime(9, 0, 0);
    if ($next <= $now) {
        $next->modify('+1 day');
    }
    return $next->getTimestamp();
}

function sinko_dea_report_schedule() {
    if (!function_exists('wp_next_scheduled') || !function_exists('wp_schedule_event')) {
        return;
    }
    $scheduled = wp_next_scheduled('sinko_dea_daily_report');
    $wanted = sinko_dea_report_next_run();
    if ($scheduled && abs(((int) $scheduled) - $wanted) > 120 && function_exists('wp_clear_scheduled_hook')) {
        $hour = 0;
        try {
            $moment = new DateTime('@' . (int) $scheduled);
            $moment->setTimezone(new DateTimeZone('Europe/Moscow'));
            $hour = (int) $moment->format('G');
            $minute = (int) $moment->format('i');
        } catch (Exception $error) {
            $minute = -1;
        }
        if ($hour !== 9 || $minute !== 0) {
            wp_clear_scheduled_hook('sinko_dea_daily_report');
            $scheduled = false;
        }
    }
    if (!$scheduled) {
        wp_schedule_event($wanted, 'daily', 'sinko_dea_daily_report');
    }
}

function sinko_dea_report_cron() {
    sinko_dea_report_send(sinko_dea_report_previous_moscow_date());
}

function sinko_dea_report_catch_up() {
    $now = sinko_dea_report_moscow_now();
    if ((int) $now->format('G') < 9) {
        return;
    }
    $date = sinko_dea_report_previous_moscow_date();
    if (!sinko_dea_report_already_sent($date)) {
        sinko_dea_report_send($date);
    }
}

function sinko_dea_report_unschedule() {
    if (!function_exists('wp_clear_scheduled_hook')) {
        return;
    }
    wp_clear_scheduled_hook('sinko_dea_daily_report');
}

function sinko_dea_report_admin_menu() {
    add_submenu_page('sinko-dea-leads', 'Ежедневный отчёт', 'Ежедневный отчёт', 'manage_options', 'sinko-dea-daily-report', 'sinko_dea_report_admin_page');
}

function sinko_dea_report_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $report = sinko_dea_report_collect();
    $saved = sinko_dea_report_read();
    echo '<div class="wrap"><h1>Ежедневный отчёт Деи</h1>';
    echo '<p>Сайт: ' . esc_html($report['site']) . '</p>';
    echo '<p>Отчётные сутки: ' . esc_html($report['date']) . '</p>';
    echo '<p>Автоотправка: ежедневно в 09:00 МСК за предыдущие сутки.</p>';
    echo '<ul>';
    echo '<li>Диалоги: ' . esc_html((string) $report['dialogs']) . '</li>';
    echo '<li>Заполненные формы: ' . esc_html((string) $report['forms']) . '</li>';
    echo '<li>Новые лиды: ' . esc_html((string) $report['leads']) . '</li>';
    echo '<li>Необработанные заявки: ' . esc_html((string) $report['unprocessed']) . '</li>';
    echo '</ul>';
    if ($saved) {
        echo '<h2>Последняя отправка</h2>';
        echo '<p>' . esc_html((isset($saved['generated_at']) ? $saved['generated_at'] : '') . ' · ' . (!empty($saved['ok']) ? 'передано в почту' : 'ошибка')) . '</p>';
    }
    echo '</div>';
}

if (defined('ABSPATH')) {
    add_action('init', 'sinko_dea_report_schedule');
    add_action('init', 'sinko_dea_report_catch_up', 20);
    add_action('sinko_dea_daily_report', 'sinko_dea_report_cron');
    add_action('admin_menu', 'sinko_dea_report_admin_menu', 22);
    register_deactivation_hook(dirname(__DIR__) . '/sinko-dea.php', 'sinko_dea_report_unschedule');
}
