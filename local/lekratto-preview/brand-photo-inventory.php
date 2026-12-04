<?php
// CLI-only export of local product photo candidates, no database writes.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('LEKRATTO_PREVIEW',true);
define('NO_KEEP_STATISTIC',true);
define('NOT_CHECK_PERMISSIONS',true);
$_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
require __DIR__.'/brands.php';
if(!\Bitrix\Main\Loader::includeModule('iblock'))exit(1);
$b=CIBlock::GetList([],['TYPE'=>'lekratto_ozon','CODE'=>'ozon_670589','CHECK_PERMISSIONS'=>'N'])->Fetch();
if(!$b)exit(1);
$bid=(int)$b['ID'];$inv=lk_brand_inventory($bid);
foreach($inv['ids'] as $key=>$ids){
 if(in_array($key,['UNKNOWN','MULTIBRAND'],true))continue;
 $rs=CIBlockElement::GetList(['ID'=>'ASC'],['IBLOCK_ID'=>$bid,'ID'=>$ids,'CHECK_PERMISSIONS'=>'N'],false,false,['ID','NAME','PREVIEW_PICTURE','DETAIL_PICTURE']);
 while($p=$rs->Fetch()){
  $pics=[$p['DETAIL_PICTURE'],$p['PREVIEW_PICTURE']];
  $pr=CIBlockElement::GetProperty($bid,(int)$p['ID'],[],['CODE'=>'MORE_PHOTO']);
  while($v=$pr->Fetch())$pics[]=$v['VALUE'];
  $paths=[];
  foreach(array_unique(array_filter($pics)) as $id){
   $url=CFile::GetPath((int)$id);
   if(is_string($url)&&strpos($url,'/upload/')===0)$paths[]=$url;
  }
  if($paths)echo 'LK_PHOTO '.json_encode(['brand'=>$key,'id'=>(int)$p['ID'],'name'=>$p['NAME'],'photos'=>$paths],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
 }
}
