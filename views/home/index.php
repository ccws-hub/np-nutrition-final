<nav class="npRail" aria-label="Kategorien">
<?php foreach($categoryImages+['preworkout'=>'source-16735','carbs'=>'rice','electrolytes'=>'source-16879','definition'=>'source-16854'] as $k=>$key):?>
<a href="<?=categoryUrl($k)?>"><img alt="" src="/<?=h($items[$key]['image'])?>"><b><?=h($cats[$k])?></b></a>
<?php endforeach?>
<a href="/supplements"><span><?=icon('arrow')?></span><b>Alle Kategorien</b></a>
</nav>
<section class="hero" aria-label="Premium-Auswahl">
<?php foreach($config['features'] as $slug=>[$label,$title,$desc]):$first=$slug===array_key_first($config['features']);?>
<div class="slide <?=$first?'active':''?>" <?=$first?'':'inert'?>>
<img src="/assets/campaigns/banners/<?=$slug?>-wide.webp" alt="" fetchpriority="<?=$first?'high':'low'?>">
<div class="copy"><small>NP Premium &nbsp; / &nbsp; <?=$label?></small><h1><?php foreach(explode(' ',$title) as $word):?><span class="mask"><span><?=h($word)?></span></span> <?php endforeach?></h1>
<p><?=$desc?></p><a class="btn white" href="<?=productUrl('premium-'.$slug)?>">Jetzt entdecken <?=icon('arrow')?></a></div></div>
<?php endforeach?>
<div class="sparks" aria-hidden="true"><?php for($i=0;$i<9;$i++):?><i></i><?php endfor?></div>
<div class="controls"><div id="dots"><?php foreach(array_values($config['features']) as $n=>$slide):?><button aria-label="<?=$slide[1]?>" aria-current="<?=$n===0?'true':'false'?>"></button><?php endforeach?></div><button class="round" id="prev" aria-label="Zurück"><?=icon('arrow')?></button><button class="round" id="next" aria-label="Weiter"><?=icon('arrow')?></button></div></section>
<section class="training">
 <img src="/assets/campaigns/training.jpg" alt="" loading="lazy">
 <div><small>NP Nutrition &nbsp; / &nbsp; Training</small>
 <h2>Dein Training beginnt vor dem ersten Satz.</h2>
 <a class="btn white" href="#moment">Finde deinen Moment <?=icon('arrow')?></a></div>
</section>
<div class="row heading"><h2>Entdecke das NP-Sortiment</h2><a href="/supplements">A–Z <?=icon('arrow')?></a></div>
<div class="categories"><?php foreach(['protein'=>0,'creatine'=>2,'amino'=>1,'gainer'=>5,'snacks'=>3,'vital'=>7] as $k=>$idx):?>
<a href="<?=categoryUrl($k)?>"><img loading="lazy" alt="" src="/<?=h($items['premium-'.$config['picks'][$idx]]['image'])?>"><b><?=$cats[$k]?></b></a><?php endforeach?></div>
<div class="row heading" id="moment"><h2>Dein Moment</h2></div>
<section class="moments" aria-label="Produkte für deinen Alltag">
<?php foreach([[1,'Vor dem Training','EAA Cherry'],[0,'Nach dem Training','Whey Double Chocolate'],[3,'Für unterwegs','Protein Oats Blueberry']] as [$idx,$when,$name]):
$slug=$config['picks'][$idx];?>
<a href="<?=productUrl('premium-'.$slug)?>"><img loading="lazy" src="/assets/campaigns/banners/<?=$slug?>-wide.webp" alt=""><div><small><?=$when?></small><h3><?=$name?> <?=icon('arrow')?></h3></div></a>
<?php endforeach?>
</section>
<div class="row heading"><h2>NP Premium</h2><a href="/?p=shop&premium=1">Alle ansehen <?=icon('arrow')?></a></div>
<?php cards(array_map(fn($slug)=>'premium-'.$slug,$config['picks']));?>
<div class="row heading"><h2>Unser Sortiment</h2><a href="/?p=shop">Alle Produkte <?=icon('arrow')?></a></div>
<?php cards(['source-16826','source-14876','source-15637','source-15652','source-15649','source-15610']);?>
