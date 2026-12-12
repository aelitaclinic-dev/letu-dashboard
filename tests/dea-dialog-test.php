<?php

require_once dirname(__DIR__) . '/sinko-dea/includes/engine.php';

$failures = 0;

function dea_check($label, $condition) {
    global $failures;
    if ($condition) {
        echo "ok  $label\n";
        return;
    }
    $failures++;
    echo "FAIL $label\n";
}

function dea_fixture_catalog() {
    $sinko = array(
        array(
            'store' => 'sinkostyling.ru',
            'name' => 'Шампунь Moringa',
            'sku' => 'MOR-500',
            'permalink' => 'https://sinkostyling.ru/product/shampun-moringa-500/',
            'price_rub' => 1540,
            'short' => '500 мл · глубокое очищение',
            'categories' => array('Домашний уход'),
            'in_stock' => true,
            'stock_text' => '',
            'volume_ml' => 500,
            'directions' => array('home'),
        ),
        array(
            'store' => 'sinkostyling.ru',
            'name' => 'FM FREE — кератин',
            'sku' => 'FM-FREE-500',
            'permalink' => 'https://sinkostyling.ru/product/fm-free-keratin-500/',
            'price_rub' => 6830,
            'short' => '500 мл',
            'categories' => array(),
            'in_stock' => true,
            'stock_text' => '',
            'volume_ml' => 500,
            'directions' => array('keratin'),
        ),
    );
    $maat = array(
        array(
            'store' => 'maat-impera.ru',
            'name' => 'Шампунь глубокого очищения с морингой, 500 мл',
            'sku' => 'C151611',
            'permalink' => 'https://maat-impera.ru/product/shampun-glubokogo-ochishcheniya-s-moringoy-500-ml/',
            'price_rub' => 1540,
            'short' => '',
            'categories' => array(),
            'in_stock' => false,
            'stock_text' => 'Нет в наличии',
            'volume_ml' => 500,
            'directions' => array('home'),
        ),
        array(
            'store' => 'maat-impera.ru',
            'name' => 'Шампунь глубокого очищения с морингой, 250 мл',
            'sku' => 'C151618',
            'permalink' => 'https://maat-impera.ru/product/shampun-moringa-250/',
            'price_rub' => 1050,
            'short' => '',
            'categories' => array(),
            'in_stock' => true,
            'stock_text' => '2 в наличии',
            'volume_ml' => 250,
            'directions' => array('home'),
        ),
        array(
            'store' => 'maat-impera.ru',
            'name' => 'Шампунь против перхоти с морингой, 300 мл',
            'sku' => 'SKAS300',
            'permalink' => 'https://maat-impera.ru/product/skas300/',
            'price_rub' => 1050,
            'short' => '',
            'categories' => array(),
            'in_stock' => true,
            'stock_text' => '10 в наличии',
            'volume_ml' => 300,
            'directions' => array('home'),
        ),
    );
    return array($sinko, $maat);
}

function dea_ctx($crm, $attempts, $prices = array()) {
    list($sinko, $maat) = dea_fixture_catalog();
    return array(
        'sinko' => $sinko,
        'maat' => $maat,
        'crm' => $crm,
        'attempts' => $attempts,
        'prices' => $prices,
    );
}

function dea_text($out) {
    return implode("\n", $out['messages']) . "\n" . implode("\n", array_map(function ($product) {
        return $product['name'] . ' ' . $product['volume'] . ' ' . $product['price'] . ' ' . $product['url'] . ' ' . $product['note'];
    }, $out['products']));
}

$ctx = dea_ctx(new Sinko_Dea_Disabled_Crm(), new Sinko_Dea_Array_Attempts());
$hello = sinko_dea_turn(sinko_dea_initial_state(), 'Здравствуйте, интересует ваша косметика', $ctx);
$hello_text = dea_text($hello);
dea_check('greeting has six directions', strpos($hello_text, 'домашний уход') !== false && strpos($hello_text, 'салонный уход') !== false && strpos($hello_text, 'кератиновое выпрямление') !== false && strpos($hello_text, 'биозавивка') !== false && strpos($hello_text, 'химическое выпрямление') !== false && strpos($hello_text, 'окрашивание') !== false);
dea_check('greeting does not ask wholesale line yet', strpos($hello_text, sinko_dea_wholesale_line()) === false);

$named = sinko_dea_turn(sinko_dea_initial_state(), 'шампунь с марингой', $ctx);
$named_text = dea_text($named);
dea_check('named product skips direction menu', strpos($named_text, 'биозавивка') === false && strpos($named_text, 'химическое выпрямление') === false);
dea_check('named product asks retail or wholesale', strpos($named_text, 'розница или опт') !== false);

