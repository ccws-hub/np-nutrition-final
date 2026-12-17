<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';
$db=new PDO('sqlite::memory:');
mailSchema();accountSchema();
function expectCode(bool $result):void{if(!$result)throw new RuntimeException('Code test failed');}
function createTestCode():string{
 issueCode(1,'verify');
 preg_match('/[0-9]{8}/',query('SELECT body FROM outbox')->fetchColumn(),$m);
 return $m[0];
}
$code=createTestCode();
expectCode(!acceptCode(2,'verify',$code));
expectCode(!acceptCode(1,'reset',$code));
expectCode(acceptCode(1,'verify',$code));
expectCode(!acceptCode(1,'verify',$code));
$code=createTestCode();
query('UPDATE codes SET issued=issued-901');
expectCode(!acceptCode(1,'verify',$code));
$code=createTestCode();
for($i=0;$i<5;$i++)expectCode(!acceptCode(1,'verify','00000000'));
expectCode(!acceptCode(1,'verify',$code));
echo "Code checks OK\n";
