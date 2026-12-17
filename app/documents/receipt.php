<?php
declare(strict_types=1);
// A4 proof for local test orders. No external fonts or network calls.
function pdfString(string $text):string {
 $text=str_replace(["\r","\n","\t"],' ',$text);
 $encoded='';
 foreach(preg_split('//u',$text,-1,PREG_SPLIT_NO_EMPTY) as $ch){
  if($ch==='€')$encoded.="\x80";
  elseif($ch==='–')$encoded.="\x96";
  elseif(strlen($ch)===1)$encoded.=$ch;
  elseif(in_array(ord($ch[0]),[194,195],true))$encoded.=chr((ord($ch[0])-194)*64+ord($ch[1]));
  else $encoded.='?';
 }
 return '<'.bin2hex($encoded).'>';
}
function receiptPdf(array $order,array $s):string {
 $rows=[];
 foreach($s['lines'] as $line){
  $name=preg_replace('/\s+/u',' ',trim($line['name']));
  preg_match_all('/.{1,55}(?:\s+|$)|.{1,55}/u',$name,$parts);
  foreach($parts[0] as $i=>$part)$rows[]=[$part,$i?'':(string)$line['qty'],$i?'':eur($line['total'])];
 }
 $pages=array_chunk($rows,21);
 $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',
 3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
 4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
 $kids=[];
 foreach($pages as $i=>$page){
  $ink='0.04 0.08 0.16';$blue='0.09 0.30 0.94';$gray='0.3 0.36 0.45';
  $content="$blue rg 0 834 595 8 re f\n";
  $draw=function($x,$y,$size,$str,$bold=false,$color=null)use(&$content,$ink){
   $font=$bold?'B':'R';$color??=$ink;
   $content.="$color rg BT /$font $size Tf $x $y Td ".pdfString((string)$str)." Tj ET\n";
  };
  $draw(42,778,19,'NP Nutrition',true);
  $draw(441,780,10,'TESTBETRIEB',true,$blue);
  $draw(42,706,30,'Bestellbeleg',true);
  $draw(42,676,12,'Testbestellung #'.$order['id'].'    /    '.$order['placed'],false,$gray);
  $draw(42,646,11,$s['payment']==='stripe-test'?'Stripe-Testzahlung':'Simulierte Zahlung',true,$blue);
  $content.="$ink rg 42 585 511 32 re f\n";
  foreach([[54,'PRODUKT'],[374,'STÜCK'],[449,'BETRAG']] as [$x,$label])$draw($x,597,9,$label,true,'1 1 1');
  $y=563;
  foreach($page as [$title,$qty,$total]){
   $draw(54,$y,9,$title);$draw(380,$y,10,$qty);$draw(449,$y,10,$total,true);$y-=18;
  }
  if($i===count($pages)-1){
   $y-=20;
   $content.="0.95 0.96 0.99 rg 42 ".($y-65)." 511 90 re f\n";
   $draw(290,$y,11,'Zwischensumme');$draw(433,$y,11,eur($s['subtotal']));
   $draw(290,$y-20,11,'Versand');$draw(433,$y-20,11,$s['shipping']?eur($s['shipping']):'0,00 €');
   $draw(290,$y-48,14,'Gesamt',true);$draw(433,$y-48,12,eur($s['total']),true,$blue);
  }
  $draw(42,69,11,'Testbeleg · Keine Rechnung',true);
  $draw(42,49,10,'Keine Abbuchung und kein Versand.',false,$gray);
  $draw(492,49,10,($i+1).' / '.count($pages),true);
  $id=5+$i*2;$next=$id+1;$kids[]="$id 0 R";
  $objects[$id]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /R 3 0 R /B 4 0 R >> >> /Contents $next 0 R >>";
  $objects[$next]="<< /Length ".strlen($content)." >>\nstream\n".$content."endstream";
 }
 $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';
 $pdf="%PDF-1.4\n";$index="0000000000 65535 f \n";
 foreach($objects as $id=>$text){
  $index.=sprintf("%010d 00000 n \n",strlen($pdf));
  $pdf.="$id 0 obj\n$text\nendobj\n";
 }
 $size=count($objects)+1;
 return $pdf."xref\n0 $size\n".$index."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
}
