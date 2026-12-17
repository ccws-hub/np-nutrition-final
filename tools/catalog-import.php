<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
if(!isset($argv[1])||!is_file($argv[1]))exit("php tools/catalog-import.php FILE.csv [--apply]\n");
$f=fopen($argv[1],'rb');
if(fgetcsv($f,0,';','"','')!==['id','unit_gross_cents','stock_on_hand','stock_reserved'])throw new RuntimeException('Invalid header');
$items=json_decode(file_get_contents(dirname(__DIR__).'/data/catalog/products.json'),true,flags:JSON_THROW_ON_ERROR);
$plan=[];
while(($r=fgetcsv($f,0,';','"',''))!==false){
 if(count($r)!==4||isset($plan[$r[0]])||!isset($items[$r[0]])||$items[$r[0]]['kind']==='variable')throw new RuntimeException('Unknown or duplicate ID at row '.(count($plan)+2));
 foreach(array_slice($r,1) as $n)if(!preg_match('/^[0-9]{1,7}$/D',$n))throw new RuntimeException('Invalid numeric field');
 if((int)$r[1]<1||(int)$r[2]<(int)$r[3]||(int)$r[2]>999999)throw new RuntimeException('Check price and quantity');
 $plan[$r[0]]=[(int)$r[1],(int)$r[2]-(int)$r[3]];
}
fclose($f);
if(!$plan)throw new RuntimeException('Empty import');
echo count($plan)." matched IDs. Only listed items will change in local SQLite.\n";
if(($argv[2]??'')!=='--apply')exit("Dry run OK.\n");
$path=dirname(__DIR__).'/storage/preview.sqlite';
if(!is_file($path))throw new RuntimeException('Start the local shop first');
$db=new PDO('sqlite:'.$path);
atomicWrite(function()use($plan){
 if(query('SELECT COUNT(*) FROM inventory WHERE held>0')->fetchColumn())throw new RuntimeException('Open reservations');
 foreach($plan as $sku=>[$price,$units]){
  if(query('UPDATE inventory SET price=?,quantity=?,version=version+1 WHERE sku=?',[$price,$units,$sku])->rowCount()!==1)throw new RuntimeException('Missing inventory row');
 }
});
echo "Local import OK.\n";
