<?php
// Lekratto brand navigation. Read-only: does not change imported Ozon records.
if (!defined('LEKRATTO_PREVIEW')) { http_response_code(404); exit; }
function lk_brand_names() {
    return ['TEA_COFFEE'=>'TEA & COFFEE','MENGNA_ALINA'=>'Mengna Alina','KONTINENTPAK'=>'КонтинентПак','PLAST_LIDER'=>'Пласт-Лидер','CHUDASIKI'=>'ЧУДАСИКИ','BIOSTAL'=>'BIOSTAL / Биосталь','Melitta'=>'Melitta','SATE'=>'SATE','TOPPITS'=>'TOPPITS','Le.krattO'=>'Le.krattO','PrimaPack'=>'PrimaPack','MULTIBRAND'=>'Несколько брендов','UNKNOWN'=>'Бренд не определён'];
}
function lk_detect_brands($name) {
    $patterns=[
        'BIOSTAL'=>'~biostal~iu',
        'Melitta'=>'~melitta~iu',
        'SATE'=>'~\\bSATE\\b~iu',
        'TOPPITS'=>'~toppits~iu',
        'Le.krattO'=>'~le\\.kratto~iu',
        'PrimaPack'=>'~primapack|примапак~iu',
        
        
    ];
    $found=[];
    foreach($patterns as $brand=>$regex) if(preg_match($regex,(string)$name)) $found[]=$brand;
    return $found;
}
function lk_brand_key($name) {
    $found=lk_detect_brands($name);
    return count($found)>1?'MULTIBRAND':($found[0]??'UNKNOWN');
}
function lk_brand_normalize($value) {
    $v=mb_strtolower(trim((string)$value),'UTF-8');
    $map=['биосталь'=>'BIOSTAL','biostal'=>'BIOSTAL','tea & coffee'=>'TEA_COFFEE','mengna alina'=>'MENGNA_ALINA','континентпак'=>'KONTINENTPAK','пласт-лидер'=>'PLAST_LIDER','чудасики'=>'CHUDASIKI','melitta'=>'Melitta','toppits'=>'TOPPITS','le.kratto'=>'Le.krattO','sate'=>'SATE','primapack'=>'PrimaPack','примапак'=>'PrimaPack'];
    return $map[$v]??'UNKNOWN';
}
function lk_brand_inventory($bid) {
    $ids=[];$counts=array_fill_keys(array_keys(lk_brand_names()),0);
    $rows=CIBlockElement::GetList(['ID'=>'ASC'],['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N'],false,false,['ID','NAME']);
    $products=[];while($p=$rows->Fetch())$products[(int)$p['ID']]=$p;
    $props=[];
    if($products)CIBlockElement::GetPropertyValuesArray($props,$bid,['ID'=>array_keys($products)],['CODE'=>['OZON_ATTR_85','OZON_ATTR_31']]);
    foreach($products as $id=>$p){
        $raw=[];foreach(['OZON_ATTR_85','OZON_ATTR_31'] as $code)foreach((array)($props[$id][$code]['VALUE']??[]) as $v)if(is_scalar($v)&&trim((string)$v)!=='')$raw[]=(string)$v;
        $keys=array_values(array_unique(array_map('lk_brand_normalize',$raw)));
        $brand=$raw?(count($keys)>1?'MULTIBRAND':$keys[0]):lk_brand_key($p['NAME']);
        if(!isset($counts[$brand]))$brand='UNKNOWN';
        $counts[$brand]++;
        $ids[$brand][]=(int)$p['ID'];
    }
    return ['ids'=>$ids,'counts'=>$counts];
}
