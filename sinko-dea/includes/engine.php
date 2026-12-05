<?php
/**
 * Сценарий Деи без WordPress и без секретов.
 * Каталог приходит снаружи, ключи CRM в браузер не попадают.
 */

function sinko_dea_initial_state() {
    return array(
        'direction' => '',
        'channel' => '',
        'product_query' => '',
        'positions' => '',
        'name' => '',
        'phone' => '',
        'awaiting' => '',
        'greeted' => false,
    );
}

function sinko_dea_wholesale_line() {
    return 'Оптовый заказ — от 10 000 ₽, доставка бесплатная';
}

function sinko_dea_source() {
    return 'sinkostyling.ru';
}

function sinko_dea_directions() {
    return array(
        'home' => 'домашний уход',
        'salon' => 'салонный уход',
        'keratin' => 'кератиновое выпрямление',
        'bio' => 'биозавивка',
        'chemical' => 'химическое выпрямление',
        'color' => 'окрашивание',
    );
}

function sinko_dea_mb_lower($value) {
    $value = (string) $value;
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }
    return strtolower($value);
}

function sinko_dea_norm($value) {
    $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES, 'UTF-8');
    $value = str_replace(array("\xc2\xa0", 'ё', 'Ё'), array(' ', 'е', 'е'), $value);
    $value = sinko_dea_mb_lower($value);
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value);
    $value = preg_replace('/\s+/u', ' ', (string) $value);
    return trim((string) $value);
}

function sinko_dea_synonyms() {
    return array(
        'moringa' => array('moringa', 'моринга', 'маринга', 'моринги', 'маринги', 'морингой', 'марингой', 'морингу', 'марингу', 'моринге', 'маринге'),
        'argan' => array('argan', 'арган', 'аргана', 'арганом', 'аргановое', 'аргановый'),
        'teatree' => array('teatree', 'титри'),
        'keratin' => array('keratin', 'кератин', 'кератина'),
        'fmfree' => array('fmfree'),
        'curly' => array('curly', 'керли', 'кудри'),
        'shampoo' => array('шампунь', 'шампуня', 'шампунем'),
        'spray' => array('спрей', 'спрея'),
        'deepclean' => array('очищение', 'очищения', 'очищению'),
        'dandruff' => array('перхоть', 'перхоти', 'перхотью'),
    );
}

function sinko_dea_canon_word($word) {
    $word = sinko_dea_norm($word);
    if ($word === '') {
        return '';
    }
    foreach (sinko_dea_synonyms() as $canon => $words) {
        if (in_array($word, $words, true)) {
            return $canon;
        }
    }
    if (function_exists('mb_strlen') ? mb_strlen($word, 'UTF-8') >= 5 : strlen($word) >= 5) {
        foreach (sinko_dea_synonyms() as $canon => $words) {
            foreach ($words as $known) {
                if (abs(strlen($known) - strlen($word)) > 1) {
                    continue;
                }
                if (levenshtein($word, $known) <= 1) {
                    return $canon;
                }
            }
        }
    }
    return '';
}

function sinko_dea_canonical_tokens($text) {
    $norm = sinko_dea_norm($text);
    $extra = array();
    if (strpos($norm, 'tea tree') !== false || strpos($norm, 'чайное дерево') !== false) {
        $extra[] = 'teatree';
    }
    if (strpos($norm, 'fm free') !== false || strpos($norm, 'fmfree') !== false) {
        $extra[] = 'fmfree';
    }
    $parts = $norm === '' ? array() : explode(' ', $norm);
    $out = $extra;
    foreach ($parts as $part) {
        $canon = sinko_dea_canon_word($part);
        if ($canon !== '') {
            $out[] = $canon;
        }
    }
    return array_values(array_unique($out));
}

function sinko_dea_product_tokens($product) {
    $blob = $product['name'] . ' ' . $product['short'] . ' ' . $product['sku'] . ' ' . implode(' ', $product['categories']);
    return sinko_dea_canonical_tokens($blob);
}

function sinko_dea_volume($text, $sku) {
    $norm = str_replace("\xc2\xa0", ' ', (string) $text);
    if (preg_match('/(\d{2,4})\s*мл/ui', $norm, $match)) {
        return (int) $match[1];
    }
    if (preg_match('/(?:^|[-_])(\d{2,4})$/', (string) $sku, $match)) {
        $volume = (int) $match[1];
        if ($volume >= 30 && $volume <= 5000) {
            return $volume;
        }
    }
    return 0;
}

