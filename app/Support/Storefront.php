<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Read model for the MAWKEB storefront. All catalogue reads go through Aimeos' frontend
 * product controller (respects status, dates, site and index), so visibility rules stay
 * Aimeos' own; this class only shapes the data for templates.
 */
final class Storefront
{
    private static ?\Aimeos\MShop\ContextIface $override = null;

    /** Aimeos context of the store being shown (route {site}), or of the store chosen by forStore(). */
    public static function context(): \Aimeos\MShop\ContextIface
    {
        return self::$override ?? app('aimeos.context')->get();
    }

    /**
     * Binds the storefront read model to a store outside storefront routes (merchant console:
     * manual orders, order edits). The store code must come from the server-side site lookup.
     */
    public static function forStore(string $code): \Aimeos\MShop\ContextIface
    {
        $context = app('aimeos.context')->get(false);
        $context->setI18n(app('aimeos.i18n')->get(['ar', 'en']));
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($code, 'ar', 'ILS'));
        // never let the binding outlive this request (long-running workers, tests)
        app()->terminating(fn () => self::reset());
        return self::$override = $context;
    }

    public static function reset(): void
    {
        self::$override = null;
    }

    public static function site(): \Aimeos\MShop\Locale\Item\Site\Iface
    {
        return self::context()->locale()->getSiteItem();
    }

    /** @return array{items: array, total: int} */
    public static function products(?string $search = null, string $sort = 'new', int $page = 1, int $size = 24, ?string $category = null, bool $onSale = false, array $filters = []): array
    {
        $cntl = \Aimeos\Controller\Frontend::create(self::context(), 'product')
            ->uses(['text', 'price', 'media', 'attribute'])
            ->compare('!=', 'product.code', Coupons::REBATE_CODE)
            ->slice(max(0, ($page - 1) * $size), $size);
        if (($filters['min'] ?? null) !== null || ($filters['max'] ?? null) !== null) {
            $cntl->price([(float) ($filters['min'] ?? 0), (float) ($filters['max'] ?? 999999)]);
        }
        if (!empty($filters['size']) || !empty($filters['color']) || !empty($filters['instock'])) {
            $cntl->product(self::filteredIds($filters) ?: ['0']);
        }
        if ($category !== null) {
            $cntl->category($category, 'default', \Aimeos\MW\Tree\Manager\Base::LEVEL_TREE);
        }
        if ($search !== null && trim($search) !== '') {
            $cntl->text(mb_substr(trim($search), 0, 100));
        }
        $cntl->sort(['new' => '-ctime', 'price-asc' => 'price', 'price-desc' => '-price', 'name' => 'name'][$sort] ?? '-ctime');
        $total = 0;
        $items = self::cards($cntl->search($total));
        if ($onSale) {
            $items = array_values(array_filter($items, fn ($p) => $p['discount'] > 0 || $p['has_tiers']));
            $total = count($items);
        }
        return ['items' => $items, 'total' => (int) $total];
    }

    public static function product(string $id): ?array
    {
        try {
            $item = \Aimeos\Controller\Frontend::create(self::context(), 'product')
                ->uses(['text', 'price', 'media', 'catalog', 'attribute'])->get($id);
        } catch (\Aimeos\MShop\Exception $e) {
            return null;
        }
        $card = self::cards([$item])[0] ?? null;
        if (!$card) { return null; }
        $card['images'] = $item->getRefItems('media', 'default', 'default')
            ->map(fn ($m) => self::imageUrl($m, 960))->filter()->values()->all();
        $long = $item->getRefItems('text', 'long', 'default')->first();
        $card['description'] = $long ? html_entity_decode(strip_tags($long->getContent()), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $card['item'] = $item;
        $card['options'] = ['size' => [], 'color' => []];
        foreach ($item->getListItems('attribute', 'config') as $list) {
            $ref = $list->getRefItem();
            if ($ref && isset($card['options'][$ref->getType()])) {
                $card['options'][$ref->getType()][(int) $list->getPosition()] = ['id' => (string) $ref->getId(), 'label' => $ref->getLabel(), 'hex' => ProductOptions::swatch($ref->getLabel())];
            }
        }
        foreach ($card['options'] as &$values) { ksort($values); $values = array_values($values); }
        unset($values);
        $card['tiers'] = [];
        foreach ($item->getRefItems('price', 'default', 'default') as $price) {
            if ((int) $price->getQuantity() > 1 && $price->getCurrencyId() === 'ILS') {
                $card['tiers'][(int) $price->getQuantity()] = round((float) $price->getValue() * (int) $price->getQuantity(), 2);
            }
        }
        ksort($card['tiers']);
        $card['variants'] = VariantStock::forProduct(self::site()->getSiteId(), $card['id']);
        $mk = (array) ($item->getConfig()['mawkeb'] ?? []);
        $card['size_guide'] = trim((string) ($mk['size_guide'] ?? ''));
        $card['specs'] = array_values(array_filter((array) ($mk['specs'] ?? []), fn ($r) => is_array($r) && count($r) === 2));
        $card['tags'] = array_values(array_map('strval', (array) ($mk['tags'] ?? [])));
        $card['seo_title'] = (string) ($mk['seo_title'] ?? '');
        $card['seo_description'] = (string) ($mk['seo_description'] ?? '');
        $card['related_ids'] = array_values(array_map('intval', (array) ($mk['related'] ?? [])));
        $card['code'] = $item->getCode();
        $card['reviews'] = self::reviews($card['id']);
        $card['categories'] = $item->getRefItems('catalog')->map(fn ($c) => ['id' => (string) $c->getId(), 'label' => $c->getLabel(), 'level' => $c->getLevel()])
            ->filter(fn ($c) => $c['level'] > 0)->values()->all();
        return $card;
    }

    /** Normalised shopper filters from the query string (labels lower-cased, prices non-negative). */
    public static function filters(array $query): array
    {
        $num = fn ($v) => is_numeric($v) && (float) $v >= 0 ? (float) $v : null;
        $list = fn ($v) => array_slice(array_values(array_unique(array_filter(array_map(fn ($x) => mb_strtolower(trim((string) $x)), (array) $v)))), 0, 20);
        return ['min' => $num($query['min'] ?? null), 'max' => $num($query['max'] ?? null),
            'size' => $list($query['size'] ?? []), 'color' => $list($query['color'] ?? []), 'instock' => !empty($query['instock'])];
    }

    /** Products of this store matching size/colour/in-stock filters. */
    private static function filteredIds(array $f): array
    {
        $siteId = self::site()->getSiteId();
        $q = DB::table('mshop_product as p')->where('p.siteid', $siteId);
        foreach (['size', 'color'] as $type) {
            if (empty($f[$type])) { continue; }
            $q->whereIn('p.id', DB::table('mshop_product_list as l')->join('mshop_attribute as a', 'a.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
                ->where('l.siteid', $siteId)->where('l.domain', 'attribute')->where('a.type', $type)->whereIn(DB::raw('lower(a.label)'), $f[$type])->select('l.parentid'));
            // with per-variant stock, the chosen size/colour must still have pieces left
            $q->where(fn ($w) => $w->whereNotExists(fn ($x) => $x->from('mawkeb_variant_stock as v')->whereColumn('v.prodid', 'p.id')->where('v.siteid', $siteId))
                ->orWhereExists(fn ($x) => $x->from('mawkeb_variant_stock as v')->whereColumn('v.prodid', 'p.id')->where('v.siteid', $siteId)->where('v.qty', '>', 0)->whereIn('v.'.$type, $f[$type])));
        }
        if (!empty($f['instock'])) {
            $q->whereNotExists(fn ($x) => $x->from('mshop_stock as s')->whereRaw('s.prodid = CAST(p.id AS VARCHAR)')->where('s.siteid', $siteId)->where('s.type', 'default')->where('s.stocklevel', '<=', 0));
        }
        return $q->limit(3000)->pluck('p.id')->map(fn ($v) => (string) $v)->all();
    }

    /** Sizes and colours on offer (optionally inside one category), for the filter panel. */
    public static function facets(?string $category = null): array
    {
        $siteId = self::site()->getSiteId();
        $q = DB::table('mshop_product_list as l')->join('mshop_attribute as a', 'a.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->join('mshop_product as p', 'p.id', '=', 'l.parentid')
            ->where('l.siteid', $siteId)->where('l.domain', 'attribute')->where('p.status', 1)->whereIn('a.type', ['size', 'color']);
        if ($category !== null) {
            $q->whereIn('l.parentid', DB::table('mshop_product_list')->where('siteid', $siteId)->where('domain', 'catalog')->where('refid', $category)->select('parentid'));
        }
        $rows = $q->selectRaw('a.type, min(a.label) as label, count(distinct l.parentid) as n')->groupByRaw('a.type, lower(a.label)')->orderByDesc('n')->limit(80)->get();
        return ['size' => $rows->where('type', 'size')->pluck('label')->values()->all(), 'color' => $rows->where('type', 'color')->pluck('label')->values()->all()];
    }

    /** Product cards for a list of ids of the current store, in the given order (missing ones skipped). */
    public static function cardsFor(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) { return []; }
        $items = \Aimeos\Controller\Frontend::create(self::context(), 'product')->uses(['text', 'price', 'media', 'attribute'])
            ->product(array_map('strval', $ids))->compare('!=', 'product.code', Coupons::REBATE_CODE)->slice(0, count($ids))->search();
        $cards = collect(self::cards($items))->keyBy('id');
        return array_values(array_filter(array_map(fn ($id) => $cards[(string) $id] ?? null, $ids)));
    }

    private static function cards(iterable $items): array
    {
        $items = collect($items)->values();
        $siteId = self::context()->locale()->getSiteId();
        $stock = DB::table('mshop_stock')->where('siteid', $siteId)->where('type', 'default')
            ->whereIn('prodid', $items->map(fn ($p) => (string) $p->getId())->all())
            ->pluck('stocklevel', 'prodid');
        $ratings = DB::table('mshop_review')->where('siteid', $siteId)->where('domain', 'product')->where('status', 1)
            ->whereIn('refid', $items->map(fn ($p) => (string) $p->getId())->all())
            ->selectRaw('refid, avg(rating) as avg, count(*) as n')->groupBy('refid')->get()->keyBy('refid');
        return $items->map(function ($p) use ($stock, $ratings) {
            $prices = $p->getRefItems('price', 'default', 'default');
            $price = $prices->filter(fn ($x) => (int) $x->getQuantity() <= 1)->first() ?? $prices->first();
            $mk = (array) ($p->getConfig()['mawkeb'] ?? []);
            $ends = !empty($mk['offer_ends']) && strtotime($mk['offer_ends']) > time() ? $mk['offer_ends'] : null;
            $rating = $ratings[(string) $p->getId()] ?? null;
            $value = $price ? (float) $price->getValue() : null;
            $rebate = $price ? (float) $price->getRebate() : 0.0;
            $level = $stock[(string) $p->getId()] ?? null;
            return [
                'id' => (string) $p->getId(),
                'name' => $p->getName(),
                'slug' => self::slug($p->getName()) ?: 'p',
                'price' => $value,
                'original' => $rebate > 0 && $value !== null ? $value + $rebate : null,
                'discount' => $rebate > 0 && $value !== null ? (int) round($rebate / ($value + $rebate) * 100) : 0,
                'image' => self::imageUrl($p->getRefItems('media', 'default', 'default')->first(), 480),
                'image2' => self::imageUrl($p->getRefItems('media', 'default', 'default')->values()->get(1), 480),
                'in_stock' => $level === null || (float) $level > 0,
                'stock' => $level === null ? null : (int) $level,
                'new' => $p->getTimeCreated() && strtotime($p->getTimeCreated()) > time() - 14 * 86400,
                'badge' => trim((string) ($mk['badge'] ?? '')),
                'offer_ends' => $ends,
                'has_tiers' => $prices->contains(fn ($x) => (int) $x->getQuantity() > 1),
                'has_options' => $p->getListItems('attribute', 'config')->count() > 0,
                'rating' => $rating ? round((float) $rating->avg, 1) : null,
                'rating_count' => $rating ? (int) $rating->n : 0,
            ];
        })->all();
    }

    /** Approved reviews of a product in the current store. */
    public static function reviews(string $productId): array
    {
        $rows = DB::table('mshop_review')->where('siteid', self::context()->locale()->getSiteId())->where('domain', 'product')
            ->where('refid', $productId)->where('status', 1)->orderByDesc('id')->limit(30)->get(['id', 'name', 'rating', 'comment', 'response', 'ctime']);
        $media = DB::table('mawkeb_review_media')->where('siteid', self::context()->locale()->getSiteId())->whereIn('review_id', $rows->pluck('id'))
            ->orderBy('id')->get(['review_id', 'path'])->groupBy('review_id');
        foreach ($rows as $r) { $r->photos = ($media[$r->id] ?? collect())->map(fn ($m) => StoreBrand::mediaUrl($m->path))->all(); }
        return [
            'items' => $rows->all(),
            'count' => $rows->count(),
            'avg' => $rows->count() ? round($rows->avg('rating'), 1) : null,
        ];
    }

    /** Visible sub-categories of the store that contain at least one product. */
    public static function categories(): array
    {
        $siteId = self::context()->locale()->getSiteId();
        return DB::table('mshop_catalog as c')->where('c.siteid', $siteId)->where('c.level', '>', 0)->where('c.status', 1)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('mshop_index_catalog as i')->whereColumn('i.siteid', 'c.siteid')->whereRaw('i.catid = CAST(c.id AS VARCHAR(36))'))
            ->orderBy('c.nleft')->get(['c.id', 'c.label', 'c.config'])->map(fn ($c) => ['id' => (string) $c->id, 'label' => $c->label, 'slug' => self::slug($c->label) ?: 'c',
                'image' => (($cfg = json_decode((string) $c->config, true) ?: [])['mawkeb.image'] ?? null) ? StoreBrand::mediaUrl($cfg['mawkeb.image']) : null])->all();
    }

    /** Cover image per category: the merchant's own image, else the newest product image in it. */
    public static function categoryCovers(array $categories): array
    {
        $covers = [];
        foreach (array_slice($categories, 0, 12) as $c) {
            if (!empty($c['image'])) { $covers[$c['id']] = $c['image']; continue; }
            $first = collect(self::products(null, 'new', 1, 6, $c['id'])['items'])->firstWhere('image');
            $covers[$c['id']] = $first['image'] ?? null;
        }
        return $covers;
    }

    public static function imageUrl($media, int $width = 480): ?string
    {
        if (!$media) { return null; }
        $path = $media->getPreview($width) ?: $media->getUrl();
        return $path ? StoreBrand::mediaUrl($path) : null;
    }

    public static function slug(string $name): string
    {
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(trim($name)));
        return trim(mb_substr((string) $slug, 0, 60), '-');
    }

    public static function money(?float $value): string
    {
        return $value === null ? '' : number_format($value, $value == floor($value) ? 0 : 2);
    }

    /** Active delivery zones of the current store with their fee. */
    /** Active delivery zones of the current store: code => [id, label, fee, area]. */
    public static function zones(): array
    {
        $cntl = \Aimeos\Controller\Frontend::create(self::context(), 'service')->uses(['price'])->type('delivery');
        $zones = [];
        foreach ($cntl->sort('service.position')->slice(0, 200)->search() as $service) {
            if (!DeliveryZones::isZoneCode($service->getCode())) { continue; }
            $price = $service->getRefItems('price', 'default', 'default')->first();
            $zones[$service->getCode()] = [
                'id' => (string) $service->getId(),
                'label' => $service->getLabel(),
                'fee' => $price ? (float) $price->getCosts() + (float) $price->getValue() : 0.0,
                'area' => DeliveryZones::area($service),
            ];
        }
        return $zones;
    }

    public static function codService(): ?\Aimeos\MShop\Service\Item\Iface
    {
        try {
            $item = \Aimeos\Controller\Frontend::create(self::context(), 'service')->uses(['price'])->find('mawkeb-cod');
            return $item->getStatus() > 0 ? $item : null;
        } catch (\Aimeos\MShop\Exception $e) {
            return null;
        }
    }

    public static function basket(): \Aimeos\MShop\Order\Item\Iface
    {
        return \Aimeos\Controller\Frontend::create(self::context(), 'basket')->get();
    }

    public static function basketCount(): int
    {
        try {
            return (int) collect(self::basket()->getProducts())->reject(fn ($p) => $p->getProductCode() === Coupons::REBATE_CODE)->sum(fn ($p) => $p->getQuantity());
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Active coupon of the basket: [code, discount on products, free delivery?] or null. */
    public static function coupon(\Aimeos\MShop\Order\Item\Iface $basket): ?array
    {
        $codes = $basket->getCoupons()->keys()->all();
        if (!$codes) { return null; }
        $discount = 0.0;
        foreach ($basket->getProducts() as $line) {
            if ($line->getProductCode() === Coupons::REBATE_CODE) { $discount -= (float) $line->getPrice()->getValue() * $line->getQuantity(); }
        }
        $coupon = \Illuminate\Support\Facades\DB::table('mshop_coupon_code as k')->join('mshop_coupon as c', 'c.id', '=', 'k.parentid')
            ->where('k.siteid', self::site()->getSiteId())->where('k.code', $codes[0])->value('c.provider');
        return ['code' => $codes[0], 'discount' => round(max(0, $discount), 2), 'free_shipping' => str_starts_with((string) $coupon, 'FreeShipping')];
    }

    /** Basket lines for templates (coupon rebate lines are shown separately). */
    public static function lines(\Aimeos\MShop\Order\Item\Iface $basket): array
    {
        $out = [];
        foreach ($basket->getProducts() as $pos => $line) {
            if ($line->getProductCode() === Coupons::REBATE_CODE) { continue; }
            $out[] = [
                'pos' => $pos,
                'id' => (string) $line->getProductId(),
                'name' => $line->getName(),
                'qty' => (int) $line->getQuantity(),
                'unit' => (float) $line->getPrice()->getValue(),
                'total' => (float) $line->getPrice()->getValue() * $line->getQuantity(),
                'image' => $line->getMediaUrl() ? StoreBrand::mediaUrl($line->getMediaUrl()) : null,
                'options' => collect($line->getAttributeItems('config'))->map(fn ($a) => $a->getName())->filter()->values()->all(),
            ];
        }
        return $out;
    }
}
