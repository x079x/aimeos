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
