<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
ini_set('display_errors','0');
$root=dirname(__DIR__);
require $root.'/app/shared/server-config.php';
$mode=$argv[1]??'--check';
if(!in_array($mode,['--check','--init'],true)){fwrite(STDERR,"Optionen: --check oder --init\n");exit(1);}
echo "NP Nutrition | MariaDB Vorbereitung | Sandbox\n";
if(!extension_loaded('pdo_mysql')){fwrite(STDERR,"PDO MySQL: FEHLT\n");exit(1);}
echo "PDO MySQL: OK\n";
$c=serverSettings()['database']??[];
if(!is_array($c)){fwrite(STDERR,"database-Abschnitt fehlt.\n");exit(1);}
foreach(['host','name','user','password'] as $k){
 if(!is_string($c[$k]??null)||trim($c[$k])===''){fwrite(STDERR,"database.".$k.": FEHLT\n");exit(1);}
}
if(!preg_match('/^[a-zA-Z0-9.:-]+$/D',$c['host'])||!preg_match('/^[a-zA-Z0-9_-]+$/D',$c['name'])||!is_int($c['port']??null)||$c['port']<1||$c['port']>65535){
 fwrite(STDERR,"Datenbankname, Host oder Port ungueltig.\n");exit(1);
}
try{
 $db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['name'].';charset=utf8mb4',$c['user'],$c['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
 echo "MariaDB Verbindung: OK\n";
}catch(PDOException $e){
 // Report only numeric error codes and fixed guidance, never raw exception text or secrets.
 $native=(int)($e->errorInfo[1]??(is_numeric($e->getCode())?$e->getCode():0));
 if(!$native&&preg_match('/SQLSTATE\[[A-Z0-9]{5}\]\s*\[(\d+)\]/',$e->getMessage(),$m))$native=(int)$m[1];
 $hint=match($native){
  1045,1698=>'Anmeldung abgelehnt: Benutzer, Passwort und erlaubten Verbindungs-Host in Plesk pruefen.',
  1044,1142=>'Berechtigung fehlt: Datenbankbenutzer der richtigen Datenbank zuordnen.',
  1049=>'Datenbankname nicht gefunden.',
  2002,2003=>'Verbindung oder Unix-Socket nicht erreichbar. Bei localhost testweise 127.0.0.1 verwenden.',
  2005=>'Datenbank-Hostname nicht aufloesbar.',
  default=>'Datenbankserver und Benutzerzuordnung in Plesk pruefen.'
 };
 fwrite(STDERR,"MariaDB Verbindung: FEHLER | Treibercode: ".$native." | ".$hint."\n");exit(1);
}catch(Throwable){
 fwrite(STDERR,"MariaDB Verbindung: FEHLER | Treiber oder Konfiguration pruefen.\n");exit(1);
}
$defs=[
 'np_meta'=>"CREATE TABLE np_meta (meta_key VARCHAR(64) PRIMARY KEY, meta_value VARCHAR(255) NOT NULL)",
 'np_write_lock'=>"CREATE TABLE np_write_lock (id INT PRIMARY KEY)",
 'users'=>"CREATE TABLE users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(254) NOT NULL UNIQUE,name VARCHAR(80) NOT NULL,hash VARCHAR(255) NOT NULL)",
 'identities'=>"CREATE TABLE identities (uid BIGINT UNSIGNED PRIMARY KEY,verified TINYINT NOT NULL DEFAULT 0,revision INT NOT NULL DEFAULT 1)",
 'codes'=>"CREATE TABLE codes (uid BIGINT UNSIGNED NOT NULL,purpose VARCHAR(16) NOT NULL,digest VARCHAR(255) NOT NULL,issued BIGINT NOT NULL,attempts INT NOT NULL,PRIMARY KEY(uid,purpose))",
 'limits'=>"CREATE TABLE limits (bucket CHAR(64) PRIMARY KEY,started BIGINT NOT NULL,hits INT NOT NULL)",
 'orders'=>"CREATE TABLE orders (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,uid BIGINT UNSIGNED NOT NULL,placed VARCHAR(16) NOT NULL,summary LONGTEXT NOT NULL,nonce VARCHAR(64) NOT NULL UNIQUE,INDEX(uid))",
 'outbox'=>"CREATE TABLE outbox (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,uid BIGINT UNSIGNED NOT NULL,kind VARCHAR(16) NOT NULL,subject VARCHAR(255) NOT NULL,body LONGTEXT NOT NULL,created BIGINT NOT NULL,`reference` VARCHAR(128) UNIQUE,delivered BIGINT NULL,INDEX(uid),INDEX(delivered,created))",
 'inventory'=>"CREATE TABLE inventory (sku VARCHAR(191) PRIMARY KEY,price INT NOT NULL CHECK(price>=0),quantity INT NOT NULL CHECK(quantity>=0),held INT NOT NULL DEFAULT 0 CHECK(held>=0 AND held<=quantity),version INT NOT NULL DEFAULT 0)",
 'reservations'=>"CREATE TABLE reservations (nonce VARCHAR(64) PRIMARY KEY,uid BIGINT UNSIGNED NOT NULL,summary LONGTEXT NOT NULL,state VARCHAR(16) NOT NULL CHECK(state IN ('held','sold','released')))",
 'fulfillment'=>"CREATE TABLE fulfillment (order_id BIGINT UNSIGNED PRIMARY KEY,stage VARCHAR(16) NOT NULL CHECK(stage IN ('new','packed','sent')))",
 'invoices'=>"CREATE TABLE invoices (order_id BIGINT UNSIGNED PRIMARY KEY,series CHAR(2) NOT NULL CHECK(series IN ('RE','TE')),inv_year INT NOT NULL,inv_seq INT NOT NULL,number VARCHAR(24) NOT NULL UNIQUE,issued VARCHAR(16) NOT NULL,data LONGTEXT NOT NULL,UNIQUE KEY series_year_seq (series,inv_year,inv_seq))",
 'audit_log'=>"CREATE TABLE audit_log (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,at VARCHAR(19) NOT NULL,actor VARCHAR(40) NOT NULL,action VARCHAR(40) NOT NULL,target VARCHAR(80) NOT NULL,detail VARCHAR(500) NOT NULL,KEY audit_at (at))",
 'shipments'=>"CREATE TABLE shipments (order_id BIGINT UNSIGNED PRIMARY KEY,carrier VARCHAR(3) NOT NULL CHECK(carrier IN ('DHL','DPD','GLS')),tracking VARCHAR(30) NOT NULL,shipped_at VARCHAR(19) NOT NULL)",
 'attempts'=>"CREATE TABLE attempts (nonce VARCHAR(64) PRIMARY KEY,uid BIGINT UNSIGNED NOT NULL,summary LONGTEXT NOT NULL,sid VARCHAR(255) UNIQUE)"
];
try{
 $tables=$db->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_COLUMN);
 if(!$tables){
  echo "Zieldatenbank: leer\n";
  if($mode==='--check'){echo "Bereit zur Initialisierung mit --init.\n";exit;}
  $items=json_decode(file_get_contents($root.'/data/catalog/products.json'),true,512,JSON_THROW_ON_ERROR);
  $rows=[];
  foreach($items as $sku=>$p){
   if($p['kind']==='variable')continue;
   $price=$p['price']??0;
   if(!is_string($sku)||strlen($sku)>191||!is_int($price)||$price<0)throw new RuntimeException('Invalid catalog');
   $rows[]=[$sku,$price,$price>0?25:0];
  }
  foreach($defs as $sql)$db->exec($sql.' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
  $db->beginTransaction();
  $insert=$db->prepare('INSERT INTO inventory(sku,price,quantity) VALUES(?,?,?)');
  foreach($rows as $row)$insert->execute($row);
  $db->exec("INSERT INTO np_write_lock VALUES(1)");
  $db->exec("INSERT INTO np_meta VALUES('schema','np-sandbox-v1')");
  $db->commit();
  echo "MariaDB Tabellen: ".count($defs)." erstellt\n";
 }else{
  $missing=array_diff(array_keys($defs),$tables);$extra=array_diff($tables,array_keys($defs),['reviews']);
  if($missing||$extra||$db->query("SELECT meta_value FROM np_meta WHERE meta_key='schema'")->fetchColumn()!=='np-sandbox-v1'){
   fwrite(STDERR,"Zieldatenbank nicht leer oder fremdes/unvollstaendiges Schema. Keine Aenderung. Separate leere Datenbank verwenden.\n");exit(2);
  }
  echo "MariaDB Schema: vorhanden | Keine Tabellen ueberschrieben\n";
 }
 foreach(['users','orders','outbox','inventory','reservations','fulfillment','invoices','audit_log','shipments','attempts'] as $table){
  echo $table.': '.$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn().PHP_EOL;
 }
 echo "MariaDB Schema: OK | Testbestand, keine Istbestaende\n";
 echo 'Shop-Anbindung laut Konfiguration: '.(($c['driver']??'sqlite')==='mysql'?'MariaDB':'SQLite').' | Keine Umschaltung, keine Kundendatenmigration'.PHP_EOL;
}catch(Throwable){
 if($db->inTransaction())$db->rollBack();
 fwrite(STDERR,"MariaDB Schema: FEHLER | Berechtigungen, Schema und Serverprotokoll pruefen. Keine automatische Loeschung oder Ueberschreibung.\n");exit(1);
}
