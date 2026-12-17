<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
$mode=$argv[1]??'--init';
if(!in_array($mode,['--init','--check'],true)){fwrite(STDERR,"Optionen: --init oder --check\n");exit(1);}
try{
 boot(false);
 if($mode==='--init')$db->exec(reviewSchemaSql(mysqlDatabase()));
 if(!reviewsReady())throw new RuntimeException('Schema missing');
 echo 'Bewertungen: OK | '.(mysqlDatabase()?'MariaDB':'SQLite').' | '.(int)query('SELECT COUNT(*) FROM reviews')->fetchColumn()." Eintraege | Keine bestehenden Daten ueberschrieben.\n";
}catch(Throwable){fwrite(STDERR,"Bewertungen: FEHLER | Aktive Datenbank und Tabellenrechte pruefen.\n");exit(1);}
