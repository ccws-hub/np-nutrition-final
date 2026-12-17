<?php
declare(strict_types=1);
function configuredDatabaseDriver():string {
 $settings=serverSettings();
 $marker=dirname(__DIR__,2).'/storage/mysql-active';
 if(is_file($marker)&&($settings['database']['driver']??null)!=='mysql')throw new RuntimeException('MariaDB active; configuration missing or changed');
 $driver=$settings['database']['driver']??'sqlite';
 if(!in_array($driver,['sqlite','mysql'],true))throw new RuntimeException('Invalid database driver');
 return $driver;
}
function mysqlDatabase():bool {
 return isset($GLOBALS['db']) && $GLOBALS['db'] instanceof PDO && $GLOBALS['db']->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
}
function openShopDatabase(?string $driver=null):PDO {
 $driver??=configuredDatabaseDriver();
 if($driver==='sqlite'){
  $db=new PDO('sqlite:'.dirname(__DIR__,2).'/storage/preview.sqlite');
  $db->exec('PRAGMA busy_timeout=5000');
  return $db;
 }
 if($driver!=='mysql')throw new RuntimeException('Invalid database driver');
 $c=serverSettings()['database']??[];
 foreach(['host','name','user','password'] as $k){
  if(!is_string($c[$k]??null)||$c[$k]==='')throw new RuntimeException('Incomplete database configuration');
 }
 if(!preg_match('/^[a-zA-Z0-9.:-]+$/D',$c['host'])||!preg_match('/^[a-zA-Z0-9_-]+$/D',$c['name'])||!is_int($c['port']??null)||$c['port']<1||$c['port']>65535)throw new RuntimeException('Invalid database configuration');
 $db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['name'].';charset=utf8mb4',$c['user'],$c['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false,PDO::ATTR_TIMEOUT=>5]);
 if($db->query("SELECT meta_value FROM np_meta WHERE meta_key='schema'")->fetchColumn()!=='np-sandbox-v1'||(int)$db->query('SELECT COUNT(*) FROM np_write_lock WHERE id=1')->fetchColumn()!==1)throw new RuntimeException('MariaDB schema not initialized');
 return $db;
}
// All statements below are static application SQL; parameters remain bound separately.
function shopSql(string $sql):string {
 if(!mysqlDatabase())return $sql;
 $sql=str_replace(['INSERT OR IGNORE INTO ','INSERT OR REPLACE INTO ','CAST(? AS INTEGER)'],['INSERT IGNORE INTO ','REPLACE INTO ','CAST(? AS SIGNED)'],$sql);
 return $sql;
}
