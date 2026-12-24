<?php
/**
 * Ассортимент из заводского прайса. Закупочные цены в долларах и юанях сюда не входят
 * и в чат не выводятся. Рублёвую цену Дея берёт только из каталога сайта.
 */

function sinko_dea_china_note() {
    return 'Карточки на сайте пока нет, цену в рублях не называю. Оптовую цену назову после фамилии, имени, отчества, телефона и почты.';
}

function sinko_dea_china_answer($state, $messages) {
    $state['greeted'] = true;
    if (!isset($state['direction']) || $state['direction'] === '') {
        $state['direction'] = 'color';
    }
    return sinko_dea_reply($messages, array(), array(), $state);
}

function sinko_dea_china_shades() {
    return array(
        array('name' => 'прозрачный', 'words' => array('прозрач', 'clear', 'lm-000', 'lm000', 'sklm000')),
        array('name' => 'серый', 'words' => array('серый', 'серая', 'серое', 'gray', 'lm-011', 'lm011', 'sklm011')),
        array('name' => 'коричневый', 'words' => array('коричне', 'brown', 'lm-075', 'lm075', 'sklm075')),
        array('name' => 'медный', 'words' => array('медн', 'copper', 'lm-074', 'lm074', 'sklm074')),
        array('name' => 'винный', 'words' => array('винн', 'wine', 'lm-055', 'lm055', 'sklm055')),
        array('name' => 'фиолетовый', 'words' => array('фиолет', 'purple', 'lm-066', 'lm066', 'sklm066')),
        array('name' => 'лиловый', 'words' => array('лилов', 'mauve', 'lm-064', 'lm064', 'sklm064')),
        array('name' => 'красный', 'words' => array('красн', 'red', 'lm-045', 'lm045', 'sklm045')),
        array('name' => 'оранжевый', 'words' => array('оранж', 'orange', 'lm-043', 'lm043', 'sklm043')),
        array('name' => 'розовый', 'words' => array('розов', 'pink', 'lm-065', 'lm065', 'sklm065')),
        array('name' => 'синий', 'words' => array('синий', 'синяя', 'синее', 'blue', 'lm-088', 'lm088', 'sklm088')),
        array('name' => 'зелёный', 'words' => array('зелен', 'green', 'lm-022', 'lm022', 'sklm022')),
        array('name' => 'блонд', 'words' => array('блонд', 'blonde', 'lm-038', 'lm038', 'sklm038')),
        array('name' => 'жёлтый', 'words' => array('желт', 'yellow', 'lm-033', 'lm033', 'sklm033')),
    );
}

function sinko_dea_china_has($norm, $words) {
    foreach ($words as $word) {
        if (strpos($norm, sinko_dea_norm($word)) !== false) {
            return true;
        }
    }
    return false;
}

