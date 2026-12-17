<?php
declare(strict_types=1);
// Plesk CLI, next to live-account.php. Only aggregate values leave the database.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');
$step='Backend laden';
try{
 if(!is_file(__DIR__.'/live-account.php'))throw new RuntimeException();
 require_once __DIR__.'/live-account.php';
 $step='Verbindung';
 $config=liveAccountConfig();
 if(!$config)throw new RuntimeException();
 $db=liveAccountConnection($config);
 $db->exec('SET TRANSACTION READ ONLY');
 $db->beginTransaction();
 if($db->query('SELECT DATABASE()')->fetchColumn()!==$config['database'])throw new RuntimeException();
 $step='Katalog';
 $count=fn(string $sql)=>(int)$db->query($sql)->fetchColumn();
 $live=$count('SELECT COUNT(*) FROM np_live_products');
 $release=$count('SELECT COUNT(*) FROM np_live_catalog_release');
 $lines=["NP KATALOG | nur gelesen","Verkauf: $live | Katalogfreigaben: $release"];
 $step='Entwürfe';
 $row=$db->query("SELECT COUNT(*) AS n,
 SUM(CASE WHEN gross_cents IS NULL OR gross_cents<=0 THEN 1 ELSE 0 END) AS price,
 SUM(CASE WHEN tax_bps IS NULL THEN 1 ELSE 0 END) AS tax,
 SUM(CASE WHEN planned_stock IS NULL THEN 1 ELSE 0 END) AS missing,
 SUM(CASE WHEN planned_stock>0 THEN 1 ELSE 0 END) AS positive,
 SUM(CASE WHEN information_draft_json IS NULL OR TRIM(information_draft_json) IN ('','{}','[]','null') THEN 1 ELSE 0 END) AS info,
 SUM(CASE WHEN TRIM(COALESCE(sku,''))='' THEN 1 ELSE 0 END) AS missing_sku
 FROM np_live_new_product_drafts")->fetch(PDO::FETCH_ASSOC);
 $r=array_map('intval',$row);
 $lines[]="Entwürfe: {$r['n']} | Ohne Preis: {$r['price']} | Ohne Steuersatz: {$r['tax']} | Ohne SKU: {$r['missing_sku']}";
 $lines[]="Planbestand positiv: {$r['positive']} | Unbekannt: {$r['missing']} | Ohne Infotextdaten: {$r['info']}";
 $step='Prüfungen';
 $reviews=$db->query("SELECT r.decision, COUNT(DISTINCT r.product_id) AS n
 FROM np_live_product_draft_reviews r JOIN np_live_new_product_drafts d ON r.product_id=d.id AND r.draft_revision=d.draft_revision
 WHERE r.draft_kind='new' GROUP BY r.decision")->fetchAll(PDO::FETCH_ASSOC);
 $stats=[];
 foreach($reviews as $v)$stats[]=(preg_match('/^[a-zA-Z_-]{1,28}$/D',$v['decision']??'')?$v['decision']:'andere').' '.(int)$v['n'];
 $lines[]='Prüfungen zur aktuellen Revision: '.($stats?implode(', ',$stats):'keine');
 $refs=$count("SELECT COUNT(DISTINCT d.id) FROM np_live_new_product_drafts d JOIN np_live_product_draft_reviews r ON d.id=r.product_id AND d.draft_revision=r.draft_revision WHERE r.draft_kind='new' AND TRIM(COALESCE(r.commercial_reference,''))<>''");
 $published=$count("SELECT COUNT(DISTINCT product_id) FROM np_live_product_publications WHERE draft_kind='new'");
 $lines[]="Mit betrieblicher Referenz: $refs | Publikationsdatensätze: $published";
 $db->rollBack();
 echo implode(PHP_EOL,$lines).PHP_EOL;
}catch(Throwable){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 fwrite(STDERR,"Prüfung unvollständig bei $step. Keine Freigabe.\n");exit(1);
}
