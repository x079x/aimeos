<?php
namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Merchant-scoped dashboard metrics. Every query is filtered by the merchant's
 * Aimeos site ID; nothing here is estimated or fabricated.
 */
final class MerchantMetrics
{
    public const LOW_STOCK_THRESHOLD = 5;

    public static function forSite(string $siteId): array
    {
        $products = DB::table('mshop_product')->where('siteid', $siteId)->where('code', '!=', \App\Support\Coupons::REBATE_CODE);
        $all = fn () => DB::table('mshop_order')->where('siteid', $siteId)->where(OrderStatus::scope('mshop_order'));
        // Live orders: everything placed except cancelled ones.
        $orders = fn () => $all()->whereNotIn('statuspayment', [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED]);

        $byStatus = $orders()->selectRaw('statusdelivery, count(*) as total')->groupBy('statusdelivery')->pluck('total', 'statusdelivery');
        $count = fn (int $status) => (int) ($byStatus[$status] ?? 0);

        $now = Carbon::now();
        $since = fn (Carbon $from) => $orders()->where('ctime', '>=', $from->format('Y-m-d H:i:s'))->count();

        // Sales value = products + delivery costs of orders that are not refused, returned or lost.
        $sales = $orders()->whereNotIn('statusdelivery', [OrderStatus::DELIVERY_LOST, OrderStatus::DELIVERY_REFUSED, OrderStatus::DELIVERY_RETURNED])
            ->selectRaw('coalesce(sum(price),0) as price, coalesce(sum(costs),0) as costs')->first();
        $delivered = $orders()->where('statusdelivery', OrderStatus::DELIVERY_DELIVERED)
            ->selectRaw('coalesce(sum(price),0) + coalesce(sum(costs),0) as total')->value('total');

        $lowStock = DB::table('mshop_stock as stock')
            ->join('mshop_product as product', function ($join) {
                // stock.prodid is a string reference column while product.id is an integer.
                $join->on(DB::raw('CAST(product.id AS VARCHAR(36))'), '=', 'stock.prodid')->on('product.siteid', '=', 'stock.siteid');
            })
            ->where('stock.siteid', $siteId)->whereNotNull('stock.stocklevel')
            ->where('stock.stocklevel', '<=', self::LOW_STOCK_THRESHOLD)
            ->where('product.status', 1)
            ->orderBy('stock.stocklevel')->limit(5)
            ->get(['product.id', 'product.label', 'stock.stocklevel']);

        $recent = $all()->orderByDesc('id')->limit(5)
            ->get(['id', 'invoiceno', 'ctime', 'price', 'costs', 'currencyid', 'statusdelivery', 'statuspayment']);

        $from = $now->copy()->subDays(13)->startOfDay();
        $byDay = $orders()->where('ctime', '>=', $from->format('Y-m-d H:i:s'))
            ->selectRaw("to_char(ctime, 'YYYY-MM-DD') as d, count(*) as n, coalesce(sum(price),0) + coalesce(sum(costs),0) as v")
            ->groupBy('d')->get()->keyBy('d');
        $daily = [];
        for ($day = $from->copy(); $day->lte($now); $day->addDay()) {
            $key = $day->format('Y-m-d');
            $daily[] = ['date' => $key, 'label' => $day->format('d/m'), 'orders' => (int) ($byDay[$key]->n ?? 0), 'value' => (float) ($byDay[$key]->v ?? 0)];
        }

        return [
            'daily' => $daily,
            'products' => (clone $products)->count(),
            'active' => (clone $products)->where('status', 1)->count(),
            'orders' => (int) $byStatus->sum(),
            'new' => $count(OrderStatus::DELIVERY_UNFINISHED),
            'pending' => $count(OrderStatus::DELIVERY_PENDING),
            'progress' => $count(OrderStatus::DELIVERY_PROGRESS),
            'dispatched' => $count(OrderStatus::DELIVERY_DISPATCHED),
            'delivered' => $count(OrderStatus::DELIVERY_DELIVERED),
            'refused' => $count(OrderStatus::DELIVERY_REFUSED),
            'returned' => $count(OrderStatus::DELIVERY_RETURNED),
            'canceled' => $all()->whereIn('statuspayment', [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED])->count(),
            'today' => $since($now->copy()->startOfDay()),
            'week' => $since($now->copy()->subDays(6)->startOfDay()),
            'month' => $since($now->copy()->startOfMonth()),
            'sales' => number_format((float) ($sales->price ?? 0) + (float) ($sales->costs ?? 0), 2, '.', ''),
            'delivered_value' => number_format((float) $delivered, 2, '.', ''),
            'low_stock' => $lowStock,
            'recent' => $recent,
        ];
    }
}
