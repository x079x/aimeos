<?php
namespace App\Http\Controllers;

use App\Logistics\ShipmentState;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MAWKEB platform administration. Only verified superusers; every state-changing
 * action is written to mawkeb_audit_log. Merchant data is shown read-only.
 */
class MawkebPlatformController extends Controller
{
    private function guard(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->superuser && $user->hasVerifiedEmail(), 403);
    }

    private function audit(Request $request, string $action, string $type, string $id, array $data = []): void
    {
        DB::table('mawkeb_audit_log')->insert([
            'actor_id' => $request->user()->getKey(), 'actor_email' => $request->user()->email,
            'action' => $action, 'target_type' => $type, 'target_id' => $id,
            'data' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'ip' => $request->ip(), 'created_at' => Carbon::now(),
        ]);
    }

    private function merchantStores()
    {
        return DB::table('mshop_locale_site as site')->where('site.code', '<>', 'default');
    }

    public function overview(Request $request)
    {
        $this->guard($request);
        $live = fn () => DB::table('mshop_order')->where(OrderStatus::scope('mshop_order'))
            ->whereNotIn('statuspayment', [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED])
            ->where('siteid', '<>', DB::table('mshop_locale_site')->where('code', 'default')->value('siteid') ?? '');
        $now = Carbon::now();
        $stats = [
            'stores' => $this->merchantStores()->count(),
            'active' => $this->merchantStores()->where('status', 1)->count(),
            'suspended' => $this->merchantStores()->where('status', 0)->count(),
            'merchants' => DB::table('users')->where('superuser', 0)->count(),
            'verified' => DB::table('users')->where('superuser', 0)->whereNotNull('email_verified_at')->count(),
            'orders' => $live()->count(),
            'today' => $live()->where('ctime', '>=', $now->copy()->startOfDay()->format('Y-m-d H:i:s'))->count(),
            'week' => $live()->where('ctime', '>=', $now->copy()->subDays(6)->startOfDay()->format('Y-m-d H:i:s'))->count(),
            'value' => (float) $live()->selectRaw('coalesce(sum(price),0) + coalesce(sum(costs),0) as v')->value('v'),
            'stuck' => DB::table('mshop_order')->where('statusdelivery', -1)->where('statuspayment', '>=', 4)
                ->where('ctime', '<', $now->copy()->subMinutes(10)->format('Y-m-d H:i:s'))->count(),
        ];
        $shipments = Schema::hasTable('mawkeb_shipments')
            ? DB::table('mawkeb_shipments')->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state') : collect();
        $recentStores = $this->storeQuery()->orderByDesc('site.id')->limit(6)->get();
        $health = [
            'database' => true,
            'worker' => Cache::get('mawkeb:worker:last'),
            'mail' => !in_array(config('mail.default'), ['array', 'log'], true),
            'carrier' => config('mawkeb.carrier.driver'),
            'staging_verify' => (bool) config('mawkeb.staging_verify_link'),
        ];
        return view('mawkeb.platform.overview', compact('stats', 'shipments', 'recentStores', 'health') + ['active' => 'platform', 'site' => null]);
    }

    private function storeQuery()
    {
        return $this->merchantStores()
            ->leftJoin('users as owner', 'owner.id', '=', DB::raw('(select min(u.id) from users u where u.siteid = site.siteid and u.superuser = 0)'))
            ->select('site.id', 'site.siteid', 'site.code', 'site.label', 'site.status', 'site.ctime',
                'owner.id as owner_id', 'owner.name as owner_name', 'owner.email as owner_email', 'owner.mobile as owner_mobile', 'owner.email_verified_at')
            ->selectSub(DB::table('mshop_product')->selectRaw('count(*)')->whereColumn('mshop_product.siteid', 'site.siteid'), 'products')
            ->selectSub(DB::table('mshop_order')->selectRaw('count(*)')->whereColumn('mshop_order.siteid', 'site.siteid')->where(OrderStatus::scope('mshop_order')), 'orders')
            ->selectSub(DB::table('mshop_order')->selectRaw('max(ctime)')->whereColumn('mshop_order.siteid', 'site.siteid')->where(OrderStatus::scope('mshop_order')), 'last_order');
    }

    public function stores(Request $request)
    {
        $this->guard($request);
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $filter = $request->query('filter');
        $query = $this->storeQuery();
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('site.label', 'ilike', '%'.$q.'%')->orWhere('site.code', 'ilike', '%'.$q.'%')
                ->orWhere('owner.email', 'ilike', '%'.$q.'%')->orWhere('owner.name', 'ilike', '%'.$q.'%')->orWhere('owner.mobile', 'ilike', '%'.$q.'%'));
        }
        if ($filter === 'suspended') { $query->where('site.status', 0); }
        if ($filter === 'unverified') { $query->whereNull('owner.email_verified_at'); }
        $stores = $query->orderByDesc('site.id')->paginate(25)->withQueryString();
        return response()->view('mawkeb.platform.stores', compact('stores', 'q', 'filter') + ['active' => 'platform', 'site' => null])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $id)
    {
        $this->guard($request);
        $store = $this->storeQuery()->where('site.id', $id)->first();
        abort_unless($store, 404);
        $metrics = \App\Support\MerchantMetrics::forSite((string) $store->siteid);
        $services = DB::table('mshop_service')->where('siteid', $store->siteid)->where('status', 1)->pluck('code')->all();
        $shipments = Schema::hasTable('mawkeb_shipments')
            ? DB::table('mawkeb_shipments')->where('siteid', $store->siteid)->orderByDesc('id')->limit(10)->get() : collect();
        $audit = DB::table('mawkeb_audit_log')->where('target_type', 'store')->where('target_id', (string) $store->id)->orderByDesc('id')->limit(20)->get();
        return response()->view('mawkeb.platform.store', compact('store', 'metrics', 'services', 'shipments', 'audit') + ['active' => 'platform', 'site' => null])->header('Cache-Control', 'private, no-store');
    }

    public function setStatus(Request $request, string $id)
    {
        $this->guard($request);
        $data = $request->validate(['status' => ['required', 'in:0,1'], 'reason' => ['required_if:status,0', 'nullable', 'string', 'max:300']],
            ['reason.required_if' => 'اكتب سبب الإيقاف.']);
        $site = $this->merchantStores()->where('id', $id)->first();
        abort_unless($site, 404);
        $context = app('aimeos.context')->get(false);
        $manager = \Aimeos\MShop::create($context, 'locale/site');
        $item = $manager->get((string) $site->id);
        $manager->save($item->setStatus((int) $data['status']));
        $context->cache()->deleteByTags(['locale', 'site']);
        $this->audit($request, $data['status'] === '1' ? 'store.activate' : 'store.suspend', 'store', (string) $site->id,
            ['code' => $site->code, 'reason' => trim(strip_tags((string) ($data['reason'] ?? '')))]);
        return back()->with('success', $data['status'] === '1' ? 'تم تفعيل المتجر.' : 'تم إيقاف المتجر. لن يتمكن الزبائن من الطلب منه.');
    }

    public function shipments(Request $request)
    {
        $this->guard($request);
        $state = in_array($request->query('state'), array_keys(ShipmentState::LABELS), true) ? $request->query('state') : null;
        $rows = Schema::hasTable('mawkeb_shipments')
            ? DB::table('mawkeb_shipments')->when($state, fn ($q) => $q->where('state', $state))->orderByDesc('id')->paginate(30)->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 30);
        $counts = Schema::hasTable('mawkeb_shipments') ? DB::table('mawkeb_shipments')->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state') : collect();
        return response()->view('mawkeb.platform.shipments', compact('rows', 'state', 'counts') + ['active' => 'platform', 'site' => null])->header('Cache-Control', 'private, no-store');
    }

    public function audit_log(Request $request)
    {
        $this->guard($request);
        $rows = DB::table('mawkeb_audit_log')->orderByDesc('id')->paginate(50);
        return response()->view('mawkeb.platform.audit', compact('rows') + ['active' => 'platform', 'site' => null])->header('Cache-Control', 'private, no-store');
    }
}
