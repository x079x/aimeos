<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/ready', function() {
    return 'OK';
});

// for reverse proxies issuing TLS certificates on demand (e.g. Caddy "ask")
Route::get('/domain-check', function(\Illuminate\Http\Request $request) {
    return \App\Http\Middleware\TrustHosts::shop((string) $request->query('domain')) ? 'OK' : abort(404);
});

$params = [];
$conf = ['prefix' => '', 'where' => []];

if( config( 'app.shop_multilocale' ) )
{
    $conf['prefix'] .= '{locale}';
    $conf['where']['locale'] = '[a-z]{2}(\_[A-Z]{2})?';
    $params = ['locale' => app()->getLocale()];
}

if( config( 'app.shop_multishop' ) )
{
    // shops routed by domain or subdomain, e.g. "{site}" or "{site}.example.com"
    if( $domain = \App\Http\Middleware\TrustHosts::domain() ) {
        $conf['domain'] = $domain;
    } else {
        $conf['prefix'] .= '/{site}';
    }

    $conf['where']['site'] = '[A-Za-z0-9\.\-]+';
}

if( $conf['prefix'] )
{
    Route::view('/', 'mawkeb.home')->name('mawkeb.home');
}

Route::get('/merchant/dashboard', function (\Illuminate\Http\Request $request) {
    $user = $request->user();
    $site = \Illuminate\Support\Facades\DB::table('mshop_locale_site')->where('siteid', (string) $user->siteid)->where('status', 1)->first();
    $code = $site->code ?? 'default';
    $params = ['locale' => 'ar', 'site' => $code];
    $verified = $user->hasVerifiedEmail();
    $hasSite = $site !== null;
    if ($hasSite && !$user->superuser && !app('\\Aimeos\\Shop\\Base\\Support')->checkUserGroup($user, ['admin', 'editor'])) {
        // Customer accounts share the login form with merchants: send them to their
        // own store account instead of failing with 403 on the merchant dashboard.
        return redirect()->route('aimeos_shop_account', $params);
    }
    $counts = [];
    $setup = ['verified' => $verified, 'delivery' => false, 'cod' => false, 'product' => false, 'published' => false, 'order' => false];
    if ($verified && $hasSite) {
        $counts = \App\Support\MerchantMetrics::forSite((string) $site->siteid);
        $services = \Illuminate\Support\Facades\DB::table('mshop_service')->where('siteid', (string) $site->siteid)
            ->where('status', 1)->whereIn('code', ['mawkeb-cod', 'mawkeb-westbank', 'mawkeb-jerusalem', 'mawkeb-interior'])->pluck('code')->all();
        $setup['cod'] = in_array('mawkeb-cod', $services, true);
        $setup['delivery'] = count(array_diff($services, ['mawkeb-cod'])) > 0;
        $setup['product'] = $counts['products'] > 0;
        $setup['published'] = $counts['active'] > 0;
        $setup['order'] = $counts['orders'] > 0;
    }
    return view('mawkeb.dashboard', [
        'user' => $user, 'verified' => $verified, 'hasSite' => $hasSite,
        'storeCode' => $code,
        'siteLabel' => $site->label ?? 'متاجر موكب',
        'counts' => $counts, 'setup' => $setup, 'site' => $site, 'active' => 'dashboard',
        'storeUrl' => route('aimeos_home', $params),
        'adminUrl' => url('/admin/'.rawurlencode($code).'/jqadm/search/dashboard'),
        'logoutUrl' => route('logout', $params),
        'verifyUrl' => route('verification.notice', $params),
    ]);
})->middleware('auth')->name('mawkeb.dashboard');

Route::get('/merchant/platform', function (\Illuminate\Http\Request $request) {
    abort_unless($request->user()->superuser && $request->user()->hasVerifiedEmail(), 403);
    $stores = \Illuminate\Support\Facades\DB::table('mshop_locale_site as site')
        ->select('site.label', 'site.code', 'site.status')
        ->selectSub(\Illuminate\Support\Facades\DB::table('users')->selectRaw('count(*)')->whereColumn('siteid','site.siteid'), 'accounts')
        ->selectSub(\Illuminate\Support\Facades\DB::table('users')->selectRaw('count(*)')->whereColumn('siteid','site.siteid')->whereNotNull('email_verified_at'), 'verified_accounts')
        ->selectSub(\Illuminate\Support\Facades\DB::table('mshop_product')->selectRaw('count(*)')->whereColumn('siteid', 'site.siteid'), 'products')
        ->selectSub(\Illuminate\Support\Facades\DB::table('mshop_order')->selectRaw('count(*)')->whereColumn('siteid', 'site.siteid'), 'orders')
        ->when($request->filled('q'), function ($query) use ($request) {
            $q = substr((string)$request->query('q'),0,100);
            $query->where(fn($scope)=>$scope->where('site.label','ilike','%'.$q.'%')->orWhere('site.code','ilike','%'.$q.'%'));
        })->orderBy('site.id')->paginate(25)->withQueryString();
    return response()->view('mawkeb.platform', compact('stores'))->header('Cache-Control','private, no-store');
})->middleware('auth')->name('mawkeb.platform');

