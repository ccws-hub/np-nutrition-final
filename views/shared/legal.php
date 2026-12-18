<?php
$docs=['imprint'=>'Impressum','terms'=>'Allgemeine Geschäftsbedingungen','privacy'=>'Datenschutzerklärung','withdrawal'=>'Widerrufsbelehrung'];
$key=is_string($_GET['doc']??null)&&isset($docs[$_GET['doc']])?$_GET['doc']:null;
$company=companyInfo();$missing=companyMissing();
?>
<section class="legalPreview"><h1><?=h($key?$docs[$key]:'Rechtliche Informationen')?></h1>
<?php if($missing):?><p role="note"><strong>Hinweis:</strong> Die Angaben zum Betreiber sind noch nicht vollständig. Diese Seite ist nicht für den Verkauf freigegeben.</p><?php endif?>
<?php if($key):require dirname(__DIR__).'/legal/'.$key.'.php';else:?>
<ul><?php foreach($docs as $k=>$title):?><li><a class="payLink" href="<?=h(url('legal',['doc'=>$k]))?>"><?=h($title)?></a></li><?php endforeach?></ul>
<?php endif?>
<p><a class="payLink" href="/">Zur Startseite</a></p></section>
