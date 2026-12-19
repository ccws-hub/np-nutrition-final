<?php $register=$page==='register';?>
<section class="split account">
<div class="portrait"><img src="/assets/campaigns/banners/whey-double-chocolate-1000-wide.webp" alt=""><small>NP Nutrition &nbsp; / &nbsp; Köln</small></div>
<div class="detail">
<?php if(in_array($page,['verify','forgot','reset'],true)):require __DIR__.'/security.php';elseif($page==='help'):?>
<small>Service</small><h1>Versand</h1><p>Innerhalb Deutschlands berechnen wir <?=eur($config['shipping'])?>. Ab <?=eur($config['free_from'])?> entfällt der Versand.</p><p>In dieser Vorschau werden weder Zahlungen noch Lieferungen ausgelöst.</p><a class="btn" href="/?p=shop">Zum Sortiment</a>
<?php elseif($page==='account'):?>
<small>Mein Konto</small><h1>Hallo, <?=h($user['name'])?></h1><p><?=h($user['email'])?></p>
<?php $orders=query('SELECT o.*,f.stage FROM orders o LEFT JOIN fulfillment f ON o.id=f.order_id WHERE o.uid=? ORDER BY o.id DESC',[$user['id']])->fetchAll();
?>
<h3>Meine Testbestellungen</h3>
<?php if(!$orders):?><p>Du hast noch keine Bestellung gespeichert.</p><?php endif;
foreach($orders as $order):$summary=json_decode($order['summary'],true);?>
<details><summary>#<?=$order['id']?> · <?=$order['placed']?> · <?=eur($summary['total'])?></summary>
<?php foreach($summary['lines'] as $line):?><p><?=$line['qty']?> × <?=h($line['name'])?> · <?=eur($line['total'])?></p><?php endforeach?>Versand <?=!$summary['shipping']?'kostenlos':eur($summary['shipping'])?><?php if(in_array($summary['payment']??'',['simulated','stripe-test'],true)):?><p><?=stageName($order["stage"]??"new")?></p><p>Testzahlung bestätigt · <?=$summary['payment']==='stripe-test'?'Stripe-Test':'Simulation'?></p><a class="link" href="/?p=receipt&amp;order=<?=$order['id']?>">Zahlungsbestätigung ansehen</a><p><a class="link pdfLink" href="/?p=document&amp;order=<?=$order['id']?>">PDF-Testbeleg herunterladen</a></p><p><a class="link pdfLink" href="/?p=invoice&amp;order=<?=$order['id']?>">Rechnung (PDF) herunterladen</a></p><?php $ship=shipmentFor((int)$order['id']);if($ship):?><p>Versand mit <?=h($ship['carrier'])?> · Sendungsnummer <a class="link" href="<?=h(shippingUrl($ship['carrier'],$ship['tracking']))?>" rel="noopener noreferrer"><?=h($ship['tracking'])?></a></p><?php endif?><?php endif?></details>
<?php endforeach?>
<div class="row heading"><a href="/?p=shop" class="btn">Zum Shop</a><form method="post"><?php form('logout')?><button>Abmelden</button></form></div>
<?php else:?>
<small>Mein Konto</small><h1><?=$register?'Konto erstellen':'Willkommen zurück'?></h1>
<?php if(isset($_GET['changed'])):?><p role="status">Bitte melde dich mit deinem neuen Passwort an.</p><?php endif?>
<p class="muted"><?=defined('NP_HOSTED_PREVIEW')?'Geschützter Shop-Test':'Lokale Vorschau'?> · Bitte nur Testdaten verwenden.</p>
<form class="fields" method="post"><?php form($page)?>
<?php if($register):?><label>Vorname<input name="name" maxlength="80" autocomplete="given-name" required></label><?php endif?>
<label>E-Mail-Adresse<input type="email" name="email" autocomplete="username" required></label>
<label>Passwort<input type="password" minlength="12" maxlength="72" name="password" autocomplete="<?=$register?'new':'current'?>-password" placeholder="Mindestens 12 Zeichen" required></label>
<button class="btn"><?=$pages[$page]?> <?=icon('arrow')?></button></form>
<p><?=$register?'Schon registriert?':'Neu bei NP?'?> <a class="link" href="/?p=<?=$register?'login':'register'?><?=($_GET['next']??'')==='checkout'?'&next=checkout':''?>"><?=$register?'Anmelden':'Konto erstellen'?></a></p>
<?php if(!$register):?><a class="payLink" href="/?p=forgot<?=($_GET['next']??'')==='checkout'?'&amp;next=checkout':''?>">Passwort vergessen?</a><?php endif?>
<?php endif?></div></section>
