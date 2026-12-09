<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Stock per size/colour combination. A product without rows here keeps using its single
 * Aimeos stock level. With rows, the Aimeos stock level is kept equal to their sum (so Aimeos'
 * own reservation keeps working) and every combination is checked and counted separately.
 * Labels are stored lower-cased; "" stands for "no size" / "no colour".
 */
final class VariantStock
{
    public static function key(?string $size, ?string $color): string
    {
        return mb_strtolower(trim((string) $size)).'|'.mb_strtolower(trim((string) $color));
    }

    /** @return array<string,int> key => qty */
    public static function forProduct(string $siteId, int|string $prodId): array
    {
        $out = [];
        foreach (DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $prodId)->get(['size', 'color', 'qty']) as $r) {
            $out[$r->size.'|'.$r->color] = (int) $r->qty;
        }
        return $out;
    }

    /**
     * Replaces the grid of one product. $grid[sizeIndex][colorIndex] = qty, indexes into the
     * product's size and colour lists (an empty list counts as one "none" entry).
     * Returns the total, or null when the product has no options (grid not used).
     */
    public static function save(string $siteId, int|string $prodId, array $sizes, array $colors, array $grid): ?int
    {
        if (!$sizes && !$colors) {
            DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $prodId)->delete();
            return null;
        }
        $sizes = $sizes ?: [''];
        $colors = $colors ?: [''];
        $keep = [];
        $total = 0;
        DB::transaction(function () use ($siteId, $prodId, $sizes, $colors, $grid, &$keep, &$total) {
            foreach ($sizes as $i => $size) {
                foreach ($colors as $j => $color) {
                    $qty = max(0, min(1000000, (int) ($grid[$i][$j] ?? 0)));
                    $s = mb_strtolower(trim($size)); $c = mb_strtolower(trim($color));
                    DB::table('mawkeb_variant_stock')->updateOrInsert(['siteid' => $siteId, 'prodid' => (int) $prodId, 'size' => $s, 'color' => $c], ['qty' => $qty, 'updated_at' => now(), 'created_at' => now()]);
                    $keep[] = $s.'|'.$c;
                    $total += $qty;
                }
            }
            foreach (DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $prodId)->get(['id', 'size', 'color']) as $r) {
                if (!in_array($r->size.'|'.$r->color, $keep, true)) {
                    DB::table('mawkeb_variant_stock')->where('id', $r->id)->delete();
                }
            }
        });
        return $total;
    }

    /** Available quantity for a combination, or null when the product does not track variants. */
    public static function available(string $siteId, int|string $prodId, ?string $size, ?string $color): ?int
    {
        $rows = self::forProduct($siteId, $prodId);
        if (!$rows) { return null; }
        return $rows[self::key($size, $color)] ?? 0;
    }

    /** Order lines with their chosen size/colour labels. */
    private static function lines(string $siteId, int $orderId): array
    {
        $lines = [];
        foreach (DB::table('mshop_order_product')->where('siteid', $siteId)->where('parentid', $orderId)->get(['id', 'prodid', 'quantity']) as $p) {
            $attrs = DB::table('mshop_order_product_attr')->where('siteid', $siteId)->where('parentid', $p->id)->where('type', 'config')->pluck('name', 'code');
            $lines[] = ['prodid' => (int) $p->prodid, 'qty' => (int) round((float) $p->quantity), 'size' => $attrs['size'] ?? '', 'color' => $attrs['color'] ?? ''];
        }
        return $lines;
    }

    private static function move(string $siteId, int $orderId, int $sign): void
    {
        foreach (self::lines($siteId, $orderId) as $l) {
            $q = DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', $l['prodid'])
                ->where('size', mb_strtolower(trim($l['size'])))->where('color', mb_strtolower(trim($l['color'])));
            if ($sign < 0) {
                $q->update(['qty' => DB::raw('greatest(qty - '.(int) $l['qty'].', 0)'), 'updated_at' => now()]);
            } else {
                $q->update(['qty' => DB::raw('qty + '.(int) $l['qty']), 'updated_at' => now()]);
            }
        }
    }

    /** Counts a placed order against the combinations (once). */
    public static function take(string $siteId, int $orderId): void
    {
        DB::transaction(function () use ($siteId, $orderId) {
            $n = DB::table('mawkeb_order_flags')->where('siteid', $siteId)->where('order_id', $orderId)->where('variant_stock_taken', false)
                ->update(['variant_stock_taken' => true, 'updated_at' => now()]);
            if ($n === 1) { self::move($siteId, $orderId, -1); }
        });
    }

    /** Gives a canceled order's quantities back (once). */
    public static function release(string $siteId, int $orderId): void
    {
        DB::transaction(function () use ($siteId, $orderId) {
            $n = DB::table('mawkeb_order_flags')->where('siteid', $siteId)->where('order_id', $orderId)->where('variant_stock_taken', true)
                ->update(['variant_stock_taken' => false, 'updated_at' => now()]);
            if ($n === 1) { self::move($siteId, $orderId, 1); }
        });
    }
}
