<?php
namespace App\Support;

/**
 * Merchant-defined delivery zones. Each zone is an Aimeos delivery service (code "mawkeb-…")
 * with the merchant's own name (a governorate, a city, "الضفة"…), one ILS fee, and an *area*
 * that tells MAWKEB which network serves it: westbank / jerusalem / interior.
 *
 * Fees are whatever the merchant types. The starting fees for a new store (20/30/70) were set
 * by the platform owner on 2026-12-10.
 */
final class DeliveryZones
{
    /** area => [label, country, address state code] */
    public const AREAS = [
        'westbank' => ['الضفة الغربية', 'PS', 'WB'],
        'jerusalem' => ['القدس', 'PS', 'JRS'],
        'interior' => ['الداخل', 'IL', 'INT'],
    ];

    /** Starting zones for every new store: [name, area, fee]. */
    public const DEFAULTS = [
        ['الضفة الغربية', 'westbank', 20],
        ['القدس', 'jerusalem', 30],
        ['الداخل', 'interior', 70],
    ];

    /** Zones created before custom zones existed. */
    private const LEGACY = ['mawkeb-westbank' => 'westbank', 'mawkeb-jerusalem' => 'jerusalem', 'mawkeb-interior' => 'interior'];

    public const MAX = 60;

    public static function isZoneCode(string $code): bool
    {
        return str_starts_with($code, 'mawkeb-') && $code !== 'mawkeb-cod';
    }

    public static function area(\Aimeos\MShop\Service\Item\Iface $item): string
    {
        $area = (string) ($item->getConfigValue('mawkeb.area') ?? '');
        return isset(self::AREAS[$area]) ? $area : (self::LEGACY[$item->getCode()] ?? 'westbank');
    }

    /** "mawkeb-westbank" style region code used by shipment drafts and the region decorator. */
    public static function regionOf(string $area): string
    {
        return 'mawkeb-'.$area;
    }

    public static function newCode(): string
    {
        return 'mawkeb-z'.bin2hex(random_bytes(4));
    }

    /** Delivery-zone service items of one site, in display order. */
    public static function items($manager, string $siteId): array
    {
        $filter = $manager->filter()->add('service.siteid', '==', $siteId)->add('service.type', '==', 'delivery')
            ->add('service.code', '=~', 'mawkeb-')->order(['service.position', 'service.id'])->slice(0, 500);
        $items = [];
        foreach ($manager->search($filter, ['price']) as $item) {
            if (self::isZoneCode($item->getCode())) { $items[$item->getCode()] = $item; }
        }
        return $items;
    }

    public static function fee(\Aimeos\MShop\Service\Item\Iface $item): float
    {
        $price = $item->getRefItems('price', 'default', 'default', false)->first();
        return $price ? (float) $price->getCosts() + (float) $price->getValue() : 0.0;
    }

    /** Write name/area/fee/status/position onto a zone service item (new or existing). */
    public static function fill($context, \Aimeos\MShop\Service\Item\Iface $item, string $siteId, string $name, string $area, string $fee, bool $active, int $position)
    {
        $config = $item->getConfig();
        $config['mawkeb.area'] = $area;
        $item->setLabel($name)->setStatus($active ? 1 : 0)->setPosition($position)->setConfig($config);
        $prices = $item->getRefItems('price', 'default', 'default', false);
        $price = $prices->first();
        if ($prices->count() > 1 || ($price && ($price->getSiteId() !== $siteId || $price->getCurrencyId() !== 'ILS'))) {
            throw new \RuntimeException('Unexpected price records on delivery zone '.$item->getCode());
        }
        $link = $price ? $item->getListItem('price', 'default', $price->getId(), false)
            : \Aimeos\MShop::create($context, 'service/lists')->create()->setType('default');
        $price ??= \Aimeos\MShop::create($context, 'price')->create()->setType('default')->setDomain('service')->setCurrencyId('ILS')->setQuantity(1);
        return $item->addListItem('price', $link, $price->setValue('0.00')->setCosts(number_format((float) $fee, 2, '.', '')));
    }

    /**
     * Gives a store cash on delivery and the default zones when it has no zones yet.
     * $context must be bootstrapped for that store.
     */
    public static function ensureDefaults($context, string $siteId): void
    {
        $manager = \Aimeos\MShop::create($context, 'service');
        if (count(self::items($manager, $siteId))) {
            return;
        }
        $filter = $manager->filter()->add('service.siteid', '==', $siteId)->add('service.code', '==', 'mawkeb-cod');
        if (!$manager->search($filter)->count()) {
            $manager->save($manager->create()->setCode('mawkeb-cod')->setType('payment')->setProvider('PostPay')->setLabel('الدفع عند الاستلام')->setStatus(1));
        }
        foreach (self::DEFAULTS as $i => [$name, $area, $fee]) {
            $item = $manager->create()->setCode(self::newCode())->setType('delivery')->setProvider('Standard');
            $manager->save(self::fill($context, $item, $siteId, $name, $area, (string) $fee, true, $i));
        }
        self::keepChoices($context, $siteId);
        $context->cache()->deleteByTags(['service']);
    }

    /** Keep the shopper's explicit choices when checkout replaces a service. */
    public static function keepChoices($context, string $siteId): void
    {
        $plugins = \Aimeos\MShop::create($context, 'plugin');
        $filter = $plugins->filter()->add('plugin.siteid', '==', $siteId)->add('plugin.type', '==', 'order')->add('plugin.provider', '==', 'Autofill');
        foreach ($plugins->search($filter) as $plugin) {
            $config = $plugin->getConfig();
            $config['delivery'] = $config['payment'] = $config['orderservice'] = 0;
            $plugins->save($plugin->setConfig($config));
        }
    }
}
