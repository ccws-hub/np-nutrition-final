<?php
declare(strict_types=1);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function eur($v){return $v?number_format($v/100,2,',','.').' €':'Preis offen';}
function url($page,$args=[]){return '/?'.http_build_query(['p'=>$page]+$args);}
function go($page,$args=[]){header('Location: '.url($page,$args),true,303);exit;}
function form($action,$id=''){
 echo '<input type="hidden" name="token" value="'.h($_SESSION['token']).'"><input type="hidden" name="action" value="'.h($action).'"><input type="hidden" name="id" value="'.h($id).'">';
}
