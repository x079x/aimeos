<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Product details beyond price/stock, kept in the product's `mawkeb` config:
 * specifications ([label, value] rows), tags (also indexed as a keyword text so search finds
 * them), page SEO (title/description) and "buy it with" product picks.
 */
final class ProductExtras
{
    public const MAX_RELATED = 8;

    /** "الخامة: قطن" or "الخامة | قطن" per line → [[label, value], …] */
    public static function parseSpecs(?string $raw): array
    {
        $rows = [];
        foreach (preg_split('/\r?\n/', (string) $raw) as $line) {
            $parts = preg_split('/\s*[:|：]\s*/u', trim(strip_tags($line)), 2);
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $rows[] = [mb_substr($parts[0], 0, 40), mb_substr($parts[1], 0, 120)];
            }
        }
        return array_slice($rows, 0, 20);
    }

    public static function parseTags(?string $raw): array
    {
        $seen = [];
        foreach (preg_split('/[,،#\n]+/u', (string) $raw) as $tag) {
            $tag = mb_substr(trim(strip_tags($tag)), 0, 30);
            if ($tag !== '' && !isset($seen[mb_strtolower($tag)])) { $seen[mb_strtolower($tag)] = $tag; }
        }
        return array_values(array_slice($seen, 0, 15));
    }

    /** Values for the product config from a product form request; related ids are re-checked against the site. */
    public static function fromRequest($request, string $siteId, $productId): array
    {
        $related = array_values(array_unique(array_map('intval', (array) $request->input('related', []))));
        $related = array_values(array_diff($related, [(int) $productId]));
        if ($related) {
            $valid = DB::table('mshop_product')->where('siteid', $siteId)->whereIn('id', $related)->where('code', '!=', Coupons::REBATE_CODE)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $related = array_values(array_intersect($related, $valid));
        }
        return [
            'specs' => self::parseSpecs($request->input('specs')),
            'tags' => self::parseTags($request->input('tags')),
            'seo_title' => mb_substr(trim(strip_tags((string) $request->input('seo_title'))), 0, 70),
            'seo_description' => mb_substr(trim(strip_tags((string) $request->input('seo_description'))), 0, 170),
            'related' => array_slice($related, 0, self::MAX_RELATED),
        ];
    }

    public static function forForm(array $mk): array
    {
        return [
            'specs' => implode("\n", array_map(fn ($r) => $r[0].': '.$r[1], (array) ($mk['specs'] ?? []))),
            'tags' => implode('، ', (array) ($mk['tags'] ?? [])),
            'seo_title' => (string) ($mk['seo_title'] ?? ''),
            'seo_description' => (string) ($mk['seo_description'] ?? ''),
            'related' => array_map('strval', (array) ($mk['related'] ?? [])),
        ];
    }

    /** Other products of the store for the "buy it with" picker. */
    public static function choices(string $siteId, ?int $exceptId): array
    {
        return DB::table('mshop_product')->where('siteid', $siteId)->where('code', '!=', Coupons::REBATE_CODE)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->orderBy('label')->limit(500)->pluck('label', 'id')->all();
    }

    /** Keeps one "meta-keyword" text with the tags so the storefront search finds them. */
    public static function syncKeywords($context, $item, string $siteId, array $tags): void
    {
        $texts = $item->getRefItems('text', 'meta-keyword', 'default', false)->filter(fn ($t) => $t->getSiteId() === $siteId);
        $text = $texts->first();
        $content = implode(' ', $tags);
        if (!$text && $content === '') { return; }
        $link = $text ? $item->getListItem('text', 'default', $text->getId(), false) : \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1);
        $text = $text ?: \Aimeos\MShop::create($context, 'text')->create()->setType('meta-keyword')->setDomain('product')->setLanguageId('ar')->setStatus(1);
        $item->addListItem('text', $link, $text->setLabel('tags')->setContent(htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')));
    }
}
