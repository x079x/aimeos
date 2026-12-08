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
    /** Checkout regions: [country, state] => label, grouped by delivery zone service code. */
    public const REGIONS = [
        'mawkeb-westbank' => ['label' => 'الضفة الغربية', 'states' => [
            'PS:JEN' => 'جنين', 'PS:TUB' => 'طوباس', 'PS:TUL' => 'طولكرم', 'PS:NAB' => 'نابلس', 'PS:QAL' => 'قلقيلية',
            'PS:SAL' => 'سلفيت', 'PS:RAM' => 'رام الله والبيرة', 'PS:JER' => 'أريحا والأغوار', 'PS:BET' => 'بيت لحم', 'PS:HEB' => 'الخليل',
        ]],
        'mawkeb-jerusalem' => ['label' => 'القدس', 'states' => ['PS:JRS' => 'القدس']],
        'mawkeb-interior' => ['label' => 'الداخل', 'states' => [
            'IL:NORTH' => 'الشمال', 'IL:HAIFA' => 'حيفا', 'IL:CENTER' => 'المركز', 'IL:TELAVIV' => 'تل أبيب – يافا', 'IL:SOUTH' => 'الجنوب',
        ]],
    ];

    public static function context(): \Aimeos\MShop\ContextIface
    {
        return app('aimeos.context')->get();
    }

    public static function site(): \Aimeos\MShop\Locale\Item\Site\Iface
    {
        return self::context()->locale()->getSiteItem();
    }

    /** @return array{items: array, total: int} */
    public static function products(?string $search = null, string $sort = 'new', int $page = 1, int $size = 24): array
    {
        $cntl = \Aimeos\Controller\Frontend::create(self::context(), 'product')
            ->uses(['text', 'price', 'media'])
            ->slice(max(0, ($page - 1) * $size), $size);
        if ($search !== null && trim($search) !== '') {
            $cntl->text(mb_substr(trim($search), 0, 100));
        }
        $cntl->sort(['new' => '-ctime', 'price-asc' => 'price', 'price-desc' => '-price', 'name' => 'name'][$sort] ?? '-ctime');
        $total = 0;
        $items = $cntl->search($total);
        return ['items' => self::cards($items), 'total' => (int) $total];
    }

    public static function product(string $id): ?array
    {
        try {
            $item = \Aimeos\Controller\Frontend::create(self::context(), 'product')
                ->uses(['text', 'price', 'media', 'catalog'])->get($id);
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
        return $card;
    }

    private static function cards(iterable $items): array
    {
        $items = collect($items)->values();
        $siteId = self::context()->locale()->getSiteId();
        $stock = DB::table('mshop_stock')->where('siteid', $siteId)->where('type', 'default')
            ->whereIn('prodid', $items->map(fn ($p) => (string) $p->getId())->all())
            ->pluck('stocklevel', 'prodid');
        return $items->map(function ($p) use ($stock) {
            $price = $p->getRefItems('price', 'default', 'default')->first();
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
                'in_stock' => $level === null || (float) $level > 0,
                'stock' => $level === null ? null : (int) $level,
                'new' => $p->getTimeCreated() && strtotime($p->getTimeCreated()) > time() - 14 * 86400,
            ];
        })->all();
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
    public static function zones(): array
    {
        $cntl = \Aimeos\Controller\Frontend::create(self::context(), 'service')->uses(['price'])->type('delivery');
        $zones = [];
        foreach ($cntl->search() as $service) {
            if (!isset(self::REGIONS[$service->getCode()])) { continue; }
            $price = $service->getRefItems('price', 'default', 'default')->first();
            $zones[$service->getCode()] = [
                'id' => (string) $service->getId(),
                'label' => self::REGIONS[$service->getCode()]['label'],
                'fee' => $price ? (float) $price->getCosts() + (float) $price->getValue() : 0.0,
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
            return (int) collect(self::basket()->getProducts())->sum(fn ($p) => $p->getQuantity());
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Basket lines for templates. */
    public static function lines(\Aimeos\MShop\Order\Item\Iface $basket): array
    {
        $out = [];
        foreach ($basket->getProducts() as $pos => $line) {
            $out[] = [
                'pos' => $pos,
                'id' => (string) $line->getProductId(),
                'name' => $line->getName(),
                'qty' => (int) $line->getQuantity(),
                'unit' => (float) $line->getPrice()->getValue(),
                'total' => (float) $line->getPrice()->getValue() * $line->getQuantity(),
                'image' => $line->getMediaUrl() ? StoreBrand::mediaUrl($line->getMediaUrl()) : null,
            ];
        }
        return $out;
    }
}
