<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$root=dirname(__DIR__);
function stopCheck(string $problem):never{
 fwrite(STDERR,$problem.PHP_EOL);
 exit(1);
}
if(PHP_VERSION_ID<80400||!extension_loaded('pdo_sqlite')||!extension_loaded('openssl'))
 stopCheck('Bitte PHP 8.4 oder neuer mit PDO SQLite und OpenSSL verwenden.');
function checkPath(string $file):void{
 global $root;
 $current=$root;
 foreach(explode('/',$file) as $part){
  if(!preg_match('/^[a-z0-9][a-z0-9.-]*$/D',$part)&&!in_array($part,['README.md','.htaccess'],true))
   stopCheck('Ungültiger Pfad: '.$file);
  if(!is_dir($current)||!in_array($part,scandir($current),true))stopCheck('Datei fehlt oder Schreibweise falsch: '.$file);
  $current.='/'.$part;
  if(is_link($current))stopCheck('Verknüpfung im Pfad: '.$file);
 }
 if(!is_file($current)||!is_readable($current)||filesize($current)<1)stopCheck('Nicht lesbar: '.$file);
}
checkPath('tests/files.txt');
$paths=file($root.'/tests/files.txt',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
foreach($paths as $file)checkPath($file);
$records=json_decode(file_get_contents($root.'/data/catalog/products.json'),true,flags:JSON_THROW_ON_ERROR);
foreach($records as $item){
 foreach(['image','original'] as $field){
  if($field==='original'&&!isset($item[$field]))continue;
  if(!str_starts_with($item[$field]??'','assets/products/'))stopCheck('Ungültiger Bildpfad.');
  checkPath('public/'.$item[$field]);
 }
}
$storage=$root.'/storage';
if(is_link($storage)||(file_exists($storage)?!is_dir($storage)||!is_writable($storage):!is_writable($root)))stopCheck('Der Shop braucht Schreibzugriff auf storage.');
echo count($paths)." Dateien und alle Katalogbilder gefunden.\n";
foreach(['shop','typography'] as $name){
$style='public/assets/styles/'.$name.'.css';
preg_match_all('~url\(([^)]+)\)~',file_get_contents($root.'/'.$style),$links);
foreach($links[1] as $link){
 $base=dirname($style);
 $link=trim($link," \"'");
 while(str_starts_with($link,'../')){$base=dirname($base);$link=substr($link,3);}
 checkPath($base.'/'.$link);
}
}
