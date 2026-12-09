<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Storefront ordering: delivery zone fee, fake-order protection, coupons and variant stock. */
class CheckoutFlowTest extends MawkebTestCase
{
    private function lastOrder(array $store): ?object
    {
        return DB::table('mshop_order')->where('siteid', $store['siteid'])->orderByDesc('id')->first();
    }

    private function orderTotals(int $orderId): array
    {
        $base = DB::table('mshop_order')->where('id', $orderId)->first();

        return [(float) $base->price, (float) $base->costs];
    }

    public function test_order_uses_the_merchant_zone_fee_and_records_the_phone(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store, ['price' => '89']);

        $this->openProduct($store, $productId);
        // shoppers type the local number only; international prefixes are refused
        $this->quickOrder($store, $productId, ['phone' => '+970599111222'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->quickOrder($store, $productId, ['phone' => '0599 111 222'])->assertOk()->assertJson(['ok' => true]);

        $order = $this->lastOrder($store);
        $this->assertNotNull($order);
        [$price, $costs] = $this->orderTotals((int) $order->id);
        $this->assertSame(89.0, $price);
        $this->assertSame(20.0, $costs); // West Bank default set by the owner
        $this->assertSame('0599111222', DB::table('mawkeb_order_flags')->where('order_id', $order->id)->value('phone'));
    }

    public function test_invalid_phone_and_unknown_zone_are_rejected(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store);

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['phone' => '0500000000'])->assertStatus(422)->assertJsonValidationErrors('phone');

        $response = $this->quickOrder($store, $productId, ['region' => 'mawkeb-nowhere']);
        $response->assertStatus(422)->assertJsonValidationErrors('region');
        $this->assertNull($this->lastOrder($store));
    }

    public function test_blocked_phone_and_hourly_limit_stop_orders(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store);

        $this->actingAs($store['owner'])->post('/merchant/settings/protection', ['action' => 'block', 'phone' => '0599 222 333'])->assertSessionHasNoErrors();
        $this->actingAs($store['owner'])->post('/merchant/settings/protection', ['action' => 'limit', 'max_per_hour' => 1])->assertSessionHasNoErrors();

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['phone' => '٠٥٩٩٢٢٢٣٣٣'])->assertStatus(422)->assertJsonValidationErrors('phone');

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['phone' => '0598444555'])->assertOk();
        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['phone' => '0598444555'])->assertStatus(422)->assertJsonValidationErrors('checkout');

        $this->assertSame(1, DB::table('mshop_order')->where('siteid', $store['siteid'])->count());
    }

    public function test_percent_coupon_discounts_the_order(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store, ['price' => '100']);

        $this->actingAs($store['owner'])->post('/merchant/coupons', ['code' => 'SALE10', 'type' => 'percent', 'value' => '10'])->assertSessionHasNoErrors();

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['coupon' => 'NOPE'])->assertStatus(422)->assertJsonValidationErrors('coupon');

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['coupon' => 'sale10'])->assertOk();

        [$price, $costs] = $this->orderTotals((int) $this->lastOrder($store)->id);
        $this->assertSame(90.0, $price);
        $this->assertSame(20.0, $costs);
    }

    public function test_variant_stock_blocks_sold_out_combinations_and_cancel_releases_it(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store, [
            'options_form' => 1, 'sizes' => 'M, L', 'colors' => 'أبيض', 'track_variants' => 1,
            'variant_stock' => [[1], [0]], 'stock' => '5',
        ]);
        $this->assertSame(1, (int) DB::table('mshop_stock')->where('siteid', $store['siteid'])->where('prodid', (string) $productId)->value('stocklevel'));

        $product = $this->openProduct($store, $productId);
        $size = collect($product['options']['size'])->keyBy(fn ($o) => mb_strtolower($o['label']));
        $color = $product['options']['color'][0]['id'];

        $this->quickOrder($store, $productId, ['size' => $size['l']['id'], 'color' => $color])->assertStatus(422);

        $this->quickOrder($store, $productId, ['size' => $size['m']['id'], 'color' => $color])->assertOk();
        $orderId = (int) $this->lastOrder($store)->id;
        $this->assertSame(0, (int) DB::table('mawkeb_variant_stock')->where('prodid', $productId)->where('size', 'm')->value('qty'));

        $this->openProduct($store, $productId);
        $this->quickOrder($store, $productId, ['size' => $size['m']['id'], 'color' => $color])->assertStatus(422);

        \App\Support\VariantStock::release($store['siteid'], $orderId);
        \App\Support\VariantStock::release($store['siteid'], $orderId); // idempotent
        $this->assertSame(1, (int) DB::table('mawkeb_variant_stock')->where('prodid', $productId)->where('size', 'm')->value('qty'));
    }

    public function test_purchase_pixel_fires_once_and_the_lead_is_marked_converted(): void
    {
        $store = $this->makeStore();
        $productId = $this->makeProduct($store);

        $this->openProduct($store, $productId);
        $this->postJson('/ar/'.$store['code'].'/order/lead', ['phone' => '0597333444', 'name' => 'ليلى', 'product' => $productId])->assertOk();
        $lead = DB::table('mawkeb_leads')->where('siteid', $store['siteid'])->first();
        $this->assertSame('0597333444', $lead->phone);
        $this->assertNull($lead->order_id);

        $this->quickOrder($store, $productId, ['phone' => '0597333444'])->assertOk();
        $orderId = (int) $this->lastOrder($store)->id;
        $this->assertSame($orderId, (int) DB::table('mawkeb_leads')->where('id', $lead->id)->value('order_id'));

        $thanks = '/ar/'.$store['code'].'/order/thanks';
        $this->get($thanks)->assertOk()->assertSee("mkTrack('Purchase'", false)->assertSee('order-'.$orderId, false);
        $this->get($thanks)->assertOk()->assertDontSee("mkTrack('Purchase'", false);
    }
}
