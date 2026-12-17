<?php if(!reviewsReady()):?><p>Bewertungsdatenbank noch nicht eingerichtet. Betreiber: tools/reviews-setup.php ausführen.</p><?php return;endif;
$entries=query("SELECT id,product_id,rating,body,status,test_only,created FROM reviews ORDER BY CASE WHEN status='pending' THEN 0 ELSE 1 END,id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);?>
<h2>Kundenbewertungen</h2><p class="muted">Testbewertungen bleiben auch nach Freigabe für öffentliche Besucher unsichtbar. Echte Bewertungen nicht wegen einer schlechten Sternezahl ausblenden.</p>
<?php if(!$entries):?><p>Noch keine Bewertungen vorhanden.</p><?php endif;foreach($entries as $entry):?>
<section class="reviewItem"><h3><?=h($items[$entry['product_id']]['title']??$entry['product_id'])?></h3>
<p><strong><?=h($entry['rating'])?> / 5</strong> · <?=h(['pending'=>'Zur Prüfung','approved'=>'Freigegeben','hidden'=>'Ausgeblendet'][$entry['status']]??'Unbekannt')?> · <?=$entry['test_only']?'Testbewertung':'Kaufbezogene Bewertung'?></p><p class="reviewText"><?=h($entry['body'])?></p>
<form method="post" class="row"><?php form('review-moderate',(string)$entry['id'])?><button class="btn" name="status" value="approved" <?=$entry['status']==='approved'?'disabled':''?>>Freigeben</button><button class="link" name="status" value="hidden" <?=$entry['status']==='hidden'?'disabled':''?>>Ausblenden</button></form></section>
<?php endforeach?>
