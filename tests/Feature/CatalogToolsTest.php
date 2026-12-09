<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Product CSV import/export, bulk prices and product extras. */
class CatalogToolsTest extends MawkebTestCase
{
    private function csv(string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "\xEF\xBB\xBF".$content);
        return new UploadedFile($path, 'products.csv', 'text/csv', null, true);
    }

    private function price(int $productId): array
    {
        $row = DB::table('mshop_product_list as l')->join('mshop_price as p', 'p.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->where('l.parentid', $productId)->where('l.domain', 'price')->first(['p.value', 'p.rebate']);
        return [(float) $row->value, (float) $row->rebate];
    }

    public function test_import_creates_and_updates_products_with_categories_options_and_extras(): void
    {
        $store = $this->makeStore();
        $existing = $this->makeProduct($store, ['price' => '50', 'stock' => '3']);
        $code = DB::table('mshop_product')->where('id', $existing)->value('code');

        $csv = "الكود,الاسم,السعر,السعر قبل الخصم,الكمية,منشور,الأقسام,المقاسات,الألوان,الوصف,رابط الصورة,كلمات مفتاحية,المواصفات\n"
            .",قميص صيفي,89,120,10,نعم,رجالي؛ صيفي,\"S، M\",أبيض,قميص مريح,,\"قطن، هدية\",الخامة: قطن؛ بلد الصنع: تركيا\n"
            ."$code,,45,,7,,,,,,,,\n"
            .",منتج بلا سعر,,,,,,,,,,,\n"
            .",رابط سيء,10,,,,,,,,http://example.com/a.jpg,,\n";
        $this->actingAs($store['owner'])->post('/merchant/products/import', ['file' => $this->csv($csv)])->assertRedirect('/merchant/products/import');
        $report = session("import_report");
        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['updated']);
        $this->assertSame([4, 5], array_column($report['errors'], 0));

        $new = DB::table('mshop_product')->where('siteid', $store['siteid'])->where('label', 'قميص صيفي')->first();
        $this->assertNotNull($new);
        $this->assertSame(1, (int) $new->status);
        $this->assertSame([89.0, 31.0], $this->price((int) $new->id));
        $this->assertSame(10, (int) DB::table('mshop_stock')->where('prodid', (string) $new->id)->value('stocklevel'));
        $this->assertSame(2, DB::table('mshop_catalog')->where('siteid', $store['siteid'])->whereIn('label', ['رجالي', 'صيفي'])->count());
        $config = json_decode($new->config, true)['mawkeb'];
        $this->assertSame(['قطن', 'هدية'], $config['tags']);
        $this->assertSame([['الخامة', 'قطن'], ['بلد الصنع', 'تركيا']], $config['specs']);
        $sizes = DB::table('mshop_product_list as l')->join('mshop_attribute as a', 'a.id', '=', DB::raw('CAST(l.refid AS INTEGER)'))
            ->where('l.parentid', $new->id)->where('l.domain', 'attribute')->where('a.type', 'size')->pluck('a.label')->sort()->values()->all();
        $this->assertSame(['M', 'S'], $sizes);

        $this->assertSame([45.0, 0.0], $this->price($existing));
        $this->assertSame(7, (int) DB::table('mshop_stock')->where('prodid', (string) $existing)->value('stocklevel'));
        $this->assertSame('سماعات لاسلكية', DB::table('mshop_product')->where('id', $existing)->value('label'));

        $this->actingAs($store['owner'])->get('/merchant/products/import')->assertOk()->assertSee('منتجات جديدة');
        $export = $this->actingAs($store['owner'])->get('/merchant/products/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('قميص صيفي', $export);
        $this->assertStringContainsString('الخامة: قطن', $export);
    }

    public function test_import_rejects_bad_files_and_cannot_touch_other_stores(): void
    {
        $a = $this->makeStore('cat-a');
        $b = $this->makeStore('cat-b');
        $foreign = $this->makeProduct($b, ['price' => '99']);
        $code = DB::table('mshop_product')->where('id', $foreign)->value('code');

        $this->actingAs($a['owner'])->post('/merchant/products/import', ['file' => $this->csv("foo,bar\n1,2\n")])->assertSessionHasErrors('file');
        // the same code in another store creates a new product in store A, never edits store B
        $this->actingAs($a['owner'])->post('/merchant/products/import', ['file' => $this->csv("code,name,price\n$code,نسخة,10\n")]);
        $this->assertSame([99.0, 0.0], $this->price($foreign));
        $this->assertSame(1, DB::table('mshop_product')->where('siteid', $a['siteid'])->where('code', $code)->count());

        $viewer = $this->makeStaff($a, 'viewer');
        $this->actingAs($viewer)->post('/merchant/products/import', ['file' => $this->csv("name,price\nx,1\n")])->assertRedirect(route('mawkeb.dashboard'));
    }

    public function test_bulk_prices_sale_end_sale_raise_and_category_scope(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store, ['price' => '100']);
        $b = $this->makeProduct($store, ['price' => '80']);

        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'sale', 'percent' => 20, 'ids' => [$a, $b]])->assertSessionHasNoErrors();
        $this->assertSame([80.0, 20.0], $this->price($a));
        $this->assertSame([64.0, 16.0], $this->price($b));

        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'end_sale', 'ids' => [$a]])->assertSessionHasNoErrors();
        $this->assertSame([100.0, 0.0], $this->price($a));

        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'raise', 'percent' => 10, 'ids' => [$a]])->assertSessionHasNoErrors();
        $this->assertSame([110.0, 0.0], $this->price($a));

        $this->actingAs($store['owner'])->post('/merchant/categories', ['label' => 'عروض']);
        $cat = (int) DB::table('mshop_catalog')->where('siteid', $store['siteid'])->where('label', 'عروض')->value('id');
        $this->actingAs($store['owner'])->patch("/merchant/products/$a", ['label' => 'سماعات لاسلكية', 'status' => 1, 'categories_form' => 1, 'categories' => [$cat]])->assertSessionHasNoErrors();
        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'set', 'amount' => 55, 'category' => $cat])->assertSessionHasNoErrors();
        $this->assertSame(55.0, $this->price($a)[0]);
        $this->assertSame(64.0, $this->price($b)[0]);

        $other = $this->makeStore('cat-other');
        $foreign = $this->makeProduct($other, ['price' => '30']);
        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'set', 'amount' => 1, 'ids' => [$foreign]])->assertSessionHasErrors('ids');
        $this->actingAs($store['owner'])->post('/merchant/products/prices', ['mode' => 'set', 'amount' => 1, 'category' => 999999])->assertNotFound();
        $this->assertSame(30.0, $this->price($foreign)[0]);
    }

    public function test_product_form_saves_specs_tags_seo_and_same_store_related_products(): void
    {
        $store = $this->makeStore();
        $a = $this->makeProduct($store);
        $b = $this->makeProduct($store, ['label' => 'حقيبة ظهر']);
        $foreign = $this->makeProduct($this->makeStore('rel-x'));

        $this->actingAs($store['owner'])->patch("/merchant/products/$a", [
            'label' => 'سماعات لاسلكية', 'status' => 1, 'options_form' => 1,
            'specs' => "البطارية: 30 ساعة\nالبلوتوث | 5.3\nسطر بلا قيمة", 'tags' => 'رياضة، هدية، رياضة',
            'seo_title' => 'سماعات لاسلكية بسعر ممتاز', 'seo_description' => 'وصف قصير', 'related' => [$b, $foreign, $a],
        ])->assertSessionHasNoErrors();
        $mk = json_decode(DB::table('mshop_product')->where('id', $a)->value('config'), true)['mawkeb'];
        $this->assertSame([['البطارية', '30 ساعة'], ['البلوتوث', '5.3']], $mk['specs']);
        $this->assertSame(['رياضة', 'هدية'], $mk['tags']);
        $this->assertSame([$b], $mk['related']);
        $this->assertSame('سماعات لاسلكية بسعر ممتاز', $mk['seo_title']);
        $this->assertSame(1, DB::table('mshop_text')->where('siteid', $store['siteid'])->where('type', 'meta-keyword')->where('content', 'like', '%هدية%')->count());
    }
}
