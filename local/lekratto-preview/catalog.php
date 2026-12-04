<?php
if (!defined('LEKRATTO_PREVIEW')) { http_response_code(404); exit; }
require __DIR__.'/sets/lib.php';
require __DIR__.'/storefront-titles.php';
require __DIR__.'/brands.php';
function lk_url($params=[]){return '/local/lekratto-preview/'.($params?'?'.http_build_query($params):'');}
function lk_real_photo($src,$class='lk-product-image',$alt=''){
    return $src?'<img class="'.lk_e($class).'" src="'.lk_e($src).'" alt="'.lk_e($alt).'" loading="lazy" decoding="async">':'<span class="lk-muted lk-no-photo">Фото уточняется</span>';
}
function lk_file($id){if (!$id) return ''; $s=CFile::GetPath((int)$id);return is_string($s)&&strpos($s,'/upload/')===0?$s:'';}
function lk_price($id){
    $base=CCatalogGroup::GetBaseGroup();
    if (!$base) return 'Цена уточняется';
    $p=CPrice::GetList([],['PRODUCT_ID'=>$id,'CATALOG_GROUP_ID'=>$base['ID']])->Fetch();
    if (!$p || (float)$p['PRICE']<=0) return 'Цена уточняется';
    return number_format((float)$p['PRICE'],2,',',' ').' '.($p['CURRENCY']==='RUB'?'₽':$p['CURRENCY']);
}
function lk_card($p){ ?>
<article class="lk-product" data-product-id="<?=$p['ID']?>"><a class="lk-product-art" href="<?=lk_e(lk_url(['product'=>$p['ID']]))?>"><?=lk_real_photo($p['PHOTO'],'lk-product-image',$p['NAME'])?></a><div class="lk-product-copy"><a href="<?=lk_e(lk_url(['product'=>$p['ID']]))?>"><strong><?=lk_e($p['NAME'])?></strong></a><span class="lk-price"><?=lk_e($p['PRICE_TEXT'])?></span><span class="lk-muted">Наличие уточняется</span><a class="lk-product-link" href="<?=lk_e(lk_url(['product'=>$p['ID']]))?>">Подробнее →</a></div></article>
<?php }
function lk_row($p){$p['NAME']=lk_storefront_name($p['NAME']);$p['ID']=(int)$p['ID'];$p['PHOTO']=lk_file($p['PREVIEW_PICTURE']?:$p['DETAIL_PICTURE']);$p['PRICE_TEXT']=lk_price($p['ID']);return $p;}
function lk_detail($p){ ?>
<section class="lk-section" id="products"><div class="lk-detail"><div><div class="lk-detail-main"><?=lk_real_photo($p['PHOTO'],'lk-product-image',$p['NAME'])?></div><div class="lk-detail-gallery"><?php foreach($p['GALLERY'] as $src):?><a href="<?=lk_e($src)?>"><?=lk_real_photo($src)?></a><?php endforeach;?></div></div><div><h1><?=lk_e($p['NAME'])?></h1><p class="lk-muted">Артикул: <?=lk_e($p['ARTICLE'])?></p><p class="lk-price"><?=lk_e($p['PRICE_TEXT'])?></p><p>Наличие уточняется. Оформление заказа пока недоступно.</p><a class="lk-catalog" href="<?=lk_e(lk_url(['catalog'=>1,'section'=>(int)$p['IBLOCK_SECTION_ID']]))?>">В раздел каталога</a></div></div><?php if(!empty($p['SET_COMPONENTS'])):?><h2>Состав набора</h2><ul><?php foreach($p['SET_COMPONENTS'] as $part):?><li><a href="<?=lk_e(lk_url(['product'=>$part['ID']]))?>"><?=lk_e($part['NAME'])?></a> × <?=$part['QTY']?></li><?php endforeach;?></ul><?php endif;?><h2>Описание</h2><p class="lk-description"><?=lk_e($p['DETAIL_TEXT'])?></p><h2>Характеристики</h2><dl class="lk-specs"><?php foreach($p['ATTRS'] as $name=>$value):?><dt><?=lk_e($name)?></dt><dd><?=lk_e(implode(', ',$value))?></dd><?php endforeach;?></dl></section>
<?php }
$catalogError=false;$categories=[];$allSections=[];$products=[];$detail=null;$total=0;$pages=1;$sectionName='';
$sectionId=max(0,(int)($_GET['section']??0));$productId=max(0,(int)($_GET['product']??0));$page=max(1,(int)($_GET['page']??1));
$q=is_string($_GET['q']??null)?trim(substr($_GET['q'],0,200)):'';
$setType=is_string($_GET['set_type']??null)?$_GET['set_type']:''; if(!isset(lks_types()[$setType])&&$setType!=='sets')$setType='';
$brand=is_string($_GET['brand']??null)?$_GET['brand']:'';if(!isset(lk_brand_names()[$brand]))$brand='';
$brandCounts=[];
$setsReady=false;
$browse=$setType!==''||$brand!==''||isset($_GET['catalog'])||$sectionId||$productId||$q!=='';
try {
    $_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
    define('NO_KEEP_STATISTIC',true);
    define('NOT_CHECK_PERMISSIONS',true);
    require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
    if (!\Bitrix\Main\Loader::includeModule('iblock')||!\Bitrix\Main\Loader::includeModule('catalog')) throw new RuntimeException('Modules missing');
    $b=CIBlock::GetList([],['TYPE'=>'lekratto_ozon','CODE'=>'ozon_670589','CHECK_PERMISSIONS'=>'N'])->Fetch();
    if (!$b) throw new RuntimeException('Catalog missing');
    $bid=(int)$b['ID'];$filter=['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N'];
    $brandInventory=lk_brand_inventory($bid);$brandCounts=$brandInventory['counts'];
    // Read-only demonstration of imported inactive products; never expose other blocks.
    $fields=['ID','IBLOCK_ID','IBLOCK_SECTION_ID','NAME','PREVIEW_PICTURE','DETAIL_PICTURE','DETAIL_TEXT'];
    // Flat storefront taxonomy; Ozon's original sections remain untouched.
    // Stable synthetic IDs are reserved for storefront links, not database writes.
    $groups=lks_groups();$setsReady=lks_ready($bid);
    $lookup=[];$sectionGroups=[];$groupSections=[];
    foreach($groups as $gid=>[$name,$types]) {
        foreach($types as $type) $lookup[$type]=$gid;
        $groupSections[$gid]=[];
    }
    $rs=CIBlockSection::GetList(['LEFT_MARGIN'=>'ASC'],$filter,false,['ID','NAME','XML_ID','DEPTH_LEVEL','IBLOCK_SECTION_ID']);
    while($s=$rs->Fetch()){
        $sid=(int)$s['ID'];
        if(strpos((string)$s['XML_ID'],'type_')!==0) continue;
        $gid=$lookup[$s['NAME']]??0;
        if(!$gid) { error_log('Lekratto unmapped Ozon type: '.$s['NAME']); continue; }
        $sectionGroups[$sid]=$gid;
        $groupSections[$gid][]=$sid;
    }
    // Redirect old leaf links logically to their corresponding storefront group.
    if(isset($sectionGroups[$sectionId])) $sectionId=$sectionGroups[$sectionId];
    foreach($groups as $gid=>[$name,$types]){
        $ids=$groupSections[$gid];
        $cat=['ID'=>$gid,'NAME'=>$name,'DEPTH_LEVEL'=>1,'IBLOCK_SECTION_ID'=>0,'PHOTO'=>''];
        if($ids){
            $p=CIBlockElement::GetList(['ID'=>'ASC'],$filter+['SECTION_ID'=>$ids,'INCLUDE_SUBSECTIONS'=>'N','!PREVIEW_PICTURE'=>false],false,['nTopCount'=>1],$fields)->Fetch();
            $cat['PHOTO']=$p?lk_file($p['PREVIEW_PICTURE']):'';
        }
        $categories[]=$cat;$allSections[]=$cat;
        if($sectionId===$gid) $sectionName=$name;
    }
    if ($productId) {
        $p=CIBlockElement::GetList([],$filter+['ID'=>$productId],false,false,$fields)->Fetch();
        if ($p) {
            $detail=lk_row($p);$detail['IBLOCK_SECTION_ID']=$sectionGroups[(int)$p['IBLOCK_SECTION_ID']]??0;$detail['GALLERY']=[];$detail['ATTRS']=[];$detail['ARTICLE']='';
            $props=CIBlockElement::GetProperty($bid,$productId,['sort'=>'asc'],[]);
            while($v=$props->Fetch()){
                if ($v['CODE']==='MORE_PHOTO' && ($src=lk_file($v['VALUE']))) $detail['GALLERY'][]=$src;
                if ($v['CODE']==='OZON_OFFER_ID') $detail['ARTICLE']=(string)$v['VALUE'];
                if (strpos($v['CODE'],'OZON_ATTR_')===0 && is_scalar($v['VALUE']) && (string)$v['VALUE']!=='') $detail['ATTRS'][$v['NAME']][]=(string)$v['VALUE'];
            }
            $detail['GALLERY']=array_unique($detail['GALLERY']);
            $detail['SET_COMPONENTS']=[];
            if($setsReady){$meta=lks_get($bid,$productId);$detail['SET_TYPE']=lks_type($meta);if(($meta['LK_SET_VERIFIED']??'')==='Y'&&($meta['LK_SET_SOURCE']??'')===lks_signature($p['NAME']))foreach(lks_items($meta) as $part){$component=lks_element($bid,(int)$part['id']);if($component)$detail['SET_COMPONENTS'][]=['ID'=>(int)$component['ID'],'NAME'=>lk_storefront_name($component['NAME']),'QTY'=>(int)$part['qty']];}}
        } else http_response_code(404);
    } else {
        if ($sectionId) { $ids=$groupSections[$sectionId]??[]; if($ids) $filter+=['SECTION_ID'=>$ids,'INCLUDE_SUBSECTIONS'=>'N']; else $filter['ID']=0; }
        if($setsReady&&$setType!=='')$filter=array_merge($filter,lks_type_filter($setType));
        if($brand!==''){
            $brandIds=$brandInventory['ids'][$brand]??[];
            if(isset($filter['ID']))$brandIds=array_values(array_intersect((array)$filter['ID'],$brandIds));
            $filter['ID']=$brandIds?:[-1];
        }
        if ($q!=='') $filter[]=['LOGIC'=>'OR','%NAME'=>$q,'%PROPERTY_OZON_OFFER_ID'=>$q];
        $total=(int)CIBlockElement::GetList([],$filter,[]);
        $pages=max(1,(int)ceil($total/24));$page=min($page,$pages);
        $rs=CIBlockElement::GetList(['ID'=>'ASC'],$filter,false,$browse?['nPageSize'=>24,'iNumPage'=>$page]:['nTopCount'=>14],$fields);
        while($p=$rs->Fetch()) $products[]=lk_row($p);
    }
} catch(Throwable $e){$catalogError=true;http_response_code(503);error_log('Lekratto preview catalog: '.$e->getMessage());}
