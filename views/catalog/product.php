<?php $x=$items[$id];$g=$items[groupOf($id)];$v=variants($id);?>
<?php $c=$x['category'];$pt=productType($id);?>
<p class="crumb"><a href="/?p=shop">Shop</a> / <a href="<?=categoryUrl($c)?>"><?=$cats[$c]?></a><?php if($pt):?> / <a href="<?=categoryUrl($c,$pt)?>"><?=$families[$c][$pt][0]?></a><?php endif?></p>
<section class="split"><div class="pack large"><a href="/<?=h($x['original']??$x['image'])?>" aria-label="Originalverpackung ansehen"><img src="/<?=h($x['image'])?>" alt="<?=h($x['name'])?>"></a><?php favorite($id)?></div>
<div class="detail"><small><?=h($x['brand'])?><?=str_starts_with($id,'premium-')?' Premium':''?></small><h1><?=h($g['title'])?></h1>
<a class="reviewLink" href="#reviews"><?php reviewStars(reviewStats(groupOf($id)))?></a>
<p><?=h($x['option']?:$x['size'])?></p><h2><?=eur($x['price'])?></h2>
<?php require __DIR__.'/variants.php';?>
<?php if(available($id)&&$x['stock']>0):?><form method="post" class="buy"><?php form('add',$id)?><input type="number" aria-label="Menge" name="qty" value="1" min="1" max="<?=min($config['max_qty'],$x['stock'])?>"><button class="btn">In den Warenkorb <?=icon('bag')?></button></form>
<p class="muted">Noch <?=$x['stock']?> Stück im Testlager</p><?php else:?><p>Diese Ausführung ist noch nicht verfügbar.</p><?php endif?>
<details><summary>Produktangaben</summary><?=h($x['name'])?><p>Die Angaben auf dem Etikett werden vor dem Verkauf geprüft.</p></details>
<details><summary>Versand</summary><?=eur($config['shipping'])?> innerhalb Deutschlands, ab <?=eur($config['free_from'])?> versandkostenfrei.</details></div></section>

<?php require __DIR__.'/reviews.php';?>
<?php
$related=[];
foreach($items as $key=>$row){
 if($row['category']!==$c||groupOf($id)===groupOf($key)||isset($related[groupOf($key)])||($row['kind']==='variable'&&variants($key)))continue;
 $related[groupOf($key)]=$key;
}
usortByPremium($related);
if($related):?><div class="row heading"><h2>Weitere <?=$cats[$c]?></h2><a href="<?=categoryUrl($c)?>">Alle ansehen →</a></div><?php cards(array_slice($related,0,4));endif?>