function sinko_dea_product_directions($product) {
    $blob = sinko_dea_norm(implode(' ', array_merge($product['categories'], array($product['name'], $product['short']))));
    $tokens = sinko_dea_product_tokens($product);
    $dirs = array();
    if (strpos($blob, 'домашн') !== false || array_intersect($tokens, array('moringa', 'argan', 'teatree', 'shampoo', 'spray'))) {
        $dirs[] = 'home';
    }
    if (strpos($blob, 'салон') !== false) {
        $dirs[] = 'salon';
    }
    if (strpos($blob, 'кератин') !== false || array_intersect($tokens, array('keratin', 'fmfree'))) {
        $dirs[] = 'keratin';
    }
    if (strpos($blob, 'биозавив') !== false || in_array('curly', $tokens, true)) {
        $dirs[] = 'bio';
    }
    if (strpos($blob, 'химическ') !== false) {
        $dirs[] = 'chemical';
    }
    if (strpos($blob, 'окраш') !== false || strpos($blob, 'краск') !== false) {
        $dirs[] = 'color';
    }
    return array_values(array_unique($dirs));
}

function sinko_dea_normalize_product($raw, $store) {
    $prices = isset($raw['prices']) && is_array($raw['prices']) ? $raw['prices'] : array();
    $minor = isset($prices['currency_minor_unit']) ? (int) $prices['currency_minor_unit'] : 0;
    $amount = isset($prices['price']) ? (float) $prices['price'] : 0;
    if ($minor > 0) {
        $amount = $amount / pow(10, $minor);
    }
    $short = trim(html_entity_decode(strip_tags(isset($raw['short_description']) ? $raw['short_description'] : ''), ENT_QUOTES, 'UTF-8'));
    $categories = array();
    if (!empty($raw['categories']) && is_array($raw['categories'])) {
        foreach ($raw['categories'] as $category) {
            if (is_array($category) && !empty($category['name'])) {
                $categories[] = html_entity_decode($category['name'], ENT_QUOTES, 'UTF-8');
            }
        }
    }
    $stock = isset($raw['stock_availability']) && is_array($raw['stock_availability']) ? $raw['stock_availability'] : array();
    $name = html_entity_decode(isset($raw['name']) ? $raw['name'] : '', ENT_QUOTES, 'UTF-8');
    $sku = isset($raw['sku']) ? (string) $raw['sku'] : '';
    $product = array(
        'store' => $store,
        'id' => isset($raw['id']) ? $raw['id'] : 0,
        'name' => $name,
        'sku' => $sku,
        'permalink' => isset($raw['permalink']) ? (string) $raw['permalink'] : '',
        'price_rub' => (int) round($amount),
        'short' => $short,
        'categories' => $categories,
        'in_stock' => !empty($raw['is_in_stock']),
        'stock_text' => isset($stock['text']) ? (string) $stock['text'] : '',
        'volume_ml' => sinko_dea_volume($name . ' ' . $short, $sku),
    );
    $product['directions'] = sinko_dea_product_directions($product);
    return $product;
}

function sinko_dea_format_rub($rubles) {
    return number_format((int) $rubles, 0, '', ' ') . ' ₽';
}

function sinko_dea_safe_url($url) {
    $parts = parse_url((string) $url);
    if (!is_array($parts) || (isset($parts['scheme']) ? $parts['scheme'] : '') !== 'https') {
        return '';
    }
    $host = strtolower(isset($parts['host']) ? $parts['host'] : '');
    if ($host !== 'sinkostyling.ru' && $host !== 'maat-impera.ru') {
        return '';
    }
    return (string) $url;
}

function sinko_dea_skus($text) {
    $upper = strtoupper((string) $text);
    preg_match_all('/\b(?:[A-Z]{2,}(?:-[A-Z0-9]+)+|[A-Z]{2,}\d{2,}|C\d{5,})\b/', $upper, $matches);
    return isset($matches[0]) ? $matches[0] : array();
}

function sinko_dea_phone($text) {
    if (!preg_match('/(?:\+7|8|7)?[\s\-(]*(\d{3})[\s\-)]*(\d{3})[\s\-]*(\d{2})[\s\-]*(\d{2})/u', (string) $text, $match)) {
        return '';
    }
    $digits = '7' . $match[1] . $match[2] . $match[3] . $match[4];
    if (strlen($digits) !== 11) {
        return '';
    }
    return $digits;
}

function sinko_dea_lead_key($phone) {
    return sinko_dea_phone($phone) . '|' . sinko_dea_source();
}

