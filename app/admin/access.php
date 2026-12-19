<?php
declare(strict_types=1);
require_once __DIR__.'/mfa.php';
function adminHash():string {
 $path=dirname(__DIR__,2).'/storage/admin.hash';
 return is_file($path)?trim(file_get_contents($path)):'';
}
function adminCredentialKey():string {
 $hash=adminHash();$mfa=adminMfaFingerprint();
 if($hash===''||(defined('NP_HOSTED_PREVIEW')&&$mfa===''))return '';
 return hash('sha256',$hash.':'.$mfa);
}
function adminAllowed():bool {
 $key=adminCredentialKey();
 return $key!==''&&isset($_SESSION['adminUntil'])&&$_SESSION['adminUntil']>time()
  && (!defined('NP_HOSTED_PREVIEW')||hostedHttps())
  && hash_equals($key,(string)($_SESSION['adminKey']??''));
}
function adminPending():bool {
 $key=adminCredentialKey();
 return $key!==''&&adminMfaFingerprint()!==''&&($_SESSION['adminPendingUntil']??0)>time()
  && hash_equals($key,(string)($_SESSION['adminPendingKey']??''));
}
function adminFinish(string $key):never {
 auditLog('login','',!empty($GLOBALS['adminRecoveryUsed'])?'Recovery-Code verwendet':'MFA bestätigt');
 unset($_SESSION['adminPendingUntil'],$_SESSION['adminPendingKey']);
 session_regenerate_id(true);
 $_SESSION['adminUntil']=time()+1800;$_SESSION['adminKey']=$key;$_SESSION['token']=bin2hex(random_bytes(24));
 go('admin');
}
function adminAction(string $action,string $sku):string{
 if(defined('NP_HOSTED_PREVIEW')&&!hostedHttps())return 'HTTPS erforderlich.';
 if($action==='admin-login'){
  unset($_SESSION['adminUntil'],$_SESSION['adminKey'],$_SESSION['adminPendingUntil'],$_SESSION['adminPendingKey']);
  if(!allowedRequest('admin-password-global',30)||!allowedRequest('admin-password-'.($_SERVER['REMOTE_ADDR']??'unknown'),10))return 'Zu viele Anmeldeversuche. Bitte später erneut versuchen.';
  $hash=adminHash();$key=adminCredentialKey();$password=$_POST['password']??'';
  if(!$hash||$key===''||!is_string($password)||strlen($password)>256||!password_verify($password,$hash)){auditLog('login-failed','','Passwort');usleep(450000);return 'Anmeldung fehlgeschlagen oder MFA nicht eingerichtet.';}
  if(adminMfaFingerprint()==='')adminFinish($key); // Local CLI development only.
  session_regenerate_id(true);
  $_SESSION['adminPendingUntil']=time()+300;$_SESSION['adminPendingKey']=$key;$_SESSION['token']=bin2hex(random_bytes(24));
  go('admin');
 }
 if($action==='admin-verify'){
  if(!adminPending())return 'Bitte erneut mit dem Passwort anmelden.';
  if(!allowedRequest('admin-totp-global',20)||!allowedRequest('admin-totp-'.($_SERVER['REMOTE_ADDR']??'unknown'),8)){
   auditLog('mfa-rate-limited');unset($_SESSION['adminPendingUntil'],$_SESSION['adminPendingKey']);return 'Zu viele Codeversuche. Bitte später erneut anmelden.';
  }
  $code=$_POST['code']??'';$fingerprint=adminMfaFingerprint();$key=adminCredentialKey();
  if(!is_string($code)||!hash_equals((string)$_SESSION['adminPendingKey'],$key)||!adminVerifyTotp(trim($code),$fingerprint)){auditLog('mfa-failed');usleep(350000);return 'Authenticator-Code ungültig, abgelaufen oder bereits verwendet.';}
  adminFinish($key);
 }
 if($action==='admin-cancel'){
  unset($_SESSION['adminPendingUntil'],$_SESSION['adminPendingKey']);go('admin');
 }
 if(!adminAllowed())return 'Bitte erneut anmelden.';
 if($action==='admin-exit'){
  auditLog('logout');
  unset($_SESSION['adminUntil'],$_SESSION['adminKey']);
  session_regenerate_id(true);
  go('home');
 }
 if($action==='review-moderate'){
  $status=$_POST['status']??'';
  if(!is_string($status)||!reviewModerate($sku,$status))return 'Bewertung nicht geändert.';
  auditLog('review-moderate',$sku,$status);
  go('admin',['tab'=>'reviews']);
 }
 if($action==='inventory'){
  $price=trim($_POST['price']??'');
  $quantity=filter_var($_POST['quantity']??'',FILTER_VALIDATE_INT);
  $version=filter_var($_POST['version']??'',FILTER_VALIDATE_INT);
  if(!preg_match('/^([0-9]{1,5})(?:[.,]([0-9]{1,2}))?$/D',$price,$m)||$quantity===false||$version===false)return 'Bitte Preis und Bestand prüfen.';
  $cents=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
  if($cents<1 || !changeInventory($sku,$cents,$quantity,$version))return 'Änderung abgelehnt. Bitte Preis, Reservierungen und aktuellen Bestand prüfen.';
  auditLog('inventory',$sku,'Preis '.$cents.' Cent, Bestand '.$quantity);
  $_SESSION['adminNotice']='Gespeichert · '.$sku;
  go('admin',['find'=>substr($_GET['find']??'',0,100),'stock'=>$_GET['stock']??'all']);
 }
 if($action==='stage'){
  $to=$_POST['stage']??'';
  $from=['packed'=>'new','sent'=>'packed'][$to]??null;
  $carrier=is_string($_POST['carrier']??null)?$_POST['carrier']:'';
  $tracking=shippingTracking((string)($_POST['tracking']??''));
  if($to==='sent'&&(!isset(SHIPPING_CARRIERS[$carrier])||$tracking===''))return 'Bitte Versanddienstleister und gültige Sendungsnummer angeben.';
  if(!$from||!atomicWrite(function()use($to,$sku,$from,$carrier,$tracking){
   $order=query('SELECT uid,summary FROM orders WHERE id=?',[$sku])->fetch();
   if(!$order||!query('UPDATE fulfillment SET stage=? WHERE order_id=? AND stage=?',[$to,$sku,$from])->rowCount())return false;
   $detail=$from.' → '.$to;
   if($to==='sent'){
    query('INSERT INTO shipments(order_id,carrier,tracking,shipped_at) VALUES(?,?,?,?)',[$sku,$carrier,$tracking,gmdate('Y-m-d H:i:s')]);
    $detail.=' · '.$carrier.' '.$tracking;
    $payment=(json_decode($order['summary'],true)['payment']??'');
    dispatchMail((int)$order['uid'],(int)$sku,['carrier'=>$carrier,'tracking'=>$tracking],in_array($payment,['simulated','stripe-test'],true));
   }
   auditLog('order-stage',(string)$sku,$detail,true);
   return true;
  }))return 'Status bereits geändert. Bitte neu laden.';
  go('admin',['tab'=>'orders']);
 }
 return 'Aktion nicht verfügbar.';
}
function stageName(string $value):string{
 return ['new'=>'Eingegangen','packed'=>'Gepackt','sent'=>'Versandt'][$value]??'Eingegangen';
}
