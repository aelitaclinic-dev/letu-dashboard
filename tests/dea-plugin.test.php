<?php
/**
 * Автоматические проверки плагина Деи: PHP, CRM и история диалогов.
 */

$root = dirname(__DIR__) . '/site-analytics/wordpress/sinko-dea';
require_once $root . '/includes/crm.php';
require_once $root . '/includes/engine.php';
require_once $root . '/includes/qualify.php';
require_once $root . '/includes/history.php';
require_once $root . '/includes/notify.php';
require_once $root . '/includes/report.php';

$failed = 0;
$passed = 0;

function dea_assert($ok, $message) {
    global $failed, $passed;
    if ($ok) {
        $passed++;
        echo "OK  $message\n";
        return;
    }
    $failed++;
    echo "FAIL  $message\n";
}

function dea_reset() {
    $GLOBALS['sinko_dea_crm_memory'] = true;
    $GLOBALS['sinko_dea_history_memory'] = true;
    $GLOBALS['sinko_dea_notify_memory'] = true;
    $GLOBALS['sinko_dea_report_memory'] = true;
    $GLOBALS['sinko_dea_form_memory'] = true;
    $GLOBALS['sinko_dea_history_fail_writes'] = 0;
    $GLOBALS['sinko_dea_crm_fail'] = false;
    $GLOBALS['sinko_dea_mail_handler'] = function () {
        return true;
    };
    sinko_dea_crm_reset_store();
    sinko_dea_history_reset();
    $GLOBALS['sinko_dea_history_errors'] = array();
    $GLOBALS['sinko_dea_history_pending'] = array();
    $GLOBALS['sinko_dea_notify_memory_log'] = array();
    $GLOBALS['sinko_dea_form_log'] = array();
    $GLOBALS['sinko_dea_report_memory_store'] = array();
}

dea_reset();

$plugin = file_get_contents($root . '/sinko-dea.php');
dea_assert(strpos($plugin, 'Version: 1.4.2') !== false, 'plugin header is 1.4.2');
dea_assert(strpos($plugin, "\$version = '1.4.2'") !== false, 'asset version is 1.4.2');

$object_product = sinko_dea_normalize_product(array(
    'id' => 15,
    'name' => 'Шампунь тест',
    'sku' => 'SKU-1',
    'permalink' => 'https://sinkostyling.ru/product/test/',
    'prices' => (object) array('price' => '1970', 'currency_minor_unit' => 0),
    'stock_availability' => (object) array('text' => '4 в наличии'),
    'is_in_stock' => true,
    'categories' => array((object) array('name' => 'Шампуни', 'slug' => 'shampuni')),
), 'https://sinkostyling.ru');
dea_assert((int) $object_product['price_rub'] === 1970, 'catalog keeps the retail price when Store API returns price objects');
dea_assert($object_product['stock_text'] === '4 в наличии', 'catalog keeps stock text when Store API returns stock objects');
$minor_product = sinko_dea_normalize_product(array(
    'name' => 'Шампунь MAAT',
    'prices' => (object) array('price' => '182000', 'currency_minor_unit' => 2),
    'is_in_stock' => true,
), 'https://maat-impera.ru');
dea_assert((int) $minor_product['price_rub'] === 1820, 'catalog converts minor currency units from object prices');

$crm = new Sinko_Dea_Own_Crm();
$lead = $crm->submit(array(
    'name' => 'Анна',
    'first_name' => 'Анна',
    'phone' => '+7 900 111-22-33',
    'email' => 'anna@example.com',
    'consent' => true,
    'positions' => 'шампунь',
    'source_channel' => 'чат Деи',
    'site' => 'maat-impera.ru',
));
dea_assert(!empty($lead['recorded']) && empty($lead['duplicate']) && $lead['id'] !== '', 'CRM records a real retail lead');
$again = $crm->submit(array(
    'name' => 'Анна',
    'phone' => '89001112233',
    'email' => 'anna@example.com',
    'consent' => true,
    'positions' => 'повтор',
));
dea_assert(!empty($again['recorded']) && !empty($again['duplicate']) && $again['id'] === $lead['id'], 'CRM treats the same phone as a duplicate');
$test_lead = $crm->submit(array(
    'name' => 'ТЕСТ Анна',
    'first_name' => 'ТЕСТ Анна',
    'phone' => '+7 900 111-22-44',
    'email' => 'test-anna@example.com',
    'consent' => true,
    'source_channel' => 'форма обратной связи',
));
dea_assert(!empty($test_lead['customer']['is_test']), 'CRM marks a lead with ТЕСТ as a test card');
$bad = $crm->submit(array(
    'name' => '',
    'phone' => '',
    'email' => '',
    'consent' => false,
));
dea_assert(empty($bad['recorded']), 'CRM rejects an incomplete lead');

