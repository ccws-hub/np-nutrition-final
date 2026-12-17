<?php
declare(strict_types=1);
function reviewSchemaSql(bool $mysql):string {
 return $mysql?"CREATE TABLE IF NOT EXISTS reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id VARCHAR(191) NOT NULL,
 uid BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL, rating TINYINT NOT NULL CHECK(rating BETWEEN 1 AND 5),
 body TEXT NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','approved','hidden')),
 test_only TINYINT NOT NULL DEFAULT 1, created BIGINT NOT NULL, UNIQUE KEY review_user_product(uid,product_id),
 INDEX review_public(product_id,status,test_only)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin":
 "CREATE TABLE IF NOT EXISTS reviews (
 id INTEGER PRIMARY KEY, product_id TEXT NOT NULL, uid INTEGER NOT NULL, order_id INTEGER NOT NULL,
 rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5), body TEXT NOT NULL,
 status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','approved','hidden')),
 test_only INTEGER NOT NULL DEFAULT 1, created INTEGER NOT NULL, UNIQUE(uid,product_id))";
}
function reviewsReady():bool {
 static $ready=null;
 if($ready!==null)return $ready;
 try{query('SELECT id,product_id,uid,order_id,rating,body,status,test_only,created FROM reviews WHERE 1=0');return $ready=true;}
 catch(Throwable){return $ready=false;}
}
function reviewsTestVisible():bool {
 return defined('NP_HOSTED_TEST')||(!defined('NP_HOSTED_PREVIEW')&&PHP_SAPI==='cli-server');
}
function reviewVisibility():string {return reviewsTestVisible()?"status='approved'":"status='approved' AND test_only=0";}
function reviewStats(string $key):array {
 static $stats=null;
 if($stats===null){
  $stats=[];
  if(reviewsReady())foreach(query('SELECT product_id,COUNT(*) n,AVG(rating) average,SUM(test_only) tests FROM reviews WHERE '.reviewVisibility().' GROUP BY product_id')->fetchAll(PDO::FETCH_ASSOC) as $row)$stats[$row['product_id']]=['n'=>(int)$row['n'],'average'=>(float)$row['average'],'tests'=>(int)$row['tests']];
 }
 return $stats[$key]??['n'=>0,'average'=>0.0,'tests'=>0];
}
function reviewRows(string $key):array {
 if(!reviewsReady())return [];
 return query('SELECT rating,body,created,test_only FROM reviews WHERE product_id=? AND '.reviewVisibility().' ORDER BY id DESC LIMIT 50',[$key])->fetchAll(PDO::FETCH_ASSOC);
}
function reviewPurchase(int $uid,string $group):int {
 global $items;
 foreach(query('SELECT id,summary FROM orders WHERE uid=? ORDER BY id DESC',[$uid])->fetchAll(PDO::FETCH_ASSOC) as $order){
  $summary=json_decode($order['summary'],true);
  if(!is_array($summary)||!in_array($summary['payment']??'', ['simulated','stripe-test'],true))continue;
  foreach($summary['lines']??[] as $line){
   $sku=$line['id']??'';
   if(is_string($sku)&&isset($items[$sku])&&groupOf($sku)===$group)return (int)$order['id'];
  }
 }
 return 0;
}
function reviewSubmit(int $uid,string $sku):string {
 global $items;
 if(!reviewsReady()||!isset($items[$sku]))return 'Bewertungen sind noch nicht eingerichtet.';
 if(!reviewsTestVisible())return 'Bewertungen sind derzeit nur im geschützten Testbetrieb möglich.';
 $rating=filter_var($_POST['rating']??null,FILTER_VALIDATE_INT);
 $body=$_POST['body']??null;
 if(!is_string($body)||!preg_match('//u',$body)||$rating===false||$rating<1||$rating>5)return 'Bitte eine Bewertung von 1 bis 5 Sternen auswählen.';
 $body=trim($body);
 if(strlen($body)<10||strlen($body)>2000)return 'Bitte einen Text mit 10 bis 2000 Byte eingeben.';
 $group=groupOf($sku);
 $result=atomicWrite(function()use($uid,$group,$rating,$body){
  $order=reviewPurchase($uid,$group);
  if(!$order)return 'Nur Kunden mit bestätigter Testbestellung dieses Produkts können eine Testbewertung abgeben.';
  if(query('SELECT 1 FROM reviews WHERE uid=? AND product_id=?',[$uid,$group])->fetchColumn())return 'Du hast dieses Produkt bereits bewertet.';
  query('INSERT INTO reviews(product_id,uid,order_id,rating,body,status,test_only,created) VALUES(?,?,?,?,?,\'pending\',1,?)',[$group,$uid,$order,$rating,$body,time()]);
  return '';
 });
 if($result!=='')return $result;
 $_SESSION['reviewNotice']='Danke! Deine Testbewertung wird vor der Anzeige geprüft.';
 header('Location: '.productUrl($sku).'#reviews',true,303);exit;
}
function reviewModerate(string $id,string $status):bool {
 if(!reviewsReady()||!preg_match('/^[1-9][0-9]{0,17}$/D',$id)||!in_array($status,['approved','hidden'],true))return false;
 return query('UPDATE reviews SET status=? WHERE id=? AND status<>?',[$status,$id,$status])->rowCount()===1;
}
