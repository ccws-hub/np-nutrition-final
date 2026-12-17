<?php if(!adminAllowed()):?>
<section class="split account"><div class="portrait"><img src="/assets/campaigns/training.jpg" alt=""></div>
<div class="detail"><small>NP Nutrition · Testbetrieb</small><h1>Verwaltung</h1>
<?php if(adminPending()):?>
<form method="post" class="fields"><?php form('admin-verify')?><label>Authenticator-Code<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label><button class="btn">Code bestätigen</button></form>
<form method="post"><?php form('admin-cancel')?><button class="payLink">Zurück zur Anmeldung</button></form>
<?php elseif(adminHash()&&(!defined('NP_HOSTED_PREVIEW')||adminMfaFingerprint()!=='')):?>
<form method="post" class="fields"><?php form('admin-login')?><label>Admin-Passwort<input type="password" name="password" autocomplete="current-password" required></label><button class="btn">Anmelden</button></form>
<?php else:?><p>Admin-Zugang und Authenticator müssen zuerst durch den Betreiber eingerichtet werden.</p><?php endif?></div></section>
<?php return;endif;
$compare=($_GET['tab']??'')==='compare';
$orders=($_GET['tab']??'')==='orders';
$reviews=($_GET['tab']??'')==='reviews';
$filter=$_GET['stock']??'all';
$find=trim($_GET['find']??'');
$stats=query('SELECT count(*) variants,sum(quantity-held) units,sum(held) held,sum(quantity=held) empty FROM inventory')->fetch();
?>
<section class="manage">
<div class="row heading"><div><small>NP Nutrition · Lokaler Testbetrieb</small><h1>Verwaltung</h1></div>
<form method="post"><?php form('admin-exit')?><button class="link">Abmelden</button></form></div>
<div class="metrics">
<?php foreach(['Varianten'=>$stats['variants'],'Frei verfügbar'=>$stats['units'],'Reserviert'=>$stats['held'],'Ohne Bestand'=>$stats['empty'],'Testbestellungen'=>query('SELECT count(*) FROM orders')->fetchColumn()] as $label=>$value):?>
<div><small><?=$label?></small><strong><?=number_format($value,0,',','.')?></strong></div>
<?php endforeach?></div>
<div class="chips"><a class="<?=$orders||$compare||$reviews?'':'chosen'?>" href="/?p=admin">Produkte & Lager</a><a class="<?=$orders?'chosen':''?>" href="/?p=admin&amp;tab=orders">Bestellungen</a><a class="<?=$reviews?'chosen':''?>" href="/?p=admin&amp;tab=reviews">Bewertungen</a><a class="<?=$compare?'chosen':''?>" href="/?p=admin&amp;tab=compare">Systemcheck</a></div>
<?php if($compare){require __DIR__.'/comparison.php';echo '</section>';return;}?>
<?php if($reviews){require __DIR__.'/reviews.php';echo '</section>';return;}?>
<?php if(!$orders):?>
<form class="filterBar" method="get"><input type="hidden" name="p" value="admin"><input aria-label="Artikel suchen" type="search" name="find" placeholder="Produkt, Sorte oder Artikel-ID" value="<?=h($find)?>">
<select name="stock" aria-label="Bestand"><?php foreach(['all'=>'Alle Artikel','low'=>'Bis 5 Stück','empty'=>'Ausverkauft','held'=>'Reserviert'] as $k=>$label):?><option value="<?=$k?>" <?=$filter===$k?'selected':''?>><?=$label?></option><?php endforeach?></select>
<button class="btn">Filtern</button><a href="/?p=admin">Zurücksetzen</a></form>
<?php if(isset($_SESSION['adminNotice'])):?><p role="status"><?=h($_SESSION['adminNotice'])?></p><?php unset($_SESSION['adminNotice']);endif?>
<p class="muted">Nur Testbestände. Die Gesamtmenge enthält reservierte Stücke. Änderungen gelten direkt im lokalen Shop.</p>
<?php $matches=0;foreach($items as $sku=>$p):
 if(!isset($p['stock'])||($find!==''&&stripos($p['name'].' '.$sku.' '.$p['option'],$find)===false))continue;
 if(($filter==='low'&&$p['stock']>5)||($filter==='empty'&&$p['stock']>0)||($filter==='held'&&!$p['held']))continue;
 $matches++;?>
<form class="stockRow" method="post"><?php form('inventory',$sku)?><input type="hidden" name="version" value="<?=$p['version']?>">
<img loading="lazy" src="/<?=h($p['image'])?>" alt=""><div><b><?=h($p['name'])?></b><div class="muted"><?=h($sku)?></div></div>
<label>Preis in €<input inputmode="decimal" name="price" value="<?=number_format($p['price']/100,2,',','')?>" required></label>
<label>Gesamt<input type="number" min="<?=$p['held']?>" max="999999" name="quantity" value="<?=$p['stock']+$p['held']?>" required></label>
<div>Frei <b><?=$p['stock']?></b><br>Reserviert <?=$p['held']?></div>
<button class="btn">Speichern</button></form>
<?php endforeach;if(!$matches):?><p>Keine passenden Artikel.</p><?php endif?>
<?php else:
$list=query('SELECT o.*,f.stage FROM orders o LEFT JOIN fulfillment f ON o.id=f.order_id ORDER BY o.id DESC')->fetchAll();
if(!$list):?><p>Noch keine Testbestellungen.</p><?php endif;
foreach($list as $entry):$sum=json_decode($entry['summary'],true);$stage=$entry['stage']??'new';?>
<details open><summary>#<?=$entry['id']?> · <?=h($entry['placed'])?> · <?=eur($sum['total'])?> · <?=stageName($stage)?></summary>
<?php foreach($sum['lines'] as $line):?><p><?=$line['qty']?> × <?=h($line['name'])?> · <?=eur($line['total'])?></p><?php endforeach?>
<p><?=($sum['payment']??'')==='stripe-test'?'Stripe-Test':'Simulation'?> · Versandkosten <?=($sum['shipping']?eur($sum['shipping']):'0,00 €')?></p>
<?php if($stage!=='sent'):?><form method="post"><?php form('stage',$entry['id'])?><button class="btn" name="stage" value="<?=$stage==='new'?'packed':'sent'?>"><?=$stage==='new'?'Als gepackt markieren':'Versand simulieren'?></button></form><?php endif?></details>
<?php endforeach;endif?></section>
