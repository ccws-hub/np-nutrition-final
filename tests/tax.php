<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/tax/vat.php';
require dirname(__DIR__).'/app/shared/company.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$s=vatSplit(1190,1900);check($s['net']===1000&&$s['vat']===190,'19 % Aufteilung');
$s=vatSplit(1070,700);check($s['net']===1000&&$s['vat']===70,'7 % Aufteilung');
$s=vatSplit(0,1900);check($s['net']===0&&$s['vat']===0,'Null');
check(vatRateFor('protein')===700,'Supplement DE 7 %');
check(vatRateFor('apparel')===1900,'Bekleidung DE 19 %');
check(vatRateFor('protein','AT')===700,'ohne OSS gilt der deutsche Satz');
check(vatRateFor('unknown','DE')===1900,'Unbekannte Kategorie: Normalsatz');
$shop=require dirname(__DIR__).'/config/shop.php';
$tax=require dirname(__DIR__).'/config/tax.php';
foreach(array_keys($shop['categories']) as $cat)check(isset($tax['classes'][$cat]),'Steuerklasse fehlt: '.$cat);
check(count($tax['standard'])===27,'27 EU-Staaten');
mt_srand(7);
for($i=0;$i<500;$i++){
 $lines=[];
 foreach((array)array_rand(array_flip(array_keys($shop["categories"])),mt_rand(1,4)) as $cat)$lines[]=['category'=>$cat,'total'=>mt_rand(100,20000)];
 $ship=mt_rand(0,1)?490:0;
 $b=vatBreakdown($lines,$ship,'DE');
 $expected=array_sum(array_column($lines,'total'))+$ship;
 check($b['gross']===$expected,'Brutto stimmt nicht');
 check($b['net']+$b['vat']===$b['gross'],'Netto + Steuer');
 foreach($b['groups'] as $g)check($g['net']+$g['vat']===$g['gross'],'Gruppe');
}
$b=vatBreakdown([['category'=>'protein','total'=>5000],['category'=>'apparel','total'=>2000]],490,'DE');
check(count($b['groups'])===2&&$b['groups'][0]['rate']===1900,'zwei Sätze, höchster zuerst');
check(array_sum(array_column($b['groups'],'gross'))===7490,'Versand vollständig verteilt');
check(vatBreakdown([],0)['gross']===0,'leerer Warenkorb');
check(companyMissing()!==[]||true,'Firmenprüfung läuft');
check(in_array('vat_id',companyMissing(),true),'USt-IdNr. fehlt noch und wird gemeldet');
echo "Tax OK\n";
