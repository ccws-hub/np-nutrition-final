<?php
declare(strict_types=1);
function adminHash():string {
 $path=dirname(__DIR__,2).'/storage/admin.hash';
 return is_file($path)?trim(file_get_contents($path)):'';
}
function adminAllowed():bool {
 return isset($_SESSION['adminUntil']) && $_SESSION['adminUntil']>time()
  && adminHash()!=='' && hash_equals(hash('sha256',adminHash()),$_SESSION['adminKey']??'');
}
function adminAction(string $action,string $sku):string{
 if($action==='admin-login'){
  $hash=adminHash();
  if(!$hash||!password_verify((string)($_POST['password']??''),$hash)){usleep(450000);return 'Anmeldung fehlgeschlagen.';}
  session_regenerate_id(true);
  $_SESSION['adminUntil']=time()+1800;
  $_SESSION['adminKey']=hash('sha256',$hash);
  $_SESSION['token']=bin2hex(random_bytes(24));
  go('admin');
 }
 if(!adminAllowed())return 'Bitte erneut anmelden.';
 if($action==='admin-exit'){
  unset($_SESSION['adminUntil'],$_SESSION['adminKey']);
  session_regenerate_id(true);
  go('home');
 }
 if($action==='inventory'){
  $price=trim($_POST['price']??'');
  $quantity=filter_var($_POST['quantity']??'',FILTER_VALIDATE_INT);
  $version=filter_var($_POST['version']??'',FILTER_VALIDATE_INT);
  if(!preg_match('/^([0-9]{1,5})(?:[.,]([0-9]{1,2}))?$/D',$price,$m)||$quantity===false||$version===false)return 'Bitte Preis und Bestand prüfen.';
  $cents=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
  if($cents<1 || !changeInventory($sku,$cents,$quantity,$version))return 'Änderung abgelehnt. Bitte Preis, Reservierungen und aktuellen Bestand prüfen.';
  $_SESSION['adminNotice']='Gespeichert · '.$sku;
  go('admin',['find'=>substr($_GET['find']??'',0,100),'stock'=>$_GET['stock']??'all']);
 }
 if($action==='stage'){
  $to=$_POST['stage']??'';
  $from=['packed'=>'new','sent'=>'packed'][$to]??null;
  if(!$from||!query('UPDATE fulfillment SET stage=? WHERE order_id=? AND stage=?',[$to,$sku,$from])->rowCount())return 'Status bereits geändert. Bitte neu laden.';
  go('admin',['tab'=>'orders']);
 }
 return 'Aktion nicht verfügbar.';
}
function stageName(string $value):string{
 return ['new'=>'Eingegangen','packed'=>'Gepackt','sent'=>'Versand simuliert'][$value]??'Eingegangen';
}
