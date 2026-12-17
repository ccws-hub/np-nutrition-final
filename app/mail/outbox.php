<?php
declare(strict_types=1);
function mailSchema():void {
 query("CREATE TABLE IF NOT EXISTS outbox(
  id INTEGER PRIMARY KEY, uid INTEGER NOT NULL, kind TEXT NOT NULL, subject TEXT NOT NULL,
  body TEXT NOT NULL, created INTEGER NOT NULL, reference TEXT UNIQUE, delivered INTEGER)");
}
function enqueueMail(int $uid,string $kind,string $subject,string $body,?string $ref=null):void {
 query('INSERT INTO outbox(uid,kind,subject,body,created,reference) VALUES(?,?,?,?,?,?)',
  [$uid,$kind,$subject,$body,time(),$ref]);
}
function orderMail(int $uid,int $order,array $s):void {
 $body="Danke für deine Testbestellung #$order.\n\n";
 foreach($s['lines'] as $l)$body.=$l['qty'].' × '.($l['name']??$l['id']).' · '.eur($l['total'])."\n";
 $body.="\nVersand: ".(($s['shipping']??0)?eur($s['shipping']):'0,00 €')."\nGesamt: ".eur($s['total']);
 $body.="\n\nDeinen PDF-Beleg findest du im Kundenkonto unter Meine Testbestellungen.\nKeine Abbuchung und kein Versand.";
 enqueueMail($uid,'order',"NP Nutrition · Testbestellung #$order",$body,"order-$order");
}
