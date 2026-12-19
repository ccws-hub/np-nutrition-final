<?php
declare(strict_types=1);
function handle(){
 global $config,$user,$page,$db;
 if(!is_string($_POST['token']??null)||!hash_equals($_SESSION['token'],$_POST['token'])){http_response_code(403);exit('Seite bitte neu laden.');}
 if(!is_string($_POST['action']??null)||!is_string($_POST['id']??null))return 'Ungültige Anfrage.';
 $id=$_POST['id'];$action=$_POST['action'];
 if($page==='admin')return adminAction($action,$id);
 if($page==='product'&&$action==='review')return $user?reviewSubmit((int)$user['id'],(string)($_GET['id']??'')):'Bitte melde dich zuerst an.';
 if($action==='logout'){
  if(defined('NP_HOSTED_TEST')){
   $until=$_SESSION['hostedTestUntil'];$key=$_SESSION['hostedTestKey'];
   $_SESSION=['hostedTestUntil'=>$until,'hostedTestKey'=>$key,'cart'=>[],'saved'=>[],'token'=>bin2hex(random_bytes(24)),'uid'=>0];
   session_regenerate_id(true);
  }else{$_SESSION=[];session_destroy();}
  go('home');
 }
 if(in_array($page,['verify','login','register','forgot','reset'],true)&&($action===$page||($page==='verify'&&$action==='resend')))return accountAction($action);
 if($action==='save'&&isset($GLOBALS['items'][$id])){
  if(isset($_SESSION['saved'][$id]))unset($_SESSION['saved'][$id]);else $_SESSION['saved'][$id]=true;
  $dest=$page==='product'?productUrl($id):($page==='shop'?url('shop',$_GET):url($page));
  header('Location: '.$dest,true,303);exit;
 }
 if(in_array($action,['add','set'],true)&&(available($id)||($action==='set'&&isset($_SESSION['cart'][$id])))){
  $qty=filter_var($_POST['qty']??null,FILTER_VALIDATE_INT);
  if($qty===false||$qty<0||$qty>$config['max_qty'])return 'Menge ungültig.';
  if($action==='add')$qty+=($_SESSION['cart'][$id]??0);
  if($qty>$config['max_qty'])return 'Maximal '.$config['max_qty'].' pro Artikel.';
  if($qty>($GLOBALS['items'][$id]['stock']??0)&&$qty>=($_SESSION['cart'][$id]??0))return 'Diese Menge ist nicht mehr verfügbar.';
  if($qty)$_SESSION['cart'][$id]=$qty;else unset($_SESSION['cart'][$id]);
  unset($_SESSION["checkout"],$_SESSION["payment"],$_SESSION["quote"]);go('cart');
 }
 if($user&&$action==='country'&&$page==='checkout'){
  $country=strtoupper(is_string($_POST['country']??null)?$_POST['country']:'');
  if(!isset(shippingCountries()[$country]))return 'Bitte wähle ein Lieferland aus der Liste.';
  $_SESSION['country']=$country;unset($_SESSION['payment'],$_SESSION['quote']);go('checkout');
 }
 if($user && (($action==='order' && $page==='checkout') || (in_array($action,['simulate','stripe-test'],true) && $page==='payment'))){
  $summary=totals();$nonce=$_SESSION['checkout']??'';
  if(!$nonce||!hash_equals($nonce,(string)($_POST['nonce']??''))||!$summary['lines']||count($summary['lines'])!==count($_SESSION['cart'])||$_SESSION['quote']!==hash('sha256',json_encode($summary)))return 'Warenkorb geändert. Bitte nochmals prüfen.';
  if($action==='order'){
  foreach(['street','zip','city'] as $key)if(!is_string($_POST[$key]??null)||trim($_POST[$key])===''||strlen($_POST[$key])>120)return 'Bitte ergänze die Testadresse.';
  if(!postalValid($summary['country'],(string)$_POST['zip']))return 'Bitte prüfe die Postleitzahl für '.shippingCountryName($summary['country']).'.';
  $_SESSION['address']=['street'=>trim((string)$_POST['street']),'zip'=>trim((string)$_POST['zip']),'city'=>trim((string)$_POST['city']),'country'=>$summary['country']];
  $_SESSION['payment']=$nonce;
  go('payment');
  }
  if(($_SESSION['payment']??null)!==$nonce||!is_array($_SESSION['address']??null))go('checkout');
  $summary['address']=['name'=>(string)$user['name']]+$_SESSION['address'];
    if(paymentMode()==='stripe-test' && $action==='stripe-test'){
   try{startStripe((int)$user['id'],$summary,$nonce);}catch(DomainException $e){return $e->getMessage();}catch(Throwable){return 'Stripe ist gerade nicht erreichbar. Bitte prüfe dein Konto, bevor du es erneut versuchst.';}
  }
  if(paymentMode()!=='simulation'||$action!=='simulate')return 'Zahlungsart nicht verfügbar.';
  try{$orderId=saveOrder((int)$user['id'],$nonce,$summary,'simulated');}
  catch(DomainException $e){return $e->getMessage();}
  $_SESSION['cart']=[];unset($_SESSION['checkout'],$_SESSION['payment'],$_SESSION['quote'],$_SESSION['address']);go('receipt',['order'=>$orderId]);
 }
 return 'Aktion nicht verfügbar.';
}
