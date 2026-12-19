<?php
declare(strict_types=1);
require_once __DIR__.'/shared/helpers.php';
require_once __DIR__.'/shared/server-config.php';
require_once __DIR__.'/shared/database.php';
require_once __DIR__.'/shared/company.php';
require_once __DIR__.'/tax/vat.php';
require_once __DIR__.'/shipping/zones.php';
require_once __DIR__.'/catalog/products.php';
require_once __DIR__.'/catalog/reviews.php';
require_once __DIR__.'/inventory/stock.php';
require_once __DIR__.'/admin/access.php';
require_once __DIR__.'/accounts/security.php';
require_once __DIR__.'/mail/outbox.php';
require_once __DIR__.'/documents/invoice.php';
require_once __DIR__.'/admin/audit.php';
function query($sql,$args=[]){global $db;$st=$db->prepare(shopSql($sql));$st->execute($args);return $st;}
function boot(bool $withSession=true){
 date_default_timezone_set('Europe/Berlin');
 global $items,$groups,$db,$config;
 $config=require dirname(__DIR__).'/config/shop.php';
 $items=json_decode(file_get_contents(dirname(__DIR__).'/data/catalog/products.json'),true,flags:JSON_THROW_ON_ERROR);
 $groups=[];foreach($items as $id=>$item)if($item['parent'])$groups[$item['parent']][]=$id;
 umask(0077);
 $dir=dirname(__DIR__).'/storage';
 if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))throw new RuntimeException();
 $db=openShopDatabase();
 if(!mysqlDatabase()){
 $db->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY,email TEXT UNIQUE,name TEXT,hash TEXT);
 CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY,uid INTEGER,placed TEXT,summary TEXT,nonce TEXT UNIQUE)');
 }
 mailSchema();
 accountSchema();
 invoiceSchema();
 adminSchema();
 inventoryLoad($items);
 if(!$withSession)return;
 session_save_path($dir);
 // Never reuse customer sessions across databases.
 session_name(mysqlDatabase()?'npShopMaria29':'npShop29');
 session_start(['use_strict_mode'=>1,'cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
 $_SESSION+=['cart'=>[],'saved'=>[],'token'=>bin2hex(random_bytes(24)),'uid'=>0];
}
require_once __DIR__.'/checkout/actions.php';
