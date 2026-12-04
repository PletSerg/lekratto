<?php
define('LEKRATTO_PREVIEW', true);
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/html; charset=UTF-8');
$t = dirname(__DIR__) . '/templates/lekratto';
$css = '/local/templates/lekratto/template_styles.css?v=' . filemtime($t . '/template_styles.css');
function lk_e($s){return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
require __DIR__.'/catalog.php';
function lk_image($file,$class,$width,$height){
 return '<img class="'.lk_e($class).'" src="/local/templates/lekratto/assets/photos/'.lk_e($file).'?v=3" alt="" width="'.$width.'" height="'.$height.'" loading="lazy" decoding="async">';
}
function lk_photo($index){
 $names=['tabs','descale','milk','kit','filter','auto','portafilter','oils','accessories','all'];
 return lk_image('category-'.($names[(int)$index]??'all').'-hd.webp','lk-category-image',800,400);
}
function lk_promo_photo($kind){
 return lk_image('promo-'.$kind.'-hd.webp','lk-promo-hd',1000,500);
}
function lk_shelf($id,$title,$items,$compact=false){ ?>
<section class="lk-section" id="<?=lk_e($id)?>"><div class="lk-section-head"><h2><?=lk_e($title)?></h2><a href="#categories">В каталог →</a></div>
<div class="lk-shelf <?= $compact?'lk-shelf-compact':''?>" tabindex="0" aria-label="<?=lk_e($title)?>">
<?php foreach($items as $item): lk_card($item); endforeach; ?>
</div></section><?php }
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lekratto — уход за кофемашинами</title><link rel="stylesheet" href="<?=lk_e($css)?>"><script defer src="/local/templates/lekratto/assets/store.js?v=<?=filemtime($t . '/assets/store.js')?>"></script></head><body><?php require $t . '/partials/header.php'; ?>
<main id="main" class="lk-shell lk-main lk-home">
<p class="lk-notice">Предпросмотр шаблона · реальный каталог Lekratto · наличие уточняется, покупки пока недоступны</p><p id="lk-search-status" role="status"></p><?php if ($catalogError): ?><p role="alert">Каталог временно недоступен.</p><?php endif; ?>
<?php if (!$browse && !$detail): ?><div class="lk-home-hero"><section class="lk-banner lk-home-banner"><div class="lk-banner-copy"><span class="lk-tag">LEKRATTO · SUPER CLEAN</span><h1>SUPER <span>CLEAN TABS</span></h1><p class="lk-hero-subtitle">Таблетки для удаления кофейных масел</p><p>Уход за кофемашиной и чистота в каждой чашке.</p><a class="lk-catalog" href="#categories">Перейти в каталог →</a></div><div class="lk-hero-art"><img src="/local/templates/lekratto/assets/photos/hero-hd.webp?v=3" alt="Демонстрационная композиция с упаковкой SUPER CLEAN TABS, таблетками и кофемашиной" width="2048" height="768" fetchpriority="high"></div></section><a class="lk-hero-aside" href="#products"><span>УХОД ЗА КОФЕМАШИНОЙ</span><strong>Чистота<br>в деталях</strong><img class="lk-care-hd" src="/local/templates/lekratto/assets/photos/care-hd.webp?v=3" alt="Средства для комплексного ухода" width="1586" height="992"><small>Смотреть средства →</small></a></div>
<?php if(!$catalogError): require __DIR__.'/brand-strip.php'; endif; ?>
<?php lk_shelf('offers','Средства для ухода',array_slice($products,0,4),true); ?>
<section class="lk-section" id="categories"><div class="lk-section-head"><h2>Популярные категории</h2><span class="lk-muted"><?=count($categories)?> разделов</span></div><div class="lk-category-grid"><?php foreach($categories as $cat):?><a class="lk-category" href="<?=lk_e(lk_url(['section'=>$cat['ID']]))?>"><?=lk_real_photo($cat['PHOTO'],'lk-category-image')?><strong><?=lk_e($cat['NAME'])?></strong></a><?php endforeach;?></div></section>
<div class="lk-promos lk-promos-wide"><a href="#products" class="lk-promo lk-promo-dark"><div><small>LEKRATTO</small><h2>Уход за техникой<br>без лишних хлопот</h2><span>В каталог →</span></div><?=lk_promo_photo('care')?></a><a href="#info" class="lk-promo lk-promo-cream"><div><small>ПОЛЕЗНО ЗНАТЬ</small><h2>Как ухаживать<br>за кофемашиной</h2><span>Подробнее →</span></div><?=lk_promo_photo('guide')?></a></div>
<div class="lk-promos lk-promos-small"><a class="lk-promo lk-promo-cream" href="#products"><div><h3>Удаление кофейных масел</h3><span>К средствам →</span></div><?=lk_promo_photo('oils')?></a><a class="lk-promo lk-promo-red" href="#products"><div><h3>Защита от накипи</h3><span>К средствам →</span></div><?=lk_promo_photo('descale')?></a><a class="lk-promo lk-promo-dark" href="#products"><div><h3>Чистота молочной системы</h3><span>К средствам →</span></div><?=lk_promo_photo('milk')?></a></div>
<?php lk_shelf('products','Товары каталога',array_slice($products,4,5)); lk_shelf('new','Ещё из ассортимента',array_slice($products,9,5)); ?>
<p><a class="lk-catalog" href="<?=lk_e(lk_url(['catalog'=>1]))?>">Весь каталог →</a></p>
<?php else: ?>
<a href="/local/lekratto-preview/">← Главная</a>
<?php if ($detail): lk_detail($detail); elseif ($productId): ?><h1>Товар не найден</h1><?php else: ?>
<section id="categories" class="lk-section"><h1><?=lk_e($sectionName ?: ($brand!==''?(lk_brand_names()[$brand]??'Каталог'):($q!==''?'Результаты поиска':'Каталог')))?></h1>
<form method="get" action="/local/lekratto-preview/" class="lk-filter"><input type="hidden" name="catalog" value="1"><label>Категория <select name="section"><option value="0">Все категории</option><?php foreach($allSections as $cat):?><option value="<?=$cat['ID']?>" <?=$sectionId===$cat['ID']?'selected':''?>><?=lk_e(str_repeat('— ',max(0,$cat['DEPTH_LEVEL']-1)).$cat['NAME'])?></option><?php endforeach;?></select></label><?php if($setsReady):?><label>Тип товара <select name="set_type"><option value="">Все товары</option><option value="sets" <?=$setType==='sets'?'selected':''?>>Все наборы и комплекты</option><?php foreach(lks_types() as $k=>$label):?><option value="<?=$k?>" <?=$setType===$k?'selected':''?>><?=lk_e($label)?></option><?php endforeach;?></select></label><?php endif;?><label>Бренд <select name="brand"><option value="">Все бренды</option><?php foreach(lk_brand_names() as $key=>$name):?><option value="<?=lk_e($key)?>" <?=$brand===$key?'selected':''?>><?=lk_e($name)?> (<?=(int)($brandCounts[$key]??0)?>)</option><?php endforeach;?></select></label><label>Поиск <input name="q" value="<?=lk_e($q)?>"></label><button class="lk-catalog">Показать</button></form>
<p class="lk-muted">Найдено: <?=$total?></p><div id="products" class="lk-catalog-grid"><?php foreach($products as $item) lk_card($item); ?></div>
<?php if (!$products): ?><p>Товары не найдены.</p><?php endif;?>
<nav class="lk-pages" aria-label="Страницы каталога"><?php if($page>1):?><a href="<?=lk_e(lk_url(['catalog'=>1,'section'=>$sectionId,'q'=>$q,'set_type'=>$setType,'brand'=>$brand,'page'=>$page-1]))?>">← Назад</a><?php endif;?> <span><?=$page?> / <?=$pages?></span> <?php if($page<$pages):?><a href="<?=lk_e(lk_url(['catalog'=>1,'section'=>$sectionId,'q'=>$q,'set_type'=>$setType,'brand'=>$brand,'page'=>$page+1]))?>">Далее →</a><?php endif;?></nav></section>
<?php endif; endif; ?>
<section id="info" class="lk-section lk-empty"><h2>Покупателям</h2><p>Информация о доставке, оплате и возврате будет добавлена перед запуском магазина.</p></section>
</main><?php require $t . '/partials/footer.php'; ?></body></html>
