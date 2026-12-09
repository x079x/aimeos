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
                if (\App\Support\Phone::local($value) === null) { $fail('اكتب رقم الجوال المحلي من 10 أرقام، مثل 0599123456'); }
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
        $filters = Storefront::filters($request->query());
        $result = Storefront::products(null, $sort, $page, 24, $id, false, $filters);
        $facets = Storefront::facets($id);
        return $this->view('category', compact('category', 'result', 'page', 'sort', 'filters', 'facets'));
    }

    public function product(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $related = collect(Storefront::products(null, 'new', 1, 9, $product['categories'][0]['id'] ?? null)['items'])
            ->reject(fn ($p) => $p['id'] === $product['id'])->take(4)->values()->all();
        $with = $product['related_ids'] ? Storefront::cardsFor($product['related_ids']) : [];
        if ($with) {
            $related = array_values(array_filter($related, fn ($p) => !in_array((int) $p['id'], $product['related_ids'], true)));
        }
        return $this->view('product', [
            'product' => $product, 'related' => $related, 'with' => $with, 'zones' => Storefront::zones(),
            'codEnabled' => Storefront::codService() !== null, 'token' => $this->token($request),
            'autoOffers' => \App\Support\AutoOffers::config(Storefront::site()),
        ]);
    }

    /** Validates size/colour choices against the product's own config attributes. */
    /** Per size/colour stock check. Returns field => message when the combination is short. */
    private function variantShortage(array $product, array $config, int $qty, int $inBasket = 0): array
    {
        return \App\Support\OrderPlacer::shortage($product, $config, $qty, $inBasket);
    }

    private function chosenOptions(array $product, Request $request): array
    {
        return \App\Support\OrderPlacer::options($product, $request->all());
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
        \App\Support\AutoOffers::sync();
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
        \App\Support\AutoOffers::sync();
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
        \App\Support\AutoOffers::sync();
        $basket = Storefront::basket();
        $lines = Storefront::lines($basket);
        return $this->view('checkout', [
            'lines' => $lines,
            'coupon' => Storefront::coupon($basket),
            'subtotal' => array_sum(array_column($lines, 'total')),
            'zones' => Storefront::zones(),
            'codEnabled' => Storefront::codService() !== null,
            'token' => $this->token($request),
            'offers' => \App\Support\AutoOffers::config(Storefront::site()),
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
            $basket->clear()->addProduct($product['item'], (float) $qty, [], $config);
            // "buy it with": only the merchant's picks for this product, without options, in stock
            foreach (array_slice(array_unique(array_map('intval', (array) $request->input('with', []))), 0, 8) as $wid) {
                if (!in_array($wid, $product['related_ids'], true)) { continue; }
                $extra = Storefront::product((string) $wid);
                if ($extra && $extra['in_stock'] && !$extra['has_options']) { $basket->addProduct($extra['item'], 1.0); }
            }
            $basket->save();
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
        $cod = Storefront::codService();
        $fail = fn (string $msg, string $field = 'checkout') => $this->fail($request, $backUrl, [$field => $msg], true);
        if (!$zone || !isset($zones[$zone])) {
            return $fail('هذا المتجر لا يوصّل إلى منطقتك حالياً. اختر منطقة أخرى.', 'region');
        }
        if (!$cod) {
            return $fail('هذا المتجر لا يستقبل الطلبات حالياً.');
        }
        $phone = \App\Support\Phone::local($data['phone']);
        $siteId = Storefront::site()->getSiteId();
        if (\App\Support\OrderRisk::isBlocked($siteId, $phone)) {
            return $fail('لا يمكن إتمام الطلب من هذا الرقم. تواصل مع المتجر مباشرة.', 'phone');
        }
        $limit = \App\Support\OrderRisk::maxPerHour((array) (Storefront::site()->getConfig()['mawkeb'] ?? []));
        if ($limit > 0 && \App\Support\OrderRisk::recentCount($siteId, $phone) >= $limit) {
            return $fail('وصلنا عدد كبير من الطلبات من هذا الرقم خلال آخر ساعة. تواصل مع المتجر إذا أردت طلباً إضافياً.');
        }
        try {
            $order = \App\Support\OrderPlacer::place(
                ['name' => $data['name'], 'phone' => $phone, 'city' => $data['city'], 'address' => $data['address'], 'notes' => $data['notes'] ?? null],
                $zone, ['success' => route('mawkeb.store.thanks', $params), 'self' => $backUrl]
            );
        } catch (\DomainException $e) {
            return $fail($e->getMessage());
        }
        \Illuminate\Support\Facades\DB::table('mawkeb_leads')->where('siteid', $siteId)
            ->where(fn ($q) => $q->where('session_key', hash('sha256', $request->session()->getId()))->orWhere('phone', $phone))
            ->whereNull('order_id')->update(['order_id' => (int) $order->getId(), 'updated_at' => now()]);
        $parts = preg_split('/\s+/u', trim($data['name']), 2);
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

    /** "Tell me when it is back": the merchant follows up by phone/WhatsApp (no automatic messages). */
    public function stockAlert(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $back = route('mawkeb.store.product', ['locale' => $locale, 'site' => $site, 'id' => $product['id'], 'slug' => $product['slug']]).'#notify';
        $validator = validator($request->all(), [
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) { if (!\App\Support\Phone::local($v)) { $fail('اكتب رقم الجوال المحلي من 10 أرقام، مثل 0599123456'); } }],
            'name' => ['nullable', 'string', 'max:80'],
            'size' => ['nullable', 'string', 'max:60'], 'color' => ['nullable', 'string', 'max:60'],
        ], ['phone.required' => 'اكتب رقم جوالك.']);
        if ($validator->fails()) {
            return $this->fail($request, $back, $validator->errors()->toArray());
        }
        $data = $validator->validated();
        $label = fn ($type) => collect($product['options'][$type] ?? [])->first(fn ($o) => mb_strtolower($o['label']) === mb_strtolower(trim((string) ($data[$type] ?? ''))))['label'] ?? '';
        DB::table('mawkeb_stock_alerts')->updateOrInsert([
            'siteid' => Storefront::site()->getSiteId(), 'prodid' => (int) $product['id'],
            'size' => mb_strtolower($label('size')), 'color' => mb_strtolower($label('color')), 'phone' => \App\Support\Phone::local($data['phone']),
        ], array_filter(['name' => !empty($data['name']) ? mb_substr(strip_tags($data['name']), 0, 80) : null], fn ($v) => $v !== null)
            + ['notified_at' => null, 'updated_at' => now(), 'created_at' => now()]);
        $msg = 'تم! سيتواصل معك المتجر عندما يتوفر المنتج.';
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : redirect($back)->with('notify_sent', $msg);
    }

    /** Product cards for ids kept in the shopper's browser (favourites, recently viewed). */
    public function cards(Request $request, string $locale, string $site)
    {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('ids', '')))), 0, 24);
        $cards = Storefront::cardsFor($ids);
        return response()->view('mawkeb.store.partials.cards', ['cards' => $cards, 'siteItem' => Storefront::site()])->header('Cache-Control', 'private, max-age=60');
    }

    public function favorites(Request $request, string $locale, string $site)
    {
        return $this->view('favorites');
    }

    /** Order tracking with order number + the phone used in the order (both must match). */
    public function track(Request $request, string $locale, string $site)
    {
        $result = null;
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'order' => ['required', 'integer', 'min:1'],
                'phone' => ['required', 'string', 'max:20'],
            ], ['order.required' => 'اكتب رقم الطلب.', 'phone.required' => 'اكتب رقم الجوال المستخدم في الطلب.']);
            $siteId = Storefront::site()->getSiteId();
            $phone = \App\Support\Phone::normalize($data['phone']);
            $order = $phone ? DB::table('mshop_order as o')->join('mshop_order_address as a', fn ($j) => $j->on('a.parentid', '=', 'o.id')->on('a.siteid', '=', 'o.siteid'))
                ->where('o.siteid', $siteId)->where('o.id', (int) $data['order'])->where('a.mobile', $phone)->where(\App\Support\OrderStatus::scope('o'))
                ->first(['o.id', 'o.ctime', 'o.price', 'o.costs', 'o.statusdelivery', 'o.statuspayment', 'a.firstname', 'a.city']) : null;
            if (!$order) {
                return back()->withInput()->withErrors(['order' => 'لم نجد طلباً بهذا الرقم ورقم الجوال. تأكد من الرقمين.']);
            }
            $items = DB::table('mshop_order_product')->where('siteid', $siteId)->where('parentid', $order->id)->where('prodcode', '!=', \App\Support\Coupons::REBATE_CODE)
                ->orderBy('pos')->get(['name', 'quantity']);
            $shipment = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments') ? \App\Logistics\ShipmentOutbox::forOrder((string) $siteId, $order->id) : null;
            $result = ['order' => $order, 'items' => $items,
                'tracking' => $shipment && !empty($shipment->carrier_tracking_id) && in_array($shipment->state, ['submitted', 'synchronized'], true) ? $shipment->carrier_tracking_id : null];
        }
        return $this->view('track', ['result' => $result]);
    }

    public function page(Request $request, string $locale, string $site, string $slug)
    {
        $page = DB::table('mawkeb_pages')->where('siteid', Storefront::site()->getSiteId())->where('slug', $slug)->where('status', true)->whereNull('url')->first();
        abort_unless($page, 404);
        return $this->view('page', ['page' => $page]);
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
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000'],
        ], ['photos.max' => 'حتى 3 صور.', 'photos.*.image' => 'الصور JPG أو PNG فقط.', 'photos.*.max' => 'حجم الصورة حتى 3 ميغابايت.', 'rating.required' => 'اختر عدد النجوم.', 'order.required' => 'اكتب رقم طلبك.', 'review_name.required' => 'اكتب اسمك.', 'phone.required' => 'اكتب رقم الهاتف المستخدم في الطلب.']);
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
        $review = $manager->save($manager->create()->setDomain('product')->setRefId((string) $product['id'])->setCustomerId($customer)
            ->setOrderProductId((string) $orderProduct->id)->setName(strip_tags($data['review_name']))
            ->setRating((int) $data['rating'])->setComment(trim(strip_tags((string) ($data['comment'] ?? ''))))->setStatus(0));
        foreach (array_slice((array) $request->file('photos', []), 0, 3) as $file) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? null;
            if (!$ext) { continue; }
            $path = rtrim($siteId, '.').'d/reviews/r-'.$review->getId().'-'.Str::lower(Str::random(10)).'.'.$ext;
            Storefront::context()->fs('fs-media')->write($path, file_get_contents($file->getRealPath()));
            DB::table('mawkeb_review_media')->insert(['siteid' => $siteId, 'review_id' => (int) $review->getId(), 'path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        }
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
        $phone = \App\Support\Phone::local($data['phone']);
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
