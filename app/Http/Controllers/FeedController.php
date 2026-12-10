<?php
namespace App\Http\Controllers;

use App\Support\Coupons;
use App\Support\Storefront;
use App\Support\StoreBrand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Public machine-readable store data: product feed (Google Merchant Center RSS with the g:
 * namespace, also accepted by Meta Commerce Manager; or CSV), XML sitemap and robots.txt.
 * Only published products of the store in the URL are included.
 */
class FeedController extends Controller
{
    private const MAX = 5000;

    /** Published products as feed rows. */
    private function rows(string $locale, string $site): array
    {
        $siteItem = Storefront::site();
        $brand = StoreBrand::name($siteItem);
        $params = ['locale' => $locale, 'site' => $site];
        $cats = collect(Storefront::categories())->keyBy('id');
        $rows = [];
        $cntl = \Aimeos\Controller\Frontend::create(Storefront::context(), 'product')->uses(['text', 'price', 'media', 'catalog'])
            ->compare('!=', 'product.code', Coupons::REBATE_CODE)->sort('-ctime');
        for ($start = 0; $start < self::MAX; $start += 100) {
            $items = (clone $cntl)->slice($start, 100)->search();
            if (!count($items)) { break; }
            $ids = $items->map(fn ($p) => (string) $p->getId())->values()->all();
            $stock = DB::table('mshop_stock')->where('siteid', $siteItem->getSiteId())->where('type', 'default')->whereIn('prodid', $ids)->pluck('stocklevel', 'prodid');
            foreach ($items as $p) {
                $price = $p->getRefItems('price', 'default', 'default')->filter(fn ($x) => (int) $x->getQuantity() <= 1)->first();
                $image = $p->getRefItems('media', 'default', 'default')->first();
                if (!$price || !$image) { continue; } // both are required by the feed specs
                $level = $stock[(string) $p->getId()] ?? null;
                $long = $p->getRefItems('text', 'long', 'default')->first();
                $desc = $long ? trim(html_entity_decode(strip_tags($long->getContent()), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
                $value = (float) $price->getValue();
                $rebate = (float) $price->getRebate();
                $cat = $p->getRefItems('catalog')->first(fn ($c) => $c->getLevel() > 0);
                $rows[] = [
                    'id' => $p->getCode() ?: (string) $p->getId(),
                    'title' => mb_substr($p->getName(), 0, 150),
                    'description' => mb_substr($desc !== '' ? $desc : $p->getName(), 0, 5000),
                    'link' => route('mawkeb.store.product', $params + ['id' => $p->getId(), 'slug' => Storefront::slug($p->getName()) ?: 'p']),
                    'image_link' => Storefront::imageUrl($image, 960),
                    'additional' => $p->getRefItems('media', 'default', 'default')->slice(1, 9)->map(fn ($m) => Storefront::imageUrl($m, 960))->filter()->values()->all(),
                    'availability' => $level === null || (float) $level > 0 ? 'in_stock' : 'out_of_stock',
                    'price' => number_format($rebate > 0 ? $value + $rebate : $value, 2, '.', '').' ILS',
                    'sale_price' => $rebate > 0 ? number_format($value, 2, '.', '').' ILS' : '',
                    'brand' => $brand,
                    'product_type' => $cat ? $cat->getLabel() : '',
                ];
            }
        }
        return $rows;
    }

    public function products(Request $request, string $locale, string $site, string $format)
    {
        $rows = cache()->remember('mawkeb-feed-'.Storefront::site()->getSiteId(), 900, fn () => $this->rows($locale, $site));
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['id', 'title', 'description', 'availability', 'condition', 'price', 'sale_price', 'link', 'image_link', 'additional_image_link', 'brand', 'product_type'], ',', '"', '');
                foreach ($rows as $r) {
                    fputcsv($out, [$r['id'], $r['title'], $r['description'], $r['availability'], 'new', $r['price'], $r['sale_price'], $r['link'], $r['image_link'], implode(',', $r['additional']), $r['brand'], $r['product_type']], ',', '"', '');
                }
                fclose($out);
            }, 'products.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'inline; filename="products.csv"']);
        }
        $x = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>'
            .'<title>'.$x(StoreBrand::name(Storefront::site())).'</title><link>'.$x(route('aimeos_home', ['locale' => $locale, 'site' => $site])).'</link><description>'.$x(StoreBrand::name(Storefront::site())).'</description>';
        foreach ($rows as $r) {
            $xml .= '<item><g:id>'.$x($r['id']).'</g:id><g:title>'.$x($r['title']).'</g:title><g:description>'.$x($r['description']).'</g:description>'
                .'<g:link>'.$x($r['link']).'</g:link><g:image_link>'.$x($r['image_link']).'</g:image_link>';
            foreach ($r['additional'] as $img) { $xml .= '<g:additional_image_link>'.$x($img).'</g:additional_image_link>'; }
            $xml .= '<g:availability>'.$r['availability'].'</g:availability><g:condition>new</g:condition><g:price>'.$r['price'].'</g:price>'
                .($r['sale_price'] !== '' ? '<g:sale_price>'.$r['sale_price'].'</g:sale_price>' : '')
                .'<g:brand>'.$x($r['brand']).'</g:brand>'.($r['product_type'] !== '' ? '<g:product_type>'.$x($r['product_type']).'</g:product_type>' : '')
                .'<g:identifier_exists>no</g:identifier_exists></item>';
        }
        return response($xml.'</channel></rss>', 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=900']);
    }

    public function sitemap(Request $request, string $locale, string $site)
    {
        $siteItem = Storefront::site();
        $params = ['locale' => $locale, 'site' => $site];
        $urls = [[route('aimeos_home', $params), null]];
        foreach (Storefront::categories() as $c) { $urls[] = [route('mawkeb.store.category', $params + ['id' => $c['id'], 'slug' => $c['slug']]), null]; }
        foreach (DB::table('mawkeb_pages')->where('siteid', $siteItem->getSiteId())->where('status', true)->whereNull('url')->get(['slug', 'updated_at']) as $pg) {
            $urls[] = [route('mawkeb.store.page', $params + ['slug' => $pg->slug]), $pg->updated_at];
        }
        $products = DB::table('mshop_product')->where('siteid', $siteItem->getSiteId())->where('status', 1)->where('code', '!=', Coupons::REBATE_CODE)
            ->orderByDesc('id')->limit(self::MAX)->get(['id', 'label', 'mtime']);
        foreach ($products as $p) {
            $urls[] = [route('mawkeb.store.product', $params + ['id' => $p->id, 'slug' => Storefront::slug($p->label) ?: 'p']), $p->mtime];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$loc, $mod]) {
            $xml .= '<url><loc>'.htmlspecialchars($loc, ENT_XML1, 'UTF-8').'</loc>'.($mod ? '<lastmod>'.date('Y-m-d', strtotime((string) $mod)).'</lastmod>' : '').'</url>';
        }
        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** One robots.txt for the whole platform: storefronts are public, consoles are not. */
    public function robots()
    {
        $lines = ['User-agent: *', 'Disallow: /merchant/', 'Disallow: /admin/', 'Disallow: /*/order', 'Disallow: /*/*/order', 'Allow: /', ''];
        foreach (DB::table('mshop_locale_site')->where('status', 1)->where('level', 0)->where('code', '!=', 'default')->orderBy('id')->limit(2000)->pluck('code') as $code) {
            $lines[] = 'Sitemap: '.route('mawkeb.store.sitemap', ['locale' => 'ar', 'site' => $code]);
        }
        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
