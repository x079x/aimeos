<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Builds a ZIP with one store's data: settings, categories, products, orders with lines,
 * customers, coupons, delivery zones, pages and team (no password hashes or tokens).
 * Everything is read with the store's siteid only.
 */
final class StoreExport
{
    private static function csv(iterable $rows, array $header): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, chr(239).chr(187).chr(191));
        fputcsv($out, $header, ',', '"', '');
        $safe = fn ($v) => preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', (string) $v) ? "'".$v : (string) $v;
        foreach ($rows as $r) { fputcsv($out, array_map($safe, array_values((array) $r)), ',', '"', ''); }
        rewind($out);
        $data = stream_get_contents($out);
        fclose($out);
        return (string) $data;
    }

    public static function build(object $site): string
    {
        $sid = (string) $site->siteid;
        $path = tempnam(sys_get_temp_dir(), 'mkexp');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $config = json_decode((string) $site->config, true) ?: [];
        $zip->addFromString('store.json', json_encode([
            'code' => $site->code, 'label' => $site->label, 'status' => (int) $site->status, 'created' => $site->ctime,
            'settings' => $config['mawkeb'] ?? [], 'exported_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $zip->addFromString('categories.csv', self::csv(DB::table('mshop_catalog')->where('siteid', $sid)->where('level', '>', 0)->orderBy('nleft')
            ->get(['id', 'code', 'label', 'status']), ['id', 'code', 'name', 'status']));

        $prices = DB::table('mshop_product_list as l')->join('mshop_price as p', 'p.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->where('l.siteid', $sid)->where('l.domain', 'price')->where('p.quantity', '<=', 1)->get(['l.parentid', 'p.value', 'p.rebate'])->keyBy('parentid');
        $stock = DB::table('mshop_stock')->where('siteid', $sid)->where('type', 'default')->pluck('stocklevel', 'prodid');
        $media = DB::table('mshop_product_list as l')->join('mshop_media as m', 'm.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->where('l.siteid', $sid)->where('l.domain', 'media')->orderBy('l.pos')->get(['l.parentid', 'm.link'])->groupBy('parentid');
        $products = DB::table('mshop_product')->where('siteid', $sid)->where('code', '!=', Coupons::REBATE_CODE)->orderBy('id')->get(['id', 'code', 'label', 'status', 'config', 'ctime'])
            ->map(fn ($p) => [$p->id, $p->code, $p->label, $p->status, $prices[$p->id]->value ?? '', $prices[$p->id]->rebate ?? '', $stock[(string) $p->id] ?? '',
                ($media[$p->id] ?? collect())->map(fn ($m) => StoreBrand::mediaUrl($m->link))->implode(' '), $p->config, $p->ctime]);
        $zip->addFromString('products.csv', self::csv($products, ['id', 'code', 'name', 'status', 'price', 'rebate', 'stock', 'images', 'settings_json', 'created']));
        $zip->addFromString('variant_stock.csv', self::csv(DB::table('mawkeb_variant_stock')->where('siteid', $sid)->orderBy('prodid')->get(['prodid', 'size', 'color', 'qty']), ['product_id', 'size', 'color', 'qty']));

        $orders = DB::table('mshop_order as o')->leftJoin('mshop_order_address as a', fn ($j) => $j->on('a.parentid', '=', 'o.id')->on('a.siteid', '=', 'o.siteid')->where('a.type', 'payment'))
            ->leftJoin('mshop_order_service as s', fn ($j) => $j->on('s.parentid', '=', 'o.id')->on('s.siteid', '=', 'o.siteid')->where('s.type', 'delivery'))
            ->where('o.siteid', $sid)->where(OrderStatus::scope('o'))->orderBy('o.id')
            ->get(['o.id', 'o.ctime', 'o.channel', 'o.statuspayment', 'o.statusdelivery', 'o.price', 'o.costs', 'a.firstname', 'a.lastname', 'a.mobile', 'a.city', 'a.address1', 's.name as zone', 'o.comment'])
            ->map(fn ($o) => [$o->id, $o->ctime, $o->channel, OrderStatus::deliveryLabel((int) $o->statusdelivery, (int) $o->statuspayment), $o->price, $o->costs,
                trim($o->firstname.' '.$o->lastname), $o->mobile, $o->city, $o->address1, $o->zone, $o->comment]);
        $zip->addFromString('orders.csv', self::csv($orders, ['id', 'created', 'channel', 'status', 'products_total', 'delivery', 'customer', 'phone', 'city', 'address', 'zone', 'notes']));
        $zip->addFromString('order_lines.csv', self::csv(DB::table('mshop_order_product')->where('siteid', $sid)->orderBy('parentid')->orderBy('pos')
            ->get(['parentid', 'prodid', 'prodcode', 'name', 'quantity', 'price', 'rebate']), ['order_id', 'product_id', 'code', 'name', 'qty', 'unit_price', 'rebate']));
        $zip->addFromString('customers.csv', self::csv(DB::table('mawkeb_customers')->where('siteid', $sid)->get(['phone', 'tag', 'note', 'updated_at']), ['phone', 'tag', 'note', 'updated']));
        $zip->addFromString('coupons.csv', self::csv(collect(Coupons::list($sid))->map(fn ($c) => [$c['code'], $c['type'], $c['value'], $c['min_total'], $c['used'], $c['ends_at'], $c['active'] ? 1 : 0]), ['code', 'type', 'value', 'min_total', 'used', 'ends_at', 'active']));
        $zip->addFromString('delivery_zones.csv', self::csv(DB::table('mshop_service')->where('siteid', $sid)->where('type', 'delivery')->orderBy('pos')->get(['code', 'label', 'status', 'config']), ['code', 'name', 'status', 'config']));
        $zip->addFromString('pages.csv', self::csv(DB::table('mawkeb_pages')->where('siteid', $sid)->orderBy('position')->get(['slug', 'title', 'url', 'place', 'status', 'body']), ['slug', 'title', 'url', 'place', 'status', 'body']));
        $zip->addFromString('team.csv', self::csv(DB::table('users')->where('siteid', $sid)->orderBy('id')->get(['name', 'email', 'mobile', 'mawkeb_role', 'mawkeb_disabled_at', 'created_at']), ['name', 'email', 'mobile', 'role', 'disabled_at', 'created']));
        $zip->addFromString('README.txt', "MAWKEB store export: {$site->code}\nCSV files are UTF-8 (open in Excel or Google Sheets).\nImages are listed by URL in products.csv.\nPasswords and access tokens are never exported.\n");
        $zip->close();
        return $path;
    }
}