Route::middleware('auth')->prefix('merchant')->group(function () {
    Route::patch('settings/services', [\App\Http\Controllers\MawkebMerchantController::class, 'updateServices'])->name('mawkeb.services.update');
    Route::patch('orders/{id}/delivery', [\App\Http\Controllers\MawkebMerchantController::class, 'updateDelivery'])->whereNumber('id')->name('mawkeb.orders.delivery');
    Route::get('settings', [\App\Http\Controllers\MawkebMerchantController::class, 'settings'])->name('mawkeb.settings');
    Route::get('appearance', [\App\Http\Controllers\MawkebMerchantController::class, 'appearance'])->name('mawkeb.appearance');
    Route::post('appearance', [\App\Http\Controllers\MawkebMerchantController::class, 'updateAppearance'])->middleware('throttle:20,1')->name('mawkeb.appearance.update');
    Route::patch('settings', [\App\Http\Controllers\MawkebMerchantController::class, 'updateSettings'])->name('mawkeb.settings.update');
    Route::get('products', [\App\Http\Controllers\MawkebMerchantController::class, 'products'])->name('mawkeb.products');
    Route::get('products/create', [\App\Http\Controllers\MawkebMerchantController::class, 'createProduct'])->name('mawkeb.products.create');
    Route::post('products', [\App\Http\Controllers\MawkebMerchantController::class, 'storeProduct'])->name('mawkeb.products.store');
    Route::post('products/bulk', [\App\Http\Controllers\MawkebMerchantController::class, 'bulkProducts'])->middleware('throttle:30,1')->name('mawkeb.products.bulk');
    Route::post('products/{id}/duplicate', [\App\Http\Controllers\MawkebMerchantController::class, 'duplicateProduct'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.products.duplicate');
    Route::get('products/{id}/edit', [\App\Http\Controllers\MawkebMerchantController::class, 'editProduct'])->whereNumber('id')->name('mawkeb.products.edit');
    Route::patch('products/{id}', [\App\Http\Controllers\MawkebMerchantController::class, 'updateProduct'])->whereNumber('id')->name('mawkeb.products.update');
    Route::post('orders/{id}/shipment', [\App\Http\Controllers\MawkebMerchantController::class, 'queueShipment'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.shipment.queue');
    Route::post('orders/{id}/shipment/retry', [\App\Http\Controllers\MawkebMerchantController::class, 'retryShipment'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.shipment.retry');
    Route::post('orders/{id}/notes', [\App\Http\Controllers\MawkebMerchantController::class, 'addNote'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.orders.notes');
    Route::post('orders/{id}/cancel', [\App\Http\Controllers\MawkebMerchantController::class, 'cancelOrder'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.cancel');
    Route::get('orders/{id}/shipment-draft', [\App\Http\Controllers\MawkebMerchantController::class, 'shipmentDraft'])->whereNumber('id')->name('mawkeb.orders.shipment');
    Route::get('orders/{id}', [\App\Http\Controllers\MawkebMerchantController::class, 'orderDetails'])->whereNumber('id')->name('mawkeb.orders.show');
    Route::get('orders', [\App\Http\Controllers\MawkebMerchantController::class, 'orders'])->name('mawkeb.orders');
});

Route::group($conf ?? [], function() {
    require __DIR__.'/auth.php';
});

// MAWKEB storefront: product page, cart and one-page Cash-on-Delivery checkout.
Route::group($conf ?? [], function() {
    $store = \App\Http\Controllers\StorefrontController::class;
    Route::get('p/{id}/{slug?}', [$store, 'product'])->where('id', '[0-9]+')->name('mawkeb.store.product');
    Route::post('cart', [$store, 'cartAdd'])->middleware('throttle:60,1')->name('mawkeb.store.cart.add');
    Route::post('cart/update', [$store, 'cartUpdate'])->middleware('throttle:60,1')->name('mawkeb.store.cart.update');
    Route::get('order', [$store, 'checkout'])->name('mawkeb.store.checkout');
    Route::post('order', [$store, 'placeOrder'])->middleware('throttle:10,1')->name('mawkeb.store.order');
    Route::get('order/thanks', [$store, 'thanks'])->name('mawkeb.store.thanks');
});

if( config( 'app.shop_multiroute' ) )
{
    Route::group( $conf + ['middleware' => ['web']], function() {
        Route::match( ['GET', 'POST'], '/{path?}', array(
            'as' => 'aimeos_resolve',
            'uses' => 'Aimeos\Shop\Controller\ResolveController@indexAction'
        ) )->where( ['locale' => '[a-z]{2}(\_[A-Z]{2})?', 'site' => '[A-Za-z0-9\.\-]+', 'path' => '.*'] );
    });
}