<?php
namespace App\Support;

/**
 * Real data from the demo store (MAWKEB_DEFAULT_STORE, "sadeem") for the platform landing page:
 * name, logo, colours and the newest published products. Cached briefly; an empty array means
 * the page falls back to text-only blocks (never invented products).
 */
final class LandingShowcase
{
    public static function get(): array
    {
        $code = (string) config('mawkeb.default_store', 'sadeem');
        return cache()->remember('mawkeb-landing-'.$code, 600, function () use ($code) {
            try {
                Storefront::forStore($code);
                $site = Storefront::site();
                if (!$site || $site->getStatus() < 1) { return []; }
                $brand = StoreBrand::from($site);
                $result = Storefront::products(null, 'new', 1, 12);
                $items = array_values(array_filter($result['items'], fn ($p) => $p['image'] && $p['price'] !== null && $p['in_stock']));
                $params = ['locale' => 'ar', 'site' => $code];
                foreach ($items as &$p) {
                    $p['url'] = route('mawkeb.store.product', $params + ['id' => $p['id'], 'slug' => $p['slug']]);
                }
                return [
                    'code' => $code,
                    'name' => StoreBrand::name($site),
                    'tagline' => $brand['tagline'],
                    'logo' => $site->getLogo() ? StoreBrand::mediaUrl($site->getLogo()) : '',
                    'primary' => $brand['primary'],
                    'on_primary' => $brand['on_primary'],
                    'url' => route('aimeos_home', $params),
                    'total' => (int) $result['total'],
                    'categories' => array_slice(array_map(fn ($c) => $c['label'], Storefront::categories()), 0, 6),
                    'products' => array_slice($items, 0, 8),
                ];
            } catch (\Throwable $e) {
                report($e);
                return [];
            } finally {
                Storefront::reset();
            }
        });
    }
}
