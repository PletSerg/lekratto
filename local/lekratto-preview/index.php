<?php
define('LEKRATTO_PREVIEW', true);
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/html; charset=UTF-8');
$t = dirname(__DIR__) . '/templates/lekratto';
$css = '/local/templates/lekratto/template_styles.css?v=' . filemtime($t . '/template_styles.css');
function lk_e($s){return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
$categories = [
['Таблетки от кофейных масел','tabs'],['Средства от накипи','bottle'],['Очистка молочной системы','milk'],['Уход за кофемашиной','machine'],['Наборы для ухода','box'],
['Чистящие средства','bottle'],['Аксессуары','brush'],['Для кофеварок','machine'],['Для автоматических кофемашин','machine'],['Все товары','box']
];
function lk_icon($kind){
 $shapes = [
 'tabs'=>'<rect x="25" y="12" width="50" height="76" rx="5" fill="#ffefaa" stroke="#d7bb78"/><rect x="31" y="20" width="38" height="15" rx="3" fill="#c9141c"/><path d="M25 51h50v37H25z" fill="#301710"/><circle cx="43" cy="68" r="10" fill="#fff"/><circle cx="59" cy="74" r="8" fill="#fff4d2"/>',
 'bottle'=>'<rect x="39" y="8" width="22" height="15" rx="3" fill="#301710"/><path d="M39 23h22l12 15v49H27V38z" fill="#fff0ad" stroke="#d7bb78"/><rect x="32" y="46" width="36" height="23" rx="3" fill="#c9141c"/>',
 'milk'=>'<path d="M30 30l15-18h20l8 18v57H30z" fill="#fff9e6" stroke="#d7bb78"/><path d="M30 30h43M65 12v18" stroke="#301710" fill="none"/><rect x="36" y="43" width="31" height="23" rx="3" fill="#c9141c"/>',
 'machine'=>'<rect x="19" y="15" width="62" height="70" rx="8" fill="#301710"/><rect x="27" y="24" width="46" height="14" rx="3" fill="#c5a68c"/><rect x="29" y="44" width="42" height="31" rx="4" fill="#76594b"/><path d="M39 53h21v14H39z" fill="#fff4d2"/><path d="M60 55h6v8h-6" fill="none" stroke="#fff4d2" stroke-width="3"/>',
 'box'=>'<path d="M20 33l30-17 30 17v43L50 90 20 76z" fill="#fff0ad" stroke="#d7bb78"/><path d="M20 33l30 17 30-17M50 50v40" fill="none" stroke="#b48b52"/><path d="M38 26l30 17v13l-12 6V48L26 32" fill="#c9141c"/>',
 'brush'=>'<path d="M25 77L66 25" stroke="#301710" stroke-width="12" stroke-linecap="round"/><rect x="57" y="10" width="25" height="30" rx="6" transform="rotate(35 70 25)" fill="#c9141c"/>'];
 return '<svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">'.($shapes[$kind]??$shapes['box']).'</svg>';
}
function lk_shelf($id,$title,$items,$compact=false){ ?>
<section class="lk-section" id="<?=lk_e($id)?>"><div class="lk-section-head"><h2><?=lk_e($title)?></h2><a href="#categories">В каталог →</a></div>
<div class="lk-shelf <?= $compact?'lk-shelf-compact':''?>" tabindex="0" aria-label="<?=lk_e($title)?>">
<?php foreach($items as $item): ?><article class="lk-product"><div class="lk-product-art"><?=lk_icon($item[1])?></div><div class="lk-product-copy"><span class="lk-product-badge">Макет карточки</span><strong><?=lk_e($item[0])?></strong><span class="lk-price">Цена после импорта</span><span class="lk-muted">Остатки уточняются</span></div></article><?php endforeach; ?>
</div></section><?php }
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lekratto — уход за кофемашинами</title><link rel="stylesheet" href="<?=lk_e($css)?>"><script defer src="/local/templates/lekratto/assets/store.js"></script></head><body><?php require $t . '/partials/header.php'; ?>
<main id="main" class="lk-shell lk-main lk-home">
<p class="lk-notice">Предпросмотр шаблона · категории, иллюстрации и товарные полки демонстрационные; цены и остатки ещё не импортированы</p><p id="lk-search-status" role="status"></p>
<div class="lk-home-hero"><section class="lk-banner lk-home-banner"><div class="lk-banner-copy"><span class="lk-tag">LEKRATTO · SUPER CLEAN</span><h1>Чистая кофемашина.<br>Вкусный кофе.</h1><p>Средства для ежедневного ухода за вашей кофейной техникой.</p><a class="lk-catalog" href="#categories">Перейти в каталог →</a></div><div class="lk-hero-art"><?=lk_icon('machine')?><?=lk_icon('tabs')?></div></section><a class="lk-hero-aside" href="#products"><span>УХОД ЗА КОФЕМАШИНОЙ</span><strong>Чистота<br>в деталях</strong><?=lk_icon('bottle')?><small>Смотреть средства →</small></a></div>
<?php lk_shelf('offers','Лучшие предложения',array_slice($categories,0,4),true); ?>
<section class="lk-section" id="categories"><div class="lk-section-head"><h2>Популярные категории</h2><span class="lk-muted">Предварительная структура</span></div><div class="lk-category-grid"><?php foreach($categories as $cat):?><a class="lk-category" href="#products"><?=lk_icon($cat[1])?><strong><?=lk_e($cat[0])?></strong></a><?php endforeach;?></div></section>
<div class="lk-promos lk-promos-wide"><a href="#products" class="lk-promo lk-promo-dark"><div><small>LEKRATTO</small><h2>Уход за техникой<br>без лишних хлопот</h2><span>В каталог →</span></div><?=lk_icon('machine')?></a><a href="#info" class="lk-promo lk-promo-cream"><div><small>ПОЛЕЗНО ЗНАТЬ</small><h2>Как ухаживать<br>за кофемашиной</h2><span>Подробнее →</span></div><?=lk_icon('brush')?></a></div>
<div class="lk-promos lk-promos-small"><a class="lk-promo lk-promo-cream" href="#products"><div><h3>Удаление кофейных масел</h3><span>К средствам →</span></div><?=lk_icon('tabs')?></a><a class="lk-promo lk-promo-red" href="#products"><div><h3>Защита от накипи</h3><span>К средствам →</span></div><?=lk_icon('bottle')?></a><a class="lk-promo lk-promo-dark" href="#products"><div><h3>Чистота молочной системы</h3><span>К средствам →</span></div><?=lk_icon('milk')?></a></div>
<?php lk_shelf('products','Хиты продаж',array_slice($categories,0,5)); lk_shelf('new','Лучшие новинки',array_slice($categories,5,5)); lk_shelf('deals','Успейте купить',array_slice($categories,0,5)); ?>
<section id="info" class="lk-section lk-empty"><h2>Покупателям</h2><p>Информация о доставке, оплате и возврате будет добавлена перед запуском магазина.</p></section>
</main><?php require $t . '/partials/footer.php'; ?></body></html>
