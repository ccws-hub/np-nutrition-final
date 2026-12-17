<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$root=dirname(__DIR__);
ini_set('display_errors','0');
$failed=false;
function statusLine(string $label,bool $ok,string $detail='',bool $required=true):void{
 global $failed;
 echo $label.': '.($ok?'OK':'OFFEN').($detail!==''?' | '.$detail:'').PHP_EOL;
 if(!$ok&&$required)$failed=true;
}
echo "NP Nutrition | Plesk Sandbox | Keine echten Zahlungen".PHP_EOL;
statusLine('PHP',PHP_VERSION_ID>=80400,PHP_VERSION);
statusLine('PDO SQLite',extension_loaded('pdo_sqlite'));
 statusLine('PDO MySQL',extension_loaded('pdo_mysql'),'',false);
statusLine('OpenSSL',extension_loaded('openssl'));
if(!extension_loaded('pdo_sqlite')||!extension_loaded('openssl'))exit(1);
try{
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file){
  if(!$file->isFile()||$file->getExtension()!=='php'||str_starts_with($file->getPathname(),$root.'/storage/'))continue;
  token_get_all(file_get_contents($file->getPathname()),TOKEN_PARSE);
 }
 statusLine('PHP Syntax',true);
 require $root.'/app/bootstrap.php';
 require $root.'/app/payments/stripe.php';
 define('NP_HOSTED_WORKER',true);
 boot(false);
 stripeTable();
 $integrity=mysqlDatabase()?(query('SELECT 1')->fetchColumn()==1?'ok':'fail'):query('PRAGMA quick_check')->fetchColumn();
 statusLine(mysqlDatabase()?'MariaDB Datenbank':'SQLite Datenbank',$integrity==='ok');
 statusLine('Privater Speicher',is_writable($root.'/storage'));
 $tables=['users','identities','orders','outbox','inventory','reservations','fulfillment','attempts'];
 foreach($tables as $table){
  $n=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
  echo $table.': '.$n.PHP_EOL;
 }
 // Report field validity, never values, passwords or key fragments.
 $private=$root.'/config/local.php';
 statusLine('config/local.php vorhanden',is_file($private),'',false);
 statusLine('config/local.php lesbar',is_readable($private),'',false);
 $settings=serverSettings();
 statusLine('Konfiguration geladen',!empty($settings),'PHP-Datei muss ein Array zurueckgeben',false);
 if($settings){
  $smtp=serverSmtp();$stripe=serverStripe();
  $nonempty=fn($v)=>is_string($v)&&trim($v)!==''&&!preg_match('/[\r\n\x00]/',$v);
  statusLine('smtp Abschnitt',isset($settings['smtp'])&&is_array($settings['smtp']),'',false);
  statusLine('smtp.enabled',($smtp['enabled']??null)===true,'Boolean true',false);
  statusLine('smtp.host',$nonempty($smtp['host']??null)&&preg_match('/^[a-zA-Z0-9.-]+$/D',$smtp['host'])===1,'Nur Servername ohne Protokoll',false);
  statusLine('smtp.port',in_array($smtp['port']??null,[465,587],true),'465 oder 587 als Zahl',false);
  foreach(['user','password'] as $field){
   statusLine('smtp.'.$field,$nonempty($smtp[$field]??null)&&!str_starts_with($smtp[$field],'HIER_'),'Wert nicht angezeigt',false);
  }
  foreach(['from','recipient'] as $field){
   statusLine('smtp.'.$field,$nonempty($smtp[$field]??null)&&filter_var($smtp[$field],FILTER_VALIDATE_EMAIL)!==false,'Gueltige E-Mail-Adresse',false);
  }
  statusLine('SMTP Socket',function_exists('stream_socket_client'),'',false);
  statusLine('stripe Abschnitt',isset($settings['stripe'])&&is_array($settings['stripe']),'',false);
  statusLine('stripe.mode',($stripe['mode']??null)==='stripe-test','stripe-test',false);
  statusLine('stripe.key',is_string($stripe['key']??null)&&preg_match('/^sk_test_[a-zA-Z0-9]+$/D',$stripe['key'])===1,'Nur Sandbox Secret Key',false);
  statusLine('stripe.webhook',is_string($stripe['webhook']??null)&&preg_match('/^whsec_[a-zA-Z0-9]+$/D',$stripe['webhook'])===1,'Signing Secret',false);
 }
 statusLine('SMTP Konfiguration',smtpReady(),'Zustellung separat testen',false);
 echo 'Freigegebene Testpostfaecher: '.count(smtpRecipients(serverSmtp())).PHP_EOL;
 statusLine('Shop Origin',hostedOrigin()!=='','HTTPS Domain',false);
 statusLine('Testcode-Datei',is_readable($root.'/storage/hosted-test.hash'),'Kein Code ausgegeben',false);
 statusLine('Stripe Sandbox Konfiguration',paymentMode()==='stripe-test','Webhook und Testzahlung separat testen',false);
 statusLine('Admin Testzugang',adminHash()!=='','',false);
 statusLine('Admin MFA',adminMfaFingerprint()!=='','',false);
 statusLine('Bewertungen Schema',reviewsReady(),'tools/reviews-setup.php',false);
 echo 'Datenbank: '.(mysqlDatabase()?'MariaDB':'storage/preview.sqlite').' | Keine Produktionsdaten'.PHP_EOL;
}catch(Throwable $e){
 statusLine('Serverpruefung',false,'Syntax, Dateirechte oder Konfiguration prüfen; Serverprotokoll ansehen.');
}
exit($failed?1:0);
