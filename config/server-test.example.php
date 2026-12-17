<?php
// Copy to config/local.php on Plesk only. Never commit actual credentials.
return [
 'origin'=>'https://shop.aharimani.de',
 'database'=>[
  'driver'=>'sqlite', // Switch to mysql only after database-verify.php passes.
  'host'=>'localhost',
  'port'=>3306,
  'name'=>'',
  'user'=>'',
  'password'=>'',
 ],
 'smtp'=>[
  'enabled'=>false,
  'host'=>'',
  'port'=>465,
  'user'=>'',
  'password'=>'',
  'from'=>'',
  'recipient'=>'', // Eigenes Testpostfach; keine fremden Empfänger.
  'recipients'=>[], // Optionale zusätzliche autorisierte Testpostfächer.
 ],
 'stripe'=>[
  'mode'=>'simulation',
  'key'=>'',
  'webhook'=>'',
 ],
];
