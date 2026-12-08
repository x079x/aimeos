<?php
namespace App\Support;

/**
 * Carrier-neutral shipment payload built from an order stored in Aimeos.
 * Dependency-free so it is exercised during the Docker build (deploy/check-shipment.php).
 */
final class ShipmentDraft
{
    public const COD_SERVICE = 'mawkeb-cod';

    /** Orders that may be prepared for shipping: placed, not yet dispatched, in shekels. */
    public static function eligible(object $order): bool
    {
        $delivery = (int) $order->statusdelivery;
        $payment = (int) $order->statuspayment;
        return ($order->currencyid ?? null) === 'ILS'
            && OrderStatus::isOperational($delivery, $payment)
            && in_array($delivery, [OrderStatus::DELIVERY_UNFINISHED, OrderStatus::DELIVERY_PENDING, OrderStatus::DELIVERY_PROGRESS], true)
            && !in_array($payment, [OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED, OrderStatus::PAY_REFUND], true);
    }

    /**
     * Amount the courier must collect, in ILS with two decimals, or null if it cannot be
     * determined safely (unknown payment method). Uses integer agorot to avoid float drift.
     *
     * Aimeos stores product totals in "price" and delivery/payment fees in "costs".
     * When prices are net (taxflag = 0) the stored tax must be added on top.
     */
    public static function codAmount(object $order, iterable $services = []): ?string
    {
        $payment = null;
        foreach ($services as $service) {
            if (($service->type ?? null) === 'payment') {
                $payment = (string) $service->code;
            }
        }
        if ($payment !== self::COD_SERVICE) {
            return null;
        }
        $status = (int) $order->statuspayment;
        if ($status >= OrderStatus::PAY_RECEIVED) {
            return '0.00'; // already collected/transferred
        }
        if (!in_array($status, [OrderStatus::PAY_PENDING, OrderStatus::PAY_AUTHORIZED], true)) {
            return null;
        }
        $cents = self::cents($order->price) + self::cents($order->costs);
        if ((int) ($order->taxflag ?? 1) === 0) {
            $cents += self::cents(round((float) ($order->tax ?? 0), 2));
        }
        if ($cents < 0) {
            throw new \DomainException('مبلغ التحصيل غير صالح.');
        }
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    private static function cents($value): int
    {
        $value = trim((string) $value);
        if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,4}))?$/', $value, $m)) {
            throw new \DomainException('قيمة مالية غير صالحة.');
        }
        $fraction = str_pad(substr($m[3] ?? '', 0, 2), 2, '0');
        $cents = (int) $m[2] * 100 + (int) $fraction;
        return $m[1] === '-' ? -$cents : $cents;
    }

    public static function make(object $site, object $order, iterable $addresses, iterable $products, iterable $services = []): array
    {
        if ((string) $order->siteid !== (string) $site->siteid || !self::eligible($order)) {
            throw new \DomainException('الطلب غير مؤهل للتجهيز للشحن.');
        }
        $address = null;
        foreach ($addresses as $item) {
            if ($item->type === 'delivery') { $address = $item; break; }
            if ($item->type === 'payment') { $address = $item; }
        }
        if (!$address) throw new \DomainException('لا يوجد عنوان للعميل.');
        $region = DeliveryRegion::code($address->countryid, $address->state);
        $phone = trim((string) ($address->mobile ?: $address->telephone));
        $name = trim($address->firstname.' '.$address->lastname);
        if (!$region || $phone === '' || $name === '' || trim((string) $address->city) === '' || trim((string) $address->address1) === '') {
            throw new \DomainException('بيانات العميل أو منطقة التوصيل غير مكتملة.');
        }
        $items = [];
        foreach ($products as $product) {
            if ((float) $product->quantity <= 0) throw new \DomainException('كمية غير صالحة.');
            $items[] = ['sku' => (string) $product->prodcode, 'name' => (string) $product->name, 'quantity' => (float) $product->quantity];
        }
        if (!$items) throw new \DomainException('لا توجد منتجات للشحن.');
        return [
            'schema_version' => 2, 'reference' => self::reference($site, $order),
            'store' => (string) $site->code, 'order_id' => (string) $order->id,
            'recipient' => ['name' => $name, 'phone' => $phone, 'country' => $address->countryid, 'region' => $region, 'state' => $address->state, 'city' => $address->city, 'address' => trim(implode(' ', array_filter([$address->address1, $address->address2, $address->address3])))],
            'items' => $items,
            'notes' => trim((string) ($order->comment ?? '')),
            'currency' => 'ILS',
            'recorded_amounts' => ['price' => (string) $order->price, 'costs' => (string) $order->costs, 'rebate' => (string) ($order->rebate ?? '0')],
            'payment_status' => (int) $order->statuspayment,
            'cod_amount' => self::codAmount($order, $services),
            'dispatch_status' => 'draft_only',
        ];
    }

    /** Stable idempotency key: one shipment per store order. */
    public static function reference(object $site, object $order): string
    {
        return 'mawkeb:'.$site->code.':'.$order->id;
    }
}