function sinko_dea_detect_direction($text) {
    $norm = sinko_dea_norm($text);
    foreach (sinko_dea_directions() as $id => $label) {
        if (strpos($norm, sinko_dea_norm($label)) !== false) {
            return $id;
        }
    }
    $stems = array(
        'keratin' => array('кератин'),
        'bio' => array('биозавив'),
        'chemical' => array('химическ'),
        'color' => array('окраш', 'краск'),
        'salon' => array('салон'),
        'home' => array('домашн'),
    );
    foreach ($stems as $id => $words) {
        foreach ($words as $word) {
            if (strpos($norm, $word) !== false) {
                return $id;
            }
        }
    }
    return '';
}

function sinko_dea_detect_channel($text) {
    $norm = ' ' . sinko_dea_norm($text) . ' ';
    if (strpos($norm, ' опт ') !== false || strpos($norm, ' оптом ') !== false || strpos($norm, ' оптовый ') !== false || strpos($norm, ' оптовая ') !== false || strpos($norm, ' оптового ') !== false) {
        return 'wholesale';
    }
    if (strpos($norm, 'розниц') !== false) {
        return 'retail';
    }
    return '';
}

function sinko_dea_explicit_name($text) {
    if (preg_match('/меня зовут\s+([A-Za-zА-Яа-яЁё\-]+(?:\s+[A-Za-zА-Яа-яЁё\-]+){0,2})/ui', (string) $text, $match)) {
        return trim($match[1]);
    }
    if (preg_match('/(?:^|[^\p{L}])имя\s*[:\-]?\s*([A-Za-zА-Яа-яЁё\-]+(?:\s+[A-Za-zА-Яа-яЁё\-]+){0,2})/ui', (string) $text, $match)) {
        return trim($match[1]);
    }
    return '';
}

function sinko_dea_looks_like_name($text) {
    $text = trim((string) $text);
    if ($text === '' || !preg_match('/^[A-Za-zА-Яа-яЁё\-]+(?:\s+[A-Za-zА-Яа-яЁё\-]+){0,2}$/u', $text)) {
        return false;
    }
    $blocked = array('розница', 'опт', 'оптом', 'да', 'нет', 'здравствуйте');
    if (in_array(sinko_dea_norm($text), $blocked, true)) {
        return false;
    }
    $tokens = sinko_dea_canonical_tokens($text);
    if ($tokens) {
        return false;
    }
    if (sinko_dea_detect_direction($text) !== '' || sinko_dea_detect_channel($text) !== '') {
        return false;
    }
    return true;
}

function sinko_dea_positions_text($text) {
    $text = preg_replace('/(?:\+7|8|7)[\s\-(]*\d{3}[\s\-)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/u', ' ', (string) $text);
    $text = preg_replace('/меня зовут\s+[A-Za-zА-Яа-яЁё\-]+(?:\s+[A-Za-zА-Яа-яЁё\-]+){0,2}/ui', ' ', $text);
    $text = preg_replace('/(?:^|[^\p{L}])имя\s*[:\-]?\s*[A-Za-zА-Яа-яЁё\-]+(?:\s+[A-Za-zА-Яа-яЁё\-]+){0,2}/ui', ' ', $text);
    $text = preg_replace('/\b(телефон|номер)\b\s*[:\-]?/ui', ' ', $text);
    $text = preg_replace('/\b(здравствуйте|добрый день|добрый вечер|интересует|пожалуйста|ваша|ваш|ваши|косметика|опт|оптом|оптовый|оптовая|розница|розницу)\b/ui', ' ', $text);
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    return trim($text, " ,.-");
}

function sinko_dea_product_query($text) {
    $skus = sinko_dea_skus($text);
    if ($skus) {
        return $skus[0];
    }
    $tokens = sinko_dea_canonical_tokens($text);
    $lines = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly', 'shampoo', 'spray');
    if (!array_intersect($tokens, $lines)) {
        return '';
    }
    $query = sinko_dea_positions_text($text);
    return $query === '' ? sinko_dea_norm($text) : $query;
}

