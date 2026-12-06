<?php
// Read-only deployment checks: no customer accounts or orders are created.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$context = app('aimeos.context')->get(false);
$locale = \Aimeos\MShop::create($context, 'locale')->bootstrap('default','ar','ILS');
$context->setLocale($locale);
$check = static function (bool $ok, string $name): void {
    if (!$ok) { throw new RuntimeException("Check failed: ".$name); }
    echo "MAWKEB CHECK OK: ".$name.PHP_EOL;
};
$check($locale->getLanguageId() === 'ar' && $locale->getCurrencyId() === 'ILS', 'default locale');
$check(class_exists(\Aimeos\MShop\Service\Provider\Decorator\MawkeBRegion::class), 'shipping decorator autoload');
$check(function_exists('imagewebp'), 'WebP image support');
$check(\Illuminate\Support\Facades\DB::table('mshop_locale_site')->where('code','default')->exists(), 'database and default storefront');
foreach (['mawkeb.home','mawkeb.dashboard','mawkeb.products','mawkeb.orders','mawkeb.settings','aimeos_home'] as $name) {
    $check(\Illuminate\Support\Facades\Route::has($name), 'route '.$name);
}
echo 'MAWKEB CHECK: demo products = '.\Illuminate\Support\Facades\DB::table('mshop_product')->where('siteid',$locale->getSiteId())->count().PHP_EOL;

$manager = \Aimeos\MShop::create($context, 'service');
foreach (['delivery'=>'Standard','payment'=>'PostPay'] as $type=>$provider) {
    $item = $manager->create()->setType($type)->setProvider($provider)->setCode('mawkeb-probe');
    $check($manager->getProvider($item,$type) instanceof \Aimeos\MShop\Service\Provider\Iface, 'provider '.$provider);
}
$products = \Aimeos\MShop::create($context, 'product');
$filter = $products->filter(true)->add('product.siteid','==',$locale->getSiteId())->slice(0,10);
foreach ($products->search($filter,['price','stock','media']) as $product) {
    if (!str_starts_with($product->getCode(),'mawkeb-demo-')) continue;
    $check(!$product->getRefItems('price','default','default')->isEmpty(), 'demo price '.$product->getCode());
    $check(!$product->getStockItems('default')->isEmpty(), 'demo stock '.$product->getCode());
    $check(!$product->getRefItems('media')->isEmpty(), 'demo image '.$product->getCode());
}

if (getenv('RAILWAY_ENVIRONMENT_NAME') === 'staging') {
    // Isolated CLI basket: never submit, store an order, reserve stock, or contact a carrier.
    $basket = \Aimeos\Controller\Frontend::create($context,'basket');
    $basket->setType('mawkeb-smoke-'.bin2hex(random_bytes(6)));
    try {
        $basket->clear();
        $filter = $products->filter(true)->add('product.siteid','==',$locale->getSiteId())->add('product.code','==','mawkeb-demo-headphones');
        $sample = $products->search($filter,['price','stock','attribute','catalog','product'])->first();
        $check($sample !== null,'basket sample exists');
        $basket->addProduct($sample,2);
        $items = $basket->get()->getProducts();
        $check(count($items) === 1,'basket contains one product line');
        $line = is_array($items) ? reset($items) : $items->first();
        $check((float)$line->getQuantity() === 2.0,'basket quantity two');
        $check(abs((float)$line->getPrice()->getValue()*2-178.0)<0.001,'basket merchandise total 178 ILS');
        $basket->addAddress('payment',[
            'order.address.firstname'=>'Test','order.address.lastname'=>'Smoke',
            'order.address.countryid'=>'PS','order.address.state'=>'NAB',
            'order.address.city'=>'Test','order.address.address1'=>'Test',
            'order.address.mobile'=>'0500000000','nostore'=>true,
        ]);
        foreach (['mawkeb-westbank'=>true,'mawkeb-jerusalem'=>false,'mawkeb-interior'=>false] as $code=>$expected) {
            $item = $manager->create()->setType('delivery')->setProvider('Standard')->setCode($code);
            $provider = $manager->getProvider($item,'delivery');
            $check($provider->isAvailable($basket->get()) === $expected,'basket delivery eligibility '.$code);
        }
    } finally {
        $basket->clear();
    }
}
