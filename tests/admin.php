<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$dir=sys_get_temp_dir().'/np-admin-test-'.bin2hex(random_bytes(4));mkdir($dir,0700);putenv('NP_TEST_STORAGE='.$dir);
require dirname(__DIR__).'/app/bootstrap.php';
function must(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
// --- Recovery-Codes ---
$set=adminRecoveryGenerate();
must(count($set['codes'])===10&&count(array_unique($set['codes']))===10,'zehn verschiedene Codes');
must((bool)preg_match('/^[A-Z2-7]{4}(-[A-Z2-7]{4}){3}$/D',$set['codes'][0]),'Codeformat');
$secret=random_bytes(20);
adminMfaSave(['secret'=>bin2hex($secret),'last'=>-1,'recovery'=>$set['hashes']]);
$fp=adminMfaFingerprint();
must($fp!=='','Fingerabdruck');
must(adminVerifyTotp($set['codes'][0],$fp)===true,'Recovery-Code gilt');
must(adminVerifyTotp($set['codes'][0],$fp)===false,'Recovery-Code nur einmal');
must(adminVerifyTotp(strtolower(str_replace('-','',$set['codes'][1])),$fp)===true,'Schreibweise egal');
must(count(adminMfaState()['recovery'])===8,'verbrauchte Codes entfernt');
must(adminVerifyTotp('AAAA-AAAA-AAAA-AAAA',$fp)===false,'falscher Recovery-Code');
must(adminVerifyTotp('12345',$fp)===false&&adminVerifyTotp('',$fp)===false&&adminVerifyTotp("123456\n9",$fp)===false,'ungültige Formate');
must(adminVerifyTotp($set['codes'][2],str_repeat('0',64))===false,'falscher Fingerabdruck');
$code=adminTotp($secret,intdiv(time(),30));
must(adminVerifyTotp($code,$fp)===true,'TOTP gilt');
must(adminVerifyTotp($code,$fp)===false,'TOTP-Replay abgewiesen');
must(count(adminMfaState()['recovery'])===8,'TOTP verändert Recovery-Codes nicht');
// manipulierter Zustand: fail closed
file_put_contents($dir.'/admin-mfa.json',json_encode(['secret'=>bin2hex($secret),'last'=>-1,'recovery'=>['nicht-hex']]));
must(adminMfaState()===[]&&adminMfaFingerprint()==='','manipulierter Zustand wird abgelehnt');
must((fileperms($dir.'/admin-mfa.lock')&0777)!==0777,'Lock-Datei nicht weltweit schreibbar');
adminMfaSave(['secret'=>bin2hex($secret),'last'=>-1,'recovery'=>[]]);
must((fileperms($dir.'/admin-mfa.json')&0777)===0600,'MFA-Datei 0600');
// --- Tracking ---
must(shippingTracking('jjd0 1234-5678 90')==='JJD01234567890','Sendungsnummer normalisiert');
must(shippingTracking('abc')===''&&shippingTracking('12345678"><script>')==='','ungültige Sendungsnummer');
must(str_starts_with(shippingUrl('DHL','JJD01234567890'),'https://www.dhl.de/')&&shippingUrl('UPS','X')==='','Tracking-Link');
// --- Audit-Protokoll ---
$temp=tempnam(sys_get_temp_dir(),'np-aud-');$db=new PDO('sqlite:'.$temp);
adminSchema();
auditLog('inventory','sku-1','Preis 1190 Cent, Bestand 5');auditLog('logout');
$e=auditEntries();must(count($e)===2&&$e[0]['action']==='logout'&&$e[1]['target']==='sku-1','Protokoll, neueste zuerst');
auditLog(str_repeat('a',100),str_repeat('b',200),str_repeat('c',900));
must(mb_strlen(auditEntries(1)[0]['detail'])===500,'Details gekürzt');
$db->exec('DROP TABLE audit_log');
auditLog('ohne-tabelle');
$failed=false;try{auditLog('ohne-tabelle','','',true);}catch(Throwable){$failed=true;}
must($failed,'strict wirft bei Fehler');
unlink($temp);array_map('unlink',glob($dir.'/*')?:[]);rmdir($dir);
echo "Admin OK\n";
