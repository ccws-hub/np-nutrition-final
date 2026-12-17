<dialog id="directory">
<div class="row"><h2>Kategorien</h2><button class="round" aria-label="Schließen">×</button></div>
<div class="directory">
<div class="sections"><a class="link" href="/supplements">Supplements A–Z →</a>
<?php foreach($cats as $k=>$label):?><button data-panel="<?=$k?>" aria-controls="group-<?=$k?>"><?=$label?> <?=icon('arrow')?></button><?php endforeach?>
<a href="/?p=shop">Alle Produkte</a></div>
<?php foreach($cats as $k=>$label):
 $list=array_filter($items,fn($row)=>$row['category']===$k&&!$row['parent']);

 usortByPremium($list);
?>
<section id="group-<?=$k?>" hidden>
<button class="back">← Kategorien</button>
<a class="allof" href="<?=categoryUrl($k)?>">Alle Produkte · <?=$label?> <?=icon('arrow')?></a>
<?php if(isset($families[$k])):?><div class="types"><?php foreach($families[$k] as $slug=>$family):?><a href="<?=categoryUrl($k,$slug)?>"><?=$family[0]?></a><?php endforeach?></div><?php endif?>
<small>Direkt zum Produkt</small>
<div class="quicklist"><?php foreach($list as $pk=>$entry):?><a href="<?=productUrl($pk)?>"><img loading="lazy" src="/<?=h($entry['image'])?>" alt=""><?=h($entry['title'])?></a><?php endforeach?></div>
</section>
<?php endforeach?>
</div></dialog>
