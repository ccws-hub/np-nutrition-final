<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
ini_set('display_errors','0');umask(0077);
$root=dirname(__DIR__);
require $root.'/app/bootstrap.php';
require $root.'/app/mail/smtp.php';
$mode=$argv[1]??'--run';
if(!in_array($mode,['--run','--check','--send-test','--status'],true)){fwrite(STDERR,"Optionen: --run, --check, --send-test, --status\n");exit(1);}
if(!smtpReady()){fwrite(STDERR,"SMTP-Testkonfiguration fehlt oder ist unvollständig.\n");exit(1);}
$s=serverSmtp();$recipients=smtpRecipients($s);
if(in_array($mode,['--check','--send-test'],true)){
 $socket=null;
 try{
  $socket=smtpConnect($s);
  if($mode==='--send-test'){
   smtpSend($socket,$s,['email'=>$s['recipient'],'subject'=>'NP Nutrition · SMTP Funktionstest','body'=>"Diese Testnachricht wurde vom NP Nutrition Shop versendet.\nKeine Bestellung und keine Zahlung.",'created'=>time(),'id'=>'probe-'.bin2hex(random_bytes(8))]);
   echo "SMTP Testnachricht: vom Mailserver angenommen. Eingang und Spam-Ordner prüfen.\n";
  }else echo "SMTP TLS und Anmeldung erfolgreich. Keine Nachricht gesendet.\n";
 }catch(Throwable){fwrite(STDERR,"SMTP Test fehlgeschlagen oder Übergabe unklar. Servername, TLS, Postfach und SMTP-Rechte prüfen.\n");exit(1);}
 finally{if(is_resource($socket))smtpClose($socket);}
 exit;
}
try{boot(false);}catch(Throwable){fwrite(STDERR,"Shop-Datenbank nicht erreichbar. Kein Versand.\n");exit(1);}
$in=implode(',',array_fill(0,count($recipients),'?'));
$eligible="lower(u.email) IN ($in)";
$fresh="(o.kind NOT IN ('verify','reset') OR o.created>?)";
$args=[...$recipients,time()-900];
function mailStatus(string $eligible,string $fresh,array $args):array {
 $row=query("SELECT COALESCE(SUM(o.delivered IS NULL),0) pending, COALESCE(SUM(o.delivered>0),0) delivered, COALESCE(SUM(o.delivered=-1),0) uncertain FROM outbox o JOIN users u ON u.id=o.uid WHERE $eligible AND $fresh",$args)->fetch(PDO::FETCH_ASSOC);
 return array_map('intval',$row);
}
function printMailStatus(array $v):void{echo 'Wartend: '.$v['pending'].' | Übergeben: '.$v['delivered'].' | Unklar: '.$v['uncertain'].PHP_EOL;}
echo 'Datenbank: '.(mysqlDatabase()?'MariaDB':'SQLite').' | Freigegebene Testpostfächer: '.count($recipients).PHP_EOL;
if($mode==='--status'){printMailStatus(mailStatus($eligible,$fresh,$args));exit;}
$lock=fopen($root.'/storage/mail-worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Mailworker bereits aktiv.\n";exit;}
$count=0;$socket=null;$failed=false;
try{
 $sql="SELECT o.*,u.email FROM outbox o JOIN users u ON u.id=o.uid WHERE $eligible AND o.delivered IS NULL AND $fresh ORDER BY o.id LIMIT 1";
 while($count<20 && ($row=query($sql,$args)->fetch(PDO::FETCH_ASSOC))){
  if(!$socket)$socket=smtpConnect($s);
  $identity=[$row['id'],$row['uid'],$row['created'],$row['body']];
  $where='id=? AND uid=? AND created=? AND body=?';
  if(!query('UPDATE outbox SET delivered=-1 WHERE '.$where.' AND delivered IS NULL',$identity)->rowCount())continue;
  try{smtpSend($socket,$s,$row);}
  catch(SmtpUncertainDelivery){$failed=true;break;}
  catch(Throwable){
   // No DATA was transmitted. Safe to retry the unchanged row on the next run.
   query('UPDATE outbox SET delivered=NULL WHERE '.$where.' AND delivered=-1',$identity);
   $failed=true;break;
  }
  query('UPDATE outbox SET delivered=? WHERE '.$where.' AND delivered=-1',[time(),...$identity]);
  $count++;
 }
 $status=mailStatus($eligible,$fresh,$args);
 echo 'SMTP: '.$count.' Nachricht(en) übergeben | ';printMailStatus($status);
 if($failed||$status['uncertain']){fwrite(STDERR,"Übergabe nicht vollständig bestätigt. Bei unklarem Codeversand neuen Code anfordern; Bestellmails nicht blind erneut senden.\n");exit(2);}
}catch(Throwable){fwrite(STDERR,"SMTP oder Datenbank nicht erreichbar. Mailkonfiguration und Serverprotokoll prüfen.\n");exit(1);}
finally{if(is_resource($socket))smtpClose($socket);flock($lock,LOCK_UN);fclose($lock);}
