<?php
define('LEKRATTO_PREVIEW', true);
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/html; charset=UTF-8');
$t = dirname(__DIR__) . '/templates/lekratto';
$css = '/local/templates/lekratto/template_styles.css?v=' . filemtime($t . '/template_styles.css');
function lk_e($s){return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
$categories = [
['Таблетки для очистки кофемашин','tabs',0],['Декальцинаторы (от накипи)','bottle',1],['Очистители молочной системы','milk',2],['Наборы для ухода','box',3],['Фильтры для воды','filter',4],
['Для автоматических кофемашин','machine',5],['Для рожковых кофемашин','brush',6],['Очистка от кофейных масел','tabs',7],['Аксессуары и запчасти','box',8],['Все средства для ухода','machine',9]
];
$products = [
['Таблетки SUPER CLEAN TABS, 5 × 2 г','tabs'],
['Декальцинатор для кофемашин','bottle'],
['Очиститель молочной системы','milk'],
['Набор для комплексного ухода','box'],
['Фильтр для воды','filter']
];
function lk_image($file,$class,$width,$height){
 return '<img class="'.lk_e($class).'" src="/local/templates/lekratto/assets/photos/'.lk_e($file).'?v=3" alt="" width="'.$width.'" height="'.$height.'" loading="lazy" decoding="async">';
}
function lk_photo($index){
 $names=['tabs','descale','milk','kit','filter','auto','portafilter','oils','accessories','all'];
 return lk_image('category-'.($names[(int)$index]??'all').'-hd.webp','lk-category-image',800,400);
}
function lk_product_photo($kind){
 $map=['tabs'=>'tabs','bottle'=>'descale','milk'=>'milk','box'=>'kit','filter'=>'filter'];
 return lk_image('product-'.($map[$kind]??'kit').'-demo-hd.webp','lk-product-image',600,600);
}
function lk_promo_photo($kind){
 return lk_image('promo-'.$kind.'-hd.webp','lk-promo-hd',1000,500);
}
function lk_shelf($id,$title,$items,$compact=false){ ?>
<section class="lk-section" id="<?=lk_e($id)?>"><div class="lk-section-head"><h2><?=lk_e($title)?></h2><a href="#categories">В каталог →</a></div>
<div class="lk-shelf <?= $compact?'lk-shelf-compact':''?>" tabindex="0" aria-label="<?=lk_e($title)?>">
<?php foreach($items as $item): ?><article class="lk-product"><div class="lk-product-art"><?=lk_product_photo($item[1])?></div><div class="lk-product-copy"><span class="lk-product-badge">Макет карточки</span><strong><?=lk_e($item[0])?></strong><span class="lk-price">Цена после импорта</span><span class="lk-muted">Остатки уточняются</span></div></article><?php endforeach; ?>
</div></section><?php }
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lekratto — уход за кофемашинами</title><link rel="stylesheet" href="<?=lk_e($css)?>"><script defer src="/local/templates/lekratto/assets/store.js"></script></head><body><?php require $t . '/partials/header.php'; ?>
<main id="main" class="lk-shell lk-main lk-home">
<p class="lk-notice">Предпросмотр шаблона · фотографии и товарные полки демонстрационные; цены и остатки ещё не импортированы</p><p id="lk-search-status" role="status"></p>
<div class="lk-home-hero"><section class="lk-banner lk-home-banner"><div class="lk-banner-copy"><span class="lk-tag">LEKRATTO · SUPER CLEAN</span><h1>SUPER <span>CLEAN TABS</span></h1><p class="lk-hero-subtitle">Таблетки для удаления кофейных масел</p><p>Уход за кофемашиной и чистота в каждой чашке.</p><a class="lk-catalog" href="#categories">Перейти в каталог →</a></div><div class="lk-hero-art"><img src="/local/templates/lekratto/assets/photos/hero-hd.webp?v=3" alt="Демонстрационная композиция с упаковкой SUPER CLEAN TABS, таблетками и кофемашиной" width="2048" height="768" fetchpriority="high"></div></section><a class="lk-hero-aside" href="#products"><span>УХОД ЗА КОФЕМАШИНОЙ</span><strong>Чистота<br>в деталях</strong><img class="lk-care-hd" src="/local/templates/lekratto/assets/photos/care-hd.webp?v=3" alt="Средства для комплексного ухода" width="1586" height="992"><small>Смотреть средства →</small></a></div>
<?php lk_shelf('offers','Лучшие предложения',array_slice($products,0,4),true); ?>
<section class="lk-section" id="categories"><div class="lk-section-head"><h2>Популярные категории</h2><span class="lk-muted">Предварительная структура</span></div><div class="lk-category-grid"><?php foreach($categories as $cat):?><a class="lk-category" href="#products"><?=lk_photo($cat[2])?><strong><?=lk_e($cat[0])?></strong></a><?php endforeach;?></div></section>
<div class="lk-promos lk-promos-wide"><a href="#products" class="lk-promo lk-promo-dark"><div><small>LEKRATTO</small><h2>Уход за техникой<br>без лишних хлопот</h2><span>В каталог →</span></div><?=lk_promo_photo('care')?></a><a href="#info" class="lk-promo lk-promo-cream"><div><small>ПОЛЕЗНО ЗНАТЬ</small><h2>Как ухаживать<br>за кофемашиной</h2><span>Подробнее →</span></div><?=lk_promo_photo('guide')?></a></div>
<div class="lk-promos lk-promos-small"><a class="lk-promo lk-promo-cream" href="#products"><div><h3>Удаление кофейных масел</h3><span>К средствам →</span></div><?=lk_promo_photo('oils')?></a><a class="lk-promo lk-promo-red" href="#products"><div><h3>Защита от накипи</h3><span>К средствам →</span></div><?=lk_promo_photo('descale')?></a><a class="lk-promo lk-promo-dark" href="#products"><div><h3>Чистота молочной системы</h3><span>К средствам →</span></div><?=lk_promo_photo('milk')?></a></div>
<?php lk_shelf('products','Хиты продаж',$products); lk_shelf('new','Лучшие новинки',array_reverse($products)); lk_shelf('deals','Успейте купить',$products); ?>
<section id="info" class="lk-section lk-empty"><h2>Покупателям</h2><p>Информация о доставке, оплате и возврате будет добавлена перед запуском магазина.</p></section>
</main><?php require $t . '/partials/footer.php'; ?></body></html>
