<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
try{boot(false);}catch(Throwable){fwrite(STDERR,"Shop-Datenbank nicht erreichbar.\n");exit(1);}
$messages=query("SELECT o.*,u.email FROM outbox o JOIN users u ON u.id=o.uid WHERE kind='order' OR created>? ORDER BY o.id DESC LIMIT 10",[time()-900])->fetchAll();
if(!$messages)exit("Keine aktuellen Testnachrichten.\n");
foreach(array_reverse($messages) as $m)echo "\n------------------------------------------\n".$m['subject']."\nAn: ".$m['email']."\n\n".$m['body']."\n";
