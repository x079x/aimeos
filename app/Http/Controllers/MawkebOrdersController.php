<?php
namespace App\Http\Controllers;

use App\Support\Coupons;
use App\Support\Notifier;
use App\Support\OrderPlacer;
use App\Support\OrderStatus;
use App\Support\Phone;
use App\Support\Storefront;
use App\Support\VariantStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customers, manual orders, order edits, inventory, live order alerts and Telegram linking.
 * Every query is scoped by the merchant's siteid (from the session user, never the request).
 */
class MawkebOrdersController extends MawkebMerchantController
{
    private const CANCELED = [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED];
    private const RETURNED = [OrderStatus::DELIVERY_REFUSED, OrderStatus::DELIVERY_RETURNED];

    public const TAGS = ['vip' => 'زبون مميز', 'wholesale' => 'تاجر جملة', 'careful' => 'يحتاج تأكيد'];
    public const CHANNELS = ['whatsapp' => 'واتساب', 'phone' => 'اتصال هاتفي', 'instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'shop' => 'من المحل'];

    /* ---------------------------------------------------------------- customers */

    private function customerQuery(string $siteId)
    {
        $canceled = implode(',', self::CANCELED);
        $returned = implode(',', self::RETURNED);
        return DB::table('mshop_order_address as a')
            ->join('mshop_order as o', fn ($j) => $j->on('o.id', '=', 'a.parentid')->on('o.siteid', '=', 'a.siteid'))
            ->where('a.siteid', $siteId)->where('a.type', 'payment')->where(OrderStatus::scope('o'))
            ->where('a.mobile', '!=', '')
            ->selectRaw("a.mobile as phone, max(trim(a.firstname || ' ' || a.lastname)) as name, max(a.city) as city, count(distinct o.id) as orders,
                sum(case when o.statuspayment in ($canceled) or o.statusdelivery in ($returned) then 0 else CAST(o.price AS DECIMAL(12,2)) end) as spent,
                sum(case when o.statusdelivery = ".OrderStatus::DELIVERY_DELIVERED." and o.statuspayment not in ($canceled) then 1 else 0 end) as delivered,
                sum(case when o.statusdelivery in ($returned) then 1 else 0 end) as returned,
                sum(case when o.statuspayment in ($canceled) then 1 else 0 end) as canceled,
                max(o.ctime) as last_at")
            ->groupBy('a.mobile');
    }

    public function customers(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $q = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['orders', 'spent', 'last'], true) ? $request->query('sort') : 'last';
        $tag = array_key_exists((string) $request->query('tag'), self::TAGS) ? (string) $request->query('tag') : null;
        $query = $this->customerQuery($siteId);
        if ($q !== '') {
            $digits = preg_replace('/\D+/', '', strtr($q, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
            $query->where(fn ($w) => $w->where('a.firstname', 'ilike', '%'.$q.'%')->orWhere('a.lastname', 'ilike', '%'.$q.'%')
                ->when(strlen($digits) >= 3, fn ($x) => $x->orWhere('a.mobile', 'like', '%'.$digits.'%')));
        }
        if ($tag) {
            $query->whereIn('a.mobile', DB::table('mawkeb_customers')->where('siteid', $siteId)->where('tag', $tag)->select('phone'));
        }
        $query->orderByDesc(['orders' => 'orders', 'spent' => 'spent', 'last' => 'last_at'][$sort]);
        if ($request->query('format') === 'csv') {
            return $this->customersCsv($query, $siteId);
        }
        $customers = $query->paginate(50)->withQueryString();
        $meta = DB::table('mawkeb_customers')->where('siteid', $siteId)->whereIn('phone', collect($customers->items())->pluck('phone'))->get()->keyBy('phone');
        $blocked = DB::table('mawkeb_blocked_phones')->where('siteid', $siteId)->whereIn('phone', collect($customers->items())->pluck('phone'))->pluck('phone')->flip();
        $total = DB::query()->fromSub($this->customerQuery($siteId), 'c')->count();
        return view('mawkeb.customers', compact('site', 'customers', 'meta', 'blocked', 'q', 'sort', 'tag', 'total') + ['tags' => self::TAGS, 'active' => 'customers']);
    }

    private function customersCsv($query, string $siteId)
    {
        return response()->streamDownload(function () use ($query, $siteId) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(239).chr(187).chr(191));
            fputcsv($out, ['الاسم', 'الهاتف', 'المدينة', 'عدد الطلبات', 'تم التسليم', 'مرتجع', 'ملغي', 'مجموع المشتريات', 'آخر طلب', 'التصنيف', 'ملاحظة'], ',', '"', '');
            $meta = DB::table('mawkeb_customers')->where('siteid', $siteId)->get()->keyBy('phone');
            $safe = fn ($v) => preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', (string) $v) ? "'".$v : (string) $v;
            foreach ($query->limit(20000)->get() as $c) {
                $m = $meta[$c->phone] ?? null;
                fputcsv($out, array_map($safe, [$c->name, $c->phone, $c->city, $c->orders, $c->delivered, $c->returned, $c->canceled, number_format((float) $c->spent, 2, '.', ''),
                    substr((string) $c->last_at, 0, 16), $m && $m->tag ? (self::TAGS[$m->tag] ?? '') : '', $m->note ?? '']), ',', '"', '');
            }
            fclose($out);
        }, 'customers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function phoneParam(string $phone): string
    {
        $n = Phone::normalize($phone);
        abort_unless($n, 404);
        return $n;
    }

    public function customer(Request $request, string $phone)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $phone = $this->phoneParam($phone);
        $summary = $this->customerQuery($siteId)->where('a.mobile', $phone)->first();
        abort_unless($summary, 404);
        $orders = DB::table('mshop_order as o')->join('mshop_order_address as a', fn ($j) => $j->on('a.parentid', '=', 'o.id')->on('a.siteid', '=', 'o.siteid'))
            ->where('o.siteid', $siteId)->where('a.type', 'payment')->where('a.mobile', $phone)->where(OrderStatus::scope('o'))
            ->orderByDesc('o.id')->limit(100)->get(['o.id', 'o.ctime', 'o.price', 'o.costs', 'o.statuspayment', 'o.statusdelivery', 'a.city', 'a.address1']);
        $meta = DB::table('mawkeb_customers')->where('siteid', $siteId)->where('phone', $phone)->first();
        $blocked = DB::table('mawkeb_blocked_phones')->where('siteid', $siteId)->where('phone', $phone)->exists();
        return view('mawkeb.customer', compact('site', 'summary', 'orders', 'meta', 'blocked', 'phone') + ['tags' => self::TAGS, 'active' => 'customers', 'wa' => Phone::international($phone)]);
    }

    public function customerUpdate(Request $request, string $phone)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $phone = $this->phoneParam($phone);
        abort_unless($this->customerQuery($siteId)->where('a.mobile', $phone)->exists(), 404);
        $data = $request->validate([
            'tag' => ['nullable', 'in:'.implode(',', array_keys(self::TAGS))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::table('mawkeb_customers')->updateOrInsert(['siteid' => $siteId, 'phone' => $phone],
            ['tag' => $data['tag'] ?? null, 'note' => trim(strip_tags((string) ($data['note'] ?? ''))) ?: null, 'updated_at' => now(), 'created_at' => now()]);
        return back()->with('success', 'تم حفظ بيانات الزبون.');
    }

    /* ---------------------------------------------------------------- product picker */

    /** Published products of the store with price, stock and options, for order forms. */
    private function catalog(object $site): array
    {
        $rows = [];
        $cntl = \Aimeos\Controller\Frontend::create(Storefront::context(), 'product')
            ->uses(['price', 'attribute', 'text'])->compare('!=', 'product.code', Coupons::REBATE_CODE)->sort('name')->slice(0, 500);
        foreach ($cntl->search() as $item) {
            $p = Storefront::product((string) $item->getId());
            if (!$p) { continue; }
            $rows[(string) $p['id']] = [
                'id' => (string) $p['id'], 'name' => $p['name'], 'price' => (float) ($p['price'] ?? 0), 'in_stock' => (bool) $p['in_stock'],
                'sizes' => array_values($p['options']['size'] ?? []), 'colors' => array_values($p['options']['color'] ?? []),
                'variants' => $p['variants'] ?? [],
            ];
        }
        return $rows;
    }

    /** Fills the session basket with the requested lines; returns field errors. */
    private function fillBasket(array $lines, array $catalog): array
    {
        $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
        $basket->clear();
        $errors = [];
        foreach ($lines as $i => $line) {
            $product = isset($catalog[(string) ($line['product'] ?? '')]) ? Storefront::product((string) $line['product']) : null;
            if (!$product) { $errors["lines.$i.product"] = 'اختر منتجاً منشوراً.'; continue; }
            $qty = (int) $line['qty'];
            try {
                $config = OrderPlacer::options($product, $line);
            } catch (\Illuminate\Validation\ValidationException $e) {
                foreach ($e->errors() as $f => $m) { $errors["lines.$i.$f"] = $m[0]; }
                continue;
            }
            $inBasket = 0;
            foreach ($basket->get()->getProducts() as $bp) {
                if ((string) $bp->getProductId() === (string) $product['id']) {
                    $same = $bp->getAttributeItems('config')->map(fn ($a) => (string) $a->getAttributeId())->sort()->values()->all() == collect(array_keys($config))->map(fn ($k) => (string) $k)->sort()->values()->all();
                    if ($same) { $inBasket += (int) $bp->getQuantity(); }
                }
            }
            foreach (OrderPlacer::shortage($product, $config, $qty, $inBasket) as $f => $m) { $errors["lines.$i.$f"] = $m; }
            if (isset($errors["lines.$i.size"]) || isset($errors["lines.$i.color"])) { continue; }
            try {
                $basket->addProduct($product['item'], (float) $qty, [], $config);
            } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\MShop\Exception $e) {
                $errors["lines.$i.qty"] = 'الكمية غير متوفرة في المخزون.';
            }
        }
        if (!$errors) { $basket->save(); } else { $basket->clear()->save(); }
        return $errors;
    }

    private function lineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.product' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:500'],
            'lines.*.size' => ['nullable', 'integer'],
            'lines.*.color' => ['nullable', 'integer'],
        ];
    }

