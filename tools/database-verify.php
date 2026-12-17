<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
ini_set('display_errors','0');
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/payments/stripe.php';
function must(bool $condition,string $step):void{if(!$condition)throw new RuntimeException($step);}
function verifyMariaDatabase():bool {
 global $db,$items;
 $previousDb=$db??null;$previousItems=$items??null;
 $step='MariaDB Verbindung';
try{
 $db=openShopDatabase('mysql');
 $counts=[];
 foreach(['users','orders','outbox','inventory','reservations','fulfillment','attempts'] as $table)$counts[$table]=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
 echo 'MariaDB Verbindung: OK | Artikel: '.$counts['inventory'].' | Bestehende Bestellungen: '.$counts['orders'].PHP_EOL;
 $step='Temporäre Testtabellen';
 // Session-private tables shadow real tables by name. No persistent data writes.
 foreach(['np_write_lock','users','identities','codes','limits','orders','outbox','inventory','reservations','fulfillment','attempts'] as $table)$db->exec('CREATE TEMPORARY TABLE `'.$table.'` LIKE `'.$table.'`');
 query('INSERT INTO np_write_lock VALUES(1)');
 $step='Konto, Code und Rate Limit';
 query('INSERT OR IGNORE INTO users(email,name,hash) VALUES(?,?,?)',['qa@example.invalid','QA',password_hash('test-password-123',PASSWORD_DEFAULT)]);
 $uid=(int)$db->lastInsertId();must($uid>0,'User ID');
 must(query('INSERT OR IGNORE INTO users(email,name,hash) VALUES(?,?,?)',['qa@example.invalid','QA','unused'])->rowCount()===0,'Unique account');
 query('INSERT OR IGNORE INTO identities(uid) VALUES(?)',[$uid]);
 atomicWrite(fn()=>issueCode($uid,'verify'));
 $body=query('SELECT body FROM outbox WHERE uid=?',[$uid])->fetchColumn();
 must(preg_match('/[0-9]{8}/',$body,$m)===1,'Code generated');
 must(atomicWrite(fn()=>acceptCode($uid,'verify',$m[0])),'Code accepted');
 must(!atomicWrite(fn()=>acceptCode($uid,'verify',$m[0])),'Code replay refused');
 must(allowedRequest('fixture',1)&&!allowedRequest('fixture',1),'Rate limit');
 echo "Konto, Verifizierung und Rate Limit: OK\n";
 $step='Bestellung und Lager';
 query('INSERT INTO inventory(sku,price,quantity) VALUES(?,?,?)',['fixture',1000,3]);
 $summary=['lines'=>[['id'=>'fixture','name'=>'Fixture','qty'=>2,'total'=>2000]],'subtotal'=>2000,'shipping'=>490,'total'=>2490];
 $nonce=bin2hex(random_bytes(16));$id=saveOrder($uid,$nonce,$summary,'simulated');
 must($id>0&&saveOrder($uid,$nonce,$summary,'simulated')===$id,'Idempotent order');
 must((int)query('SELECT quantity FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===1,'Stock deducted');
 must((int)query('SELECT held FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===0,'Reservation closed');
 must((int)query('SELECT COUNT(*) FROM outbox WHERE kind=?',['order'])->fetchColumn()===1,'Order email');
 must((int)query('SELECT COUNT(*) FROM fulfillment')->fetchColumn()===1,'Fulfillment');
 echo "Bestellung, Lager und Mail-Outbox: OK\n";
 $step='Bewertungslogik';
 $db->exec(str_replace('CREATE TABLE IF NOT EXISTS reviews','CREATE TEMPORARY TABLE reviews',reviewSchemaSql(true)));
 $items=['fixture'=>['parent'=>null,'kind'=>'simple']];
 must(reviewPurchase($uid,'fixture')===$id,'Review purchase relation');
 must(reviewPurchase($uid+1,'fixture')===0,'Review ownership');
 query("INSERT INTO reviews(product_id,uid,order_id,rating,body,status,test_only,created) VALUES(?,?,?,?,?,'pending',1,?)",['fixture',$uid,$id,5,'Fixture only',time()]);
 $rid=(string)$db->lastInsertId();
 must(reviewModerate($rid,'approved'),'Review moderation');
 must((int)query("SELECT COUNT(*) FROM reviews WHERE ".reviewVisibility())->fetchColumn()===0,'Sandbox reviews hidden publicly');
 must(reviewModerate($rid,'hidden'),'Review hide');
 echo "Kaufbezug, Bewertungsfreigabe und Trennung der Testbewertungen: OK\n";

 $step='Stripe Sandbox Webhook Logik';
 $nonce=bin2hex(random_bytes(16));$sid='cs_test_'.bin2hex(random_bytes(12));
 $s=['lines'=>[['id'=>'fixture','name'=>'Fixture','qty'=>1,'total'=>1000]],'subtotal'=>1000,'shipping'=>490,'total'=>1490];
 atomicWrite(function()use($uid,$nonce,$sid,$s){reserveItems($uid,$nonce,$s);query('INSERT INTO attempts(nonce,uid,summary,sid) VALUES(?,?,?,?)',[$nonce,$uid,json_encode($s,JSON_THROW_ON_ERROR),$sid]);});
 $session=['object'=>'checkout.session','id'=>$sid,'client_reference_id'=>$nonce,'mode'=>'payment','currency'=>'eur','livemode'=>false,'status'=>'complete','payment_status'=>'paid','amount_total'=>1490];
 $event=json_encode(['type'=>'checkout.session.completed','livemode'=>false,'data'=>['object'=>$session]],JSON_THROW_ON_ERROR);
 $secret='fixture-secret';$t=time();$sig='t='.$t.',v1='.hash_hmac('sha256',$t.'.'.$event,$secret);
 must(stripeEvent($event,'invalid',$secret)===400,'Bad webhook rejected');
 must(stripeEvent($event,$sig,$secret)===204&&stripeEvent($event,$sig,$secret)===204,'Webhook idempotence');
 must((int)query('SELECT COUNT(*) FROM orders')->fetchColumn()===2,'Exactly two orders');
 must((int)query('SELECT quantity FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===0,'Stripe stock deducted');
 echo "Signierter Test-Webhook (Fixture): OK\n";
 echo "MariaDB Logiktest: OK | Nur temporäre Tabellen, keine externen Zahlungen oder E-Mails.\n";
 return true;
}catch(Throwable $e){
 $code=$e instanceof PDOException?(string)$e->getCode():'';
 $detail=preg_match('/^[0-9A-Z]{5}$/D',$code)?' | SQLSTATE '.$code:'';
 fwrite(STDERR,"MariaDB Logiktest: FEHLER bei ".$step.$detail." | PHP/DB-Rechte und Schema prüfen. Keine Umschaltung.\n");
 return false;
}finally{
 // Dropping the connection removes all session-private temporary tables.
 $db=$previousDb;$items=$previousItems;
}
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__)exit(verifyMariaDatabase()?0:1);