$session_a = str_repeat('a', 32);
$session_b = str_repeat('b', 32);
$one = sinko_dea_history_record_turn($session_a, 'Нужен шампунь', array('Могу подобрать шампунь.'), array('product_query' => 'шампунь'));
$two = sinko_dea_history_record_turn($session_b, 'Нужна маска', array('Могу подобрать маску.'), array('product_query' => 'маска'));
dea_assert(!empty($one['ok']) && !empty($two['ok']), 'history saves two parallel dialogs');
$dialog_a = sinko_dea_history_get($session_a);
$dialog_b = sinko_dea_history_get($session_b);
dea_assert(is_array($dialog_a) && count($dialog_a['messages']) === 2, 'first dialog keeps visitor and Dea messages');
dea_assert(is_array($dialog_b) && $dialog_b['messages'][0]['text'] === 'Нужна маска', 'second dialog does not overwrite the first');

$retry_session = str_repeat('c', 32);
$GLOBALS['sinko_dea_history_fail_writes'] = 1;
$retried = sinko_dea_history_record_turn($retry_session, 'Повтор записи', array('Записала.'), array());
dea_assert(!empty($retried['ok']) && (int) $retried['attempts'] === 2, 'history retries a failed write and then saves the turn');
dea_assert(count(sinko_dea_history_get($retry_session)['messages']) === 2, 'retried turn is present in history');

$lost_session = str_repeat('d', 32);
$GLOBALS['sinko_dea_history_fail_writes'] = 5;
$lost = sinko_dea_history_record_turn($lost_session, 'Сообщение ТЕСТ очереди', array('Ответ.'), array());
dea_assert(empty($lost['ok']) && !empty($lost['pending']), 'history queues a turn after three failed writes');
dea_assert(count(sinko_dea_history_errors_read()) === 1, 'history writes the failure to the error log');
dea_assert(strpos(json_encode(sinko_dea_history_errors_read()), 'Сообщение') === false, 'history error log does not store message text');
$GLOBALS['sinko_dea_history_fail_writes'] = 0;
$flushed = sinko_dea_history_flush_pending();
dea_assert($flushed === 1 && sinko_dea_history_get($lost_session), 'pending history turn is saved on the next successful write');

$test_session = str_repeat('e', 32);
sinko_dea_history_record_turn($test_session, 'ТЕСТ диалог', array('Тестовый ответ.'), array());
dea_assert(!empty(sinko_dea_history_get($test_session)['is_test']), 'history marks a ТЕСТ dialog');

dea_reset();
$crm = new Sinko_Dea_Own_Crm();
$real = $crm->submit(array(
    'name' => 'Мария',
    'first_name' => 'Мария',
    'phone' => '+7 900 222-33-44',
    'email' => 'maria@example.com',
    'consent' => true,
    'source_channel' => 'чат Деи',
));
$work_session = str_repeat('f', 32);
sinko_dea_history_record_turn($work_session, 'Подберите уход', array('Какой тип волос?'), array('customer_id' => $real['id']));
$test_session = str_repeat('1', 32);
sinko_dea_history_record_turn($test_session, 'ТЕСТ проверка отчёта', array('Принято.'), array());
$today = sinko_dea_report_moscow_date();
sinko_dea_form_log_append(array(
    'name' => 'Мария',
    'site' => 'sinkostyling.ru',
    'source_channel' => 'форма обратной связи',
    'submission_id' => 'form-1',
), array('recorded' => true));
sinko_dea_form_log_append(array(
    'name' => 'Мария',
    'site' => 'sinkostyling.ru',
    'source_channel' => 'форма обратной связи',
    'submission_id' => 'form-2',
), array('recorded' => true, 'duplicate' => true));
sinko_dea_form_log_append(array(
    'name' => 'ТЕСТ Мария',
    'site' => 'sinkostyling.ru',
    'source_channel' => 'форма обратной связи',
    'submission_id' => 'form-test',
), array('recorded' => true, 'customer' => array('is_test' => true)));
$report = sinko_dea_report_collect($today);
dea_assert((int) $report['dialogs'] === 1, 'daily report excludes test dialogs');
dea_assert((int) $report['forms'] === 2, 'daily report counts actual non-test form submissions, including repeats');
dea_assert((int) $report['leads'] === 1, 'daily report counts only non-test leads');
dea_assert(sinko_dea_report_previous_moscow_date() !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', sinko_dea_report_previous_moscow_date()), 'daily report uses a Moscow calendar date');
$next = sinko_dea_report_next_run();
$next_msk = new DateTime('@' . $next);
$next_msk->setTimezone(new DateTimeZone('Europe/Moscow'));
dea_assert($next_msk->format('H:i') === '09:00', 'daily report is scheduled for 09:00 MSK');

$sent = sinko_dea_report_send($today, array('force' => true));
dea_assert(!empty($sent['ok']) && $sent['subject'] === 'DEA_DAILY_REPORT', 'daily report can be handed to mail without personal data');
dea_assert(strpos(sinko_dea_report_body($sent), 'maria@example.com') === false, 'daily report body has no client email');
$test_report = sinko_dea_report_send($today, array('test' => true));
dea_assert(!empty($test_report['ok']) && $test_report['subject'] === 'DEA_DAILY_REPORT_TEST', 'test daily report can be handed to mail');
dea_assert(sinko_dea_report_already_sent($today), 'test daily report does not clear the production send marker');
$again = sinko_dea_report_send($today);
dea_assert(!empty($again['skipped']), 'daily report is not sent again after a test report');

echo "Passed: $passed\nFailed: $failed\n";
exit($failed === 0 ? 0 : 1);
