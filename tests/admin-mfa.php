<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/admin/mfa.php';
$secret='12345678901234567890';
foreach([59=>'94287082',1111111109=>'07081804',1111111111=>'14050471',1234567890=>'89005924',2000000000=>'69279037',20000000000=>'65353130'] as $time=>$expected){
 if(adminTotp($secret,intdiv($time,30),8)!==$expected)throw new RuntimeException('RFC 6238 vector failed');
}
if(adminBase32('foobar')!=='MZXW6YTBOI')throw new RuntimeException('Base32 vector failed');
if(adminTotp($secret,1)!=='287082')throw new RuntimeException('Six-digit TOTP failed');
echo "TOTP RFC 6238 and Base32 vectors OK\n";
