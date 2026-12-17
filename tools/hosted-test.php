<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
umask(0077);
$dir=dirname(__DIR__).'/storage';
$file=$dir.'/hosted-test.hash';
$mode=$argv[1]??'--enable';
if(!in_array($mode,['--enable','--reset','--disable','--status'],true)){
 fwrite(STDERR,"Optionen: --enable, --reset, --disable, --status\n");exit(1);
}
if($mode==='--status'){echo is_file($file)?"Testzugang eingerichtet.\n":"Testzugang deaktiviert.\n";exit;}
if($mode==='--disable'){
 if(is_file($file)&&!unlink($file))exit(1);
 echo "Testzugang deaktiviert. Vorhandene Test-Sitzungen werden ungültig.\n";exit;
}
if(is_file($file)&&$mode!=='--reset'){
 echo "Testzugang bereits eingerichtet. Für einen neuen Code --reset verwenden.\n";exit;
}
if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))exit(1);
$code=bin2hex(random_bytes(24));
$tmp=tempnam($dir,'hosted-test-');
if($tmp===false)exit(1);
if(!chmod($tmp,0600)||file_put_contents($tmp,hash('sha256',$code),LOCK_EX)!==64||!rename($tmp,$file)){
 @unlink($tmp);fwrite(STDERR,"Testzugang konnte nicht gespeichert werden.\n");exit(1);
}
echo "Geschützter Testzugang: /?p=hosted-test\nCode einmalig privat sichern: ".$code."\nNur HTTPS; Test-Sitzung 60 Minuten; keine echten Zahlungen.\n";
