<?php
declare(strict_types=1);

function atomicWrite(callable $work){
 global $db;
 if(mysqlDatabase()){
  $db->beginTransaction();
  try{
   if((int)query('SELECT id FROM np_write_lock WHERE id=1 FOR UPDATE')->fetchColumn()!==1)throw new RuntimeException('Write lock missing');
   $result=$work();$db->commit();return $result;
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 $db->exec('BEGIN IMMEDIATE');
 try{
  $result=$work();
  $db->exec('COMMIT');
  return $result;
 }catch(Throwable $e){
  $db->exec('ROLLBACK');
  throw $e;
 }
}

function inventorySchema():void {
 if(mysqlDatabase())return;
 mailSchema();
 global $db;
 $db->exec("CREATE TABLE IF NOT EXISTS inventory(
  sku TEXT PRIMARY KEY, price INTEGER NOT NULL CHECK(price>=0),
  quantity INTEGER NOT NULL CHECK(quantity>=0),
  held INTEGER NOT NULL DEFAULT 0 CHECK(held>=0 AND held<=quantity),
  version INTEGER NOT NULL DEFAULT 0);
 CREATE TABLE IF NOT EXISTS reservations(
  nonce TEXT PRIMARY KEY, uid INTEGER NOT NULL, summary TEXT NOT NULL,
  state TEXT NOT NULL CHECK(state IN ('held','sold','released')));
 CREATE TABLE IF NOT EXISTS fulfillment(
  order_id INTEGER PRIMARY KEY, stage TEXT NOT NULL CHECK(stage IN ('new','packed','sent')));");
}

function inventoryLoad(array &$items):void {
 inventorySchema();
 $rows=query('SELECT * FROM inventory')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
 $missing=array_diff_key(array_filter($items,fn($p)=>$p['kind']!=='variable'),$rows);
 if($missing){
  atomicWrite(function()use($missing){
   foreach($missing as $id=>$p)query('INSERT OR IGNORE INTO inventory(sku,price,quantity) VALUES(?,?,?)',[$id,(int)$p['price'],$p['price']>0?25:0]);
  });
  $rows=query('SELECT * FROM inventory')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
 }
 foreach($rows as $id=>$r)if(isset($items[$id])){
  $items[$id]['price']=(int)$r['price'];
  $items[$id]['stock']=(int)$r['quantity']-(int)$r['held'];
  $items[$id]['held']=(int)$r['held'];
  $items[$id]['version']=(int)$r['version'];
 }
}

function changeInventory(string $sku,int $price,int $quantity,int $version):bool {
 if($price<0||$price>9999999||$quantity<0||$quantity>999999)return false;
 return query('UPDATE inventory SET price=?,quantity=?,version=version+1 WHERE sku=? AND version=? AND held<=?',[$price,$quantity,$sku,$version,$quantity])->rowCount()===1;
}

function reserveItems(int $uid,string $nonce,array $s):void {
 $json=json_encode($s,JSON_THROW_ON_ERROR);
 $old=query('SELECT * FROM reservations WHERE nonce=?',[$nonce])->fetch();
 if($old){
  if((int)$old['uid']===$uid && $old['summary']===$json && $old['state']==='held')return;
  throw new DomainException('Bitte starte die Bestellung erneut.');
 }
 if(empty($s['lines']))throw new DomainException('Dein Warenkorb ist leer.');
 foreach($s['lines'] as $l){
  $n=$l['qty'];
  if(!is_int($n)||$n<1||query('UPDATE inventory SET held=held+?,version=version+1 WHERE sku=? AND quantity-held>=CAST(? AS INTEGER) AND price>0 AND price*?=CAST(? AS INTEGER)',[$n,$l['id'],$n,$n,$l['total']])->rowCount()!==1)
   throw new DomainException('Preis oder Bestand hat sich geändert. Bitte prüfe deinen Warenkorb.');
 }
 query("INSERT INTO reservations VALUES(?,?,?,'held')",[$nonce,$uid,$json]);
}

function closeReservation(string $nonce,bool $sold):void {
 $r=query("SELECT * FROM reservations WHERE nonce=? AND state='held'",[$nonce])->fetch();
 if(!$r)throw new DomainException('Reservierung nicht verfügbar.');
 foreach(json_decode($r['summary'],true,32,JSON_THROW_ON_ERROR)['lines'] as $l){
  query('UPDATE inventory SET held=held-?,quantity=quantity-?,version=version+1 WHERE sku=?',[$l['qty'],$sold?$l['qty']:0,$l['id']]);
 }
 query('UPDATE reservations SET state=? WHERE nonce=?',[$sold?'sold':'released',$nonce]);
}

function saveOrder(int $uid,string $nonce,array $s,string $mode):int {
 return atomicWrite(function()use($uid,$nonce,$s,$mode){
  global $db;
  $existing=query('SELECT id FROM orders WHERE uid=? AND nonce=?',[$uid,$nonce])->fetchColumn();
  if($existing)return (int)$existing;
  if($mode==='simulated')reserveItems($uid,$nonce,$s);
  elseif(!query("SELECT 1 FROM reservations WHERE uid=? AND nonce=? AND state='held' AND summary=?",[$uid,$nonce,json_encode($s,JSON_THROW_ON_ERROR)])->fetchColumn())throw new DomainException('Keine passende Reservierung.');
  closeReservation($nonce,true);
  $s['payment']=$mode;
  query('INSERT INTO orders(uid,placed,summary,nonce) VALUES(?,?,?,?)',[$uid,date('d.m.Y'),json_encode($s,JSON_THROW_ON_ERROR),$nonce]);
  $id=(int)$db->lastInsertId();
  query("INSERT INTO fulfillment VALUES(?,'new')",[$id]);
  invoiceIssue($id,$s);
  orderMail($uid,$id,$s);
  return $id;
 });
}

function releaseExpired(string $sid,string $nonce):void{
 atomicWrite(function()use($sid,$nonce){
  if(query("SELECT 1 FROM attempts a JOIN reservations r ON a.nonce=r.nonce WHERE a.sid=? AND a.nonce=? AND r.state='held'",[$sid,$nonce])->fetchColumn())
   closeReservation($nonce,false);
 });
}
