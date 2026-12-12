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
Route::get('/robots.txt', [\App\Http\Controllers\FeedController::class, 'robots'])->name('mawkeb.robots');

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
    if ($user->superuser && !\App\Support\CurrentStore::managing($user)) {
        // Platform admins land on the platform console; stores are opened from there.
        return redirect()->route('mawkeb.platform');
    }
    $anySite = \App\Support\CurrentStore::site($user);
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
            ->where('status', 1)->where('code', 'like', 'mawkeb-%')->pluck('code')->all();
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
})->middleware(['auth', 'mawkeb.can'])->name('mawkeb.dashboard');

Route::middleware(['auth', 'mawkeb.can'])->prefix('merchant/platform')->group(function () {
    $platform = \App\Http\Controllers\MawkebPlatformController::class;
    Route::get('/', [$platform, 'overview'])->name('mawkeb.platform');
    Route::get('stores', [$platform, 'stores'])->name('mawkeb.platform.stores');
    Route::get('stores/{id}', [$platform, 'store'])->whereNumber('id')->name('mawkeb.platform.store');
    Route::post('stores/{id}/status', [$platform, 'setStatus'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.platform.store.status');
    Route::get('shipments', [$platform, 'shipments'])->name('mawkeb.platform.shipments');
    Route::get('audit', [$platform, 'audit_log'])->name('mawkeb.platform.audit');
    Route::get('stores/create', [$platform, 'createStore'])->name('mawkeb.platform.stores.create');
    Route::post('stores', [$platform, 'storeStore'])->middleware('throttle:20,1')->name('mawkeb.platform.stores.store');
    Route::post('stores/{id}/manage', [$platform, 'manage'])->whereNumber('id')->name('mawkeb.platform.store.manage');
    Route::post('default-store', [$platform, 'manageDefault'])->name('mawkeb.platform.default');
    Route::post('leave-store', [$platform, 'leave'])->name('mawkeb.platform.leave');
    Route::delete('stores/{id}', [$platform, 'destroy'])->whereNumber('id')->middleware('throttle:10,1')->name('mawkeb.platform.store.destroy');
    Route::get('users', [$platform, 'users'])->name('mawkeb.platform.users');
    Route::get('reports', [$platform, 'reports'])->name('mawkeb.platform.reports');
    Route::get('stores/{id}/export', [$platform, 'exportStore'])->whereNumber('id')->middleware('throttle:10,1')->name('mawkeb.platform.store.export');
    Route::post('users/{id}', [$platform, 'userUpdate'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.platform.users.update');
});

Route::middleware(['auth', 'mawkeb.can'])->prefix('merchant')->group(function () {
    $m = \App\Http\Controllers\MawkebMerchantController::class;
    $s = \App\Http\Controllers\MawkebSettingsController::class;
    $t = \App\Http\Controllers\MawkebTeamController::class;

    // Orders
    Route::middleware('mawkeb.can:orders.view')->group(function () use ($m) {
        Route::get('orders', [$m, 'orders'])->name('mawkeb.orders');
        Route::get('orders/{id}', [$m, 'orderDetails'])->whereNumber('id')->name('mawkeb.orders.show');
        Route::get('orders/{id}/shipment-draft', [$m, 'shipmentDraft'])->whereNumber('id')->name('mawkeb.orders.shipment');
        Route::get('orders/{id}/print', [\App\Http\Controllers\MawkebReportsController::class, 'printOrder'])->whereNumber('id')->name('mawkeb.orders.print');
        $o = \App\Http\Controllers\MawkebOrdersController::class;
        Route::get('orders/poll', [$o, 'poll'])->middleware('throttle:120,1')->name('mawkeb.orders.poll');
        Route::get('customers', [$o, 'customers'])->name('mawkeb.customers');
        Route::get('customers/{phone}', [$o, 'customer'])->where('phone', '[0-9]{9,14}')->name('mawkeb.customers.show');
        Route::get('notifications', [$o, 'notifications'])->name('mawkeb.notifications');
        Route::delete('notifications/telegram/{id}', [$o, 'unlinkTelegram'])->whereNumber('id')->name('mawkeb.notifications.unlink');
    });
    Route::middleware('mawkeb.can:orders.manage')->group(function () use ($m) {
        Route::patch('orders/{id}/delivery', [$m, 'updateDelivery'])->whereNumber('id')->name('mawkeb.orders.delivery');
        Route::post('orders/{id}/shipment', [$m, 'queueShipment'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.shipment.queue');
        Route::post('orders/{id}/shipment/retry', [$m, 'retryShipment'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.shipment.retry');
        Route::post('orders/{id}/notes', [$m, 'addNote'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.orders.notes');
        Route::post('orders/{id}/cancel', [$m, 'cancelOrder'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.orders.cancel');
        Route::post('orders/{id}/confirm', [\App\Http\Controllers\MawkebProtectionController::class, 'confirm'])->whereNumber('id')->middleware('throttle:60,1')->name('mawkeb.orders.confirm');
        Route::post('orders/{id}/block', [\App\Http\Controllers\MawkebProtectionController::class, 'block'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.orders.block');
        $o = \App\Http\Controllers\MawkebOrdersController::class;
        Route::get('orders/create', [$o, 'createOrder'])->name('mawkeb.orders.create');
        Route::post('orders', [$o, 'storeOrder'])->middleware('throttle:30,1')->name('mawkeb.orders.store');
        Route::get('orders/{id}/edit', [$o, 'editOrder'])->whereNumber('id')->name('mawkeb.orders.edit');
        Route::patch('orders/{id}', [$o, 'updateOrder'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.orders.update');
        Route::post('customers/{phone}', [$o, 'customerUpdate'])->where('phone', '[0-9]{9,14}')->middleware('throttle:30,1')->name('mawkeb.customers.update');
    });

    // Catalogue
    Route::middleware('mawkeb.can:products.view')->group(function () use ($m) {
        Route::get('products', [$m, 'products'])->name('mawkeb.products');
        Route::get('products/{id}/edit', [$m, 'editProduct'])->whereNumber('id')->name('mawkeb.products.edit');
        Route::get('categories', [$m, 'categoriesIndex'])->name('mawkeb.categories');
        Route::get('reviews', [$m, 'reviewsIndex'])->name('mawkeb.reviews');
        Route::get('inventory', [\App\Http\Controllers\MawkebOrdersController::class, 'inventory'])->name('mawkeb.inventory');
        Route::get('products/export', [\App\Http\Controllers\MawkebCatalogController::class, 'export'])->middleware('throttle:20,1')->name('mawkeb.products.export');
    });
    Route::middleware('mawkeb.can:products.manage')->group(function () use ($m) {
        Route::get('products/create', [$m, 'createProduct'])->name('mawkeb.products.create');
        Route::post('products', [$m, 'storeProduct'])->name('mawkeb.products.store');
        Route::post('products/bulk', [$m, 'bulkProducts'])->middleware('throttle:30,1')->name('mawkeb.products.bulk');
        Route::post('products/{id}/duplicate', [$m, 'duplicateProduct'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.products.duplicate');
        Route::patch('products/{id}', [$m, 'updateProduct'])->whereNumber('id')->name('mawkeb.products.update');
        Route::post('categories', [$m, 'categoriesStore'])->middleware('throttle:30,1')->name('mawkeb.categories.store');
        Route::patch('categories/{id}', [$m, 'categoriesUpdate'])->whereNumber('id')->name('mawkeb.categories.update');
        Route::delete('categories/{id}', [$m, 'categoriesDestroy'])->whereNumber('id')->name('mawkeb.categories.destroy');
        Route::post('reviews/{id}', [$m, 'reviewsUpdate'])->whereNumber('id')->middleware('throttle:60,1')->name('mawkeb.reviews.update');
        Route::post('inventory', [\App\Http\Controllers\MawkebOrdersController::class, 'inventoryUpdate'])->middleware('throttle:30,1')->name('mawkeb.inventory.update');
        Route::get('products/import', [\App\Http\Controllers\MawkebCatalogController::class, 'importForm'])->name('mawkeb.products.import');
        Route::post('products/import', [\App\Http\Controllers\MawkebCatalogController::class, 'import'])->middleware('throttle:10,1')->name('mawkeb.products.import.store');
        Route::post('products/prices', [\App\Http\Controllers\MawkebCatalogController::class, 'bulkPrices'])->middleware('throttle:20,1')->name('mawkeb.products.prices');
    });

    Route::get('reports', [\App\Http\Controllers\MawkebReportsController::class, 'reports'])->middleware('mawkeb.can:reports')->name('mawkeb.reports');

    // Marketing
    Route::middleware('mawkeb.can:marketing')->group(function () {
        $mk = \App\Http\Controllers\MawkebMarketingController::class;
        Route::get('coupons', [$mk, 'coupons'])->name('mawkeb.coupons');
        Route::post('coupons', [$mk, 'storeCoupon'])->middleware('throttle:30,1')->name('mawkeb.coupons.store');
        Route::post('coupons/{id}/toggle', [$mk, 'toggleCoupon'])->whereNumber('id')->name('mawkeb.coupons.toggle');
        Route::delete('coupons/{id}', [$mk, 'deleteCoupon'])->whereNumber('id')->name('mawkeb.coupons.destroy');
        Route::post('coupons/auto', [$mk, 'autoOffers'])->middleware('throttle:20,1')->name('mawkeb.coupons.auto');
        Route::get('abandoned', [$mk, 'abandoned'])->name('mawkeb.abandoned');
        Route::post('abandoned/{id}/contacted', [$mk, 'contacted'])->whereNumber('id')->name('mawkeb.abandoned.contacted');
        Route::get('stock-alerts', [\App\Http\Controllers\MawkebPagesController::class, 'stockAlerts'])->name('mawkeb.stock-alerts');
        Route::post('stock-alerts/{id}/done', [\App\Http\Controllers\MawkebPagesController::class, 'stockAlertDone'])->whereNumber('id')->name('mawkeb.stock-alerts.done');
    });

    // Store design
    Route::middleware('mawkeb.can:design')->group(function () use ($m) {
        $pg = \App\Http\Controllers\MawkebPagesController::class;
        Route::get('pages', [$pg, 'index'])->name('mawkeb.pages');
        Route::post('pages', [$pg, 'store'])->middleware('throttle:30,1')->name('mawkeb.pages.store');
        Route::get('pages/{id}/edit', [$pg, 'edit'])->whereNumber('id')->name('mawkeb.pages.edit');
        Route::patch('pages/{id}', [$pg, 'update'])->whereNumber('id')->name('mawkeb.pages.update');
        Route::post('pages/{id}/move', [$pg, 'move'])->whereNumber('id')->name('mawkeb.pages.move');
        Route::delete('pages/{id}', [$pg, 'destroy'])->whereNumber('id')->name('mawkeb.pages.destroy');
        Route::get('appearance', [$m, 'appearance'])->name('mawkeb.appearance');
        Route::post('appearance', [$m, 'updateAppearance'])->middleware('throttle:20,1')->name('mawkeb.appearance.update');
    });

    // Store settings
    Route::middleware('mawkeb.can:settings')->group(function () use ($m, $s) {
        Route::get('settings', [$s, 'index'])->name('mawkeb.settings.index');
        Route::get('settings/delivery', [$m, 'settings'])->name('mawkeb.settings');
        Route::patch('settings/services', [$m, 'updateServices'])->name('mawkeb.services.update');
        Route::get('settings/protection', [\App\Http\Controllers\MawkebProtectionController::class, 'index'])->name('mawkeb.protection');
        Route::post('settings/protection', [\App\Http\Controllers\MawkebProtectionController::class, 'update'])->middleware('throttle:30,1')->name('mawkeb.protection.update');
        Route::get('settings/{section}', [$s, 'show'])->where('section', 'general|policies|seo|pixels')->name('mawkeb.settings.section');
        Route::patch('settings/{section}', [$s, 'update'])->where('section', 'general|policies|seo|pixels')->middleware('throttle:30,1')->name('mawkeb.settings.section.update');
    });

    // Team
    Route::middleware('mawkeb.can:team')->group(function () use ($t) {
        Route::get('team', [$t, 'index'])->name('mawkeb.team');
        Route::post('team/invitations', [$t, 'invite'])->middleware('throttle:20,1')->name('mawkeb.team.invite');
        Route::delete('team/invitations/{id}', [$t, 'revoke'])->whereNumber('id')->name('mawkeb.team.revoke');
        Route::patch('team/members/{id}', [$t, 'update'])->whereNumber('id')->middleware('throttle:30,1')->name('mawkeb.team.update');
        Route::delete('team/members/{id}', [$t, 'remove'])->whereNumber('id')->middleware('throttle:20,1')->name('mawkeb.team.remove');
    });

    // Own account (every team member)
    Route::get('account', [$t, 'account'])->name('mawkeb.account');
    Route::patch('account/profile', [$t, 'updateProfile'])->middleware('throttle:20,1')->name('mawkeb.account.profile');
    Route::put('account/password', [$t, 'updatePassword'])->middleware('throttle:10,1')->name('mawkeb.account.password');
    Route::post('account/sessions/logout', [$t, 'logoutOthers'])->middleware('throttle:10,1')->name('mawkeb.account.sessions');
});

// Public: accept a team invitation (the link is shared by the store owner).
Route::middleware('web')->group(function () {
    $t = \App\Http\Controllers\MawkebTeamController::class;
    Route::get('team/join/{token}', [$t, 'showInvitation'])->where('token', '[A-Za-z0-9]{40}')->name('mawkeb.team.join');
    Route::post('team/join/{token}', [$t, 'acceptInvitation'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('mawkeb.team.accept');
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
    Route::post('order/coupon', [$store, 'couponApply'])->middleware('throttle:20,1')->name('mawkeb.store.coupon');
    Route::post('order/coupon/remove', [$store, 'couponRemove'])->middleware('throttle:20,1')->name('mawkeb.store.coupon.remove');
    Route::post('order/lead', [$store, 'lead'])->middleware('throttle:30,1')->name('mawkeb.store.lead');
    Route::post('product/{id}/notify', [$store, 'stockAlert'])->where('id', '[0-9]+')->middleware('throttle:10,1')->name('mawkeb.store.notify');
    Route::get('cards', [$store, 'cards'])->middleware('throttle:60,1')->name('mawkeb.store.cards');
    Route::get('favorites', [$store, 'favorites'])->name('mawkeb.store.favorites');
    Route::match(['GET', 'POST'], 'track', [$store, 'track'])->middleware('throttle:15,1')->name('mawkeb.store.track');
    Route::get('page/{slug}', [$store, 'page'])->where('slug', '[a-z0-9-]{1,80}')->name('mawkeb.store.page');
    Route::get('feed/products.{format}', [\App\Http\Controllers\FeedController::class, 'products'])->where('format', 'xml|csv')->middleware('throttle:30,1')->name('mawkeb.store.feed');
    Route::get('sitemap.xml', [\App\Http\Controllers\FeedController::class, 'sitemap'])->middleware('throttle:30,1')->name('mawkeb.store.sitemap');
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