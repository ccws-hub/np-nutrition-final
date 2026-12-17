<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$root=dirname(__DIR__);
require $root.'/app/integrations/catalog.php';
$mode=$argv[1]??'';
try{
 if($mode==='--public'){
  $raw=@file_get_contents('https://npnutrition.aharimani.de/api/products',false,stream_context_create(['http'=>['timeout'=>20,'follow_location'=>0]]),0,8000000);
  if($raw===false && function_exists('proc_open')){
   $process=proc_open(['curl','-q','--fail','--silent','--max-time','20','--max-filesize','8000000','https://npnutrition.aharimani.de/api/products'],[1=>['pipe','w']],$pipes);
   if(!is_resource($process))throw new RuntimeException();
   $raw=stream_get_contents($pipes[1],8000000);
   fclose($pipes[1]);
   if(proc_close($process)!==0)throw new RuntimeException();
  }
  $snapshot=publicSnapshot(json_decode((string)$raw,true,32,JSON_THROW_ON_ERROR));
  $name='public';
 }elseif($mode==='--server'&&isset($argv[2])&&is_file($argv[2])){
  $snapshot=serverSnapshot(json_decode(file_get_contents($argv[2]),true,32,JSON_THROW_ON_ERROR));
  $name='server';
 }else exit("php tools/compare.php --public | --server FILE.json\n");
 $dir=$root.'/storage';
 if(!is_dir($dir))mkdir($dir,0700);
 storeSnapshot($dir.'/'.$name.'-snapshot.json',$snapshot);
 echo count($snapshot['products'])." Einträge im Vergleich. Preise und Lager bleiben unverändert.\n";
}catch(Throwable){fwrite(STDERR,"Kein neuer Vergleich. Quelle und Dateiformat prüfen.\n");exit(1);}
