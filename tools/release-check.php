<?php
declare(strict_types=1);
// CLI only. Never print passwords, codes, customer data or provider keys.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');umask(0077);
$root=dirname(__DIR__);
$mode=$argv[1]??'--check';
if(!in_array($mode,['--check','--prepare'],true)){fwrite(STDERR,"Optionen: --check oder --prepare\n");exit(1);}
require_once $root.'/app/bootstrap.php';
require_once $root.'/app/shared/hosted-preview.php';
require_once $root.'/app/payments/stripe.php';
require_once $root.'/app/mail/smtp.php';
require_once $root.'/tools/database-verify.php';
define('NP_HOSTED_WORKER',true);
$results=[];
function releaseStatus(string $label,bool $ok,string $detail=''):void{
 global $results;
 $results[$label]=$ok;
 echo $label.': '.($ok?'OK':'OFFEN').($detail!==''?' | '.$detail:'').PHP_EOL;
}
echo "NP Nutrition | Funktionsabnahme Sandbox | Keine echten Zahlungen\n";
releaseStatus('PHP',PHP_VERSION_ID>=80400,PHP_VERSION);
releaseStatus('PDO MySQL',extension_loaded('pdo_mysql'));
releaseStatus('OpenSSL',extension_loaded('openssl'));
releaseStatus('Privater Speicher',is_dir($root.'/storage')&&is_writable($root.'/storage')&&!is_link($root.'/storage'));
releaseStatus('Private Konfiguration',serverSettings()!==[]);
releaseStatus('HTTPS Origin',hostedOrigin()!=='','Konfigurierte Ziel-Domain; keine HTTP-Pruefung');
try{
 foreach(['app','config','public','tools','views','tests'] as $folder){
  foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder,FilesystemIterator::SKIP_DOTS)) as $file){
   if($file->isFile()&&$file->getExtension()==='php')token_get_all(file_get_contents($file->getPathname()),TOKEN_PARSE);
  }
 }
 releaseStatus('PHP Syntax',true);
}catch(Throwable){releaseStatus('PHP Syntax',false);}
$verified=false;
if(extension_loaded('pdo_mysql'))$verified=verifyMariaDatabase();
releaseStatus('MariaDB Funktionslogik', $verified,'Nur temporaere Testtabellen');
try{$driver=configuredDatabaseDriver();}catch(Throwable){$driver='invalid';}
releaseStatus('Aktiver Datenbanktreiber',$driver==='mysql',$driver==='sqlite'?'Noch SQLite; database.driver nach erfolgreicher Pruefung auf mysql setzen':($driver==='mysql'?'MariaDB konfiguriert':'Konfiguration oder Schutzmarker ungueltig'));
$connected=false;$reviewSchema=false;
if($driver==='mysql'&&$verified){
 try{
  $db=openShopDatabase();
  $connected=mysqlDatabase();
  $n=(int)query('SELECT COUNT(*) FROM inventory')->fetchColumn();
  releaseStatus('Aktive Shop-Datenbank',$connected,'Artikel: '.$n);
  if($mode==='--prepare'){
   // An explicit opt-in; CREATE IF NOT EXISTS only. Never change stock or old reviews.
   $db->exec(reviewSchemaSql(true));
  }
  try{
   query('SELECT id,product_id,uid,order_id,rating,body,status,test_only,created FROM reviews WHERE 1=0');
   $reviewSchema=true;
  }catch(Throwable){}
  echo 'Kundenkonten: '.(int)query('SELECT COUNT(*) FROM users')->fetchColumn().' | Bestellungen: '.(int)query('SELECT COUNT(*) FROM orders')->fetchColumn().PHP_EOL;
 }catch(Throwable){if(!$connected)releaseStatus('Aktive Shop-Datenbank',false,'Verbindung oder Schema pruefen');}
}else releaseStatus('Aktive Shop-Datenbank',false,'MariaDB noch nicht aktiviert oder Logiktest offen');
releaseStatus('Bewertungen Schema',$reviewSchema,$mode==='--prepare'?'Aktive MariaDB; keine Bewertungen ueberschrieben':'Mit --prepare nach erfolgreicher MariaDB-Pruefung einrichten');
$db=null;
$admin=adminHash();
releaseStatus('Admin Passwort',$admin!==''&&password_get_info($admin)['algoName']!=='unknown','tools/admin.php');
releaseStatus('Admin Authenticator',adminMfaFingerprint()!=='','tools/admin-mfa.php --init');
releaseStatus('Kunden-Testzugang',hostedTestHash()!=='','tools/hosted-test.php; kein Code ausgegeben');
$smtp=smtpReady();
releaseStatus('SMTP Konfiguration',$smtp);
$socket=null;$smtpOk=false;
if($smtp){
 try{$socket=smtpConnect(serverSmtp());$smtpOk=true;}catch(Throwable){}
 finally{if(is_resource($socket))smtpClose($socket);}
}
releaseStatus('SMTP TLS und Anmeldung',$smtpOk,'Keine Testmail gesendet; Eingang separat pruefen');
$stripe=paymentMode()==='stripe-test';
releaseStatus('Stripe Sandbox Konfiguration',$stripe,'sk_test_, whsec_, stripe-test');
$api=false;
if($stripe){
 try{
  $list=stripeApi('?limit=1');
  $api=($list['object']??null)==='list'&&is_array($list['data']??null);
  foreach($list['data']??[] as $session)if(($session['livemode']??null)!==false)$api=false;
 }catch(Throwable){}
}
releaseStatus('Stripe Sandbox API',$api,'Nur lesender HTTPS-API-Aufruf; keine Checkout-Session erstellt');
echo "Cronjobs separat: mail-worker.php jede Minute; reconcile.php alle 5 Minuten.\n";
echo "End-to-End offen: Testmail-Eingang, Browser-Anmeldung mit MFA, Kundenkonto, echte Stripe-Sandbox-Zahlung, Webhook-Zustellung, Bestellbeleg und Bewertung.\n";
echo "Live-Verkauf bleibt gesperrt. Keine echten Kundendaten verwenden.\n";
$open=array_keys(array_filter($results,fn($ok)=>!$ok));
echo 'Technische Vorpruefung: '.($open?'OFFEN ('.count($open).')':'OK').' | '.(count($results)-count($open)).'/'.count($results).PHP_EOL;
exit($open?1:0);
