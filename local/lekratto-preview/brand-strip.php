<?php
if(!defined('LEKRATTO_PREVIEW')){http_response_code(404);exit;}
$brandOrder=['Le.krattO','Melitta','SATE','TOPPITS','BIOSTAL','TEA_COFFEE','MENGNA_ALINA','KONTINENTPAK','PrimaPack','PLAST_LIDER','CHUDASIKI'];
$brandLabels=lk_brand_names();
$logoDir=dirname(__DIR__).'/templates/lekratto/assets/brands';
?>
<section class="lk-section lk-brand-section" id="brands" aria-labelledby="lk-brands-heading">
<div class="lk-section-head"><h2 id="lk-brands-heading">Наши бренды</h2><a href="<?=lk_e(lk_url(['catalog'=>1]))?>">Все товары →</a></div>
<div class="lk-brand-grid">
<?php foreach($brandOrder as $key): if(empty($brandCounts[$key]))continue;
$label=$brandLabels[$key];$logo=strtolower(str_replace('.','-',$key));$file='';
foreach(['webp','png','svg'] as $ext)if(is_file($logoDir.'/'.$logo.'.'.$ext)){$file=$logo.'.'.$ext;break;}
?>
<a class="lk-brand-tile" data-brand="<?=lk_e($key)?>" href="<?=lk_e(lk_url(['catalog'=>1,'brand'=>$key]))?>" aria-label="<?=lk_e('Товары бренда '.$label)?>">
<span class="lk-brand-mark"><?php if($file):?><img src="/local/templates/lekratto/assets/brands/<?=lk_e($file)?>" alt="<?=lk_e($label)?>" width="144" height="52" loading="lazy" decoding="async"><?php else:?><span><?=lk_e($label)?></span><?php endif;?></span>
<small><?=(int)$brandCounts[$key]?> товаров</small></a>
<?php endforeach;?>
</div></section>
