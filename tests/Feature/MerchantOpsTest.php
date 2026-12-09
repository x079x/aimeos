<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Customers, manual orders, order edits (with stock), inventory, live alerts. */
class MerchantOpsTest extends MawkebTestCase
{
    private function stock(array $store, int $productId): int
    {
        return (int) DB::table('mshop_stock')->where('siteid', $store['siteid'])->where('prodid', (string) $productId)->value('stocklevel');
    }

    private function zone(array $store, int $index = 0): string
    {
        return DB::table('mshop_service')->where('siteid', $store['siteid'])->where('type', 'delivery')->orderBy('pos')->pluck('code')[$index];
    }

    private function manualOrder(array $store, array $lines, array $extra = [])
    {
        return $this->actingAs($store['owner'])->post('/merchant/orders', $extra + [
            'channel' => 'whatsapp', 'name' => 'منى يدوي', 'phone' => '0598123123', 'zone' => $this->zone($store),
            'city' => 'جنين', 'address' => 'الحي الشرقي', 'lines' => $lines,
        ]);
    }

    public function test_manual_order_reserves_stock_and_shows_on_the_customer_page(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['price' => '50', 'stock' => '5']);

        $this->manualOrder($store, [['product' => $a, 'qty' => 2]])->assertSessionHasNoErrors()->assertRedirect();
        $order = DB::table('mshop_order')->where('siteid', $store['siteid'])->first();
        $this->assertSame([100.0, 20.0], [(float) $order->price, (float) $order->costs]);
        $this->assertSame('whatsapp', $order->channel);
        $this->assertSame(3, $this->stock($store, $a));

