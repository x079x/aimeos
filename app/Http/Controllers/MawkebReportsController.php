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
        $base = fn () => DB::table('mshop_order as o')->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from);
        $valid = fn ($q) => $q->where('o.statuspayment', '!=', OrderStatus::PAY_CANCELED)->where('o.statusdelivery', '!=', 7);

        $all = $base()->count();
        $canceled = $base()->where('o.statuspayment', OrderStatus::PAY_CANCELED)->count();
        $returned = $base()->where('o.statusdelivery', 7)->count();
        $delivered = $base()->where('o.statusdelivery', 6)->count();
        $sales = (float) $valid($base())->sum(DB::raw('CAST(o.price AS DECIMAL(12,2))'));
        $validCount = $valid($base())->count();

        $top = DB::table('mshop_order_product as p')->join('mshop_order as o', 'o.id', '=', 'p.parentid')
            ->where('p.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->where('o.statuspayment', '!=', OrderStatus::PAY_CANCELED)->where('p.prodcode', '!=', Coupons::REBATE_CODE)
            ->selectRaw('p.prodid, max(p.name) as name, sum(CAST(p.quantity AS DECIMAL(12,2))) as qty, sum(CAST(p.price AS DECIMAL(12,2)) * CAST(p.quantity AS DECIMAL(12,2))) as revenue')
            ->groupBy('p.prodid')->orderByDesc('qty')->limit(10)->get();

        $zones = DB::table('mshop_order_service as s')->join('mshop_order as o', 'o.id', '=', 's.parentid')
            ->where('s.siteid', $siteId)->where('o.siteid', $siteId)->where('s.type', 'delivery')->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->selectRaw('s.name, count(*) as orders, sum(case when o.statusdelivery = 7 or o.statuspayment = 1 then 1 else 0 end) as failed')
            ->groupBy('s.name')->orderByDesc('orders')->limit(12)->get();

        $cities = DB::table('mshop_order_address as a')->join('mshop_order as o', 'o.id', '=', 'a.parentid')
            ->where('a.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->whereIn('a.type', ['delivery', 'payment'])->selectRaw('trim(a.city) as city, count(distinct o.id) as orders')
            ->groupByRaw('trim(a.city)')->orderByDesc('orders')->limit(8)->get();

        $coupons = DB::table('mshop_order_coupon as c')->join('mshop_order as o', 'o.id', '=', 'c.parentid')
            ->where('c.siteid', $siteId)->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->where('o.statuspayment', '!=', OrderStatus::PAY_CANCELED)->selectRaw('c.code, count(distinct o.id) as orders')->groupBy('c.code')->orderByDesc('orders')->get();

        $daily = [];
        $rows = DB::table('mshop_order as o')->where('o.siteid', $siteId)->where(OrderStatus::scope('o'))->where('o.ctime', '>=', $from)
            ->selectRaw("to_char(o.ctime, 'YYYY-MM-DD') as d, count(*) as n")->groupBy('d')->pluck('n', 'd');
        for ($i = min($days, 30) - 1; $i >= 0; $i--) { $d = now()->subDays($i)->format('Y-m-d'); $daily[] = ['label' => now()->subDays($i)->format('m/d'), 'orders' => (int) ($rows[$d] ?? 0)]; }

        $leads = DB::table('mawkeb_leads')->where('siteid', $siteId)->where('created_at', '>=', $from);
        $leadTotal = (clone $leads)->count();
        $leadWon = (clone $leads)->whereNotNull('order_id')->count();

        return view('mawkeb.reports', compact('site', 'days', 'all', 'canceled', 'returned', 'delivered', 'sales', 'validCount', 'top', 'zones', 'cities', 'coupons', 'daily', 'leadTotal', 'leadWon') + ['active' => 'reports']);
    }
}
