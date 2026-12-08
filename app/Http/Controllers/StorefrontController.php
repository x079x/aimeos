<?php
namespace App\Http\Controllers;

use App\Support\DeliveryRegion;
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
    private function chosenOptions(array $product, Request $request): array
    {
        $config = [];
        foreach (['size' => 'المقاس', 'color' => 'اللون'] as $type => $label) {
            $values = $product['options'][$type] ?? [];
            if (!$values) { continue; }
            $match = collect($values)->firstWhere('id', (string) $request->input($type, ''));
            if (!$match) {
                throw \Illuminate\Validation\ValidationException::withMessages([$type => 'اختر '.$label.'.']);
            }
            $config[$match['id']] = 1;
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
            return back()->withErrors(['cart' => 'نفدت كمية هذا المنتج.']);
        }
        try {
            $config = $this->chosenOptions($product, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect($productUrl.'#order')->withErrors(['cart' => 'اختر المقاس واللون أولاً.']);
        }
        try {
            \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket')
                ->addProduct($product['item'], (float) ($data['qty'] ?? 1), [], $config)->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
            return back()->withErrors(['cart' => 'تعذّر إضافة المنتج: الكمية المطلوبة غير متوفرة.']);
        }
        if (!empty($data['buy'])) {
            return redirect()->route('mawkeb.store.checkout', ['locale' => $locale, 'site' => $site]);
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
            return back()->withErrors(['cart' => 'الكمية المطلوبة غير متوفرة.']);
        }
        return back();
    }

    public function checkout(Request $request, string $locale, string $site)
    {
        $lines = Storefront::lines(Storefront::basket());
        return $this->view('checkout', [
            'lines' => $lines,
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
            return redirect($back)->withInput()->withErrors(['checkout' => 'نفدت كمية هذا المنتج.']);
        }
        try {
            $config = $this->chosenOptions($product, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect($back)->withInput()->withErrors($e->errors());
        }
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        try {
            $basket->clear()->addProduct($product['item'], (float) $qty, [], $config)->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
            return redirect($back)->withInput()->withErrors(['checkout' => 'الكمية المطلوبة غير متوفرة حالياً.']);
        }
        return $this->submit($request, $locale, $site, $back);
    }

    private function submit(Request $request, string $locale, string $site, string $backUrl)
    {
        $params = ['locale' => $locale, 'site' => $site];
        if ($request->filled('website')) { // honeypot: humans never see this field
            return redirect($backUrl);
        }
        $expected = $request->session()->pull('mawkeb_checkout_token');
        if ($expected === null || !hash_equals($expected, (string) $request->input('token'))) {
            if ($request->session()->has('mawkeb_last_order')) {
                return redirect()->route('mawkeb.store.thanks', $params);
            }
            return redirect($backUrl)->withInput()->withErrors(['checkout' => 'انتهت صلاحية الصفحة. راجع طلبك واضغط تأكيد مرة أخرى.']);
        }
        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9٠-٩][0-9٠-٩ \-]{7,18}$/u'],
            'region' => ['required', 'string', 'regex:/^(PS|IL):[A-Z]{3,9}$/'],
            'city' => ['required', 'string', 'min:2', 'max:60'],
            'address' => ['required', 'string', 'min:3', 'max:160'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'اكتب اسمك.', 'phone.required' => 'اكتب رقم هاتفك.', 'phone.regex' => 'رقم الهاتف غير صحيح.',
            'region.required' => 'اختر منطقتك.', 'city.required' => 'اكتب المدينة أو البلدة.', 'address.required' => 'اكتب العنوان بالتفصيل.',
        ]);
        if ($validator->fails()) {
            return redirect($backUrl)->withInput()->withErrors($validator);
        }
        $data = $validator->validated();
        [$country, $state] = explode(':', $data['region']);
        $zone = DeliveryRegion::code($country, $state);
        $zones = Storefront::zones();
        $cod = Storefront::codService();
        $fail = fn (string $msg) => redirect($backUrl)->withInput()->withErrors(['checkout' => $msg]);
        if (!$zone || !isset($zones[$zone])) {
            return $fail('هذا المتجر لا يوصّل إلى منطقتك حالياً.');
        }
        if (!$cod) {
            return $fail('هذا المتجر لا يستقبل الطلبات حالياً.');
        }
        $phone = strtr(preg_replace('/[\s\-]+/', '', $data['phone']), self::DIGITS);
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
        return redirect()->route('mawkeb.store.thanks', $params);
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
}
