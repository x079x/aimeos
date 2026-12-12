<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Store templates, platform reports and store export (platform admins only). */
class PlatformToolsTest extends MawkebTestCase
{
    private function admin(): User
    {
        $admin = User::factory()->create(['superuser' => 1]);
        return $admin->fresh();
    }

    public function test_new_store_from_template_gets_design_categories_and_faq_but_no_products(): void
    {
        $admin = $this->admin();
        $code = 'tpl-'.strtolower(\Illuminate\Support\Str::random(6));
        $this->actingAs($admin)->post('/merchant/platform/stores', [
            'store_name' => 'متجر أزياء', 'code' => $code, 'name' => 'سلمى', 'email' => $code.'@example.test', 'template' => 'fashion',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $site = DB::table('mshop_locale_site')->where('code', $code)->first();
        $mk = json_decode($site->config, true)['mawkeb'];
        $this->assertSame('#1c1917', $mk['primary']);
        $this->assertSame('fashion', $mk['template']);
        $this->assertSame(4, DB::table('mshop_catalog')->where('siteid', $site->siteid)->whereIn('label', ['نسائي', 'رجالي', 'أطفال', 'إكسسوارات'])->count());
        $this->assertTrue(DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('slug', 'faq')->exists());
        $this->assertSame(0, DB::table('mshop_product')->where('siteid', $site->siteid)->where('code', '!=', \App\Support\Coupons::REBATE_CODE)->count());
        $this->get('/ar/'.$code.'/page/faq')->assertOk()->assertSee('كيف أطلب؟');

        $this->actingAs($admin)->post('/merchant/platform/stores', ['store_name' => 'x', 'code' => $code.'-b', 'name' => 'x', 'email' => $code.'b@example.test', 'template' => 'evil'])
            ->assertSessionHasErrors('template');
    }

    public function test_reports_and_export_are_for_platform_admins_only(): void
    {
        $admin = $this->admin();
        $store = $this->makeStore('exp');
        $p = $this->makeProduct($store, ['price' => '70']);
        $this->openProduct($store, $p);
        $this->quickOrder($store, $p, ['name' => 'علا تجربة'])->assertOk();

        $page = $this->actingAs($admin)->get('/merchant/platform/reports?days=7')->assertOk();
        $this->assertGreaterThanOrEqual(1, $page->viewData('totals')['orders']);
        $page->assertSee($store['code']);
        $this->actingAs($admin)->get('/merchant/platform/reports?format=csv')->assertOk();

        $id = DB::table('mshop_locale_site')->where('code', $store['code'])->value('id');
        $response = $this->actingAs($admin)->get("/merchant/platform/stores/$id/export")->assertOk();
        $zip = new \ZipArchive();
        $zip->open($response->baseResponse->getFile()->getPathname());
        $orders = $zip->getFromName('orders.csv');
        $this->assertStringContainsString('علا تجربة', $orders);
        $this->assertStringContainsString('سماعات لاسلكية', $zip->getFromName('products.csv'));
        $this->assertStringNotContainsString('$2y$', $zip->getFromName('team.csv'));
        $zip->close();

        $this->actingAs($store['owner'])->get('/merchant/platform/reports')->assertForbidden();
        $this->actingAs($store['owner'])->get("/merchant/platform/stores/$id/export")->assertForbidden();
    }
}
