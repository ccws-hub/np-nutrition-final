<?php
declare(strict_types=1);
// Authenticated SMTP test transport; verifies the server certificate.
function smtpWrite($socket,string $data):void {
 while($data!==''){
  $n=fwrite($socket,$data);
  if(!$n)throw new RuntimeException('SMTP write failed');
  $data=substr($data,$n);
 }
}
function smtpReply($socket,array $expected):string {
 $response='';
 for($i=0;$i<80;$i++){
  $line=fgets($socket,8192);
  if($line===false||!preg_match('/^(\d{3})([ -])/',$line,$m))throw new RuntimeException('SMTP reply failed');
  $response.=$line;
  if($m[2]===' '){
   if(!in_array((int)$m[1],$expected,true))throw new RuntimeException('SMTP rejected command');
   return $response;
  }
 }
 throw new RuntimeException('SMTP reply too long');
}
function smtpCommand($socket,string $command,array $expected):string {
 smtpWrite($socket,$command."\r\n");
 return smtpReply($socket,$expected);
}
function smtpConnect(array $s){
 $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$s['host'],'allow_self_signed'=>false,'SNI_enabled'=>true]]);
 $scheme=$s['port']===465?'tls':'tcp';
 $socket=@stream_socket_client($scheme.'://'.$s['host'].':'.$s['port'],$errno,$error,8,STREAM_CLIENT_CONNECT,$ctx);
 if(!$socket)throw new RuntimeException('SMTP connection failed');
 stream_set_timeout($socket,8);
 try{
  smtpReply($socket,[220]);
  $caps=smtpCommand($socket,'EHLO shop.aharimani.de',[250]);
  if($s['port']===587){
   if(!preg_match('/^250[ -]STARTTLS\b/im',$caps))throw new RuntimeException('SMTP TLS unavailable');
   smtpCommand($socket,'STARTTLS',[220]);
   if(stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)!==true)throw new RuntimeException('SMTP TLS failed');
   $caps=smtpCommand($socket,'EHLO shop.aharimani.de',[250]);
  }
  if(preg_match('/^250[ -]AUTH[ =].*\bPLAIN\b/im',$caps)){
   smtpCommand($socket,'AUTH PLAIN '.base64_encode("\0".$s['user']."\0".$s['password']),[235]);
  }elseif(preg_match('/^250[ -]AUTH[ =].*\bLOGIN\b/im',$caps)){
   smtpCommand($socket,'AUTH LOGIN',[334]);
   smtpCommand($socket,base64_encode($s['user']),[334]);
   smtpCommand($socket,base64_encode($s['password']),[235]);
  }else throw new RuntimeException('SMTP authentication unavailable');
  return $socket;
 }catch(Throwable $e){fclose($socket);throw $e;}
}
class SmtpUncertainDelivery extends RuntimeException {}
function smtpSend($socket,array $s,array $row):void {
 $from=$s['from'];$to=strtolower($row['email']);
 if(!smtpAddress($from)||!in_array($to,smtpRecipients($s),true))throw new RuntimeException('Recipient not allowed');
 smtpCommand($socket,'MAIL FROM:<'.$from.'>',[250]);
 smtpCommand($socket,'RCPT TO:<'.$to.'>',[250,251]);
 smtpCommand($socket,'DATA',[354]);
 $subject='=?UTF-8?B?'.base64_encode($row['subject']).'?=';
 $id='<np-test-'.$row['created'].'-'.$row['id'].'@'.substr(strrchr($from,'@'),1).'>';
 $body=chunk_split(base64_encode($row['body']),76,"\r\n");
 $message="From: NP Nutrition <".$from.">\r\nTo: <".$to.">\r\nSubject: ".$subject."\r\nDate: ".gmdate('D, d M Y H:i:s',$row['created'])." +0000\r\nMessage-ID: ".$id."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$body;
 // Once DATA is transmitted, a lost reply must not cause an automatic duplicate.
 try{smtpWrite($socket,$message.".\r\n");smtpReply($socket,[250]);}
 catch(Throwable $e){throw new SmtpUncertainDelivery('SMTP handoff uncertain');}
}
function smtpClose($socket):void {
 try{smtpCommand($socket,'QUIT',[221]);}catch(Throwable){}
 fclose($socket);
}
