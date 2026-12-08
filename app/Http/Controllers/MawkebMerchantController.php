<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\OrderStatus;

class MawkebMerchantController extends Controller
{
    private function site(Request $request): object
    {
        $user = $request->user();
        abort_unless($user && $user->hasVerifiedEmail(), 403);
        $site = DB::table('mshop_locale_site')->where('siteid', (string) $user->siteid)->where('status', 1)->first();
        abort_unless($site, 403);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        abort_unless($user->superuser || app('\\Aimeos\\Shop\\Base\\Support')->checkUserGroup($user, ['admin','editor']), 403);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        return $site;
    }

    private function description($context, $item, string $siteId, string $value): void
    {
        $texts = $item->getRefItems('text','long','default',false)->filter(fn($t) => $t->getSiteId() === $siteId && $t->getLanguageId() === 'ar');
        if ($texts->count() > 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['description'=>'يوجد أكثر من وصف عربي. استخدم لوحة الإدارة لتعديلها.']);
        }
        $text = $texts->first();
        if (!$text && $value === '') { return; }
        $link = $text ? $item->getListItem('text','default',$text->getId(),false) : \Aimeos\MShop::create($context,'product/lists')->create()->setType('default')->setStatus(1);
        abort_unless($link && (!$text || $link->getSiteId() === $siteId),403);
        $text = $text ?: \Aimeos\MShop::create($context,'text')->create()->setType('long')->setDomain('product')->setLanguageId('ar')->setStatus(1);
        $text->setLabel($item->getLabel())->setContent(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $item->addListItem('text',$link,$text);
    }


    private const SERVICES = [
        'mawkeb-cod' => ['payment', 'PostPay', 'الدفع عند الاستلام'],
        'mawkeb-westbank' => ['delivery', 'Standard', 'الضفة الغربية'],
        'mawkeb-jerusalem' => ['delivery', 'Standard', 'القدس'],
        'mawkeb-interior' => ['delivery', 'Standard', 'الداخل'],
    ];

    private function services($manager, string $siteId)
    {
        $filter = $manager->filter()
            ->add('service.siteid', '==', $siteId)
            ->add('service.code', '==', array_keys(self::SERVICES));
        $items = [];
        foreach ($manager->search($filter, ['price']) as $item) {
            $items[$item->getCode()] = $item;
        }
        return $items;
    }

    public function updateServices(Request $request)
    {
        $site = $this->site($request);
        $rules = [];
        foreach (self::SERVICES as $code => [$type]) {
            $rules["enabled.$code"] = ['sometimes', 'in:1'];
            if ($type === 'delivery') {
                $rules["fee.$code"] = ["required_if:enabled.$code,1", 'nullable', 'numeric', 'decimal:0,2', 'between:0,999999'];
            }
        }
        $data = $request->validate($rules);
        $context = app('aimeos.context')->get(false);
        $manager = \Aimeos\MShop::create($context, 'service');
        $manager->begin();
        try {
            $existing = $this->services($manager, (string) $site->siteid);
            foreach (self::SERVICES as $code => [$type, $provider, $label]) {
                $active = isset($data['enabled'][$code]);
                $item = $existing[$code] ?? null;
                if (!$active && !$item) {
                    continue;
                }
                $item ??= $manager->create()->setCode($code)->setType($type)->setProvider($provider)->setLabel($label);
                $item->setStatus($active ? 1 : 0);
                if ($active) {
                    $prices = $item->getRefItems('price', 'default', 'default', false);
                    $price = $prices->first();
                    abort_if($prices->count() > 1 || ($price && ($price->getSiteId() !== (string) $site->siteid || $price->getCurrencyId() !== 'ILS')), 409);
                    $link = $price ? $item->getListItem('price', 'default', $price->getId(), false)
                        : \Aimeos\MShop::create($context, 'service/lists')->create()->setType('default');
                    $price ??= \Aimeos\MShop::create($context, 'price')->create()->setType('default')->setDomain('service')->setCurrencyId('ILS')->setQuantity(1);
                    $item->addListItem('price', $link, $price->setValue('0.00')->setCosts($data['fee'][$code] ?? '0.00'));
                }
                $manager->save($item);
            }
            if (!empty($data['enabled'])) {
                // Keep the shopper's explicit choices when checkout replaces a service.
                $plugins = \Aimeos\MShop::create($context, 'plugin');
                $filter = $plugins->filter()->add('plugin.siteid', '==', $site->siteid)
                    ->add('plugin.type', '==', 'order')->add('plugin.provider', '==', 'Autofill');
                foreach ($plugins->search($filter) as $plugin) {
                    $config = $plugin->getConfig();
                    $config['delivery'] = $config['payment'] = $config['orderservice'] = 0;
                    $plugins->save($plugin->setConfig($config));
                }
            }
            $manager->commit();
        } catch (\Throwable $error) {
            $manager->rollback();
            throw $error;
        }
        $context->cache()->deleteByTags(['service']);
        return redirect()->route('mawkeb.settings')->with('success', 'تم حفظ خيارات الدفع والتوصيل.');
    }

