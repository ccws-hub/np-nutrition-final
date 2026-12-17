<?php $group=groupOf($id);$rs=reviewStats($group);$rows=reviewRows($group);?>
<section id="reviews" class="reviewSection" aria-labelledby="review-heading">
<div class="row heading"><h2 id="review-heading">Kundenbewertungen</h2><span><?=h($rs['n'])?> Bewertungen</span></div>
<?php if($rs['n']):?><div class="reviewSummary"><?php reviewStars($rs)?> <strong><?=number_format($rs['average'],1,',','.')?> / 5</strong></div><?php else:?><p class="muted">Für dieses Produkt liegen noch keine veröffentlichten Bewertungen vor.</p><?php endif?>
<p class="muted">Bewertungen werden einer bestätigten Bestellung zugeordnet. Testbestellungen sind keine echten Käufe; ihre Bewertungen bleiben im geschützten Testbetrieb.</p>
<?php if(isset($_SESSION['reviewNotice'])):?><p role="status"><?=h($_SESSION['reviewNotice'])?></p><?php unset($_SESSION['reviewNotice']);endif?>
<?php foreach($rows as $entry):?><article class="reviewItem"><div class="reviewMeta"><span class="reviewStars" aria-label="<?=h($entry['rating'])?> von 5 Sternen"><?=str_repeat('★',(int)$entry['rating']).str_repeat('☆',5-(int)$entry['rating'])?></span><span class="reviewBadge"><?=$entry['test_only']?'Testbestellung':'Verifizierter Kauf'?></span><time><?=date('d.m.Y',(int)$entry['created'])?></time></div><p class="reviewText"><?=h($entry['body'])?></p></article><?php endforeach?>
<?php if(reviewsReady()&&reviewsTestVisible()):?>
<?php if($user&&reviewPurchase((int)$user['id'],$group)):?>
<?php if(query('SELECT 1 FROM reviews WHERE uid=? AND product_id=?',[$user['id'],$group])->fetchColumn()):?><p>Du hast bereits eine Bewertung abgegeben.</p><?php else:?>
<form method="post" class="fields reviewForm"><?php form('review',$id)?><h3>Deine Testbewertung</h3><fieldset><legend>Sterne</legend><div class="ratingChoices"><?php for($i=1;$i<=5;$i++):?><label><input type="radio" name="rating" value="<?=$i?>" required> <?=$i?> ★</label><?php endfor?></div></fieldset><label>Deine Erfahrung<textarea name="body" minlength="10" maxlength="1000" rows="4" required></textarea></label><button class="btn">Bewertung absenden</button></form>
<?php endif;elseif($user):?><p>Nach einer bestätigten Testbestellung kannst du dieses Produkt bewerten.</p><?php else:?><a class="payLink" href="/?p=login">Anmelden, um eine Bewertung abzugeben</a><?php endif?>
<?php endif?></section>
