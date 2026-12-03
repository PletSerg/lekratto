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
function ozonPhoto($url) {
    $host=strtolower((string)parse_url($url,PHP_URL_HOST));
    if (parse_url($url,PHP_URL_SCHEME)!=='https' || !preg_match('/(^|\\.)(ozon\\.ru|ozone\\.ru|ozonusercontent\\.com)$/D',$host)) throw new RuntimeException('Unexpected image host');
    $tmp=tempnam(sys_get_temp_dir(),'ozon-photo-');
    $fp=fopen($tmp,'wb'); $size=0;
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>45,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_WRITEFUNCTION=>function($ch,$data)use($fp,&$size){$size+=strlen($data);return $size>20000000?0:fwrite($fp,$data);}]);
    $ok=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); fclose($fp);
    $i=@getimagesize($tmp);
    if (!$ok || $status!==200 || !$i || !in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) { @unlink($tmp); throw new RuntimeException('Invalid Ozon image'); }
    return ['name'=>'ozon-'.hash('sha256',$url).image_type_to_extension($i[2]),'type'=>$i['mime'],'tmp_name'=>$tmp,'size'=>$size,'error'=>0];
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
    $tree=ozon('/v1/description-category/tree',['language'=>'RU']);
    if (!isset($tree['result']) || !is_array($tree['result'])) throw new RuntimeException('Invalid category tree');
    $paths=[];
    $walk=function($nodes,$parents=[],$category=0) use (&$walk,&$paths) {
        foreach ($nodes as $node) {
            $cid=(int)($node['description_category_id']??0);
            $tid=(int)($node['type_id']??0);
            $path=$parents;
            $category=$cid ?: $category;
            if ($cid) { $path[]=['cat_'.$cid,$node['category_name']]; $paths[$cid.':0']=$path; }
            if ($tid) { $path[]=['type_'.$category.'_'.$tid,$node['type_name']]; $paths[$category.':'.$tid]=$path; }
            $walk($node['children']??[],$path,$category);
        }
    };
    $walk($tree['result']);
    $definitions=[];
    foreach (array_chunk(array_keys($products),100) as $ids) {
        $r=ozon('/v4/product/info/attributes',['filter'=>['product_id'=>array_map('strval',$ids),'visibility'=>'ALL'],'limit'=>100]);
        if (!isset($r['result']) || !is_array($r['result'])) throw new RuntimeException('Invalid attributes response');
        $found=[];
        foreach ($r['result'] as $a) {
            $id=(string)($a['id']??$a['product_id']??'');
            if (!isset($products[$id])) throw new RuntimeException('Unexpected attributes product');
            $products[$id]['ozon_attributes']=$a;
            $found[$id]=true;
        }
        foreach ($ids as $id) if (!isset($found[$id])) throw new RuntimeException('Missing attributes for '.$id);
    }
    foreach ($products as $id=>&$p) {
        $a=$p['ozon_attributes'];
        $cat=(int)($p['description_category_id']??$a['description_category_id']??0);
        $tid=(int)($p['type_id']??$a['type_id']??0);
        $p['category_path']=$paths[$cat.':'.$tid]??$paths[$cat.':0']??null;
        if (!$p['category_path']) throw new RuntimeException('Unmapped category '.$cat.':'.$tid);
        $pair=$cat.':'.$tid;
        if (!isset($definitions[$pair])) {
            $r=ozon('/v1/description-category/attribute',['description_category_id'=>$cat,'type_id'=>$tid,'language'=>'RU']);
            if (!isset($r['result']) || !is_array($r['result'])) throw new RuntimeException('Invalid category attributes');
            $definitions[$pair]=array_column($r['result'],'name','id');
        }
        $p['attribute_names']=$definitions[$pair];
        $r=ozon('/v1/product/info/description',['product_id'=>(int)$id,'offer_id'=>(string)$p['offer_id']]);
        if (!isset($r['result']) || !is_array($r['result'])) throw new RuntimeException('Invalid description response');
        $p['description']=(string)($r['result']['description']??'');
    }
    unset($p);
    fwrite(STDERR, 'Retrieved products: '.count($products).PHP_EOL);
    if (!$apply) { echo "Dry run; no database changes\n"; exit; }
    if (!$products) throw new RuntimeException('Empty catalog; no changes');
    $_SERVER['DOCUMENT_ROOT']=dirname(__DIR__,2);
    define('NO_KEEP_STATISTIC',true); define('NOT_CHECK_PERMISSIONS',true);
    ob_start();
    require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
    if (!\Bitrix\Main\Loader::includeModule('catalog') || !\Bitrix\Main\Loader::includeModule('iblock') || !\Bitrix\Main\Loader::includeModule('currency')) throw new RuntimeException('Missing iblock module');
    $lock=fopen(sys_get_temp_dir().'/lekratto-ozon-670589.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Import already running');
    $type='lekratto_ozon'; $code='ozon_670589';
    $connection=\Bitrix\Main\Application::getConnection();
    $connection->startTransaction();
    try {
        if (!CIBlockType::GetByID($type)->Fetch()) {
            $obj=new CIBlockType;
            if (!$obj->Add(['ID'=>$type,'SECTIONS'=>'Y','LANG'=>['ru'=>['NAME'=>'Импорт Ozon'],'en'=>['NAME'=>'Ozon import']]])) throw new RuntimeException('Cannot create iblock type');
        }
        $block=CIBlock::GetList([],['TYPE'=>$type,'CODE'=>$code,'CHECK_PERMISSIONS'=>'N'])->Fetch();
        if (!$block) {
            $by='sort'; $order='asc';
            $site=CSite::GetList($by,$order,['ACTIVE'=>'Y'])->Fetch();
            if (!$site) throw new RuntimeException('No active site');
            $obj=new CIBlock;
            $bid=$obj->Add(['IBLOCK_TYPE_ID'=>$type,'CODE'=>$code,'NAME'=>'Каталог Lekratto — Ozon','ACTIVE'=>'N','SITE_ID'=>[$site['LID']],'GROUP_ID'=>[2=>'R']]);
            if (!$bid) throw new RuntimeException('Cannot create isolated iblock');
        } else { $bid=(int)$block['ID']; }
        if (!CCatalog::GetByID($bid)) {
            // Legacy catalog registration may require the block to be active.
            // Products themselves remain inactive, with zero quantity.
            $ib=new CIBlock;
            if (!$ib->Update($bid,['ACTIVE'=>'Y'])) throw new RuntimeException('Cannot activate catalog block: '.$ib->LAST_ERROR);
            $catalog=new CCatalog;
            if (!$catalog->Add(['IBLOCK_ID'=>$bid,'PRODUCT_IBLOCK_ID'=>0,'SKU_PROPERTY_ID'=>0,'VAT_ID'=>0,'SUBSCRIPTION'=>'N','YANDEX_EXPORT'=>'N'])) {
                global $APPLICATION;
                $ex=$APPLICATION->GetException();
                throw new RuntimeException('Cannot register trade catalog '.$bid.': '.($ex?$ex->GetString():'no Bitrix exception'));
            }
            if (!CCatalog::GetByID($bid)) throw new RuntimeException('Catalog registration not found after Add');
        }
        fwrite(STDERR,"Registered catalog $bid\n");
        $base=CCatalogGroup::GetBaseGroup();
        if (!$base) throw new RuntimeException('No base price group');
        foreach (['OZON_OFFER_ID','OZON_PRICE','OZON_CURRENCY','OZON_IMAGES','OZON_CATEGORY_ID'] as $prop) {
            if (!CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>$prop])->Fetch()) {
                $obj=new CIBlockProperty;
                if (!$obj->Add(['IBLOCK_ID'=>$bid,'CODE'=>$prop,'NAME'=>$prop,'PROPERTY_TYPE'=>'S','MULTIPLE'=>$prop==='OZON_IMAGES'?'Y':'N','ACTIVE'=>'Y'])) throw new RuntimeException('Cannot create property');
            }
        }
        foreach (['MORE_PHOTO'=>'F','OZON_ATTRIBUTES'=>'S','OZON_BARCODES'=>'S','OZON_IMAGE_HASH'=>'S'] as $prop=>$kind) {
            if (!CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>$prop])->Fetch()) {
                $obj=new CIBlockProperty;
                if (!$obj->Add(['IBLOCK_ID'=>$bid,'CODE'=>$prop,'NAME'=>$prop,'PROPERTY_TYPE'=>$kind,'MULTIPLE'=>in_array($prop,['MORE_PHOTO','OZON_BARCODES'],true)?'Y':'N','ACTIVE'=>'Y'])) throw new RuntimeException('Cannot create '.$prop);
            }
        }
        $sections=[]; $photos=0; $attributes=0; $descriptions=0;
        $added=0; $updated=0;
        foreach ($products as $id=>$p) {
            $xml='ozon:670589:'.$id;
            $existing=CIBlockElement::GetList([],['IBLOCK_ID'=>$bid,'=XML_ID'=>$xml,'CHECK_PERMISSIONS'=>'N'],false,false,['ID'])->Fetch();
            $parent=0;
            foreach ($p['category_path'] as [$code,$name]) {
                $key=$parent.':'.$code;
                if (!isset($sections[$key])) {
                    $s=CIBlockSection::GetList([],['IBLOCK_ID'=>$bid,'=XML_ID'=>$code,'SECTION_ID'=>$parent,'CHECK_PERMISSIONS'=>'N'],false,['ID'])->Fetch();
                    if ($s) $sections[$key]=(int)$s['ID'];
                    else {
                        $obj=new CIBlockSection;
                        $sid=$obj->Add(['IBLOCK_ID'=>$bid,'IBLOCK_SECTION_ID'=>$parent?:false,'NAME'=>$name,'XML_ID'=>$code,'CODE'=>$code,'ACTIVE'=>'Y']);
                        if (!$sid) throw new RuntimeException('Cannot add section '.$code);
                        $sections[$key]=$sid;
                    }
                }
                $parent=$sections[$key];
            }
            $fields=['NAME'=>$p['name'],'XML_ID'=>$xml,'CODE'=>'ozon-'.$id,'IBLOCK_SECTION_ID'=>$parent,'DETAIL_TEXT'=>$p['description'],'DETAIL_TEXT_TYPE'=>'text'];
            if ($p['description']!=='') $descriptions++;
            $a=$p['ozon_attributes'];
            $attrs=[];
            foreach ($a['attributes']??[] as $attr) {
                $aid=(int)$attr['id'];
                $vals=array_values(array_filter(array_map(function($v){return (string)($v['value']??'');},$attr['values']??[]),function($v){return $v!=='';}));
                if (!$vals) continue;
                $ac='OZON_ATTR_'.$aid;
                if (!CIBlockProperty::GetList([],['IBLOCK_ID'=>$bid,'CODE'=>$ac])->Fetch()) {
                    $prop=new CIBlockProperty;
                    if (!$prop->Add(['IBLOCK_ID'=>$bid,'CODE'=>$ac,'NAME'=>$p['attribute_names'][$aid]??('Ozon '.$aid),'PROPERTY_TYPE'=>'S','MULTIPLE'=>'Y','ACTIVE'=>'Y'])) throw new RuntimeException('Cannot create attribute '.$aid);
                }
                $attrs[$ac]=$vals; $attributes++;
            }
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
            $hash=hash('sha256',json_encode($images));
            $prev=CIBlockElement::GetProperty($bid,$eid,[],['CODE'=>'OZON_IMAGE_HASH'])->Fetch();
            if ($images && ($prev['VALUE']??'')!==$hash) {
                $files=[];
                foreach ($images as $url) $files[]=ozonPhoto($url);
                try {
                    $obj=new CIBlockElement;
                    if (!$obj->Update($eid,['DETAIL_PICTURE'=>$files[0],'PREVIEW_PICTURE'=>$files[0]])) throw new RuntimeException('Cannot save image '.$id);
                    CIBlockElement::SetPropertyValuesEx($eid,$bid,['MORE_PHOTO'=>$files,'OZON_IMAGE_HASH'=>$hash]);
                    $photos+=count($files);
                } finally { foreach ($files as $file) @unlink($file['tmp_name']); }
            }
            if (!CCatalogProduct::GetByID($eid)) {
                if (!CCatalogProduct::Add(['ID'=>$eid,'QUANTITY'=>0,'TYPE'=>1])) throw new RuntimeException('Cannot register product '.$id);
            }
            $price=(string)($p['price']??''); $currency=(string)($p['currency_code']??'RUB');
            if (is_numeric($price) && (float)$price>0) {
                if (!CCurrency::GetByID($currency)) throw new RuntimeException('Unknown currency '.$currency);
                $old=CPrice::GetList([],['PRODUCT_ID'=>$eid,'CATALOG_GROUP_ID'=>$base['ID']])->Fetch();
                $pf=['PRODUCT_ID'=>$eid,'CATALOG_GROUP_ID'=>$base['ID'],'PRICE'=>(float)$price,'CURRENCY'=>$currency];
                if (!($old?CPrice::Update($old['ID'],$pf):CPrice::Add($pf))) throw new RuntimeException('Cannot save price '.$id);
            }
            CIBlockElement::SetPropertyValuesEx($eid,$bid,$attrs+['OZON_ATTRIBUTES'=>json_encode($a['attributes']??[],JSON_UNESCAPED_UNICODE),'OZON_BARCODES'=>$a['barcodes']??false]);
            CIBlockElement::SetPropertyValuesEx($eid,$bid,['OZON_OFFER_ID'=>(string)($p['offer_id']??''),'OZON_PRICE'=>(string)($p['price']??''),'OZON_CURRENCY'=>(string)($p['currency_code']??''),'OZON_IMAGES'=>$images?:false,'OZON_CATEGORY_ID'=>(string)($p['description_category_id']??'')]);
        }
        $connection->commitTransaction();
        echo "Iblock $bid: added $added, updated $updated, sections ".count($sections).", descriptions $descriptions, attribute values $attributes, downloaded photos $photos\n";
    } catch (Throwable $e) { $connection->rollbackTransaction(); throw $e; }
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
