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
 // Conservative automatic links: only explicit pack counts with a unique exact-name match.
 // Links are proposals, never verified automatically.
 $singles=[];$multipacks=[];
 $rs=CIBlockElement::GetList(['ID'=>'ASC'],lks_filter($bid),false,false,['ID','NAME','IBLOCK_SECTION_ID','PROPERTY_LK_PRODUCT_TYPE','PROPERTY_LK_SET_ITEMS','PROPERTY_LK_SET_REVIEWED']);
 $norm=function($v){return mb_strtolower(trim(preg_replace('/[\s,.]+/u',' ',$v)),'UTF-8');};
 while($row=$rs->Fetch()){
  $type=$row['PROPERTY_LK_PRODUCT_TYPE_VALUE']??'';
  if($type==='SINGLE')$singles[(int)$row['IBLOCK_SECTION_ID']][$norm($row['NAME'])][]=(int)$row['ID'];
  elseif($type==='MULTIPACK'&&($row['PROPERTY_LK_SET_REVIEWED_VALUE']??'')!=='Y'&&empty($row['PROPERTY_LK_SET_ITEMS_VALUE']))$multipacks[]=$row;
 }
 $linked=0;
 foreach($multipacks as $row){
  if(!preg_match('/^(.*?)[, ]+([2-9]|[1-9][0-9]) упаков(?:ки|ок)[.]?$/u',$row['NAME'],$m))continue;
  $ids=$singles[(int)$row['IBLOCK_SECTION_ID']][$norm($m[1])]??[];
  if(count($ids)!==1)continue;
  $value=json_encode([['id'=>$ids[0],'qty'=>(int)$m[2]]],JSON_THROW_ON_ERROR);
  CIBlockElement::SetPropertyValuesEx((int)$row['ID'],$bid,['LK_SET_ITEMS'=>$value,'LK_SET_VERIFIED'=>'N']);
  $read=lks_get($bid,(int)$row['ID']);
  if(($read['LK_SET_ITEMS']??'')!==$value)throw new RuntimeException('Component link write verification failed');
  $linked++;
 }
 echo 'Product Sets automatic unverified component links: '.$linked.PHP_EOL;
 echo 'Product Sets: '.json_encode($counts,JSON_UNESCAPED_UNICODE).' total='.array_sum($counts).' updated='.$changed.' preserved='.$kept.PHP_EOL;
 if(!array_sum($counts))throw new RuntimeException('Empty catalog');
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
