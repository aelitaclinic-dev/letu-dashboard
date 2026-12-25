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
        'product_label' => '',
        'positions' => '',
        'name' => '',
        'surname' => '',
        'patronymic' => '',
        'crm_consent' => false,
        'remember_customer' => false,
        'lead_recorded' => false,
        'phone' => '',
        'email' => '',
        'city' => '',
        'business' => '',
        'category' => '',
        'awaiting' => '',
        'greeted' => false,
        'intent' => '',
        'list_page' => 0,
        'list_mode' => '',
        'session_id' => '',
        'purchase_guide' => '',
        'contacts_saved' => false,
        'contact_refused' => false,
        'marketing_consent' => false,
        'contact_offered' => false,
        'turns' => 0,
        'skus' => array(),
        'categories' => array(),
    );
}

function sinko_dea_profile_id() {
    if (defined('SINKO_DEA_PROFILE') && strtolower(trim((string) SINKO_DEA_PROFILE)) === 'maat') {
        return 'maat';
    }
    return 'sinko';
}

function sinko_dea_profile() {
    if (sinko_dea_profile_id() === 'maat') {
        $contact = 'https://maat-impera.ru/contacs/';
        if (defined('SINKO_DEA_CONTACT_URL')) {
            $custom = trim((string) SINKO_DEA_CONTACT_URL);
            if ($custom !== '') {
                $contact = $custom;
            }
        }
        return array(
            'id' => 'maat',
            'brand' => 'MAAT IMPERA',
            'greeting' => 'Здравствуйте! Я Дея, консультант MAAT IMPERA. Чем могу вам помочь?',
            'invite' => 'Дея · консультант MAAT IMPERA',
            'source' => 'maat-impera.ru',
            'origin' => 'https://maat-impera.ru',
            'contact_url' => $contact,
        );
    }
    return array(
        'id' => 'sinko',
        'brand' => 'SINKO STYLING',
        'greeting' => 'Здравствуйте! Я Дея, консультант SINKO STYLING. Чем могу вам помочь?',
        'invite' => 'Дея · консультант SINKO STYLING',
        'source' => 'sinkostyling.ru',
        'origin' => 'https://sinkostyling.ru',
        'contact_url' => '',
    );
}

function sinko_dea_greeting() {
    return sinko_dea_profile()['greeting'];
}

function sinko_dea_price_form_text() {
    return 'Если удобно, оставьте контакты в плашке ниже — передам запрос на оптовый прайс. Отчество не нужно.';
}

function sinko_dea_wholesale_terms() {
    return 'Оптовая закупка от 10 000 ₽. По центральной России доставка бесплатная. Для дальнего города, например Владивостока, стоимость доставки обсуждается отдельно.';
}

function sinko_dea_price_delivery() {
    return array(
        'form_gate' => 'sinko_dea_request_wholesale_price',
        'form_required_before_any_wholesale_price' => true,
        'in_chat_wholesale_prices' => false,
        'automatic_email' => false,
        'confirmation_email' => true,
        'download_link' => false,
        'crm_lead_for_manager' => true,
    );
}

function sinko_dea_source() {
    return sinko_dea_profile()['source'];
}

function sinko_dea_directions() {
    return array(
        'home' => 'Домашний уход',
        'salon' => 'Салонный уход',
        'keratin' => 'Кератиновое выпрямление',
        'bio' => 'Биозавивка',
        'chemical' => 'Химическое выпрямление',
        'color' => 'Окрашивание',
    );
}

function sinko_dea_mb_lower($value) {
    $value = (string) $value;
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }
    $value = strtolower($value);
    $upper = preg_split('//u', 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ', -1, PREG_SPLIT_NO_EMPTY);
    $lower = preg_split('//u', 'абвгдеёжзийклмнопрстуфхцчшщъыьэюя', -1, PREG_SPLIT_NO_EMPTY);
    if (is_array($upper) && is_array($lower) && count($upper) === count($lower)) {
        $value = strtr($value, array_combine($upper, $lower));
    }
    return $value;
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
        'shampoo' => array('шампунь', 'шампуня', 'шампунем', 'шампуни'),
        'spray' => array('спрей', 'спрея'),
        'neuro' => array('neuro', 'нейро'),
        'silk' => array('silk', 'силк'),
        'coconut' => array('coconut', 'кокос', 'кокоса', 'кокосом', 'кокосовым', 'кокосовое', 'кокосовая'),
        'serum' => array('serum', 'сыворотка', 'сыворотки', 'сыворотку', 'сывороткой'),
        'veil' => array('вуаль', 'вуали'),
        'deepclean' => array('очищение', 'очищения', 'очищению'),
        'dandruff' => array('перхоть', 'перхоти', 'перхотью'),
        'oxidant' => array('оксидант', 'оксиданта', 'оксиданты', 'оксидантов', 'окислитель', 'окислителя', 'окислители', 'developer'),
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
    $brands = isset($product['brands']) && is_array($product['brands']) ? implode(' ', $product['brands']) : '';
    $blob = $product['name'] . ' ' . $product['short'] . ' ' . $product['sku'] . ' ' . implode(' ', $product['categories']) . ' ' . $brands;
    return sinko_dea_canonical_tokens($blob);
}

function sinko_dea_generic_tokens() {
    return array('shampoo', 'spray', 'serum', 'veil');
}