function sinko_dea_search($query, $sinko, $maat) {
    $tokens = sinko_dea_canonical_tokens($query);
    $skus = sinko_dea_skus($query);
    $lines = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly');
    $query_lines = array_values(array_intersect($tokens, $lines));
    $pick = function ($products) use ($tokens, $skus, $query_lines) {
        $hits = array();
        foreach ($products as $product) {
            $sku = strtoupper($product['sku']);
            $matched_sku = false;
            foreach ($skus as $wanted) {
                if ($sku === $wanted) {
                    $hits[] = $product;
                    $matched_sku = true;
                    break;
                }
            }
            if ($matched_sku) {
                continue;
            }
            $name_tokens = sinko_dea_canonical_tokens($product['name'] . ' ' . $product['sku']);
            if ($query_lines) {
                if (array_intersect($query_lines, $name_tokens)) {
                    $hits[] = $product;
                }
                continue;
            }
            $product_tokens = sinko_dea_product_tokens($product);
            if (array_intersect($tokens, $product_tokens)) {
                $hits[] = $product;
            }
        }
        return $hits;
    };
    $sinko_hits = $pick($sinko);
    $maat_hits = $pick($maat);
    if ($skus && $sinko_hits) {
        $related = array();
        foreach ($sinko_hits as $product) {
            $line_tokens = array_intersect(sinko_dea_canonical_tokens($product['name'] . ' ' . $product['sku']), $lines);
            foreach ($maat as $card) {
                $card_tokens = sinko_dea_canonical_tokens($card['name'] . ' ' . $card['sku']);
                if (array_intersect($line_tokens, $card_tokens)) {
                    $related[] = $card;
                }
            }
        }
        if ($related) {
            $maat_hits = $related;
        }
    }
    return array('sinko' => $sinko_hits, 'maat' => $maat_hits);
}

function sinko_dea_stock($product) {
    $text = trim((string) $product['stock_text']);
    if (preg_match('/(\d+)\s+в наличии/u', $text, $match)) {
        return array('confirmed' => true, 'qty' => (int) $match[1], 'label' => $match[1] . ' шт.');
    }
    $norm = sinko_dea_norm($text);
    if (strpos($norm, 'нет в наличии') !== false) {
        return array('confirmed' => true, 'qty' => 0, 'label' => 'нет в наличии');
    }
    return array('confirmed' => false, 'qty' => null, 'label' => '');
}

function sinko_dea_pair_quality($left, $right) {
    $left_tokens = sinko_dea_product_tokens($left);
    $right_tokens = sinko_dea_product_tokens($right);
    $lines = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly');
    if (!array_intersect(array_intersect($left_tokens, $right_tokens), $lines)) {
        return 'none';
    }
    $same_volume = !empty($left['volume_ml']) && (int) $left['volume_ml'] === (int) $right['volume_ml'];
    $dandruff_conflict = in_array('dandruff', $left_tokens, true) xor in_array('dandruff', $right_tokens, true);
    if ($same_volume && !$dandruff_conflict) {
        return 'name_and_volume';
    }
    return 'name_only';
}

function sinko_dea_stock_note($card, $stock, $quality, $storefront_sku) {
    $sku = $card['sku'] !== '' ? $card['sku'] : 'без артикула';
    if ($quality === 'name_and_volume') {
        $match = 'Карточка «' . $card['name'] . '», артикул ' . $sku . ', совпала по названию и объёму. Артикулы магазинов разные';
        if ($storefront_sku !== '') {
            $match .= ': на витрине ' . $storefront_sku . ', на складе ' . $sku;
        }
        $match .= '.';
    } else {
        $match = 'Карточки совпали только по названию: «' . $card['name'] . '», артикул ' . $sku . '.';
    }
    if (!$stock['confirmed']) {
        return $match . ' Штуки на maat-impera.ru не подтверждены.';
    }
    if ($stock['qty'] === 0) {
        return $match . ' Остаток на maat-impera.ru подтверждён: нет в наличии.';
    }
    return $match . ' Остаток на maat-impera.ru подтверждён: ' . rtrim($stock['label'], '.') . '.';
}

