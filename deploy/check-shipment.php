<?php
// Dependency-free checks run during the Docker build (before composer install).
foreach (['Support/OrderStatus', 'Support/DeliveryRegion', 'Support/ShipmentDraft', 'Logistics/CarrierResult', 'Logistics/Carrier', 'Logistics/MockCarrier', 'Logistics/NullCarrier', 'Logistics/ShipmentState'] as $file) {
    require __DIR__.'/../app/'.$file.'.php';
}

use App\Logistics\{CarrierResult, MockCarrier, NullCarrier, ShipmentState};
use App\Support\{OrderStatus, ShipmentDraft};

$checks = 0;
$assert = function (bool $ok, string $message) use (&$checks) {
    if (!$ok) { throw new RuntimeException($message); }
    $checks++;
};
$throws = function (callable $fn, string $message) use ($assert) {
    try { $fn(); } catch (\DomainException $e) { $assert(true, $message); return; }
    $assert(false, $message);
};

// Order status model (values verified against aimeos-core Order\Item\Base).
$assert(OrderStatus::isOperational(-1, 5), 'Placed COD order (payment authorized) must be operational');
$assert(!OrderStatus::isOperational(-1, -1), 'Unfinished checkout must not be operational');
$assert(!OrderStatus::isOperational(0, 5), 'Deleted order must not be operational');
$assert(OrderStatus::isOperational(4, 5), 'Delivered order must be operational');
$assert(OrderStatus::deliveryLabel(-1, 5) === 'طلب جديد', 'New order label');
$assert(OrderStatus::canMerchantSet(-1, 5, 2), 'Merchant may move a new order to preparing');
$assert(!OrderStatus::canMerchantSet(-1, -1, 2), 'Merchant may not touch unfinished checkouts');
$assert(!OrderStatus::canMerchantSet(1, 5, 0), 'Merchant may not delete via delivery status');

$site = (object) ['siteid' => '1.', 'code' => 'demo'];
$order = (object) ['siteid' => '1.', 'id' => 42, 'statusdelivery' => 1, 'currencyid' => 'ILS', 'price' => '178.00', 'costs' => '20.00', 'rebate' => '0.00', 'tax' => '0.0000', 'taxflag' => 1, 'statuspayment' => 5, 'comment' => ''];
$address = (object) ['type' => 'payment', 'countryid' => 'PS', 'state' => 'NAB', 'mobile' => '0500000000', 'telephone' => '', 'firstname' => 'Test', 'lastname' => 'Order', 'city' => 'Nablus', 'address1' => 'Test', 'address2' => '', 'address3' => ''];
$product = (object) ['prodcode' => 'demo', 'name' => 'Demo', 'quantity' => 2];
$cod = [(object) ['type' => 'payment', 'code' => 'mawkeb-cod'], (object) ['type' => 'delivery', 'code' => 'mawkeb-westbank']];

$draft = ShipmentDraft::make($site, $order, [$address], [$product], $cod);
$assert($draft['recipient']['region'] === 'mawkeb-westbank', 'Region mapping');
$assert($draft['reference'] === 'mawkeb:demo:42', 'Stable reference');
$assert($draft['cod_amount'] === '198.00', 'COD = products 178 + delivery 20');
$assert($draft['dispatch_status'] === 'draft_only', 'Draft is never marked dispatched');
$assert(ShipmentDraft::make($site, $order, [$address], [$product])['cod_amount'] === null, 'Unknown payment method gives no COD amount');

$net = clone $order; $net->taxflag = 0; $net->tax = '27.3400';
$assert(ShipmentDraft::codAmount($net, $cod) === '225.34', 'Net prices add stored tax');
$paid = clone $order; $paid->statuspayment = 6;
$assert(ShipmentDraft::codAmount($paid, $cod) === '0.00', 'Already collected order has nothing to collect');
$cents = clone $order; $cents->price = '0.10'; $cents->costs = '0.20';
$assert(ShipmentDraft::codAmount($cents, $cod) === '0.30', 'No float drift');

$new = clone $order; $new->statusdelivery = -1;
$assert(ShipmentDraft::eligible($new), 'New placed order may be prepared');
$unfinished = clone $new; $unfinished->statuspayment = -1;
$assert(!ShipmentDraft::eligible($unfinished), 'Unfinished checkout may not be prepared');
$sent = clone $order; $sent->statusdelivery = 3;
$assert(!ShipmentDraft::eligible($sent), 'Dispatched order may not be prepared again');

$other = clone $site; $other->siteid = '2.';
$throws(fn () => ShipmentDraft::make($other, $order, [$address], [$product], $cod), 'Tenant isolation');
$invalid = clone $address; $invalid->state = 'HAIFA';
$throws(fn () => ShipmentDraft::make($site, $order, [$invalid], [$product], $cod), 'Invalid address rejected');
$canceled = clone $order; $canceled->statuspayment = 1;
$throws(fn () => ShipmentDraft::make($site, $canceled, [$address], [$product], $cod), 'Canceled order rejected');

// Outbox state machine and retry policy.
$assert(ShipmentState::backoff(1) === 60 && ShipmentState::backoff(3) === 240, 'Exponential backoff');
$assert(ShipmentState::backoff(30) === 21600, 'Backoff capped at 6h');
$assert(ShipmentState::backoff(1, 900) === 900, 'Retry-After honoured');
$assert(ShipmentState::after(CarrierResult::temporary('x'), 2, 8) === [ShipmentState::RETRY, 120], 'Temporary failure is retried');
$assert(ShipmentState::after(CarrierResult::temporary('x'), 8, 8)[0] === ShipmentState::FAILED, 'Retries are bounded');
$assert(ShipmentState::after(CarrierResult::rejected('x'), 1, 8)[0] === ShipmentState::FAILED, 'Rejection is not retried');
$assert(ShipmentState::after(CarrierResult::confirmed('T1'), 1, 8)[0] === ShipmentState::SUBMITTED, 'Confirmation marks submitted');
try { CarrierResult::confirmed(''); $assert(false, 'Confirmation without tracking ID'); } catch (\InvalidArgumentException $e) { $checks++; }

$mock = new MockCarrier();
$first = $mock->submit($draft, []);
$second = $mock->submit($draft, []);
$assert($first->ok && $first->trackingId === $second->trackingId && $mock->createdCount() === 1, 'Mock carrier is idempotent per reference');
$timeout = $draft; $timeout['recipient']['city'] = 'MOCK-TIMEOUT';
$assert($mock->submit($timeout, [])->retryable, 'Mock timeout is retryable');
$assert(!(new NullCarrier())->configured(), 'No carrier is configured by default');

echo "MAWKEB shipment and order status checks passed ({$checks})\n";
