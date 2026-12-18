<?php
ini_set('display_errors','0');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self' https://checkout.stripe.com; frame-ancestors 'none'; object-src 'none'");
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
$localPreview=PHP_SAPI==='cli-server' && in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
$method=$_SERVER['REQUEST_METHOD']??'';
$requestPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
if(!$localPreview){
 define('NP_HOSTED_PREVIEW',true);
 if(!in_array($method,['GET','HEAD','POST'],true)){http_response_code(405);exit;}
 foreach($_GET as $value){if(!is_string($value)){http_response_code(400);exit;}}
}
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/payments/stripe.php';
if(!$localPreview && $requestPath==='/stripe-webhook'){
 // Stripe calls this endpoint directly without a browser session.
 if($method!=='POST'||!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)){http_response_code(404);exit;}
 define('NP_HOSTED_WEBHOOK',true);
 if(paymentMode()!=='stripe-test'){http_response_code(404);exit;}
 $raw=file_get_contents('php://input',false,null,0,1048577);
 $signature=$_SERVER['HTTP_STRIPE_SIGNATURE']??'';
 if(!is_string($raw)||strlen($raw)>1048576||!is_string($signature)||strlen($signature)>4096){http_response_code(400);exit;}
 boot(false);
 stripeTable();
 http_response_code(stripeEvent($raw,$signature,stripeWebhookSecret()));
 exit;
}
boot();
$hostedTest=false;
if(!$localPreview){
 require dirname(__DIR__).'/app/shared/hosted-preview.php';
 if(in_array($requestPath,['/','/index.php'],true)&&($_GET['p']??'')==='hosted-test')hostedTestPage();
 $hostedTest=hostedTestAllowed();
 if($hostedTest)define('NP_HOSTED_TEST',true);
}
if(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/stripe-webhook'){
 if(paymentMode()!=='stripe-test'||$_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(404);exit;}
 session_write_close();
 stripeTable();
 http_response_code(stripeEvent(file_get_contents('php://input',false,null,0,1048577),$_SERVER['HTTP_STRIPE_SIGNATURE']??'',stripeWebhookSecret()));
 exit;
}
require dirname(__DIR__).'/app/catalog/navigation.php';
$path=rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
if($path==='/supplements'){$_GET=['p'=>'types'];}
elseif($path!==''&&$path!=='/index.php'){
 if(!isset($routes[$path])){http_response_code(404);exit('Seite nicht gefunden');}
 $_GET=$routes[$path]+$_GET;
}
$type=$_GET['type']??'';
if(!isset($families[$_GET['cat']??''][$type]))$type='';
if(isset($_GET['cat'])&&!isset($paths[$_GET['cat']]))unset($_GET['cat']);
$user=query('SELECT u.id,u.name,u.email,i.revision FROM users u JOIN identities i ON u.id=i.uid WHERE u.id=? AND i.verified=1',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC);
if($_SESSION['uid']&&(!$user||((int)$user['revision']!==($_SESSION['revision']??null)))){
 $_SESSION=[];session_destroy();go('login');
}
$pages=['verify'=>'E-Mail bestätigen','forgot'=>'Passwort vergessen','reset'=>'Neues Passwort','document'=>'Testbeleg','invoice'=>'Rechnung','admin'=>'Verwaltung','home'=>'Startseite','legal'=>'Rechtliche Informationen','types'=>'Supplement-Arten','shop'=>'Sortiment','product'=>'Produkt','login'=>'Anmelden','register'=>'Konto erstellen','account'=>'Mein Konto','cart'=>'Warenkorb','checkout'=>'Kasse','payment'=>'Zahlung prüfen','receipt'=>'Zahlungsbestätigung','result'=>'Zahlungsstatus','saved'=>'Merkzettel','help'=>'Versand & Service'];
$page=$_GET['p']??'home';
// Admin has its own password + authenticator gate; no customer preview code required.
if(!$localPreview && $page==='admin' && !hostedHttps()){http_response_code(403);exit('HTTPS erforderlich.');}
if(!$localPreview && !$hostedTest && $page!=='admin'){
 if(!in_array($page,['home','types','shop','product','help','cart','saved','legal'],true)){
  if($method==='GET'||$method==='HEAD')go('hosted-test');
  http_response_code(403);exit('Geschützter Testzugang erforderlich.');
 }
 // Public visitors can change only their own session cart or favorites.
 if($method==='POST'){
  $action=$_POST['action']??'';
  if(!is_string($action)||!in_array($action,['save','add','set'],true)
   ||!is_string($_POST['id']??null)||!is_string($_POST['token']??null)){
   http_response_code(403);exit('Geschützter Testzugang erforderlich.');
  }
 }
}
if(!isset($pages[$page]))go('home');
if(!$user&&in_array($page,['account','checkout','payment','receipt','result','document','invoice']))go('login',['next'=>$page]);
if($user&&in_array($page,['login','register','verify','forgot','reset']))go('account');
if($page==='result')stripeReturn((int)$user['id'],(string)($_GET['sid']??''));
$error=$_SERVER['REQUEST_METHOD']==='POST'?handle():'';
if($page==='payment' && (empty($_SESSION['payment']) || $_SESSION['payment']!==($_SESSION['checkout']??null)))go('checkout');
if(in_array($page,['receipt','document','invoice'],true)){
 $order=query('SELECT id,placed,summary FROM orders WHERE uid=? AND id=?',[$user['id'],filter_input(INPUT_GET,'order',FILTER_VALIDATE_INT)?:0])->fetch(PDO::FETCH_ASSOC);
 if(!$order)go('account');
 $s=json_decode($order['summary'],true);
 if($page==='invoice'){
  $inv=invoiceFor((int)$order['id']);
  if(!$inv)go('account');
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="rechnung-'.preg_replace('/[^A-Za-z0-9-]/','',$inv['number']).'.pdf"');
  echo invoicePdf($inv,(int)$order['id']);exit;
 }
 if(!in_array($s['payment']??'',['simulated','stripe-test'],true))go('account');
 if($page==='document'){
  require dirname(__DIR__).'/app/documents/receipt.php';
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="test-receipt-'.$order['id'].'.pdf"');
  echo receiptPdf($order,$s);exit;
 }
}
$cats=$config['categories'];$cat=$_GET['cat']??'';$term=trim((string)($_GET['q']??''));$id=$_GET['id']??'';
if($page==='shop'&&$cat)$pages['shop']=$families[$cat][$type][0]??$cats[$cat];
if($page==='product'){
 if(!isset($items[$id]))go('shop');
 $id=variants($id)&&$items[$id]['kind']==='variable'?variants($id)[0]:$id;
 $pages['product']=$items[$id]['name'];
}
require dirname(__DIR__).'/views/layout.php';
