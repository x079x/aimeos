<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Merchant-controlled delivery zones (owner defaults: West Bank 20, Jerusalem 30, Interior 70). */
class DeliveryZonesTest extends MawkebTestCase
{
    private function zones(string $siteId): array
    {
        return DB::table('mshop_service as s')
            ->leftJoin('mshop_service_list as l', fn ($j) => $j->on('l.parentid', '=', 's.id')->where('l.domain', 'price'))
            ->leftJoin('mshop_price as p', 'p.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->where('s.siteid', $siteId)->where('s.type', 'delivery')->orderBy('s.pos')
            ->get(['s.code', 's.label', 's.status', 'p.costs'])->all();
    }

    public function test_new_store_gets_the_owner_default_zones(): void
    {
        $store = $this->makeStore();

        $zones = $this->zones($store['siteid']);
        $this->assertSame(['الضفة الغربية', 'القدس', 'الداخل'], array_column($zones, 'label'));
        $this->assertSame([20.0, 30.0, 70.0], array_map('floatval', array_column($zones, 'costs')));
        $this->assertSame(1, (int) DB::table('mshop_service')->where('siteid', $store['siteid'])->where('code', 'mawkeb-cod')->value('status'));
    }

    public function test_merchant_edits_fees_adds_a_zone_and_removes_one(): void
    {
        $store = $this->makeStore();
        $codes = array_column($this->zones($store['siteid']), 'code');

        $this->actingAs($store['owner'])->patch('/merchant/settings/services', [
            'cod' => 1,
            'zones' => [
                ['code' => $codes[0], 'name' => 'الضفة الغربية', 'area' => 'westbank', 'fee' => '25', 'active' => 1],
                ['code' => $codes[1], 'name' => 'القدس', 'area' => 'jerusalem', 'fee' => '30', 'active' => 1],
                ['name' => 'رام الله والبيرة', 'area' => 'westbank', 'fee' => '15', 'active' => 1],
            ],
            'remove' => [$codes[2]],
        ])->assertSessionHasNoErrors();

        $zones = $this->zones($store['siteid']);
        $this->assertSame(['الضفة الغربية', 'القدس', 'رام الله والبيرة'], array_column($zones, 'label'));
        $this->assertSame([25.0, 30.0, 15.0], array_map('floatval', array_column($zones, 'costs')));
    }

    public function test_duplicate_zone_names_and_no_active_zone_are_rejected(): void
    {
        $store = $this->makeStore();
        $owner = $store['owner'];

        $this->actingAs($owner)->patch('/merchant/settings/services', ['cod' => 1, 'zones' => [
            ['name' => 'نابلس', 'area' => 'westbank', 'fee' => '20', 'active' => 1],
            ['name' => ' نابلس ', 'area' => 'westbank', 'fee' => '25', 'active' => 1],
        ]])->assertSessionHasErrors('zones.0.name');

        $this->actingAs($owner)->patch('/merchant/settings/services', ['cod' => 1, 'zones' => [
            ['name' => 'نابلس', 'area' => 'westbank', 'fee' => '20'],
        ]])->assertSessionHasErrors('zones');

        $this->actingAs($owner)->patch('/merchant/settings/services', ['cod' => 1, 'zones' => [
            ['name' => 'نابلس', 'area' => 'mars', 'fee' => '-5', 'active' => 1],
        ]])->assertSessionHasErrors(['zones.0.area', 'zones.0.fee']);

        $this->assertCount(3, $this->zones($store['siteid']));
    }
}
