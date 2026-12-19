<?php
declare(strict_types=1);
function mailSchema():void {
 if(mysqlDatabase())return;
 query("CREATE TABLE IF NOT EXISTS outbox(
  id INTEGER PRIMARY KEY, uid INTEGER NOT NULL, kind TEXT NOT NULL, subject TEXT NOT NULL,
  body TEXT NOT NULL, created INTEGER NOT NULL, reference TEXT UNIQUE, delivered INTEGER)");
}
function enqueueMail(int $uid,string $kind,string $subject,string $body,?string $ref=null):void {
 query('INSERT INTO outbox(uid,kind,subject,body,created,`reference`) VALUES(?,?,?,?,?,?)',
  [$uid,$kind,$subject,$body,time(),$ref]);
}
function welcomeMail(int $uid):void {
 enqueueMail($uid,'welcome','NP Nutrition · Konto bestätigt',"Deine E-Mail-Adresse ist bestätigt. Dein Testkonto ist jetzt bereit.\n\n".(hostedOrigin()?:'')."/?p=account\n\nKeine echten Bestellungen oder Abbuchungen im Testbetrieb.",'welcome-'.$uid);
}
function passwordChangedMail(int $uid):void {
 enqueueMail($uid,'security','NP Nutrition · Passwort geändert',"Das Passwort deines Kontos wurde geändert. Wenn du das nicht selbst warst, wende dich bitte an den Betreiber.");
}
function dispatchMail(int $uid,int $order,?array $shipment=null,bool $test=true):void {
 $account=(hostedOrigin()?:'').'/?p=account';
 if(!$shipment){
  enqueueMail($uid,'dispatch','NP Nutrition · Testversand #'.$order,"Der Versand deiner Testbestellung #$order wurde simuliert.\n\nEs wurde kein Paket versendet. Deinen Bestellstatus findest du im Kundenkonto: $account",'dispatch-'.$order);
  return;
 }
 $body="Deine Bestellung #$order wurde versendet.\n\nVersanddienstleister: {$shipment['carrier']}\nSendungsnummer: {$shipment['tracking']}\nSendung verfolgen: ".shippingUrl($shipment['carrier'],$shipment['tracking'])."\n\nDeinen Bestellstatus findest du im Kundenkonto: $account";
 if($test)$body.="\n\nHinweis: Das ist eine Testbestellung. Es wurde kein Paket versendet.";
 enqueueMail($uid,'dispatch',($test?'NP Nutrition · Testversand #':'NP Nutrition · Versand #').$order,$body,'dispatch-'.$order);
}
function orderMail(int $uid,int $order,array $s):void {
 $body="Danke für deine Testbestellung #$order.\n\n";
 foreach($s['lines'] as $l)$body.=$l['qty'].' × '.($l['name']??$l['id']).' · '.eur($l['total'])."\n";
 $body.="\nVersand: ".(($s['shipping']??0)?eur($s['shipping']):'0,00 €')."\nGesamt: ".eur($s['total']);
 $body.="\n\nDeinen PDF-Beleg findest du im Kundenkonto unter Meine Testbestellungen.\n".(hostedOrigin()?:'')."/?p=account\nKeine Abbuchung und kein Versand.";
 enqueueMail($uid,'order',"NP Nutrition · Testbestellung #$order",$body,"order-$order");
}
