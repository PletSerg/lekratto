<?php
// Lekratto storefront titles: remove only redundant Ozon-style search tails.
// Source iblock NAME, Ozon synchronization and Product Sets signatures stay unchanged.
if (!defined('LEKRATTO_PREVIEW')) { http_response_code(404); exit; }
function lk_title_dictionary() {
    static $map = null;
    if ($map === null) $map = require __DIR__.'/storefront-titles-map.php';
    return $map;
}
function lk_storefront_name($name) {
    $name = trim((string)$name);
    $map = lk_title_dictionary();
    if (array_key_exists($name, $map)) return $map[$name];
    return lk_storefront_name_fallback($name);
}
function lk_storefront_name_fallback($name) {
    $name = trim((string)$name);
    if ($name === '') return $name;
    // Exact correction of a duplicated imported title (including missing space).
    if ($name === 'Бумага TOPPITS для профессиональной выпечки, 20 листов.Бумага для выпечки TOPPITS 20 листов. Пергамент профессиональный для духовки, противня и форм') {
        return 'Бумага для выпечки TOPPITS профессиональная, 20 листов';
    }
    // Remove secondary search-keyword sentences only when the first clause
    // already specifies the product. Do not strip package sizes or components.
    $tails = [
        'Декоративные шпажки для закусок, фруктов и коктейлей',
        'Стрейч-пленка для упаковки и разогрева продуктов',
        'Термостойкий рукав для духовки, для мяса, овощей и рыбы',
        'Бумажные фильтр-пакеты для заваривания чая и трав',
        'Пищевая фольга для запекания, гриля и упаковки продуктов',
        'Для заморозки и приготовления льда в морозильной камере',
        'Для выпекания и запекания',
        'Пергамент для духовки',
        'Пергамент для духовки, противня и форм',
        'Пергамент для духовки и противня',
        'Пергамент для аэрогриля',
        'Пакет, мешок для приготовления в духовке для мяса, овощей и рыбы',
        'Кружка мерная для кухни и готовки',
    ];
    foreach ($tails as $tail) {
        $name = preg_replace('/\\.\\s*'.preg_quote($tail, '/').'\\.?$/iu', '', $name);
    }
    // Merchant keyword padding: meaningful product properties and SKU quantities remain.
    $name = preg_replace('/,?\\s+для всех типов кофемашин(?=\\s*(?:,|$))/iu', '', $name);
    $name = preg_replace('/,\\s*очистка гидросистемы(?=,|$)/iu', '', $name);
    $name = preg_replace('/\\s{2,}/u', ' ', $name);
    return trim($name, " \\t\\n\\r\\0\\x0B,.");
}
