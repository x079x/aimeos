<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Automatic offers, buy-with, stock alerts, tracking, pages, favourites, filters, review photos. */
class StorefrontExtrasTest extends MawkebTestCase
{
    private function lastOrder(array $store): object
    {
        return DB::table('mshop_order')->where('siteid', $store['siteid'])->orderByDesc('id')->first();
    }

    public function test_automatic_discount_and_free_delivery_apply_only_above_the_thresholds(): void
    {
        $store = $this->makeStore();
        $p = $this->makeProduct($store, ['price' => '100', 'stock' => '10']);
        $this->actingAs($store['owner'])->post('/merchant/coupons/auto', ['free_shipping_min' => 150, 'discount_percent' => 10, 'discount_min' => 150])->assertSessionHasNoErrors();
        $this->actingAs($store['owner'])->get('/merchant/coupons')->assertOk()->assertDontSee('AUTO-');

        $this->openProduct($store, $p);
        $this->quickOrder($store, $p, ['qty' => 1])->assertOk();
        $small = $this->lastOrder($store);
        $this->assertSame([100.0, 20.0], [(float) $small->price, (float) $small->costs]);

        $this->openProduct($store, $p);
        $this->quickOrder($store, $p, ['qty' => 2, 'phone' => '0599000222'])->assertOk();
        $big = $this->lastOrder($store);
        $this->assertSame([180.0, 0.0], [(float) $big->price, (float) $big->costs]); // 200 − 10%, free delivery from 150

        // switching the discount off removes it from new orders
        $this->actingAs($store['owner'])->post('/merchant/coupons/auto', ['free_shipping_min' => '', 'discount_percent' => '', 'discount_min' => ''])->assertSessionHasNoErrors();
        $this->openProduct($store, $p);
        $this->quickOrder($store, $p, ['qty' => 2, 'phone' => '0599000333'])->assertOk();
        $this->assertSame([200.0, 20.0], [(float) $this->lastOrder($store)->price, (float) $this->lastOrder($store)->costs]);
    }

    public function test_buy_with_adds_only_the_merchants_picks(): void
    {
        $store = $this->makeStore();
        $main = $this->makeProduct($store, ['price' => '100']);
        $pick = $this->makeProduct($store, ['price' => '20', 'label' => 'حقيبة صغيرة']);
        $other = $this->makeProduct($store, ['price' => '30', 'label' => 'منتج آخر']);
        $this->actingAs($store['owner'])->patch("/merchant/products/$main", ['label' => 'سماعات لاسلكية', 'status' => 1, 'options_form' => 1, 'related' => [$pick]])->assertSessionHasNoErrors();

        $product = $this->openProduct($store, $main);
        $this->assertSame([$pick], $product['related_ids']);
        $this->quickOrder($store, $main, ['with' => [$pick, $other]])->assertOk();
        $order = $this->lastOrder($store);
        $this->assertSame(120.0, (float) $order->price);
        $this->assertEqualsCanonicalizing([(string) $main, (string) $pick], DB::table('mshop_order_product')->where('parentid', $order->id)->pluck('prodid')->all());
    }

    public function test_stock_alerts_tracking_and_favourite_cards_stay_inside_the_store(): void
    {
        $store = $this->makeStore();
        $p = $this->makeProduct($store, ['stock' => '0']);
        $x = $this->makeStore('fav-x');
        $foreign = $this->makeProduct($x);
        $base = '/ar/'.$store['code'];

        $this->postJson("$base/product/$p/notify", ['phone' => '+970599111000'])->assertStatus(422);
        $this->postJson("$base/product/$p/notify", ['phone' => '0599111000', 'name' => 'رنا'])->assertOk();
        $this->postJson("$base/product/$p/notify", ['phone' => '0599111000'])->assertOk(); // no duplicate
        $this->assertSame(1, DB::table('mawkeb_stock_alerts')->where('siteid', $store['siteid'])->count());
        $this->actingAs($store['owner'])->get('/merchant/stock-alerts')->assertOk()->assertSee('رنا');
        auth()->guard('web')->logout();

        $cards = $this->get("$base/cards?ids=$p,$foreign,abc")->assertOk()->getContent();
        $this->assertSame(1, substr_count($cards, '<article class="card'));

        $q = $this->makeProduct($store, ['stock' => '5']);
        $this->openProduct($store, $q);
        $this->quickOrder($store, $q, ['phone' => '0598777666'])->assertOk();
        $id = $this->lastOrder($store)->id;
        $this->post("$base/track", ['order' => $id, 'phone' => '0598777666'])->assertOk()->assertSee('الطلب #'.$id);
        $this->post("$base/track", ['order' => $id, 'phone' => '0598777000'])->assertSessionHasErrors('order');
        $this->post('/ar/'.$x['code'].'/track', ['order' => $id, 'phone' => '0598777666'])->assertSessionHasErrors('order');
    }

