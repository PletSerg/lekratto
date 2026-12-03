<?php
// CLI only. Ozon read-only import into an isolated Bitrix information block.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function ozon($path, $body) {
    $key = getenv('OZON_API_KEY');
    if (!$key) throw new RuntimeException('Missing OZON_API_KEY');
    for ($i=0; $i<5; $i++) {
        $ch=curl_init('https://api-seller.ozon.ru'.$path);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>90,CURLOPT_HTTPHEADER=>['Client-Id: 670589','Api-Key: '.$key,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR)]);
        $raw=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if ($raw!==false && $status===200) return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if ($status!==0 && $status!==429 && $status<500) throw new RuntimeException("$path HTTP $status");
        sleep(2**$i);
    }
    throw new RuntimeException("$path unavailable");
}
try {
    $apply=in_array('--apply',$argv,true);
    $cursor=''; $seen=[]; $products=[];
    do {
        $r=ozon('/v3/product/list',['filter'=>['visibility'=>'ALL'],'last_id'=>$cursor,'limit'=>100]);
        if (!isset($r['result']['items']) || !is_array($r['result']['items'])) throw new RuntimeException('Invalid list response');
        $items=$r['result']['items'];
        if (!$items) break;
        $ids=array_map(function($x){return (string)$x['product_id'];},$items);
        $info=ozon('/v3/product/info/list',['product_id'=>$ids]);
        if (!isset($info['items']) || !is_array($info['items'])) throw new RuntimeException('Invalid details response');
        $batch=[];
        foreach ($info['items'] as $p) {
            $id=(string)($p['id']??$p['product_id']??'');
            if (!$id || empty($p['name']) || !in_array($id,$ids,true)) throw new RuntimeException('Invalid product details');
            $batch[$id]=$p;
        }
        foreach ($ids as $id) {
            if (!isset($batch[$id])) throw new RuntimeException('Incomplete details response');
            $products[$id]=$batch[$id];
        }
        $next=(string)($r['result']['last_id']??'');
        if ($next==='') break;
        if (isset($seen[$next])) throw new RuntimeException('Repeated pagination cursor');
        $seen[$next]=true; $cursor=$next;
    } while (true);
    echo 'Retrieved products: '.count($products).PHP_EOL;
    if (!$apply) { echo "Dry run; no database changes\n"; exit; }
    if (!$products) throw new RuntimeException('Empty catalog; no changes');
    $_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
    define('NO_KEEP_STATISTIC',true); define('NOT_CHECK_PERMISSIONS',true);
    require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
    if (!\Bitrix\Main\Loader::includeModule('iblock')) throw new RuntimeException('Missing iblock module');
    $lock=fopen(sys_get_temp_dir().'/lekratto-ozon-670589.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Import already running');
    $type='lekratto_ozon'; $code='ozon_670589';
    $connection=\Bitrix\Main\Application::getConnection();
    $connection->startTransaction();
    try {
        if (!CIBlockType::GetByID($type)->Fetch()) {
            $obj=new CIBlockType;
            if (!$obj->Add(['ID'=>$type,'SECTIONS'=>'N','LANG'=>['ru'=>['NAME'=>'Импорт Ozon'],'en'=>['NAME'=>'Ozon import']]])) throw new RuntimeException('Cannot create iblock type');
        }
        $block=CIBlock::GetList([],['TYPE'=>$type,'CODE'=>$code,'CHECK_PERMISSIONS'=>'N'])->Fetch();
        if (!$block) {
            $site=CSite::GetList($by='sort',$order='asc',['ACTIVE'=>'Y'])->Fetch();
            if (!$site) throw new RuntimeException('No active site');
            $obj=new CIBlock;
            $bid=$obj->Add(['IBLOCK_TYPE_ID'=>$type,'CODE'=>$code,'NAME'=>'Ozon — импорт 670589','ACTIVE'=>'N','SITE_ID'=>[$site['LID']],'GROUP_ID'=>[2=>'D']]);
            if (!$bid) throw new RuntimeException('Cannot create isolated iblock');
        } else { $bid=(int)$block['ID']; }
        foreach (['OZON_OFFER_ID','OZON_PRICE','OZON_CURRENCY','OZON_IMAGES','OZON_CATEGORY_ID'] as $prop) {
            if (!CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>$prop])->Fetch()) {
                $obj=new CIBlockProperty;
                if (!$obj->Add(['IBLOCK_ID'=>$bid,'CODE'=>$prop,'NAME'=>$prop,'PROPERTY_TYPE'=>'S','MULTIPLE'=>$prop==='OZON_IMAGES'?'Y':'N','ACTIVE'=>'Y'])) throw new RuntimeException('Cannot create property');
            }
        }
        $added=0; $updated=0;
        foreach ($products as $id=>$p) {
            $xml='ozon:670589:'.$id;
            $existing=CIBlockElement::GetList([],['IBLOCK_ID'=>$bid,'=XML_ID'=>$xml,'CHECK_PERMISSIONS'=>'N'],false,false,['ID'])->Fetch();
            $fields=['NAME'=>$p['name'],'XML_ID'=>$xml];
            $obj=new CIBlockElement;
            if ($existing) {
                $eid=(int)$existing['ID'];
                if (!$obj->Update($eid,$fields)) throw new RuntimeException('Cannot update product '.$id);
                $updated++;
            } else {
                $eid=$obj->Add($fields+['IBLOCK_ID'=>$bid,'ACTIVE'=>'N']);
                if (!$eid) throw new RuntimeException('Cannot add product '.$id);
                $added++;
            }
            $images=array_values(array_unique(array_filter(array_merge((array)($p['primary_image']??[]),(array)($p['images']??[])),function($v){return is_string($v)&&strpos($v,'https://')===0;})));
            CIBlockElement::SetPropertyValuesEx($eid,$bid,['OZON_OFFER_ID'=>(string)($p['offer_id']??''),'OZON_PRICE'=>(string)($p['price']??''),'OZON_CURRENCY'=>(string)($p['currency_code']??''),'OZON_IMAGES'=>$images?:false,'OZON_CATEGORY_ID'=>(string)($p['description_category_id']??'')]);
        }
        $connection->commitTransaction();
        echo "Iblock $bid: added $added, updated $updated\n";
    } catch (Throwable $e) { $connection->rollbackTransaction(); throw $e; }
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