        $this->actingAs($store['owner'])->get('/merchant/customers')->assertOk()->assertSee('منى يدوي')->assertSee('0598123123');
        $this->actingAs($store['owner'])->post('/merchant/customers/0598123123', ['tag' => 'vip', 'note' => 'زبونة دائمة'])->assertSessionHasNoErrors();
        $this->actingAs($store['owner'])->get('/merchant/customers/0598123123')->assertOk()->assertSee('زبونة دائمة');
        $this->actingAs($store['owner'])->get('/merchant/customers?tag=vip')->assertSee('منى يدوي');
    }

    public function test_manual_order_validates_lines_stock_and_blocked_numbers(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['stock' => '1']);

        $this->manualOrder($store, [])->assertSessionHasErrors('lines');
        $this->manualOrder($store, [['product' => 999999, 'qty' => 1]])->assertSessionHasErrors('lines.0.product');
        $this->manualOrder($store, [['product' => $a, 'qty' => 3]])->assertSessionHasErrors();
        $this->manualOrder($store, [['product' => $a, 'qty' => 1]], ['phone' => '+970598123123'])->assertSessionHasErrors('phone');

        $this->actingAs($store['owner'])->post('/merchant/settings/protection', ['action' => 'block', 'phone' => '0598123123']);
        $this->manualOrder($store, [['product' => $a, 'qty' => 1]])->assertSessionHasErrors('phone');
        $this->assertSame(0, DB::table('mshop_order')->where('siteid', $store['siteid'])->count());
        $this->assertSame(1, $this->stock($store, $a));
    }

    public function test_editing_an_order_updates_lines_total_zone_and_stock(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['price' => '50', 'stock' => '5']);
        $b = $this->makeProduct($store, ['price' => '30', 'stock' => '5']);
        $this->manualOrder($store, [['product' => $a, 'qty' => 2], ['product' => $b, 'qty' => 1]])->assertSessionHasNoErrors();
        $id = (int) DB::table('mshop_order')->where('siteid', $store['siteid'])->value('id');
        $this->assertSame([3, 4], [$this->stock($store, $a), $this->stock($store, $b)]);
        $positions = DB::table('mshop_order_product')->where('parentid', $id)->pluck('id', 'prodid');

        $this->actingAs($store['owner'])->get("/merchant/orders/$id/edit")->assertOk();
        $this->actingAs($store['owner'])->patch("/merchant/orders/$id", [
            'name' => 'منى يدوي', 'phone' => '0598123123', 'zone' => $this->zone($store, 1), 'city' => 'القدس', 'address' => 'بيت حنينا',
            'keep' => [$positions[$a] => 1, $positions[$b] => 0], 'lines' => [['product' => $b, 'qty' => 2]], 'restock' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect("/merchant/orders/$id");

        $order = DB::table('mshop_order')->where('id', $id)->first();
        $this->assertSame([110.0, 30.0], [(float) $order->price, (float) $order->costs]); // 50 + 2×30, Jerusalem 30
        $this->assertSame([4, 3], [$this->stock($store, $a), $this->stock($store, $b)]);
        $this->assertSame(2, DB::table('mshop_order_product')->where('parentid', $id)->count());
        $this->assertSame('القدس', DB::table('mshop_order_address')->where('parentid', $id)->value('city'));
        $this->assertStringContainsString('تعديل الطلب', (string) DB::table('mawkeb_order_notes')->where('order_id', $id)->where('kind', 'edit')->value('body'));
    }

    public function test_edit_without_restock_and_too_much_quantity_keeps_stock_correct(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['price' => '50', 'stock' => '4']);
        $this->manualOrder($store, [['product' => $a, 'qty' => 2]])->assertSessionHasNoErrors();
        $id = (int) DB::table('mshop_order')->where('siteid', $store['siteid'])->value('id');
        $pos = (int) DB::table('mshop_order_product')->where('parentid', $id)->value('id');
        $base = ['name' => 'منى يدوي', 'phone' => '0598123123', 'zone' => $this->zone($store), 'city' => 'جنين', 'address' => 'الحي الشرقي'];

        // asking for more than exists fails and leaves everything as it was
        $this->actingAs($store['owner'])->patch("/merchant/orders/$id", $base + ['keep' => [$pos => 9], 'restock' => 1])->assertSessionHasErrors('lines');
        $this->assertSame(2, $this->stock($store, $a));
        $this->assertSame(100.0, (float) DB::table('mshop_order')->where('id', $id)->value('price'));

        // one piece removed as damaged: not returned to stock
        $this->actingAs($store['owner'])->patch("/merchant/orders/$id", $base + ['keep' => [$pos => 1]])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->stock($store, $a));
        $this->assertSame(50.0, (float) DB::table('mshop_order')->where('id', $id)->value('price'));
    }

    public function test_dispatched_or_canceled_orders_cannot_be_edited(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store);
        $this->manualOrder($store, [['product' => $a, 'qty' => 1]]);
        $id = (int) DB::table('mshop_order')->where('siteid', $store['siteid'])->value('id');
        DB::table('mshop_order')->where('id', $id)->update(['statusdelivery' => 3]);

        $this->actingAs($store['owner'])->get("/merchant/orders/$id/edit")->assertRedirect("/merchant/orders/$id");
        $this->actingAs($store['owner'])->patch("/merchant/orders/$id", ['name' => 'x y', 'phone' => '0598123123', 'zone' => $this->zone($store), 'city' => 'جنين', 'address' => 'الحي', 'keep' => []])
            ->assertSessionHasErrors('edit');
    }

    public function test_other_stores_and_read_only_staff_cannot_touch_orders_or_customers(): void
    {
        $a = $this->makeStore('ops-a');
        $b = $this->makeStore('ops-b');
        $p = $this->makeProduct($b);
        $this->manualOrder($b, [['product' => $p, 'qty' => 1]])->assertSessionHasNoErrors();
        $id = (int) DB::table('mshop_order')->where('siteid', $b['siteid'])->value('id');

        $this->actingAs($a['owner'])->get("/merchant/orders/$id/edit")->assertNotFound();
        $this->actingAs($a['owner'])->get('/merchant/customers/0598123123')->assertNotFound();
        $this->actingAs($a['owner'])->post('/merchant/customers/0598123123', ['note' => 'x'])->assertNotFound();
        $this->actingAs($a['owner'])->get('/merchant/customers')->assertDontSee('0598123123');
        // a product of store B cannot be ordered from store A
        $this->manualOrder($a, [['product' => $p, 'qty' => 1]])->assertSessionHasErrors('lines.0.product');

        $viewer = $this->makeStaff($b, 'viewer');
        $this->actingAs($viewer)->get('/merchant/customers')->assertOk();
        $this->actingAs($viewer)->get('/merchant/orders/create')->assertRedirect(route('mawkeb.dashboard'));
        $this->actingAs($viewer)->post('/merchant/customers/0598123123', ['note' => 'x'])->assertRedirect(route('mawkeb.dashboard'));
        $this->assertNull(DB::table('mawkeb_customers')->where('siteid', $b['siteid'])->value('note'));
    }

    public function test_poll_inventory_and_reports(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['stock' => '2']);
        $this->actingAs($store['owner'])->getJson('/merchant/orders/poll?after=0')->assertOk()->assertJson(['latest' => 0, 'pending' => 0]);
        $this->manualOrder($store, [['product' => $a, 'qty' => 1]]);
        $poll = $this->actingAs($store['owner'])->getJson('/merchant/orders/poll?after=1')->assertOk()->json();
        $this->assertGreaterThan(0, $poll['latest']);

        $this->actingAs($store['owner'])->get('/merchant/inventory')->assertOk()->assertSee('سماعات لاسلكية');
        $this->actingAs($store['owner'])->post('/merchant/inventory', ['threshold' => 0, 'stock' => [$a => 7]])->assertSessionHasNoErrors();
        $this->assertSame(7, $this->stock($store, $a));
        $this->actingAs($store['owner'])->get('/merchant/inventory?show=low')->assertDontSee('سماعات لاسلكية');

        $id = (int) DB::table('mshop_order')->where('siteid', $store['siteid'])->value('id');
        DB::table('mshop_order')->where('id', $id)->update(['statusdelivery' => 4]);
        $page = $this->actingAs($store['owner'])->get('/merchant/reports?days=7')->assertOk();
        $this->assertSame(1, $page->viewData('delivered'));
        $this->actingAs($store['owner'])->get('/merchant/reports?days=7&format=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_telegram_link_and_new_order_message(): void
    {
        config(['mawkeb.telegram.token' => 'TEST-TOKEN', 'mawkeb.telegram.username' => 'mawkeb_test_bot']);
        $store = $this->makeStore();
        $a = $this->makeProduct($store);
        $page = $this->actingAs($store['owner'])->get('/merchant/notifications')->assertOk();
        $link = $page->viewData('linkUrl');
        $this->assertStringStartsWith('https://t.me/mawkeb_test_bot?start=', $link);
        $token = substr($link, strpos($link, '=') + 1);

        \Illuminate\Support\Facades\Http::fake([
            'api.telegram.org/*/getUpdates' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => [
                ['update_id' => 10, 'message' => ['text' => '/start '.$token, 'chat' => ['id' => 555, 'first_name' => 'سامي']]],
                ['update_id' => 11, 'message' => ['text' => '/start wrongtokenwrongtokenwrongtoken1', 'chat' => ['id' => 666]]],
            ]]),
            'api.telegram.org/*/sendMessage' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => []]),
        ]);
        $this->assertSame(1, \App\Support\Notifier::collectLinks());
        $this->assertSame('555', DB::table('mawkeb_telegram_links')->where('siteid', $store['siteid'])->value('chat_id'));

        $this->manualOrder($store, [['product' => $a, 'qty' => 1]])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('mawkeb_notifications')->where('siteid', $store['siteid'])->whereNull('sent_at')->count());
        $this->assertSame([1, 0], \App\Support\Notifier::sendPending());
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && ($r['chat_id'] ?? null) == 555 && str_contains((string) ($r['text'] ?? ''), 'منى يدوي'));
        $this->assertSame(0, DB::table('mawkeb_notifications')->where('siteid', $store['siteid'])->whereNull('sent_at')->count());
    }
}