    public function test_pages_are_escaped_and_shown_in_the_menu(): void
    {
        $store = $this->makeStore();
        $this->actingAs($store['owner'])->post('/merchant/pages', ['kind' => 'page', 'title' => 'About us', 'body' => "## Hello\n- one\n**bold** <script>alert(1)</script>", 'place' => 'both', 'status' => 1])->assertSessionHasNoErrors();
        $this->actingAs($store['owner'])->post('/merchant/pages', ['kind' => 'link', 'title' => 'Instagram', 'url' => 'javascript:alert(1)', 'place' => 'footer'])->assertSessionHasErrors('url');
        $this->actingAs($store['owner'])->post('/merchant/pages', ['kind' => 'link', 'title' => 'Instagram', 'url' => 'https://instagram.com/x', 'place' => 'footer', 'status' => 1])->assertSessionHasNoErrors();
        auth()->guard('web')->logout();

        $page = $this->get('/ar/'.$store['code'].'/page/about-us')->assertOk();
        $page->assertSee('<h2>Hello</h2>', false)->assertSee('<b>bold</b>', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/ar/'.$store['code'])->assertSee('https://instagram.com/x')->assertSee('/page/about-us');

        $other = $this->makeStore('pg-other');
        $this->get('/ar/'.$other['code'].'/page/about-us')->assertNotFound();
        $this->actingAs($other['owner'])->get('/merchant/pages/'.DB::table('mawkeb_pages')->where('siteid', $store['siteid'])->value('id').'/edit')->assertNotFound();
    }

    public function test_size_filter_and_review_photos(): void
    {
        $store = $this->makeStore();
        $shirt = $this->makeProduct($store, ['label' => 'قميص', 'options_form' => 1, 'sizes' => 'M, L']);
        $plain = $this->makeProduct($store, ['label' => 'كوب']);
        $cat = (int) DB::table('mshop_catalog')->where('siteid', $store['siteid'])->where('level', 0)->value('id');
        $base = '/ar/'.$store['code'];

        $this->get("$base?q=".urlencode('قميص'))->assertOk()->assertSee('قميص');
        $html = $this->get("$base?q=".urlencode('قميص').'&size[]=xl')->assertOk()->getContent();
        $this->assertStringNotContainsString('>قميص</a>', $html);
        $this->get("$base?q=".urlencode('قميص').'&size[]=m')->assertSee('>قميص</a>', false);

        $this->openProduct($store, $shirt);
        $this->quickOrder($store, $shirt, ['size' => $this->openProduct($store, $shirt)['options']['size'][0]['id'], 'phone' => '0597000444'])->assertOk();
        $order = $this->lastOrder($store);
        DB::table('mshop_order')->where('id', $order->id)->update(['statuspayment' => 4]);
        $this->post("$base/product/$shirt/review", [
            'order' => $order->id, 'phone' => '0597000444', 'rating' => 5, 'review_name' => 'هبة', 'comment' => 'ممتاز',
            'photos' => [UploadedFile::fake()->image('a.jpg', 400, 400)],
        ])->assertSessionHasNoErrors();
        $review = DB::table('mshop_review')->where('siteid', $store['siteid'])->first();
        $this->assertSame(1, DB::table('mawkeb_review_media')->where('review_id', $review->id)->count());
        $this->actingAs($store['owner'])->get('/merchant/reviews')->assertOk()->assertSee('صورة من الزبون');
    }
}
