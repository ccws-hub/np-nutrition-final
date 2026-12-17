<?php
$confirmed=$page==='receipt';
if(!$confirmed)$s=totals();
$mode=$confirmed?$s['payment']:paymentMode();
$stripe=$mode==='stripe-test';
?>
<section class="split payment">
 <div>
  <div class="payIcon" aria-hidden="true">
   <?php if($confirmed):?>
    <svg viewBox="0 0 48 48"><path d="M10 24l10 10 19-21"/></svg>
   <?php else:?>
    <svg viewBox="0 0 48 48"><rect x="4" y="10" width="40" height="28" rx="5"/><path d="M5 19h38M12 30h7"/></svg>
   <?php endif?>
  </div>
  <small>NP Nutrition &nbsp; / &nbsp; <?=$stripe?'Stripe-Test':'Lokale Vorschau'?></small>
  <?php if($confirmed):?>
   <h1 class="payTitle" role="status">Testzahlung bestätigt</h1>
   <p>Danke, <?=h($user['name'])?>! Deine Testbestellung ist gespeichert.</p>
   <p class="muted">Es wurde kein Geld abgebucht. Es erfolgt kein Versand.</p>
   <div class="payMeta"><span>Bestellnummer <b>#<?=$order['id']?></b></span><span>Datum <b><?=h($order['placed'])?></b></span></div>
  <?php else:?>
   <h1 class="payTitle">Zahlung prüfen</h1>
   <p>Prüfe deine Artikel und den Gesamtbetrag, bevor du die Testzahlung bestätigst.</p>
   <?php if($stripe):?>
   <?php if(isset($_GET['cancel'])):?><p role="status">Du bist zurück im Shop. Dein Warenkorb bleibt erhalten.</p><?php endif?>
   <p class="muted">Du wechselst zum Stripe-Testcheckout. Verwende ausschließlich Testdaten. Kein Versand.</p>
   <?php elseif($mode==='disabled'):?><p role="alert">Stripe-Testmodus unvollständig eingerichtet.</p>
   <?php else:?><p class="muted">Die Zahlung wird simuliert. Du brauchst keine Bankdaten. Es erfolgt kein Versand.</p><?php endif?>
  <?php endif?>
 </div>
 <aside>
  <h2>Deine Bestellung</h2>
  <?php foreach($s['lines'] as $line):?>
   <div class="line">
    <?php if(isset($items[$line['id']])):?><img src="/<?=h($items[$line['id']]['image'])?>" alt=""><?php else:?><span></span><?php endif?>
    <div><b><?=h($line['name'])?></b><br><?=$line['qty']?> Stück</div><b><?=eur($line['total'])?></b>
   </div>
  <?php endforeach?>
  <p class="row">Zwischensumme <b><?=eur($s['subtotal'])?></b></p>
  <p class="row">Versand <b><?=$s['shipping']?eur($s['shipping']):'Kostenlos'?></b></p>
  <h3 class="row">Gesamt <b><?=eur($s['total'])?></b></h3>
  <?php if($confirmed):?>
   <a class="btn" href="/?p=account">Zum Kundenkonto <?=icon('arrow')?></a>
   <a class="payLink" href="/?p=shop">Weiter einkaufen</a><a class="payLink pdfLink" href="/?p=document&amp;order=<?=$order['id']?>">PDF-Testbeleg herunterladen</a>
  <?php else:?>
   <form method="post"><?php form($stripe?'stripe-test':'simulate')?>
    <input type="hidden" name="nonce" value="<?=h($_SESSION['payment'])?>">
    <button class="btn" <?=$mode==='disabled'?'disabled':''?>><?=$stripe?'Weiter zu Stripe':'Testzahlung bestätigen'?> <?=icon('arrow')?></button>
   </form>
   <a class="payLink" href="/?p=cart">Zurück zum Warenkorb</a>
  <?php endif?>
 </aside>
</section>
