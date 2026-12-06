<?php
namespace App\Support;

final class ShipmentDraft
{
    public static function make(object $site, object $order, iterable $addresses, iterable $products): array
    {
        if ((string)$order->siteid !== (string)$site->siteid || (int)$order->statusdelivery < 1 || (int)$order->statusdelivery > 2 || $order->currencyid !== 'ILS') {
            throw new \DomainException('الطلب غير مؤهل للتجهيز للشحن.');
        }
        $address = null;
        foreach ($addresses as $item) {
            if ($item->type === 'delivery') { $address = $item; break; }
            if ($item->type === 'payment') { $address = $item; }
        }
        if (!$address) throw new \DomainException('لا يوجد عنوان للعميل.');
        $region = DeliveryRegion::code($address->countryid, $address->state);
        $phone = trim((string)($address->mobile ?: $address->telephone));
        $name = trim($address->firstname.' '.$address->lastname);
        if (!$region || $phone === '' || $name === '' || trim((string)$address->city) === '' || trim((string)$address->address1) === '') {
            throw new \DomainException('بيانات العميل أو منطقة التوصيل غير مكتملة.');
        }
        $items = [];
        foreach ($products as $product) {
            if ((float)$product->quantity <= 0) throw new \DomainException('كمية غير صالحة.');
            $items[] = ['sku'=>(string)$product->prodcode,'name'=>(string)$product->name,'quantity'=>(float)$product->quantity];
        }
        if (!$items) throw new \DomainException('لا توجد منتجات للشحن.');
        return [
            'schema_version'=>1, 'reference'=>'mawkeb:'.$site->code.':'.$order->id,
            'store'=>(string)$site->code, 'order_id'=>(string)$order->id,
            'recipient'=>['name'=>$name,'phone'=>$phone,'country'=>$address->countryid,'region'=>$region,'state'=>$address->state,'city'=>$address->city,'address'=>trim(implode(' ',array_filter([$address->address1,$address->address2,$address->address3])))],
            'items'=>$items,
            'currency'=>'ILS',
            'recorded_amounts'=>['price'=>(string)$order->price,'costs'=>(string)$order->costs,'rebate'=>(string)($order->rebate ?? '0')],
            'payment_status'=>(int)$order->statuspayment,
            'cod_amount'=>null,
            'dispatch_status'=>'draft_only',
        ];
    }
}
