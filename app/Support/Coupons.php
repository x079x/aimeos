<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Store coupons on top of native Aimeos coupons: one coupon item + one code per discount code.
 * Types: percent off the products, fixed amount off, or free delivery. Optional minimum order
 * (Aimeos "Basket" decorator), number of uses (code count, decreased by Aimeos when an order is
 * placed and given back when it is canceled) and end date. The rebate lines need a hidden
 * product per store ("mawkeb-rebate": not indexed, not in any category, filtered out of listings).
 */
final class Coupons
{
    public const REBATE_CODE = 'mawkeb-rebate';
    public const TYPES = ['percent' => 'نسبة من سعر المنتجات', 'fixed' => 'مبلغ ثابت', 'shipping' => 'توصيل مجاني'];
    private const PROVIDERS = ['percent' => 'PercentRebate', 'fixed' => 'FixedRebate', 'shipping' => 'FreeShipping'];

    public static function ensureRebateProduct($context): void
    {
        $manager = \Aimeos\MShop::create($context, 'product');
        self::ensureProduct($context, $manager);
        // Aimeos' stock check runs on rebate lines too: give the product unlimited stock (NULL).
        $item = $manager->find(self::REBATE_CODE);
        $stocks = \Aimeos\MShop::create($context, 'stock');
        $filter = $stocks->filter()->add(['stock.productid' => $item->getId(), 'stock.type' => 'default']);
        if (!$stocks->search($filter)->count()) {
            $stocks->save($stocks->create()->setProductId($item->getId())->setType('default')->setStockLevel(null));
        }
    }

    private static function ensureProduct($context, $manager): void
    {
        try {
            $item = $manager->find(self::REBATE_CODE);
            if ($item->getStatus() !== 1) { $manager->save($item->setStatus(1)); }
        } catch (\Aimeos\MShop\Exception $e) {
            // Enabled (Aimeos refuses disabled products in a basket) but never indexed or linked
            // to a category, and excluded explicitly from storefront listings.
            $manager->save($manager->create()->setType('default')->setCode(self::REBATE_CODE)->setLabel('خصم')->setStatus(1));
        }
    }

    public static function create($context, array $d): void
    {
        self::ensureRebateProduct($context);
        $provider = self::PROVIDERS[$d['type']];
        $prefix = strtolower($provider);
        $config = [$prefix.'.productcode' => self::REBATE_CODE];
        if ($d['type'] !== 'shipping') {
            $config[$prefix.'.rebate'] = $d['type'] === 'fixed' ? ['ILS' => (float) $d['value']] : (float) $d['value'];
        }
        if (!empty($d['min_total'])) {
            $config['basket.total-value-min'] = ['ILS' => (float) $d['min_total']];
        }
        $coupons = \Aimeos\MShop::create($context, 'coupon');
        $coupons->begin();
        try {
            $item = $coupons->save($coupons->create()->setLabel($d['code'])->setProvider($provider.',Basket')->setConfig($config)
                ->setDateEnd($d['ends_at'] ?? null)->setStatus(1));
            $codes = \Aimeos\MShop::create($context, 'coupon/code');
            $codes->save($codes->create()->setParentId($item->getId())->setCode($d['code'])
                ->setCount(isset($d['max_uses']) && $d['max_uses'] !== '' && $d['max_uses'] !== null ? (int) $d['max_uses'] : null)
                ->setDateEnd($d['ends_at'] ?? null));
            $coupons->commit();
        } catch (\Throwable $e) {
            $coupons->rollback();
            throw $e;
        }
    }

    /** Coupons of one store with usage counts, newest first. */
    public static function list(string $siteId): array
    {
        $rows = DB::table('mshop_coupon as c')->leftJoin('mshop_coupon_code as k', fn ($j) => $j->on('k.parentid', '=', 'c.id')->where('k.siteid', $siteId))
            ->where('c.siteid', $siteId)->where(fn ($q) => $q->whereNull('k.code')->orWhere('k.code', 'not like', AutoOffers::PREFIX.'%'))->orderByDesc('c.id')
            ->get(['c.id', 'c.label', 'c.provider', 'c.config', 'c.end', 'c.status', 'c.ctime', 'k.code', 'k.count']);
        $used = DB::table('mshop_order_coupon as oc')->join('mshop_order as o', 'o.id', '=', 'oc.parentid')
            ->where('oc.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.statuspayment', '!=', OrderStatus::PAY_CANCELED)
            ->selectRaw('oc.code, count(distinct oc.parentid) as n')->groupBy('oc.code')->pluck('n', 'code');
        $out = [];
        foreach ($rows as $r) {
            $cfg = json_decode((string) $r->config, true) ?: [];
            $type = str_starts_with($r->provider, 'Percent') ? 'percent' : (str_starts_with($r->provider, 'Fixed') ? 'fixed' : 'shipping');
            $value = $type === 'percent' ? (float) ($cfg['percentrebate.rebate'] ?? 0) : ($type === 'fixed' ? (float) (($cfg['fixedrebate.rebate'] ?? [])['ILS'] ?? 0) : 0);
            $out[] = ['id' => (int) $r->id, 'code' => $r->code ?? $r->label, 'type' => $type, 'value' => $value,
                'min_total' => (float) (($cfg['basket.total-value-min'] ?? [])['ILS'] ?? 0), 'left' => $r->count === null ? null : (int) $r->count,
                'used' => (int) ($used[$r->code ?? $r->label] ?? 0), 'ends_at' => $r->end, 'active' => (int) $r->status === 1,
                'expired' => $r->end && strtotime($r->end) < time()];
        }
        return $out;
    }

    public static function describe(array $c): string
    {
        return match ($c['type']) {
            'percent' => 'خصم '.rtrim(rtrim(number_format($c['value'], 2, '.', ''), '0'), '.').'٪',
            'fixed' => 'خصم '.rtrim(rtrim(number_format($c['value'], 2, '.', ''), '0'), '.').' ₪',
            default => 'توصيل مجاني',
        };
    }
}
