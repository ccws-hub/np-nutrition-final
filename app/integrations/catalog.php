<?php
declare(strict_types=1);
function publicSnapshot(array $source):array{
 if(!is_bool($source['ordersEnabled']??null)||!is_array($source['products']??null)||!$source['products'])throw new RuntimeException('Unexpected catalog');
 $rows=[];
 foreach($source['products'] as $p){
  $id=$p['id']??null;
  if(!is_string($id)||$id===''||isset($rows[$id])||!is_int($p['priceCents']??null)||!is_int($p['stock']??null)||!is_bool($p['purchaseBlocked']??null)||!is_bool($p['stockIsTest']??null))throw new RuntimeException('Invalid catalog row');
  $rows[$id]=['price'=>$p['priceCents'],'stock'=>$p['stock'],'blocked'=>$p['purchaseBlocked'],'test'=>$p['stockIsTest']];
 }
 return ['timestamp'=>gmdate('c'),'ordersEnabled'=>$source['ordersEnabled'],'products'=>$rows];
}
function serverSnapshot(array $data):array{
 if(($data['schema']??null)!=='np-report-1'||!is_array($data['products']??null)||!is_string($data['timestamp']??null)||!strtotime($data['timestamp']))throw new RuntimeException('Invalid report');
 $out=['timestamp'=>gmdate('c',strtotime($data['timestamp'])),'products'=>[]];
 foreach(['accounts','shop','accountMail','orderMail','seller','invoiceDownload','stripeTest','stripe','webhook','adminMfa'] as $key){
  if(!is_bool($data['checks'][$key]??null))throw new RuntimeException('Invalid status');
  $out['checks'][$key]=$data['checks'][$key];
 }
 foreach(['orders','invoices'] as $key){
  if(!is_int($data['counts'][$key]??null)||$data['counts'][$key]<0)throw new RuntimeException('Invalid count');
  $out['counts'][$key]=$data['counts'][$key];
 }
 foreach($data['products'] as $p){
  $id=$p['id']??'';
  if(!is_string($id)||!preg_match('/^[a-zA-Z0-9._-]{1,160}$/D',$id)||isset($out['products'][$id]))throw new RuntimeException('Invalid product');
  foreach(['price','quantity','held','tax'] as $k)if(!is_int($p[$k]??null)||$p[$k]<0)throw new RuntimeException('Invalid quantity or price');
  if($p['held']>$p['quantity']||!$p['price']||$p['tax']>10000)throw new RuntimeException('Invalid stock');
  $out['products'][$id]=['price'=>$p['price'],'stock'=>$p['quantity']-$p['held'],'tax'=>$p['tax']];
 }
 return $out;
}
function storeSnapshot(string $path,array $data):void{
 umask(0077);
 $tmp=tempnam(dirname($path),'np-');
 try{
  $bytes=json_encode($data,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT);
  if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!rename($tmp,$path))throw new RuntimeException('Snapshot not saved');
 }finally{if(is_file($tmp))unlink($tmp);}
}