    public function settings(Request $request)
    {
        $site = $this->site($request);
        $manager = \Aimeos\MShop::create(app('aimeos.context')->get(false), 'service');
        $services = $this->services($manager, (string) $site->siteid);
        return view('mawkeb.settings', ['site' => $site, 'services' => $services, 'options' => self::SERVICES, 'active' => 'settings']);
    }

    public function updateSettings(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate(['label'=>['required','string','max:100']]);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $manager = \Aimeos\MShop::create($context,'locale/site');
        $item = $manager->get((string)$site->id);
        abort_unless($item->getSiteId() === (string)$site->siteid,403);
        $manager->save($item->setLabel($data['label']));
        return redirect()->route('mawkeb.settings')->with('success','تم حفظ إعدادات المتجر.');
    }

    public function appearance(Request $request)
    {
        $site = $this->site($request);
        $context = app('aimeos.context')->get(false);
        $item = \Aimeos\MShop::create($context, 'locale/site')->get((string) $site->id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);
        return view('mawkeb.appearance', [
            'site' => $site, 'item' => $item, 'brand' => \App\Support\StoreBrand::from($item),
            'logo' => $item->getLogo() ? \App\Support\StoreBrand::mediaUrl($item->getLogo()) : null,
            'active' => 'appearance',
        ]);
    }

    public function updateAppearance(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'announcement' => ['nullable', 'string', 'max:140'],
            'about' => ['nullable', 'string', 'max:1200'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
            'instagram' => ['nullable', 'string', 'max:120'],
            'facebook' => ['nullable', 'string', 'max:120'],
            'tiktok' => ['nullable', 'string', 'max:120'],
            'shipping_policy' => ['nullable', 'string', 'max:3000'],
            'return_policy' => ['nullable', 'string', 'max:3000'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:min_width=800,max_width=4000,max_height=4000'],
            'remove_logo' => ['nullable', 'in:1'],
            'remove_banner' => ['nullable', 'in:1'],
        ], [
            'banner.dimensions' => 'صورة الغلاف يجب أن يكون عرضها 800 بكسل على الأقل.',
            'whatsapp.regex' => 'رقم واتساب غير صحيح.', 'phone.regex' => 'رقم الهاتف غير صحيح.',
        ]);
        foreach (['instagram', 'facebook', 'tiktok'] as $key) {
            if (!empty($data[$key]) && \App\Support\StoreBrand::handle($data[$key]) === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([$key => 'اكتب اسم الحساب فقط، مثل: mystore']);
            }
        }
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'locale/site');
        $item = $manager->get((string) $site->id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);

