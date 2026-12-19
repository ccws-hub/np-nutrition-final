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
  foreach(['users','orders','outbox','inventory','reservations','fulfillment','invoices','audit_log','shipments','attempts'] as $table)$counts[$table]=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
  echo 'MariaDB Verbindung: OK | Artikel: '.$counts['inventory'].' | Bestehende Bestellungen: '.$counts['orders'].PHP_EOL;
  foreach(['np_write_lock','users','identities','codes','limits','orders','outbox','inventory','reservations','fulfillment','invoices','audit_log','shipments','attempts'] as $table){
   $step='Temporäre Tabelle '.$table;
   $db->exec('CREATE TEMPORARY TABLE `'.$table.'` LIKE `'.$table.'`');
  }
  $step='Write-Lock';
  query('INSERT INTO np_write_lock VALUES(1)');
  $step='Konto anlegen und Unique-Constraint';
  query('INSERT OR IGNORE INTO users(email,name,hash) VALUES(?,?,?)',['qa@example.invalid','QA',password_hash('test-password-123',PASSWORD_DEFAULT)]);
  $uid=(int)$db->lastInsertId();must($uid>0,'User ID');
  must(query('INSERT OR IGNORE INTO users(email,name,hash) VALUES(?,?,?)',['qa@example.invalid','QA','unused'])->rowCount()===0,'Unique account');
  $step='Identity-Tabelle';
  query('INSERT OR IGNORE INTO identities(uid) VALUES(?)',[$uid]);
  $step='Verifizierungscode und Outbox';
  atomicWrite(fn()=>issueCode($uid,'verify'));
  $body=query('SELECT body FROM outbox WHERE uid=?',[$uid])->fetchColumn();
  must(preg_match('/[0-9]{8}/',$body,$m)===1,'Code generated');
  $step='Code akzeptieren und Replay ablehnen';
  must(atomicWrite(fn()=>acceptCode($uid,'verify',$m[0])),'Code accepted');
  must(!atomicWrite(fn()=>acceptCode($uid,'verify',$m[0])),'Code replay refused');
  $step='Rate Limit';
  must(allowedRequest('fixture',1)&&!allowedRequest('fixture',1),'Rate limit');
  echo "Konto, Verifizierung und Rate Limit: OK\n";
  $step='Testartikel anlegen';
  query('INSERT INTO inventory(sku,price,quantity) VALUES(?,?,?)',['fixture',1000,3]);
  $summary=['lines'=>[['id'=>'fixture','name'=>'Fixture','qty'=>2,'total'=>2000]],'subtotal'=>2000,'shipping'=>490,'total'=>2490];
  $nonce=bin2hex(random_bytes(16));
  $step='Bestellung speichern und Idempotenz';
  $id=saveOrder($uid,$nonce,$summary,'simulated');
  must($id>0&&saveOrder($uid,$nonce,$summary,'simulated')===$id,'Idempotent order');
  $step='Bestand abbuchen und Reservierung schließen';
  must((int)query('SELECT quantity FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===1,'Stock deducted');
  must((int)query('SELECT held FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===0,'Reservation closed');
  $step='Bestellmail und Fulfillment-Outbox';
  must((int)query('SELECT COUNT(*) FROM outbox WHERE kind=?',['order'])->fetchColumn()===1,'Order email');
  must((int)query('SELECT COUNT(*) FROM fulfillment')->fetchColumn()===1,'Fulfillment');
  echo "Bestellung, Lager und Mail-Outbox: OK\n";
  $step='Temporäre Review-Tabelle';
  $db->exec(str_replace('CREATE TABLE IF NOT EXISTS reviews','CREATE TEMPORARY TABLE reviews',reviewSchemaSql(true)));
  $items=['fixture'=>['parent'=>null,'kind'=>'simple']];
  $step='Kaufbezug der Bewertung';
  must(reviewPurchase($uid,'fixture')===$id,'Review purchase relation');
  must(reviewPurchase($uid+1,'fixture')===0,'Review ownership');
  $step='Bewertung speichern und moderieren';
  query("INSERT INTO reviews(product_id,uid,order_id,rating,body,status,test_only,created) VALUES(?,?,?,?,?,'pending',1,?)",['fixture',$uid,$id,5,'Fixture only',time()]);
  $rid=(string)$db->lastInsertId();
  must(reviewModerate($rid,'approved'),'Review moderation');
  $step='Testbewertung öffentlich verbergen';
  must((int)query("SELECT COUNT(*) FROM reviews WHERE ".reviewVisibility())->fetchColumn()===0,'Sandbox reviews hidden publicly');
  must(reviewModerate($rid,'hidden'),'Review hide');
  echo "Kaufbezug, Bewertungsfreigabe und Trennung der Testbewertungen: OK\n";
  $step='Stripe-Testreservierung und Versuch';
  $nonce=bin2hex(random_bytes(16));$sid='cs_test_'.bin2hex(random_bytes(12));
  $s=['lines'=>[['id'=>'fixture','name'=>'Fixture','qty'=>1,'total'=>1000]],'subtotal'=>1000,'shipping'=>490,'total'=>1490];
  atomicWrite(function()use($uid,$nonce,$sid,$s){reserveItems($uid,$nonce,$s);query('INSERT INTO attempts(nonce,uid,summary,sid) VALUES(?,?,?,?)',[$nonce,$uid,json_encode($s,JSON_THROW_ON_ERROR),$sid]);});
  $step='Stripe Webhook-Signaturprüfung';
  $session=['object'=>'checkout.session','id'=>$sid,'client_reference_id'=>$nonce,'mode'=>'payment','currency'=>'eur','livemode'=>false,'status'=>'complete','payment_status'=>'paid','amount_total'=>1490];
  $event=json_encode(['type'=>'checkout.session.completed','livemode'=>false,'data'=>['object'=>$session]],JSON_THROW_ON_ERROR);
  $secret='fixture-secret';$t=time();$sig='t='.$t.',v1='.hash_hmac('sha256',$t.'.'.$event,$secret);
  must(stripeEvent($event,'invalid',$secret)===400,'Bad webhook rejected');
  $step='Stripe Webhook, Idempotenz und Zahlungsabschluss';
  must(stripeEvent($event,$sig,$secret)===204&&stripeEvent($event,$sig,$secret)===204,'Webhook idempotence');
  must((int)query('SELECT COUNT(*) FROM orders')->fetchColumn()===2,'Exactly two orders');
  must((int)query('SELECT quantity FROM inventory WHERE sku=?',['fixture'])->fetchColumn()===0,'Stripe stock deducted');
  echo "Signierter Test-Webhook (Fixture): OK\n";
  echo "MariaDB Logiktest: OK | Nur temporaere Testtabellen, keine externen Zahlungen oder E-Mails.\n";
  return true;
 }catch(Throwable $e){
  $sqlstate='';$native=0;
  if($e instanceof PDOException){
   $sqlstate=(string)($e->errorInfo[0]??$e->getCode());
   $native=(int)($e->errorInfo[1]??0);
  }
  $detail=$sqlstate!==''?' | SQLSTATE '.$sqlstate:'';
  if($native)$detail.=' | DB-Code '.$native;
  if(!$detail)$detail=' | Fehlerklasse '.get_class($e);
  fwrite(STDERR,"MariaDB Logiktest: FEHLER bei ".$step.$detail." | Keine Umschaltung.\n");
  return false;
 }finally{
  // Dropping the connection removes all session-private temporary tables.
  $db=$previousDb;$items=$previousItems;
 }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__)exit(verifyMariaDatabase()?0:1);
