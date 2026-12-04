<?php
// Lekratto brand navigation. Read-only: does not change imported Ozon records.
if (!defined('LEKRATTO_PREVIEW')) { http_response_code(404); exit; }
function lk_brand_names() {
    return ['BIOSTAL'=>'BIOSTAL','Melitta'=>'Melitta','SATE'=>'SATE','TOPPITS'=>'TOPPITS','Le.krattO'=>'Le.krattO','PrimaPack'=>'PrimaPack','Cilia'=>'Cilia','Smile'=>'Smile','MULTIBRAND'=>'Несколько брендов','UNKNOWN'=>'Бренд не определён'];
}
function lk_detect_brands($name) {
    $patterns=[
        'BIOSTAL'=>'~biostal~iu',
        'Melitta'=>'~melitta~iu',
        'SATE'=>'~\\bSATE\\b~iu',
        'TOPPITS'=>'~toppits~iu',
        'Le.krattO'=>'~le\\.kratto~iu',
        'PrimaPack'=>'~primapack|примапак~iu',
        'Cilia'=>'~\\bcilia\\b~iu',
        'Smile'=>'~\\bsmile\\b~iu',
    ];
    $found=[];
    foreach($patterns as $brand=>$regex) if(preg_match($regex,(string)$name)) $found[]=$brand;
    return $found;
}
function lk_brand_key($name) {
    $found=lk_detect_brands($name);
    return count($found)>1?'MULTIBRAND':($found[0]??'UNKNOWN');
}
function lk_brand_inventory($bid) {
    $ids=[];$counts=array_fill_keys(array_keys(lk_brand_names()),0);
    $rows=CIBlockElement::GetList(['ID'=>'ASC'],['IBLOCK_ID'=>$bid,'CHECK_PERMISSIONS'=>'N'],false,false,['ID','NAME']);
    while($p=$rows->Fetch()){
        $brand=lk_brand_key($p['NAME']);$counts[$brand]++;
        $ids[$brand][]=(int)$p['ID'];
    }
    return ['ids'=>$ids,'counts'=>$counts];
}
