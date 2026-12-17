<?php if($cat&&!$saved&&$term===''):
 $heading=$families[$cat][$type][0]??$cats[$cat];
 $cover=$families[$cat][$type][1]??$categoryImages[$cat]??($keys[0]??null);?>
<div class="crumb"><a href="/">Startseite</a> / <a href="/?p=shop">Sortiment</a><?php if($type):?> / <a href="<?=categoryUrl($cat)?>"><?=$cats[$cat]?></a><?php endif?></div>
<div class="categoryHero">
<div><small>NP Nutrition &nbsp; / &nbsp; <?=$cats[$cat]?></small><h1><?=h($heading)?></h1>
<?php if($type==='whey-protein'):?><p>Von Double Chocolate bis Pistachio. Wähle dein Whey und entdecke die verfügbaren Sorten und Größen.</p><?php endif?></div>
<?php if($cover):?><img src="/<?=h($items[$cover]['image'])?>" alt=""><?php endif?>
</div>
<?php if(isset($families[$cat])):?><div class="typeStrip <?=count($families[$cat])>10?'many':''?>">
<a class="<?=$type===''?'activeType':''?>" href="<?=categoryUrl($cat)?>">Alle <?=$cats[$cat]?></a>
<?php
$choices=$families[$cat];
if($type!==''){
 $choices=[$type=>$choices[$type]]+$choices;
 if(count($choices)>10)$choices=array_slice($choices,0,6,true);
}
foreach($choices as $slug=>$family):?><a class="<?=$type===$slug?'activeType':''?>" href="<?=categoryUrl($cat,$slug)?>"><img alt="" src="/<?=h($items[$family[1]]['image'])?>"><?=$family[0]?></a><?php endforeach?>
<?php if(count($choices)<count($families[$cat])):?><a href="<?=categoryUrl($cat)?>">Alle <?=count($families[$cat])?> Arten →</a><?php endif?></div><?php endif?>
<?php endif?>
