<?php
if (!defined('LEKRATTO_SETS') && !defined('LEKRATTO_PREVIEW')) { http_response_code(404); exit; }
function lks_types(){return ['SINGLE'=>'Одиночный товар','MULTIPACK'=>'Мультиупаковка','BUNDLE'=>'Комбинированный набор','ASSORTMENT'=>'Ассорти','UNCLASSIFIED'=>'Требует проверки'];}
function lks_groups(){return [
900001=>['Кофе и уход за кофемашинами',['Средство для чистки кофемашины','Фильтр для чая, кофе']],
900002=>['Кулинарные принадлежности',['Бумага пищевая','Пленка пищевая','Пакет, мешок для приготовления','Фольга пищевая','Форма для льда, конфет','Шпажки для канапе','Шампур','Емкость мерная','Форма для запекания, выпечки']],
900003=>['Хранение и упаковка',['Пакеты фасовочные','Пакет для продуктов','Контейнер для специй с разделителями','Ящик для хранения','Банка для продуктов']],
900004=>['Термопосуда и товары для пикника',['Термос','Термокружка','Аккумулятор холода','Термосумка']],
900005=>['Чай и сервировка',['Чашка','Чайник заварочный','Подставка для подогрева чайника','Ситечко для заваривания чая']],
900006=>['Носки и аксессуары',['Носки']],
900007=>['Хозяйственные товары',['Мешки для мусора']],
900008=>['Товары для дома и декор',['Свеча']]];}
function lks_block(){
 if (!\Bitrix\Main\Loader::includeModule('iblock')) throw new RuntimeException('Iblock unavailable');
 $b=CIBlock::GetList([],['TYPE'=>'lekratto_ozon','CODE'=>'ozon_670589','CHECK_PERMISSIONS'=>'N'])->Fetch();
 if(!$b) throw new RuntimeException('Catalog unavailable');
 return (int)$b['ID'];
}
function lks_filter($bid){return ['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N'];}
function lks_properties(){return ['LK_PRODUCT_TYPE'=>'Тип товарной позиции','LK_SET_ITEMS'=>'Состав набора JSON','LK_SET_VERIFIED'=>'Состав проверен','LK_SET_REVIEWED'=>'Классификация проверена','LK_SET_SOURCE'=>'Название на момент классификации'];}
function lks_ready($bid){return (bool)CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>'LK_PRODUCT_TYPE'])->Fetch();}
function lks_sections($bid){
 $lookup=[];foreach(lks_groups() as $gid=>[$name,$types])foreach($types as $t)$lookup[$t]=$gid;
 $out=[];$rs=CIBlockSection::GetList([],lks_filter($bid),false,['ID','NAME','XML_ID']);
 while($s=$rs->Fetch())if(strpos((string)$s['XML_ID'],'type_')===0)$out[(int)$s['ID']]=['name'=>$s['NAME'],'group'=>$lookup[$s['NAME']]??0];
 return $out;
}
function lks_get($bid,$id){
 $out=[];$rs=CIBlockElement::GetProperty($bid,$id,[],[]);
 while($p=$rs->Fetch())if(isset(lks_properties()[$p['CODE']]))$out[$p['CODE']]=(string)$p['VALUE'];
 return $out;
}
function lks_type($p){$t=$p['LK_PRODUCT_TYPE']??'';return isset(lks_types()[$t])?$t:'UNCLASSIFIED';}
function lks_type_filter($type){
 if($type==='sets')return ['PROPERTY_LK_PRODUCT_TYPE'=>['MULTIPACK','BUNDLE','ASSORTMENT']];
 // Legacy CIBlock filters cannot express two values for the same property as duplicate PHP keys.
 // Resolve missing and explicitly unclassified products by ID, scoped to the Ozon iblock.
 if($type==='UNCLASSIFIED'){
  $bid=lks_block();$ids=[];
  $rs=CIBlockElement::GetList([],lks_filter($bid),false,false,['ID','PROPERTY_LK_PRODUCT_TYPE']);
  while($row=$rs->Fetch())if(!isset(lks_types()[$row['PROPERTY_LK_PRODUCT_TYPE_VALUE']??''])||$row['PROPERTY_LK_PRODUCT_TYPE_VALUE']==='UNCLASSIFIED')$ids[]=(int)$row['ID'];
  return ['ID'=>$ids?:[-1]];
 }
 return isset(lks_types()[$type])?['PROPERTY_LK_PRODUCT_TYPE'=>$type]:[];
}
function lks_element($bid,$id){return CIBlockElement::GetList([],lks_filter($bid)+['ID'=>$id],false,false,['ID','NAME','IBLOCK_SECTION_ID','DETAIL_TEXT','XML_ID'])->Fetch();}
function lks_items($props){$a=json_decode($props['LK_SET_ITEMS']??'[]',true);return is_array($a)?$a:[];}
function lks_signature($name){return hash('sha256',$name);}
function lks_e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
