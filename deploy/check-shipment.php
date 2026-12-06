<?php
require __DIR__.'/../app/Support/DeliveryRegion.php';
require __DIR__.'/../app/Support/ShipmentDraft.php';
$site=(object)['siteid'=>'1.','code'=>'demo'];
$order=(object)['siteid'=>'1.','id'=>42,'statusdelivery'=>1,'currencyid'=>'ILS','price'=>'178.00','costs'=>'20.00','rebate'=>'0.00','statuspayment'=>1];
$address=(object)['type'=>'payment','countryid'=>'PS','state'=>'NAB','mobile'=>'0500000000','telephone'=>'','firstname'=>'Test','lastname'=>'Order','city'=>'Nablus','address1'=>'Test','address2'=>'','address3'=>''];
$product=(object)['prodcode'=>'demo','name'=>'Demo','quantity'=>2];
$draft=\App\Support\ShipmentDraft::make($site,$order,[$address],[$product]);
if($draft['recipient']['region']!=='mawkeb-westbank'||$draft['reference']!=='mawkeb:demo:42'||$draft['cod_amount']!==null||$draft['dispatch_status']!=='draft_only')throw new RuntimeException('Invalid shipment draft');
$other=clone $site;$other->siteid='2.';
try{\App\Support\ShipmentDraft::make($other,$order,[$address],[$product]);throw new RuntimeException('Tenant isolation failed');}catch(\DomainException $e){}
$invalid=clone $address;$invalid->state='HAIFA';
try{\App\Support\ShipmentDraft::make($site,$order,[$invalid],[$product]);throw new RuntimeException('Invalid address accepted');}catch(\DomainException $e){}
echo "MAWKEB shipment draft checks passed\n";
