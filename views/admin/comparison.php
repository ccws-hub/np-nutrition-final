<?php
if(!adminAllowed())return;
$root=dirname(__DIR__,2);
$publicFile=$root.'/storage/public-snapshot.json';
$public=json_decode(file_get_contents(is_file($publicFile)?$publicFile:$root.'/data/reference/catalog.json'),true,32,JSON_THROW_ON_ERROR);
$serverFile=$root.'/storage/server-snapshot.json';
$manual=!is_file($serverFile);
$server=json_decode(file_get_contents($manual?$root.'/data/reference/server-summary.json':$serverFile),true,32,JSON_THROW_ON_ERROR);
$rows=array_filter($items,fn($p)=>isset($p['stock']));
$prices=count(array_filter($rows,fn($p)=>$p['price']>0));
$published=count(array_filter($public['products'],fn($p)=>$p['price']>0));
$matches=count(array_intersect_key($items,$public['products']));
$status=['accounts'=>'Kundenkonten','shop'=>'Öffentlicher Shop','accountMail'=>'Kontomails','orderMail'=>'Bestellmails','seller'=>'Rechnungssteller','invoiceDownload'=>'Rechnungsdownload','stripeTest'=>'Stripe-Sandbox','stripe'=>'Stripe Live','webhook'=>'Webhook','adminMfa'=>'Admin mit MFA'];
$held=query("SELECT COUNT(*) FROM reservations WHERE state='held'")->fetchColumn();
$unsent=query("SELECT COUNT(*) FROM outbox WHERE kind='order' AND delivered IS NULL")->fetchColumn();
$unknown=query("SELECT COUNT(*) FROM outbox WHERE delivered=-1")->fetchColumn();
$sub=$_GET['show']??'all';
?>
<div class="checks">
<section><small>Lokaler Shop</small><h2>Testbetrieb</h2>
<p><?=count($rows)?> Artikel und Varianten · <?=$prices?> mit Preis</p>
<p>Stripe · <?=h(['simulation'=>'Simulation','disabled'=>'Einstellungen fehlen','stripe-test'=>'Testmodus konfiguriert'][paymentMode()])?></p>
<p><?=$held?> offene Reservierungen</p><p><?=$unsent?> lokale Bestellmails · <?=$unknown?> Zustellungen unklar</p></section>
<section><small>Öffentliche API</small><h2><?=$public['ordersEnabled']?'Bestellfunktion aktiv':'Bestellungen deaktiviert'?></h2>
<p><?=$matches?> von <?=count($items)?> lokalen IDs gefunden</p>
<p><?=$published?> veröffentlichte Preise</p>
<p>npnutrition.aharimani.de</p><p>Stand <?=date('d.m.Y · H:i',strtotime($public['timestamp']))?> Uhr</p></section>
<section><small><?=$manual?'Plesk · manuell erfasst':'Serverbericht'?></small><h2><?=count($server['products'])?> Artikel im Verkauf</h2>
<p><?=$server['counts']['orders']?> Bestellungen · <?=$server['counts']['invoices']?> Rechnungen</p>
<p><?=count(array_filter($server['checks']))?> von <?=count($server['checks'])?> Prüfungen konfiguriert</p>
<p>Stand <?=$manual?date('d.m.Y',strtotime($server['date'])):date('d.m.Y · H:i',strtotime($server['timestamp'])).' Uhr'?></p>
<details><summary>Serverkonfiguration</summary><?php foreach($status as $k=>$label):?><p><?=$label?> · <?=$server['checks'][$k]?'konfiguriert':'offen'?></p><?php endforeach?></details>
</section>
</div>
<h2>Artikelabgleich</h2>
<p class="muted">Preis und verfügbare Stückzahl je Quelle. Ein Strich bedeutet, dass der jeweilige Wert fehlt. Der Vergleich ändert keine Shopdaten.</p>
<form class="filterBar" method="get">
<input type="hidden" name="p" value="admin"><input type="hidden" name="tab" value="compare">
<input type="search" aria-label="Artikel suchen" name="find" placeholder="Artikel oder ID" value="<?=h($find)?>">
<select name="show" aria-label="Artikel filtern">
<?php foreach(['all'=>'Alle Artikel','missing'=>'Ohne Entwurfspreis','blocked'=>'API gesperrt','different'=>'Serverabweichungen'] as $k=>$label):?>
<option value="<?=$k?>" <?=$sub===$k?'selected':''?>><?=$label?></option><?php endforeach?></select><button class="btn">Filtern</button><a href="/?p=admin&amp;tab=compare">Zurücksetzen</a></form>

<?php
$n=0;
foreach($rows+($server['products']??[]) as $key=>$unused):
 $p=$rows[$key]??null;$api=$public['products'][$key]??null;$remote=$server['products'][$key]??null;
 if($find!==''&&stripos(($p['name']??'').' '.$key,$find)===false)continue;
 if($sub==='missing'&&($p['price']??0)>0)continue;
 if($sub==='blocked'&&!($api['blocked']??false))continue;
 if($sub==='different'&&$remote&&$p&&$p['price']===$remote['price']&&$p['stock']===$remote['stock'])continue;
 $n++;?>
<div class="compareRow"><div><b><?=h($p['name']??'Nur auf dem Server')?></b><div class="muted"><?=h($key)?></div></div>
<?php foreach(['Lokal'=>$p,'Öffentliche API'=>$api,'Server'=>$remote] as $label=>$source):?>
<div><small><?=$label?></small><b><?=($source['price']??0)>0?eur($source['price']):'–'?></b>
<?php if($source):?> · <?=$source['stock']?> Stk.<?php endif?>
<?php if($label==='Öffentliche API'&&($api['blocked']??false)):?><div class="muted">Gesperrt</div><?php endif?></div>
<?php endforeach?></div>
<?php endforeach;if(!$n):?><p>Keine passenden Artikel.</p><?php endif?>
