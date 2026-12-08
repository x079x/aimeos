<?php
namespace App\Support;

/**
 * Single source of truth for MAWKEB's reading of Aimeos order statuses.
 *
 * Values mirror \Aimeos\MShop\Order\Item\Base (verified against aimeos-core):
 *   delivery: STAT_UNFINISHED=-1, STAT_DELETED=0, STAT_PENDING=1, STAT_PROGRESS=2,
 *             STAT_DISPATCHED=3, STAT_DELIVERED=4, STAT_LOST=5, STAT_REFUSED=6, STAT_RETURNED=7
 *   payment:  PAY_UNFINISHED=-1, PAY_DELETED=0, PAY_CANCELED=1, PAY_REFUSED=2, PAY_REFUND=3,
 *             PAY_PENDING=4, PAY_AUTHORIZED=5, PAY_RECEIVED=6, PAY_TRANSFERRED=7
 *
 * A Cash-on-Delivery order is "placed" once the PostPay provider marks payment as
 * authorized (5). Its delivery status stays -1 until the Aimeos job
 * "order/service/delivery" runs and the Standard delivery provider sets it to 1.
 * Such orders are real customer orders and must be visible to the merchant.
 *
 * This class is dependency-free so it can be checked during the Docker build.
 */
final class OrderStatus
{
    public const DELIVERY_UNFINISHED = -1;
    public const DELIVERY_DELETED = 0;
    public const DELIVERY_PENDING = 1;
    public const DELIVERY_PROGRESS = 2;
    public const DELIVERY_DISPATCHED = 3;
    public const DELIVERY_DELIVERED = 4;
    public const DELIVERY_LOST = 5;
    public const DELIVERY_REFUSED = 6;
    public const DELIVERY_RETURNED = 7;

    public const PAY_UNFINISHED = -1;
    public const PAY_DELETED = 0;
    public const PAY_CANCELED = 1;
    public const PAY_REFUSED = 2;
    public const PAY_REFUND = 3;
    public const PAY_PENDING = 4;
    public const PAY_AUTHORIZED = 5;
    public const PAY_RECEIVED = 6;
    public const PAY_TRANSFERRED = 7;

    /** Pseudo filter value for "placed, waiting for automatic processing". */
    public const FILTER_NEW = 'new';

    public const DELIVERY_LABELS = [
        self::DELIVERY_PENDING => 'قيد الانتظار',
        self::DELIVERY_PROGRESS => 'قيد التجهيز',
        self::DELIVERY_DISPATCHED => 'تم الإرسال',
        self::DELIVERY_DELIVERED => 'تم التسليم',
        self::DELIVERY_LOST => 'مفقود',
        self::DELIVERY_REFUSED => 'مرفوض',
        self::DELIVERY_RETURNED => 'مرتجع',
    ];

    public const PAYMENT_LABELS = [
        self::PAY_UNFINISHED => 'غير مكتمل',
        self::PAY_DELETED => 'محذوف',
        self::PAY_CANCELED => 'ملغي',
        self::PAY_REFUSED => 'مرفوض',
        self::PAY_REFUND => 'مسترد',
        self::PAY_PENDING => 'بانتظار الدفع',
        self::PAY_AUTHORIZED => 'بانتظار التحصيل',
        self::PAY_RECEIVED => 'تم التحصيل',
        self::PAY_TRANSFERRED => 'تم التحويل',
    ];

    /** True if the order was actually placed by a customer and is not deleted. */
    public static function isOperational(int $delivery, int $payment): bool
    {
        if ($delivery >= self::DELIVERY_PENDING) {
            return true;
        }
        // Placed orders, including ones the merchant cancelled after they were placed.
        return $delivery === self::DELIVERY_UNFINISHED && ($payment >= self::PAY_PENDING || $payment === self::PAY_CANCELED);
    }

    /** True if placed but not yet picked up by the Aimeos delivery job. */
    public static function isNew(int $delivery, int $payment): bool
    {
        return $delivery === self::DELIVERY_UNFINISHED && $payment >= self::PAY_PENDING;
    }

    /** CSS badge key for an order. */
    public static function badge(int $delivery, int $payment): string
    {
        if (self::isCanceled($payment)) { return 'draft'; }
        if (self::isNew($delivery, $payment)) { return 'new'; }
        return [1 => 'pending', 2 => 'progress', 3 => 'dispatched', 4 => 'delivered'][$delivery] ?? 'bad';
    }

    public static function deliveryLabel(int $delivery, int $payment): string
    {
        if (self::isCanceled($payment)) {
            return 'ملغي';
        }
        if (self::isNew($delivery, $payment)) {
            return 'طلب جديد';
        }
        return self::DELIVERY_LABELS[$delivery] ?? ($delivery === self::DELIVERY_DELETED ? 'محذوف' : 'غير مكتمل');
    }

    public static function paymentLabel(int $payment): string
    {
        return self::PAYMENT_LABELS[$payment] ?? 'غير معروف';
    }

    public static function isCanceled(int $payment): bool
    {
        return in_array($payment, [self::PAY_DELETED, self::PAY_CANCELED, self::PAY_REFUSED], true);
    }

    /** Statuses a merchant may manually move an operational order into. */
    public static function canMerchantSet(int $from, int $payment, int $to): bool
    {
        return self::isOperational($from, $payment) && !self::isCanceled($payment) && isset(self::DELIVERY_LABELS[$to]);
    }

    /**
     * Applies the "operational orders" condition to a Laravel query builder on mshop_order.
     * Kept as a closure-producing helper so the class has no framework dependency.
     */
    public static function scope(string $table = 'mshop_order'): \Closure
    {
        return function ($query) use ($table) {
            $query->where($table.'.statusdelivery', '>=', self::DELIVERY_PENDING)
                ->orWhere(function ($new) use ($table) {
                    $new->where($table.'.statusdelivery', self::DELIVERY_UNFINISHED)
                        ->where(fn ($pay) => $pay->where($table.'.statuspayment', '>=', self::PAY_PENDING)
                            ->orWhere($table.'.statuspayment', self::PAY_CANCELED));
                });
        };
    }
}
