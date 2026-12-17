<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$root=dirname(__DIR__);
require $root.'/app/bootstrap.php';
require $root.'/app/mail/smtp.php';
if(!smtpReady()){fwrite(STDERR,"SMTP-Testkonfiguration fehlt oder ist unvollständig.\n");exit(1);}
$s=serverSmtp();
if(($argv[1]??'')==='--check'){
 try{$socket=smtpConnect($s);smtpClose($socket);echo "SMTP TLS und Anmeldung erfolgreich. Keine Nachricht gesendet.\n";exit;}
 catch(Throwable){fwrite(STDERR,"SMTP-Verbindung oder Anmeldung fehlgeschlagen.\n");exit(1);}
}
$path=$root.'/storage/preview.sqlite';
if(!is_file($path)){fwrite(STDERR,"Testdatenbank fehlt. Zuerst Shop öffnen.\n");exit(1);}
$db=new PDO('sqlite:'.$path);
$db->exec('PRAGMA busy_timeout=5000');
$lock=fopen($root.'/storage/mail-worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Mailworker bereits aktiv.\n";exit;}
$count=0;$socket=null;
try{
 $sql="SELECT o.*,u.email FROM outbox o JOIN users u ON u.id=o.uid WHERE lower(u.email)=? AND o.delivered IS NULL AND (o.kind='order' OR o.created>?) ORDER BY o.id LIMIT 1";
 $args=[strtolower($s['recipient']),time()-900];
 while($count<20 && ($row=query($sql,$args)->fetch(PDO::FETCH_ASSOC))){
  if(!$socket)$socket=smtpConnect($s);
  $identity=[$row['id'],$row['uid'],$row['created'],$row['body']];
  $claimed=query('UPDATE outbox SET delivered=-1 WHERE id=? AND uid=? AND created=? AND body=? AND delivered IS NULL',$identity)->rowCount();
  if(!$claimed)continue;
  // A failure after claiming is deliberately not auto-retried; request a fresh code.
  smtpSend($socket,$s,$row);
  query('UPDATE outbox SET delivered=? WHERE id=? AND uid=? AND created=? AND body=? AND delivered=-1',[time(),...$identity]);
  $count++;
 }
 $uncertain=query('SELECT count(*) FROM outbox o JOIN users u ON u.id=o.uid WHERE lower(u.email)=? AND o.delivered=-1',[strtolower($s['recipient'])])->fetchColumn();
 echo "SMTP: ".$count." Nachricht(en) übergeben | Unklar: ".$uncertain."\n";
 if($uncertain)exit(2);
}catch(Throwable $e){
 fwrite(STDERR,"SMTP-Übergabe nicht bestätigt. SMTP-Daten, TLS und Postfach prüfen; bei unklarer Übergabe neuen Code anfordern.\n");exit(1);
}finally{
 if(is_resource($socket))smtpClose($socket);
 flock($lock,LOCK_UN);fclose($lock);
}
