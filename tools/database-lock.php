<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
if(($argv[1]??'')!=='--confirm'){echo "--confirm: MariaDB-Konfiguration nach erfolgreichem Funktionstest gegen stillen SQLite-Rueckfall absichern.\n";exit;}
try{
 if(configuredDatabaseDriver()!=='mysql')throw new RuntimeException();
 $db=openShopDatabase();if(!mysqlDatabase())throw new RuntimeException();
 $file=dirname(__DIR__).'/storage/mysql-active';umask(0077);
 if(file_put_contents($file,"mysql\n",LOCK_EX)!==6)throw new RuntimeException();
 echo "MariaDB aktiv abgesichert. Kein automatischer SQLite-Rueckfall.\n";
}catch(Throwable){fwrite(STDERR,"MariaDB nicht aktiv oder Marker nicht schreibbar.\n");exit(1);}
