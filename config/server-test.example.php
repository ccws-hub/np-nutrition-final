<?php
// Copy to config/local.php on Plesk only. Never commit actual credentials.
return [
 'smtp'=>[
  'enabled'=>false,
  'host'=>'',
  'port'=>465,
  'user'=>'',
  'password'=>'',
  'from'=>'',
  'recipient'=>'',
 ],
 'stripe'=>[
  'mode'=>'simulation',
  'key'=>'',
  'webhook'=>'',
 ],
];