function sinko_dea_present_retail($sinko_hits, $maat_hits) {
    $products = array();
    $used = array();
    foreach ($sinko_hits as $storefront) {
        $best = null;
        $best_index = null;
        foreach ($maat_hits as $index => $card) {
            if (sinko_dea_pair_quality($storefront, $card) === 'name_and_volume') {
                $best = $card;
                $best_index = $index;
                break;
            }
        }
        if ($best_index !== null) {
            $used[$best_index] = true;
        }
        if ($best) {
            $note = sinko_dea_stock_note($best, sinko_dea_stock($best), 'name_and_volume', $storefront['sku']);
        } else {
            $note = 'На maat-impera.ru нет карточки с тем же объёмом. Штуки для этой карточки витрины не подтверждены.';
        }
        $products[] = array(
            'name' => $storefront['name'],
            'volume' => $storefront['volume_ml'] ? $storefront['volume_ml'] . ' мл' : '',
            'price' => sinko_dea_format_rub($storefront['price_rub']),
            'url' => sinko_dea_safe_url($storefront['permalink']),
            'note' => 'Цена витрины sinkostyling.ru. ' . $note,
            'store' => 'sinkostyling.ru',
        );
    }
    foreach ($maat_hits as $index => $card) {
        if (!empty($used[$index])) {
            continue;
        }
        $quality = 'name_only';
        foreach ($sinko_hits as $storefront) {
            $pair = sinko_dea_pair_quality($storefront, $card);
            if ($pair !== 'none') {
                $quality = $pair;
                break;
            }
        }
        $stock = sinko_dea_stock($card);
        $note = 'Отдельной цены витрины sinkostyling.ru для этого объёма нет. ';
        $note .= sinko_dea_stock_note($card, $stock, $quality === 'none' ? 'name_only' : $quality, '');
        $products[] = array(
            'name' => $card['name'],
            'volume' => $card['volume_ml'] ? $card['volume_ml'] . ' мл' : '',
            'price' => '',
            'url' => sinko_dea_safe_url($card['permalink']),
            'note' => $note,
            'store' => 'maat-impera.ru',
        );
    }
    return $products;
}

function sinko_dea_public_products($products) {
    $clean = array();
    foreach ($products as $product) {
        $clean[] = array(
            'name' => $product['name'],
            'volume' => $product['volume'],
            'price' => $product['price'],
            'url' => $product['url'],
            'note' => $product['note'],
            'store' => $product['store'],
        );
    }
    return $clean;
}

class Sinko_Dea_Disabled_Crm {
    public function submit($lead) {
        return array('recorded' => false, 'duplicate' => false, 'reason' => 'no_crm_webhook', 'via' => 'none');
    }
}

class Sinko_Dea_Memory_Crm {
    public $leads = array();
    public $adds = 0;

    public function submit($lead) {
        $key = $lead['key'];
        if (isset($this->leads[$key])) {
            return array('recorded' => false, 'duplicate' => true, 'reason' => 'duplicate', 'via' => 'memory');
        }
        $this->leads[$key] = $lead;
        $this->adds++;
        return array('recorded' => true, 'duplicate' => false, 'reason' => 'recorded', 'via' => 'memory');
    }
}

class Sinko_Dea_Bitrix_Crm {
    private $hook;
    private $http;

    public function __construct($hook, $http = null) {
        $this->hook = rtrim((string) $hook, '/') . '/';
        $this->http = $http;
    }

    private function call($method, $payload) {
        if ($this->http) {
            $http = $this->http;
            return $http($method, $payload);
        }
        return sinko_dea_http_post_json($this->hook . $method, $payload);
    }

    public function submit($lead) {
        $fields = $this->call('crm.lead.fields', array());
        if (!is_array($fields) || isset($fields['error'])) {
            return array(
                'recorded' => false,
                'duplicate' => false,
                'reason' => 'insufficient_scope',
                'via' => 'bitrix',
                'error_code' => is_array($fields) && isset($fields['error']) ? (string) $fields['error'] : 'crm_unavailable',
                'error_message' => sinko_dea_public_error(is_array($fields) && isset($fields['error_description']) ? $fields['error_description'] : ''),
            );
        }
        $list = $this->call('crm.lead.list', array(
            'filter' => array(
                'PHONE' => $lead['phone'],
                'SOURCE_DESCRIPTION' => sinko_dea_source(),
            ),
            'select' => array('ID', 'PHONE', 'SOURCE_DESCRIPTION'),
        ));
        if (!is_array($list) || isset($list['error'])) {
            return array(
                'recorded' => false,
                'duplicate' => false,
                'reason' => 'list_failed',
                'via' => 'bitrix',
                'error_code' => is_array($list) && isset($list['error']) ? (string) $list['error'] : 'crm_unavailable',
                'error_message' => sinko_dea_public_error(is_array($list) && isset($list['error_description']) ? $list['error_description'] : ''),
            );
        }
        if (!empty($list['result'])) {
            return array('recorded' => false, 'duplicate' => true, 'reason' => 'duplicate', 'via' => 'bitrix');
        }
        $add = $this->call('crm.lead.add', array(
            'fields' => array(
                'TITLE' => 'Опт с sinkostyling.ru',
                'NAME' => $lead['name'],
                'PHONE' => array(array('VALUE' => $lead['phone'], 'VALUE_TYPE' => 'WORK')),
                'SOURCE_DESCRIPTION' => sinko_dea_source(),
                'COMMENTS' => "Позиции: " . $lead['positions'] . "\nИсточник: sinkostyling.ru",
                'OPENED' => 'Y',
            ),
        ));
        if (!is_array($add) || isset($add['error']) || empty($add['result'])) {
            return array(
                'recorded' => false,
                'duplicate' => false,
                'reason' => 'add_failed',
                'via' => 'bitrix',
                'error_code' => is_array($add) && isset($add['error']) ? (string) $add['error'] : 'crm_unavailable',
                'error_message' => sinko_dea_public_error(is_array($add) && isset($add['error_description']) ? $add['error_description'] : ''),
            );
        }
        return array('recorded' => true, 'duplicate' => false, 'reason' => 'recorded', 'via' => 'bitrix');
    }
}

