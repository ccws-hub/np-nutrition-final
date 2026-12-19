<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/payments/stripe.php';
$db=new PDO('sqlite::memory:');
$db->exec('CREATE TABLE orders(id INTEGER PRIMARY KEY,uid INTEGER,placed TEXT,summary TEXT,nonce TEXT UNIQUE)');
stripeTable();
inventorySchema();invoiceSchema();
query("INSERT INTO inventory(sku,price,quantity) VALUES('hazelnut',3490,2)");
function must($v){if(!$v)throw new RuntimeException('Failed at '.debug_backtrace()[0]['line']);}
putenv('NP_PAYMENT=stripe-test');
putenv('NP_ORIGIN=http://127.0.0.1:8123');
putenv('NP_STRIPE_KEY=invalid');
must(paymentMode()==='disabled');
$secret='whsec_'.bin2hex(random_bytes(22));
putenv('NP_STRIPE_WEBHOOK='.$secret);
putenv('NP_STRIPE_KEY=sk_test_'.bin2hex(random_bytes(22)));
must(paymentMode()==='stripe-test');
$nonce=bin2hex(random_bytes(16));
$s=['lines'=>[['id'=>'hazelnut','name'=>'Hazelnut','qty'=>2,'total'=>6980]],'shipping'=>490,'total'=>7470];
$params=stripeParams($s,$nonce);
must($params['line_items'][0]['price_data']['unit_amount']===3490);
must($params['line_items'][1]['price_data']['unit_amount']===490);
$sid='cs_test_'.bin2hex(random_bytes(14));
atomicWrite(fn()=>reserveItems(42,$nonce,$s));
query('INSERT INTO attempts VALUES(?,?,?,?)',[$nonce,42,json_encode($s),$sid]);
$session=['object'=>'checkout.session','id'=>$sid,'client_reference_id'=>$nonce,'mode'=>'payment','currency'=>'eur','livemode'=>false,'status'=>'complete','payment_status'=>'paid','amount_total'=>7470];
function sendEvent(array $patch=[],int $age=0,bool $invalid=false):int{
 global $session,$secret;
 $raw=json_encode(['type'=>'checkout.session.completed','livemode'=>false,'data'=>['object'=>$patch+$session]]);
 $t=time()-$age;
 $sig="t=$t,v1=".hash_hmac('sha256',$t.'.'.$raw,$invalid?'wrong':$secret);
 return stripeEvent($raw,$sig,$secret);
}
must(sendEvent([],0,true)===400);
must(sendEvent([],600)===400);
foreach(['amount_total'=>1,'currency'=>'usd','id'=>'cs_test_other','livemode'=>true,'status'=>'open','payment_status'=>'unpaid','mode'=>'setup'] as $k=>$v)must(sendEvent([$k=>$v])===409);
must(sendEvent(['client_reference_id'=>'unrelated'])===204);
must(query('SELECT count(*) FROM orders')->fetchColumn()===0);
must(sendEvent()===204 && sendEvent()===204 && confirmStripe($session));
must(query('SELECT count(*) FROM orders')->fetchColumn()===1);
must(query('SELECT uid FROM orders')->fetchColumn()===42);
must(query("SELECT quantity+held FROM inventory WHERE sku='hazelnut'")->fetchColumn()===0);
echo "Stripe test fixtures OK, one order after three confirmations\n";
require __DIR__.'/../app/payments/reconciliation.php';
foreach(['expired','open','paid','wrong','offline'] as $state){
 $key=bin2hex(random_bytes(16));
 $ref='cs_test_'.bin2hex(random_bytes(12));
 query("UPDATE inventory SET quantity=quantity+2 WHERE sku='hazelnut'");
 atomicWrite(fn()=>reserveItems(42,$key,$s));
 query('INSERT INTO attempts VALUES(?,?,?,?)',[$key,42,json_encode($s),$ref]);
 $data['/'.$ref]=['id'=>$ref,'client_reference_id'=>$key,'status'=>$state==='paid'?'complete':$state,
 'payment_status'=>$state==='paid'?'paid':'unpaid','amount_total'=>$state==='wrong'?2:7470]+$session;
 if($state==='offline')unset($data['/'.$ref]);
}
$read=fn($p)=>$data[$p]??throw new RuntimeException();
must(reconcilePayments($read)===['paid'=>1,'expired'=>1,'pending'=>1,'review'=>2]);
must(reconcilePayments($read)===['paid'=>0,'expired'=>0,'pending'=>1,'review'=>2]);
must(query('SELECT COUNT(*) FROM outbox')->fetchColumn()===2);
must(query('SELECT held FROM inventory')->fetchColumn()===6);
echo "Reconciliation OK\n";