$retail = sinko_dea_turn($named['state'], 'розница', $ctx);
$retail_text = dea_text($retail);
dea_check('moringa storefront price', strpos($retail_text, '1 540 ₽') !== false);
dea_check('moringa direct link', strpos($retail_text, 'https://sinkostyling.ru/product/shampun-moringa-500/') !== false);
dea_check('shows 500 ml', strpos($retail_text, '500 мл') !== false);
dea_check('shows 250 ml', strpos($retail_text, '250 мл') !== false);
dea_check('shows 300 ml', strpos($retail_text, '300 мл') !== false);
dea_check('500 ml out of stock confirmed', strpos($retail_text, 'нет в наличии') !== false);
dea_check('250 ml stock', strpos($retail_text, '2 шт.') !== false);
dea_check('300 ml stock', strpos($retail_text, '10 шт.') !== false);
dea_check('other volumes are name-only', substr_count($retail_text, 'совпали только по названию') >= 2);
dea_check('same volume is not name-only', strpos($retail_text, 'совпала по названию и объёму') !== false);
dea_check('does not show maat price as storefront', strpos($retail_text, '1 050') === false && strpos($retail_text, '1050') === false);

$one_shot = sinko_dea_turn(sinko_dea_initial_state(), 'шампунь с марингой в розницу', $ctx);
dea_check('format and product skip both steps', strpos(dea_text($one_shot), '1 540 ₽') !== false && strpos(dea_text($one_shot), 'розница или опт') === false);

$typo = sinko_dea_turn(sinko_dea_initial_state(), 'шампунь с маренгой в розницу', $ctx);
dea_check('typo marenga finds moringa', strpos(dea_text($typo), 'Шампунь Moringa') !== false);

$sku = sinko_dea_turn(sinko_dea_initial_state(), 'MOR-500 в розницу', $ctx);
dea_check('sku finds moringa', strpos(dea_text($sku), 'https://sinkostyling.ru/product/shampun-moringa-500/') !== false);

$attempts = new Sinko_Dea_Array_Attempts();
$wholesale_ctx = dea_ctx(new Sinko_Dea_Disabled_Crm(), $attempts);
$opt = sinko_dea_turn(sinko_dea_initial_state(), 'опт', $wholesale_ctx);
$opt_text = dea_text($opt);
dea_check('wholesale line is exact', strpos($opt_text, sinko_dea_wholesale_line()) !== false);
dea_check('wholesale asks positions', strpos($opt_text, 'Какие позиции') !== false);
dea_check('wholesale without price before contacts', strpos($opt_text, '900') === false && strpos($opt_text, 'оптовая цена') === false);

$with_positions = sinko_dea_turn($opt['state'], 'шампунь моринга', $wholesale_ctx);
dea_check('asks name and phone', strpos(dea_text($with_positions), 'Имя') !== false && strpos(dea_text($with_positions), 'Телефон') !== false);
$with_name = sinko_dea_turn($with_positions['state'], 'Анна', $wholesale_ctx);
$first = sinko_dea_turn($with_name['state'], '8 900 111-22-33', $wholesale_ctx);
$first_text = dea_text($first);
dea_check('does not pretend bitrix success', strpos($first_text, 'Заявку записала в Битрикс24') === false);
dea_check('says crm webhook missing', strpos($first_text, 'нет вебхука с правом CRM') !== false);
dea_check('no wholesale price on failed record', strpos($first_text, 'Оптовые цены не показываю') !== false);
dea_check('first attempt is not called a duplicate', strpos($first_text, 'Второй лид не создаю') === false);

$second = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга, меня зовут Анна, телефон +7 900 111-22-33', $wholesale_ctx);
$second_text = dea_text($second);
dea_check('repeat does not create second lead', strpos($second_text, 'Второй лид не создаю') !== false);
dea_check('repeat keeps the wholesale line', strpos($second_text, sinko_dea_wholesale_line()) !== false);
dea_check('same phone key', sinko_dea_phone('8 900 111-22-33') === sinko_dea_phone('+7 900 111-22-33'));
dea_check('attempt count is 2', isset($attempts->counts['79001112233|sinkostyling.ru']) && $attempts->counts['79001112233|sinkostyling.ru'] === 2);

$memory = new Sinko_Dea_Memory_Crm();
$memory_ctx = dea_ctx($memory, new Sinko_Dea_Array_Attempts(), array(
    array('match' => 'moringa', 'volume_ml' => 500, 'price_rub' => 900, 'name' => 'Шампунь Moringa 500'),
));
$saved = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга, меня зовут Анна, телефон 89001112233', $memory_ctx);
$saved_again = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга, меня зовут Анна, телефон 89001112233', $memory_ctx);
dea_check('memory crm stores one lead', $memory->adds === 1);
dea_check('memory duplicate flagged', strpos(dea_text($saved_again), 'Второй лид не создаю') !== false);
dea_check('memory success is not called bitrix', strpos(dea_text($saved), 'Заявку записала в Битрикс24') === false);
dea_check('prices hidden until bitrix', strpos(dea_text($saved), '900') === false);

