<?php
declare(strict_types=1);
// Fortlaufende Rechnungsnummern und PDF-Rechnung. Serie RE = echte Rechnung, TE = Testrechnung ohne steuerliche Wirkung.
require_once __DIR__.'/receipt.php';
function invoiceSchema():void {
 if(mysqlDatabase())return;
 global $db;
 $db->exec("CREATE TABLE IF NOT EXISTS invoices(
  order_id INTEGER PRIMARY KEY, series TEXT NOT NULL CHECK(series IN ('RE','TE')),
  inv_year INTEGER NOT NULL, inv_seq INTEGER NOT NULL, number TEXT NOT NULL UNIQUE,
  issued TEXT NOT NULL, data TEXT NOT NULL, UNIQUE(series,inv_year,inv_seq))");
}
function invoiceMoney(int $cents):string {return number_format($cents/100,2,',','.').' €';}
function invoiceCountry(string $code):string {return ['DE'=>'Deutschland'][$code]??$code;}
// Baut den unveränderlichen Rechnungsinhalt aus der Bestellung. Muss innerhalb der Bestell-Transaktion laufen.
function invoiceBuild(string $number,string $series,array $s):array {
 $c=companyInfo();
 $address=is_array($s['address']??null)?$s['address']:null;
 $country=strtoupper((string)($address['country']??'DE'));
 $tax=is_array($s['tax']??null)?$s['tax']:vatBreakdown($s['lines'],(int)($s['shipping']??0),$country);
 $lines=[];
 foreach($s['lines'] as $l){
  $qty=max(1,(int)$l['qty']);
  $lines[]=['name'=>(string)($l['name']??$l['id']),'qty'=>$qty,'unit'=>intdiv((int)$l['total'],$qty),'total'=>(int)$l['total'],
   'rate'=>vatRateFor((string)($l['category']??''),(string)($tax['country']??$country))];
 }
 return ['number'=>$number,'series'=>$series,'test'=>$series==='TE','date'=>date('d.m.Y'),
  'seller'=>array_intersect_key($c,array_flip(['name','brand','street','zip','city','country','managing_director','register_court','register_number','vat_id','phone','email'])),
  'buyer'=>$address,'lines'=>$lines,'shipping'=>(int)($s['shipping']??0),'subtotal'=>(int)($s['subtotal']??array_sum(array_column($s['lines'],'total'))),'total'=>(int)$s['total'],'tax'=>$tax];
}
// Vergibt die nächste Nummer der Serie und speichert den Rechnungsinhalt. Aufruf nur in atomicWrite().
function invoiceIssue(int $orderId,array $s):string {
 $existing=query('SELECT number FROM invoices WHERE order_id=?',[$orderId])->fetchColumn();
 if($existing)return (string)$existing;
 $series=in_array($s['payment']??'',['simulated','stripe-test'],true)?'TE':'RE';
 $year=(int)date('Y');
 $seq=1+(int)query('SELECT COALESCE(MAX(inv_seq),0) FROM invoices WHERE series=? AND inv_year=?',[$series,$year])->fetchColumn();
 $number=sprintf('%s-%d-%06d',$series,$year,$seq);
 $data=invoiceBuild($number,$series,$s);
 query('INSERT INTO invoices(order_id,series,inv_year,inv_seq,number,issued,data) VALUES(?,?,?,?,?,?,?)',
  [$orderId,$series,$year,$seq,$number,$data['date'],json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
 return $number;
}
function invoiceFor(int $orderId):?array {
 $row=query('SELECT data FROM invoices WHERE order_id=?',[$orderId])->fetchColumn();
 return $row?json_decode((string)$row,true,flags:JSON_THROW_ON_ERROR):null;
}
function invoiceWrap(string $text,int $width):array {
 $text=preg_replace('/\s+/u',' ',trim($text));
 preg_match_all('/.{1,'.$width.'}(?:\s+|$)|.{1,'.$width.'}/u',$text,$parts);
 return array_map('trim',$parts[0])?:[''];
}
function invoicePdf(array $inv,int $orderId):string {
 $ink='0.04 0.08 0.16';$gray='0.35 0.40 0.48';$red='0.75 0.10 0.10';
 $rows=[];
 foreach($inv['lines'] as $i=>$l){
  foreach(invoiceWrap($l['name'],52) as $k=>$part)
   $rows[]=[$k?'':(string)($i+1),$part,$k?'':(string)$l['qty'],$k?'':invoiceMoney($l['unit']),$k?'':ratePercent($l['rate']),$k?'':invoiceMoney($l['total'])];
 }
 $pages=array_chunk($rows,20)?:[[]];
 $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',
  3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
  4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
 $sel=$inv['seller'];$kids=[];
 foreach($pages as $p=>$page){
  $content='';
  $draw=function($x,$y,$size,$str,$bold=false,$color=null)use(&$content,$ink){
   $color??=$ink;$content.="$color rg BT /".($bold?'B':'R')." $size Tf $x $y Td ".pdfString((string)$str)." Tj ET\n";
  };
  $right=function($xr,$y,$size,$str,$bold=false,$color=null)use($draw){
   $draw($xr-strlen((string)$str)*$size*($bold?0.55:0.5),$y,$size,$str,$bold,$color);
  };
  $draw(42,790,16,$sel['name'],true);
  $draw(42,775,9,$sel['brand'],false,$gray);
  if($inv['test'])$draw(330,790,10,'TESTRECHNUNG – KEIN STEUERBELEG',true,$red);
  $draw(42,712,7,$sel['name'].' · '.$sel['street'].' · '.$sel['zip'].' '.$sel['city'],false,$gray);
  $b=$inv['buyer']??null;$y=698;
  foreach($b?array_filter([$b['name']??'',$b['street']??'',trim(($b['zip']??'').' '.($b['city']??'')),invoiceCountry((string)($b['country']??'DE'))]):['(Anschrift nicht gespeichert)'] as $line){$draw(42,$y,10,$line);$y-=14;}
  $meta=[['Rechnungsnummer',$inv['number']],['Rechnungsdatum',$inv['date']],['Leistungsdatum',$inv['date']],['Bestellnummer','#'.$orderId]];
  $y=698;foreach($meta as [$k,$v]){$draw(350,$y,9,$k,false,$gray);$draw(450,$y,9,$v,true);$y-=14;}
  $draw(42,630,22,'Rechnung',true);
  $content.="$ink rg 42 590 511 20 re f\n";
  foreach([[48,'Pos.'],[78,'Bezeichnung'],[318,'Menge'],[368,'Einzelpreis'],[438,'USt'],[490,'Gesamt']] as [$x,$label])$draw($x,596,8,$label,true,'1 1 1');
  $y=574;
  foreach($page as [$pos,$title,$qty,$unit,$rate,$total]){
   $draw(48,$y,8,$pos);$draw(78,$y,8,$title);$draw(326,$y,8,$qty);$draw(368,$y,8,$unit);$draw(438,$y,8,$rate);$draw(490,$y,8,$total,true);$y-=14;
  }
  if($p===count($pages)-1){
   $y-=12;$content.="0.8 0.82 0.86 rg 300 $y 253 0.6 re f\n";$y-=16;
   $draw(310,$y,9,'Warenwert (brutto)');$right(553,$y,9,invoiceMoney($inv['subtotal']));$y-=14;
   $draw(310,$y,9,'Versandkosten (brutto)');$right(553,$y,9,invoiceMoney($inv['shipping']));$y-=18;
   foreach($inv['tax']['groups'] as $g){
    $draw(310,$y,8,'Nettobetrag '.ratePercent($g['rate']),false,$gray);$right(553,$y,8,invoiceMoney($g['net']),false,$gray);$y-=12;
    $draw(310,$y,8,'Umsatzsteuer '.ratePercent($g['rate']),false,$gray);$right(553,$y,8,invoiceMoney($g['vat']),false,$gray);$y-=14;
   }
   $content.="$ink rg 300 ".($y-4)." 253 0.8 re f\n";$y-=18;
   $draw(310,$y,12,'Gesamtbetrag',true);$right(553,$y,12,invoiceMoney($inv['total']),true);$y-=24;
   $draw(42,$y,8,'Alle Preise enthalten die gesetzliche Umsatzsteuer.',false,$gray);
   if($inv['test'])$draw(42,$y-12,8,'Testrechnung ohne steuerliche Wirkung. Keine Zahlungsaufforderung.',true,$red);
  }
  $content.="0.8 0.82 0.86 rg 42 82 511 0.6 re f\n";
  $draw(42,70,7,$sel['name'].' · '.$sel['street'].' · '.$sel['zip'].' '.$sel['city'].' · Geschäftsführer: '.$sel['managing_director'],false,$gray);
  $draw(42,60,7,trim(($sel['register_court']!==''?$sel['register_court'].', ':'').$sel['register_number']).($sel['vat_id']!==''?' · USt-IdNr.: '.$sel['vat_id']:''),false,$gray);
  $draw(42,50,7,'Tel.: '.$sel['phone'].' · E-Mail: '.$sel['email'],false,$gray);
  $draw(500,50,7,'Seite '.($p+1).' / '.count($pages),false,$gray);
  $id=5+$p*2;$next=$id+1;$kids[]="$id 0 R";
  $objects[$id]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /R 3 0 R /B 4 0 R >> >> /Contents $next 0 R >>";
  $objects[$next]="<< /Length ".strlen($content)." >>\nstream\n".$content."endstream";
 }
 $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';
 $pdf="%PDF-1.4\n";$index="0000000000 65535 f \n";
 foreach($objects as $id=>$text){$index.=sprintf("%010d 00000 n \n",strlen($pdf));$pdf.="$id 0 obj\n$text\nendobj\n";}
 $size=count($objects)+1;
 return $pdf."xref\n0 $size\n".$index."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
}
