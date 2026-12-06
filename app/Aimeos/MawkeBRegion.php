<?php
namespace Aimeos\MShop\Service\Provider\Decorator;

class MawkeBRegion extends Base implements Iface
{
    public function isAvailable(\Aimeos\MShop\Order\Item\Iface $basket): bool
    {
        $code = $this->getServiceItem()->getCode();
        if (!in_array($code, ['mawkeb-westbank','mawkeb-jerusalem','mawkeb-interior'], true)) {
            return parent::isAvailable($basket);
        }
        $addresses = $basket->getAddress('delivery') ?: $basket->getAddress('payment');
        if (!$addresses) {
            return false;
        }
        foreach ($addresses as $address) {
            if (\App\Support\DeliveryRegion::code($address->getCountryId(), $address->getState()) !== $code) {
                return false;
            }
        }
        return parent::isAvailable($basket);
    }
}
