<?php
declare(strict_types=1);
function adminMfaDir():string{return PHP_SAPI==='cli'&&is_string(getenv('NP_TEST_STORAGE'))&&getenv('NP_TEST_STORAGE')!==''?getenv('NP_TEST_STORAGE'):dirname(__DIR__,2).'/storage';}
function adminBase32(string $bytes):string {
 $a='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$out='';$buffer=0;$bits=0;
 foreach(unpack('C*',$bytes) as $byte){
  $buffer=($buffer<<8)|$byte;$bits+=8;
  while($bits>=5){$bits-=5;$out.=$a[($buffer>>$bits)&31];}
  $buffer&=(1<<$bits)-1;
 }
 if($bits)$out.=$a[($buffer<<(5-$bits))&31];
 return $out;
}
function adminTotp(string $secret,int $counter,int $digits=6):string {
 if($counter<0||!in_array($digits,[6,8],true))throw new RuntimeException('Invalid TOTP parameters');
 $h=hash_hmac('sha1',pack('N2',intdiv($counter,4294967296),$counter%4294967296),$secret,true);
 $offset=ord($h[19])&15;
 $num=unpack('N',substr($h,$offset,4))[1]&0x7fffffff;
 return str_pad((string)($num%(10**$digits)),$digits,'0',STR_PAD_LEFT);
}
function adminMfaState():array {
 $path=adminMfaDir().'/admin-mfa.json';
 if(!is_file($path)||!is_readable($path)||is_link($path))return [];
 $s=json_decode((string)file_get_contents($path),true);
 if(!is_array($s)||!is_string($s['secret']??null)||!preg_match('/^[a-f0-9]{40}$/D',$s['secret'])||!is_int($s['last']??null))return [];
 $s['recovery']??=[];
 if(!is_array($s['recovery']))return [];
 foreach($s['recovery'] as $hash)if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))return [];
 return $s;
}
function adminMfaFingerprint():string {
 $s=adminMfaState();return $s?hash('sha256',$s['secret']):'';
}
function adminMfaLocked(callable $work){
 $path=adminMfaDir().'/admin-mfa.lock';
 $lock=fopen($path,'c');
 if(!$lock)throw new RuntimeException('MFA lock unavailable');
 try{if(!flock($lock,LOCK_EX))throw new RuntimeException('MFA lock unavailable');return $work();}
 finally{flock($lock,LOCK_UN);fclose($lock);}
}
function adminMfaSave(array $state):void {
 $dir=adminMfaDir();$tmp=tempnam($dir,'admin-mfa-');
 if($tmp===false)throw new RuntimeException('MFA state unavailable');
 try{
  $payload=json_encode($state,JSON_THROW_ON_ERROR);
  if(!chmod($tmp,0600)||file_put_contents($tmp,$payload,LOCK_EX)!==strlen($payload)||!rename($tmp,$dir.'/admin-mfa.json'))throw new RuntimeException('MFA state unavailable');
 }finally{if(is_file($tmp))unlink($tmp);}
}
// Zehn Einmal-Wiederherstellungscodes (je 80 Bit). Gespeichert werden nur Hashes.
function adminRecoveryNormalize(string $code):string {return strtoupper(preg_replace('/[\s-]+/','',$code));}
function adminRecoveryGenerate(int $count=10):array {
 $codes=$hashes=[];
 for($i=0;$i<$count;$i++){
  $raw=adminBase32(random_bytes(10));
  $codes[]=implode('-',str_split($raw,4));$hashes[]=hash('sha256',$raw);
 }
 return ['codes'=>$codes,'hashes'=>$hashes];
}
function adminVerifyTotp(string $code,string $expectedFingerprint):bool {
 $recovery=preg_match('/^[A-Za-z2-7]{4}(?:-?[A-Za-z2-7]{4}){3}$/D',$code)?adminRecoveryNormalize($code):null;
 if($recovery===null&&!preg_match('/^[0-9]{6}$/D',$code))return false;
 return adminMfaLocked(function()use($code,$expectedFingerprint,$recovery){
  $s=adminMfaState();
  if(!$s||!hash_equals(hash('sha256',$s['secret']),$expectedFingerprint))return false;
  if($recovery!==null){
   $hash=hash('sha256',$recovery);
   foreach($s['recovery'] as $i=>$stored){
    if(hash_equals($stored,$hash)){
     unset($s['recovery'][$i]);$s['recovery']=array_values($s['recovery']);adminMfaSave($s);
     $GLOBALS['adminRecoveryUsed']=true;return true;
    }
   }
   return false;
  }
  $counter=intdiv(time(),30);$secret=hex2bin($s['secret']);
  foreach([$counter,$counter-1,$counter+1] as $c){
   if($c>$s['last']&&hash_equals(adminTotp($secret,$c),$code)){
    $s['last']=$c;adminMfaSave($s);return true;
   }
  }
  return false;
 });
}
