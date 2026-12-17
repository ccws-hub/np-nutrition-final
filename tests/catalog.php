<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
$config=require dirname(__DIR__).'/config/shop.php';
$items=json_decode(file_get_contents(dirname(__DIR__).'/data/catalog/products.json'),true,flags:JSON_THROW_ON_ERROR);
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
foreach($items as $key=>$x){
 check(is_file(dirname(__DIR__).'/public/'.$x['image']),$key);
 if($x['parent']){check(isset($items[$x['parent']]),$key);$groups[$x['parent']][]=$key;}
 if($x['kind']==='variable'||!$x['price'])check(!available($key),$key);
}
foreach($config['picks'] as $slug)check(available('premium-'.$slug),$slug);
foreach($config['features'] as $slug=>$feature)check(is_file(dirname(__DIR__).'/public/assets/campaigns/banners/'.$slug.'-wide.webp')&&available('premium-'.$slug),$slug);
$key='premium-whey-double-chocolate-1000';
check(count(variants($key))===16,'Whey variants');
$_SESSION['cart']=[$key=>1];
foreach([7499=>490,7500=>0,7501=>0] as $price=>$shipping){
 $items[$key]['price']=$price;
 check(totals()['shipping']===$shipping,'shipping');
}
echo "OK\n";
require dirname(__DIR__).'/app/catalog/navigation.php';
foreach($items as $id=>$item)check(($routes[productUrl($id)]['id']??null)===$id,'URL '.$id);
foreach($families as $cat=>$choices)foreach($choices as $family)
 foreach(array_slice($family,1) as $key)check($items[$key]['category']===$cat&&groupOf($key)===$key,'Collection '.$key);
echo count($routes)." routes OK\n";
$count=0;
foreach($items as $key=>$row){
 if(in_array($row['category'],['apparel','accessories'],true))continue;
 check(productType($key)!=='','Missing type '.$key);
 if(!$row['parent'])$count++;
}
echo $count." groups, ".array_sum(array_map('count',$families))." types\n";
