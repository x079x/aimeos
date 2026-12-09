<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Team roles are enforced on the server, and stores never see each other's data. */
class TeamAndIsolationTest extends MawkebTestCase
{
    public function test_roles_limit_what_staff_can_open(): void
    {
        $store = $this->makeStore();
        $orders = $this->makeStaff($store, 'orders');
        $products = $this->makeStaff($store, 'products');
        $viewer = $this->makeStaff($store, 'viewer');
        $manager = $this->makeStaff($store, 'manager');

        $this->actingAs($orders)->get('/merchant/orders')->assertOk();
        $this->actingAs($orders)->get('/merchant/products/create')->assertRedirect(route('mawkeb.dashboard'));
        $this->actingAs($orders)->get('/merchant/settings')->assertRedirect(route('mawkeb.dashboard'));

        $this->actingAs($products)->get('/merchant/products/create')->assertOk();
        $this->actingAs($products)->get('/merchant/orders')->assertRedirect(route('mawkeb.dashboard'));

        $this->actingAs($viewer)->get('/merchant/orders')->assertOk();
        $this->actingAs($viewer)->post('/merchant/coupons', ['code' => 'HACK50', 'type' => 'percent', 'value' => '50'])->assertRedirect(route('mawkeb.dashboard'));
        $this->assertSame(0, DB::table('mshop_coupon_code')->where('siteid', $store['siteid'])->where('code', 'HACK50')->count());

        $this->actingAs($manager)->get('/merchant/reports')->assertOk();
        $this->actingAs($manager)->get('/merchant/coupons')->assertOk();
        $this->actingAs($manager)->get('/merchant/team')->assertRedirect(route('mawkeb.dashboard'));

        $this->actingAs($store['owner'])->get('/merchant/team')->assertOk();
    }

    public function test_a_store_cannot_open_another_store_records(): void
    {
        $a = $this->makeStore('iso-a');
        $b = $this->makeStore('iso-b');
        $productB = $this->makeProduct($b);
        $this->openProduct($b, $productB);
        $this->quickOrder($b, $productB)->assertOk();
        $orderB = (int) DB::table('mshop_order')->where('siteid', $b['siteid'])->value('id');

        $this->actingAs($a['owner'])->get("/merchant/products/$productB/edit")->assertNotFound();
        $this->actingAs($a['owner'])->get("/merchant/orders/$orderB")->assertNotFound();
        $this->actingAs($a['owner'])->get("/merchant/orders/$orderB/print")->assertNotFound();
        $this->actingAs($a['owner'])->post("/merchant/orders/$orderB/confirm")->assertNotFound();
        $this->actingAs($a['owner'])->get('/merchant/orders')->assertOk()->assertDontSee('#'.$orderB.'<', false);

        $this->actingAs($b['owner'])->get("/merchant/orders/$orderB")->assertOk();
        $this->actingAs($b['owner'])->get("/merchant/orders/$orderB/print")->assertOk()->assertSee('109.00');
    }

    public function test_merchant_cannot_open_the_platform_console(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->get('/merchant/platform')->assertForbidden();
        $this->actingAs($store['owner'])->post('/merchant/platform/stores', ['store_name' => 'x', 'code' => 'x-evil', 'name' => 'x', 'email' => 'x@example.test'])->assertForbidden();
        $this->assertFalse(DB::table('mshop_locale_site')->where('code', 'x-evil')->exists());
    }
}
