<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Signals that help a merchant spot fake or risky cash-on-delivery orders, computed from the
 * store's own data only (site-scoped). Nothing here blocks an order by itself except the
 * merchant's blocklist and the per-hour limit, which checkout enforces.
 */
final class OrderRisk
{
    public const DEFAULT_MAX_PER_HOUR = 3;

    public static function maxPerHour(array $brandConfig): int
    {
        $v = $brandConfig['protect_max_hour'] ?? self::DEFAULT_MAX_PER_HOUR;
        return max(0, min(50, (int) $v));
    }

    public static function isBlocked(string $siteId, ?string $phone): bool
    {
        return $phone !== null && DB::table('mawkeb_blocked_phones')->where('siteid', $siteId)->where('phone', $phone)->exists();
    }

    public static function recentCount(string $siteId, string $phone, int $minutes = 60): int
    {
        return DB::table('mawkeb_order_flags')->where('siteid', $siteId)->where('phone', $phone)
            ->where('created_at', '>', now()->subMinutes($minutes))->count();
    }

    public static function record(string $siteId, int $orderId, ?string $phone): void
    {
        DB::table('mawkeb_order_flags')->updateOrInsert(['siteid' => $siteId, 'order_id' => $orderId], ['phone' => $phone, 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * @param array<int,string> $phones order id => raw phone
     * @return array<int,array{phone:?string,valid:bool,blocked:bool,others:int,recent:int,bad:int,confirmed:bool,level:string,reasons:array}>
     */
    public static function forOrders(string $siteId, array $phones): array
    {
        if (!$phones) { return []; }
        $norm = [];
        foreach ($phones as $id => $raw) { $norm[$id] = Phone::normalize($raw); }
        $known = array_values(array_unique(array_filter($norm)));
        $blocked = $known ? DB::table('mawkeb_blocked_phones')->where('siteid', $siteId)->whereIn('phone', $known)->pluck('phone')->flip()->all() : [];
        $confirmed = DB::table('mawkeb_order_flags')->where('siteid', $siteId)->whereIn('order_id', array_keys($phones))->whereNotNull('confirmed_at')->pluck('order_id')->flip()->all();
        // Every order of this store placed from the same numbers (address mobile, normalised here).
        $history = [];
        if ($known) {
            $variants = [];
            foreach ($known as $p) { array_push($variants, $p, substr($p, 1), '+970'.substr($p, 1), '+972'.substr($p, 1)); }
            $rows = DB::table('mshop_order_address as a')->join('mshop_order as o', 'o.id', '=', 'a.parentid')
                ->where('a.siteid', $siteId)->where('o.siteid', $siteId)->whereIn('a.mobile', $variants)->where(OrderStatus::scope('o'))
                ->select('o.id', 'o.ctime', 'o.statusdelivery', 'o.statuspayment', 'a.mobile')->distinct()->get();
            foreach ($rows as $r) { $history[Phone::normalize($r->mobile)][(int) $r->id] = $r; }
        }
        $out = [];
        foreach ($phones as $id => $raw) {
            $p = $norm[$id];
            $mine = $p ? ($history[$p] ?? []) : [];
            $self = $mine[$id] ?? null;
            unset($mine[$id]);
            $recent = 0; $bad = 0;
            foreach ($mine as $o) {
                if ($self && abs(strtotime($o->ctime) - strtotime($self->ctime)) <= 86400) { $recent++; }
                if ((int) $o->statusdelivery === 7 || in_array((int) $o->statuspayment, [1, 2], true)) { $bad++; }
            }
            $reasons = [];
            if (!$p) { $reasons[] = 'رقم الهاتف غير صالح'; }
            if (isset($blocked[$p])) { $reasons[] = 'الرقم محظور'; }
            if ($bad) { $reasons[] = $bad === 1 ? 'طلب سابق ملغي أو مرتجع' : $bad.' طلبات سابقة ملغاة أو مرتجعة'; }
            if ($recent) { $reasons[] = $recent === 1 ? 'طلب آخر من نفس الرقم خلال 24 ساعة' : $recent.' طلبات أخرى من نفس الرقم خلال 24 ساعة'; }
            $level = (!$p || isset($blocked[$p]) || $bad) ? 'high' : ($recent ? 'medium' : 'none');
            $out[$id] = ['phone' => $p, 'valid' => (bool) $p, 'blocked' => isset($blocked[$p]), 'others' => count($mine), 'recent' => $recent,
                'bad' => $bad, 'confirmed' => isset($confirmed[$id]), 'level' => $level, 'reasons' => $reasons];
        }
        return $out;
    }
}
