<?php
declare(strict_types=1);
function accountSchema():void {
 if(!mysqlDatabase()){
 query('CREATE TABLE IF NOT EXISTS identities(uid INTEGER PRIMARY KEY, verified INTEGER DEFAULT 0, revision INTEGER DEFAULT 1)');
 query('CREATE TABLE IF NOT EXISTS codes(uid INTEGER, purpose TEXT, digest TEXT, issued INTEGER, attempts INTEGER, PRIMARY KEY(uid,purpose))');
 query('CREATE TABLE IF NOT EXISTS limits(bucket TEXT PRIMARY KEY, started INTEGER, hits INTEGER)');
 }
 query("DELETE FROM outbox WHERE kind IN ('verify','reset') AND created<?",[time()-900]);
 query('DELETE FROM codes WHERE issued<?',[time()-900]);
 query('DELETE FROM limits WHERE started<?',[time()-900]);
}
function allowedRequest(string $key,int $limit):bool {
 $bucket=hash('sha256',$key);
 if(mysqlDatabase())return atomicWrite(function()use($bucket,$limit){
  query('INSERT INTO limits VALUES(?,?,1) ON DUPLICATE KEY UPDATE hits=hits+1',[$bucket,time()]);
  return (int)query('SELECT hits FROM limits WHERE bucket=?',[$bucket])->fetchColumn()<=$limit;
 });
 $st=query('INSERT INTO limits VALUES(?,?,1) ON CONFLICT(bucket) DO UPDATE SET hits=hits+1 RETURNING hits',[$bucket,time()]);
 return (int)$st->fetchColumn()<=$limit;
}
function issueCode(int $uid,string $purpose):void {
 $last=query('SELECT issued FROM codes WHERE uid=? AND purpose=?',[$uid,$purpose])->fetchColumn();
 if($last && $last>time()-60)return;
 $code=(string)random_int(10000000,99999999);
 query('INSERT OR REPLACE INTO codes VALUES(?,?,?,?,0)',[$uid,$purpose,password_hash($code,PASSWORD_DEFAULT),time()]);
 query('DELETE FROM outbox WHERE uid=? AND kind=?',[$uid,$purpose]);
 $action=$purpose==='verify'?'E-Mail-Adresse bestätigen':'Passwort zurücksetzen';
 enqueueMail($uid,$purpose,'NP Nutrition · '.$action,"Dein Code: $code\n\nEr ist 15 Minuten gültig und kann nur einmal verwendet werden.\nWenn du ihn nicht angefordert hast, kannst du diese Nachricht ignorieren.");
}
function acceptCode(int $uid,string $purpose,string $code):bool {
 $row=query('SELECT * FROM codes WHERE uid=? AND purpose=?',[$uid,$purpose])->fetch();
 if(!$row||$row['issued']<=time()-900||$row['attempts']>=5)return false;
 query('UPDATE codes SET attempts=attempts+1 WHERE uid=? AND purpose=?',[$uid,$purpose]);
 if(!preg_match('/^[0-9]{8}$/D',$code)||!password_verify($code,$row['digest']))return false;
 query('DELETE FROM codes WHERE uid=?',[$uid]);
 query("DELETE FROM outbox WHERE uid=? AND kind IN ('reset','verify')",[$uid]);
 return true;
}
function beginAccount(int $uid,int $revision):never {
 unset($_SESSION['adminUntil'],$_SESSION['adminKey'],$_SESSION['adminPendingUntil'],$_SESSION['adminPendingKey'],$_SESSION['pending'],$_SESSION['resetUser']);
 session_regenerate_id(true);
 $_SESSION['uid']=$uid;
 $_SESSION['revision']=$revision;
 $_SESSION['token']=bin2hex(random_bytes(24));
 go(($_GET['next']??'')==='checkout'?'checkout':'account');
}
function accountAction(string $action):string {
 $email=strtolower(trim((string)($_POST['email']??'')));
 $pass=(string)($_POST['password']??'');
 $code=trim((string)($_POST['code']??''));
 $next=($_GET['next']??'')==='checkout'?['next'=>'checkout']:[];
 $validPassword=strlen($pass)>=12&&strlen($pass)<=72&&!str_contains($pass,"\0");
 $invalid='Code ungültig oder abgelaufen. Bitte fordere einen neuen an.';
 if($action==='verify'||$action==='resend'){
  $uid=(int)($_SESSION['pending']??0);
  if(!$uid)go('login',$next);
  if($action==='resend'){
   if(allowedRequest('verify-'.$uid,5))atomicWrite(fn()=>issueCode($uid,'verify'));
   go('verify',$next+['sent'=>1]);
  }
  $revision=atomicWrite(function()use($uid,$code){
   if(!acceptCode($uid,'verify',$code))return 0;
   $changed=query('UPDATE identities SET verified=1 WHERE uid=? AND verified=0',[$uid])->rowCount();
   if($changed)welcomeMail($uid);
   return (int)query('SELECT revision FROM identities WHERE uid=?',[$uid])->fetchColumn();
  });
  if(!$revision)return $invalid;
  beginAccount($uid,$revision);
 }
 if($action==='reset'){
  if(!$validPassword)return 'Bitte 12 bis 72 Byte für dein Passwort verwenden.';
  $uid=(int)($_SESSION['resetUser']??0);
  $ok=atomicWrite(function()use($uid,$pass,$code){
   if(!$uid||!acceptCode($uid,'reset',$code))return false;
   query('UPDATE users SET hash=? WHERE id=?',[password_hash($pass,PASSWORD_DEFAULT),$uid]);
   query('UPDATE identities SET revision=revision+1,verified=1 WHERE uid=?',[$uid]);
   passwordChangedMail($uid);
   return true;
  });
  if(!$ok)return $invalid;
  unset($_SESSION['resetUser'],$_SESSION['pending']);
  session_regenerate_id(true);
  $_SESSION['token']=bin2hex(random_bytes(24));
  go('login',$next+['changed'=>1]);
 }
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)return 'Bitte prüfe deine E-Mail-Adresse.';
 if($action==='forgot'){
  $uid=(int)query('SELECT id FROM users WHERE email=?',[$email])->fetchColumn();
  $_SESSION['resetUser']=$uid;
  if(allowedRequest('reset-'.$email,5)&&$uid){
   atomicWrite(function()use($uid){
    query('INSERT OR IGNORE INTO identities(uid) VALUES(?)',[$uid]);
    issueCode($uid,'reset');
   });
  }else password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT);
  go('reset',$next);
 }
 if(!$validPassword)return 'Bitte 12 bis 72 Byte für dein Passwort verwenden.';
 if(!allowedRequest('auth-'.$email,15))return 'Zu viele Versuche. Bitte warte 15 Minuten.';
 if($action==='register'){
  if(defined('NP_HOSTED_TEST')&&smtpReady()&&!smtpAllowedRecipient($email))return 'Verwende bitte das für den Testversand eingerichtete Postfach.';
  $name=trim((string)($_POST['name']??''));
  if(!$name||strlen($name)>80)return 'Bitte gib deinen Vornamen an.';
  if(!query('INSERT OR IGNORE INTO users(email,name,hash) VALUES(?,?,?)',[$email,$name,password_hash($pass,PASSWORD_DEFAULT)])->rowCount())return 'Registrierung fehlgeschlagen. Falls du schon ein Konto hast, melde dich an.';
 }
 $row=query('SELECT u.*,i.verified,i.revision FROM users u LEFT JOIN identities i ON i.uid=u.id WHERE u.email=?',[$email])->fetch();
 if(!password_verify($pass,$row['hash']??password_hash('invalid',PASSWORD_DEFAULT))||!$row)return 'Die Anmeldedaten stimmen nicht.';
 if(!$row['verified']){
  $_SESSION['pending']=$row['id'];
  atomicWrite(function()use($row){
   query('INSERT OR IGNORE INTO identities(uid) VALUES(?)',[$row['id']]);
   issueCode($row['id'],'verify');
  });
  go('verify',$next);
 }
 beginAccount((int)$row['id'],(int)$row['revision']);
}
