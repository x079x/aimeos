<?php
namespace App\Http\Controllers;

use App\Support\Coupons;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Printable order slip and sales reports. Site-scoped, real data only. */
class MawkebReportsController extends MawkebMerchantController
{
    public function printOrder(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($order, 404);
        $products = DB::table('mshop_order_product')->where('siteid', $site->siteid)->where('parentid', $order->id)->orderBy('pos')->get(['id', 'name', 'prodcode', 'quantity', 'price']);
        $attrs = DB::table('mshop_order_product_attr')->where('siteid', $site->siteid)->whereIn('parentid', $products->pluck('id'))->where('type', 'config')->get(['parentid', 'name'])->groupBy('parentid');
        foreach ($products as $p) { $p->options = ($attrs[$p->id] ?? collect())->pluck('name')->all(); }
        $address = DB::table('mshop_order_address')->where('siteid', $site->siteid)->where('parentid', $order->id)
            ->orderByRaw("case when type = 'delivery' then 0 else 1 end")->first();
        $services = DB::table('mshop_order_service')->where('siteid', $site->siteid)->where('parentid', $order->id)->get(['type', 'code', 'name', 'costs']);
        $cod = null;
        try { $cod = \App\Support\ShipmentDraft::codAmount($order, $services); } catch (\DomainException $e) {}
        $raw = DB::table('mshop_locale_site')->where('siteid', $site->siteid)->first();
        return response()->view('mawkeb.order-print', [
            'site' => $site, 'siteRow' => $raw, 'order' => $order, 'products' => $products, 'address' => $address,
            'delivery' => $services->firstWhere('type', 'delivery'), 'cod' => $cod,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function reports(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $days = in_array((int) $request->query('days'), [7, 30, 90, 365], true) ? (int) $request->query('days') : 30;
        $from = now()->subDays($days)->startOfDay();
        $to = now()->addMinute(); // ctime has second precision: include orders placed this second
        $prevFrom = (clone $from)->subDays($days);
        $canceledSet = [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED];
        $returnedSet = [OrderStatus::DELIVERY_REFUSED, OrderStatus::DELIVERY_RETURNED];
        $window = fn ($a, $b) => DB::table('mshop_order as o')->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $a)->where('o.ctime', '<', $b);
        $base = fn () => $window($from, $to);
        $valid = fn ($q) => $q->whereNotIn('o.statuspayment', $canceledSet)->whereNotIn('o.statusdelivery', $returnedSet);
        $metrics = function ($a, $b) use ($window, $valid, $canceledSet, $returnedSet) {
            $all = $window($a, $b)->count();
            $sales = (float) $valid($window($a, $b))->sum(DB::raw('CAST(o.price AS DECIMAL(12,2))'));
            $count = $valid($window($a, $b))->count();
            return [
                'all' => $all, 'sales' => $sales, 'validCount' => $count, 'aov' => $count ? $sales / $count : 0.0,
                'canceled' => $window($a, $b)->whereIn('o.statuspayment', $canceledSet)->count(),
                'returned' => $window($a, $b)->whereNotIn('o.statuspayment', $canceledSet)->whereIn('o.statusdelivery', $returnedSet)->count(),
                'delivered' => $window($a, $b)->whereNotIn('o.statuspayment', $canceledSet)->where('o.statusdelivery', OrderStatus::DELIVERY_DELIVERED)->count(),
            ];
        };
        $now = $metrics($from, $to);
        $prev = $metrics($prevFrom, $from);
        ['all' => $all, 'sales' => $sales, 'validCount' => $validCount, 'canceled' => $canceled, 'returned' => $returned, 'delivered' => $delivered] = $now;

        $top = DB::table('mshop_order_product as p')->join('mshop_order as o', 'o.id', '=', 'p.parentid')
            ->where('p.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->whereNotIn('o.statuspayment', $canceledSet)->where('p.prodcode', '!=', Coupons::REBATE_CODE)
            ->selectRaw('p.prodid, max(p.name) as name, sum(CAST(p.quantity AS DECIMAL(12,2))) as qty, sum(CAST(p.price AS DECIMAL(12,2)) * CAST(p.quantity AS DECIMAL(12,2))) as revenue')
            ->groupBy('p.prodid')->orderByDesc('qty')->limit(10)->get();

        $zones = DB::table('mshop_order_service as s')->join('mshop_order as o', 'o.id', '=', 's.parentid')
            ->where('s.siteid', $siteId)->where('o.siteid', $siteId)->where('s.type', 'delivery')->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->selectRaw('s.name, count(*) as orders, sum(case when o.statusdelivery in (6, 7) or o.statuspayment in (0, 1, 2) then 1 else 0 end) as failed')
            ->groupBy('s.name')->orderByDesc('orders')->limit(12)->get();

        $cities = DB::table('mshop_order_address as a')->join('mshop_order as o', 'o.id', '=', 'a.parentid')
            ->where('a.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->whereIn('a.type', ['delivery', 'payment'])->selectRaw('trim(a.city) as city, count(distinct o.id) as orders')
            ->groupByRaw('trim(a.city)')->orderByDesc('orders')->limit(8)->get();

        $coupons = DB::table('mshop_order_coupon as c')->join('mshop_order as o', 'o.id', '=', 'c.parentid')
            ->where('c.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->whereNotIn('o.statuspayment', $canceledSet)->selectRaw('c.code, count(distinct o.id) as orders')->groupBy('c.code')->orderByDesc('orders')->get();

        $daily = [];
        $rows = DB::table('mshop_order as o')->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->selectRaw("to_char(o.ctime, 'YYYY-MM-DD') as d, count(*) as n")->groupBy('d')->pluck('n', 'd');
        for ($i = min($days, 30) - 1; $i >= 0; $i--) { $d = now()->subDays($i)->format('Y-m-d'); $daily[] = ['label' => now()->subDays($i)->format('m/d'), 'orders' => (int) ($rows[$d] ?? 0)]; }

        $leads = DB::table('mawkeb_leads')->where('siteid', $siteId)->where('created_at', '>=', $from);
        $leadTotal = (clone $leads)->count();
        $leadWon = (clone $leads)->whereNotNull('order_id')->count();

        if ($request->query('format') === 'csv') {
            return $this->reportCsv($site, $days, $now, $prev, $top, $zones, $cities, $coupons, $daily);
        }
        return view('mawkeb.reports', compact('site', 'days', 'all', 'canceled', 'returned', 'delivered', 'sales', 'validCount', 'top', 'zones', 'cities', 'coupons', 'daily', 'leadTotal', 'leadWon', 'prev') + ['active' => 'reports']);
    }

    private function reportCsv(object $site, int $days, array $now, array $prev, $top, $zones, $cities, $coupons, array $daily)
    {
        return response()->streamDownload(function () use ($days, $now, $prev, $top, $zones, $cities, $coupons, $daily) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(239).chr(187).chr(191));
            $row = fn (array $r) => fputcsv($out, array_map(fn ($v) => preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', (string) $v) ? "'".$v : (string) $v, $r), ',', '"', '');
            $row(['الملخص', 'آخر '.$days.' يوماً', 'الفترة السابقة']);
            foreach (['all' => 'كل الطلبات', 'validCount' => 'طلبات محسوبة', 'sales' => 'المبيعات ₪', 'aov' => 'متوسط الطلب ₪', 'delivered' => 'تم التسليم', 'returned' => 'مرتجع أو مرفوض', 'canceled' => 'ملغي'] as $k => $label) {
                $row([$label, is_float($now[$k]) ? number_format($now[$k], 2, '.', '') : $now[$k], is_float($prev[$k]) ? number_format($prev[$k], 2, '.', '') : $prev[$k]]);
            }
            $row([]); $row(['الأكثر مبيعاً', 'القطع', 'الإيراد ₪']);
            foreach ($top as $t) { $row([$t->name, (float) $t->qty, number_format((float) $t->revenue, 2, '.', '')]); }
            $row([]); $row(['منطقة التوصيل', 'الطلبات', 'فشل']);
            foreach ($zones as $z) { $row([$z->name, $z->orders, $z->failed]); }
            $row([]); $row(['المدينة', 'الطلبات']);
            foreach ($cities as $c) { $row([$c->city, $c->orders]); }
            $row([]); $row(['كود الخصم', 'الطلبات']);
            foreach ($coupons as $c) { $row([$c->code, $c->orders]); }
            $row([]); $row(['اليوم', 'الطلبات']);
            foreach ($daily as $d) { $row([$d['label'], $d['orders']]); }
            fclose($out);
        }, 'report-'.$site->code.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
