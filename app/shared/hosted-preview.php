<?php
declare(strict_types=1);
// Server test access is independent of customer and administrator passwords.
function hostedHttps():bool {
 return in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true);
}
function hostedTestHash():string {
 $path=dirname(__DIR__,2).'/storage/hosted-test.hash';
 $hash=is_file($path)?trim((string)file_get_contents($path)):'';
 return preg_match('/^[a-f0-9]{64}$/D',$hash)?$hash:'';
}
function hostedTestAllowed():bool {
 $hash=hostedTestHash();
 $ok=hostedHttps() && $hash!=='' && isset($_SESSION['hostedTestUntil'],$_SESSION['hostedTestKey'])
  && $_SESSION['hostedTestUntil']>time()
  && hash_equals($hash,(string)$_SESSION['hostedTestKey']);
 if(!$ok && isset($_SESSION['hostedTestUntil'])){
  $admin=array_intersect_key($_SESSION,array_flip(['adminUntil','adminKey','adminPendingUntil','adminPendingKey']));
  $_SESSION=$admin+['cart'=>[],'saved'=>[],'token'=>bin2hex(random_bytes(24)),'uid'=>0];
  session_regenerate_id(true);
 }
 return $ok;
}
function hostedTestPage():never {
 if(!hostedHttps()){
  http_response_code(403);exit('Testzugang erst mit gültigem HTTPS verfügbar.');
 }
 if(hostedTestAllowed()){go('home');}
 $hash=hostedTestHash();
 $error='';
 if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
  if($hash==='' || !is_string($_POST['token']??null) || !hash_equals($_SESSION['token'],$_POST['token'])){
   http_response_code(403);exit('Testzugang nicht verfügbar. Bitte Seite neu laden.');
  }
  $code=$_POST['access']??'';
  if(is_string($code))$code=strtolower(trim($code));
  if(is_string($code) && preg_match('/^[a-f0-9]{48}$/D',$code) && hash_equals($hash,hash('sha256',$code))){
   session_regenerate_id(true);
   $_SESSION['hostedTestUntil']=time()+3600;
   $_SESSION['hostedTestKey']=$hash;
   $_SESSION['token']=bin2hex(random_bytes(24));
   go('home');
  }
  usleep(300000);
  $error='Testcode ungültig. Verwende den neuesten 48-stelligen Code aus der einmaligen CLI-Ausgabe, ohne weitere Zeichen.';
  http_response_code(403);
 }
 ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NP Nutrition · Testzugang</title><link rel="stylesheet" href="/assets/styles/shop.css"><link rel="stylesheet" href="/assets/styles/typography.css"></head><body><main class="wrap"><h1>Geschützter Shop-Test</h1><p>Nur für autorisierte Tester. Bitte ausschließlich fiktive Kundendaten verwenden. Keine echten Zahlungen und kein Versand.</p><?php if($error):?><p role="alert"><?=h($error)?></p><?php endif?>
<?php if($hash!==''):?><form method="post" class="fields"><input type="hidden" name="token" value="<?=h($_SESSION['token'])?>"><label>Testcode<input type="password" name="access" autocomplete="off" maxlength="128" required></label><button class="btn">Testzugang öffnen</button></form><?php else:?><p>Der Testzugang wurde noch nicht eingerichtet.</p><?php endif?><p><a href="/">Zur Startseite</a></p></main></body></html>
<?php
 exit;
}
