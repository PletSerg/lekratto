<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ob_start();
$_SERVER['DOCUMENT_ROOT']='/home/c/ct84415/lekratto/public_html';
define('NO_KEEP_STATISTIC',true);
define('NOT_CHECK_PERMISSIONS',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
if (!\Bitrix\Main\Loader::includeModule('iblock')) throw new RuntimeException('iblock missing');
$b=CIBlock::GetList([],['TYPE'=>'lekratto_ozon','CODE'=>'ozon_670589','CHECK_PERMISSIONS'=>'N'])->Fetch();
if (!$b) throw new RuntimeException('catalog missing');
$bid=(int)$b['ID'];
$rows=CIBlockElement::GetList(['IBLOCK_SECTION_ID'=>'ASC','ID'=>'ASC'],['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N'],false,false,['ID','IBLOCK_ID','NAME','IBLOCK_SECTION_ID','DETAIL_TEXT','PREVIEW_PICTURE','DETAIL_PICTURE']);
$groups=[];
while ($p=$rows->Fetch()) {
  $sid=(int)$p['IBLOCK_SECTION_ID'];
  if(count($groups[$sid]??[])<20) $groups[$sid][]=$p;
}
$selected=[];
for($i=0;$i<20 && count($selected)<20;$i++) foreach($groups as $g) {
  if(isset($g[$i]) && count($selected)<20) $selected[]=$g[$i];
}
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
  $out[]=['id'=>$id,'article'=>$article,'name'=>$p['NAME'],'category'=>$s['NAME']??'','description'=>strip_tags($p['DETAIL_TEXT']??''),'attributes'=>$attrs,'image'=>base64_encode(file_get_contents($file))];
}
if(count($out)!==20) throw new RuntimeException('Expected 20 products');
ob_end_clean();
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
