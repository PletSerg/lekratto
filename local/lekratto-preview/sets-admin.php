<?php
define('LEKRATTO_SETS',true);
define('NO_KEEP_STATISTIC',true);
$_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
global $USER,$APPLICATION;
if(!is_object($USER)||!$USER->IsAdmin()){http_response_code(403);exit('Доступ только администратору Битрикс');}
header('Content-Type: text/html; charset=UTF-8');header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: no-store');
require __DIR__.'/sets/lib.php';
$bid=lks_block();if(!lks_ready($bid)){http_response_code(503);exit('Product Sets ещё не установлен');}
$types=lks_types();$groups=lks_groups();$sections=lks_sections($bid);$error='';
$id=max(0,(int)($_GET['id']??0));$item=$id?lks_element($bid,$id):null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!check_bitrix_sessid())throw new RuntimeException('Сессия истекла. Обновите страницу.');
  $id=(int)($_POST['id']??0);$item=lks_element($bid,$id);if(!$item)throw new RuntimeException('Товар не найден');
  $type=(string)($_POST['type']??'');if(!isset($types[$type]))throw new RuntimeException('Недопустимый тип');
  $items=[];$raw=trim((string)($_POST['components']??''));
  if(strlen($raw)>8000)throw new RuntimeException('Слишком длинный состав');
  foreach(preg_split('/\R/u',$raw,-1,PREG_SPLIT_NO_EMPTY) as $line){
   if(!preg_match('/^\s*(\d+)\s*[:;]\s*(\d+)\s*$/D',$line,$m))throw new RuntimeException('Формат строки: ID:количество');
   $cid=(int)$m[1];$qty=(int)$m[2];
   if($cid===$id||$qty<1||$qty>10000||isset($items[$cid])||!lks_element($bid,$cid))throw new RuntimeException('Некорректный компонент '.$cid);
   if(lks_type(lks_get($bid,$cid))!=='SINGLE')throw new RuntimeException('Компонент должен быть одиночным товаром: '.$cid);
   $items[$cid]=['id'=>$cid,'qty'=>$qty];
  }
  if(in_array($type,['SINGLE','UNCLASSIFIED'],true)&&$items)throw new RuntimeException('Для данного типа состав не сохраняется');
  $verified=isset($_POST['verified'])&&$type!=='SINGLE';
  if($verified&&(!$items||$type==='UNCLASSIFIED'))throw new RuntimeException('Для подтверждения нужен состав');
  if($verified&&$type==='MULTIPACK'&&(count($items)!==1||reset($items)['qty']<2))throw new RuntimeException('Мультиупаковка: один компонент, количество не менее двух');
  if($verified&&in_array($type,['BUNDLE','ASSORTMENT'],true)&&count($items)<2)throw new RuntimeException('Нужны минимум два разных компонента');
  // A product already referenced as a component must remain a single item.
  if($type!=='SINGLE'){
   $rs=CIBlockElement::GetList([],lks_filter($bid)+['!PROPERTY_LK_SET_ITEMS'=>false],false,false,['ID','PROPERTY_LK_SET_ITEMS']);
   while($p=$rs->Fetch())foreach(json_decode($p['PROPERTY_LK_SET_ITEMS_VALUE']??'[]',true)?:[] as $ref)if((int)($ref['id']??0)===$id)throw new RuntimeException('Товар используется как компонент набора '.$p['ID']);
  }
  $values=['LK_PRODUCT_TYPE'=>$type,'LK_SET_ITEMS'=>json_encode(array_values($items),JSON_THROW_ON_ERROR),'LK_SET_VERIFIED'=>$verified?'Y':'N','LK_SET_REVIEWED'=>'Y','LK_SET_SOURCE'=>lks_signature($item['NAME'])];
  CIBlockElement::SetPropertyValuesEx($id,$bid,$values);
  $saved=lks_get($bid,$id);foreach($values as $code=>$value)if(($saved[$code]??'')!==$value)throw new RuntimeException('Не удалось проверить сохранение '.$code);
  LocalRedirect('/local/lekratto-preview/sets-admin.php?id='.$id.'&saved=1');
 }catch(Throwable $e){$error=$e->getMessage();}
}
$filter=lks_filter($bid);$group=(int)($_GET['group']??0);$type=(string)($_GET['type']??'');$q=trim(substr((string)($_GET['q']??''),0,200));
if(isset($groups[$group])){$ids=[];foreach($sections as $sid=>$s)if($s['group']===$group)$ids[]=$sid;if($ids)$filter+=['SECTION_ID'=>$ids,'INCLUDE_SUBSECTIONS'=>'N'];else $filter['ID']=-1;}
if($q!=='')$filter['%NAME']=$q;
$counts=[];foreach($types as $k=>$label)$counts[$k]=(int)CIBlockElement::GetList([] ,array_merge($filter,lks_type_filter($k)),[]);
$total=(int)CIBlockElement::GetList([], $filter,[]);
$listFilter=array_merge($filter,lks_type_filter($type));
$rows=[];$rs=CIBlockElement::GetList(['ID'=>'ASC'],$listFilter,false,['nPageSize'=>40,'iNumPage'=>max(1,(int)($_GET['page']??1))],['ID','NAME','IBLOCK_SECTION_ID','PROPERTY_LK_PRODUCT_TYPE','PROPERTY_LK_SET_VERIFIED','PROPERTY_LK_SET_REVIEWED','PROPERTY_LK_SET_ITEMS']);
while($p=$rs->Fetch())$rows[]=$p;
$page=(int)$rs->NavPageNomer;$pages=(int)$rs->NavPageCount;
$props=$item?lks_get($bid,$id):[];$components=[];foreach(lks_items($props) as $c)$components[]=(int)$c['id'].':'.(int)$c['qty'];
$singles=[];if($item){
 $r=CIBlockElement::GetList(['NAME'=>'ASC'],lks_filter($bid)+lks_type_filter('SINGLE'),false,false,['ID','NAME']);
 while($p=$r->Fetch())if((int)$p['ID']!==$id)$singles[]=$p;
}
function lks_admin_url($p=[]){return '/local/lekratto-preview/sets-admin.php?'.http_build_query($p);}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Lekratto Product Sets v1.0</title><link rel="stylesheet" href="/local/templates/lekratto/template_styles.css"><style>
body{background:#fffaf0}.sets-shell{max-width:1450px;margin:auto;padding:24px}.sets-box{background:#fff;border:1px solid #eadcbb;border-radius:12px;padding:18px;margin:16px 0}.sets-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}.sets-stats a{background:#fff1c1;border-radius:9px;padding:12px;display:block}.sets-stats b{display:block;font-size:28px}.sets-table{width:100%;border-collapse:collapse;font-size:14px}.sets-table td,.sets-table th{text-align:left;padding:10px;border-bottom:1px solid #eadcbb}.sets-scroll{overflow-x:auto}.sets-box input,.sets-box select,.sets-box textarea{padding:9px;border:1px solid #d8c9a6;border-radius:6px;max-width:100%}.sets-box label{display:block;margin:8px 0}.sets-box textarea{width:100%;min-height:100px}.sets-form{display:flex;flex-wrap:wrap;gap:10px;align-items:end}.sets-form label{margin:0}.sets-alert{padding:12px;background:#fff1c1;border-left:4px solid #c9141c}.sets-link{color:#c9141c;text-decoration:underline}.sets-picker{max-width:100%;width:100%}
</style></head><body><main class="sets-shell"><p><a class="sets-link" href="/bitrix/admin/">← Администрирование Битрикс</a> · <a class="sets-link" href="/local/lekratto-preview/">Витрина</a></p><h1>Lekratto Product Sets <small>v1.0</small></h1><p>Классификация, комплектация и ручная верификация. Всего по текущему фильтру: <strong><?=$total?></strong></p>
<?php if($error):?><p class="sets-alert" role="alert"><?=lks_e($error)?></p><?php elseif(isset($_GET['saved'])):?><p role="status">Изменения сохранены.</p><?php endif;?>
<div class="sets-stats"><?php foreach($types as $k=>$label):?><a href="<?=lks_e(lks_admin_url(['type'=>$k,'group'=>$group,'q'=>$q]))?>"><b><?=$counts[$k]?></b><?=lks_e($label)?></a><?php endforeach;?></div>
<?php if($item):?><section class="sets-box"><h2>#<?=$id?> <?=lks_e($item['NAME'])?></h2><p><a class="sets-link" href="/local/lekratto-preview/?product=<?=$id?>">Карточка товара</a> · <a class="sets-link" href="/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=<?=$bid?>&amp;type=lekratto_ozon&amp;ID=<?=$id?>&amp;lang=ru">Характеристики и фото в Битрикс</a></p>
<?php if(($props['LK_SET_SOURCE']??'')!==lks_signature($item['NAME'])):?><p class="sets-alert">Название изменилось после классификации — перепроверьте состав.</p><?php endif;?>
<details><summary>Описание товара</summary><p style="white-space:pre-wrap"><?=lks_e($item['DETAIL_TEXT'])?></p></details>
<form method="post"><?=bitrix_sessid_post()?><input type="hidden" name="id" value="<?=$id?>"><label>Тип <select name="type"><?php foreach($types as $k=>$label):?><option value="<?=$k?>" <?=$k===lks_type($props)?'selected':''?>><?=lks_e($label)?></option><?php endforeach;?></select></label>
<label for="component-pick">Поиск одиночного товара по названию или ID</label><input id="component-pick" class="sets-picker" list="component-options" placeholder="Начните вводить название или ID"><datalist id="component-options"><?php foreach($singles as $p):?><option value="<?=lks_e($p['ID'].' — '.$p['NAME'])?>"></option><?php endforeach;?></datalist>
<label>Количество <input id="component-qty" type="number" min="1" max="10000" value="1"></label><button type="button" id="component-add">Добавить компонент</button>
<label>Состав (ID:количество, каждая позиция с новой строки)<textarea name="components" id="component-lines"><?=lks_e(implode("\n",$components))?></textarea></label>
<?php foreach(lks_items($props) as $c):$cp=lks_element($bid,(int)$c['id']);?><p><?=lks_e($cp['NAME']??'Компонент не найден')?> × <?= (int)$c['qty']?></p><?php endforeach;?>
<label><input type="checkbox" name="verified" <?=($props['LK_SET_VERIFIED']??'')==='Y'?'checked':''?>> Состав проверен по фактической комплектации</label><button class="lk-catalog" type="submit">Сохранить классификацию и состав</button></form></section>
<script>document.getElementById('component-add').addEventListener('click',()=>{const m=document.getElementById('component-pick').value.match(/^(\d+)(?:\s|$)/),q=Number(document.getElementById('component-qty').value),t=document.getElementById('component-lines');if(m&&Number.isInteger(q)&&q>0&&q<=10000)t.value+=(t.value.trim()?'\n':'')+m[1]+':'+q;});</script><?php endif;?>
<section class="sets-box"><form class="sets-form" method="get"><label>Категория <select name="group"><option value="0">Все</option><?php foreach($groups as $k=>$g):?><option value="<?=$k?>" <?=$group===$k?'selected':''?>><?=lks_e($g[0])?></option><?php endforeach;?></select></label><label>Тип <select name="type"><option value="">Все</option><?php foreach($types as $k=>$label):?><option value="<?=$k?>" <?=$type===$k?'selected':''?>><?=lks_e($label)?></option><?php endforeach;?></select></label><label>Название <input name="q" value="<?=lks_e($q)?>"></label><button class="lk-catalog">Найти</button></form><div class="sets-scroll"><table class="sets-table"><thead><tr><th>ID</th><th>Товар</th><th>Категория</th><th>Тип</th><th>Проверка</th></tr></thead><tbody><?php foreach($rows as $p):$gid=$sections[(int)$p['IBLOCK_SECTION_ID']]['group']??0;?><tr><td><?=$p['ID']?></td><td><a class="sets-link" href="<?=lks_e(lks_admin_url(['id'=>$p['ID'],'group'=>$group,'type'=>$type,'q'=>$q,'page'=>$page]))?>"><?=lks_e($p['NAME'])?></a></td><td><?=lks_e($groups[$gid][0]??'Не определена')?></td><td><?=lks_e($types[$p['PROPERTY_LK_PRODUCT_TYPE_VALUE']]??$types['UNCLASSIFIED'])?></td><td><?=($p['PROPERTY_LK_SET_VERIFIED_VALUE']??'')==='Y'?'Состав проверен':((($p['PROPERTY_LK_SET_REVIEWED_VALUE']??'')==='Y')?'Тип проверен':'На проверку')?></td></tr><?php endforeach;?></tbody></table></div><nav class="lk-pages"><?php if($page>1):?><a href="<?=lks_e(lks_admin_url(['group'=>$group,'type'=>$type,'q'=>$q,'page'=>$page-1]))?>">← Назад</a><?php endif;?><?=$page?> / <?=max(1,$pages)?><?php if($page<$pages):?><a href="<?=lks_e(lks_admin_url(['group'=>$group,'type'=>$type,'q'=>$q,'page'=>$page+1]))?>">Далее →</a><?php endif;?></nav></section></main></body></html>
