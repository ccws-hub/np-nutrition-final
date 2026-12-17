<?php
declare(strict_types=1);
function serverSettings():array {
 static $config=null;
 if($config!==null)return $config;
 $path=dirname(__DIR__,2).'/config/local.php';
 if(!is_file($path)||!is_readable($path))return $config=[];
 // Never emit accidental plaintext or PHP output from the private configuration.
 ob_start();
 try{
  $value=require $path;
  $output=ob_get_contents();
 }catch(Throwable){
  return $config=[];
 }finally{
  ob_end_clean();
 }
 return $config=is_array($value)&&trim((string)$output)===''?$value:[];
}
function serverStripe():array {
 $s=serverSettings()['stripe']??[];
 return is_array($s)?$s:[];
}
function serverSmtp():array {
 $s=serverSettings()['smtp']??[];
 return is_array($s)?$s:[];
}
function smtpReady():bool {
 $s=serverSmtp();
 if(($s['enabled']??false)!==true)return false;
 foreach(['host','user','password','from','recipient'] as $k){
  if(!is_string($s[$k]??null)||$s[$k]===''||preg_match('/[\r\n\x00]/',$s[$k]))return false;
 }
 return preg_match('/^[a-zA-Z0-9.-]+$/D',$s['host'])===1
  && in_array($s['port']??null,[465,587],true)
  && filter_var($s['from'],FILTER_VALIDATE_EMAIL)!==false
  && filter_var($s['recipient'],FILTER_VALIDATE_EMAIL)!==false
  && function_exists('stream_socket_client') && extension_loaded('openssl');
}
