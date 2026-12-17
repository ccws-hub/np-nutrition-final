<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/integrations/catalog.php';
$report=['schema'=>'np-report-1','timestamp'=>gmdate('c'),'products'=>[['id'=>'example','price'=>3490,'quantity'=>9,'held'=>4,'tax'=>0]],'checks'=>array_fill_keys(['accounts','shop','accountMail','orderMail','seller','invoiceDownload','stripeTest','stripe','webhook','adminMfa'],false),'counts'=>['orders'=>1,'invoices'=>0],'extra'=>'omitted'];
$r=serverSnapshot($report);
if($r['products']['example']['stock']!==5||isset($r['extra']))throw new RuntimeException();
$report['products'][]=$report['products'][0];
try{serverSnapshot($report);throw new LogicException('Duplicate accepted');}catch(RuntimeException){}
array_pop($report['products']);
$report['products'][0]['held']=10;
try{serverSnapshot($report);throw new LogicException('Negative stock');}catch(RuntimeException){}
echo "Report validation OK\n";
