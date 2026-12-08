<?php
namespace Tests\Unit;

use App\Support\OrderStatus;
use App\Support\ShipmentDraft;
use PHPUnit\Framework\TestCase;

final class OrderStatusTest extends TestCase
{
    public function test_placed_cod_orders_are_operational_before_the_delivery_job(): void
    {
        self::assertTrue(OrderStatus::isOperational(OrderStatus::DELIVERY_UNFINISHED, OrderStatus::PAY_AUTHORIZED));
        self::assertFalse(OrderStatus::isOperational(OrderStatus::DELIVERY_UNFINISHED, OrderStatus::PAY_UNFINISHED));
        self::assertFalse(OrderStatus::isOperational(OrderStatus::DELIVERY_DELETED, OrderStatus::PAY_AUTHORIZED));
    }

    public function test_cod_amount_uses_integer_arithmetic(): void
    {
        $order = (object) ['price' => '178.00', 'costs' => '20.00', 'tax' => '0', 'taxflag' => 1, 'statuspayment' => 5];
        $services = [(object) ['type' => 'payment', 'code' => 'mawkeb-cod']];
        self::assertSame('198.00', ShipmentDraft::codAmount($order, $services));
        self::assertNull(ShipmentDraft::codAmount($order, []));
    }
}
