<?php
namespace App\Http\Controllers;

use App\Support\DeliveryRegion;
use App\Support\Storefront;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Customer-facing MAWKEB storefront: product page, cart and one-page COD checkout.
 * Commerce operations (basket, order creation, stock, delivery eligibility, payment)
 * are delegated to Aimeos' frontend controllers; this class only handles HTTP + views.
 */
class StorefrontController extends Controller
{
    private function view(string $name, array $data = [])
    {
        return response()->view('mawkeb.store.'.$name, $data + ['siteItem' => Storefront::site()]);
    }

    public function product(Request $request, string $locale, string $site, string $id)
    {
        $product = ctype_digit($id) ? Storefront::product($id) : null;
        abort_unless($product, 404);
        $related = collect(Storefront::products(null, 'new', 1, 9)['items'])->reject(fn ($p) => $p['id'] === $product['id'])->take(8)->values()->all();
        return $this->view('product', compact('product', 'related'));
    }

    public function cartAdd(Request $request, string $locale, string $site)
    {
        $data = $request->validate(['product' => ['required', 'integer', 'min:1'], 'qty' => ['nullable', 'integer', 'min:1', 'max:50'], 'buy' => ['nullable', 'in:1']]);
        $product = Storefront::product((string) $data['product']);
        abort_unless($product, 404);
        if (!$product['in_stock']) {
            return back()->withErrors(['cart' => 'نفدت كمية هذا المنتج.']);
        }
        try {
            \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket')
                ->addProduct($product['item'], (float) ($data['qty'] ?? 1))->save();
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
        $basket = Storefront::basket();
        $lines = Storefront::lines($basket);
        $zones = Storefront::zones();
        $cod = Storefront::codService();
        // One-time token: a double tap or a refresh after submit cannot create a second order.
        $token = Str::random(40);
        $request->session()->put('mawkeb_checkout_token', $token);
        return $this->view('checkout', [
            'lines' => $lines,
            'subtotal' => array_sum(array_column($lines, 'total')),
            'zones' => $zones,
            'codEnabled' => $cod !== null,
            'token' => $token,
        ]);
    }

    public function placeOrder(Request $request, string $locale, string $site)
    {
        $params = ['locale' => $locale, 'site' => $site];
        if ($request->filled('website')) { // honeypot: humans never see this field
            return redirect()->route('mawkeb.store.checkout', $params);
        }
        $token = (string) $request->input('token');
        $expected = $request->session()->pull('mawkeb_checkout_token');
        if ($expected === null || !hash_equals($expected, $token)) {
            if ($request->session()->has('mawkeb_last_order')) {
                return redirect()->route('mawkeb.store.thanks', $params);
            }
            return redirect()->route('mawkeb.store.checkout', $params)->withErrors(['checkout' => 'انتهت صلاحية الصفحة. راجع طلبك واضغط تأكيد مرة أخرى.']);
        }

        $data = $request->validate([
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

        [$country, $state] = explode(':', $data['region']);
        $zone = DeliveryRegion::code($country, $state);
        $zones = Storefront::zones();
        $cod = Storefront::codService();
        $back = fn (string $msg) => redirect()->route('mawkeb.store.checkout', $params)->withInput()->withErrors(['checkout' => $msg]);
        if (!$zone || !isset($zones[$zone])) {
            return $back('هذا المتجر لا يوصّل إلى منطقتك حالياً.');
        }
        if (!$cod) {
            return $back('هذا المتجر لا يستقبل الطلبات حالياً.');
        }

        $phone = strtr(preg_replace('/[\s\-]+/', '', $data['phone']), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $parts = preg_split('/\s+/u', trim($data['name']), 2);
        $context = Storefront::context();
        $basketCntl = \Aimeos\Controller\Frontend::create($context, 'basket');
        if (!count($basketCntl->get()->getProducts())) {
            return redirect()->route('mawkeb.store.checkout', $params)->withErrors(['checkout' => 'سلتك فارغة.']);
        }

        try {
            $services = \Aimeos\Controller\Frontend::create($context, 'service');
            $basketCntl->deleteAddress('payment')->deleteAddress('delivery')
                ->addAddress('payment', [
                    'order.address.firstname' => $parts[0],
                    'order.address.lastname' => $parts[1] ?? '',
                    'order.address.mobile' => $phone,
                    'order.address.countryid' => $country,
                    'order.address.state' => $state,
                    'order.address.city' => $data['city'],
                    'order.address.address1' => $data['address'],
                    'order.address.languageid' => 'ar',
                ])
                ->deleteService('delivery')->deleteService('payment')
                ->addService((clone $services)->uses(['price'])->get($zones[$zone]['id']))
                ->addService($cod);
            $basketCntl->get()->setChannel('web')->setComment(trim(strip_tags((string) ($data['notes'] ?? ''))));
            $order = $basketCntl->store();
            $services->process($order, $cod->getId(), [
                'payment.url-success' => route('mawkeb.store.thanks', $params),
                'payment.url-self' => route('mawkeb.store.checkout', $params),
                'payment.url-update' => route('mawkeb.store.thanks', $params),
            ], []);
            $basketCntl->clear()->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\Controller\Frontend\Exception $e) {
            report($e);
            return $back('تعذّر إتمام الطلب: '.($e->getCode() === 400 ? 'منطقة التوصيل غير متاحة لهذا العنوان.' : 'تحقق من توفر الكميات وحاول مرة أخرى.'));
        } catch (\Aimeos\MShop\Exception $e) {
            report($e);
            return $back('تعذّر إتمام الطلب. تحقق من توفر الكميات وحاول مرة أخرى.');
        }

        $request->session()->put('mawkeb_last_order', [
            'id' => (string) $order->getId(),
            'total' => (float) $order->getPrice()->getValue() + (float) $order->getPrice()->getCosts(),
            'name' => $parts[0],
            'site' => $site,
        ]);
        return redirect()->route('mawkeb.store.thanks', $params);
    }

    public function thanks(Request $request, string $locale, string $site)
    {
        $last = $request->session()->get('mawkeb_last_order');
        if (!$last || ($last['site'] ?? null) !== $site) {
            return redirect()->route('aimeos_home', ['locale' => $locale, 'site' => $site]);
        }
        return $this->view('thanks', ['last' => $last]);
    }
}
