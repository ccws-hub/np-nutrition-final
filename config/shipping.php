<?php
// Versandzonen. Preise in Cent (brutto), Freigrenzen in Cent (Warenwert).
// ACHTUNG: Die EU-Preise sind Platzhalter, bis der Betreiber sie bestätigt ('confirmed' => true setzen).
$shop=require __DIR__.'/shop.php';
return [
 'confirmed'=>false,
 'countries'=>[
  'DE'=>'Deutschland','AT'=>'Österreich','BE'=>'Belgien','BG'=>'Bulgarien','HR'=>'Kroatien','CY'=>'Zypern','CZ'=>'Tschechien',
  'DK'=>'Dänemark','EE'=>'Estland','FI'=>'Finnland','FR'=>'Frankreich','GR'=>'Griechenland','HU'=>'Ungarn','IE'=>'Irland',
  'IT'=>'Italien','LV'=>'Lettland','LT'=>'Litauen','LU'=>'Luxemburg','MT'=>'Malta','NL'=>'Niederlande','PL'=>'Polen',
  'PT'=>'Portugal','RO'=>'Rumänien','SK'=>'Slowakei','SI'=>'Slowenien','ES'=>'Spanien','SE'=>'Schweden',
 ],
 'zones'=>[
  'DE'=>['name'=>'Deutschland','price'=>$shop['shipping'],'free_from'=>$shop['free_from'],'countries'=>['DE']],
  'EU1'=>['name'=>'EU Nachbarländer','price'=>990,'free_from'=>12900,'countries'=>['AT','BE','LU','NL','FR','DK','PL','CZ']],
  'EU2'=>['name'=>'Übrige EU','price'=>1490,'free_from'=>17900,'countries'=>['BG','HR','CY','EE','FI','GR','HU','IE','IT','LV','LT','MT','PT','RO','SK','SI','ES','SE']],
 ],
 // Postleitzahlenformate je Land (nach Entfernen von Leerzeichen und Großschreibung geprüft).
 'postal'=>[
  'DE'=>'[0-9]{5}','AT'=>'[0-9]{4}','BE'=>'[0-9]{4}','BG'=>'[0-9]{4}','HR'=>'[0-9]{5}','CY'=>'[0-9]{4}','CZ'=>'[0-9]{5}',
  'DK'=>'[0-9]{4}','EE'=>'[0-9]{5}','FI'=>'[0-9]{5}','FR'=>'[0-9]{5}','GR'=>'[0-9]{5}','HU'=>'[0-9]{4}','IE'=>'[A-Z0-9]{7}',
  'IT'=>'[0-9]{5}','LV'=>'LV[0-9]{4}','LT'=>'LT[0-9]{5}','LU'=>'[0-9]{4}','MT'=>'[A-Z]{3}[0-9]{4}','NL'=>'[0-9]{4}[A-Z]{2}',
  'PL'=>'[0-9]{5}','PT'=>'[0-9]{7}','RO'=>'[0-9]{6}','SK'=>'[0-9]{5}','SI'=>'[0-9]{4}','ES'=>'[0-9]{5}','SE'=>'[0-9]{5}',
 ],
];
