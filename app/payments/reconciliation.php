<?php
declare(strict_types=1);
// Only retrieve existing Stripe test sessions. Never initiate a new payment from a background task.
function reconcilePayments(callable $read):array{
 if(paymentMode()!=='stripe-test')throw new RuntimeException('Stripe test settings missing');
 stripeTable();
 $counts=['paid'=>0,'expired'=>0,'pending'=>0,'review'=>0];
 $all=query("SELECT a.* FROM attempts a JOIN reservations r ON a.nonce=r.nonce AND a.uid=r.uid WHERE r.state='held'")->fetchAll(PDO::FETCH_ASSOC);
 foreach($all as $a){
  try{
   if(!preg_match('/^cs_test_[a-zA-Z0-9]+$/D',$a['sid']??''))throw new RuntimeException();
   $s=$read('/'.$a['sid']);
   $cart=json_decode($a['summary'],true,32,JSON_THROW_ON_ERROR);
   if(($s['id']??null)!==$a['sid']||($s['client_reference_id']??null)!==$a['nonce']||
      ($s['object']??null)!=='checkout.session'||($s['mode']??null)!=='payment'||
      ($s['livemode']??null)!==false||($s['currency']??null)!=='eur'||($s['amount_total']??null)!==$cart['total'])throw new RuntimeException();
   if(($s['status']??'')==='expired'&&($s['payment_status']??'')==='unpaid'){
    releaseExpired($a['sid'],$a['nonce']);$counts['expired']++;
   }elseif(($s['status']??'')==='open'&&($s['payment_status']??'')==='unpaid'){
    $counts['pending']++;
   }elseif(confirmStripe($s)){
    $counts['paid']++;
   }else $counts['review']++;
  }catch(Throwable){$counts['review']++;}
 }
 return $counts;
}