function sinko_dea_public_error($text) {
    $text = preg_replace('#https?://\S+#', '', (string) $text);
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, 240);
    }
    return substr($text, 0, 240);
}

class Sinko_Dea_Array_Attempts {
    public $counts = array();

    public function bump($key) {
        $this->counts[$key] = (isset($this->counts[$key]) ? (int) $this->counts[$key] : 0) + 1;
        return $this->counts[$key];
    }
}

class Sinko_Dea_File_Attempts {
    private $path;

    public function __construct($path) {
        $this->path = $path;
    }

    public function bump($key) {
        $data = array();
        if (is_file($this->path)) {
            $decoded = json_decode((string) file_get_contents($this->path), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $data[$key] = (isset($data[$key]) ? (int) $data[$key] : 0) + 1;
        file_put_contents($this->path, json_encode($data));
        return $data[$key];
    }
}

function sinko_dea_quote_prices($positions, $prices) {
    if (!$prices) {
        return array();
    }
    $tokens = sinko_dea_canonical_tokens($positions);
    $volume = sinko_dea_volume($positions, '');
    $lines = array();
    foreach ($prices as $item) {
        if (!is_array($item) || empty($item['name']) || !isset($item['price_rub'])) {
            continue;
        }
        $match = isset($item['match']) ? sinko_dea_canon_word($item['match']) : '';
        if ($match !== '' && !in_array($match, $tokens, true)) {
            continue;
        }
        if (!empty($item['volume_ml']) && $volume && (int) $item['volume_ml'] !== (int) $volume) {
            continue;
        }
        $lines[] = $item['name'] . ' — ' . sinko_dea_format_rub($item['price_rub']);
    }
    return $lines;
}

function sinko_dea_reply($messages, $suggestions, $products, $state) {
    return array(
        'state' => $state,
        'messages' => $messages,
        'suggestions' => $suggestions,
        'products' => sinko_dea_public_products($products),
    );
}

function sinko_dea_menu($state) {
    $state['greeted'] = true;
    $state['awaiting'] = 'direction';
    $labels = array_values(sinko_dea_directions());
    $text = "Здравствуйте! Я Дея, помогу с косметикой SINKO STYLING. Что вас интересует?\n— " . implode("\n— ", $labels);
    return sinko_dea_reply(array($text), $labels, array(), $state);
}

function sinko_dea_ask_channel($state) {
    $state['awaiting'] = 'channel';
    $prefix = 'Хорошо.';
    if ($state['direction'] !== '' && isset(sinko_dea_directions()[$state['direction']])) {
        $prefix = 'Поняла: ' . sinko_dea_directions()[$state['direction']] . '.';
    } elseif ($state['product_query'] !== '') {
        $prefix = 'Вижу товар: ' . $state['product_query'] . '.';
    }
    return sinko_dea_reply(
        array($prefix . ' Вам розница или опт?'),
        array('Розница', 'Опт'),
        array(),
        $state
    );
}

function sinko_dea_ask_product($state, $catalog) {
    $state['awaiting'] = 'product';
    $suggestions = array();
    foreach ($catalog as $product) {
        if ($state['direction'] !== '' && !in_array($state['direction'], $product['directions'], true)) {
            continue;
        }
        $suggestions[] = $product['name'];
        if (count($suggestions) >= 5) {
            break;
        }
    }
    if ($state['direction'] !== '' && !$suggestions) {
        $label = sinko_dea_directions()[$state['direction']];
        return sinko_dea_reply(
            array('В рознице на sinkostyling.ru сейчас нет отдельной карточки для направления «' . $label . '». Напишите название или артикул, если товар называется иначе.'),
            array(),
            array(),
            $state
        );
    }
    $hint = $suggestions ? ' Например: ' . implode(', ', $suggestions) . '.' : '';
    return sinko_dea_reply(
        array('Напишите название или артикул.' . $hint),
        $suggestions,
        array(),
        $state
    );
}

function sinko_dea_retail($state, $ctx) {
    $found = sinko_dea_search($state['product_query'], $ctx['sinko'], $ctx['maat']);
    $products = sinko_dea_present_retail($found['sinko'], $found['maat']);
    $state['awaiting'] = 'retail_done';
    if (!$products) {
        return sinko_dea_reply(
            array('Не нашла «' . $state['product_query'] . '» на витрине sinkostyling.ru. Напишите название иначе или артикул.'),
            array(),
            array(),
            $state
        );
    }
    return sinko_dea_reply(
        array('Цена — с витрины sinkostyling.ru. Остаток в штуках — отдельно с maat-impera.ru. Если штуки не подтверждены или карточки совпали только по названию, пишу об этом прямо.'),
        array(),
        $products,
        $state
    );
}

function sinko_dea_wholesale($state, $ctx) {
    $state['channel'] = 'wholesale';
    $line = sinko_dea_wholesale_line();
    if ($state['positions'] === '' && $state['product_query'] !== '') {
        $state['positions'] = $state['product_query'];
    }
    if ($state['positions'] === '') {
        $state['awaiting'] = 'positions';
        return sinko_dea_reply(
            array($line, 'Какие позиции нужны? Напишите названия или артикулы.'),
            array(),
            array(),
            $state
        );
    }
    if ($state['name'] === '' || $state['phone'] === '') {
        $state['awaiting'] = 'contacts';
        $missing = array();
        if ($state['name'] === '') {
            $missing[] = 'Имя';
        }
        if ($state['phone'] === '') {
            $missing[] = 'Телефон';
        }
        return sinko_dea_reply(
            array($line, 'Чтобы записать заявку, нужны поля: ' . implode(' и ', $missing) . '.'),
            array(),
            array(),
            $state
        );
    }
    $lead = array(
        'name' => $state['name'],
        'phone' => $state['phone'],
        'positions' => $state['positions'],
        'source' => sinko_dea_source(),
        'key' => sinko_dea_lead_key($state['phone']),
    );
    $result = $ctx['crm']->submit($lead);
    $messages = array($line, 'Позиции: ' . $state['positions'] . '. Имя: ' . $state['name'] . '.');
    if (!empty($result['duplicate'])) {
        $messages[] = 'Это повтор заявки с тем же телефоном и источником sinkostyling.ru. Второй лид не создаю.';
    } elseif (!empty($result['recorded']) && (isset($result['via']) ? $result['via'] : '') === 'bitrix') {
        $messages[] = 'Заявку записала в Битрикс24: имя, телефон, позиции и источник sinkostyling.ru.';
        $quotes = sinko_dea_quote_prices($state['positions'], $ctx['prices']);
        if ($quotes) {
            $messages[] = "Оптовые цены из утверждённого прайса:\n— " . implode("\n— ", $quotes);
        } else {
            $messages[] = 'Утверждённого оптового прайса нет, оптовые цены не показываю.';
        }
    } else {
        $attempt = 1;
        if (!empty($ctx['attempts']) && $result['reason'] === 'no_crm_webhook') {
            $attempt = (int) $ctx['attempts']->bump($lead['key']);
        }
        if ($attempt > 1) {
            $messages[] = 'Это повтор заявки с тем же телефоном и источником sinkostyling.ru. Второй лид не создаю.';
        }
        if ($result['reason'] === 'no_crm_webhook') {
            $messages[] = 'Заявку в Битрикс24 не записала: нет вебхука с правом CRM. Оптовые цены не показываю.';
        } elseif ($result['reason'] === 'insufficient_scope' || $result['reason'] === 'list_failed' || $result['reason'] === 'add_failed') {
            $code = isset($result['error_code']) ? $result['error_code'] : $result['reason'];
            $detail = isset($result['error_message']) ? $result['error_message'] : '';
            $messages[] = 'Заявку в Битрикс24 не записала: ' . $code . ($detail !== '' ? '. ' . $detail : '') . ' Оптовые цены не показываю.';
        } elseif (!empty($result['recorded'])) {
            $messages[] = 'Проверка дубля прошла, в Битрикс24 заявку не отправляла. Оптовые цены не показываю: нет утверждённого прайса или запись в CRM выключена.';
        } else {
            $messages[] = 'Заявку в Битрикс24 не записала. Оптовые цены не показываю.';
        }
    }
    $state['awaiting'] = 'wholesale_done';
    return sinko_dea_reply($messages, array(), array(), $state);
}

function sinko_dea_turn($state, $text, $ctx) {
    if (!is_array($state) || !isset($state['awaiting'])) {
        $state = sinko_dea_initial_state();
    }
    $text = trim((string) $text);
    $direction = sinko_dea_detect_direction($text);
    $channel = sinko_dea_detect_channel($text);
    $phone = sinko_dea_phone($text);
    $name = sinko_dea_explicit_name($text);
    $product = sinko_dea_product_query($text);
    $positions = sinko_dea_positions_text($text);

    if ($direction !== '') {
        $state['direction'] = $direction;
    }
    if ($channel !== '') {
        $state['channel'] = $channel;
    }
    if ($phone !== '') {
        $state['phone'] = $phone;
    }
    if ($name !== '') {
        $state['name'] = $name;
    }
    if ($product !== '' && $state['awaiting'] !== 'contacts') {
        $state['product_query'] = $product;
    }
    if ($state['awaiting'] === 'positions' && $positions !== '') {
        $state['positions'] = $positions;
    }
    if ($state['awaiting'] === 'contacts' && $state['name'] === '') {
        $candidate = trim(preg_replace('/(?:\+7|8|7)[\s\-(]*\d{3}[\s\-)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/u', ' ', $text));
        $candidate = trim(preg_replace('/\b(телефон|номер)\b\s*[:\-]?/ui', ' ', $candidate));
        if (sinko_dea_looks_like_name($candidate)) {
            $state['name'] = $candidate;
        }
    }
    if ($state['channel'] === 'wholesale' && $state['positions'] === '' && $positions !== '' && $state['awaiting'] !== 'contacts') {
        $state['positions'] = $positions;
    }

    if ($state['channel'] === 'wholesale') {
        return sinko_dea_wholesale($state, $ctx);
    }
    if ($state['product_query'] !== '' && $state['channel'] === 'retail') {
        return sinko_dea_retail($state, $ctx);
    }
    if ($state['product_query'] !== '' && $state['channel'] === '') {
        return sinko_dea_ask_channel($state);
    }
    if ($state['channel'] === 'retail' && $state['product_query'] === '') {
        return sinko_dea_ask_product($state, $ctx['sinko']);
    }
    if ($state['direction'] !== '' && $state['channel'] === '') {
        return sinko_dea_ask_channel($state);
    }
    if (!$state['greeted']) {
        return sinko_dea_menu($state);
    }
    return sinko_dea_menu($state);
}

function sinko_dea_http_json($url) {
    if (!function_exists('curl_init')) {
        return array(0, '');
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => array('Accept: application/json', 'User-Agent: sinko-dea/1.0'),
    ));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return array($code, (string) $body);
}

function sinko_dea_http_post_json($url, $payload) {
    if (!function_exists('curl_init')) {
        return array('error' => 'crm_unavailable', 'error_description' => 'HTTP client unavailable');
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Accept: application/json'),
    ));
    $body = curl_exec($ch);
    curl_close($ch);
    $decoded = json_decode((string) $body, true);
    return is_array($decoded) ? $decoded : array('error' => 'crm_unavailable', 'error_description' => 'Empty CRM response');
}

function sinko_dea_fetch_products($origin) {
    $products = array();
    for ($page = 1; $page <= 3; $page++) {
        $url = rtrim($origin, '/') . '/wp-json/wc/store/v1/products?per_page=100&page=' . $page;
        list($code, $body) = sinko_dea_http_json($url);
        if ($code !== 200) {
            break;
        }
        $rows = json_decode($body, true);
        if (!is_array($rows) || !$rows) {
            break;
        }
        foreach ($rows as $row) {
            if (is_array($row)) {
                $products[] = sinko_dea_normalize_product($row, $origin);
            }
        }
        if (count($rows) < 100) {
            break;
        }
    }
    return $products;
}

function sinko_dea_approved_prices($path) {
    if (!is_file($path)) {
        return array();
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (!is_array($data) || empty($data['approved']) || empty($data['items']) || !is_array($data['items'])) {
        return array();
    }
    return $data['items'];
}
