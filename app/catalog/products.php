<?php
declare(strict_types=1);
function groupOf($id){global $items;return $items[$id]['parent']?:$id;}
function variants($id){global $items,$groups;$g=groupOf($id);return $groups[$g]??($items[$g]['kind']==='simple'?[$g]:[]);}
function available($id){global $items;return isset($items[$id])&&$items[$id]['kind']!=='variable'&&$items[$id]['price']>0;}
function totals(){
 global $config,$items;
 $subtotal=0;$lines=[];
 foreach($_SESSION['cart'] as $id=>$qty){
  if(!isset($items[$id]))continue;
  $x=$items[$id];$total=$x['price']*$qty;
  $lines[]=['id'=>$id,'name'=>$x['name'],'qty'=>$qty,'total'=>$total,'category'=>$x['category']??''];$subtotal+=$total;
 }
 $country=isset(shippingCountries()[$_SESSION['country']??''])?$_SESSION['country']:'DE';
 $shipping=shippingCost($subtotal,$country);
 return ['lines'=>$lines,'subtotal'=>$subtotal,'shipping'=>$shipping,'total'=>$subtotal+$shipping,'country'=>$country,'tax'=>vatBreakdown($lines,$shipping,$country)];
}
