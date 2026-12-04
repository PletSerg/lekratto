<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ob_start();
$_SERVER['DOCUMENT_ROOT']='/home/c/ct84415/lekratto/public_html';
define('NO_KEEP_STATISTIC',true);
define('LEKRATTO_PREVIEW',true);
define('NOT_CHECK_PERMISSIONS',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
if (!\Bitrix\Main\Loader::includeModule('iblock')) throw new RuntimeException('iblock missing');
$b=CIBlock::GetList([],['TYPE'=>'lekratto_ozon','CODE'=>'ozon_670589','CHECK_PERMISSIONS'=>'N'])->Fetch();
if (!$b) throw new RuntimeException('catalog missing');
$bid=(int)$b['ID'];
require $_SERVER['DOCUMENT_ROOT'].'/local/lekratto-preview/sets/lib.php';
require $_SERVER['DOCUMENT_ROOT'].'/local/lekratto-preview/storefront-titles.php';
$ids=[];
foreach(lks_sections($bid) as $sid=>$s) if($s['group']===900001 && $s['name']==='Средство для чистки кофемашины') $ids[]=$sid;
if(!$ids) throw new RuntimeException('No coffee care sections');
$rows=CIBlockElement::GetList(['IBLOCK_SECTION_ID'=>'ASC','ID'=>'ASC'],['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N','SECTION_ID'=>$ids,'INCLUDE_SUBSECTIONS'=>'N'],false,false,['ID','IBLOCK_ID','NAME','IBLOCK_SECTION_ID','DETAIL_TEXT','PREVIEW_PICTURE','DETAIL_PICTURE']);
$selected=[];while($p=$rows->Fetch()) $selected[(int)$p['ID']]=$p;
$out=[];
foreach($selected as $p){
  $id=(int)$p['ID']; $photo=CFile::GetPath((int)($p['DETAIL_PICTURE']?:$p['PREVIEW_PICTURE']));
  $root=realpath($_SERVER['DOCUMENT_ROOT'].'/upload');
  $file=$photo?realpath($_SERVER['DOCUMENT_ROOT'].$photo):false;
  if(!$root||!$file||strpos($file,$root.'/')!==0||!is_file($file)||filesize($file)>20000000) throw new RuntimeException('Invalid photo for '.$id);
  $attrs=[];$article='';
  $rs=CIBlockElement::GetProperty($bid,$id,['sort'=>'asc'],[]);
  while($v=$rs->Fetch()){
    if($v['CODE']==='OZON_OFFER_ID') $article=(string)$v['VALUE'];
    if(strpos($v['CODE'],'OZON_ATTR_')===0 && is_scalar($v['VALUE']) && trim((string)$v['VALUE'])!=='') $attrs[$v['NAME']][]=(string)$v['VALUE'];
  }
  $s=CIBlockSection::GetByID((int)$p['IBLOCK_SECTION_ID'])->Fetch();
  $out[]=['id'=>$id,'article'=>$article,'name'=>lk_storefront_name($p['NAME']),'source_name'=>$p['NAME'],'category'=>$s['NAME']??'','description'=>strip_tags($p['DETAIL_TEXT']??''),'attributes'=>$attrs,'image'=>base64_encode(file_get_contents($file))];
}
if(!count($out)) throw new RuntimeException('Empty coffee care export');
ob_end_clean();
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