$calls = array();
$bitrix = new Sinko_Dea_Bitrix_Crm('https://example.invalid/rest/1/secret/', function ($method, $payload) use (&$calls) {
    $calls[] = $method;
    if ($method === 'crm.lead.fields') {
        return array('error' => 'insufficient_scope', 'error_description' => 'The request requires higher privileges than provided by the webhook token. https://example.invalid/rest/1/secret/');
    }
    return array('result' => 1);
});
$denied = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга, меня зовут Анна, телефон 89001112233', dea_ctx($bitrix, new Sinko_Dea_Array_Attempts(), array(
    array('match' => 'moringa', 'volume_ml' => 500, 'price_rub' => 900, 'name' => 'Шампунь Moringa 500'),
)));
$denied_text = dea_text($denied);
dea_check('insufficient scope does not add', $calls === array('crm.lead.fields'));
dea_check('error code is shown', strpos($denied_text, 'insufficient_scope') !== false);
dea_check('webhook url is not shown', strpos($denied_text, 'example.invalid') === false && strpos($denied_text, 'secret') === false);
dea_check('prices hidden on scope error', strpos($denied_text, '900') === false);

$calls = array();
$stored = array();
$ok = new Sinko_Dea_Bitrix_Crm('https://example.invalid/rest/1/secret/', function ($method, $payload) use (&$calls, &$stored) {
    $calls[] = $method;
    if ($method === 'crm.lead.fields') {
        return array('result' => array('TITLE' => array()));
    }
    if ($method === 'crm.lead.list') {
        return array('result' => $stored);
    }
    $stored[] = array('ID' => 10);
    return array('result' => 10);
});
$price_ctx = dea_ctx($ok, new Sinko_Dea_Array_Attempts(), array(
    array('match' => 'moringa', 'volume_ml' => 500, 'price_rub' => 900, 'name' => 'Шампунь Moringa 500'),
));
$recorded = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга 500 мл, меня зовут Анна, телефон 89001112233', $price_ctx);
$recorded_again = sinko_dea_turn(sinko_dea_initial_state(), 'Опт, шампунь моринга 500 мл, меня зовут Анна, телефон 89001112233', $price_ctx);
dea_check('bitrix records once', count(array_filter($calls, function ($method) { return $method === 'crm.lead.add'; })) === 1);
dea_check('bitrix success says recorded', strpos(dea_text($recorded), 'Заявку записала в Битрикс24') !== false);
dea_check('approved price after real record', strpos(dea_text($recorded), '900 ₽') !== false);
dea_check('bitrix duplicate skips second add', strpos(dea_text($recorded_again), 'Второй лид не создаю') !== false);

$plugin = file_get_contents(dirname(__DIR__) . '/sinko-dea/sinko-dea.php');
$widget = file_get_contents(dirname(__DIR__) . '/sinko-dea/assets/widget.js');
$engine = file_get_contents(dirname(__DIR__) . '/sinko-dea/includes/engine.php');
dea_check('widget has no wp secrets', strpos($widget, 'SINKO_WP') === false && strpos($widget, 'WP_APP_PASSWORD') === false && strpos($widget, 'BITRIX') === false);
dea_check('plugin does not use the other site credentials', strpos($plugin, 'WP_USERNAME') === false && strpos($plugin, 'WP_APP_PASSWORD') === false);
dea_check('catalog webhook is not a crm fallback', strpos($plugin . $engine, 'BITRIX_CATALOG_WEBHOOK') === false);

if (getenv('SINKO_DEA_SKIP_LIVE') !== '1') {
    $live_sinko = sinko_dea_fetch_products('https://sinkostyling.ru');
    $live_maat = sinko_dea_fetch_products('https://maat-impera.ru');
    $live = sinko_dea_turn(sinko_dea_initial_state(), 'шампунь с марингой в розницу', array(
        'sinko' => $live_sinko,
        'maat' => $live_maat,
        'crm' => new Sinko_Dea_Disabled_Crm(),
        'attempts' => new Sinko_Dea_Array_Attempts(),
        'prices' => array(),
    ));
    $live_text = dea_text($live);
    dea_check('live catalog loaded', count($live_sinko) >= 5 && count($live_maat) >= 3);
    dea_check('live moringa price', strpos($live_text, '1 540 ₽') !== false);
    dea_check('live moringa link', strpos($live_text, 'https://sinkostyling.ru/product/shampun-moringa-500/') !== false);
    dea_check('live volumes', strpos($live_text, '250 мл') !== false && strpos($live_text, '300 мл') !== false && strpos($live_text, '500 мл') !== false);
    dea_check('live stock figures', strpos($live_text, '2 шт.') !== false && strpos($live_text, '10 шт.') !== false && strpos($live_text, 'нет в наличии') !== false);
    dea_check('live does not publish maat kopeck price', strpos($live_text, '105000') === false && strpos($live_text, '1 050') === false);
}

echo $failures === 0 ? "ALL PASSED\n" : ($failures . " FAILED\n");
exit($failures === 0 ? 0 : 1);
