<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
function ensure(bool $ok):void{if(!$ok)throw new RuntimeException('Inventory check failed at '.debug_backtrace()[0]['line']);}
function connection(string $path):PDO{
 $pdo=new PDO('sqlite:'.$path);
 $pdo->exec('PRAGMA busy_timeout=5000');
 return $pdo;
}
$temp=tempnam(sys_get_temp_dir(),'np-test-');
$db=connection($temp);
inventorySchema();
invoiceSchema();
query('CREATE TABLE orders(id INTEGER PRIMARY KEY,uid INTEGER,placed TEXT,summary TEXT,nonce TEXT UNIQUE)');
query("INSERT INTO inventory(sku,price,quantity) VALUES('a',100,1),('b',200,0)");
$one=['lines'=>[['id'=>'a','qty'=>1,'total'=>100]],'total'=>100];
$both=$one;
$both['lines'][]=['id'=>'b','qty'=>1,'total'=>200];
try{saveOrder(1,'bad',$both,'simulated');ensure(false);}catch(DomainException){}
ensure(query("SELECT quantity-held FROM inventory WHERE sku='a'")->fetchColumn()===1);
atomicWrite(fn()=>reserveItems(1,'held',$one));
ensure(!changeInventory('a',100,0,1));
ensure(!changeInventory('a',100,3,0));
query('CREATE TABLE attempts(nonce TEXT PRIMARY KEY,sid TEXT)');
query("INSERT INTO attempts VALUES('held','cs_test_example')");
releaseExpired('wrong','held');
ensure(query("SELECT held FROM inventory WHERE sku='a'")->fetchColumn()===1);
releaseExpired('cs_test_example','held');
releaseExpired('cs_test_example','held');
ensure(query("SELECT held FROM inventory WHERE sku='a'")->fetchColumn()===0);
$db=null;
function checkout(int $i):int{
 global $db,$temp,$one;
 $db=connection($temp);
 try{saveOrder($i,'purchase'.$i,$one,'simulated');return 0;}
 catch(DomainException){return 1;}
}
if(function_exists('pcntl_fork')){
 $children=[];
 $start=microtime(true)+0.15;
 foreach([1,2] as $i){
  $pid=pcntl_fork();
  if($pid===0){usleep(max(0,(int)(($start-microtime(true))*1000000)));exit(checkout($i));}
  ensure($pid>0);$children[]=$pid;
 }
 $results=[];
 foreach($children as $pid){pcntl_waitpid($pid,$status);ensure(pcntl_wifexited($status));$results[]=pcntl_wexitstatus($status);}
 echo "Parallel processes tested. ";
}else{$results=[checkout(1),checkout(2)];echo "Sequential test only. ";}
sort($results);ensure($results===[0,1]);
$db=connection($temp);
ensure(query('SELECT COUNT(*) FROM orders')->fetchColumn()===1);
ensure(query("SELECT quantity FROM inventory WHERE sku='a'")->fetchColumn()===0);
$db=null;
unlink($temp);
echo "Inventory OK\n";
