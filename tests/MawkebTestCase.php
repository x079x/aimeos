<?php

namespace Tests;

use App\Models\User;
use App\Support\StoreProvisioner;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Base class for feature tests that need the real Aimeos schema (stores, products, orders).
 *
 * The suite runs against its own database (MAWKEB_TEST_DB, default "mawkeb_test"), which is
 * rebuilt once per PHPUnit process: migrate:fresh + aimeos:setup + mawkeb:locale.
 * Aimeos keeps its own PDO connection, so tests cannot be wrapped in a transaction; instead
 * every test creates stores and accounts with unique codes, which keeps tests independent.
 */
abstract class MawkebTestCase extends TestCase
{
    private static bool $prepared = false;

    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $db = (string) env('MAWKEB_TEST_DB', 'mawkeb_test');
            $config = $app['config'];
            $config->set('database.connections.'.$config->get('database.default').'.database', $db);
            $config->set('shop.resource.db.database', $db);
            $config->set('mawkeb.public_registration', false);
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Storefront::reset();

        if (!self::$prepared) {
            $db = (string) config('database.connections.'.config('database.default').'.database');
            // never wipe a database that is not clearly a test database
            if (!str_contains($db, 'test')) {
                $this->fail("Refusing to rebuild non-test database [$db]. Set MAWKEB_TEST_DB to a test database.");
            }
            Artisan::call('migrate:fresh', ['--force' => true]);
            Artisan::call('aimeos:setup');
            Artisan::call('mawkeb:locale');
            self::$prepared = true;
        }
    }

    /**
     * Each HTTP call starts with fresh Aimeos context/locale objects, like a new PHP request in
     * production (they cache the store of the first request otherwise).
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        foreach (['aimeos.context', 'aimeos.locale', 'aimeos.config', 'aimeos.i18n'] as $id) { $this->app->forgetInstance($id); }
        \App\Support\Storefront::reset();
        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** Creates a store with its owner account (the same path the platform console uses). */
    protected function makeStore(string $prefix = 'tst'): array
    {
        $code = $prefix.'-'.strtolower(Str::random(8));
        $made = StoreProvisioner::create('متجر '.$code, $code, 'Owner '.$code, $code.'@example.test', 'Secret-pass-123');

        return ['code' => $code, 'site' => $made['site'], 'siteid' => $made['site']->siteid, 'owner' => $made['user']->fresh()];
    }

    /** Adds a staff account with the given team role to a store. */
    protected function makeStaff(array $store, string $role): User
    {
        $user = User::factory()->create(['siteid' => $store['siteid']]);
        $user->forceFill(['mawkeb_role' => $role])->save();
        StoreProvisioner::linkAdminGroup($user, $store['code']);

        return $user->fresh();
    }

    /** Creates a published product through the merchant console (the real path), returns its id. */
    protected function makeProduct(array $store, array $fields = []): int
    {
        $code = 'P-'.strtoupper(Str::random(8));
        $this->actingAs($store['owner'])->post('/merchant/products', $fields + [
            'label' => 'سماعات لاسلكية', 'code' => $code, 'price' => '89', 'stock' => '10', 'status' => '1',
        ])->assertSessionHasNoErrors();

        return (int) \Illuminate\Support\Facades\DB::table('mshop_product')->where('siteid', $store['siteid'])->where('code', $code)->value('id');
    }

    /** Opens the product page as a shopper (starts a checkout token) and returns the page's view data. */
    protected function openProduct(array $store, int $productId): array
    {
        auth()->guard('web')->logout();
        \App\Support\Storefront::reset();
        $response = $this->get('/ar/'.$store['code'].'/product/'.$productId)->assertOk();

        return $response->viewData('product');
    }

    /** "Order now" from the product page with JSON, as the storefront JS does. */
    protected function quickOrder(array $store, int $productId, array $fields = [])
    {
        \App\Support\Storefront::reset();
        $token = session('mawkeb_checkout_token');
        $zones = \Illuminate\Support\Facades\DB::table('mshop_service')->where('siteid', $store['siteid'])->where('code', 'like', 'mawkeb-%')->where('type', 'delivery')
            ->orderBy('pos')->pluck('code')->all();

        return $this->postJson('/ar/'.$store['code'].'/product/'.$productId.'/order', $fields + [
            'token' => $token, 'qty' => 1, 'name' => 'زبون تجربة', 'phone' => '0599'.random_int(100000, 999999),
            'region' => $zones[0] ?? 'mawkeb-westbank', 'city' => 'رام الله', 'address' => 'شارع الإرسال',
        ]);
    }

    /** Aimeos context bound to a store (for creating products, coupons, …). */
    protected function context(string $code)
    {
        $ref = new \ReflectionMethod(StoreProvisioner::class, 'context');

        return $ref->invoke(null, $code);
    }
}
