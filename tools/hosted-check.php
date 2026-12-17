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
 $integrity=query('PRAGMA quick_check')->fetchColumn();
 statusLine('SQLite Datenbank',$integrity==='ok');
 statusLine('Privater Speicher',is_writable($root.'/storage'));
 $tables=['users','identities','orders','outbox','inventory','reservations','fulfillment','attempts'];
 foreach($tables as $table){
  $n=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
  echo $table.': '.$n.PHP_EOL;
 }
 statusLine('SMTP Konfiguration',smtpReady(),'Zustellung separat testen',false);
 statusLine('Stripe Sandbox Konfiguration',paymentMode()==='stripe-test','Webhook und Testzahlung separat testen',false);
 statusLine('Admin Testzugang',adminHash()!=='','',false);
 echo "Datenbank: storage/preview.sqlite | Keine Produktionsdaten".PHP_EOL;
}catch(Throwable $e){
 statusLine('Serverpruefung',false,'Syntax, Dateirechte oder Konfiguration prüfen; Serverprotokoll ansehen.');
}
exit($failed?1:0);
