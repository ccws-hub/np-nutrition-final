<?php
declare(strict_types=1);
function taxConfig():array {
 static $tax=null;
 return $tax??=require dirname(__DIR__,2).'/config/tax.php';
}
function taxCountries():array {return array_keys(taxConfig()['standard']);}
function taxClassFor(string $category):string {return taxConfig()['classes'][$category]??'standard';}
// Steuersatz in Hundertstel Prozent für Kategorie und Lieferland.
function vatRateFor(string $category,string $country='DE'):int {
 $t=taxConfig();$origin=$t['origin'];
 $country=strtoupper($country);
 if(!$t['oss']||!isset($t['standard'][$country]))$country=$origin;
 $class=taxClassFor($category);
 if($class==='reduced'&&isset($t['reduced'][$country]))return (int)$t['reduced'][$country];
 return (int)$t['standard'][$country];
}
// Aufteilung eines Bruttobetrags in Netto und Steuer (kaufmännisch gerundet).
function vatSplit(int $gross,int $rate):array {
 $vat=intdiv($gross*$rate*2+(10000+$rate),2*(10000+$rate));
 return ['net'=>$gross-$vat,'vat'=>$vat];
}
// Steuerübersicht je Satz. Versandkosten werden anteilig auf die Warenwerte der Steuersätze verteilt.
function vatBreakdown(array $lines,int $shipping,string $country='DE'):array {
 $gross=[];$goods=0;
 foreach($lines as $line){
  $rate=vatRateFor((string)($line['category']??''),$country);
  $gross[$rate]=($gross[$rate]??0)+(int)$line['total'];$goods+=(int)$line['total'];
 }
 if($shipping>0){
  if(!$gross)$gross[vatRateFor('',$country)]=$shipping;
  else{
   arsort($gross);$left=$shipping;$shares=[];
   foreach($gross as $rate=>$value){$shares[$rate]=intdiv($shipping*$value,$goods);$left-=$shares[$rate];}
   foreach($shares as $rate=>$share)$gross[$rate]+=$share;
   $gross[array_key_first($gross)]+=$left; // Rundungsrest an den größten Warenwert
  }
 }
 krsort($gross);
 $groups=[];$net=$vat=$sum=0;
 foreach($gross as $rate=>$value){
  $part=vatSplit($value,$rate);
  $groups[]=['rate'=>$rate,'gross'=>$value,'net'=>$part['net'],'vat'=>$part['vat']];
  $net+=$part['net'];$vat+=$part['vat'];$sum+=$value;
 }
 return ['country'=>strtoupper($country),'groups'=>$groups,'net'=>$net,'vat'=>$vat,'gross'=>$sum];
}
function ratePercent(int $rate):string {return rtrim(rtrim(number_format($rate/100,2,',',''),'0'),',').' %';}
