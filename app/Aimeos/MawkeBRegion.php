<?php
namespace Aimeos\MShop\Service\Provider\Decorator;

/**
 * Delivery zones are only offered when the basket address lies in the zone's area
 * (westbank / jerusalem / interior), see App\Support\DeliveryZones.
 */
class MawkeBRegion extends Base implements Iface
{
    public function isAvailable(\Aimeos\MShop\Order\Item\Iface $basket): bool
    {
        $item = $this->getServiceItem();
        if (!\App\Support\DeliveryZones::isZoneCode($item->getCode())) {
            return parent::isAvailable($basket);
        }
        $expected = \App\Support\DeliveryZones::regionOf(\App\Support\DeliveryZones::area($item));
        $addresses = $basket->getAddress('delivery') ?: $basket->getAddress('payment');
        if (!$addresses) {
            return false;
        }
        foreach ($addresses as $address) {
            if (\App\Support\DeliveryRegion::code($address->getCountryId(), $address->getState()) !== $expected) {
                return false;
            }
        }
        return parent::isAvailable($basket);
    }
}
