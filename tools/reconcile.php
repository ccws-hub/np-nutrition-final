<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$root=dirname(__DIR__);
require $root.'/app/bootstrap.php';
require $root.'/app/payments/stripe.php';
require $root.'/app/payments/reconciliation.php';
if(is_file($root.'/config/local.php'))define('NP_HOSTED_WORKER',true);
if(paymentMode()!=='stripe-test'||!is_file($root.'/storage/preview.sqlite')){
 fwrite(STDERR,"Stripe-Testzugang oder lokale Datenbank fehlt. Keine Änderungen.\n");exit(1);
}
date_default_timezone_set('Europe/Berlin');
$db=new PDO('sqlite:'.$root.'/storage/preview.sqlite');
$db->exec('PRAGMA busy_timeout=5000');
$result=reconcilePayments('stripeApi');
echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
exit($result['review']?2:0);
