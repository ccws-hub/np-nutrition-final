<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
umask(0077);
$dir=dirname(__DIR__).'/storage';
if(!is_dir($dir))mkdir($dir,0700);
$file=$dir.'/admin.hash';
if(is_file($file)&&($argv[1]??'')!=='--reset')exit("Zugang existiert. Für ein neues Passwort php tools/admin.php --reset verwenden.\n");
$password=bin2hex(random_bytes(12));

$tmp=tempnam($dir,'admin-hash-');
if($tmp===false||!chmod($tmp,0600)||!file_put_contents($tmp,password_hash($password,PASSWORD_DEFAULT),LOCK_EX)||!rename($tmp,$file)){if(is_string($tmp)&&is_file($tmp))unlink($tmp);exit(1);}
echo "Admin-Zugang · /?p=admin\nPasswort einmalig sichern: ".$password."\n";
