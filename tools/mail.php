<?php
if(PHP_SAPI!=='cli')exit;
$path=dirname(__DIR__).'/storage/preview.sqlite';
if(!is_file($path))exit("Bitte zuerst den Shop starten.\n");
$db=new PDO('sqlite:'.$path);
$messages=$db->query("SELECT o.*,u.email FROM outbox o JOIN users u ON u.id=o.uid WHERE kind='order' OR created>strftime('%s','now')-900 ORDER BY o.id DESC LIMIT 10")->fetchAll();
if(!$messages)exit("Keine aktuellen Testnachrichten.\n");
foreach(array_reverse($messages) as $m)echo "\n------------------------------------------\n".$m['subject']."\nAn: ".$m['email']."\n\n".$m['body']."\n";
