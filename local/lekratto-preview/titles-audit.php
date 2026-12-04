<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('LEKRATTO_PREVIEW',true);
$_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
define('NO_KEEP_STATISTIC',true);
define('NOT_CHECK_PERMISSIONS',true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
require __DIR__.'/sets/lib.php';
require __DIR__.'/storefront-titles.php';
try {
    $bid=lks_block(); $map=lk_title_dictionary();
    $rs=CIBlockElement::GetList(['ID'=>'ASC'],lks_filter($bid),false,false,['ID','NAME']);
    $total=0;$matched=0;$changed=0;$unknown=[];$seen=[];
    while($row=$rs->Fetch()){
        $total++; $source=(string)$row['NAME']; $seen[$source]=true;
        if (!array_key_exists($source,$map)) { $unknown[]=(int)$row['ID']; continue; }
        $matched++; $title=lk_storefront_name($source);
        if (trim($title)==='') throw new RuntimeException('Empty title ID '.$row['ID']);
        if ($title!==$source) $changed++;
    }
    echo 'Product Titles: total='.$total.' mapped='.$matched.' changed='.$changed.' retained='.($matched-$changed).' unique='.count($seen).PHP_EOL;
    if (!$total || $unknown) throw new RuntimeException('Missing live title mappings: '.implode(',',$unknown));
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1); }
