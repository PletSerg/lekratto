<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('LEKRATTO_SETS',true);
$_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,3);
define('NO_KEEP_STATISTIC',true);define('NOT_CHECK_PERMISSIONS',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
require __DIR__.'/lib.php';
try{
 $bid=lks_block();$seed=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);
 $sections=lks_sections($bid);
 foreach(lks_properties() as $code=>$name){
  $p=CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>$code])->Fetch();
  if(!$p){$o=new CIBlockProperty;if(!$o->Add(['IBLOCK_ID'=>$bid,'CODE'=>$code,'NAME'=>$name,'PROPERTY_TYPE'=>'S','MULTIPLE'=>'N','ACTIVE'=>'Y']))throw new RuntimeException('Cannot create '.$code);}
  elseif($p['PROPERTY_TYPE']!=='S'||$p['MULTIPLE']!=='N')throw new RuntimeException('Unexpected property schema '.$code);
 }
 $counts=array_fill_keys(array_keys(lks_types()),0);$changed=0;$kept=0;
 $rs=CIBlockElement::GetList(['ID'=>'ASC'],lks_filter($bid),false,false,['ID','NAME','IBLOCK_SECTION_ID']);
 while($row=$rs->Fetch()){
  $id=(int)$row['ID'];$p=lks_get($bid,$id);$signature=lks_signature($row['NAME']);
  if(($p['LK_SET_REVIEWED']??'')==='Y'||(($p['LK_SET_SOURCE']??'')===$signature&&isset(lks_types()[$p['LK_PRODUCT_TYPE']??'']))){$kept++;$type=lks_type($p);}
  else{
   $leaf=$sections[(int)$row['IBLOCK_SECTION_ID']]['name']??'';
   $type=$seed[$leaf][$row['NAME']]??'UNCLASSIFIED';
   // Never replace manual links, but flag changed unreviewed records.
   CIBlockElement::SetPropertyValuesEx($id,$bid,['LK_PRODUCT_TYPE'=>$type,'LK_SET_SOURCE'=>$signature,'LK_SET_VERIFIED'=>'N','LK_SET_REVIEWED'=>'N']);
   $read=lks_get($bid,$id);
   if(lks_type($read)!==$type||($read['LK_SET_SOURCE']??'')!==$signature)throw new RuntimeException('Classification write verification failed: '.$id);
   $changed++;
  }
  $counts[$type]++;
 }
 echo 'Product Sets: '.json_encode($counts,JSON_UNESCAPED_UNICODE).' total='.array_sum($counts).' updated='.$changed.' preserved='.$kept.PHP_EOL;
 if(!array_sum($counts))throw new RuntimeException('Empty catalog');
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
