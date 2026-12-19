<?php
declare(strict_types=1);
function shippingConfig():array {
 static $config=null;
 return $config??=require dirname(__DIR__,2).'/config/shipping.php';
}
function shippingCountries():array {return shippingConfig()['countries'];}
function shippingCountryName(string $code):string {return shippingCountries()[strtoupper($code)]??$code;}
function shippingZoneFor(string $country):?array {
 $country=strtoupper($country);
 foreach(shippingConfig()['zones'] as $zone)if(in_array($country,$zone['countries'],true))return $zone;
 return null;
}
// Versandkosten in Cent. Unbekanntes Land: Deutschland (der Checkout lässt nur Länder aus der Liste zu).
function shippingCost(int $subtotal,string $country='DE'):int {
 if($subtotal<=0)return 0;
 $zone=shippingZoneFor($country)??shippingZoneFor('DE');
 return $subtotal<$zone['free_from']?$zone['price']:0;
}
function shippingFreeFrom(string $country='DE'):int {return (shippingZoneFor($country)??shippingZoneFor('DE'))['free_from'];}
function postalNormalize(string $country,string $zip):string {return strtoupper(preg_replace('/[\s-]+/','',trim($zip)));}
function postalValid(string $country,string $zip):bool {
 $pattern=shippingConfig()['postal'][strtoupper($country)]??null;
 return $pattern!==null&&(bool)preg_match('/^'.$pattern.'$/D',postalNormalize($country,$zip));
}
function shippingConfirmed():bool {return (bool)shippingConfig()['confirmed'];}
