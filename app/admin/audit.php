<?php
declare(strict_types=1);
// Versanddienstleister mit Tracking-Link. Links vor dem Livegang einmal gegen echte Sendungen prüfen.
const SHIPPING_CARRIERS=[
 'DHL'=>'https://www.dhl.de/de/privatkunden/pakete-empfangen/verfolgen.html?piececode=%s',
 'DPD'=>'https://tracking.dpd.de/parcelstatus?query=%s&locale=de_DE',
 'GLS'=>'https://gls-group.com/DE/de/paketverfolgung?match=%s',
];
function adminSchema():void {
 if(mysqlDatabase())return;
 global $db;
 $db->exec("CREATE TABLE IF NOT EXISTS audit_log(
  id INTEGER PRIMARY KEY AUTOINCREMENT, at TEXT NOT NULL, actor TEXT NOT NULL,
  action TEXT NOT NULL, target TEXT NOT NULL, detail TEXT NOT NULL)");
 $db->exec("CREATE TABLE IF NOT EXISTS shipments(
  order_id INTEGER PRIMARY KEY, carrier TEXT NOT NULL CHECK(carrier IN ('DHL','DPD','GLS')),
  tracking TEXT NOT NULL, shipped_at TEXT NOT NULL)");
}
// Schreibt einen Eintrag ins Admin-Protokoll. Keine Passwörter, Codes oder Schlüssel übergeben.
// strict=true: Fehler brechen die umgebende Transaktion ab (Änderung ohne Protokoll ist nicht erlaubt).
function auditLog(string $action,string $target='',string $detail='',bool $strict=false):void {
 try{
  query('INSERT INTO audit_log(at,actor,action,target,detail) VALUES(?,?,?,?,?)',
   [gmdate('Y-m-d H:i:s'),'admin',mb_substr($action,0,40),mb_substr($target,0,80),mb_substr($detail,0,500)]);
 }catch(Throwable $e){if($strict)throw $e;}
}
function auditEntries(int $limit=200):array {
 return query('SELECT id,at,actor,action,target,detail FROM audit_log ORDER BY id DESC LIMIT '.max(1,min(1000,$limit)))->fetchAll();
}
function shippingTracking(string $raw):string {
 $value=strtoupper(preg_replace('/[\s-]+/','',$raw));
 return preg_match('/^[A-Z0-9]{8,30}$/D',$value)?$value:'';
}
function shippingUrl(string $carrier,string $tracking):string {
 return isset(SHIPPING_CARRIERS[$carrier])?sprintf(SHIPPING_CARRIERS[$carrier],rawurlencode($tracking)):'';
}
function shipmentFor(int $orderId):?array {
 $row=query('SELECT carrier,tracking,shipped_at FROM shipments WHERE order_id=?',[$orderId])->fetch();
 return $row?:null;
}
