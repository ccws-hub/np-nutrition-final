<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
function must(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
$cfg=shippingConfig();
must(count($cfg['countries'])===27,'27 Länder');
must(array_keys($cfg['countries'])===array_keys(taxConfig()['standard']),'Länderliste = Steuerliste');
$seen=[];
foreach($cfg['zones'] as $zone)foreach($zone['countries'] as $c){must(isset($cfg['countries'][$c]),"Land $c unbekannt");must(!isset($seen[$c]),"Land $c doppelt");$seen[$c]=true;}
must(count($seen)===27,'jedes Land liegt in genau einer Zone');
foreach(array_keys($cfg['countries']) as $c)must(isset($cfg['postal'][$c]),"PLZ-Format fehlt: $c");
$shop=require dirname(__DIR__).'/config/shop.php';
must($cfg['zones']['DE']['price']===$shop['shipping']&&$cfg['zones']['DE']['free_from']===$shop['free_from'],'Deutschland folgt shop.php');
foreach([['DE','50667'],['AT','1010'],['NL','1011 AB'],['NL','1011ab'],['PL','00-950'],['PT','1000-001'],['IE','D02 X285'],['MT','VLT 1117'],['LV','LV-1050'],['LT','LT-01100'],['SE','111 22'],['CZ','110 00'],['GR','105 57']] as [$c,$z])
 must(postalValid($c,$z),"PLZ gültig $c $z");
foreach([['DE','5066'],['DE','506677'],['DE','5066A'],['AT','10100'],['NL','10111'],['PL','00950X'],['DE','50667<script>'],['DE',"50667\n1"],['DE',''],['US','90210'],['XX','12345']] as [$c,$z])
 must(!postalValid($c,$z),"PLZ ungültig $c ".json_encode($z));
must(shippingCost(0)===0,'leerer Warenkorb ohne Versand');
must(shippingCost(7499,'DE')===490&&shippingCost(7500,'DE')===0,'DE Freigrenze');
must(shippingCost(12899,'AT')===990&&shippingCost(12900,'AT')===0,'EU1 Freigrenze');
must(shippingCost(100,'ES')===1490&&shippingCost(17900,'ES')===0,'EU2');
must(shippingCost(100,'US')===490,'unbekanntes Land fällt auf DE zurück');
must(shippingConfirmed()===false,'EU-Preise sind noch nicht bestätigt');
// Warenkorb mit Land
$config=$shop;
$items=json_decode(file_get_contents(dirname(__DIR__).'/data/catalog/products.json'),true,flags:JSON_THROW_ON_ERROR);
$id=array_key_first(array_filter($items,fn($x)=>($x['price']??0)>0&&$x['kind']!=='variable'&&($x['category']??'')==='protein'));
must($id!==null,'Testartikel vorhanden');
$_SESSION=['cart'=>[$id=>1],'token'=>'x'];
$de=totals();must($de['country']==='DE'&&$de['shipping']===shippingCost($de['subtotal'],'DE'),'Standardland DE');
$_SESSION['country']='AT';$at=totals();
must($at['country']==='AT'&&$at['shipping']===shippingCost($at['subtotal'],'AT'),'Warenkorb nach Österreich');
must($at['tax']['country']==='AT'&&$at['tax']['gross']===$at['total'],'Steuer folgt dem Land und summiert auf Gesamt');
$_SESSION['country']='ZZ';must(totals()['country']==='DE','ungültiges Land in der Session fällt auf DE zurück');
echo "Shipping OK\n";
