<?php
$entries=[];
foreach($families as $section=>$types)foreach($types as $slug=>$family)
 $entries[]=['label'=>$family[0],'path'=>categoryUrl($section,$slug),'parent'=>$cats[$section],'pic'=>$items[$family[1]]['image'],'count'=>count($family)-1];
usort($entries,fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
?>
<div class="crumb"><a href="/">Startseite</a> / Kategorien</div>
<div class="row heading"><h1>Supplements A–Z</h1>
<label class="search"><?=icon('search')?><input id="findType" type="search" placeholder="z. B. Magnesium" aria-label="Produktart finden"></label></div>
<div class="directoryGrid">
<?php foreach($entries as $entry):?>
<a href="<?=$entry['path']?>"><img src="/<?=h($entry['pic'])?>" alt="" loading="lazy"><div><small><?=$entry['parent']?></small><h3><?=$entry['label']?></h3><span class="muted"><?=$entry['count']?> <?=$entry['count']===1?'Produkt':'Produkte'?></span></div><?=icon('arrow')?></a>
<?php endforeach?>
</div>
<p id="none" hidden>Keine passende Produktart gefunden. <a class="link" href="/?p=shop">Alle Produkte ansehen</a></p>