    private function customerRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) { if (!Phone::local($v)) { $fail('اكتب رقم الجوال المحلي من 10 أرقام، مثل 0599123456'); } }],
            'zone' => ['required', 'string', 'max:40', 'regex:/^mawkeb-[a-z0-9-]+$/'],
            'city' => ['required', 'string', 'min:2', 'max:60'],
            'address' => ['required', 'string', 'min:3', 'max:160'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    private const MESSAGES = [
        'lines.required' => 'أضف منتجاً واحداً على الأقل.', 'name.required' => 'اكتب اسم الزبون.', 'phone.required' => 'اكتب رقم الجوال.',
        'zone.required' => 'اختر منطقة التوصيل.', 'city.required' => 'اكتب المدينة.', 'address.required' => 'اكتب العنوان.',
        'lines.*.qty.min' => 'الكمية 1 على الأقل.', 'channel.in' => 'اختر مصدر الطلب.',
    ];

    /* ---------------------------------------------------------------- manual order */

    public function createOrder(Request $request)
    {
        $site = $this->site($request);
        Storefront::forStore($site->code);
        $prefill = [];
        if ($request->filled('phone') && ($n = Phone::normalize((string) $request->query('phone')))) {
            $last = $this->customerQuery((string) $site->siteid)->where('a.mobile', $n)->first();
            $prefill = ['phone' => $n, 'name' => $last->name ?? '', 'city' => $last->city ?? ''];
        }
        return view('mawkeb.order-form', [
            'site' => $site, 'catalog' => $this->catalog($site), 'zones' => Storefront::zones(), 'channels' => self::CHANNELS,
            'order' => null, 'lines' => [], 'customer' => $prefill, 'active' => 'orders',
        ]);
    }

    public function storeOrder(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $data = $request->validate($this->customerRules() + $this->lineRules() + ['channel' => ['required', 'in:'.implode(',', array_keys(self::CHANNELS))]], self::MESSAGES);
        Storefront::forStore($site->code);
        $phone = Phone::local($data['phone']);
        if (\App\Support\OrderRisk::isBlocked($siteId, $phone)) {
            return back()->withInput()->withErrors(['phone' => 'هذا الرقم محظور في متجرك. ألغِ الحظر من صفحة الحماية إذا أردت قبول الطلب.']);
        }
        $catalog = $this->catalog($site);
        if ($errors = $this->fillBasket($data['lines'], $catalog)) {
            return back()->withInput()->withErrors($errors);
        }
        try {
            $order = OrderPlacer::place(
                ['name' => $data['name'], 'phone' => $phone, 'city' => $data['city'], 'address' => $data['address'], 'notes' => $data['notes'] ?? null],
                $data['zone'], ['success' => route('mawkeb.orders'), 'self' => route('mawkeb.orders.create')], $data['channel']
            );
        } catch (\DomainException $e) {
            \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket')->clear()->save();
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }
        $this->note($site, (int) $order->getId(), $request, 'manual', 'طلب يدوي ('.self::CHANNELS[$data['channel']].') أدخله '.$request->user()->name.'.');
        DB::table('mawkeb_order_flags')->where('siteid', $siteId)->where('order_id', $order->getId())
            ->update(['confirmed_at' => now(), 'confirmed_by' => $request->user()->id, 'updated_at' => now()]);
        return redirect()->route('mawkeb.orders.show', $order->getId())->with('success', 'تم تسجيل الطلب #'.$order->getId().' وخصم الكميات من المخزون.');
    }

    /* ---------------------------------------------------------------- order edit */

    private function editable(object $site, string $id): array
    {
        $manager = \Aimeos\MShop::create(Storefront::forStore($site->code), 'order');
        $order = $manager->get($id, ['order/product', 'order/service', 'order/address', 'order/coupon']);
        abort_unless($order->getSiteId() === (string) $site->siteid, 404);
        $reason = null;
        if (OrderStatus::isCanceled($order->getStatusPayment())) {
            $reason = 'الطلب ملغي.';
        } elseif ($order->getStatusDelivery() >= OrderStatus::DELIVERY_DISPATCHED) {
            $reason = 'الطلب خرج للتوصيل، لا يمكن تعديله.';
        } else {
            $shipment = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments') ? \App\Logistics\ShipmentOutbox::forOrder((string) $site->siteid, $id) : null;
            if ($shipment && in_array($shipment->state, [\App\Logistics\ShipmentState::SUBMITTED, \App\Logistics\ShipmentState::SYNCHRONIZED], true)) {
                $reason = 'الشحنة مسجلة لدى شركة التوصيل.';
            }
        }
        return [$manager, $order, $reason];
    }

    public function editOrder(Request $request, string $id)
    {
        $site = $this->site($request);
        abort_unless(ctype_digit($id) && DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        [, $order, $reason] = $this->editable($site, $id);
        if ($reason) {
            return redirect()->route('mawkeb.orders.show', $id)->withErrors(['edit' => 'لا يمكن تعديل هذا الطلب: '.$reason]);
        }
        $lines = [];
        foreach ($order->getProducts() as $pos => $p) {
            if ($p->getProductCode() === Coupons::REBATE_CODE) { continue; }
            $lines[] = ['pos' => (string) $p->getId(), 'name' => $p->getName(), 'qty' => (int) $p->getQuantity(), 'price' => (float) $p->getPrice()->getValue(),
                'options' => $p->getAttributeItems('config')->map(fn ($a) => $a->getName())->values()->all()];
        }
        $addr = map($order->getAddress('payment'))->first();
        $zone = map($order->getService('delivery'))->first();
        $customer = ['name' => trim(($addr?->getFirstName() ?? '').' '.($addr?->getLastName() ?? '')), 'phone' => $addr?->getMobile(),
            'city' => $addr?->getCity(), 'address' => $addr?->getAddress1(), 'zone' => $zone?->getCode(), 'notes' => $order->getComment()];
        return view('mawkeb.order-form', [
            'site' => $site, 'catalog' => $this->catalog($site), 'zones' => Storefront::zones(), 'channels' => self::CHANNELS,
            'order' => $order, 'lines' => $lines, 'customer' => $customer, 'hasCoupon' => $order->getCoupons()->count() > 0, 'active' => 'orders',
        ]);
    }

    public function updateOrder(Request $request, string $id)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        abort_unless(ctype_digit($id) && DB::table('mshop_order')->where('siteid', $siteId)->where('id', $id)->exists(), 404);
        $data = $request->validate($this->customerRules() + [
            'keep' => ['nullable', 'array'], 'keep.*' => ['integer', 'min:0', 'max:500'],
            'lines' => ['nullable', 'array', 'max:30'], 'lines.*.product' => ['required', 'integer'], 'lines.*.qty' => ['required', 'integer', 'min:1', 'max:500'],
            'lines.*.size' => ['nullable', 'integer'], 'lines.*.color' => ['nullable', 'integer'],
            'restock' => ['nullable', 'in:1'],
        ], self::MESSAGES);
        [$manager, $order, $reason] = $this->editable($site, $id);
        if ($reason) {
            return back()->withErrors(['edit' => 'لا يمكن تعديل هذا الطلب: '.$reason]);
        }
        $zones = Storefront::zones();
        if (!isset($zones[$data['zone']])) {
            return back()->withInput()->withErrors(['zone' => 'اختر منطقة توصيل فعّالة.']);
        }
        // keep[<order product id>] = new quantity (0 removes the line)
        $keep = array_map('intval', (array) ($data['keep'] ?? []));
        $remaining = 0;
        foreach ($order->getProducts() as $p) {
            if ($p->getProductCode() !== Coupons::REBATE_CODE) { $remaining += $keep[(string) $p->getId()] ?? (int) $p->getQuantity(); }
        }
        if ($remaining + count($data['lines'] ?? []) === 0) {
            return back()->withInput()->withErrors(['lines' => 'الطلب يجب أن يحتوي منتجاً واحداً على الأقل. لإلغائه استخدم زر «إلغاء الطلب».']);
        }
        $restock = $request->boolean('restock'); // the form sends it checked by default

        // 1. give the current quantities back, then check the new ones against real stock
        $manager->unblock($order);
        VariantStock::release($siteId, (int) $id);
        $before = $this->describe($order);
        $beforeQty = $this->quantities($order);
        try {
            $added = [];
            if (!empty($data['lines'])) {
                if ($errors = $this->fillBasket(array_values($data['lines']), $this->catalog($site))) {
                    throw new \App\Exceptions\MawkebFieldErrors($errors);
                }
                $basket = \Aimeos\Controller\Frontend::create(Storefront::context(), 'basket');
                $added = $basket->get()->getProducts()->all();
                $basket->clear()->save();
            }
            $removed = [];
            $next = (int) $order->getProducts()->max(fn ($p) => (int) $p->getPosition()) + 1;
            foreach ($order->getProducts()->reverse() as $pos => $p) {
                $key = (string) $p->getId();
                if ($p->getProductCode() === Coupons::REBATE_CODE || !array_key_exists($key, $keep)) { continue; }
                if ($keep[$key] > 0) { $p->setQuantity($keep[$key]); continue; }
                if ($p->getId()) { $removed[] = $p->getId(); }
                $order->deleteProduct($pos);
            }
            $sig = fn ($p) => $p->getProductId().'|'.$p->getAttributeItems('config')->map(fn ($a) => (string) $a->getAttributeId())->sort()->join(',');
            foreach ($added as $p) {
                $same = $order->getProducts()->find(fn ($o) => $o->getProductCode() !== Coupons::REBATE_CODE && $sig($o) === $sig($p));
                // new lines go after every old position: a removed row keeps its position until it is deleted
                if ($same) { $same->setQuantity($same->getQuantity() + $p->getQuantity()); continue; }
                $order->addProduct((clone $p)->setId(null)->setPosition($next++));
            }
            $this->checkStock($siteId, $order);

            $current = map($order->getService('delivery'))->first();
            if (!$current || $current->getCode() !== $data['zone']) {
                // built directly: the region decorator would reject a basket without the new address
                $svc = \Aimeos\Controller\Frontend::create(Storefront::context(), 'service')->uses(['price', 'media'])->get($zones[$data['zone']]['id']);
                $fee = \Aimeos\MShop::create(Storefront::context(), 'price')->create()->setCurrencyId('ILS')->setCosts(number_format($zones[$data['zone']]['fee'], 2, '.', ''));
                if ($current) {
                    // update the existing row in place (a delete + insert collides on the unique position key)
                    $current->setCode($svc->getCode())->setName($svc->getName())->setServiceId((string) $svc->getId())->setPrice($fee);
                } else {
                    $order->addService(\Aimeos\MShop::create(Storefront::context(), 'order/service')->create()->copyFrom($svc)->setPrice($fee), 'delivery');
                }
                [, $country, $state] = \App\Support\DeliveryZones::AREAS[$zones[$data['zone']]['area']];
            }
            $parts = preg_split('/\s+/u', trim($data['name']), 2);
            foreach ($order->getAddress('payment') as $addr) {
                $addr->setFirstName($parts[0])->setLastName($parts[1] ?? '')->setMobile(Phone::local($data['phone']))
                    ->setCity($data['city'])->setAddress1($data['address']);
                if (isset($country)) { $addr->setCountryId($country)->setState($state); }
            }
            $order->setComment(trim(strip_tags((string) ($data['notes'] ?? ''))));
            $order->getPrice()->setModified(); // quantity/fee changes on existing rows do not flag the total
            $order->setModified();
            $order = $manager->save($order);
            // Aimeos keeps rows of products taken out of a saved order: delete them explicitly
            if ($removed) { \Aimeos\MShop::create(Storefront::context(), 'order/product')->delete($removed); }
        } catch (\Throwable $e) {
            // put the original reservation back exactly as it was
            $fresh = $manager->get($id, ['order/product']);
            $manager->block($fresh);
            VariantStock::take($siteId, (int) $id);
            if ($e instanceof \App\Exceptions\MawkebFieldErrors) { return back()->withInput()->withErrors($e->errors); }
            if ($e instanceof \DomainException) { return back()->withInput()->withErrors(['lines' => $e->getMessage()]); }
            if ($e instanceof \Aimeos\Controller\Frontend\Basket\Exception || $e instanceof \Aimeos\MShop\Exception) {
                report($e);
                return back()->withInput()->withErrors(['lines' => 'تعذّر حفظ التعديل. تحقق من توفر الكميات ومنطقة التوصيل وحاول مرة أخرى.']);
            }
            throw $e;
        }
        if ($restock) {
            $manager->block($manager->get($id, ['order/product']));
        } else {
            // damaged/lost pieces: reserve the new quantities without returning the removed ones
            $manager->block($manager->get($id, ['order/product']));
            $this->consumeRemoved($siteId, $beforeQty, $this->quantities($order));
        }
        DB::table('mawkeb_order_flags')->updateOrInsert(['siteid' => $siteId, 'order_id' => (int) $id], ['variant_stock_taken' => false, 'updated_at' => now()]);
        VariantStock::take($siteId, (int) $id);
        $after = $this->describe($order);
        $this->note($site, (int) $id, $request, 'edit', 'تعديل الطلب: '.($before === $after ? 'بيانات الزبون أو التوصيل' : $before.' ← '.$after)
            .($restock ? '' : ' (الكميات المحذوفة لم تُرجع للمخزون)').'. المجموع الآن '.number_format((float) $order->getPrice()->getValue() + (float) $order->getPrice()->getCosts(), 2).' ₪');
        return redirect()->route('mawkeb.orders.show', $id)->with('success', 'تم تعديل الطلب وتحديث المخزون والمبلغ.');
    }

    private function describe($order): string
    {
        return $order->getProducts()->filter(fn ($p) => $p->getProductCode() !== Coupons::REBATE_CODE)
            ->map(fn ($p) => $p->getName().($p->getAttributeItems('config')->count() ? ' ('.$p->getAttributeItems('config')->map(fn ($a) => $a->getName())->join('/').')' : '').' × '.(int) $p->getQuantity())
            ->join('، ');
    }

    /** Throws a DomainException when the order needs more pieces than the store has. */
    private function checkStock(string $siteId, $order): void
    {
        $need = [];
        $variant = [];
        foreach ($order->getProducts() as $p) {
            if ($p->getProductCode() === Coupons::REBATE_CODE) { continue; }
            $need[$p->getProductId()] = ($need[$p->getProductId()] ?? 0) + (int) $p->getQuantity();
            $cfg = $p->getAttributeItems('config');
            $size = (string) ($cfg->find(fn ($a) => $a->getCode() === 'size')?->getName() ?? '');
            $color = (string) ($cfg->find(fn ($a) => $a->getCode() === 'color')?->getName() ?? '');
            $k = $p->getProductId().'|'.VariantStock::key($size, $color);
            $variant[$k] = ['prodid' => $p->getProductId(), 'size' => $size, 'color' => $color, 'name' => $p->getName(), 'qty' => ($variant[$k]['qty'] ?? 0) + (int) $p->getQuantity()];
        }
        foreach ($need as $prodId => $qty) {
            $level = DB::table('mshop_stock')->where('siteid', $siteId)->where('prodid', (string) $prodId)->where('type', 'default')->value('stocklevel');
            if ($level !== null && (int) $level < $qty) {
                $name = DB::table('mshop_product')->where('id', $prodId)->value('label');
                throw new \DomainException('المتوفر من «'.$name.'» '.(int) $level.' فقط.');
            }
        }
        foreach ($variant as $v) {
            $left = VariantStock::available($siteId, $v['prodid'], $v['size'], $v['color']);
            if ($left !== null && $left < $v['qty']) {
                throw new \DomainException('المتوفر من «'.$v['name'].' '.trim($v['size'].' '.$v['color']).'» '.$left.' فقط.');
            }
        }
    }

    /** Pieces per product/size/colour in an order. */
    private function quantities($order): array
    {
        $q = [];
        foreach ($order->getProducts() as $p) {
            if ($p->getProductCode() === Coupons::REBATE_CODE) { continue; }
            $cfg = $p->getAttributeItems('config');
            $size = (string) ($cfg->find(fn ($a) => $a->getCode() === 'size')?->getName() ?? '');
            $color = (string) ($cfg->find(fn ($a) => $a->getCode() === 'color')?->getName() ?? '');
            $k = $p->getProductId().'|'.VariantStock::key($size, $color);
            $q[$k] = ['prodid' => (string) $p->getProductId(), 'size' => mb_strtolower(trim($size)), 'color' => mb_strtolower(trim($color)), 'qty' => ($q[$k]['qty'] ?? 0) + (int) $p->getQuantity()];
        }
        return $q;
    }

    /**
     * The merchant chose not to restock removed pieces (damaged, lost): unblock() gave them back,
     * so take the difference out of the product stock (and its size/colour row) again.
     */
    private function consumeRemoved(string $siteId, array $before, array $after): void
    {
        foreach ($before as $k => $line) {
            $diff = $line['qty'] - ($after[$k]['qty'] ?? 0);
            if ($diff <= 0) { continue; }
            DB::table('mshop_stock')->where('siteid', $siteId)->where('prodid', $line['prodid'])->where('type', 'default')->whereNotNull('stocklevel')
                ->update(['stocklevel' => DB::raw('greatest(stocklevel - '.(int) $diff.', 0)')]);
            DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $line['prodid'])->where('size', $line['size'])->where('color', $line['color'])
                ->update(['qty' => DB::raw('greatest(qty - '.(int) $diff.', 0)'), 'updated_at' => now()]);
        }
    }

    /* ---------------------------------------------------------------- inventory */

    public function inventory(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $threshold = (int) ($this->siteConfig($site)['low_stock'] ?? 3);
        $filter = in_array($request->query('show'), ['low', 'out', 'all'], true) ? $request->query('show') : 'low';
        $query = DB::table('mshop_product as p')->join('mshop_stock as s', fn ($j) => $j->on('s.prodid', '=', DB::raw('CAST(p.id AS VARCHAR)'))->on('s.siteid', '=', 'p.siteid'))
            ->where('p.siteid', $siteId)->where('p.code', '!=', Coupons::REBATE_CODE)->where('s.type', 'default')->whereNotNull('s.stocklevel');
        $counts = ['out' => (clone $query)->where('s.stocklevel', '<=', 0)->count(), 'low' => (clone $query)->where('s.stocklevel', '<=', $threshold)->count(), 'all' => (clone $query)->count()];
        if ($filter === 'out') { $query->where('s.stocklevel', '<=', 0); }
        if ($filter === 'low') { $query->where('s.stocklevel', '<=', $threshold); }
        $products = $query->orderBy('s.stocklevel')->orderBy('p.label')->paginate(50, ['p.id', 'p.label', 'p.code', 'p.status', 's.stocklevel'])->withQueryString();
        $variants = DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->whereIn('prodid', collect($products->items())->pluck('id'))
            ->orderBy('size')->orderBy('color')->get()->groupBy('prodid');
        return view('mawkeb.inventory', compact('site', 'products', 'variants', 'threshold', 'filter', 'counts') + ['active' => 'inventory']);
    }

    private function siteConfig(object $site): array
    {
        $raw = DB::table('mshop_locale_site')->where('siteid', $site->siteid)->value('config');
        return (array) ((json_decode((string) $raw, true) ?: [])['mawkeb'] ?? []);
    }

    public function inventoryUpdate(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $data = $request->validate([
            'threshold' => ['nullable', 'integer', 'between:0,1000'],
            'stock' => ['nullable', 'array', 'max:100'], 'stock.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variant' => ['nullable', 'array', 'max:500'], 'variant.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);
        $context = Storefront::forStore($site->code);
        if (array_key_exists('threshold', $data) && $data['threshold'] !== null) {
            $manager = \Aimeos\MShop::create($context, 'locale/site');
            $item = $manager->get((string) $site->id);
            $config = $item->getConfig();
            $config['mawkeb']['low_stock'] = (int) $data['threshold'];
            $manager->save($item->setConfig($config));
            $context->cache()->deleteByTags(['locale', 'site']);
        }
        $changed = 0;
        foreach ((array) ($data['variant'] ?? []) as $vid => $qty) {
            if ($qty === null) { continue; }
            $row = DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('id', (int) $vid)->first();
            if (!$row) { continue; }
            DB::table('mawkeb_variant_stock')->where('id', $row->id)->update(['qty' => (int) $qty, 'updated_at' => now()]);
            $data['stock'][$row->prodid] = (int) DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', $row->prodid)->sum('qty');
            $changed++;
        }
        $stock = \Aimeos\MShop::create($context, 'stock');
        foreach ((array) ($data['stock'] ?? []) as $prodId => $qty) {
            if ($qty === null) { continue; }
            $item = $stock->search($stock->filter()->add(['stock.siteid' => $siteId, 'stock.productid' => (string) $prodId, 'stock.type' => 'default']))->first();
            if (!$item) { continue; }
            if (DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $prodId)->exists()) {
                $qty = (int) DB::table('mawkeb_variant_stock')->where('siteid', $siteId)->where('prodid', (int) $prodId)->sum('qty');
            }
            $stock->save($item->setStockLevel((int) $qty));
            $changed++;
        }
        $context->cache()->deleteByTags(['product']);
        return back()->with('success', $changed ? 'تم تحديث المخزون.' : 'تم حفظ الإعداد.');
    }

    /* ---------------------------------------------------------------- live alerts + telegram */

    public function poll(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $after = max(0, (int) $request->query('after', 0));
        $query = DB::table('mshop_order')->where('siteid', $siteId)->where(OrderStatus::scope('mshop_order'));
        $latest = (int) (clone $query)->max('id');
        $new = $after > 0 ? (clone $query)->where('id', '>', $after)->orderBy('id')->limit(5)->get(['id', 'price', 'costs']) : collect();
        $pending = (clone $query)->where('statusdelivery', '<=', OrderStatus::DELIVERY_PENDING)->whereNotIn('statuspayment', self::CANCELED)->count();
        return response()->json([
            'latest' => $latest,
            'pending' => $pending,
            'new' => $new->map(fn ($o) => ['id' => (int) $o->id, 'total' => number_format((float) $o->price + (float) $o->costs, 2), 'url' => route('mawkeb.orders.show', $o->id)])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function notifications(Request $request)
    {
        $site = $this->site($request);
        $links = DB::table('mawkeb_telegram_links as t')->leftJoin('users as u', 'u.id', '=', 't.user_id')->where('t.siteid', $site->siteid)->whereNotNull('t.chat_id')
            ->orderBy('t.linked_at')->get(['t.id', 't.chat_name', 't.linked_at', 'u.name as user_name', 't.user_id']);
        return view('mawkeb.notifications', [
            'site' => $site, 'links' => $links, 'enabled' => Notifier::enabled(),
            'linkUrl' => Notifier::linkFor((string) $site->siteid, (int) $request->user()->id),
            'active' => 'settings', 'settingsTab' => 'notifications',
        ]);
    }

    public function unlinkTelegram(Request $request, string $id)
    {
        $site = $this->site($request);
        $user = $request->user();
        DB::table('mawkeb_telegram_links')->where('siteid', $site->siteid)->where('id', (int) $id)
            ->when(!\App\Support\TeamRoles::can($user, 'team'), fn ($q) => $q->where('user_id', $user->id))->delete();
        return back()->with('success', 'أُلغي ربط تلغرام.');
    }
}
