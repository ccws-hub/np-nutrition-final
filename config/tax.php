<?php
// Steuersätze in Hundertstel Prozent (1900 = 19 %). Vor dem Livegang mit dem Steuerberater prüfen.
return [
 'origin'=>'DE',
 // false: immer der deutsche Satz (Lieferschwelle für EU-Fernverkäufe nicht überschritten).
 // true: Satz des Ziellandes (OSS-Verfahren).
 'oss'=>false,
 'standard'=>[
  'DE'=>1900,'AT'=>2000,'BE'=>2100,'BG'=>2000,'HR'=>2500,'CY'=>1900,'CZ'=>2100,'DK'=>2500,'EE'=>2400,'FI'=>2550,
  'FR'=>2000,'GR'=>2400,'HU'=>2700,'IE'=>2300,'IT'=>2200,'LV'=>2100,'LT'=>2100,'LU'=>1700,'MT'=>1800,'NL'=>2100,
  'PL'=>2300,'PT'=>2300,'RO'=>2100,'SK'=>2300,'SI'=>2200,'ES'=>2100,'SE'=>2500,
 ],
 // Ermäßigter Satz je Land für Lebensmittel und Nahrungsergänzung. Nur Deutschland ist hinterlegt;
 // für andere Länder gilt bis zur Prüfung der Normalsatz.
 'reduced'=>['DE'=>700],
 // Steuerklasse je Shop-Kategorie (config/shop.php).
 'classes'=>[
  'protein'=>'reduced','creatine'=>'reduced','amino'=>'reduced','gainer'=>'reduced','snacks'=>'reduced','vital'=>'reduced',
  'preworkout'=>'reduced','carbs'=>'reduced','electrolytes'=>'reduced','definition'=>'reduced',
  'apparel'=>'standard','accessories'=>'standard',
 ],
];
