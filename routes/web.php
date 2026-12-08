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
    $anySite = \Illuminate\Support\Facades\DB::table('mshop_locale_site')->where('siteid', (string) $user->siteid)->first();
    $suspended = $anySite && (int) $anySite->status !== 1;
    $site = $suspended ? null : $anySite;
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
        'counts' => $counts, 'setup' => $setup, 'site' => $site, 'active' => 'dashboard', 'suspended' => $suspended,
        'storeUrl' => route('aimeos_home', $params),
        'adminUrl' => url('/admin/'.rawurlencode($code).'/jqadm/search/dashboard'),
        'logoutUrl' => route('logout', $params),
        'verifyUrl' => route('verification.notice', $params),
    ]);
})->middleware('auth')->name('mawkeb.dashboard');

Route::middleware('auth')->prefix('merchant/platform')->group(function () {
    $platform = \App\Http\Controllers\MawkebPlatformController::class;
    Route::get('/', [$platform, 'overview'])->name('mawkeb.platform');
    Route::get('stores', [$platform, 'stores'])->name('mawkeb.platform.stores');
    Route::get('stores/{id}', [$platform, 'store'])->whereNumber('id')->name('mawkeb.platform.store');
    Route::post('stores/{id}/status', [$platform, 'setStatus'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.platform.store.status');
    Route::get('shipments', [$platform, 'shipments'])->name('mawkeb.platform.shipments');
    Route::get('audit', [$platform, 'audit_log'])->name('mawkeb.platform.audit');
});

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
    Route::get('reviews', [\App\Http\Controllers\MawkebMerchantController::class, 'reviewsIndex'])->name('mawkeb.reviews');
    Route::post('reviews/{id}', [\App\Http\Controllers\MawkebMerchantController::class, 'reviewsUpdate'])->whereNumber('id')->middleware('throttle:60,1')->name('mawkeb.reviews.update');
    Route::get('categories', [\App\Http\Controllers\MawkebMerchantController::class, 'categoriesIndex'])->name('mawkeb.categories');
    Route::post('categories', [\App\Http\Controllers\MawkebMerchantController::class, 'categoriesStore'])->middleware('throttle:30,1')->name('mawkeb.categories.store');
    Route::patch('categories/{id}', [\App\Http\Controllers\MawkebMerchantController::class, 'categoriesUpdate'])->whereNumber('id')->name('mawkeb.categories.update');
    Route::delete('categories/{id}', [\App\Http\Controllers\MawkebMerchantController::class, 'categoriesDestroy'])->whereNumber('id')->name('mawkeb.categories.destroy');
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
    Route::get('product/{id}/{slug?}', [$store, 'product'])->where('id', '[0-9]+')->name('mawkeb.store.product');
    Route::post('product/{id}/order', [$store, 'quickOrder'])->where('id', '[0-9]+')->middleware('throttle:10,1')->name('mawkeb.store.quick');
    Route::post('product/{id}/review', [$store, 'review'])->where('id', '[0-9]+')->middleware('throttle:6,1')->name('mawkeb.store.review');
    Route::get('category/{id}/{slug?}', [$store, 'category'])->where('id', '[0-9]+')->name('mawkeb.store.category');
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