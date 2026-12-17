<?php
declare(strict_types=1);
// Standalone CLI. Place alongside the existing backend's live-account.php, outside public.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');
umask(0077);
$target=__DIR__.'/np-server-report.json';
$temp=null;
try{
 foreach(['live-account.php','live-invoice.php','live-stripe-live-http.php','live-public-storefront.php','live-stripe-sandbox.php'] as $file){
  if(!is_file(__DIR__.'/'.$file))throw new RuntimeException();
  require_once __DIR__.'/'.$file;
 }
 $c=liveAccountConfig();
 if(!$c)throw new RuntimeException();
 $db=liveAccountConnection($c);
 $db->exec('SET TRANSACTION READ ONLY');
 $db->beginTransaction();
 if($db->query('SELECT DATABASE()')->fetchColumn()!==$c['database'])throw new RuntimeException();
 $rows=[];
 foreach($db->query('SELECT id,unit_gross_cents,stock_on_hand,stock_reserved,tax_bps FROM np_live_products ORDER BY id') as $r){
  $rows[]=['id'=>(string)$r['id'],'price'=>(int)$r['unit_gross_cents'],'quantity'=>(int)$r['stock_on_hand'],'held'=>(int)$r['stock_reserved'],'tax'=>(int)$r['tax_bps']];
 }
 $counts=[];
 foreach(['orders'=>'np_live_orders','invoices'=>'np_live_invoices'] as $k=>$table){
  $counts[$k]=(int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
 }
 $db->rollBack();
 $checks=[
  'accounts'=>livePublicAccountPolicy($c),
  'shop'=>livePublicStorePolicy($c),
  'accountMail'=>($c['account_mail_enabled']??false)===true,
  'orderMail'=>livePaidConfirmationEnabled($c),
  'seller'=>liveInvoiceSeller($c)!==null,
  'invoiceDownload'=>($c['live_invoice_download_enabled']??false)===true,
  'stripeTest'=>liveStripeSandboxPolicy($c)!==null,
  'stripe'=>liveStripeHttpEnabled($c),
  'webhook'=>($c['live_stripe_webhook_enabled']??false)===true,
  'adminMfa'=>($c['live_admin_enabled']??false)===true&&($c['live_admin_mfa_enabled']??false)===true
 ];
 $report=json_encode(['schema'=>'np-report-1','timestamp'=>gmdate('c'),'products'=>$rows,'counts'=>$counts,'checks'=>$checks],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT);
 $temp=tempnam(__DIR__,'report-');
 if(!$temp||dirname($temp)!==__DIR__||file_put_contents($temp,$report)!==strlen($report)||!rename($temp,$target))throw new RuntimeException();
 echo "NP · Nur gelesen · ".count($rows)." Artikel · ".$counts['orders']." Bestellungen · ".$counts['invoices']." Rechnungen\n";
 foreach($checks as $key=>$ok)echo $key.' '.($ok?'configured':'open').PHP_EOL;
 echo "Private Datei: np-server-report.json · Keine Freigabe und kein Versand.\n";
}catch(Throwable){
 if(is_string($temp)&&is_file($temp))unlink($temp);
 fwrite(STDERR,"Kein neuer Bericht. Backend-Verzeichnis, PHP, Datenbank und private Konfiguration prüfen.\n");exit(1);
}