        $config = $item->getConfig();
        $brand = (array) ($config['mawkeb'] ?? []);
        foreach (['tagline', 'announcement', 'about', 'shipping_policy', 'return_policy', 'seo_title', 'seo_description'] as $key) {
            $brand[$key] = trim(strip_tags((string) ($data[$key] ?? '')));
        }
        $brand['primary'] = strtolower($data['primary']);
        $brand['whatsapp'] = \App\Support\StoreBrand::phone($data['whatsapp'] ?? '');
        $brand['phone'] = \App\Support\StoreBrand::phone($data['phone'] ?? '');
        foreach (['instagram', 'facebook', 'tiktok'] as $key) {
            $brand[$key] = \App\Support\StoreBrand::handle($data[$key] ?? '');
        }
        $fs = $context->fs('fs-media');
        $store = function ($file, string $name) use ($fs, $site) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? 'jpg';
            $path = rtrim((string) $site->siteid, '.').'d/brand/'.$name.'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)).'.'.$ext;
            $fs->write($path, file_get_contents($file->getRealPath()));
            return $path;
        };
        if (!empty($data['remove_banner'])) { $brand['banner'] = ''; }
        if ($request->file('banner')) { $brand['banner'] = $store($request->file('banner'), 'banner'); }
        if (!empty($data['remove_logo'])) { $item->setLogos([])->setIcon(''); }
        if ($request->file('logo')) {
            $path = $store($request->file('logo'), 'logo');
            $item->setLogo($path)->setIcon($path);
        }
        $config['mawkeb'] = $brand;
        $manager->save($item->setLabel(strip_tags($data['label']))->setConfig($config));
        $context->cache()->deleteByTags(['locale', 'site', 'product', 'catalog']);
        return redirect()->route('mawkeb.appearance')->with('success', 'تم حفظ تصميم المتجر.');
    }

    public function products(Request $request)
    {
        $site = $this->site($request);
        $q = trim((string) $request->query('q', ''));
        $query = DB::table('mshop_product')->where('siteid', $site->siteid);
        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('label', 'ilike', '%'.$q.'%')->orWhere('code', 'ilike', '%'.$q.'%');
            });
        }
        $status = $request->query('status');
        if ($status === 'published') { $query->where('status', 1); }
        if ($status === 'draft') { $query->where('status', '<>', 1); }
        $rows = $query->orderByDesc('id')->paginate(25, ['id','code','label','status','instock','type'])->withQueryString();
        $extras = $this->productExtras($rows->pluck('id')->all(), (string) $site->siteid);
        $totals = DB::table('mshop_product')->where('siteid', $site->siteid)
            ->selectRaw('count(*) as total, sum(case when status = 1 then 1 else 0 end) as published')->first();
        return view('mawkeb.products', ['site'=>$site,'rows'=>$rows,'q'=>$q,'extras'=>$extras,'totals'=>$totals,'status'=>$status,'active'=>'products']);
    }

    /**
     * Price, stock and first image for a page of products, all scoped to the merchant's site.
     * @return array<int,array{price:?string,original:?string,stock:?float,image:?string}>
     */
    private function productExtras(array $ids, string $siteId): array
    {
        $out = array_fill_keys($ids, ['price' => null, 'original' => null, 'stock' => null, 'image' => null]);
        if (!$ids) { return $out; }
        $refs = array_map('strval', $ids);
        $prices = DB::table('mshop_product_list as l')
            ->join('mshop_price as p', function ($join) { $join->on(DB::raw('CAST(p.id AS VARCHAR(36))'), '=', 'l.refid')->on('p.siteid', '=', 'l.siteid'); })
            ->where('l.siteid', $siteId)->where('l.domain', 'price')->whereIn('l.parentid', $ids)
            ->where('p.currencyid', 'ILS')->where('p.type', 'default')->orderBy('l.pos')
            ->get(['l.parentid', 'p.value', 'p.rebate']);
        foreach ($prices as $price) {
            if ($out[$price->parentid]['price'] === null) {
                $out[$price->parentid]['price'] = $price->value;
                $out[$price->parentid]['original'] = (float) $price->rebate > 0 ? number_format((float) $price->value + (float) $price->rebate, 2, '.', '') : null;
            }
        }
        foreach (DB::table('mshop_stock')->where('siteid', $siteId)->where('type', 'default')->whereIn('prodid', $refs)->get(['prodid', 'stocklevel']) as $stock) {
            $out[(int) $stock->prodid]['stock'] = $stock->stocklevel;
        }
        $media = DB::table('mshop_product_list as l')
            ->join('mshop_media as m', function ($join) { $join->on(DB::raw('CAST(m.id AS VARCHAR(36))'), '=', 'l.refid')->on('m.siteid', '=', 'l.siteid'); })
            ->where('l.siteid', $siteId)->where('l.domain', 'media')->whereIn('l.parentid', $ids)->orderBy('l.pos')
            ->get(['l.parentid', 'm.preview', 'm.link']);
        foreach ($media as $item) {
            if ($out[$item->parentid]['image'] !== null) { continue; }
            $previews = json_decode((string) $item->preview, true) ?: [];
            $path = $previews['240'] ?? (is_array($previews) && $previews ? reset($previews) : $item->link);
            if ($path) {
                $out[$item->parentid]['image'] = preg_match('#^(https?:)?//#', $path) ? $path : url('aimeos/'.ltrim($path, '/'));
            }
        }
        return $out;
    }

    /** Customer name/phone/city for a page of orders, scoped to the merchant's site. */
    private function orderCustomers(array $ids, string $siteId): array
    {
        $out = [];
        if (!$ids) { return $out; }
        $rows = DB::table('mshop_order_address')->where('siteid', $siteId)->whereIn('parentid', $ids)
            ->orderByRaw("case when type = 'delivery' then 0 else 1 end")
            ->get(['parentid', 'firstname', 'lastname', 'mobile', 'telephone', 'city', 'state', 'countryid']);
        foreach ($rows as $row) {
            $out[$row->parentid] ??= $row;
        }
        return $out;
    }

    private function categories(object $site)
    {
        return DB::table('mshop_catalog')->where('siteid', $site->siteid)
            ->where('status', 1)->orderBy('nleft')->get(['id', 'label']);
    }

    private function saveProduct(Request $request, $manager, $item, object $site)
    {
        $context = app('aimeos.context')->get(false);
        $manager->begin();
        try {
            if ($file = $request->file('image')) {
                $mediaManager = \Aimeos\MShop::create($context, 'media');
                $upload = new \GuzzleHttp\Psr7\UploadedFile($file->getRealPath(), $file->getSize(), UPLOAD_ERR_OK, $file->hashName(), $file->getMimeType());
                $media = $mediaManager->upload($mediaManager->create()->setType('default')->setDomain('product'), $upload);
                $link = \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1);
                $item->addListItem('media', $link, $media);
            }
            if ($categoryId = $request->input('category')) {
                $catalog = \Aimeos\MShop::create($context, 'catalog');
                $category = $catalog->get((string) $categoryId);
                abort_unless($category->getSiteId() === (string) $site->siteid, 403);
                if (!$item->getListItem('catalog', 'default', (string) $categoryId, false)) {
                    $link = \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1);
                    $item->addListItem('catalog', $link, $category);
                }
            }
            if (!$request->input('category') && $item->getListItems('catalog', 'default', null, false)->isEmpty()) {
                // Products only appear in the storefront when linked to a category:
                // fall back to the store's root category so a published product is visible.
                $root = DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('status', 1)->orderBy('nleft')->value('id');
                if ($root) {
                    $category = \Aimeos\MShop::create($context, 'catalog')->get((string) $root);
                    abort_unless($category->getSiteId() === (string) $site->siteid, 403);
                    $link = \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1);
                    $item->addListItem('catalog', $link, $category);
                }
            }
            $item = $manager->save($item);
            $manager->commit();
        } catch (\Throwable $error) {
            $manager->rollback();
            throw $error;
        }
        // Storefront HTML is cached by Aimeos; drop entries showing this store's catalog.
        $context->cache()->deleteByTags(['product', 'product-'.$item->getId(), 'catalog']);
    }

    public function createProduct(Request $request)
    {
        $site = $this->site($request);
        return view('mawkeb.product-create', ['site' => $site, 'categories' => $this->categories($site), 'active' => 'products']);
    }

    public function storeProduct(Request $request)
    {
        $site = $this->site($request);
        if (trim((string) $request->input('code')) === '') {
            // Merchants without inventory systems should not have to invent SKUs.
            do { $generated = 'P-'.strtoupper(\Illuminate\Support\Str::random(6)); }
            while (DB::table('mshop_product')->where('siteid', $site->siteid)->where('code', $generated)->exists());
            $request->merge(['code' => $generated]);
        }
        $data = $request->validate([
            'status'=>['nullable','in:0,1'],
            'label'=>['required','string','max:255'],
            'code'=>['required','string','max:64','regex:/^[A-Za-z0-9_-]+$/', \Illuminate\Validation\Rule::unique('mshop_product','code')->where('siteid',$site->siteid)],
            'price'=>['required','numeric','min:0','max:999999','decimal:0,2'],
            'stock'=>['required','integer','min:0','max:1000000'],
            'description'=>['nullable','string','max:10000'],
            'image' => ['nullable','image','mimes:jpeg,png','max:2048','dimensions:max_width=4000,max_height=4000'],
            'category' => ['nullable','integer', \Illuminate\Validation\Rule::exists('mshop_catalog','id')->where('siteid',$site->siteid)->where('status',1)],
            'original_price' => ['nullable','numeric','decimal:0,2','gte:price','max:999999'],
        ]);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $manager = \Aimeos\MShop::create($context,'index');
        $item = $manager->create()->setType('default')->setCode($data['code'])->setLabel($data['label'])->setStatus((int) ($data['status'] ?? 0));
        $price = \Aimeos\MShop::create($context,'price')->create()->setType('default')->setDomain('product')->setCurrencyId('ILS')->setValue($data['price'])->setQuantity(1)->setStatus(1);
        $price->setRebate(number_format(($data['original_price'] ?? $data['price']) - $data['price'], 2, '.', ''));
        $list = \Aimeos\MShop::create($context,'product/lists')->create()->setType('default')->setStatus(1);
        $item->addListItem('price',$list,$price);
        $stock = \Aimeos\MShop::create($context,'stock')->create()->setType('default')->setStockLevel((int)$data['stock']);
        $item->addStockItem($stock);
        $this->description($context,$item,(string)$site->siteid,$data['description'] ?? '');
        $this->saveProduct($request, $manager, $item, $site);
        return redirect()->route('mawkeb.products')->with('success', ($data['status'] ?? 0) == 1 ? 'تم نشر المنتج في متجرك.' : 'تم حفظ المنتج كمسودة.');
    }

    public function editProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $product = DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($product, 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $item = \Aimeos\MShop::create($context,'product')->get($id,['price','stock','text','catalog']);
        $prices = $item->getRefItems('price','default','default',false)->filter(fn($p) => $p->getSiteId() === (string)$site->siteid && $p->getCurrencyId() === 'ILS' && $p->getQuantity() === 1.0);
        $stocks = $item->getStockItems('default')->filter(fn($s) => $s->getSiteId() === (string)$site->siteid);
        $price = $prices->count() === 1 ? $prices->first()->getValue() : null;
        $stock = $stocks->count() === 1 ? $stocks->first()->getStockLevel() : null;
        $texts = $item->getRefItems('text','long','default',false)->filter(fn($t) => $t->getSiteId() === (string)$site->siteid && $t->getLanguageId() === 'ar');
        $description = $texts->count() === 1 ? html_entity_decode(strip_tags($texts->first()->getContent()),ENT_QUOTES | ENT_HTML5,'UTF-8') : '';
        $descriptionEditable = $texts->count() <= 1;
        $categories = $this->categories($site);
        $originalPrice = $price !== null && (float) $prices->first()->getRebate() > 0
            ? number_format((float) $price + (float) $prices->first()->getRebate(), 2, '.', '') : null;
        $image = $this->productExtras([(int) $id], (string) $site->siteid)[(int) $id]['image'] ?? null;
        $currentCategory = $item->getListItems('catalog', 'default', null, false)->first()?->getRefId();
        $active = 'products';
        return view('mawkeb.product-edit', compact('site','product','price','stock','description','descriptionEditable','categories','originalPrice','image','currentCategory','active'));
    }

    public function updateProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label' => ['required','string','max:255'],
            'status' => ['required','in:0,1'],
            'price' => ['nullable','numeric','min:0','max:999999','decimal:0,2'],
            'stock' => ['nullable','integer','min:0','max:1000000'],
            'description'=>['nullable','string','max:10000'],
            'image' => ['nullable','image','mimes:jpeg,png','max:2048','dimensions:max_width=4000,max_height=4000'],
            'category' => ['nullable','integer', \Illuminate\Validation\Rule::exists('mshop_catalog','id')->where('siteid',$site->siteid)->where('status',1)],
            'original_price' => ['nullable','numeric','decimal:0,2','gte:price','max:999999'],
        ]);
        abort_unless(DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'index');
        $item = $manager->get($id, ['price','stock','text','catalog','media']);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);
        $prices = $item->getRefItems('price','default','default',false)->filter(fn($p) => $p->getSiteId() === (string)$site->siteid && $p->getCurrencyId() === 'ILS' && $p->getQuantity() === 1.0);
        $stocks = $item->getStockItems('default')->filter(fn($s) => $s->getSiteId() === (string)$site->siteid);
        if (isset($data['price'])) {
            if ($prices->count() !== 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['price'=>'لا يوجد سعر أساسي واحد قابل للتعديل. استخدم لوحة الإدارة للأسعار المركبة.']);
            }
            $price = $prices->first();
            $link = $item->getListItem('price','default',$price->getId(),false);
            abort_unless($link && $link->getSiteId() === (string)$site->siteid,403);
            if (array_key_exists('original_price', $data)) {
                $price->setRebate(number_format(($data['original_price'] ?? $data['price']) - $data['price'], 2, '.', ''));
            }
            $item->addListItem('price',$link,$price->setValue($data['price']));
        }
        if (isset($data['stock'])) {
            if ($stocks->count() !== 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['stock'=>'لا يوجد مخزون أساسي واحد قابل للتعديل. استخدم لوحة الإدارة للمخزون المركب.']);
            }
            $item->addStockItem($stocks->first()->setStockLevel((int)$data['stock']));
        }
        $item->setLabel($data['label'])->setStatus((int)$data['status']);
        if (array_key_exists('description',$data)) {
            $this->description($context,$item,(string)$site->siteid,$data['description'] ?? '');
        }
        $this->saveProduct($request, $manager, $item, $site);
        return redirect()->route('mawkeb.products')->with('success', 'تم حفظ بيانات المنتج.');
    }

    public function orderDetails(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($order, 404);
        $products = DB::table('mshop_order_product')->where('siteid',$site->siteid)->where('parentid',$order->id)->orderBy('pos')->get(['name','prodcode','quantity','price','currencyid']);
        $addresses = DB::table('mshop_order_address')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','firstname','lastname','mobile','telephone','city','state','countryid','address1','address2','address3']);
        $services = DB::table('mshop_order_service')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','code','name']);
        $codAmount = null;
        try { $codAmount = \App\Support\ShipmentDraft::codAmount($order, $services); } catch (\DomainException $e) {}
        $shipment = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments') ? \App\Logistics\ShipmentOutbox::forOrder((string)$site->siteid, $order->id) : null;
        $shipmentEvents = $shipment ? \App\Logistics\ShipmentOutbox::events((string)$site->siteid, (int)$shipment->id) : collect();
        return response()->view('mawkeb.order-details', compact('site','order','products','addresses','services','codAmount','shipment','shipmentEvents') + ['states' => OrderStatus::DELIVERY_LABELS, 'active' => 'orders'])->header('Cache-Control','private, no-store');
    }

    public function queueShipment(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = DB::table('mshop_order')->where('siteid',$site->siteid)->where('id',$id)->first();
        abort_unless($order,404);
        $addresses = DB::table('mshop_order_address')->where('siteid',$site->siteid)->where('parentid',$order->id)->get();
        $products = DB::table('mshop_order_product')->where('siteid',$site->siteid)->where('parentid',$order->id)->orderBy('pos')->get();
        $services = DB::table('mshop_order_service')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','code']);
        try {
            $draft = \App\Support\ShipmentDraft::make($site,$order,$addresses,$products,$services);
        } catch (\DomainException $error) {
            return back()->withErrors(['shipment'=>$error->getMessage()]);
        }
        if ($draft['cod_amount'] === null) {
            return back()->withErrors(['shipment'=>'تعذر تحديد مبلغ التحصيل لهذا الطلب. راجع طريقة الدفع قبل إرسال الشحنة.']);
        }
        $row = \App\Logistics\ShipmentOutbox::enqueue($site, $order, $draft, \App\Logistics\ShipmentOutbox::carrier(), 'merchant:'.$request->user()->getKey());
        return back()->with('success', \App\Logistics\ShipmentState::LABELS[$row->state] ?? 'تمت إضافة الشحنة.');
    }

    public function retryShipment(Request $request, string $id)
    {
        $site = $this->site($request);
        $row = \App\Logistics\ShipmentOutbox::forOrder((string)$site->siteid, $id);
        abort_unless($row, 404);
        $ok = \App\Logistics\ShipmentOutbox::retry($row, 'merchant:'.$request->user()->getKey());
        return $ok ? back()->with('success','تمت إعادة الشحنة إلى قائمة الإرسال.') : back()->withErrors(['shipment'=>'لا يمكن إعادة المحاولة لهذه الحالة.']);
    }

    public function shipmentDraft(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = DB::table('mshop_order')->where('siteid',$site->siteid)->where('id',$id)->first();
        abort_unless($order,404);
        $addresses = DB::table('mshop_order_address')->where('siteid',$site->siteid)->where('parentid',$order->id)->get();
        $products = DB::table('mshop_order_product')->where('siteid',$site->siteid)->where('parentid',$order->id)->orderBy('pos')->get();
        $services = DB::table('mshop_order_service')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','code']);
        try {
            $draft = \App\Support\ShipmentDraft::make($site,$order,$addresses,$products,$services);
        } catch (\DomainException $error) {
            return back()->withErrors(['shipment'=>$error->getMessage()]);
        }
        return response()->json($draft,200,[
            'Cache-Control'=>'private, no-store',
            'Content-Disposition'=>'attachment; filename="mawkeb-shipment-'.$order->id.'.json"',
        ],JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function updateDelivery(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate(['delivery' => ['required', 'integer', 'between:1,7'], 'previous' => ['required', 'integer', 'between:-1,7']]);
        abort_unless(DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $manager = \Aimeos\MShop::create(app('aimeos.context')->get(false), 'order');
        $order = $manager->get($id);
        abort_unless($order->getSiteId() === (string) $site->siteid, 403);
        if ($order->getStatusDelivery() !== (int) $data['previous']
            || !OrderStatus::canMerchantSet($order->getStatusDelivery(), $order->getStatusPayment(), (int) $data['delivery'])) {
            return back()->withErrors(['delivery' => 'تغيرت حالة الطلب أو لم يكتمل. راجع الحالة الحالية.']);
        }
        $manager->save($order->setStatusDelivery((int) $data['delivery']));
        return back()->with('success', 'تم تحديث حالة التوصيل.');
    }

    public function orders(Request $request)
    {
        $site = $this->site($request);
        $q = trim((string) $request->query('q', ''));
        $query = DB::table('mshop_order')->where('siteid', $site->siteid);
        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('invoiceno', 'ilike', '%'.$q.'%');
                $query->orWhereExists(function ($address) use ($q) {
                    $address->selectRaw('1')->from('mshop_order_address as address')
                        ->whereColumn('address.parentid','mshop_order.id')
                        ->whereColumn('address.siteid','mshop_order.siteid')
                        ->where(function ($fields) use ($q) {
                            $fields->where('address.mobile','ilike','%'.$q.'%')
                                ->orWhere('address.telephone','ilike','%'.$q.'%')
                                ->orWhere('address.firstname','ilike','%'.$q.'%')
                                ->orWhere('address.lastname','ilike','%'.$q.'%');
                        });
                });
                if (ctype_digit($q) && strlen($q) < 18) { $query->orWhere('id', (int) $q); }
            });
        }
        $query->where(OrderStatus::scope('mshop_order'));
        $filters = $request->validate([
            'delivery' => ['nullable', 'in:new,1,2,3,4,5,6,7'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $status = $filters['delivery'] ?? null;
        if ($status === OrderStatus::FILTER_NEW) {
            $query->where('statusdelivery', OrderStatus::DELIVERY_UNFINISHED);
        } elseif ($status !== null) {
            $query->where('statusdelivery', (int) $status);
        }
        if (!empty($filters['from'])) {
            $query->where('ctime', '>=', $filters['from'].' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $query->where('ctime', '<=', $filters['to'].' 23:59:59');
        }
        $columns = ['id', 'invoiceno', 'ctime', 'price', 'costs', 'currencyid', 'statuspayment', 'statusdelivery'];
        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($query, $columns) {
                $out = fopen('php://output', 'w');
                fwrite($out, chr(239).chr(187).chr(191));
                fputcsv($out, ['رقم الطلب', 'رقم الفاتورة', 'التاريخ', 'السعر', 'التكاليف', 'العملة', 'حالة الدفع', 'حالة التوصيل'], ',', '"', '');
                foreach ($query->select($columns)->lazyByIdDesc(500) as $order) {
                    $values = [];
                    foreach ($columns as $column) {
                        $value = (string) $order->$column;
                        if ($column === 'invoiceno' && preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', $value)) {
                            $value = "'".$value;
                        }
                        $values[] = $value;
                    }
                    fputcsv($out, $values, ',', '"', '');
                }
                fclose($out);
            }, 'mawkeb-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }
        $rows = $query->orderByDesc('id')->paginate(25, $columns)->withQueryString();
        $customers = $this->orderCustomers($rows->pluck('id')->all(), (string) $site->siteid);
        $tabs = DB::table('mshop_order')->where('siteid', $site->siteid)->where(OrderStatus::scope('mshop_order'))
            ->selectRaw('statusdelivery, count(*) as total')->groupBy('statusdelivery')->pluck('total', 'statusdelivery');
        return response()->view('mawkeb.orders', ['site'=>$site,'rows'=>$rows,'q'=>$q,'customers'=>$customers,'tabs'=>$tabs,'status'=>$status,'active'=>'orders',
            'states'=>[OrderStatus::FILTER_NEW=>'طلب جديد'] + OrderStatus::DELIVERY_LABELS])->header('Cache-Control','private, no-store');
    }
}
