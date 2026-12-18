<?php
function icon($name){
 $paths=['heart'=>'M12 21 3 12C-2 5 7 0 12 6 17 0 26 5 21 12Z','bag'=>'M4 7h16l1 14H3L4 7Zm4 2V6a4 4 0 0 1 8 0v3','user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21a8 7 0 1 1 16 0','search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0Zm-2 5 6 6','arrow'=>'M3 12h17m-7-7 7 7-7 7','menu'=>'M3 6h18M3 12h18M3 18h18','down'=>'m6 9 6 6 6-6','truck'=>'M2 17V5h12v12H8M2 17h2m10-9h4l4 5v4h-2m-6 0h2M8 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm12 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z'];
 return '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'.$paths[$name].'"/></svg>';
}
function favorite($key){
 $saved=isset($_SESSION['saved'][$key]);?>
<form class="fav" method="post"><?php form('save',$key)?><button class="round" aria-label="<?=$saved?'Vom Merkzettel entfernen':'Merken'?>" aria-pressed="<?=$saved?'true':'false'?>"><?=icon('heart')?></button></form>
<?php }
function reviewStars(array $rs):void {
 $n=(int)$rs['n'];$filled=$n?(int)round($rs['average']):0;
 echo '<span class="reviewRating"><span class="reviewStars'.($n?'':' empty').'" aria-hidden="true">'.str_repeat('★',$filled).str_repeat('☆',5-$filled).'</span><span>'.($n?h(number_format($rs['average'],1,',','.')).' ('.$n.')':'Noch keine Bewertungen').($rs['tests']?' · Test':'').'</span></span>';
}
function cards($keys){
 global $items;
 echo '<div class="grid">';
 foreach($keys as $key){
 $x=$items[$key];$v=variants($key);$g=$items[groupOf($key)];?>
<article><a href="<?=productUrl($key)?>"><div class="pack"><img loading="lazy" src="/<?=h($x['image'])?>" alt="<?=h($x['name'])?>"></div>
<small><?=h($x['brand'])?><?=str_starts_with($key,'premium-')?' Premium':''?></small>
<h3><?=h($g['title'])?></h3><span class="muted"><?=h($x['option']?:$x['size'])?><?=count($v)>1?' · '.count($v).' Varianten':''?></span>
<?php reviewStars(reviewStats(groupOf($key)))?>
<b><?=eur($x['price'])?></b></a><?php favorite($key)?></article>
<?php }echo '</div>';}
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($pages[$page])?> · NP Nutrition</title><link rel="preload" href="/assets/fonts/inter-variable.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/assets/styles/shop.css?v=20261218-footer-fix"><link rel="stylesheet" href="/assets/styles/typography.css?v=20261218-footer-fix"><script defer src="/assets/scripts/shop.js"></script></head><body data-page="<?=h($page)?>">
<div class="notice"><?=icon('truck')?> Versandkostenfrei ab <?=eur($config['free_from'])?> <span>·</span> Deutschland</div>
<header><div class="wrap bar">
<button id="menu" class="round" aria-label="Menü öffnen"><?=icon('menu')?></button>
<a href="/" class="logo"><img src="/assets/brand/logo-dark.png" alt="NP Nutrition"></a>
<nav><button id="all" aria-haspopup="dialog">Kategorien <?=icon('down')?></button><a href="/supplements">Supplements A–Z</a><a href="/?p=shop&premium=1">NP Premium</a></nav>
<form action="/" class="search"><input type="hidden" name="p" value="shop"><input type="search" aria-label="Produktsuche" name="q" value="<?=h($term)?>" placeholder="Was suchst du?"><button aria-label="Suchen"><?=icon('search')?></button></form>
<div class="actions"><?php foreach(['saved'=>'heart','account'=>'user','cart'=>'bag'] as $k=>$glyph): $n=$k==='cart'?array_sum($_SESSION['cart']):($k==='saved'?count($_SESSION['saved']):0);?>
<a class="round" href="/?p=<?=$k?>" aria-label="<?=$pages[$k]?>"><?=icon($glyph)?><?php if($n):?><i><?=$n?></i><?php endif?></a><?php endforeach?></div></div><div class="rail wrap"><?php foreach(array_slice($cats,0,10,true) as $k=>$label):?><a href="<?=categoryUrl($k)?>" class="<?=($page==='product'?$items[$id]['category']:$cat)===$k?'current':''?>"><?=$label?></a><?php endforeach?><a href="/?p=shop">Alle Produkte →</a></div></header>
<?php require __DIR__.'/shared/menu.php';?>
<main class="wrap"><?php if($error):?><p role="alert" class="alert"><?=h($error)?></p><?php endif;
$template=match($page){
 'admin'=>'admin/dashboard',
 'legal'=>'shared/legal',
 'home'=>'home/index',
 'types'=>'catalog/directory',
 'shop','saved'=>'catalog/list',
 'product'=>'catalog/product',
 'cart','checkout'=>'checkout/cart',
 'payment','receipt'=>'checkout/payment',
 'result'=>'checkout/status',
 'account','register','login','help','verify','forgot','reset'=>'account/index'
};
require __DIR__.'/'.$template.'.php';?></main>
<?php require __DIR__.'/shared/footer.php';?></body></html>
