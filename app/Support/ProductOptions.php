<?php
namespace App\Support;

/**
 * Merchant-friendly product options on top of native Aimeos features:
 * - sizes/colours = Aimeos attributes (types "size"/"color") linked with list type "config",
 *   so the basket validates them and the order stores them as order product attributes;
 * - quantity offers = additional Aimeos price items with quantity > 1 (Aimeos picks the
 *   matching tier for the basket quantity);
 * - offer end date = product config "mawkeb.offer_ends".
 */
final class ProductOptions
{
    public const COLORS = [
        'أسود' => '#1c1c1c', 'أبيض' => '#ffffff', 'رمادي' => '#9ca3af', 'أحمر' => '#dc2626', 'أزرق' => '#2563eb',
        'كحلي' => '#1e3a5f', 'أخضر' => '#16a34a', 'زيتي' => '#556b2f', 'أصفر' => '#facc15', 'برتقالي' => '#f97316',
        'وردي' => '#ec4899', 'بنفسجي' => '#8b5cf6', 'بني' => '#7c4a21', 'بيج' => '#d6c2a1', 'ذهبي' => '#c9a227',
        'فضي' => '#c0c0c0', 'سماوي' => '#38bdf8', 'خمري' => '#7f1d1d', 'تركواز' => '#14b8a6', 'كريمي' => '#f5eedc',
    ];

    public static function parseList(?string $value, int $max = 20): array
    {
        $parts = preg_split('/[,،\n]+/u', (string) $value);
        $out = [];
        foreach ($parts as $part) {
            $part = trim(strip_tags($part));
            if ($part !== '' && mb_strlen($part) <= 40) {
                $out[mb_strtolower($part)] = $part;
            }
        }
        return array_slice(array_values($out), 0, $max);
    }

    public static function swatch(string $name): ?string
    {
        return self::COLORS[trim($name)] ?? null;
    }

    /** Current options of a product item loaded with the "attribute" domain. */
    public static function current($item): array
    {
        $out = ['size' => [], 'color' => []];
        foreach ($item->getListItems('attribute', 'config', null, false) as $list) {
            if (($ref = $list->getRefItem()) && isset($out[$ref->getType()])) {
                $out[$ref->getType()][(int) $list->getPosition()] = $ref->getLabel();
            }
        }
        foreach ($out as &$values) { ksort($values); $values = array_values($values); }
        return $out;
    }

    /** Replaces the size/colour options of a product. Attributes are created per store. */
    public static function sync(\Aimeos\MShop\ContextIface $context, $item, string $siteId, array $wanted): void
    {
        $attrManager = \Aimeos\MShop::create($context, 'attribute');
        $lists = \Aimeos\MShop::create($context, 'product/lists');
        foreach (['size', 'color'] as $type) {
            $values = $wanted[$type] ?? [];
            $existing = [];
            foreach ($item->getListItems('attribute', 'config', null, false) as $list) {
                $ref = $list->getRefItem();
                if ($ref && $ref->getType() === $type && $list->getSiteId() === $siteId) {
                    $existing[mb_strtolower($ref->getLabel())] = $list;
                }
            }
            foreach ($existing as $key => $list) {
                if (!in_array($key, array_map('mb_strtolower', $values), true)) {
                    $item->deleteListItem('attribute', $list);
                }
            }
            foreach (array_values($values) as $pos => $label) {
                $key = mb_strtolower($label);
                if (isset($existing[$key])) {
                    $existing[$key]->setPosition($pos);
                    continue;
                }
                $code = $type.'-'.substr(sha1($key), 0, 16);
                $filter = $attrManager->filter()->add(['attribute.domain' => 'product', 'attribute.type' => $type, 'attribute.code' => $code, 'attribute.siteid' => $siteId]);
                $attr = $attrManager->search($filter->slice(0, 1))->first()
                    ?? $attrManager->save($attrManager->create()->setDomain('product')->setType($type)->setCode($code)->setLabel($label)->setStatus(1));
                $item->addListItem('attribute', $lists->create()->setType('config')->setPosition($pos)->setStatus(1), $attr);
            }
        }
    }

    /** Quantity tiers: [qty => total price for that quantity]. */
    public static function tiers($item, string $siteId): array
    {
        $out = [];
        foreach ($item->getRefItems('price', 'default', 'default', false) as $price) {
            if ($price->getSiteId() === $siteId && $price->getCurrencyId() === 'ILS' && (int) $price->getQuantity() > 1) {
                $out[(int) $price->getQuantity()] = round((float) $price->getValue() * (int) $price->getQuantity(), 2);
            }
        }
        ksort($out);
        return $out;
    }

    /** Replaces quantity tiers; $tiers = [qty => total price]. */
    public static function syncTiers(\Aimeos\MShop\ContextIface $context, $item, string $siteId, array $tiers): void
    {
        $lists = \Aimeos\MShop::create($context, 'product/lists');
        $priceManager = \Aimeos\MShop::create($context, 'price');
        foreach ($item->getListItems('price', 'default', null, false) as $list) {
            $ref = $list->getRefItem();
            if ($ref && $list->getSiteId() === $siteId && (int) $ref->getQuantity() > 1) {
                $item->deleteListItem('price', $list, $ref);
            }
        }
        foreach ($tiers as $qty => $total) {
            $unit = number_format((float) $total / (int) $qty, 2, '.', '');
            $price = $priceManager->create()->setType('default')->setDomain('product')->setCurrencyId('ILS')
                ->setQuantity((int) $qty)->setValue($unit)->setStatus(1);
            $item->addListItem('price', $lists->create()->setType('default')->setStatus(1)->setPosition((int) $qty), $price);
        }
    }
}
