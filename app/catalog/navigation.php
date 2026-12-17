<?php
$paths=['protein'=>'proteine','creatine'=>'kreatin','amino'=>'aminosaeuren','gainer'=>'weight-gainer','snacks'=>'protein-food','vital'=>'vitamine','preworkout'=>'pre-workout','carbs'=>'kohlenhydrate','electrolytes'=>'elektrolyte','definition'=>'thermo-carnitin','apparel'=>'bekleidung','accessories'=>'zubehoer'];
$families=[
 'protein'=>[
 'whey-protein'=>['Whey Protein','premium-whey','whey','source-16796','source-16792','source-11033'],
 'whey-isolate'=>['Whey Isolate','premium-isolate','source-14883','source-12579','source-16806'],
 'clear-isolate'=>['Clear Isolate','premium-clear','source-16814','source-16810'],
 'veganes-protein'=>['Veganes Protein','source-16748'],
 'beef-protein'=>['Beef Protein','beef']],
 'amino'=>['eaa'=>['EAA','premium-eaa','source-16664','source-16639','source-15628','source-14630'],
 'bcaa'=>['BCAA','source-12670'],'glutamin'=>['L-Glutamin','premium-glutamine-natural-500','source-15637','source-12662'],
 'citrullin'=>['Citrullin','premium-citrulline-natural-500','source-15613','source-15610','source-12667'],
 'arginin'=>['Arginin','premium-arginine-natural-500','source-15640'],'beta-alanin'=>['Beta-Alanin','premium-beta-alanine-natural-500','source-15601']],
 'creatine'=>['pulver'=>['Kreatinpulver','premium-creatine-natural-500','source-16866','source-16679','source-15622','source-14876','source-13939','source-16930'],'kapseln'=>['Kreatinkapseln','source-16674','source-16668','source-15625']],
 'snacks'=>['protein-oats'=>['Protein Oats','premium-oats'],'proteinriegel'=>['Proteinriegel','source-12908','source-12902','source-12896','source-12889','source-12884','source-12877'],'fruehstueck'=>['Frühstück','source-16710','source-16088','premium-oats'],'pudding'=>['Protein Pudding','source-16714']]
];
foreach(require dirname(__DIR__,2).'/data/catalog/collections.php' as $category=>$sets){
 foreach($sets as $slug=>$members){
  $families[$category][$slug]=array_map(fn($value)=>is_int($value)?'source-'.$value:$value,$members);
 }
}
// Present the four confectionery bars alongside other protein bars.
foreach([16913,16917,16923,16926] as $source){
 $pk='source-'.$source;
 $items[$pk]['category']='snacks';
 $families['snacks']['proteinriegel'][]=$pk;
}
foreach($items as $pk=>$entry)if($entry['parent'])$items[$pk]['category']=$items[$entry['parent']]['category'];
$categoryImages=['protein'=>'premium-whey','creatine'=>'premium-creatine-natural-500','amino'=>'premium-eaa','gainer'=>'premium-gainer','snacks'=>'premium-oats','vital'=>'premium-magnesium-natural-500'];
function categoryUrl($cat,$type=''){
 global $paths;
 return '/kategorie/'.$paths[$cat].($type?'/'.$type:'');
}
function productUrl($key){
 global $slugs;
 $group=groupOf($key);
 return '/produkt/'.$slugs[$group].($group!==$key?'/'.$slugs[$key]:'');
}
function productType($key){
 global $items,$families;
 foreach($families[$items[$key]['category']]??[] as $type=>$family)if(in_array(groupOf($key),array_slice($family,1),true))return $type;
 return '';
}
$slugs=require dirname(__DIR__,2).'/data/catalog/slugs.php';
$routes=[];
foreach($items as $k=>$row)$routes[productUrl($k)]=['p'=>'product','id'=>$k];
foreach($paths as $k=>$slug){
 $routes[categoryUrl($k)]=['p'=>'shop','cat'=>$k];
 foreach($families[$k]??[] as $typeKey=>$family)$routes[categoryUrl($k,$typeKey)]=['p'=>'shop','cat'=>$k,'type'=>$typeKey];
}
function usortByPremium(&$list){
 uksort($list,fn($a,$b)=>str_starts_with($b,'premium-')<=>str_starts_with($a,'premium-'));
}
$keywords=[];
foreach($families as $types)foreach($types as $family)
 foreach(array_slice($family,1) as $member)$keywords[$member]=($keywords[$member]??'').' '.$family[0];
