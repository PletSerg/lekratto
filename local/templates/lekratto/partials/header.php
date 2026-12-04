<?php if (!defined('LEKRATTO_PREVIEW') && (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)) die(); ?>
<header class="lk-header"><div class="lk-top"><div class="lk-shell lk-top-inner"><span>Интернет-магазин</span><span>Доставка · Оплата · Контакты</span></div></div>
<div class="lk-shell lk-header-main"><a class="lk-logo" href="/local/lekratto-preview/">Lekratto<span>store</span></a><button type="button" class="lk-catalog" aria-expanded="false" aria-controls="lk-menu" data-catalog>☰ Каталог</button>
<form class="lk-search" role="search" method="get" action="/local/lekratto-preview/"><label class="lk-sr" for="lk-q">Поиск товаров</label><input id="lk-q" name="q" placeholder="Поиск по каталогу" type="search"><button type="submit">Найти</button></form>
<div class="lk-tools"><span>♡ Избранное</span><span>◉ Профиль</span><span>Корзина</span></div></div>
<div class="lk-mega-wrap lk-shell" id="lk-menu" hidden>
<nav class="lk-mega" aria-label="Категории каталога">
<div class="lk-mega-head"><strong>Каталог товаров</strong><a href="/local/lekratto-preview/?catalog=1">Все товары →</a><button type="button" class="lk-mega-close" data-catalog-close aria-label="Закрыть каталог">×</button></div>
<div class="lk-mega-grid">
<?php
$lkMenuIcons = [900001=>'coffee',900002=>'cook',900003=>'box',900004=>'thermos',900005=>'tea',900006=>'sock',900007=>'clean',900008=>'home'];
$lkMenuPaths = [
'coffee'=>'M3 7h14v7a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5z M17 8h2a3 3 0 0 1 0 6h-2 M2 22h19 M7 2v2 M12 2v2',
'cook'=>'M5 13a4 4 0 1 1 2-7 5 5 0 0 1 10 0 4 4 0 1 1 2 7v7H5z M5 16h14',
'box'=>'M3 7l9-4 9 4v14H3z M3 7l9 4 9-4 M12 11v10',
'thermos'=>'M8 3h8v4l2 3v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V10l2-3z M8 7h8 M6 13h12',
'tea'=>'M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z M17 10h2a3 3 0 0 1 0 6h-2 M2 22h20 M10 3v3',
'sock'=>'M8 3h9v10l-7 7a5 5 0 0 1-7-7l5-5z M8 6h9',
'clean'=>'M5 7h14l-1 14H6z M3 7h18 M9 7V3h6v4 M10 11v6 M14 11v6',
'home'=>'M2 11l10-8 10 8 M5 10v11h14V10 M10 21v-6h4v6'];
$lkMenuFallback=[900001=>'Кофе и уход за кофемашинами',900002=>'Кулинарные принадлежности',900003=>'Хранение и упаковка',900004=>'Термопосуда и товары для пикника',900005=>'Чай и сервировка',900006=>'Носки и аксессуары',900007=>'Хозяйственные товары',900008=>'Товары для дома и декор'];
$lkMenuItems=[];
foreach (($categories ?? []) as $lkCat) if(isset($lkMenuFallback[(int)$lkCat['ID']])) $lkMenuItems[(int)$lkCat['ID']]=$lkCat;
foreach($lkMenuFallback as $lkId=>$lkName):
$lkCat=$lkMenuItems[$lkId]??[];
$lkActive=(int)($sectionId??0)===$lkId;
?>
<a class="lk-mega-item" data-mega-category="<?=$lkId?>" href="/local/lekratto-preview/?section=<?=$lkId?>"<?=$lkActive?' aria-current="page"':''?>>
<span class="lk-mega-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?=$lkMenuPaths[$lkMenuIcons[$lkId]]?>"/></svg></span>
<span class="lk-mega-label"><?=htmlspecialchars($lkCat['NAME']??$lkName,ENT_QUOTES,'UTF-8')?></span><span class="lk-mega-arrow" aria-hidden="true">→</span></a>
<?php endforeach; ?>
</div><div class="lk-mega-foot">Lekratto · Всё для дома и кухни</div>
</nav></div>
<div class="lk-shell lk-nav"><a href="/local/lekratto-preview/?catalog=1">Категории</a><a href="/local/lekratto-preview/?catalog=1">Ассортимент</a><a href="/local/lekratto-preview/?catalog=1">Все товары</a><a href="#info">Покупателям</a></div></header>
