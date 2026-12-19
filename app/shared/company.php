<?php
declare(strict_types=1);
function companyInfo():array {
 static $company=null;
 return $company??=require dirname(__DIR__,2).'/config/company.php';
}
// Pflichtangaben nach § 5 DDG und für Rechnungen. Gibt die fehlenden Felder zurück.
function companyMissing():array {
 $c=companyInfo();$missing=[];
 foreach(['name','street','zip','city','managing_director','register_court','register_number','vat_id','phone','email'] as $key)
  if(trim((string)($c[$key]??''))==='')$missing[]=$key;
 if(($c['vat_id']??'')!==''&&!preg_match('/^DE[0-9]{9}$/D',$c['vat_id'])&&!in_array('vat_id',$missing,true))$missing[]='vat_id';
 return $missing;
}
