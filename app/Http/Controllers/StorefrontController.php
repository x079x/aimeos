<?php
namespace App\Http\Controllers;

use App\Support\Storefront;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Customer-facing MAWKEB storefront: category and product pages, cart, one-page COD
 * checkout, order-from-product-page and verified-buyer reviews.
 * Commerce operations (basket, order creation, stock, delivery eligibility, payment)
 * are delegated to Aimeos' frontend controllers; this class only handles HTTP + views.
 */
class StorefrontController extends Controller
{
    private const DIGITS = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];

    private function view(string $name, array $data = [])
    {
        return response()->view('mawkeb.store.'.$name, $data + ['siteItem' => Storefront::site()]);
    }

    /**
     * Failure answer for both plain form posts (redirect back with errors) and AJAX posts
     * (422 JSON with per-field messages and a fresh one-time checkout token).
     */
    private function fail(Request $request, string $backUrl, array $errors, bool $withToken = false)
    {
        $errors = array_map(fn ($m) => array_values((array) $m), $errors);
        if ($request->expectsJson()) {
            $body = ['message' => collect($errors)->flatten()->first(), 'errors' => $errors];
            if ($withToken) { $body['token'] = $this->token($request); }
            return response()->json($body, 422);
        }
        return redirect($backUrl)->withInput()->withErrors($errors);
    }

    private function go(Request $request, string $url, array $extra = [])
    {
        return $request->expectsJson() ? response()->json(['ok' => true, 'redirect' => $url] + $extra) : redirect($url);
    }

    private function customerValidator(Request $request)
    {
        return validator($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (\App\Support\Phone::normalize($value) === null) { $fail('رقم الجوال غير صحيح. اكتب رقماً مثل 0599123456'); }
            }],
            'region' => ['required', 'string', 'max:40', 'regex:/^mawkeb-[a-z0-9-]+$/'],
            'city' => ['required', 'string', 'min:2', 'max:60'],
            'address' => ['required', 'string', 'min:3', 'max:160'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'اكتب اسمك.', 'name.min' => 'اكتب اسمك كاملاً.',
            'phone.required' => 'اكتب رقم هاتفك.', 'phone.regex' => 'رقم الهاتف غير صحيح. مثال: 0599123456',
            'region.required' => 'اختر منطقتك.', 'region.regex' => 'اختر منطقتك من القائمة.',
            'city.required' => 'اكتب المدينة أو البلدة.', 'city.min' => 'اكتب اسم المدينة أو البلدة.',
            'address.required' => 'اكتب العنوان بالتفصيل.', 'address.min' => 'اكتب العنوان بتفصيل أكثر.',
            'name.max' => 'الاسم طويل جداً.', 'city.max' => 'اسم المدينة طويل جداً.', 'address.max' => 'العنوان طويل جداً.', 'notes.max' => 'الملاحظات طويلة جداً.',
        ]);
    }

    private function token(Request $request): string
    {
        $token = Str::random(40);
        $request->session()->put('mawkeb_checkout_token', $token);
        return $token;
    }

    public function category(Request $request, string $locale, string $site, string $id)
    {
        $category = collect(Storefront::categories())->firstWhere('id', $id);
        abort_unless($category, 404);
        $page = max(1, (int) $request->query('page', 1));
        $sort = in_array($request->query('sort'), ['new', 'price-asc', 'price-desc'], true) ? $request->query('sort') : 'new';
        $result = Storefront::products(null, $sort, $page, 24, $id);
        return $this->view('category', compact('category', 'result', 'page', 'sort'));
    }

    public function product(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $related = collect(Storefront::products(null, 'new', 1, 9, $product['categories'][0]['id'] ?? null)['items'])
            ->reject(fn ($p) => $p['id'] === $product['id'])->take(4)->values()->all();
        return $this->view('product', [
            'product' => $product, 'related' => $related, 'zones' => Storefront::zones(),
            'codEnabled' => Storefront::codService() !== null, 'token' => $this->token($request),
        ]);
    }

    /** Validates size/colour choices against the product's own config attributes. */
    /** Per size/colour stock check. Returns field => message when the combination is short. */
    private function variantShortage(array $product, array $config, int $qty, int $inBasket = 0): array
    {
        if (empty($product['variants'])) { return []; }
        $labels = ['size' => '', 'color' => ''];
        foreach (['size', 'color'] as $type) {
            foreach ($product['options'][$type] ?? [] as $o) {
                if (isset($config[$o['id']])) { $labels[$type] = $o['label']; }
            }
        }
        $left = $product['variants'][\App\Support\VariantStock::key($labels['size'], $labels['color'])] ?? 0;
        if ($left >= $qty + $inBasket) { return []; }
        $what = trim($labels['size'].' '.$labels['color']);
        $msg = $left - $inBasket <= 0 ? 'نفد '.$what.' من المخزون. اختر مقاساً أو لوناً آخر.' : 'المتوفر من '.$what.' '.($left - $inBasket).' فقط.';
        return [!empty($product['options']['size']) ? 'size' : 'color' => $msg];
    }

    private function chosenOptions(array $product, Request $request): array
    {
        $config = [];
        $missing = [];
        foreach (['size' => 'المقاس', 'color' => 'اللون'] as $type => $label) {
            $values = $product['options'][$type] ?? [];
            if (!$values) { continue; }
            $match = collect($values)->firstWhere('id', (string) $request->input($type, ''));
            if (!$match) {
                $missing[$type] = 'اختر '.$label.'.';
                continue;
            }
            $config[$match['id']] = 1;
        }
        if (!empty($missing)) {
            throw \Illuminate\Validation\ValidationException::withMessages($missing);
        }
        return $config;
    }

    public function cartAdd(Request $request, string $locale, string $site)
    {
        $data = $request->validate(['product' => ['required', 'integer', 'min:1'], 'qty' => ['nullable', 'integer', 'min:1', 'max:50'], 'buy' => ['nullable', 'in:1']]);
        $product = Storefront::product((string) $data['product']);
        abort_unless($product, 404);
        $productUrl = route('mawkeb.store.product', ['locale' => $locale, 'site' => $site, 'id' => $product['id'], 'slug' => $product['slug']]);
        if (!$product['in_stock']) {
            return $this->fail($request, url()->previous(), ['cart' => 'نفدت كمية هذا المنتج.']);
        }
        try {
            $config = $this->chosenOptions($product, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson()) {
                return $this->fail($request, $productUrl, $e->errors() + ['cart' => 'اختر المقاس واللون أولاً.']);
            }
            return redirect($productUrl.'#order')->withErrors(['cart' => 'اختر المقاس واللون أولاً.']);
        }
        $inBasket = 0;
        foreach (Storefront::basket()->getProducts() as $line) {
            $same = (string) $line->getProductId() === (string) $product['id'];
            foreach ($line->getAttributeItems('config') as $a) { if (!isset($config[(string) $a->getAttributeId()])) { $same = false; } }
            if ($same) { $inBasket += (int) $line->getQuantity(); }
        }
        if ($short = $this->variantShortage($product, $config, (int) ($data['qty'] ?? 1), $inBasket)) {
            return $this->fail($request, $productUrl, $short + ['cart' => reset($short)]);
        }
        try {
            \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket')
                ->addProduct($product['item'], (float) ($data['qty'] ?? 1), [], $config)->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
            return $this->fail($request, url()->previous(), ['cart' => 'تعذّر إضافة المنتج: الكمية المطلوبة غير متوفرة.']);
        }
        if (!empty($data['buy'])) {
            return $this->go($request, route('mawkeb.store.checkout', ['locale' => $locale, 'site' => $site]));
        }
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => Storefront::basketCount(),
                'drawer' => view('mawkeb.store.partials.cart-drawer', ['site' => Storefront::site(), 'added' => $product['name']])->render(),
                'track' => ['ids' => [(string) $product['id']], 'value' => round((float) ($product['price'] ?? 0) * (int) ($data['qty'] ?? 1), 2)],
            ]);
        }
        return back()->with('cart_added', $product['name']);
    }

    public function cartUpdate(Request $request, string $locale, string $site)
    {
        $data = $request->validate(['pos' => ['required', 'integer', 'min:0'], 'qty' => ['required', 'integer', 'min:0', 'max:50']]);
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        try {
            if ((int) $data['qty'] === 0) {
                $basket->deleteProduct((int) $data['pos']);
            } else {
                $basket->updateProduct((int) $data['pos'], (float) $data['qty']);
            }
            $basket->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
            return $this->fail($request, url()->previous(), ['cart' => 'الكمية المطلوبة غير متوفرة.']);
        }
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => Storefront::basketCount(),
                'drawer' => view('mawkeb.store.partials.cart-drawer', ['site' => Storefront::site(), 'added' => null])->render(),
            ]);
        }
        return back();
    }

    public function checkout(Request $request, string $locale, string $site)
    {
        $basket = Storefront::basket();
        $lines = Storefront::lines($basket);
        return $this->view('checkout', [
            'lines' => $lines,
            'coupon' => Storefront::coupon($basket),
            'subtotal' => array_sum(array_column($lines, 'total')),
            'zones' => Storefront::zones(),
            'codEnabled' => Storefront::codService() !== null,
            'token' => $this->token($request),
        ]);
    }

    public function placeOrder(Request $request, string $locale, string $site)
    {
        return $this->submit($request, $locale, $site, route('mawkeb.store.checkout', ['locale' => $locale, 'site' => $site]));
    }

    /** "Order now" from the product page: the basket becomes exactly this product. */
    public function quickOrder(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $back = route('mawkeb.store.product', ['locale' => $locale, 'site' => $site, 'id' => $product['id'], 'slug' => $product['slug']]).'#order';
        $qty = max(1, min(50, (int) $request->input('qty', 1)));
        if (!$product['in_stock']) {
            return $this->fail($request, $back, ['checkout' => 'نفدت كمية هذا المنتج.'], true);
        }
        $errors = [];
        try {
            $config = $this->chosenOptions($product, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
        }
        if (!$errors) {
            $errors += $this->variantShortage($product, $config, (int) $qty);
        }
        if (!$request->filled('website')) {
            $errors += $this->customerValidator($request)->errors()->toArray();
        }
        if ($errors) {
            return $this->fail($request, $back, $errors, true);
        }
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        try {
            $basket->clear()->addProduct($product['item'], (float) $qty, [], $config)->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
            return $this->fail($request, $back, ['qty' => 'الكمية المطلوبة غير متوفرة حالياً. قلّل الكمية وحاول مرة أخرى.'], true);
        }
        if ($request->filled('coupon')) {
            try {
                $basket->addCoupon(strtoupper(trim(mb_substr((string) $request->input('coupon'), 0, 40))))->save();
            } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
                return $this->fail($request, $back, ['coupon' => 'كود الخصم غير صالح أو منتهي أو لا ينطبق على طلبك.'], true);
            }
        }
        return $this->submit($request, $locale, $site, $back);
    }

    private function submit(Request $request, string $locale, string $site, string $backUrl)
    {
        $params = ['locale' => $locale, 'site' => $site];
        if ($request->filled('website')) { // honeypot: humans never see this field
            return $this->go($request, $backUrl);
        }
        $expected = $request->session()->pull('mawkeb_checkout_token');
        if ($expected === null || !hash_equals($expected, (string) $request->input('token'))) {
            if ($request->session()->has('mawkeb_last_order')) {
                return $this->go($request, route('mawkeb.store.thanks', $params));
            }
            return $this->fail($request, $backUrl, ['checkout' => 'انتهت صلاحية الصفحة. راجع طلبك واضغط تأكيد مرة أخرى.'], true);
        }
        $validator = $this->customerValidator($request);
        if ($validator->fails()) {
            return $this->fail($request, $backUrl, $validator->errors()->toArray(), true);
        }
        $data = $validator->validated();
        $zones = Storefront::zones();
        $zone = isset($zones[$data['region']]) ? $data['region'] : null;
        [, $country, $state] = \App\Support\DeliveryZones::AREAS[$zone ? $zones[$zone]['area'] : 'westbank'];
        $cod = Storefront::codService();
        $fail = fn (string $msg, string $field = 'checkout') => $this->fail($request, $backUrl, [$field => $msg], true);
        if (!$zone || !isset($zones[$zone])) {
            return $fail('هذا المتجر لا يوصّل إلى منطقتك حالياً. اختر منطقة أخرى.', 'region');
        }
        if (!$cod) {
            return $fail('هذا المتجر لا يستقبل الطلبات حالياً.');
        }
        $phone = \App\Support\Phone::normalize($data['phone']);
        $siteId = Storefront::site()->getSiteId();
        if (\App\Support\OrderRisk::isBlocked($siteId, $phone)) {
            return $fail('لا يمكن إتمام الطلب من هذا الرقم. تواصل مع المتجر مباشرة.', 'phone');
        }
        $limit = \App\Support\OrderRisk::maxPerHour((array) (Storefront::site()->getConfig()['mawkeb'] ?? []));
        if ($limit > 0 && \App\Support\OrderRisk::recentCount($siteId, $phone) >= $limit) {
            return $fail('وصلنا عدد كبير من الطلبات من هذا الرقم خلال آخر ساعة. تواصل مع المتجر إذا أردت طلباً إضافياً.');
        }
        $parts = preg_split('/\s+/u', trim($data['name']), 2);
        $context = Storefront::context();
        $basketCntl = \Aimeos\Controller\Frontend::create($context, 'basket');
        if (!count($basketCntl->get()->getProducts())) {
            return $fail('سلتك فارغة.');
        }
        try {
            $services = \Aimeos\Controller\Frontend::create($context, 'service');
            $basketCntl->deleteAddress('payment')->deleteAddress('delivery')
                ->addAddress('payment', [
                    'order.address.firstname' => $parts[0], 'order.address.lastname' => $parts[1] ?? '',
                    'order.address.mobile' => $phone, 'order.address.countryid' => $country, 'order.address.state' => $state,
                    'order.address.city' => $data['city'], 'order.address.address1' => $data['address'], 'order.address.languageid' => 'ar',
                ])
                ->deleteService('delivery')->deleteService('payment')
                ->addService((clone $services)->uses(['price'])->get($zones[$zone]['id']))
                ->addService($cod);
            $basketCntl->get()->setChannel('web')->setComment(trim(strip_tags((string) ($data['notes'] ?? ''))));
            $order = $basketCntl->store();
            \App\Support\OrderRisk::record($siteId, (int) $order->getId(), $phone);
            \App\Support\VariantStock::take($siteId, (int) $order->getId());
            \Illuminate\Support\Facades\DB::table('mawkeb_leads')->where('siteid', $siteId)
                ->where(fn ($q) => $q->where('session_key', hash('sha256', $request->session()->getId()))->orWhere('phone', $phone))
                ->whereNull('order_id')->update(['order_id' => (int) $order->getId(), 'updated_at' => now()]);
            $services->process($order, $cod->getId(), [
                'payment.url-success' => route('mawkeb.store.thanks', $params),
                'payment.url-self' => $backUrl,
                'payment.url-update' => route('mawkeb.store.thanks', $params),
            ], []);
            $basketCntl->clear()->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\Controller\Frontend\Exception $e) {
            report($e);
            return $fail('تعذّر إتمام الطلب: '.($e->getCode() === 400 ? 'منطقة التوصيل غير متاحة لهذا العنوان.' : 'تحقق من توفر الكميات وحاول مرة أخرى.'));
        } catch (\Aimeos\MShop\Exception $e) {
            report($e);
            return $fail('تعذّر إتمام الطلب. تحقق من توفر الكميات وحاول مرة أخرى.');
        }
        $request->session()->put('mawkeb_last_order', [
            'id' => (string) $order->getId(),
            'total' => (float) $order->getPrice()->getValue() + (float) $order->getPrice()->getCosts(),
            'name' => $parts[0],
            'site' => $site,
            'products' => collect($order->getProducts())->map(fn ($p) => ['id' => (string) $p->getProductId(), 'name' => $p->getName(), 'qty' => (int) $p->getQuantity(), 'price' => (float) $p->getPrice()->getValue()])->values()->all(),
            'tracked' => false,
        ]);
        return $this->go($request, route('mawkeb.store.thanks', $params));
    }

    public function thanks(Request $request, string $locale, string $site)
    {
        $last = $request->session()->get('mawkeb_last_order');
        if (!$last || ($last['site'] ?? null) !== $site) {
            return redirect()->route('aimeos_home', ['locale' => $locale, 'site' => $site]);
        }
        // Marketing "Purchase" events fire once per order, never on refresh.
        $firstView = empty($last['tracked']);
        if ($firstView) {
            $last['tracked'] = true;
            $request->session()->put('mawkeb_last_order', $last);
        }
        return $this->view('thanks', ['last' => $last, 'firstView' => $firstView]);
    }

    /** Verified-buyer review: order number + the phone used for that order. Moderated by the merchant. */
    public function review(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $back = route('mawkeb.store.product', ['locale' => $locale, 'site' => $site, 'id' => $product['id'], 'slug' => $product['slug']]).'#reviews';
        $validator = validator($request->all(), [
            'order' => ['required', 'integer', 'min:1'],
            'phone' => ['required', 'string', 'max:20'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_name' => ['required', 'string', 'max:60'],
            'comment' => ['nullable', 'string', 'max:600'],
        ], ['rating.required' => 'اختر عدد النجوم.', 'order.required' => 'اكتب رقم طلبك.', 'review_name.required' => 'اكتب اسمك.', 'phone.required' => 'اكتب رقم الهاتف المستخدم في الطلب.']);
        if ($validator->fails()) {
            return redirect($back)->withInput()->withErrors($validator, 'review');
        }
        $data = $validator->validated();
        $siteId = Storefront::context()->locale()->getSiteId();
        $phone = preg_replace('/\D+/', '', strtr($data['phone'], self::DIGITS));
        $orderProduct = DB::table('mshop_order as o')
            ->join('mshop_order_product as op', fn ($j) => $j->on('op.parentid', '=', 'o.id')->on('op.siteid', '=', 'o.siteid'))
            ->join('mshop_order_address as a', fn ($j) => $j->on('a.parentid', '=', 'o.id')->on('a.siteid', '=', 'o.siteid'))
            ->where('o.siteid', $siteId)->where('o.id', (int) $data['order'])->where('op.prodid', (string) $product['id'])
            ->whereNotIn('o.statuspayment', [-1, 0, 1, 2])
            ->whereRaw("regexp_replace(a.mobile, '[^0-9]', '', 'g') = ?", [$phone])
            ->select('op.id')->first();
        if (!$orderProduct) {
            return redirect($back)->withInput()->withErrors(['order' => 'لم نجد طلباً بهذا الرقم والهاتف يحتوي هذا المنتج.'], 'review');
        }
        $customer = 'order-'.(int) $data['order'];
        if (DB::table('mshop_review')->where('siteid', $siteId)->where('domain', 'product')->where('refid', (string) $product['id'])->where('customerid', $customer)->exists()) {
            return redirect($back)->withErrors(['order' => 'تم استلام تقييمك لهذا الطلب مسبقاً.'], 'review');
        }
        $manager = \Aimeos\MShop::create(Storefront::context(), 'review');
        $manager->save($manager->create()->setDomain('product')->setRefId((string) $product['id'])->setCustomerId($customer)
            ->setOrderProductId((string) $orderProduct->id)->setName(strip_tags($data['review_name']))
            ->setRating((int) $data['rating'])->setComment(trim(strip_tags((string) ($data['comment'] ?? ''))))->setStatus(0));
        return redirect($back)->with('review_sent', true);
    }

    /* ------------------------------------------------------------------ coupons */

    public function couponApply(Request $request, string $locale, string $site)
    {
        $data = $request->validate(['coupon' => ['required', 'string', 'max:40']], ['coupon.required' => 'اكتب كود الخصم.']);
        $code = strtoupper(trim($data['coupon']));
        $back = route('mawkeb.store.checkout', ['locale' => $locale, 'site' => $site]);
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        try {
            foreach ($basket->get()->getCoupons()->keys()->all() as $old) { $basket->deleteCoupon($old); }
            $basket->addCoupon($code)->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception $e) {
            $msg = $e->getCode() === 429 ? 'محاولات كثيرة. حاول بعد قليل.' : 'كود الخصم غير صالح أو منتهي أو لا ينطبق على طلبك.';
            return $this->fail($request, $back, ['coupon' => $msg]);
        } catch (\Aimeos\MShop\Exception $e) {
            return $this->fail($request, $back, ['coupon' => 'كود الخصم غير صالح أو منتهي أو لا ينطبق على طلبك.']);
        }
        return $this->go($request, $back);
    }

    public function couponRemove(Request $request, string $locale, string $site)
    {
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        foreach ($basket->get()->getCoupons()->keys()->all() as $old) { $basket->deleteCoupon($old); }
        $basket->save();
        return $this->go($request, route('mawkeb.store.checkout', ['locale' => $locale, 'site' => $site]));
    }

    /* ------------------------------------------------------------------ abandoned checkouts */

    /** Saves what the shopper typed so far (name, phone, zone, cart) for the merchant to follow up. */
    public function lead(Request $request, string $locale, string $site)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'], 'phone' => ['required', 'string', 'max:20'],
            'region' => ['nullable', 'string', 'max:40'], 'product' => ['nullable', 'integer'], 'qty' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $phone = \App\Support\Phone::normalize($data['phone']);
        if (!$phone) { return response()->json(['ok' => false], 422); }
        $zones = Storefront::zones();
        $items = []; $total = 0.0;
        if (!empty($data['product']) && ($product = Storefront::product((string) $data['product']))) {
            $qty = (int) ($data['qty'] ?? 1);
            $items[] = $product['name'].' × '.$qty;
            $total = (float) ($product['price'] ?? 0) * $qty;
        } else {
            foreach (Storefront::lines(Storefront::basket()) as $line) {
                $items[] = $line['name'].(count($line['options']) ? ' ('.implode('/', $line['options']).')' : '').' × '.$line['qty'];
                $total += (float) $line['total'];
            }
        }
        if (!$items) { return response()->json(['ok' => false], 422); }
        \Illuminate\Support\Facades\DB::table('mawkeb_leads')->updateOrInsert(
            ['siteid' => Storefront::site()->getSiteId(), 'session_key' => hash('sha256', $request->session()->getId())],
            ['name' => $data['name'] ? mb_substr(strip_tags($data['name']), 0, 80) : null, 'phone' => $phone,
                'zone' => isset($zones[$data['region'] ?? '']) ? $zones[$data['region']]['label'] : null,
                'items' => implode('، ', $items), 'total' => round($total, 2), 'order_id' => null, 'updated_at' => now(), 'created_at' => now()]
        );
        return response()->json(['ok' => true]);
    }
}
