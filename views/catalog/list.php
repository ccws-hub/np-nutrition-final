<?php
$saved=$page==='saved';$premium=isset($_GET['premium']);
$keys=[]; $seen=[];
foreach($saved?array_keys($_SESSION['saved']):array_keys($items) as $key){
 $x=$items[$key];$g=groupOf($key);
 if(!$saved){
 if($type&&!in_array($g,array_slice($families[$cat][$type],1),true))continue;
 if($premium&&!str_starts_with($key,'premium-')||$cat&&$cat!==$x['category']||$x['kind']==='variable'&&variants($key)||isset($seen[$g]))continue;
 if($term!==''&&stripos($x['name'].' '.$x['option'].' '.$cats[$x['category']].' '.$x['brand'].' '.($keywords[$g]??''),$term)===false)continue;
 $seen[$g]=true;
 }
 $keys[]=$key;
}
$sort=$_GET['sort']??'';
usort($keys,fn($a,$b)=>match($sort){'price'=>($items[$a]['price']??PHP_INT_MAX)<=>($items[$b]['price']??PHP_INT_MAX),'name'=>strcasecmp($items[groupOf($a)]['title'],$items[groupOf($b)]['title']),default=>str_starts_with($b,'premium-')<=>str_starts_with($a,'premium-')});
require __DIR__.'/categories.php';
?>
<div class="row heading"><?php if($cat&&$term===''&&!$saved):?><h2><?=count($keys)?> <?=count($keys)===1?'Produkt':'Produkte'?></h2><?php else:?><h1><?=h($saved?'Merkzettel':($term!==''?'Suche nach „'.$term.'“':($cats[$cat]??($premium?'NP Premium':'Alle Produkte'))))?></h1><?php endif?>
<?php if(!$saved):?><form><?php foreach(['p'=>'shop','cat'=>$cat,'type'=>$type,'q'=>$term]+($premium?['premium'=>1]:[]) as $k=>$v):?><input type="hidden" name="<?=$k?>" value="<?=h($v)?>"><?php endforeach?><select aria-label="Sortierung" name="sort"><option value="">Empfohlen</option><option value="price" <?=$sort==='price'?'selected':''?>>Preis aufsteigend</option><option value="name" <?=$sort==='name'?'selected':''?>>Name A–Z</option></select></form><?php endif?></div>
<?php if(!$saved&&(!$cat||$term!=='')):?><div class="chips"><?php foreach([''=>'Alle']+$cats as $k=>$label):?><a class="<?=$k===$cat?'chosen':''?>" href="<?=h(url('shop',['cat'=>$k,'q'=>$term,'sort'=>$sort]+($premium?['premium'=>1]:[])))?>"><?=$label?></a><?php endforeach?></div><?php endif?>
<?php if(!$keys):?><p><?=$saved?'Dein Merkzettel ist leer.':'Keine passenden Produkte gefunden.'?></p><a class="btn" href="/?p=shop">Zum Sortiment</a><?php else:cards($keys);endif?>
