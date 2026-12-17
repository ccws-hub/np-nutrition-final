<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
umask(0077);
require dirname(__DIR__).'/app/admin/mfa.php';
$dir=adminMfaDir();
if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))exit(1);
$mode=$argv[1]??'--status';
if(!in_array($mode,['--init','--reset','--status'],true)){fwrite(STDERR,"Optionen: --init, --reset, --status\n");exit(1);}
if($mode==='--status'){echo adminMfaFingerprint()!==''?"Admin MFA: eingerichtet\n":"Admin MFA: fehlt\n";exit;}
if(!is_file($dir.'/admin.hash')){fwrite(STDERR,"Admin-Passwort zuerst mit tools/admin.php erstellen.\n");exit(1);}
adminMfaLocked(function()use($mode){
 if($mode==='--init'&&is_file(adminMfaDir().'/admin-mfa.json')){echo "MFA existiert. Keine Änderung.\n";return;}
 $secret=random_bytes(20);adminMfaSave(['secret'=>bin2hex($secret),'last'=>-1]);
 echo "Authenticator manuell hinzufügen: NP Nutrition Admin\nTyp: zeitbasiert (TOTP), 6 Stellen, 30 Sekunden, SHA1\nEinrichtungsschlüssel einmalig privat sichern: ".adminBase32($secret)."\nNicht per Chat oder E-Mail weitergeben. Vorhandene Admin-Sitzungen werden ungültig.\n";
});