function sinko_dea_is_general_request($text) {
    if (sinko_dea_has_named_product($text)) {
        return false;
    }
    $norm = sinko_dea_norm($text);
    foreach (array('уход', 'подобра', 'ассортимент', 'каталог', 'что есть', 'что посовет') as $needle) {
        if (strpos($norm, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function sinko_dea_color_focus($text) {
    $norm = sinko_dea_norm($text);
    if ($norm === '') {
        return '';
    }
    if (strpos($norm, 'пудр') !== false || strpos($norm, 'осветл') !== false) {
        return 'powder';
    }
    if (strpos($norm, 'оксид') !== false || strpos($norm, 'developer') !== false || strpos($norm, 'окислит') !== false) {
        return 'oxidant';
    }
    if (strpos($norm, 'полуперманент') !== false || strpos($norm, 'ultra vibrant') !== false || strpos($norm, 'прямого действия') !== false) {
        return 'semi';
    }
    if (strpos($norm, 'оттеноч') !== false || strpos($norm, 'тонер') !== false || strpos($norm, 'гребен') !== false || strpos($norm, 'карандаш') !== false) {
        return 'toner';
    }
    if (strpos($norm, 'перманент') !== false || strpos($norm, 'стойк') !== false || strpos($norm, '9 color') !== false || strpos($norm, 'color cream') !== false) {
        return 'permanent';
    }
    return '';
}

function sinko_dea_is_color_overview($text) {
    $norm = sinko_dea_norm($text);
    if ($norm === '') {
        return false;
    }
    $about_color = strpos($norm, 'краск') !== false || strpos($norm, 'окраш') !== false || strpos($norm, 'красител') !== false || strpos($norm, 'пудр') !== false;
    $about_oxidant = strpos($norm, 'оксид') !== false || strpos($norm, 'developer') !== false;
    if (!$about_color && !$about_oxidant) {
        return false;
    }
    if (preg_match('/\b(3|6|9|12)\s*%/u', (string) $text)) {
        return false;
    }
    if (sinko_dea_color_focus($text) !== '') {
        return false;
    }
    return true;
}

function sinko_dea_is_broad_catalog_query($text) {
    if (sinko_dea_is_color_overview($text)) {
        return true;
    }
    $norm = sinko_dea_norm($text);
    if ($norm === '') {
        return false;
    }
    if (preg_match('/\d{2,4}\s*мл|\d\s*%/u', (string) $text)) {
        return false;
    }
    $specific = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly', 'neuro', 'silk', 'coconut', 'veil');
    if (array_intersect(sinko_dea_canonical_tokens($text), $specific)) {
        return false;
    }
    $hit = false;
    foreach (array('шампун', 'маска', 'кондиционер', 'бальзам', 'сыворот', 'спрей', 'уход', 'ассортимент', 'каталог', 'что есть', 'информац') as $needle) {
        if (strpos($norm, $needle) !== false) {
            $hit = true;
            $norm = str_replace($needle, ' ', $norm);
        }
    }
    if (!$hit) {
        return false;
    }
    $norm = preg_replace('/\b(нужен|нужна|нужно|нужны|есть|для|волос|волосам|волосы|какой|какая|какие|дай|дайте|информацию|покажи|покажите|что|по|про|мне|мой|моя|мои|хочу|подбери|подберите|пожалуйста|домашний|салонный|весь|список|каталог)\b/u', ' ', $norm);
    $norm = trim(preg_replace('/[^\p{L}\s]+/u', ' ', (string) $norm));
    $norm = trim(preg_replace('/\s+/u', ' ', $norm));
    if (preg_match('/\p{L}{4,}/u', (string) $norm)) {
        return false;
    }
    return true;
}

function sinko_dea_consult_question() {
    return 'Подберу одно-два средства под задачу, без списка всего каталога. Что нужно волосам?';
}

function sinko_dea_color_line_brief($focus = '') {
    if ($focus === 'permanent') {
        return array(
            'Перманентные краски: стойкая система на 9 оттенков и крем-краска Color Cream. Оттенки выбирают по номерам.',
            'Подскажите, нужна стойкая система или Color Cream — расскажу подробнее.',
        );
    }
    if ($focus === 'semi') {
        return array(
            'Полуперманентная краска: около 14 оттенков прямого действия.',
            'Какой цвет интересует — расскажу точечно.',
        );
    }
    if ($focus === 'toner') {
        return array(
            'Оттеночные средства: красящий гребень и карандаш для волос в нескольких оттенках.',
            'Что ближе — гребень или карандаш?',
        );
    }
    if ($focus === 'powder') {
        return array(
            'Осветляющая пудра без пыли есть в ассортименте.',
            'Нужна розница или опт — и расскажу дальше по наличию.',
        );
    }
    if ($focus === 'oxidant') {
        return array(
            'Оксиданты: 3%, 6%, 9% и 12%.',
            'Напишите процент — скажу розничную цену и наличие.',
        );
    }
    return array(
        'По окрашиванию у нас есть: перманентные краски, полуперманентные, оттеночные красители и осветляющая пудра. Рядом оксиданты 3–12%.',
        'Подскажите, по какой линии рассказать подробнее?',
    );
}

function sinko_dea_maybe_attach_contact($reply, $kind = 'retail') {
    if (!is_array($reply) || empty($reply['state']) || !is_array($reply['state'])) {
        return $reply;
    }
    $state = $reply['state'];
    if (!empty($state['lead_recorded']) || !empty($state['contacts_saved']) || !empty($state['contact_refused']) || !empty($state['contact_offered'])) {
        return $reply;
    }
    $turns = isset($state['turns']) ? (int) $state['turns'] : 0;
    if ($turns < 2) {
        return $reply;
    }
    $offer = function_exists('sinko_dea_request_contact') ? sinko_dea_request_contact($state, $kind) : array('offer' => false);
    if (empty($offer['offer'])) {
        return $reply;
    }
    $state['contact_offered'] = true;
    $state['awaiting'] = $kind === 'wholesale' ? 'price_form' : 'contacts';
    $state['intent'] = $kind === 'wholesale' ? 'price' : 'contact';
    $state['channel'] = $kind === 'wholesale' ? 'wholesale' : 'retail';
    $reply['state'] = $state;
    $reply['messages'] = array_values(array_merge(isset($reply['messages']) ? $reply['messages'] : array(), array($offer['message'])));
    $reply['form'] = $offer['form'];
    $reply['formKind'] = $kind;
    $reply['formAction'] = $kind === 'wholesale' ? 'Получить оптовый прайс' : 'Получить подборку';
    $reply['suggestions'] = array_values(array_unique(array_merge(isset($reply['suggestions']) ? $reply['suggestions'] : array(), array($reply['formAction'], 'Пока без контактов'))));
    return $reply;
}

function sinko_dea_color_briefing($state, $focus = '') {
    $state['direction'] = 'color';
    $state['greeted'] = true;
    $state['awaiting'] = 'category';
    $focus = $focus !== '' ? $focus : '';
    $lines = sinko_dea_color_line_brief($focus);
    $suggestions = $focus === ''
        ? array('Перманентная', 'Полуперманентная', 'Оттеночная', 'Осветляющая пудра')
        : array();
    return sinko_dea_maybe_attach_contact(sinko_dea_reply($lines, $suggestions, array(), $state), 'retail');
}

function sinko_dea_apply_person(&$state, $text) {
    $text = (string) $text;
    if (!isset($state['surname'])) {
        $state['surname'] = '';
    }
    if (!isset($state['patronymic'])) {
        $state['patronymic'] = '';
    }
    if (preg_match('/фамили[яю]\s*[:\-]?\s*([^,]+?)(?=\s*,|$)/ui', $text, $match)) {
        $state['surname'] = trim($match[1]);
    }
    if (preg_match('/(?<![\p{L}])имя\s*[:\-]?\s*([^,]+?)(?=\s*,|$)/ui', $text, $match)) {
        $state['name'] = trim($match[1]);
    }
    if (preg_match('/отчество\s*[:\-]?\s*([\p{L}\-]+)/ui', $text, $match)) {
        $state['patronymic'] = $match[1];
    }
    if (preg_match('/меня зовут\s+([\p{L}\-]+)(?:\s+([\p{L}\-]+))?(?:\s+([\p{L}\-]+))?/ui', $text, $match)) {
        if (!empty($match[3])) {
            $state['surname'] = $match[1];
            $state['name'] = $match[2];
            $state['patronymic'] = $match[3];
        } elseif (!empty($match[2])) {
            $state['name'] = $match[1];
            $state['surname'] = $match[2];
        } else {
            $state['name'] = $match[1];
        }
    }
    $collecting = (isset($state['awaiting']) && ($state['awaiting'] === 'price_form' || $state['awaiting'] === 'contacts'))
        || (isset($state['intent']) && $state['intent'] === 'price')
        || (isset($state['channel']) && $state['channel'] === 'wholesale');
    if (!$collecting || preg_match('/(?:фамилия|имя|отчество|согласие)\s*:/ui', $text)) {
        return;
    }
    $candidate = trim(preg_replace('/(?:\+7|8|7)[\s\-(]*\d{3}[\s\-)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/u', ' ', $text));
    $candidate = trim(preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', ' ', $candidate));
    $candidate = trim(preg_replace('/\b(телефон|номер|почта|email|имя|фамилия|отчество|опт|оптом|прайс)\b\s*[:\-]?/ui', ' ', $candidate));
    $candidate = trim(preg_replace('/\s+/u', ' ', $candidate));
    $candidate = trim($candidate, " ,.-");
    if (!sinko_dea_looks_like_name($candidate)) {
        return;
    }
    $parts = preg_split('/\s+/u', $candidate);
    if (count($parts) === 3) {
        $state['surname'] = $parts[0];
        $state['name'] = $parts[1];
        $state['patronymic'] = $parts[2];
    } elseif (count($parts) === 2 && $state['name'] === '' && $state['surname'] === '') {
        $state['surname'] = $parts[0];
        $state['name'] = $parts[1];
    } elseif (count($parts) === 1 && $state['name'] === '') {
        $state['name'] = $parts[0];
    } elseif (count($parts) === 1 && $state['surname'] === '' && $state['name'] !== '') {
        $state['surname'] = $parts[0];
    }
}

function sinko_dea_lead_name($state) {
    return trim((isset($state['surname']) ? $state['surname'] : '') . ' ' . (isset($state['name']) ? $state['name'] : '') . ' ' . (isset($state['patronymic']) ? $state['patronymic'] : ''));
}

function sinko_dea_has_named_product($text) {
    $tokens = sinko_dea_canonical_tokens($text);
    $named = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly', 'neuro', 'silk', 'coconut', 'shampoo', 'spray', 'serum', 'veil');
    return (bool) array_intersect($tokens, $named);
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

function sinko_dea_category_direction($name) {
    $norm = sinko_dea_norm($name);
    if ($norm === '' || $norm === 'misc') {
        return '';
    }
    if (strpos($norm, 'кератин') !== false || strpos($norm, 'для мастеров') !== false) {
        return 'keratin';
    }
    if (strpos($norm, 'биозавив') !== false || strpos($norm, 'перманент') !== false) {
        return 'bio';
    }
    if (strpos($norm, 'splex') !== false || strpos($norm, 'сплекс') !== false || strpos($norm, 'химическ') !== false) {
        return 'chemical';
    }
    if (strpos($norm, 'окраш') !== false || strpos($norm, 'окислит') !== false) {
        return 'color';
    }
    if (strpos($norm, 'салон') !== false) {
        return 'salon';
    }
    if (
        strpos($norm, 'домашн') !== false
        || strpos($norm, 'шампун') !== false
        || strpos($norm, 'бальзам') !== false
        || strpos($norm, 'кондиционер') !== false
        || strpos($norm, 'маск') !== false
        || strpos($norm, 'уход') !== false
    ) {
        return 'home';
    }
    return '';
}

function sinko_dea_is_procedure($product) {
    $blob = sinko_dea_norm($product['name'] . ' ' . $product['short']);
    if (strpos($blob, 'окислител') !== false || strpos($blob, 'химическ') !== false) {
        return true;
    }
    if (strpos($blob, 'для завивки') !== false || strpos($blob, 'перманент') !== false) {
        return true;
    }
    if (strpos($blob, 'ботокс') !== false || strpos($blob, 'botox') !== false || strpos($blob, 'treatment') !== false) {
        return true;
    }
    if (strpos($blob, 'состав') !== false && (strpos($blob, 'кератин') !== false || strpos($blob, 'keratin') !== false)) {
        return true;
    }
    return false;
}

function sinko_dea_product_directions($product) {
    $blob = sinko_dea_norm(implode(' ', array_merge($product['categories'], array($product['name'], $product['short']))));
    $tokens = sinko_dea_product_tokens($product);
    $dirs = array();
    $home_shelf = false;
    foreach (sinko_dea_category_names($product) as $name) {
        $mapped = sinko_dea_category_direction($name);
        if ($mapped === 'home') {
            $home_shelf = true;
        } elseif ($mapped !== '') {
            $dirs[] = $mapped;
        }
    }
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
    if (strpos($blob, 'окислител') !== false || strpos($blob, 'окраш') !== false || strpos($blob, 'краск') !== false) {
        $dirs[] = 'color';
    }
    if ($home_shelf && !sinko_dea_is_procedure($product)) {
        $dirs[] = 'home';
    }
    if (sinko_dea_is_procedure($product)) {
        $dirs = array_values(array_diff($dirs, array('home')));
    }
    return array_values(array_unique($dirs));
}

function sinko_dea_array_value($value) {
    if (is_array($value)) {
        return $value;
    }
    if (is_object($value)) {
        $converted = json_decode(json_encode($value), true);
        return is_array($converted) ? $converted : array();
    }
    return array();
}

function sinko_dea_normalize_product($raw, $store) {
    $raw = sinko_dea_array_value($raw);
    $prices = sinko_dea_array_value(isset($raw['prices']) ? $raw['prices'] : array());
    $minor = isset($prices['currency_minor_unit']) ? (int) $prices['currency_minor_unit'] : 0;
    $amount = isset($prices['price']) ? (float) $prices['price'] : 0;
    if ($minor > 0) {
        $amount = $amount / pow(10, $minor);
    }
    $short = trim(html_entity_decode(strip_tags(isset($raw['short_description']) ? $raw['short_description'] : ''), ENT_QUOTES, 'UTF-8'));
    $categories = array();
    $category_urls = array();
    $raw_categories = sinko_dea_array_value(isset($raw['categories']) ? $raw['categories'] : array());
    if ($raw_categories) {
        foreach ($raw_categories as $category) {
            $category = sinko_dea_array_value($category);
            if (empty($category['name'])) {
                continue;
            }
            $name = html_entity_decode($category['name'], ENT_QUOTES, 'UTF-8');
            $categories[] = $name;
            $slug = isset($category['slug']) ? (string) $category['slug'] : '';
            $host = parse_url($store, PHP_URL_HOST);
            if ($slug !== '' && ($host === 'sinkostyling.ru' || $host === 'maat-impera.ru')) {
                $category_urls[$name] = 'https://' . $host . '/product-category/' . rawurlencode($slug) . '/';
            }
        }
    }
    $brands = array();
    $raw_attributes = sinko_dea_array_value(isset($raw['attributes']) ? $raw['attributes'] : array());
    if ($raw_attributes) {
        foreach ($raw_attributes as $attribute) {
            $attribute = sinko_dea_array_value($attribute);
            if (!$attribute) {
                continue;
            }
            $taxonomy = isset($attribute['taxonomy']) ? (string) $attribute['taxonomy'] : '';
            $attr_name = isset($attribute['name']) ? (string) $attribute['name'] : '';
            if ($taxonomy !== 'pa_brand' && $attr_name !== 'Бренд') {
                continue;
            }
            $terms = sinko_dea_array_value(isset($attribute['terms']) ? $attribute['terms'] : array());
            if (!$terms) {
                continue;
            }
            foreach ($terms as $term) {
                $term = sinko_dea_array_value($term);
                if (!empty($term['name'])) {
                    $brands[] = html_entity_decode((string) $term['name'], ENT_QUOTES, 'UTF-8');
                }
            }
        }
    }
    $stock = sinko_dea_array_value(isset($raw['stock_availability']) ? $raw['stock_availability'] : array());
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
        'brands' => $brands,
        'category_urls' => $category_urls,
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

function sinko_dea_price_sku($sku) {
    $sku = strtoupper(preg_replace('/\s+/', '', (string) $sku));
    $aliases = array(
        'MOR-500' => 'C151611',
        'ARG-500' => 'C151609',
        'TT-100' => 'SKTS100',
        'FM-FREE-500' => 'SKUK502',
        'FMFREE' => 'SKUK502',
        'FM-FREE' => 'SKUK502',
        'FM-4' => 'SKUK5022',
        'FM4' => 'SKUK5022',
        'CURLY-S12' => 'C102258',
    );
    return isset($aliases[$sku]) ? $aliases[$sku] : $sku;
}

function sinko_dea_phone($text) {
    if (!preg_match('/(?:\+7|8|7)[\s\-(]*(\d{3})[\s\-)]*(\d{3})[\s\-]*(\d{2})[\s\-]*(\d{2})/u', (string) $text, $match)
        && !preg_match('/(?<!\d)(9\d{2})[\s\-)]*(\d{3})[\s\-]*(\d{2})[\s\-]*(\d{2})(?!\d)/u', (string) $text, $match)) {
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

function sinko_dea_wants_price_list($text) {
    $norm = sinko_dea_norm($text);
    return strpos($norm, 'прайс') !== false;
}

function sinko_dea_detect_channel($text) {
    $norm = ' ' . sinko_dea_norm($text) . ' ';
    if (sinko_dea_wants_price_list($text) || strpos($norm, 'для магазина') !== false || strpos($norm, 'дистриб') !== false) {
        return 'wholesale';
    }
    if (strpos($norm, ' опт ') !== false || strpos($norm, ' оптом ') !== false || strpos($norm, ' оптов') !== false) {
        return 'wholesale';
    }
    if (
        strpos($norm, 'розниц') !== false
        || strpos($norm, 'для себя') !== false
        || strpos($norm, 'на пробу') !== false
        || strpos($norm, 'один шампунь') !== false
        || strpos($norm, 'хочу шампунь') !== false
        || strpos($norm, 'есть ') !== false
        || strpos($norm, 'сколько стоит') !== false
        || strpos($norm, 'в наличии') !== false
    ) {
        return 'retail';
    }
    return '';
}

function sinko_dea_email($text) {
    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', (string) $text, $match)) {
        return $match[0];
    }
    return '';
}

function sinko_dea_business_format($text) {
    $norm = sinko_dea_norm($text);
    if (strpos($norm, 'дистриб') !== false) {
        return 'дистрибуция';
    }
    if (strpos($norm, 'магазин') !== false) {
        return 'магазин';
    }
    if (strpos($norm, 'салон') !== false) {
        return 'салон';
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
    if (preg_match('/fm\s*-?\s*4\s*%/ui', (string) $text)) {
        return 'SKUK5022';
    }
    if (preg_match('/fm\s*-?\s*free/ui', (string) $text)) {
        return 'SKUK502';
    }
    $skus = sinko_dea_skus($text);
    if ($skus) {
        return $skus[0];
    }
    $tokens = sinko_dea_canonical_tokens($text);
    $lines = array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly', 'shampoo', 'spray', 'oxidant');
    if (!array_intersect($tokens, $lines)) {
        return '';
    }
    $query = sinko_dea_positions_text($text);
    return $query === '' ? sinko_dea_norm($text) : $query;
}

function sinko_dea_search($query, $sinko, $maat) {
    $query = preg_replace('/оксидант\p{L}*/ui', 'окислитель', (string) $query);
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
                if ($sku === $wanted || sinko_dea_price_sku($sku) === sinko_dea_price_sku($wanted)) {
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
    if (sinko_dea_profile_id() === 'maat') {
        $distinctive = array_values(array_diff($tokens, sinko_dea_generic_tokens()));
        $raw = array();
        foreach (explode(' ', sinko_dea_norm($query)) as $word) {
            $length = function_exists('mb_strlen') ? mb_strlen($word, 'UTF-8') : strlen($word);
            if ($length < 5 || in_array($word, array('волос', 'нужен', 'нужна', 'нужно', 'есть', 'объем', 'объём'), true)) {
                continue;
            }
            // Разговорные слова вроде «какие» и «подскажите» не должны отбрасывать товары каталога.
            if (sinko_dea_canon_word($word) === '') {
                continue;
            }
            $raw[] = function_exists('mb_substr') ? mb_substr($word, 0, 5, 'UTF-8') : substr($word, 0, 5);
        }
        $keep = function ($products) use ($distinctive, $raw) {
            $hits = array();
            foreach ($products as $product) {
                $product_tokens = sinko_dea_product_tokens($product);
                if ($distinctive && !array_intersect($distinctive, $product_tokens)) {
                    continue;
                }
                $name = sinko_dea_norm($product['name'] . ' ' . implode(' ', isset($product['brands']) ? $product['brands'] : array()));
                $missing = false;
                foreach ($raw as $stem) {
                    if (strpos($name, $stem) === false) {
                        $missing = true;
                        break;
                    }
                }
                if ($missing) {
                    continue;
                }
                $hits[] = $product;
            }
            return $hits;
        };
        if ($distinctive || $raw) {
            $sinko_hits = $keep($sinko_hits);
            $maat_hits = $keep($maat_hits);
        }
    }
    return array(
        'sinko' => sinko_dea_prefer_canonical_cards($sinko_hits),
        'maat' => sinko_dea_prefer_canonical_cards($maat_hits),
    );
}

function sinko_dea_prefer_canonical_cards($products) {
    $present = array();
    foreach ($products as $product) {
        if (!is_array($product) || empty($product['sku'])) {
            continue;
        }
        $own = strtoupper((string) $product['sku']);
        if ($own === sinko_dea_price_sku($own)) {
            $present[$own] = true;
        }
    }
    $kept = array();
    foreach ($products as $product) {
        if (!is_array($product)) {
            continue;
        }
        $own = strtoupper(isset($product['sku']) ? (string) $product['sku'] : '');
        $canon = sinko_dea_price_sku($own);
        if ($canon !== '' && $own !== $canon && !empty($present[$canon])) {
            continue;
        }
        $kept[] = $product;
    }
    return $kept;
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

function sinko_dea_availability_note($stock) {
    if (empty($stock['confirmed'])) {
        return 'Наличие не указано';
    }
    if ((int) $stock['qty'] === 0) {
        return 'Нет в наличии';
    }
    return 'В наличии: ' . (int) $stock['qty'] . ' шт.';
}

function sinko_dea_stock_cards_for($storefront_hits, $maat_hits) {
    $cards = array();
    foreach ($maat_hits as $card) {
        foreach ($storefront_hits as $storefront) {
            $same_sku = sinko_dea_price_sku($storefront['sku']) !== ''
                && sinko_dea_price_sku($storefront['sku']) === sinko_dea_price_sku($card['sku']);
            if ($same_sku || sinko_dea_pair_quality($storefront, $card) === 'name_and_volume') {
                $cards[] = $card;
                break;
            }
        }
    }
    return $cards;
}

function sinko_dea_present_retail($sinko_hits, $maat_hits, $append_unmatched = true) {
    $products = array();
    $used = array();
    foreach ($sinko_hits as $storefront) {
        $best = null;
        $best_index = null;
        foreach ($maat_hits as $index => $card) {
            $same_sku = sinko_dea_price_sku($storefront['sku']) !== ''
                && sinko_dea_price_sku($storefront['sku']) === sinko_dea_price_sku($card['sku']);
            if ($same_sku) {
                $best = $card;
                $best_index = $index;
                break;
            }
            if ($best === null && sinko_dea_pair_quality($storefront, $card) === 'name_and_volume') {
                $best = $card;
                $best_index = $index;
            }
        }
        if ($best_index !== null) {
            $used[$best_index] = true;
        }
        $stock = $best ? sinko_dea_stock($best) : array('confirmed' => false, 'qty' => null, 'label' => '');
        $products[] = array(
            'name' => $storefront['name'],
            'volume' => $storefront['volume_ml'] ? $storefront['volume_ml'] . ' мл' : '',
            'price' => sinko_dea_format_rub($storefront['price_rub']),
            'url' => sinko_dea_safe_url($storefront['permalink']),
            'note' => sinko_dea_availability_note($stock),
            'store' => 'sinkostyling.ru',
        );
    }
    if (!$append_unmatched) {
        return $products;
    }
    foreach ($maat_hits as $index => $card) {
        if (!empty($used[$index])) {
            continue;
        }
        $related = false;
        foreach ($sinko_hits as $storefront) {
            if (sinko_dea_pair_quality($storefront, $card) !== 'none') {
                $related = true;
                break;
            }
        }
        if (!$related) {
            continue;
        }
        $products[] = array(
            'name' => $card['name'],
            'volume' => $card['volume_ml'] ? $card['volume_ml'] . ' мл' : '',
            'price' => '',
            'url' => sinko_dea_safe_url($card['permalink']),
            'note' => sinko_dea_availability_note(sinko_dea_stock($card)),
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

    private function append_request($id, $lead) {
        if ((int) $id <= 0) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'invalid_existing_id', 'via' => 'bitrix');
        }
        // Do not change the existing customer's name or phone based on an unverified claim.
        $note = $this->call('crm.timeline.comment.add', array('fields' => array(
            'ENTITY_ID' => (int) $id,
            'ENTITY_TYPE' => 'lead',
            'COMMENT' => 'Повторное обращение: ' . $lead['source'] . '\nТип: ' . $lead['kind'] . '\nЗапрос: ' . $lead['positions'],
        )));
        if (!is_array($note) || isset($note['error']) || empty($note['result'])) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'note_failed', 'via' => 'bitrix');
        }
        return array('recorded' => true, 'duplicate' => true, 'reason' => 'recorded_existing', 'via' => 'bitrix');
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
            $first = reset($list['result']);
            return $this->append_request(isset($first['ID']) ? $first['ID'] : 0, $lead);
        }
        $phone = '+' . $lead['phone'];
        $duplicate = $this->call('crm.duplicate.findbycomm', array(
            'entity_type' => 'LEAD',
            'type' => 'PHONE',
            'values' => array($phone, $lead['phone']),
        ));
        if (!is_array($duplicate) || isset($duplicate['error'])) {
            return array('recorded' => false, 'duplicate' => false, 'reason' => 'duplicate_check_failed', 'via' => 'bitrix');
        }
        $found = isset($duplicate['result']['LEAD']) ? $duplicate['result']['LEAD'] : array();
        if (is_array($found) && $found) {
            return $this->append_request(reset($found), $lead);
        }
        $fields = array(
            'TITLE' => (!empty($lead['kind']) && $lead['kind'] === 'оптовый прайс' ? 'Оптовый запрос с ' : 'Заявка с ') . sinko_dea_source(),
            'NAME' => isset($lead['first_name']) ? $lead['first_name'] : $lead['name'],
            'LAST_NAME' => isset($lead['last_name']) ? $lead['last_name'] : '',
            'SECOND_NAME' => isset($lead['patronymic']) ? $lead['patronymic'] : '',
            'PHONE' => array(array('VALUE' => $phone, 'VALUE_TYPE' => 'WORK')),
            'SOURCE_DESCRIPTION' => sinko_dea_source(),
            'COMMENTS' => "Тип: " . (isset($lead['kind']) ? $lead['kind'] : 'заявка') . "\nПозиции: " . $lead['positions'] . "\nПочта: " . $lead['email'] . "\nГород: " . $lead['city'] . "\nФормат: " . $lead['business'] . "\nИсточник: " . sinko_dea_source(),
            'OPENED' => 'Y',
        );
        if ($lead['email'] !== '') {
            $fields['EMAIL'] = array(array('VALUE' => $lead['email'], 'VALUE_TYPE' => 'WORK'));
        }
        $add = $this->call('crm.lead.add', array(
            'fields' => $fields,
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

function sinko_dea_canonical_product_names($text) {
    $text = preg_replace('/(?<![\\p{L}\\p{N}])(?:FM|ФМ)[\\s-]*3(?![\\p{L}\\p{N}])/ui', 'FM FREE', (string) $text);
    return preg_replace('/эф\\s+эм\\s+три/ui', 'эф эм фри', $text);
}

function sinko_dea_reply($messages, $suggestions, $products, $state, $form = array()) {
    $messages = array_map('sinko_dea_canonical_product_names', $messages);
    $suggestions = array_map('sinko_dea_canonical_product_names', $suggestions);
    foreach ($products as &$product) {
        foreach (array('name', 'note') as $field) {
            if (isset($product[$field])) {
                $product[$field] = sinko_dea_canonical_product_names($product[$field]);
            }
        }
    }
    unset($product);
    if (empty($state['greeted'])) {
        $state['greeted'] = true;
    }
    $form = array_values($form);
    $kind = '';
    if ($form) {
        $wholesale = in_array('surname', $form, true)
            || (isset($state['intent']) && $state['intent'] === 'price')
            || (isset($state['channel']) && $state['channel'] === 'wholesale');
        $kind = $wholesale ? 'wholesale' : 'retail';
    }
    $defaults = array();
    foreach (array('name', 'surname', 'phone', 'email') as $field) {
        if (!empty($state[$field])) {
            $defaults[$field] = (string) $state[$field];
        }
    }
    return array(
        'state' => $state,
        'messages' => $messages,
        'suggestions' => $suggestions,
        'products' => sinko_dea_public_products($products),
        'form' => $form,
        'formKind' => $kind,
        'formAction' => $kind === 'wholesale' ? 'Получить оптовый прайс' : ($kind === 'retail' ? 'Получить подборку' : ''),
        'formDefaults' => $defaults,
        'source' => 'scenario',
    );
}

function sinko_dea_diagnostics($source, $model_called, $model_status) {
    return array(
        'model_called' => (bool) $model_called,
        'model_status' => $model_status === null ? null : (int) $model_status,
        'source' => (string) $source,
    );
}

function sinko_dea_trace($diagnostics) {
    if (PHP_SAPI === 'cli' || !function_exists('error_log') || !is_array($diagnostics)) {
        return;
    }
    $status = isset($diagnostics['model_status']) && $diagnostics['model_status'] !== null
        ? (string) (int) $diagnostics['model_status']
        : '-';
    error_log(
        'sinko-dea source=' . (isset($diagnostics['source']) ? $diagnostics['source'] : '-')
        . ' model_called=' . (!empty($diagnostics['model_called']) ? '1' : '0')
        . ' model_status=' . $status
    );
}

function sinko_dea_unavailable($state, $failure, $model_called = false, $model_status = null) {
    $state['greeted'] = true;
    $reply = sinko_dea_reply(
        array('Сейчас не могу ответить. Напишите ещё раз чуть позже или оставьте заявку на сайте.'),
        array(),
        array(),
        $state
    );
    $reply['source'] = 'unavailable';
    $reply['failure'] = $failure;
    $reply['hold'] = true;
    $reply['contact_url'] = sinko_dea_profile()['contact_url'];
    $reply['diagnostics'] = sinko_dea_diagnostics('unavailable', $model_called, $model_status);
    return $reply;
}

function sinko_dea_prefer_volume($cards, $label) {
    if (!preg_match('/(\d{2,4})\s*мл/ui', (string) $label, $match)) {
        return $cards;
    }
    $wanted = $match[1] . ' мл';
    $first = array();
    $rest = array();
    foreach ($cards as $card) {
        $haystack = (isset($card['name']) ? $card['name'] : '') . ' ' . (isset($card['volume']) ? $card['volume'] : '');
        if (strpos($haystack, $wanted) !== false) {
            $first[] = $card;
        } else {
            $rest[] = $card;
        }
    }
    return array_merge($first, $rest);
}

function sinko_dea_page_slice($items, $state) {
    $page = isset($state['list_page']) ? (int) $state['list_page'] : 0;
    if ($page < 0) {
        $page = 0;
    }
    $offset = $page * 3;
    return array(array_slice($items, $offset, 3), count($items) > $offset + 3);
}

function sinko_dea_menu($state) {
    $state['awaiting'] = 'direction';
    $state['list_mode'] = '';
    $state['list_page'] = 0;
    $text = empty($state['greeted'])
        ? sinko_dea_greeting()
        : 'Чем могу вам помочь? Можно сразу назвать средство или задачу.';
    return sinko_dea_reply(array($text), array(), array(), $state);
}

function sinko_dea_ask_channel($state) {
    $state['awaiting'] = 'channel';
    if ($state['product_query'] !== '' && $state['direction'] === '') {
        return sinko_dea_reply(
            array('Вижу товар: ' . $state['product_query'] . '. Вам розница или опт?'),
            array('Розница', 'Опт'),
            array(),
            $state
        );
    }
    return sinko_dea_reply(
        array('Вы выбираете для себя или интересуют оптовые условия?'),
        array('Розница', 'Опт'),
        array(),
        $state
    );
}

function sinko_dea_category_names($product) {
    $names = array();
    if (empty($product['categories']) || !is_array($product['categories'])) {
        return $names;
    }
    foreach ($product['categories'] as $category) {
        if (is_string($category) && $category !== '') {
            $names[] = $category;
        }
    }
    return $names;
}

function sinko_dea_direction_categories($catalog, $direction) {
    $found = array();
    $fallback = array();
    foreach ($catalog as $product) {
        if (!is_array($product)) {
            continue;
        }
        $directions = isset($product['directions']) && is_array($product['directions']) ? $product['directions'] : array();
        if ($direction !== '' && !in_array($direction, $directions, true)) {
            continue;
        }
        $urls = isset($product['category_urls']) && is_array($product['category_urls']) ? $product['category_urls'] : array();
        $specific = array();
        $generic = array();
        foreach (sinko_dea_category_names($product) as $name) {
            if (sinko_dea_norm($name) === 'misc') {
                continue;
            }
            $item = array(
                'name' => $name,
                'url' => isset($urls[$name]) ? $urls[$name] : '',
            );
            $mapped = sinko_dea_category_direction($name);
            if ($mapped === $direction) {
                $specific[$name] = $item;
            } elseif ($mapped === '' || $mapped === 'home') {
                $generic[$name] = $item;
            }
        }
        if ($specific) {
            $found = array_merge($found, $specific);
            continue;
        }
        if ($direction !== 'home' && !in_array('home', $directions, true)) {
            $fallback = array_merge($fallback, $generic);
        }
    }
    return array_values(array_merge($found, $fallback));
}

function sinko_dea_match_category($text, $catalog, $direction) {
    $norm = sinko_dea_norm($text);
    if ($norm === '') {
        return '';
    }
    foreach (sinko_dea_direction_categories($catalog, $direction) as $category) {
        if (sinko_dea_norm($category['name']) === $norm) {
            return $category['name'];
        }
    }
    return '';
}

function sinko_dea_ask_category($state, $catalog) {
    $state['awaiting'] = 'category';
    $state['greeted'] = true;
    if ($state['direction'] === 'color' || sinko_dea_is_color_overview(isset($state['direction']) ? $state['direction'] : '')) {
        return sinko_dea_color_briefing($state);
    }
    $label = isset(sinko_dea_directions()[$state['direction']]) ? sinko_dea_directions()[$state['direction']] : 'этом направлении';
    return sinko_dea_reply(
        array('По направлению «' . $label . '» подберу одно-два средства. Напишите задачу или название, весь список выводить не буду.'),
        array(),
        array(),
        $state
    );
}

function sinko_dea_category_member($product, $category) {
    if (!in_array($category, sinko_dea_category_names($product), true)) {
        return false;
    }
    $name = sinko_dea_norm($product['name']);
    $shelf = sinko_dea_norm($category);
    if (strpos($shelf, 'шампун') !== false && !preg_match('/шампун(?:ь|я|ю|ем|и|ей)(?!\p{L})/u', $name)) {
        return false;
    }
    return true;
}

function sinko_dea_show_category($state, $ctx) {
    $state['awaiting'] = 'category_products';
    $state['list_mode'] = 'category';
    $name = $state['category'] !== '' ? $state['category'] : 'эта категория';
    if (sinko_dea_is_color_overview($name)) {
        return sinko_dea_color_briefing($state);
    }
    return sinko_dea_reply(
        array('В «' . $name . '» весь список не вывожу. Напишите задачу волос или точное название, и я покажу подходящую карточку.'),
        array(),
        array(),
        $state
    );
}

function sinko_dea_get_retail_product($state, $ctx) {
    return sinko_dea_retail($state, $ctx);
}

function sinko_dea_get_question_answer($text) {
    $norm = sinko_dea_norm($text);
    $asks = strpos($norm, 'как польз') !== false
        || strpos($norm, 'как нанос') !== false
        || strpos($norm, 'технолог') !== false
        || strpos($norm, 'совместим') !== false
        || strpos($norm, 'чем отличается') !== false
        || strpos($norm, 'как применять') !== false;
    if (!$asks) {
        return '';
    }
    return sinko_dea_missing_knowledge_text();
}

function sinko_dea_retail($state, $ctx, $direct = false) {
    $label = $state['product_label'] !== '' ? $state['product_label'] : $state['product_query'];
    if (!$direct) {
        $color_focus = sinko_dea_color_focus($label);
        if ($color_focus !== '') {
            return sinko_dea_color_briefing($state, $color_focus);
        }
        if (sinko_dea_is_color_overview($label)) {
            return sinko_dea_color_briefing($state);
        }
    }
    if (!$direct && sinko_dea_is_broad_catalog_query($label)) {
        $state['awaiting'] = 'retail_done';
        return sinko_dea_reply(array(sinko_dea_consult_question()), array(), array(), $state);
    }
    $found = sinko_dea_search($state['product_query'], $ctx['sinko'], $ctx['maat']);
    $cards = sinko_dea_present_retail($found['sinko'], sinko_dea_stock_cards_for($found['sinko'], $found['maat']), false);
    $state['awaiting'] = 'retail_done';
    $state['list_mode'] = 'search';
    if (!$cards) {
        return sinko_dea_reply(
            array('Не нашла «' . $label . '» в актуальном каталоге. Напишите название иначе или артикул, либо я передам вопрос менеджеру.'),
            array(),
            array(),
            $state
        );
    }
    $cards = sinko_dea_prefer_volume($cards, $label);
    if ($direct) {
        $asked = sinko_dea_norm($label);
        if (strpos($asked, 'шампун') !== false && strpos($asked, 'набор') === false) {
            $shampoos = array();
            foreach ($cards as $card) {
                $name = sinko_dea_norm(isset($card['name']) ? $card['name'] : '');
                if (strpos($name, 'набор') === false && strpos($name, 'шампун') !== false) {
                    $shampoos[] = $card;
                }
            }
            $cards = $shampoos;
        }
    }
    if (preg_match('/\b(3|6|9|12)\s*%/u', $label, $percent_match)) {
        $wanted = $percent_match[1] . '%';
        $narrow = array();
        foreach ($cards as $card) {
            if (strpos($card['name'], $wanted) !== false) {
                $narrow[] = $card;
            }
        }
        if ($narrow) {
            $cards = $narrow;
        }
    }
    list($slice, $more) = sinko_dea_page_slice($cards, $state);
    $note = 'Нашла такие позиции:';
    $tokens = sinko_dea_canonical_tokens($label);
    if (in_array('shampoo', $tokens, true) && !array_intersect($tokens, array('moringa', 'argan', 'teatree', 'keratin', 'fmfree', 'curly'))) {
        $note = 'В каталоге нет отдельной пометки под эту задачу волос. Показываю шампуни из каталога, без догадок о свойствах.';
    }
    if ($state['list_page'] > 0) {
        $note = 'Ещё подходящие позиции:';
    }
    return sinko_dea_reply(
        array($note),
        $more ? array('Показать ещё') : array(),
        $slice,
        $state
    );
}

function sinko_dea_contact_kind($state) {
    if ((isset($state['intent']) && $state['intent'] === 'price') || (isset($state['channel']) && $state['channel'] === 'wholesale') || (isset($state['awaiting']) && $state['awaiting'] === 'price_form')) {
        return 'wholesale';
    }
    return 'retail';
}

function sinko_dea_price_form_fields($state) {
    if (!empty($state['lead_recorded']) || !empty($state['contacts_saved'])) {
        return array();
    }
    $kind = sinko_dea_contact_kind($state);
    $fields = array();
    if ($kind === 'wholesale') {
        if (empty($state['surname'])) {
            $fields[] = 'surname';
        }
        if ($state['name'] === '') {
            $fields[] = 'name';
        }
        if ($state['phone'] === '') {
            $fields[] = 'phone';
        }
        if ($state['email'] === '') {
            $fields[] = 'email';
        }
    } else {
        if ($state['name'] === '') {
            $fields[] = 'name';
        }
        if ($state['phone'] === '' && $state['email'] === '') {
            $fields[] = 'phone';
            $fields[] = 'email';
        }
    }
    if (empty($state['crm_consent'])) {
        $fields[] = 'consent';
    }
    return $fields;
}

function sinko_dea_retail_form_fields($state) {
    $saved_intent = isset($state['intent']) ? $state['intent'] : '';
    $saved_channel = isset($state['channel']) ? $state['channel'] : '';
    $state['intent'] = 'contact';
    $state['channel'] = 'retail';
    $fields = sinko_dea_price_form_fields($state);
    return $fields;
}

function sinko_dea_form_fields_for($state) {
    if (!empty($state['lead_recorded']) || !empty($state['contacts_saved'])) {
        return array();
    }
    if (sinko_dea_contact_kind($state) === 'retail' && (isset($state['awaiting']) && $state['awaiting'] === 'contacts') && (empty($state['channel']) || $state['channel'] !== 'wholesale') && (empty($state['intent']) || $state['intent'] !== 'price')) {
        $fields = array();
        if ($state['name'] === '') {
            $fields[] = 'name';
        }
        $fields[] = 'phone';
        $fields[] = 'email';
        if (empty($state['crm_consent'])) {
            $fields[] = 'consent';
        }
        if ($state['name'] !== '' && ($state['phone'] !== '' || $state['email'] !== '') && !empty($state['crm_consent'])) {
            return array();
        }
        return $fields;
    }
    return sinko_dea_price_form_fields($state);
}

function sinko_dea_request_wholesale_price($state, $ctx) {
    if ($state['awaiting'] !== 'price_form' && $state['awaiting'] !== 'contacts') {
        $state['lead_recorded'] = false;
        $state['crm_consent'] = false;
        $state['remember_customer'] = false;
    }
    $state['channel'] = 'wholesale';
    $state['intent'] = 'price';
    $fields = sinko_dea_price_form_fields($state);
    if ($fields) {
        $state['awaiting'] = 'price_form';
        return sinko_dea_reply(array(sinko_dea_price_form_text()), array(), array(), $state, $fields);
    }
    return sinko_dea_submit_lead($state, $ctx, true);
}

function sinko_dea_confirmation_subject() {
    return 'Мы получили ваш запрос на оптовый прайс SINKO STYLING';
}

function sinko_dea_confirmation_body($first_name) {
    $first_name = trim((string) $first_name);
    $hello = $first_name === '' ? 'Здравствуйте!' : ('Здравствуйте, ' . $first_name . '!');
    return $hello . "\n\n"
        . "Спасибо за интерес к SINKO STYLING. Мы получили вашу заявку на оптовый прайс. Менеджер отправит прайс и условия сотрудничества на этот email.\n\n"
        . "Команда SINKO STYLING";
}

function sinko_dea_confirm_mail_read() {
    if (defined('ABSPATH') && function_exists('get_option')) {
        $stored = get_option('sinko_dea_confirm_mail_v1', array());
        return is_array($stored) ? $stored : array();
    }
    if (!isset($GLOBALS['sinko_dea_confirm_mail_store']) || !is_array($GLOBALS['sinko_dea_confirm_mail_store'])) {
        $GLOBALS['sinko_dea_confirm_mail_store'] = array();
    }
    return $GLOBALS['sinko_dea_confirm_mail_store'];
}

function sinko_dea_confirm_mail_write($store) {
    $store = is_array($store) ? $store : array();
    if (defined('ABSPATH') && function_exists('update_option')) {
        if (get_option('sinko_dea_confirm_mail_v1', null) === null && function_exists('add_option')) {
            add_option('sinko_dea_confirm_mail_v1', $store, '', false);
        } else {
            update_option('sinko_dea_confirm_mail_v1', $store, false);
        }
        return;
    }
    $GLOBALS['sinko_dea_confirm_mail_store'] = $store;
}

function sinko_dea_confirm_mail_id($lead, $lead_id) {
    $lead_id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $lead_id);
    if ($lead_id !== '') {
        return $lead_id;
    }
    $key = isset($lead['key']) ? (string) $lead['key'] : '';
    return $key === '' ? '' : ('key_' . hash('sha256', $key));
}

function sinko_dea_confirm_mail_log_failure($lead_id, $reason) {
    $lead_id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $lead_id);
    $reason = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $reason));
    if ($reason === '') {
        $reason = 'send_failed';
    }
    if (function_exists('error_log')) {
        error_log('sinko-dea confirmation mail failed id=' . $lead_id . ' reason=' . $reason);
    }
    if (function_exists('sinko_dea_log_function_call')) {
        sinko_dea_log_function_call('confirmation_mail', array('id' => $lead_id), array('sent' => false, 'reason' => $reason), false);
    }
}

function sinko_dea_send_request_confirmation($lead, $lead_id) {
    $lead = is_array($lead) ? $lead : array();
    $mail_id = sinko_dea_confirm_mail_id($lead, $lead_id);
    $email = isset($lead['email']) ? trim((string) $lead['email']) : '';
    if ($mail_id === '' || $email === '' || strpos($email, '@') === false) {
        sinko_dea_confirm_mail_log_failure($mail_id, 'missing_recipient');
        return false;
    }
    $store = sinko_dea_confirm_mail_read();
    if (!empty($store[$mail_id])) {
        return true;
    }
    if (!function_exists('wp_mail')) {
        sinko_dea_confirm_mail_log_failure($mail_id, 'mail_unavailable');
        return false;
    }
    $first_name = isset($lead['first_name']) ? (string) $lead['first_name'] : '';
    $sent = wp_mail(
        $email,
        sinko_dea_confirmation_subject(),
        sinko_dea_confirmation_body($first_name),
        array('Content-Type: text/plain; charset=UTF-8')
    );
    if (!$sent) {
        sinko_dea_confirm_mail_log_failure($mail_id, 'wp_mail');
        return false;
    }
    $store[$mail_id] = gmdate('c');
    sinko_dea_confirm_mail_write($store);
    if (function_exists('sinko_dea_log_function_call')) {
        sinko_dea_log_function_call('confirmation_mail', array('id' => $mail_id), array('sent' => true));
    }
    return true;
}

function sinko_dea_submit_lead($state, $ctx, $price_request) {
    $positions = $state['positions'] !== '' ? $state['positions'] : $state['product_label'];
    if (!empty($state['lead_recorded'])) {
        $state['awaiting'] = 'wholesale_done';
        $again = array('Заявка с этим телефоном уже записана. Вторую не создаю.');
        if ($price_request) {
            $again[] = 'Прайс клиенту не отправляла.';
        }
        return sinko_dea_reply($again, array(), array(), $state);
    }
    $missing = sinko_dea_contact_kind($state) === 'wholesale' ? sinko_dea_price_form_fields($state) : sinko_dea_form_fields_for($state);
    if ($missing && sinko_dea_contact_kind($state) === 'wholesale') {
        return sinko_dea_reply(array('Заполните недостающие данные и подтвердите согласие.'), array(), array(), $state, $missing);
    }
    if (sinko_dea_contact_kind($state) !== 'wholesale') {
        $retail_ok = $state['name'] !== '' && ($state['phone'] !== '' || $state['email'] !== '') && !empty($state['crm_consent']);
        if (!$retail_ok) {
            return sinko_dea_reply(array('Заполните недостающие данные и подтвердите согласие.'), array(), array(), $state, sinko_dea_form_fields_for($state));
        }
    } elseif (sinko_dea_price_form_fields($state)) {
        return sinko_dea_reply(array('Заполните недостающие данные и подтвердите согласие.'), array(), array(), $state, sinko_dea_price_form_fields($state));
    }
    $skus = isset($state['skus']) && is_array($state['skus']) ? $state['skus'] : array();
    if ($state['product_query'] !== '' && function_exists('sinko_dea_skus')) {
        $skus = array_values(array_unique(array_merge($skus, sinko_dea_skus($state['product_label'] !== '' ? $state['product_label'] : $state['product_query']))));
    }
    $categories = isset($state['categories']) && is_array($state['categories']) ? $state['categories'] : array();
    if ($state['category'] !== '' && !in_array($state['category'], $categories, true)) {
        $categories[] = $state['category'];
    }
    if ($state['direction'] !== '') {
        $categories[] = $state['direction'];
    }
    $wholesale = $price_request || (isset($state['channel']) && $state['channel'] === 'wholesale') || (isset($state['intent']) && $state['intent'] === 'price');
    $lead = array(
        'name' => sinko_dea_lead_name($state),
        'first_name' => $state['name'],
        'last_name' => $state['surname'],
        'patronymic' => '',
        'phone' => $state['phone'],
        'email' => $state['email'],
        'city' => $state['city'],
        'business' => $state['business'],
        'positions' => $positions,
        'kind' => $price_request ? 'оптовый прайс' : ($wholesale ? 'опт' : 'заявка'),
        'channel' => $wholesale ? 'wholesale' : 'retail',
        'purchase_format' => $wholesale ? 'wholesale' : 'retail',
        'source' => sinko_dea_source(),
        'site' => sinko_dea_source(),
        'source_channel' => 'чат Деи',
        'session_id' => isset($state['session_id']) ? (string) $state['session_id'] : '',
        'categories' => array_values(array_unique($categories)),
        'skus' => $skus,
        'consent' => !empty($state['crm_consent']),
        'crm_consent' => !empty($state['crm_consent']),
        'marketing_consent' => !empty($state['marketing_consent']),
        'key' => $state['phone'] !== '' ? sinko_dea_lead_key($state['phone']) : (strtolower($state['email']) . '|' . sinko_dea_source()),
        'submission_id' => isset($state['session_id']) && $state['session_id'] !== '' ? ('chat:' . $state['session_id']) : '',
    );
    $result = $ctx['crm']->submit($lead);
    $messages = array();
    if (!empty($result['duplicate'])) {
        $state['lead_recorded'] = true;
        $state['contacts_saved'] = !empty($result['recorded']) || !empty($result['duplicate']);
        if (empty($result['recorded']) && !empty($result['duplicate']) && isset($result['via']) && $result['via'] === 'memory') {
            $state['contacts_saved'] = true;
            $state['lead_recorded'] = true;
        }
        $messages[] = !empty($result['recorded']) ? 'Заявку передала менеджеру.' : 'Заявка уже принята.';
        if ($price_request) {
            $messages[] = 'Прайс клиенту не отправляла.';
        }
    } elseif (!empty($result['recorded'])) {
        $state['lead_recorded'] = true;
        $state['contacts_saved'] = true;
        $where = (isset($result['via']) && $result['via'] === 'bitrix') ? ' в CRM' : '';
        $messages[] = 'Заявку записала' . $where . ': контактные данные и сведения о запросе.';
        if ($price_request) {
            $messages[] = sinko_dea_wholesale_terms();
            $messages[] = 'Позиции прайса с ценами менеджер отправит на почту. В чате список оптовых цен не высылаю.';
        }
    } else {
        $attempt = 1;
        if (!empty($ctx['attempts']) && isset($result['reason']) && $result['reason'] === 'no_crm_webhook') {
            $attempt = (int) $ctx['attempts']->bump($lead['key']);
        }
        if ($attempt > 1) {
            $messages[] = 'Повтор с тем же телефоном не записываю второй раз.';
        }
        $messages[] = 'Заявку записать не удалось. Прайс не отправляла. Отправьте форму ещё раз.';
        $state['awaiting'] = $price_request ? 'price_form' : 'contacts';
        $state['lead_recorded'] = false;
        $state['contacts_saved'] = false;
        $retry_form = ($price_request || sinko_dea_contact_kind($state) === 'wholesale')
            ? array('surname', 'name', 'phone', 'email', 'consent')
            : array('name', 'phone', 'email', 'consent');
        $reply = sinko_dea_reply($messages, array('Повторить отправку'), array(), $state, $retry_form);
        $reply['failure'] = 'lead';
        return $reply;
    }
    if (!empty($result['id']) && function_exists('sinko_dea_move_lead_stage')) {
        $customer = isset($result['customer']) && is_array($result['customer']) ? $result['customer'] : sinko_dea_crm_get_customer($result['id']);
        $temp = is_array($customer) && isset($customer['temperature']) ? $customer['temperature'] : '';
        $stage = ($wholesale && $temp === 'hot') ? 'qualified' : 'contact_received';
        if (!empty($result['duplicate']) && is_array($customer) && isset($customer['stage']) && $customer['stage'] === '09_purchased') {
            $stage = 'repeat';
        }
        if (!empty($result['status']) && $result['status'] === 'needs_manual_review') {
            $stage = 'needs_manual_review';
        }
        sinko_dea_move_lead_stage($result['id'], $stage);
        $summary = trim(($wholesale ? 'Оптовый запрос. ' : 'Розничный запрос. ') . $positions);
        sinko_dea_save_dialog_summary($result['id'], $summary);
        if ($temp === 'hot' && empty($result['duplicate'])) {
            sinko_dea_create_manager_task($result['id'], 'Связаться с горячим лидом', $wholesale ? 'Оптовый запрос' : 'Горячий розничный запрос');
            sinko_dea_move_lead_stage($result['id'], 'manager');
        }
        $state['customer_id'] = $result['id'];
    }
    if ($price_request && !empty($result['recorded'])) {
        sinko_dea_send_request_confirmation($lead, isset($result['id']) ? $result['id'] : '');
    }
    $state['awaiting'] = 'wholesale_done';
    $state['intent'] = '';
    $state['channel'] = '';
    $state['contacts_saved'] = true;
    $reply = sinko_dea_reply($messages, array(), array(), $state, array());
    if ($price_request && !empty($result['recorded']) && !empty($result['id']) && function_exists('sinko_dea_wholesale_saved_reply')) {
        $reply = sinko_dea_wholesale_saved_reply($reply, $result['id'], array(
            'submission_id' => isset($lead['submission_id']) ? $lead['submission_id'] : '',
            'city' => $state['city'],
            'business' => $state['business'],
            'role' => $state['business'],
            'interest' => $positions,
            'purchase_guide' => isset($state['purchase_guide']) ? $state['purchase_guide'] : '',
            'site' => sinko_dea_source(),
            'source_channel' => 'чат Деи',
            'request_url' => function_exists('sinko_dea_lead_card_url') ? sinko_dea_lead_card_url($result['id']) : '',
        ));
    }
    if (empty($state['lead_recorded'])) {
        $reply['failure'] = 'lead';
    }
    return $reply;
}

function sinko_dea_wholesale($state, $ctx) {
    $state['channel'] = 'wholesale';
    if ($state['intent'] === 'price' || $state['awaiting'] === 'price_form') {
        return sinko_dea_request_wholesale_price($state, $ctx);
    }
    if ($state['positions'] === '' && $state['product_query'] !== '') {
        $state['positions'] = $state['product_label'];
    }
    if ($state['product_query'] !== '' && $state['name'] === '' && $state['phone'] === '') {
        $retail = sinko_dea_get_retail_product($state, $ctx);
        $retail['messages'][] = 'Это розничные цены. Оптовый прайс в чате не показываю.';
        $retail['state']['channel'] = 'wholesale';
        $retail['state']['positions'] = $state['positions'];
        return $retail;
    }
    if ($state['positions'] === '' && $state['direction'] !== '' && $state['category'] === '') {
        return sinko_dea_ask_category($state, $ctx['sinko']);
    }
    if ($state['positions'] === '') {
        $state['awaiting'] = 'positions';
        return sinko_dea_reply(
            array('Напишите, какие позиции нужны. Весь каталог списком не вывожу.'),
            array(),
            array(),
            $state
        );
    }
    if (sinko_dea_price_form_fields($state)) {
        $state['awaiting'] = 'contacts';
        $state['channel'] = 'wholesale';
        return sinko_dea_reply(
            array('Для заявки нужны имя, фамилия, телефон, почта и согласие на обработку данных. Отчество не нужно.'),
            array(),
            array(),
            $state,
            sinko_dea_price_form_fields($state)
        );
    }
    return sinko_dea_submit_lead($state, $ctx, false);
}

function sinko_dea_contact_turn($state, $text, $ctx) {
    $request = preg_match('/(?:оставить|оформить|отправить)\s+заявк|перезвоните|свяжитесь со мной|позовите менеджера/ui', $text);
    $price = sinko_dea_wants_price_list($text) || (!$request && $state['awaiting'] === 'price_form');
    $active = $request || $price || $state['awaiting'] === 'contacts';
    if (!$active) {
        return null;
    }
    if (preg_match('/^(?:отмена|отменить заявку|не согласен|не согласна)[.!]?$/ui', $text)) {
        $fresh = sinko_dea_initial_state();
        if (!empty($state['saved_contact'])) { $fresh['saved_contact'] = $state['saved_contact']; }
        return sinko_dea_reply(array('Заявку не отправляю. Чем ещё могу помочь?'), array(), array(), $fresh);
    }
    if ($state['awaiting'] !== 'contacts' && $state['awaiting'] !== 'price_form') {
        $state['lead_recorded'] = false;
        $state['crm_consent'] = false;
        $state['remember_customer'] = false;
    }
    if ($request && $state['positions'] === '') {
        $state['positions'] = 'Запрос на связь с менеджером';
    }
    $state['intent'] = $price ? 'price' : 'contact';
    $state['awaiting'] = $price ? 'price_form' : 'contacts';
    if ($price) {
        $state['channel'] = 'wholesale';
    } elseif (empty($state['channel']) || $state['channel'] !== 'wholesale') {
        $state['channel'] = $state['channel'] === 'wholesale' ? 'wholesale' : 'retail';
    }
    if (function_exists('sinko_dea_create_session') && empty($state['session_id'])) {
        $session = sinko_dea_create_session(array('site' => sinko_dea_source()));
        $state['session_id'] = $session['id'];
    }
    if (!empty($state['saved_contact']) && sinko_dea_norm($text) === 'использовать сохраненные контакты') {
        foreach (array('name','surname','phone','email') as $key) {
            if (isset($state['saved_contact'][$key]) && is_string($state['saved_contact'][$key])) {
                $state[$key] = $state['saved_contact'][$key];
            }
        }
        unset($state['saved_contact']);
        return sinko_dea_reply(array('Использую сохранённые контакты. Подтвердите согласие на обработку данных или укажите новые данные.'), array(), array(), $state, sinko_dea_price_form_fields($state));
    }
    $phone = sinko_dea_phone($text);
    if ($phone !== '') {
        $state['phone'] = $phone;
    }
    $email = sinko_dea_email($text);
    if ($email !== '') {
        $state['email'] = $email;
    }
    if (preg_match('/(?:^|[,;\n])\s*согласие\s*:\s*да\s*(?:$|[,;\n])/ui', $text) ||
        preg_match('/^соглас(?:ен|на) на обработку и передачу контактных данных в crm[.!]?$/ui', $text)) {
        $state['crm_consent'] = true;
    }
    if (preg_match('/(?:^|[,;\n])\s*запомнить\s*:\s*да\s*(?:$|[,;\n])/ui', $text) ||
        preg_match('/^запомни мои контактные данные[.!]?$/ui', $text)) {
        $state['remember_customer'] = true;
    }
    if (preg_match('/(?:^|[,;\n])\s*маркетинг\s*:\s*да\s*(?:$|[,;\n])/ui', $text)) {
        $state['marketing_consent'] = true;
    }
    if (preg_match('/не хочу оставлять контакт|не буду оставлять контакт|не оставлять контакты|контакты не оставлю|пока без контакт/ui', $text)) {
        $state['contact_refused'] = true;
        $state['awaiting'] = '';
        if (function_exists('sinko_dea_crm_refuse_contact')) {
            if (empty($state['session_id']) && function_exists('sinko_dea_create_session')) {
                $session = sinko_dea_create_session(array('site' => sinko_dea_source()));
                $state['session_id'] = $session['id'];
            }
            sinko_dea_crm_refuse_contact(isset($state['session_id']) ? $state['session_id'] : '');
        }
        return sinko_dea_reply(array('Хорошо, контакты не записываю. Могу продолжить консультацию без заявки.'), array(), array(), $state);
    }
    $explicit_person = preg_match('/(?:фамилия|имя|отчество)\s*:|меня зовут/ui', $text);
    if ($explicit_person || (!$request && !sinko_dea_wants_price_list($text) &&
        !preg_match('/(?:^|[,;\n])\s*(?:согласие|запомнить)\s*:/ui', $text) &&
        !preg_match('/^(?:повторить отправку|согласен|согласна)/ui', $text))) {
        sinko_dea_apply_person($state, $text);
    }
    $retail = !$price && $state['channel'] !== 'wholesale';
    if ($retail) {
        $state['channel'] = 'retail';
        $fields = sinko_dea_form_fields_for($state);
        $ready = $state['name'] !== '' && ($state['phone'] !== '' || $state['email'] !== '') && !empty($state['crm_consent']);
        if (!$ready) {
            $offer = function_exists('sinko_dea_request_contact') ? sinko_dea_request_contact($state, 'retail') : array('form' => array('name', 'phone', 'email', 'consent'), 'message' => 'Для подборки нужны имя, телефон или почта и согласие.');
            $show = array('name', 'phone', 'email', 'consent');
            if ($state['name'] !== '') {
                $show = array_values(array_diff($show, array('name')));
                array_unshift($show, 'name');
            }
            $suggestions = !empty($state['saved_contact']) && $state['phone'] === '' ? array('Использовать сохраненные контакты') : array();
            return sinko_dea_reply(array($offer['message']), $suggestions, array(), $state, $show);
        }
        return sinko_dea_submit_lead($state, $ctx, false);
    }
    $fields = sinko_dea_price_form_fields($state);
    if ($fields) {
        $prompt = $price ? sinko_dea_price_form_text() : 'Для заявки нужны имя, фамилия, телефон, почта и согласие на обработку данных.';
        $suggestions = !empty($state['saved_contact']) && $state['phone'] === '' ? array('Использовать сохраненные контакты') : array();
        $show = $fields;
        if ($price || $state['channel'] === 'wholesale') {
            $show = array();
            foreach (array('surname', 'name', 'phone', 'email', 'consent') as $field) {
                if (in_array($field, $fields, true) || in_array($field, array('surname', 'name', 'phone', 'email', 'consent'), true)) {
                    if (in_array($field, $fields, true)) {
                        $show[] = $field;
                    }
                }
            }
            if (!$show) {
                $show = $fields;
            }
        }
        return sinko_dea_reply(array($prompt), $suggestions, array(), $state, $show);
    }
    return sinko_dea_submit_lead($state, $ctx, $price);
}

function sinko_dea_turn($state, $text, $ctx) {
    if (!is_array($state) || !isset($state['awaiting'])) {
        $state = sinko_dea_initial_state();
    }
    foreach (array('email', 'city', 'business', 'intent', 'list_mode', 'product_label', 'surname', 'patronymic', 'session_id') as $key) {
        if (!isset($state[$key])) {
            $state[$key] = '';
        }
    }
    foreach (array('contacts_saved', 'contact_refused', 'marketing_consent', 'contact_offered') as $key) {
        if (!isset($state[$key])) {
            $state[$key] = false;
        }
    }
    if (!isset($state['turns'])) {
        $state['turns'] = 0;
    }
    $state['turns'] = (int) $state['turns'] + 1;
    if (!isset($state['skus']) || !is_array($state['skus'])) {
        $state['skus'] = array();
    }
    if (!isset($state['categories']) || !is_array($state['categories'])) {
        $state['categories'] = array();
    }
    if (!isset($state['list_page'])) {
        $state['list_page'] = 0;
    }
    $text = trim((string) $text);
    if (!empty($state['awaiting']) && $state['awaiting'] === 'qualify' && $text !== '' && function_exists('sinko_dea_handle_qualify_answer')) {
        return sinko_dea_handle_qualify_answer($state, $text);
    }
    $widget_contact = (sinko_dea_phone($text) !== '' || sinko_dea_email($text) !== '')
        && preg_match('/согласие\s*:\s*да/ui', $text);
    if ($widget_contact && empty($state['lead_recorded'])) {
        $state['crm_consent'] = true;
        if (($state['awaiting'] ?? '') !== 'price_form') {
            $state['awaiting'] = 'contacts';
        }
    }
    $contact = sinko_dea_contact_turn($state, $text, $ctx);
    if (is_array($contact)) {
        return $contact;
    }
    if (sinko_dea_profile_id() === 'maat' && $text !== '' && !empty($ctx['catalog_error'])) {
        return sinko_dea_unavailable($state, 'catalog');
    }
    $awaiting = isset($state['awaiting']) ? $state['awaiting'] : '';
    $wholesale_turn = sinko_dea_wants_price_list($text)
        || sinko_dea_detect_channel($text) === 'wholesale'
        || $awaiting === 'price_form'
        || $awaiting === 'contacts';
    if ($text !== '' && (sinko_dea_is_color_overview($text) || sinko_dea_color_focus($text) !== '')) {
        $state['direction'] = 'color';
        return sinko_dea_color_briefing($state, sinko_dea_color_focus($text));
    }
    if (!empty($ctx['llm']) && empty($ctx['llm_off'])) {
        $consult = sinko_dea_llm_consult($state, $text, $ctx);
        if (is_array($consult)) {
            $consult_state = isset($consult['state']) && is_array($consult['state']) ? $consult['state'] : $state;
            $ready = empty($consult_state['lead_recorded'])
                && !empty($consult_state['crm_consent'])
                && trim((string) ($consult_state['name'] ?? '')) !== ''
                && (trim((string) ($consult_state['phone'] ?? '')) !== '' || trim((string) ($consult_state['email'] ?? '')) !== '');
            if ($ready) {
                return sinko_dea_submit_lead($consult_state, $ctx, ($consult_state['channel'] ?? '') === 'wholesale' || ($consult_state['awaiting'] ?? '') === 'price_form');
            }
            return $consult;
        }
        return sinko_dea_unavailable($state, 'provider', true, null);
    }
    if ($text !== '' && !$wholesale_turn && sinko_dea_norm($text) !== 'показать еще') {
        return sinko_dea_unavailable($state, 'offline', false, null);
    }
    if (!isset($state['category'])) {
        $state['category'] = '';
    }
    $previous = $state['awaiting'];
    $text = trim((string) $text);
    if (sinko_dea_norm($text) === 'показать еще') {
        $state['list_page'] = (int) $state['list_page'] + 1;
        if ($state['list_mode'] === 'category' && $state['category'] !== '') {
            return sinko_dea_show_category($state, $ctx);
        }
        if ($state['list_mode'] === 'search' && $state['product_query'] !== '') {
            return sinko_dea_retail($state, $ctx);
        }
    }
    $answer = sinko_dea_get_question_answer($text);
    if ($answer !== '') {
        return sinko_dea_reply(array($answer), array(), array(), $state);
    }
    $direction = sinko_dea_detect_direction($text);
    $channel = sinko_dea_detect_channel($text);
    $phone = sinko_dea_phone($text);
    $name = sinko_dea_explicit_name($text);
    $email = sinko_dea_email($text);
    $business = sinko_dea_business_format($text);
    $product = sinko_dea_product_query($text);
    $positions = sinko_dea_positions_text($text);

    if (sinko_dea_wants_price_list($text)) {
        $state['intent'] = 'price';
        $state['channel'] = 'wholesale';
    }
    if ($direction !== '' && $state['direction'] !== $direction) {
        $state['direction'] = $direction;
        $state['category'] = '';
        $state['list_page'] = 0;
    } elseif ($direction !== '') {
        $state['direction'] = $direction;
    }
    if ($channel !== '') {
        $state['channel'] = $channel;
    }
    if ($phone !== '' && $state['phone'] === '') {
        $state['phone'] = $phone;
    }
    if ($email !== '' && $state['email'] === '') {
        $state['email'] = $email;
    }
    if ($business !== '' && $state['business'] === '') {
        $state['business'] = $business;
    }
    if ($name !== '') {
        $state['name'] = $name;
    }
    sinko_dea_apply_person($state, $text);
    if (preg_match('/город\s+([A-Za-zА-Яа-яЁё\-]+)/ui', $text, $city_match) && $state['city'] === '') {
        $state['city'] = $city_match[1];
    }
    if ($state['direction'] !== '' && sinko_dea_match_category($text, $ctx['sinko'], $state['direction']) !== '') {
        $product = '';
    }
    if ($product !== '' && $state['awaiting'] !== 'contacts' && $state['awaiting'] !== 'price_form' && $state['intent'] !== 'price') {
        if ($state['product_query'] !== $product) {
            $state['list_page'] = 0;
        }
        $state['product_query'] = $product;
        $state['product_label'] = trim($text);
    }
    if ($state['awaiting'] === 'positions' && $positions !== '' && $state['intent'] !== 'price') {
        $state['positions'] = $positions;
    }
    if (($state['awaiting'] === 'contacts' || $state['awaiting'] === 'price_form') && $state['name'] === '') {
        $candidate = trim(preg_replace('/(?:\+7|8|7)[\s\-(]*\d{3}[\s\-)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/u', ' ', $text));
        $candidate = trim(preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', ' ', $candidate));
        $candidate = trim(preg_replace('/\b(телефон|номер|почта|email|имя)\b\s*[:\-]?/ui', ' ', $candidate));
        if (sinko_dea_looks_like_name($candidate)) {
            $state['name'] = $candidate;
        }
    }
    if ($state['channel'] === 'wholesale' && $state['name'] === '' && $state['positions'] !== '' && sinko_dea_looks_like_name($text)) {
        $state['name'] = trim($text);
    }
    if ($state['channel'] === 'wholesale' && $state['intent'] !== 'price' && $state['positions'] === '' && $positions !== '' && $state['awaiting'] !== 'contacts') {
        $state['positions'] = $positions;
    }
    if ($state['product_query'] === '' && ($previous === 'category' || $previous === 'category_products' || $state['channel'] === 'retail')) {
        $category = sinko_dea_match_category($text, $ctx['sinko'], $state['direction']);
        if ($category !== '' && $category !== $state['category']) {
            $state['category'] = $category;
            $state['list_page'] = 0;
        }
    }
    if ($state['product_query'] !== '' && $state['channel'] === '' && $state['intent'] !== 'price') {
        $state['channel'] = 'retail';
    }

    if ($state['intent'] === 'price') {
        return sinko_dea_request_wholesale_price($state, $ctx);
    }
    if ($state['channel'] === 'wholesale') {
        return sinko_dea_wholesale($state, $ctx);
    }
    if ($state['product_query'] !== '' && $state['channel'] === 'retail') {
        $retail = sinko_dea_get_retail_product($state, $ctx);
        $turns = isset($retail['state']['turns']) ? (int) $retail['state']['turns'] : 0;
        if (empty($retail['state']['lead_recorded']) && empty($retail['state']['contacts_saved']) && empty($retail['state']['contact_refused']) && empty($retail['state']['contact_offered']) && (!empty($retail['products']) || $turns >= 2)) {
            $offer = function_exists('sinko_dea_request_contact') ? sinko_dea_request_contact($retail['state'], 'retail') : array('offer' => false);
            if (!empty($offer['offer'])) {
                $retail['state']['contact_offered'] = true;
                $retail['state']['awaiting'] = 'contacts';
                $retail['state']['intent'] = 'contact';
                $retail['state']['channel'] = 'retail';
                $retail['messages'][] = $offer['message'];
                $retail['form'] = $offer['form'];
                $retail['formKind'] = 'retail';
                $retail['formAction'] = 'Получить подборку';
                $retail['suggestions'] = array_values(array_unique(array_merge(isset($retail['suggestions']) ? $retail['suggestions'] : array(), array('Получить подборку', 'Пока без контактов'))));
            }
        }
        return $retail;
    }
    if ($state['channel'] === 'retail' && $state['category'] !== '' && $state['product_query'] === '') {
        return sinko_dea_show_category($state, $ctx);
    }
    if ($state['channel'] === 'retail' && $state['product_query'] === '') {
        return sinko_dea_ask_category($state, $ctx['sinko']);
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
    if (function_exists('wp_remote_get')) {
        $response = wp_remote_get($url, array(
            'timeout' => 20,
            'redirection' => 3,
            'headers' => array(
                'Accept' => 'application/json',
                'User-Agent' => 'sinko-dea/1.4.2',
                'Cookie' => 'beget=begetok',
            ),
        ));
        if (!is_wp_error($response)) {
            return array((int) wp_remote_retrieve_response_code($response), (string) wp_remote_retrieve_body($response));
        }
    }
    if (!function_exists('curl_init')) {
        return array(0, '');
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => array('Accept: application/json', 'Cookie: beget=begetok', 'User-Agent: sinko-dea/1.4.2'),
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

function sinko_dea_fetch_products_local($origin) {
    if (!function_exists('rest_do_request') || !class_exists('WP_REST_Request') || !function_exists('home_url')) {
        return null;
    }
    $wanted = strtolower((string) wp_parse_url($origin, PHP_URL_HOST));
    $home = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    if ($wanted === '' || $home === '' || $wanted !== $home) {
        return null;
    }
    $products = array();
    for ($page = 1; $page <= 3; $page++) {
        $request = new WP_REST_Request('GET', '/wc/store/v1/products');
        $request->set_param('per_page', 100);
        $request->set_param('page', $page);
        $response = rest_do_request($request);
        if (!is_object($response) || (int) $response->get_status() !== 200) {
            return $page === 1 ? null : $products;
        }
        $rows = $response->get_data();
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

function sinko_dea_fetch_products($origin) {
    $local = sinko_dea_fetch_products_local($origin);
    if (is_array($local)) {
        return $local;
    }
    $products = array();
    for ($page = 1; $page <= 3; $page++) {
        $url = rtrim($origin, '/') . '/wp-json/wc/store/v1/products?per_page=100&page=' . $page;
        list($code, $body) = sinko_dea_http_json($url);
        if ($code !== 200) {
            if ($page === 1) {
                return null;
            }
            break;
        }
        $rows = json_decode($body, true);
        if (!is_array($rows)) {
            return $page === 1 ? null : $products;
        }
        if (!$rows) {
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

require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/china.php';
require_once __DIR__ . '/llm.php';
require_once __DIR__ . '/speech.php';
require_once __DIR__ . '/qualify.php';
require_once __DIR__ . '/history.php';
require_once __DIR__ . '/notify.php';
