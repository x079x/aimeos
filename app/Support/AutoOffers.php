<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Store-wide offers without a code:
 *  - free delivery from a minimum order value (Aimeos "Shipping" order plugin, threshold per currency);
 *  - an automatic percentage discount from a minimum order value, implemented as a hidden native
 *    coupon ("AUTO-…") that is added/removed by sync() whenever the basket is shown or ordered.
 */
final class AutoOffers
{
    public const PREFIX = 'AUTO-';

    public static function config(\Aimeos\MShop\Locale\Item\Site\Iface|array $site): array
    {
        $mk = is_array($site) ? $site : (array) ($site->getConfig()['mawkeb'] ?? []);
        $d = (array) ($mk['auto_discount'] ?? []);
        return [
            'free_min' => (float) ($mk['free_shipping_min'] ?? 0),
            'percent' => (float) ($d['percent'] ?? 0),
            'min' => (float) ($d['min'] ?? 0),
            'code' => (string) ($d['code'] ?? ''),
        ];
    }

    /** Saves the offers for a store (merchant settings). */
    public static function save($context, object $site, ?float $freeMin, ?float $percent, ?float $min): void
    {
        $siteId = (string) $site->siteid;
        $sites = \Aimeos\MShop::create($context, 'locale/site');
        $item = $sites->get((string) $site->id);
        $config = $item->getConfig();
        $old = self::config((array) ($config['mawkeb'] ?? []));

        // free delivery: one Shipping plugin per store
        $plugins = \Aimeos\MShop::create($context, 'plugin');
        $filter = $plugins->filter()->add(['plugin.siteid' => $siteId, 'plugin.type' => 'order', 'plugin.provider' => 'Shipping']);
        $plugin = $plugins->search($filter)->first() ?? $plugins->create()->setType('order')->setProvider('Shipping')->setLabel('MAWKEB free delivery')->setPosition(50);
        $plugins->save($plugin->setConfig(['threshold' => ['ILS' => number_format((float) $freeMin, 2, '.', '')]])->setStatus($freeMin > 0 ? 1 : 0));

        // automatic discount: hidden coupon, re-created when the rule changes
        $code = $old['code'];
        if ($percent > 0 && ($code === '' || $old['percent'] != $percent || $old['min'] != $min)) {
            self::disableCode($context, $siteId, $code);
            $code = self::PREFIX.strtoupper(substr(sha1($siteId.microtime()), 0, 8));
            Coupons::create($context, ['code' => $code, 'type' => 'percent', 'value' => $percent, 'min_total' => $min ?: null]);
        } elseif (!($percent > 0)) {
            self::disableCode($context, $siteId, $code);
            $code = '';
        }
        $config['mawkeb']['free_shipping_min'] = $freeMin > 0 ? $freeMin : null;
        $config['mawkeb']['auto_discount'] = $percent > 0 ? ['percent' => $percent, 'min' => $min ?: 0, 'code' => $code] : null;
        $sites->save($item->setConfig($config));
        $context->cache()->deleteByTags(['locale', 'site', 'plugin', 'coupon']);
    }

    private static function disableCode($context, string $siteId, string $code): void
    {
        if ($code === '') { return; }
        $parent = DB::table('mshop_coupon_code')->where('siteid', $siteId)->where('code', $code)->value('parentid');
        if ($parent) { DB::table('mshop_coupon')->where('siteid', $siteId)->where('id', $parent)->update(['status' => 0]); }
    }

    /** Adds or removes the automatic discount on the current basket. Never throws. */
    public static function sync(): void
    {
        try {
            $offers = self::config(Storefront::site());
            $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
            $order = $basket->get();
            $codes = array_keys($order->getCoupons()->all());
            $auto = array_values(array_filter($codes, fn ($c) => str_starts_with((string) $c, self::PREFIX)));
            $subtotal = 0.0;
            foreach ($order->getProducts() as $p) {
                if ($p->getProductCode() !== Coupons::REBATE_CODE) { $subtotal += (float) $p->getPrice()->getValue() * (float) $p->getQuantity(); }
            }
            $wanted = $offers['code'] !== '' && $offers['percent'] > 0 && $subtotal > 0 && $subtotal >= $offers['min'];
            foreach ($auto as $c) {
                if (!$wanted || $c !== $offers['code']) { $basket->deleteCoupon($c); }
            }
            // a merchant code the shopper typed wins over the automatic one
            $manual = array_diff($codes, $auto);
            if ($wanted && !in_array($offers['code'], $codes, true) && !$manual) {
                $basket->addCoupon($offers['code']);
            }
            $basket->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
