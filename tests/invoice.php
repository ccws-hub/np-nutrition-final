<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
function must(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
$temp=tempnam(sys_get_temp_dir(),'np-inv-');
$db=new PDO('sqlite:'.$temp);$db->exec('PRAGMA busy_timeout=5000');
inventorySchema();invoiceSchema();mailSchema();
query('CREATE TABLE orders(id INTEGER PRIMARY KEY,uid INTEGER,placed TEXT,summary TEXT,nonce TEXT UNIQUE)');
query('CREATE TABLE users(id INTEGER PRIMARY KEY,email TEXT UNIQUE,name TEXT,hash TEXT)');
query("INSERT INTO users(id,email,name,hash) VALUES(1,'a@example.invalid','Test','x')");
query("INSERT INTO inventory(sku,price,quantity) VALUES('p',1190,500),('a',2380,500)");
function summary(array $lines,int $ship,bool $withAddress):array{
 $sub=array_sum(array_column($lines,'total'));
 $s=['lines'=>$lines,'subtotal'=>$sub,'shipping'=>$ship,'total'=>$sub+$ship,'tax'=>vatBreakdown($lines,$ship,'DE')];
 if($withAddress)$s['address']=['name'=>'Erika Mustermann','street'=>'Musterweg 1','zip'=>'50667','city'=>'Köln','country'=>'DE'];
 return $s;
}
$one=[['id'=>'p','name'=>'NP Nutrition – Whey Protein 1 kg','qty'=>2,'total'=>2380,'category'=>'protein'],['id'=>'a','name'=>'Tank Top','qty'=>1,'total'=>2380,'category'=>'apparel']];
$id1=saveOrder(1,'n1',summary($one,490,true),'simulated');
$id2=saveOrder(1,'n2',summary([$one[0]],0,false),'simulated');
must(saveOrder(1,'n1',summary($one,490,true),'simulated')===$id1,'idempotent');
$i1=invoiceFor($id1);$i2=invoiceFor($id2);
must($i1['number']===sprintf('TE-%d-000001',(int)date('Y')),'erste Nummer '.$i1['number']);
must($i2['number']===sprintf('TE-%d-000002',(int)date('Y')),'zweite Nummer lückenlos');
must(query('SELECT COUNT(*) FROM invoices')->fetchColumn()==2,'keine Doppelrechnung');
must($i1['test']===true,'Testserie');
must($i1['tax']['gross']===$i1['total'],'Steuer summiert auf Gesamtbetrag');
must($i1['buyer']['street']==='Musterweg 1'&&$i2['buyer']===null,'Adresse gespeichert');
$pdf=invoicePdf($i1,$id1);
must(str_starts_with($pdf,'%PDF-1.4')&&str_ends_with($pdf,"%%EOF\n"),'PDF-Rahmen');
must(substr_count($pdf,'/Type /Page ')===1,'eine Seite');
$many=[];for($k=1;$k<=45;$k++)$many[]=['id'=>'p','name'=>'Produkt '.$k,'qty'=>1,'total'=>1190,'category'=>'protein'];
$id3=saveOrder(1,'n3',summary($many,490,true),'simulated');
must(substr_count(invoicePdf(invoiceFor($id3),$id3),'/Type /Page ')===3,'drei Seiten bei 45 Positionen');
// Nummern der Test- und Echtserie laufen getrennt.
$live=summary([$one[0]],490,true);
atomicWrite(fn()=>reserveItems(1,'n4',$live));
$id4=saveOrder(1,'n4',$live,'stripe-live-fixture');
must(str_starts_with(invoiceFor($id4)['number'],'RE-'),'Echtserie getrennt');
must(invoiceFor($id4)['number']===sprintf('RE-%d-000001',(int)date('Y')),'Echtserie beginnt bei 1');
unlink($temp);
echo "Invoice OK\n";
