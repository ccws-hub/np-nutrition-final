<?php
declare(strict_types=1);
// Only Stripe test sessions. No secrets, card data or provider URLs in the browser storage.
function hostedStripeContext():bool {
 return defined('NP_HOSTED_PREVIEW')||defined('NP_HOSTED_WORKER');
}
function stripeKey():string {
 return hostedStripeContext()?(string)(serverStripe()['key']??''):(string)getenv('NP_STRIPE_KEY');
}
function stripeWebhookSecret():string {
 return hostedStripeContext()?(string)(serverStripe()['webhook']??''):(string)getenv('NP_STRIPE_WEBHOOK');
}
function stripeOrigin():string {
 return hostedStripeContext()?hostedOrigin():(string)getenv('NP_ORIGIN');
}
function paymentMode():string {
 if(hostedStripeContext()){
  if(!defined('NP_HOSTED_TEST')&&!defined('NP_HOSTED_WEBHOOK')&&!defined('NP_HOSTED_WORKER'))return 'disabled';
  $mode=serverStripe()['mode']??'simulation';
 }else $mode=getenv('NP_PAYMENT')?:'simulation';
 if($mode==='simulation')return $mode;
 return $mode==='stripe-test' && preg_match('/^sk_test_[a-zA-Z0-9]+$/D',stripeKey())
  && preg_match('/^whsec_[a-zA-Z0-9]+$/D',stripeWebhookSecret())
  && (hostedStripeContext()?hostedOrigin()!=='':preg_match('~^http://127[.]0[.]0[.]1:[0-9]{2,5}$~D',stripeOrigin()))?'stripe-test':'disabled';
}
function stripeTable():void {
 if(mysqlDatabase())return;
 query('CREATE TABLE IF NOT EXISTS attempts(nonce TEXT PRIMARY KEY, uid INTEGER NOT NULL, summary TEXT NOT NULL, sid TEXT UNIQUE)');
}
function stripeApi(string $path, array $params=[],string $key=''):array {
 if(paymentMode()!=='stripe-test')throw new RuntimeException();
 $headers=['Authorization: Bearer '.stripeKey(),'Content-Type: application/x-www-form-urlencoded'];
 if($key!=='')$headers[]='Idempotency-Key: np25-'.$key;
 $options=['method'=>$params?'POST':'GET','header'=>$headers,'timeout'=>12,'follow_location'=>0];
 if($params)$options['content']=http_build_query($params);
 $data=@file_get_contents('https://api.stripe.com/v1/checkout/sessions'.$path,false,stream_context_create(['http'=>$options]));
 if(!$data)throw new RuntimeException();
 return json_decode($data,true,32,JSON_THROW_ON_ERROR);
}
function stripeParams(array $summary,string $nonce):array {
 $lines=[];
 foreach($summary['lines'] as $l)$lines[]=['quantity'=>$l['qty'],'price_data'=>['currency'=>'eur','unit_amount'=>intdiv($l['total'],$l['qty']),'product_data'=>['name'=>$l['name']]]];
 if($summary['shipping'])$lines[]=['quantity'=>1,'price_data'=>['currency'=>'eur','unit_amount'=>$summary['shipping'],'product_data'=>['name'=>'Versand']]];
 return ['mode'=>'payment','payment_method_types'=>['card'],'locale'=>'de','client_reference_id'=>$nonce,'line_items'=>$lines,
 'success_url'=>stripeOrigin().'/?p=result&sid={CHECKOUT_SESSION_ID}',
 'cancel_url'=>stripeOrigin().'/?p=payment&cancel=1'];
}
function startStripe(int $uid,array $summary,string $nonce):never {
 stripeTable();
 $json=json_encode($summary,JSON_THROW_ON_ERROR);
 atomicWrite(function()use($nonce,$uid,$summary,$json){
  reserveItems($uid,$nonce,$summary);
  query('INSERT OR IGNORE INTO attempts(nonce,uid,summary) VALUES(?,?,?)',[$nonce,$uid,$json]);
 });
 $a=query('SELECT * FROM attempts WHERE nonce=? AND uid=?',[$nonce,$uid])->fetch();
 if(!$a||$a['summary']!==$json)throw new RuntimeException();
 $session=$a['sid']?stripeApi('/'.$a['sid']):stripeApi('',stripeParams($summary,$nonce),$nonce);
 if(!preg_match('/^cs_test_[a-zA-Z0-9]+$/D',$session['id']??'')||($session['livemode']??true)!==false||
 ($session['client_reference_id']??null)!==$nonce||($session['amount_total']??null)!==$summary['total']||($session['currency']??null)!=='eur')throw new RuntimeException();
 query('UPDATE attempts SET sid=? WHERE nonce=? AND sid IS NULL',[$session['id'],$nonce]);
 if($session['status']==='complete')go('result',['sid'=>$session['id']]);
 if($session['status']==='expired'){releaseExpired($session['id'],$nonce);unset($_SESSION['checkout'],$_SESSION['payment']);go('checkout');}
 if($session['status']!=='open'||!preg_match('~^https://checkout[.]stripe[.]com/[^[:space:]]+$~D',$session['url']??''))throw new RuntimeException();
 header('Location: '.$session['url'],true,303);exit;
}
function confirmStripe(array $session):bool {
 if(($session['object']??'')!=='checkout.session'||($session['mode']??'')!=='payment'||($session['livemode']??true)!==false||
 ($session['currency']??'')!=='eur'||($session['payment_status']??'')!=='paid'||($session['status']??'')!=='complete'||
 !preg_match('/^cs_test_[a-zA-Z0-9]+$/D',$session['id']??''))return false;
 $a=query('SELECT * FROM attempts WHERE sid=? AND nonce=?',[$session['id'],$session['client_reference_id']??''])->fetch();
 if(!$a)return false;
 $s=json_decode($a['summary'],true,32,JSON_THROW_ON_ERROR);
 if($s['total']!==($session['amount_total']??null)||$s['total']<=0)return false;
 try{saveOrder((int)$a['uid'],$a['nonce'],$s,'stripe-test');}
 catch(DomainException){return false;}
 return true;
}
function stripeEvent(string $raw,string $signature,string $secret):int {
 if($secret===''||strlen($raw)>1048576||!preg_match('/(?:^|,)t=(\d+)(?:,|$)/',$signature,$m)||abs(time()-(int)$m[1])>300)return 400;
 $expected=hash_hmac('sha256',$m[1].'.'.$raw,$secret);
 $valid=false;
 foreach(explode(',',$signature) as $v)if(hash_equals('v1='.$expected,trim($v)))$valid=true;
 if(!$valid)return 400;
 $event=json_decode($raw,true);
 if(($event['livemode']??true)!==false)return 400;
 if(($event['type']??'')==='checkout.session.expired'){
  $x=$event['data']['object']??[];
  if(($x['status']??'')!=='expired'||($x['livemode']??true)!==false)return 400;
  releaseExpired($x['id']??'',$x['client_reference_id']??'');
  return 204;
 }
 if(!in_array($event['type']??'',['checkout.session.completed','checkout.session.async_payment_succeeded'],true))return 204;
 $session=$event['data']['object']??null;
 if(!is_array($session))return 400;
 if(!query('SELECT 1 FROM attempts WHERE nonce=?',[$session['client_reference_id']??''])->fetchColumn())return 204;
 return confirmStripe($session)?204:409;
}
function stripeReturn(int $uid,string $sid):void {
 if(paymentMode()!=='stripe-test'||!preg_match('/^cs_test_[a-zA-Z0-9]+$/D',$sid))go('account');
 stripeTable();
 $nonce=query('SELECT nonce FROM attempts WHERE sid=? AND uid=?',[$sid,$uid])->fetchColumn();
 if(!$nonce)go('account');
 $find=fn()=>query('SELECT id FROM orders WHERE uid=? AND nonce=?',[$uid,$nonce])->fetchColumn();
 if(!$find()){
  try{confirmStripe(stripeApi('/'.$sid));}catch(Throwable){}
 }
 if($id=$find()){
  if(($_SESSION['checkout']??null)===$nonce){
   $_SESSION['cart']=[];unset($_SESSION['checkout'],$_SESSION['payment'],$_SESSION['quote']);
  }
  go('receipt',['order'=>$id]);
 }
}