function sinko_dea_china_specific($state, $text) {
    $norm = sinko_dea_norm($text);
    if ($norm === '') {
        return null;
    }
    if (preg_match('/\b(3|6|9|12)\s*%/u', (string) $text) && (strpos($norm, 'оксид') !== false || strpos($norm, 'developer') !== false || strpos($norm, 'окислит') !== false)) {
        return null;
    }
    if (sinko_dea_has_named_product($text) && !sinko_dea_china_has($norm, array('ботокс', 'botox', 'сплекс', 'splex', 'пудр', 'розов', 'фиолет'))) {
        return null;
    }

    if (preg_match('/(?:оттенок|номер|sk9c)\s*-?\s*([0-8])\b/ui', (string) $text, $tone)) {
        return sinko_dea_china_answer($state, array(
            'Крем-краска Professional 9 colors system, оттенок ' . $tone[1] . ', 100 мл. Названия этого номера в прайсе нет.',
            sinko_dea_china_note(),
        ));
    }

    $shade_hits = array();
    foreach (sinko_dea_china_shades() as $shade) {
        if (sinko_dea_china_has($norm, $shade['words'])) {
            $shade_hits[] = $shade['name'];
        }
    }
    if ($shade_hits && (strpos($norm, 'краск') !== false || strpos($norm, 'цвет') !== false || strpos($norm, 'оттен') !== false || strpos($norm, 'пигмент') !== false || strpos($norm, 'полуперманент') !== false || strpos($norm, 'ultra') !== false || count($shade_hits) === 1)) {
        $lines = array();
        foreach ($shade_hits as $name) {
            $lines[] = 'Полуперманентная краска Ultra Vibrant, ' . $name . ', 500 мл.';
        }
        if (sinko_dea_china_has($norm, array('коричне'))) {
            $lines[] = 'Красящий гребень Instant, коричневый, 160 мл.';
        }
        if (sinko_dea_china_has($norm, array('черн', 'чёрн'))) {
            $lines[] = 'Красящий гребень Instant, 160 мл: натуральный чёрный и чёрный чай. Карандаш для волос, натуральный чёрный, 20 мл.';
        }
        $lines[] = sinko_dea_china_note();
        return sinko_dea_china_answer($state, $lines);
    }

    if (sinko_dea_china_has($norm, array('полуперманент', 'ultra vibrant', 'vibrant', 'прямого действия'))) {
        return sinko_dea_china_answer($state, array(
            'Полуперманентная краска — около 14 оттенков прямого действия.',
            'Напишите цвет, и расскажу точечно. ' . sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('9 color', '9colors', 'девятицвет', 'sk9c'))) {
        return sinko_dea_china_answer($state, array(
            'Стойкая перманентная краска: 9 оттенков по номерам от 0 до 8.',
            'Напишите номер — уточню позицию. ' . sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('пудр', 'осветл', 'bleaching', 'dust free'))) {
        return sinko_dea_china_answer($state, array(
            'Осветляющая пудра без пыли есть в ассортименте.',
            'Нужна розница или опт? ' . sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('гребен', 'гребн', 'instant haircolor', 'haircolor comb'))) {
        return sinko_dea_china_answer($state, array(
            'Красящий гребень Instant, 160 мл: натуральный чёрный, чёрный чай и коричневый.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('карандаш', 'hairdress pen'))) {
        return sinko_dea_china_answer($state, array(
            'Карандаш для волос, 20 мл: натуральный чёрный и каштановый.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('карт оттен', 'color chart', 'палитр'))) {
        return sinko_dea_china_answer($state, array(
            'В ассортименте есть карта цвета SINKO COLOR CHART и карта Professional Color Chart.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('ботокс', 'botox'))) {
        return sinko_dea_china_answer($state, array(
            'Кератин Protein Botox, Blue FM Free, 500 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('сплекс', 'splex'))) {
        return sinko_dea_china_answer($state, array(
            'Splex: №0 коллаген, 450 мл; №1 для повреждённых волос, 450 мл; №1 для здоровых волос, 450 мл; №2 фиксатор, 450 мл. Рядом есть Bond Repair с коллагеном, 500 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('биозавив', 'быстрая завив', 'fast perm', 'perm lotion'))) {
        return sinko_dea_china_answer($state, array(
            'Быстрый состав для завивки: S1+S2 для здоровых волос и DS1+S2 для повреждённых, по 260 мл на шаг.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('выпрям', 'rebond', 'crystaliz', '9in1', '9 в 1'))) {
        return sinko_dea_china_answer($state, array(
            'Составы для выпрямления: Advanced и Natural styling cream, для плотных и для повреждённых волос, наборы S1+S2 по 800 мл и отдельные шаги S1, DS1 и S2. Одношаговый крем 9in1, 450 мл. Crystalizing для повреждённых волос: шаг 1 и шаг 2, по 450 мл. Нейтрализатор для кудрявых волос, шаг 2, 450 мл.',
            'Напишите точное название, и я проверю, есть ли уже карточка с розничной ценой. ' . sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('имбир'))) {
        return sinko_dea_china_answer($state, array(
            'Имбирная линия: шампунь против выпадения, 500 мл; уход для кожи головы, 300 мл; органический шампунь, 300, 500 и 1000 мл; маска, 300 мл; укрепляющий шампунь, 200 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('макадам'))) {
        return sinko_dea_china_answer($state, array(
            'Макадамия: сыворотка для гладкости, 100 мл, и увлажняющий питательный шампунь, 300 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('серебрян'))) {
        return sinko_dea_china_answer($state, array(
            'Серебряный шампунь, 300 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('аминокислот', '18 amino'))) {
        return sinko_dea_china_answer($state, array(
            'Маска 18 Amino Acid, 250 мл.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('глина для уклад', 'sculpting clay', 'стайлинговая глина'))) {
        return sinko_dea_china_answer($state, array(
            'Глина для укладки Sculpting Clay, 80 г.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('воск для уклад', 'styling wax'))) {
        return sinko_dea_china_answer($state, array(
            'Воск для укладки, 100 г.',
            sinko_dea_china_note(),
        ));
    }
    if (sinko_dea_china_has($norm, array('весь ассортимент', 'все позиции', 'чего нет на сайте', 'что еще есть', 'что ещё есть'))) {
        return sinko_dea_china_answer($state, array(
            'Могу рассказать по линиям: окрашивание, оксиданты, осветляющая пудра, кератин и ботокс, выпрямление, завивка, сплекс, уход и стайлинг. Напишите линию, и я назову позиции.',
        ));
    }
    return null;
}
