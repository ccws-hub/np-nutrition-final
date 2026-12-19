<?php $s=totals();$blocked=false;$checkout=$page==='checkout';?>
<h1 class="heading"><?=$pages[$page]?></h1>
<?php if(!$s['lines']):?><p>Dein Warenkorb ist leer.</p><a class="btn" href="/?p=shop">Zum Sortiment</a>
<?php else:?><div class="split basket"><div>
<?php foreach($s['lines'] as $l):$key=$l['id'];?>
<div class="line"><a href="<?=productUrl($key)?>"><img src="/<?=h($items[$key]['image'])?>" alt=""></a>
<div><b><?=h($l['name'])?></b>
<?php if($l['qty']>$items[$key]['stock']||!available($key)):$blocked=true;?><p role="alert">Verfügbar im Testlager: <?=$items[$key]['stock']?>. Bitte Menge anpassen.</p><?php endif?>
<?php if(!$checkout):?><form method="post" class="step"><?php form('set',$key)?>
<button aria-label="Weniger" name="qty" value="<?=$l['qty']-1?>">−</button><?=$l['qty']?><button aria-label="Mehr" name="qty" value="<?=$l['qty']+1?>" <?=$l['qty']>=min($config['max_qty'],$items[$key]['stock'])?'disabled':''?>>+</button><button name="qty" value="0">Entfernen</button></form>
<?php else:?><p><?=$l['qty']?> Stück</p><?php endif?></div><b><?=eur($l['total'])?></b></div>
<?php endforeach?>
<?php if($checkout):unset($_SESSION['payment']);$_SESSION['checkout']??=bin2hex(random_bytes(16));$_SESSION['quote']=hash('sha256',json_encode($s));?>
<h2>Lieferland</h2>
<form method="post" class="fields"><?php form('country')?><label>Lieferland<select name="country" autocomplete="country"><?php foreach(shippingCountries() as $code=>$name):?><option value="<?=h($code)?>" <?=$code===$s['country']?'selected':''?>><?=h($name)?></option><?php endforeach?></select></label><button class="btn">Land übernehmen</button></form>
<h2>Testadresse</h2><p>Nur fiktive Daten eingeben. Die Adresse wird mit der Bestellung gespeichert und erscheint auf der Rechnung.</p>
<form id="order" method="post" class="fields"><?php form('order')?><input type="hidden" name="nonce" value="<?=$_SESSION['checkout']?>">
<label>Straße und Hausnummer<input name="street" required></label><label>PLZ<input name="zip" autocomplete="postal-code" maxlength="10" required></label><label>Ort<input name="city" required></label></form>
<?php endif?></div>
<aside><h2>Übersicht</h2><p class="row">Zwischensumme <b><?=eur($s['subtotal'])?></b></p><p class="row">Versand nach <?=h(shippingCountryName($s['country']))?> <b><?=$s['shipping']?eur($s['shipping']):'Kostenlos'?></b></p><?php if($s['shipping']):?><p class="muted">Versandkostenfrei ab <?=eur(shippingFreeFrom($s['country']))?>.</p><?php endif?><h3 class="row">Gesamt <b><?=eur($s['total'])?></b></h3>
<p>Testbestellung ohne Zahlung und Versand.</p>
<?php if($blocked):?><a class="btn" href="/?p=cart">Warenkorb prüfen</a><?php elseif($checkout):?><button class="btn" form="order">Weiter zur Zahlung</button><?php else:?><a class="btn" href="/?p=checkout">Zur Kasse <?=icon('arrow')?></a><?php endif?></aside></div><?php endif?>
