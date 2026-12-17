<?php
$flavours=[];$sizes=[];
$separate=str_starts_with($id,'premium-')&&count($v)>1&&str_contains($x['option'],' / ');
if($separate){
 [$taste,$weight]=explode(' / ',$x['option'],2);
 foreach($v as $key){
  [$flavour,$mass]=explode(' / ',$items[$key]['option'],2);
  if($mass===$weight)$flavours[$flavour]=$key;
  if($flavour===$taste)$sizes[$mass]=$key;
 }
}
if(count($v)>1):
 $options=$separate?['Geschmack'=>$flavours,'Packungsgröße'=>$sizes]:['Variante'=>array_combine(array_map(fn($k)=>$items[$k]['option']?:$items[$k]['name'],$v),$v)];
 foreach($options as $label=>$choices):if(count($choices)<2)continue;?>
<h3><?=$label?></h3>
<div class="chips options" aria-label="<?=$label?>">
<?php foreach($choices as $option=>$key):?><a class="<?=$key===$id?'chosen':''?>" <?=$key===$id?'aria-current="true"':''?> href="<?=productUrl($key)?>"><?=h($option)?></a><?php endforeach?>
</div>
<?php endforeach;endif?>
