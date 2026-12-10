<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\MawkebTestCase;

/** Product feed, sitemap, robots.txt and product structured data. */
class FeedsTest extends MawkebTestCase
{
    public function test_feed_sitemap_and_structured_data_list_only_published_products_of_the_store(): void
    {
        $store = $this->makeStore();
        $withImage = $this->makeProduct($store, ['label' => 'سماعة <مميزة>', 'price' => '80', 'original_price' => '100', 'image' => UploadedFile::fake()->image('p.jpg', 600, 600)]);
        $noImage = $this->makeProduct($store, ['label' => 'بدون صورة']);
        $draft = $this->makeProduct($store, ['label' => 'مسودة سرية', 'status' => '0', 'image' => UploadedFile::fake()->image('d.jpg', 600, 600)]);
        $other = $this->makeStore('feed-o');
        $this->makeProduct($other, ['label' => 'منتج متجر آخر', 'image' => UploadedFile::fake()->image('o.jpg', 600, 600)]);
        $base = '/ar/'.$store['code'];

        $xml = $this->get("$base/feed/products.xml")->assertOk()->assertHeader('content-type', 'application/xml; charset=UTF-8')->getContent();
        $feed = simplexml_load_string($xml);
        $this->assertNotFalse($feed);
        $items = $feed->channel->item;
        $this->assertCount(1, $items);
        $g = $items[0]->children('http://base.google.com/ns/1.0');
        $this->assertSame('سماعة <مميزة>', (string) $g->title);
        $this->assertSame('100.00 ILS', (string) $g->price);
        $this->assertSame('80.00 ILS', (string) $g->sale_price);
        $this->assertSame('in_stock', (string) $g->availability);
        $this->assertStringNotContainsString('منتج متجر آخر', $xml);
        $this->assertStringNotContainsString('مسودة سرية', $xml);

        $csv = $this->get("$base/feed/products.csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('80.00 ILS', $csv);

        $map = $this->get("$base/sitemap.xml")->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($map));
        $this->assertStringContainsString("/product/$noImage/", $map);
        $this->assertStringNotContainsString("/product/$draft/", $map);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /merchant/')->assertSee($store['code'].'/sitemap.xml');

        $page = $this->get("$base/product/$withImage")->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $page, $m);
        $ld = json_decode($m[1], true);
        $this->assertSame('Product', $ld['@type']);
        $this->assertSame('80.00', $ld['offers']['price']);
        $this->assertSame('ILS', $ld['offers']['priceCurrency']);
        $this->assertStringNotContainsString('<مميزة></script>', $page);
    }
}
