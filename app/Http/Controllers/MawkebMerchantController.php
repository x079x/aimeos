<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\OrderStatus;

class MawkebMerchantController extends Controller
{
    protected function site(Request $request): object
    {
        $user = $request->user();
        abort_unless($user && $user->hasVerifiedEmail(), 403);
        $site = DB::table('mshop_locale_site')->where('siteid', (string) \App\Support\CurrentStore::siteId($user))->where('status', 1)->first();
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


    public function updateServices(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $data = $request->validate([
            'cod' => ['nullable', 'in:1'],
            'zones' => ['nullable', 'array', 'max:'.\App\Support\DeliveryZones::MAX],
            'zones.*.code' => ['nullable', 'string', 'max:40', 'regex:/^mawkeb-[a-z0-9-]+$/'],
            'zones.*.name' => ['required', 'string', 'max:60'],
            'zones.*.area' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\DeliveryZones::AREAS))],
            'zones.*.fee' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999'],
            'zones.*.active' => ['nullable', 'in:1'],
            'remove' => ['nullable', 'array'],
            'remove.*' => ['string', 'max:40'],
        ], [
            'zones.*.name.required' => 'اكتب اسم المنطقة.', 'zones.*.name.max' => 'اسم المنطقة طويل.',
            'zones.*.fee.required' => 'اكتب سعر التوصيل.', 'zones.*.fee.numeric' => 'السعر رقم فقط.', 'zones.*.fee.between' => 'السعر بين 0 و 9999.',
            'zones.*.area.required' => 'اختر المنطقة الرئيسية.',
        ]);
        $rows = array_values($data['zones'] ?? []);
        $names = array_map(fn ($r) => mb_strtolower(trim($r['name'])), $rows);
        foreach (array_count_values($names) as $name => $n) {
            if ($n > 1) {
                $i = array_search($name, $names, true);
                throw \Illuminate\Validation\ValidationException::withMessages(["zones.$i.name" => 'اسم المنطقة مكرر.']);
            }
        }
        if (!empty($data['cod']) && !collect($rows)->contains(fn ($r) => !empty($r['active']))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['zones' => 'فعّل منطقة توصيل واحدة على الأقل ليستطيع الزبائن الطلب.']);
        }
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'service');
        $manager->begin();
        try {
            $existing = \App\Support\DeliveryZones::items($manager, $siteId);
            foreach ($rows as $i => $row) {
                $code = $row['code'] ?? null;
                $item = $code && isset($existing[$code]) ? $existing[$code]
                    : $manager->create()->setCode(\App\Support\DeliveryZones::newCode())->setType('delivery')->setProvider('Standard');
                $manager->save(\App\Support\DeliveryZones::fill($context, $item, $siteId, trim(strip_tags($row['name'])), $row['area'], (string) $row['fee'], !empty($row['active']), $i));
            }
            foreach ((array) ($data['remove'] ?? []) as $code) {
                if (isset($existing[$code])) { $manager->delete($existing[$code]->getId()); }
            }
            $filter = $manager->filter()->add('service.siteid', '==', $siteId)->add('service.code', '==', 'mawkeb-cod');
            $cod = $manager->search($filter)->first() ?? $manager->create()->setCode('mawkeb-cod')->setType('payment')->setProvider('PostPay')->setLabel('الدفع عند الاستلام');
            $manager->save($cod->setStatus(!empty($data['cod']) ? 1 : 0));
            \App\Support\DeliveryZones::keepChoices($context, $siteId);
            $manager->commit();
        } catch (\Throwable $error) {
            $manager->rollback();
            throw $error;
        }
        $context->cache()->deleteByTags(['service']);
        return redirect()->route('mawkeb.settings')->with('success', 'تم حفظ مناطق التوصيل والأسعار.');
    }

    public function settings(Request $request)
    {
        $site = $this->site($request);
        $context = app('aimeos.context')->get(false);
        $manager = \Aimeos\MShop::create($context, 'service');
        $zones = [];
        foreach (\App\Support\DeliveryZones::items($manager, (string) $site->siteid) as $code => $item) {
            $zones[] = ['code' => $code, 'name' => $item->getLabel(), 'area' => \App\Support\DeliveryZones::area($item),
                'fee' => rtrim(rtrim(number_format(\App\Support\DeliveryZones::fee($item), 2, '.', ''), '0'), '.'), 'active' => $item->getStatus() > 0];
        }
        $filter = $manager->filter()->add('service.siteid', '==', (string) $site->siteid)->add('service.code', '==', 'mawkeb-cod');
        $cod = $manager->search($filter)->first();
        return view('mawkeb.settings', ['site' => $site, 'zones' => $zones, 'codOn' => $cod && $cod->getStatus() > 0,
            'areas' => \App\Support\DeliveryZones::AREAS, 'defaults' => \App\Support\DeliveryZones::DEFAULTS,
            'active' => 'settings', 'settingsTab' => 'delivery']);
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
            'label' => ['sometimes', 'required', 'string', 'max:100'],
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
            'font' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\StoreBrand::FONTS))],
            'buttons' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\StoreBrand::BUTTONS))],
            'cards' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\StoreBrand::CARDS))],
            'mobile_cols' => ['required', 'in:1,2'],
            'order_form' => ['required', 'in:inline,checkout'],
            'show_trust' => ['nullable', 'in:1'], 'show_reviews' => ['nullable', 'in:1'], 'show_categories' => ['nullable', 'in:1'],
            'slides' => ['nullable', 'array', 'max:5'],
            'slides.*.title' => ['nullable', 'string', 'max:80'],
            'slides.*.subtitle' => ['nullable', 'string', 'max:140'],
            'slides.*.link' => ['nullable', 'string', 'max:300', 'regex:#^(https://|/)#'],
            'slides.*.remove' => ['nullable', 'in:1'],
            'slide_images' => ['nullable', 'array', 'max:5'],
            'slide_images.*' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:min_width=800,max_width=4000,max_height=4000'],
        ], [
            'slides.*.link.regex' => 'رابط الشريحة يجب أن يبدأ بـ https:// أو /',
            'slide_images.*.dimensions' => 'صورة الشريحة يجب أن يكون عرضها 800 بكسل على الأقل.',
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
        // Contact, policies and SEO moved to the settings pages; only update what this form sent.
        foreach (['tagline', 'announcement', 'about', 'shipping_policy', 'return_policy', 'seo_title', 'seo_description'] as $key) {
            if ($request->has($key)) { $brand[$key] = trim(strip_tags((string) ($data[$key] ?? ''))); }
        }
        $brand['primary'] = strtolower($data['primary']);
        foreach (['whatsapp', 'phone'] as $key) {
            if ($request->has($key)) { $brand[$key] = \App\Support\StoreBrand::phone($data[$key] ?? ''); }
        }
        foreach (['instagram', 'facebook', 'tiktok'] as $key) {
            if ($request->has($key)) { $brand[$key] = \App\Support\StoreBrand::handle($data[$key] ?? ''); }
        }
        $fs = $context->fs('fs-media');
        $store = function ($file, string $name) use ($fs, $site) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? 'jpg';
            $path = rtrim((string) $site->siteid, '.').'d/brand/'.$name.'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)).'.'.$ext;
            $fs->write($path, file_get_contents($file->getRealPath()));
            return $path;
        };
        foreach (['font', 'buttons', 'cards', 'order_form'] as $key) { $brand[$key] = $data[$key]; }
        $brand['mobile_cols'] = (int) $data['mobile_cols'];
        foreach (['show_trust', 'show_reviews', 'show_categories'] as $key) { $brand[$key] = !empty($data[$key]); }
        if ($request->has('home_form')) {
            $shown = (array) $request->input('home_show', []);
            $brand['home_sections'] = array_values(array_filter((array) $request->input('home_sections', []),
                fn ($k) => is_string($k) && isset(\App\Support\StoreBrand::HOME_SECTIONS[$k]) && ($k === 'products' || !empty($shown[$k]))));
        }
        $existingSlides = array_values((array) ($brand['slides'] ?? []));
        $slides = [];
        for ($i = 0; $i < 5; $i++) {
            $row = $data['slides'][$i] ?? [];
            $image = $existingSlides[$i]['image'] ?? '';
            if ($file = $request->file('slide_images.'.$i)) { $image = $store($file, 'slide'); }
            if (!empty($row['remove']) || $image === '') { continue; }
            $slides[] = ['image' => $image, 'title' => trim(strip_tags((string) ($row['title'] ?? ''))),
                'subtitle' => trim(strip_tags((string) ($row['subtitle'] ?? ''))), 'link' => trim((string) ($row['link'] ?? ''))];
        }
        $brand['slides'] = $slides;
        if (!empty($data['remove_banner'])) { $brand['banner'] = ''; }
        if ($request->file('banner')) { $brand['banner'] = $store($request->file('banner'), 'banner'); }
        if (!empty($data['remove_logo'])) { $item->setLogos([])->setIcon(''); }
        if ($request->file('logo')) {
            $path = $store($request->file('logo'), 'logo');
            $item->setLogo($path)->setIcon($path);
        }
        $config['mawkeb'] = $brand;
        if (isset($data['label'])) { $item->setLabel(strip_tags($data['label'])); }
        $manager->save($item->setConfig($config));
        $context->cache()->deleteByTags(['locale', 'site', 'product', 'catalog']);
        return redirect()->route('mawkeb.appearance')->with('success', 'تم حفظ تصميم المتجر.');
    }

    public function products(Request $request)
    {
        $site = $this->site($request);
        $q = trim((string) $request->query('q', ''));
        // the coupon rebate product is internal: never listed or counted
        $query = DB::table('mshop_product')->where('siteid', $site->siteid)->where('code', '!=', \App\Support\Coupons::REBATE_CODE);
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
        $totals = DB::table('mshop_product')->where('siteid', $site->siteid)->where('code', '!=', \App\Support\Coupons::REBATE_CODE)
            ->selectRaw('count(*) as total, sum(case when status = 1 then 1 else 0 end) as published')->first();
        return view('mawkeb.products', ['site'=>$site,'rows'=>$rows,'q'=>$q,'extras'=>$extras,'totals'=>$totals,'status'=>$status,'active'=>'products','categoryList'=>$this->categories($site)]);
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
        return DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)
            ->orderBy('nleft')->get(['id', 'label', 'status']);
    }

    private function saveProduct(Request $request, $manager, $item, object $site)
    {
        $context = app('aimeos.context')->get(false);
        $manager->begin();
        try {
            foreach ((array) $request->input('remove_media', []) as $listId) {
                $listItem = $item->getListItems('media', null, null, false)->get((string) $listId);
                if ($listItem && $listItem->getSiteId() === (string) $site->siteid) {
                    $item->deleteListItem('media', $listItem);
                }
            }
            $files = array_filter(array_merge([$request->file('image')], (array) $request->file('images', [])));
            $mediaManager = \Aimeos\MShop::create($context, 'media');
            $position = $item->getListItems('media', null, null, false)->count();
            foreach (array_slice($files, 0, 8) as $file) {
                $upload = new \GuzzleHttp\Psr7\UploadedFile($file->getRealPath(), $file->getSize(), UPLOAD_ERR_OK, $file->hashName(), $file->getMimeType());
                $media = $mediaManager->upload($mediaManager->create()->setType('default')->setDomain('product')->setLabel($item->getLabel()), $upload);
                $link = \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1)->setPosition($position++);
                $item->addListItem('media', $link, $media);
            }
            // Categories: the store's root category is always linked so products are listed on
            // the home page; chosen sub-categories are synced exactly.
            $catalog = \Aimeos\MShop::create($context, 'catalog');
            $root = DB::table('mshop_catalog')->where('siteid', $site->siteid)->orderBy('nleft')->value('id');
            if ($request->has('categories_form')) {
                $wanted = array_map('strval', array_filter((array) $request->input('categories', [])));
                if ($root) { $wanted[] = (string) $root; }
                $wanted = array_unique($wanted);
                foreach ($item->getListItems('catalog', 'default', null, false) as $list) {
                    if ($list->getSiteId() === (string) $site->siteid && !in_array((string) $list->getRefId(), $wanted, true)) {
                        $item->deleteListItem('catalog', $list);
                    }
                }
                foreach ($wanted as $catId) {
                    if (!$item->getListItem('catalog', 'default', $catId, false)) {
                        $category = $catalog->get($catId);
                        abort_unless($category->getSiteId() === (string) $site->siteid, 403);
                        $item->addListItem('catalog', \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1), $category);
                    }
                }
            } elseif ($root && $item->getListItems('catalog', 'default', null, false)->isEmpty()) {
                $item->addListItem('catalog', \Aimeos\MShop::create($context, 'product/lists')->create()->setType('default')->setStatus(1), $catalog->get((string) $root));
            }
            $variantPlan = null;
            if ($request->has('options_form')) {
                $sizes = \App\Support\ProductOptions::parseList($request->input('sizes'));
                $colors = \App\Support\ProductOptions::parseList($request->input('colors'));
                \App\Support\ProductOptions::sync($context, $item, (string) $site->siteid, ['size' => $sizes, 'color' => $colors]);
                $tracked = $request->boolean('track_variants') && ($sizes || $colors);
                $variantPlan = [$tracked ? $sizes : [], $tracked ? $colors : [], (array) $request->input('variant_stock', [])];
                if ($tracked) {
                    $total = 0;
                    foreach (($sizes ?: ['']) as $i => $_) { foreach (($colors ?: ['']) as $j => $_c) { $total += max(0, (int) ($variantPlan[2][$i][$j] ?? 0)); } }
                    $stocks = $item->getStockItems('default')->filter(fn ($st) => $st->getSiteId() === (string) $site->siteid);
                    if ($stocks->count() === 1) { $item->addStockItem($stocks->first()->setStockLevel($total)); }
                }
                $tiers = [];
                foreach ((array) $request->input('tiers', []) as $tier) {
                    $qty = (int) ($tier['qty'] ?? 0); $total = $tier['total'] ?? null;
                    if ($qty >= 2 && $qty <= 20 && is_numeric($total) && (float) $total > 0) { $tiers[$qty] = round((float) $total, 2); }
                }
                \App\Support\ProductOptions::syncTiers($context, $item, (string) $site->siteid, array_slice($tiers, 0, 4, true));
                $config = $item->getConfig();
                $config['mawkeb'] = array_merge((array) ($config['mawkeb'] ?? []), [
                    'offer_ends' => $request->filled('offer_ends') ? \Illuminate\Support\Carbon::parse($request->input('offer_ends'))->format('Y-m-d H:i:s') : null,
                    'badge' => mb_substr(trim(strip_tags((string) $request->input('badge'))), 0, 24),
                    'size_guide' => mb_substr(trim(strip_tags((string) $request->input('size_guide'))), 0, 2000),
                ] + \App\Support\ProductExtras::fromRequest($request, (string) $site->siteid, $item->getId()));
                $item->setConfig($config);
                \App\Support\ProductExtras::syncKeywords($context, $item, (string) $site->siteid, $config['mawkeb']['tags'] ?? []);
            }
            $item = $manager->save($item);
            $manager->commit();
            if ($variantPlan !== null) {
                \App\Support\VariantStock::save((string) $site->siteid, $item->getId(), $variantPlan[0], $variantPlan[1], $variantPlan[2]);
            }
        } catch (\Throwable $error) {
            $manager->rollback();
            throw $error;
        }
        // Storefront HTML is cached by Aimeos; drop entries showing this store's catalog.
        $context->cache()->deleteByTags(['product', 'product-'.$item->getId(), 'catalog']);
    }

    public function reviewsIndex(Request $request)
    {
        $site = $this->site($request);
        $status = $request->query('status') === 'published' ? 1 : 0;
        $rows = DB::table('mshop_review as r')->where('r.siteid', $site->siteid)->where('r.domain', 'product')
            ->leftJoin('mshop_product as p', fn ($j) => $j->on(DB::raw('CAST(p.id AS VARCHAR(36))'), '=', 'r.refid')->on('p.siteid', '=', 'r.siteid'))
            ->where('r.status', $status)
            ->orderByDesc('r.id')->paginate(25, ['r.id', 'r.name', 'r.rating', 'r.comment', 'r.response', 'r.status', 'r.ctime', 'r.customerid', 'p.label as product', 'p.id as product_id'])->withQueryString();
        $counts = DB::table('mshop_review')->where('siteid', $site->siteid)->where('domain', 'product')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $photos = DB::table('mawkeb_review_media')->where('siteid', $site->siteid)->whereIn('review_id', collect($rows->items())->pluck('id'))
            ->get(['review_id', 'path'])->groupBy('review_id')->map(fn ($g) => $g->map(fn ($m) => \App\Support\StoreBrand::mediaUrl($m->path))->all());
        return view('mawkeb.reviews', ['site' => $site, 'rows' => $rows, 'counts' => $counts, 'status' => $status, 'photos' => $photos, 'active' => 'products']);
    }

    public function reviewsUpdate(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate(['action' => ['required', 'in:publish,hide,delete,reply'], 'response' => ['nullable', 'string', 'max:500']]);
        abort_unless(DB::table('mshop_review')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'review');
        if ($data['action'] === 'delete') {
            $manager->delete($id);
            foreach (DB::table('mawkeb_review_media')->where('siteid', $site->siteid)->where('review_id', (int) $id)->pluck('path') as $path) {
                try { app('aimeos.context')->get(false)->fs('fs-media')->rm($path); } catch (\Throwable $e) { report($e); }
            }
            DB::table('mawkeb_review_media')->where('siteid', $site->siteid)->where('review_id', (int) $id)->delete();
            return back()->with('success', 'تم حذف التقييم.');
        }
        $item = $manager->get($id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);
        if ($data['action'] === 'reply') {
            $item->setResponse(trim(strip_tags((string) ($data['response'] ?? ''))));
        } else {
            $item->setStatus($data['action'] === 'publish' ? 1 : 0);
        }
        $manager->save($item);
        return back()->with('success', ['publish' => 'تم نشر التقييم.', 'hide' => 'تم إخفاء التقييم.', 'reply' => 'تم حفظ الرد.'][$data['action']]);
    }

    public function categoriesIndex(Request $request)
    {
        $site = $this->site($request);
        $rows = DB::table('mshop_catalog as c')->where('c.siteid', $site->siteid)->where('c.level', '>', 0)
            ->select('c.id', 'c.label', 'c.status', 'c.config')
            ->selectSub(DB::table('mshop_product_list as l')->selectRaw('count(*)')->where('l.domain', 'catalog')
                ->whereColumn('l.siteid', 'c.siteid')->whereRaw('l.refid = CAST(c.id AS VARCHAR(36))'), 'products')
            ->orderBy('c.nleft')->get();
        foreach ($rows as $row) { $row->image = (json_decode((string) $row->config, true) ?: [])['mawkeb.image'] ?? null; }
        return view('mawkeb.categories', ['site' => $site, 'rows' => $rows, 'active' => 'categories']);
    }

    public function categoriesStore(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate(['label' => ['required', 'string', 'max:60']], ['label.required' => 'اكتب اسم القسم.']);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'catalog');
        $root = DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', 0)->value('id');
        abort_unless($root, 409);
        abort_if(DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)->count() >= 50, 422, 'Too many categories');
        $code = 'cat-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
        $manager->insert($manager->create()->setCode($code)->setLabel(strip_tags($data['label']))->setStatus(1), (string) $root);
        $context->cache()->deleteByTags(['catalog']);
        return back()->with('success', 'تمت إضافة القسم.');
    }

    public function categoriesUpdate(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'], 'status' => ['required', 'in:0,1'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:max_width=4000,max_height=4000'],
            'remove_image' => ['nullable', 'in:1'],
        ], ['image.image' => 'الصورة يجب أن تكون JPG أو PNG أو WebP.', 'image.max' => 'حجم الصورة أكبر من 3 ميغابايت.']);
        abort_unless(DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'catalog');
        $item = $manager->get($id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);
        $config = $item->getConfig();
        if ($file = $request->file('image')) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? 'jpg';
            $path = rtrim((string) $site->siteid, '.').'d/categories/cat-'.$item->getId().'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)).'.'.$ext;
            $context->fs('fs-media')->write($path, file_get_contents($file->getRealPath()));
            $config['mawkeb.image'] = $path;
        } elseif (!empty($data['remove_image'])) {
            unset($config['mawkeb.image']);
        }
        $manager->save($item->setLabel(strip_tags($data['label']))->setStatus((int) $data['status'])->setConfig($config));
        $context->cache()->deleteByTags(['catalog']);
        return back()->with('success', 'تم حفظ القسم.');
    }

    public function categoriesDestroy(Request $request, string $id)
    {
        $site = $this->site($request);
        abort_unless(DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)->where('id', $id)->exists(), 404);
        if (DB::table('mshop_product_list')->where('siteid', $site->siteid)->where('domain', 'catalog')->where('refid', (string) $id)->exists()) {
            return back()->withErrors(['category' => 'انقل منتجات هذا القسم أولاً، ثم احذفه.']);
        }
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        \Aimeos\MShop::create($context, 'catalog')->delete($id);
        $context->cache()->deleteByTags(['catalog']);
        return back()->with('success', 'تم حذف القسم.');
    }

    public function bulkProducts(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'action' => ['required', 'in:publish,hide,delete'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'اختر منتجاً واحداً على الأقل.']);
        $ids = DB::table('mshop_product')->where('siteid', $site->siteid)->whereIn('id', $data['ids'])->pluck('id')->map(fn ($v) => (string) $v)->all();
        abort_unless(count($ids) === count(array_unique($data['ids'])), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'index');
        $manager->begin();
        try {
            if ($data['action'] === 'delete') {
                $manager->delete($ids);
            } else {
                // Load every indexed domain: the index manager rebuilds the storefront index from them.
                $domains = ['attribute', 'catalog', 'media', 'price', 'product', 'product/property', 'supplier', 'text', 'stock'];
                foreach ($manager->search($manager->filter()->add('product.id', '==', $ids)->slice(0, 100), $domains) as $item) {
                    abort_unless($item->getSiteId() === (string) $site->siteid, 403);
                    $manager->save($item->setStatus($data['action'] === 'publish' ? 1 : 0));
                }
            }
            $manager->commit();
        } catch (\Throwable $error) {
            $manager->rollback();
            throw $error;
        }
        $context->cache()->deleteByTags(array_merge(['product', 'catalog'], array_map(fn ($id) => 'product-'.$id, $ids)));
        $done = ['publish' => 'تم نشر', 'hide' => 'تم إخفاء', 'delete' => 'تم حذف'][$data['action']];
        return redirect()->route('mawkeb.products')->with('success', $done.' '.count($ids).' منتج.');
    }

    public function duplicateProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        abort_unless(DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'index');
        $source = $manager->get($id, ['price', 'text', 'media', 'catalog', 'stock']);
        abort_unless($source->getSiteId() === (string) $site->siteid, 403);
        do { $code = 'P-'.strtoupper(\Illuminate\Support\Str::random(6)); }
        while (DB::table('mshop_product')->where('siteid', $site->siteid)->where('code', $code)->exists());
        $lists = \Aimeos\MShop::create($context, 'product/lists');
        $copy = $manager->create()->setType($source->getType())->setCode($code)->setLabel(mb_substr($source->getLabel().' (نسخة)', 0, 255))->setStatus(0);
        foreach (['price', 'text'] as $domain) {
            foreach ($source->getListItems($domain, null, null, false) as $listItem) {
                if ($ref = $listItem->getRefItem()) {
                    $copy->addListItem($domain, $lists->create()->setType($listItem->getType())->setPosition($listItem->getPosition())->setStatus($listItem->getStatus()), (clone $ref)->setId(null));
                }
            }
        }
        foreach (['media', 'catalog'] as $domain) { // shared references, no file duplication
            foreach ($source->getListItems($domain, null, null, false) as $listItem) {
                if ($ref = $listItem->getRefItem()) {
                    $copy->addListItem($domain, $lists->create()->setType($listItem->getType())->setPosition($listItem->getPosition())->setStatus($listItem->getStatus()), $ref);
                }
            }
        }
        foreach ($source->getStockItems() as $stock) {
            $copy->addStockItem(\Aimeos\MShop::create($context, 'stock')->create()->setType($stock->getType())->setStockLevel($stock->getStockLevel()));
        }
        $copy = $manager->save($copy);
        return redirect()->route('mawkeb.products.edit', ['id' => $copy->getId()])->with('success', 'تم إنشاء نسخة كمسودة. عدّل ما تريد ثم انشرها.');
    }

    public function createProduct(Request $request)
    {
        $site = $this->site($request);
        return view('mawkeb.product-create', ['site' => $site, 'categories' => $this->categories($site), 'active' => 'products',
            'extras' => \App\Support\ProductExtras::forForm([]), 'relatedChoices' => \App\Support\ProductExtras::choices((string) $site->siteid, null)]);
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
            'image' => ['nullable','image','mimes:jpeg,png,webp','max:4096','dimensions:max_width=5000,max_height=5000'],
            'images' => ['nullable','array','max:8'],
            'images.*' => ['image','mimes:jpeg,png,webp','max:4096','dimensions:max_width=5000,max_height=5000'],
            'remove_media' => ['nullable','array'],
            'remove_media.*' => ['integer'],
            'categories' => ['nullable','array','max:20'],
            'categories.*' => ['integer', \Illuminate\Validation\Rule::exists('mshop_catalog','id')->where('siteid',$site->siteid)],
            'sizes' => ['nullable','string','max:400'],
            'colors' => ['nullable','string','max:400'],
            'tiers' => ['nullable','array','max:4'],
            'tiers.*.qty' => ['nullable','integer','min:2','max:20'],
            'tiers.*.total' => ['nullable','numeric','min:0.01','max:999999'],
            'offer_ends' => ['nullable','date','after:now'],
            'badge' => ['nullable','string','max:24'],
            'track_variants' => ['nullable','in:0,1'],
            'size_guide' => ['nullable','string','max:2000'],
            'specs' => ['nullable','string','max:2000'],
            'tags' => ['nullable','string','max:300'],
            'seo_title' => ['nullable','string','max:70'],
            'seo_description' => ['nullable','string','max:170'],
            'related' => ['nullable','array','max:8'],
            'related.*' => ['integer'],
            'variant_stock' => ['nullable','array','max:20'],
            'variant_stock.*' => ['array','max:20'],
            'variant_stock.*.*' => ['nullable','integer','min:0','max:1000000'],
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
        $image = null;
        $gallery = [];
        $mediaItem = \Aimeos\MShop::create($context,'product')->get($id,['media']);
        foreach ($mediaItem->getListItems('media', null, null, false) as $listId => $listItem) {
            if (($ref = $listItem->getRefItem()) && $listItem->getSiteId() === (string) $site->siteid) {
                $path = $ref->getPreview(240) ?: $ref->getUrl();
                $gallery[$listId] = \App\Support\StoreBrand::mediaUrl($path);
            }
        }
        $currentCategories = $item->getListItems('catalog', 'default', null, false)->map(fn ($l) => (string) $l->getRefId())->values()->all();
        $optItem = \Aimeos\MShop::create($context,'product')->get($id,['attribute','price']);
        $options = \App\Support\ProductOptions::current($optItem);
        $tiers = \App\Support\ProductOptions::tiers($optItem, (string) $site->siteid);
        $mk = (array) ($optItem->getConfig()['mawkeb'] ?? []);
        $offerEnds = $mk['offer_ends'] ?? null;
        $badge = $mk['badge'] ?? '';
        $sizeGuide = $mk['size_guide'] ?? '';
        $extras = \App\Support\ProductExtras::forForm($mk);
        $relatedChoices = \App\Support\ProductExtras::choices((string) $site->siteid, (int) $id);
        $active = 'products';
        $variants = \App\Support\VariantStock::forProduct((string) $site->siteid, (int) $id);
        return view('mawkeb.product-edit', compact('site','product','price','stock','description','descriptionEditable','categories','originalPrice','image','gallery','currentCategories','options','tiers','offerEnds','badge','active','variants','sizeGuide','extras','relatedChoices'));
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
            'image' => ['nullable','image','mimes:jpeg,png,webp','max:4096','dimensions:max_width=5000,max_height=5000'],
            'images' => ['nullable','array','max:8'],
            'images.*' => ['image','mimes:jpeg,png,webp','max:4096','dimensions:max_width=5000,max_height=5000'],
            'remove_media' => ['nullable','array'],
            'remove_media.*' => ['integer'],
            'categories' => ['nullable','array','max:20'],
            'categories.*' => ['integer', \Illuminate\Validation\Rule::exists('mshop_catalog','id')->where('siteid',$site->siteid)],
            'sizes' => ['nullable','string','max:400'],
            'colors' => ['nullable','string','max:400'],
            'tiers' => ['nullable','array','max:4'],
            'tiers.*.qty' => ['nullable','integer','min:2','max:20'],
            'tiers.*.total' => ['nullable','numeric','min:0.01','max:999999'],
            'offer_ends' => ['nullable','date','after:now'],
            'badge' => ['nullable','string','max:24'],
            'track_variants' => ['nullable','in:0,1'],
            'size_guide' => ['nullable','string','max:2000'],
            'specs' => ['nullable','string','max:2000'],
            'tags' => ['nullable','string','max:300'],
            'seo_title' => ['nullable','string','max:70'],
            'seo_description' => ['nullable','string','max:170'],
            'related' => ['nullable','array','max:8'],
            'related.*' => ['integer'],
            'variant_stock' => ['nullable','array','max:20'],
            'variant_stock.*' => ['array','max:20'],
            'variant_stock.*.*' => ['nullable','integer','min:0','max:1000000'],
            'original_price' => ['nullable','numeric','decimal:0,2','gte:price','max:999999'],
        ]);
        abort_unless(DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'index');
        $item = $manager->get($id, ['price','stock','text','catalog','media','attribute']);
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
        $products = DB::table('mshop_order_product')->where('siteid',$site->siteid)->where('parentid',$order->id)->orderBy('pos')->get(['id','name','prodcode','quantity','price','currencyid']);
        $attrs = DB::table('mshop_order_product_attr')->where('siteid',$site->siteid)->whereIn('parentid',$products->pluck('id'))->where('type','config')->get(['parentid','code','name'])->groupBy('parentid');
        foreach ($products as $line) { $line->options = ($attrs[$line->id] ?? collect())->map(fn ($a) => (['size' => 'المقاس', 'color' => 'اللون'][$a->code] ?? $a->code).': '.$a->name)->all(); }
        $addresses = DB::table('mshop_order_address')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','firstname','lastname','mobile','telephone','city','state','countryid','address1','address2','address3']);
        $services = DB::table('mshop_order_service')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','code','name']);
        $codAmount = null;
        try { $codAmount = \App\Support\ShipmentDraft::codAmount($order, $services); } catch (\DomainException $e) {}
        $shipment = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments') ? \App\Logistics\ShipmentOutbox::forOrder((string)$site->siteid, $order->id) : null;
        $shipmentEvents = $shipment ? \App\Logistics\ShipmentOutbox::events((string)$site->siteid, (int)$shipment->id) : collect();
        $notes = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_order_notes')
            ? DB::table('mawkeb_order_notes')->where('siteid', $site->siteid)->where('order_id', $order->id)->orderByDesc('id')->limit(50)->get() : collect();
        $addr = collect($addresses)->firstWhere('type', 'delivery') ?? collect($addresses)->first();
        $risk = \App\Support\OrderRisk::forOrders((string) $site->siteid, [(int) $order->id => $addr ? ($addr->mobile ?: $addr->telephone) : ''])[(int) $order->id] ?? null;
        return response()->view('mawkeb.order-details', compact('site','order','products','addresses','services','codAmount','shipment','shipmentEvents','notes','risk') + ['states' => OrderStatus::DELIVERY_LABELS, 'active' => 'orders'])->header('Cache-Control','private, no-store');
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
        $from = $order->getStatusDelivery();
        $manager->save($order->setStatusDelivery((int) $data['delivery']));
        $this->note($site, (int) $id, $request, 'status', 'تغيير الحالة من «'.OrderStatus::deliveryLabel($from, $order->getStatusPayment()).'» إلى «'.OrderStatus::DELIVERY_LABELS[(int) $data['delivery']].'»');
        return back()->with('success', 'تم تحديث حالة الطلب.');
    }

    protected function note(object $site, int $orderId, Request $request, string $kind, string $body): void
    {
        DB::table('mawkeb_order_notes')->insert([
            'siteid' => (string) $site->siteid, 'order_id' => $orderId, 'user_id' => $request->user()->getKey(),
            'kind' => $kind, 'body' => $body, 'created_at' => now(),
        ]);
    }

    public function addNote(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']], ['body.required' => 'اكتب الملاحظة.']);
        abort_unless(DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $this->note($site, (int) $id, $request, 'note', trim(strip_tags($data['body'])));
        return back()->with('success', 'تمت إضافة الملاحظة.');
    }

    public function cancelOrder(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);
        abort_unless(DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $manager = \Aimeos\MShop::create(app('aimeos.context')->get(false), 'order');
        $order = $manager->get($id, ['order/product']);
        abort_unless($order->getSiteId() === (string) $site->siteid, 403);
        if (OrderStatus::isCanceled($order->getStatusPayment()) || $order->getStatusDelivery() >= OrderStatus::DELIVERY_DISPATCHED) {
            return back()->withErrors(['cancel' => 'لا يمكن إلغاء طلب تم إرساله أو ملغي مسبقاً.']);
        }
        $shipment = \Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments') ? \App\Logistics\ShipmentOutbox::forOrder((string) $site->siteid, $id) : null;
        if ($shipment && in_array($shipment->state, [\App\Logistics\ShipmentState::SUBMITTED, \App\Logistics\ShipmentState::SYNCHRONIZED], true)) {
            return back()->withErrors(['cancel' => 'الشحنة مسجلة لدى شركة التوصيل. ألغها مع موكب أولاً.']);
        }
        $order = $manager->save($order->setStatusPayment(OrderStatus::PAY_CANCELED));
        $manager->update($order); // releases the reserved stock
        \App\Support\VariantStock::release((string) $site->siteid, (int) $order->getId());
        if ($shipment) {
            DB::table('mawkeb_shipments')->where('id', $shipment->id)->whereNotIn('state', ['submitted', 'synchronized'])
                ->update(['state' => \App\Logistics\ShipmentState::FAILED, 'last_error' => 'الطلب ملغي من التاجر', 'updated_at' => now()]);
        }
        $this->note($site, (int) $id, $request, 'cancel', 'تم إلغاء الطلب'.(!empty($data['reason']) ? ': '.trim(strip_tags($data['reason'])) : '').'، وأعيدت الكميات إلى المخزون.');
        return back()->with('success', 'تم إلغاء الطلب وإعادة الكميات إلى المخزون.');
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
            'delivery' => ['nullable', 'in:new,canceled,1,2,3,4,5,6,7'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $status = $filters['delivery'] ?? null;
        $canceled = [OrderStatus::PAY_DELETED, OrderStatus::PAY_CANCELED, OrderStatus::PAY_REFUSED];
        if ($status === 'canceled') {
            $query->whereIn('statuspayment', $canceled);
        } elseif ($status === OrderStatus::FILTER_NEW) {
            $query->where('statusdelivery', OrderStatus::DELIVERY_UNFINISHED)->whereNotIn('statuspayment', $canceled);
        } elseif ($status !== null) {
            $query->where('statusdelivery', (int) $status)->whereNotIn('statuspayment', $canceled);
        }
        if (!empty($filters['from'])) {
            $query->where('ctime', '>=', $filters['from'].' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $query->where('ctime', '<=', $filters['to'].' 23:59:59');
        }
        $columns = ['id', 'invoiceno', 'ctime', 'price', 'costs', 'currencyid', 'statuspayment', 'statusdelivery'];
        if ($request->query('format') === 'csv') {
            $siteId = (string) $site->siteid;
            return response()->streamDownload(function () use ($query, $columns, $siteId) {
                $out = fopen('php://output', 'w');
                fwrite($out, chr(239).chr(187).chr(191));
                fputcsv($out, ['رقم الطلب', 'التاريخ', 'الزبون', 'الهاتف', 'المنطقة', 'المدينة', 'العنوان', 'المنتجات', 'قيمة المنتجات', 'التوصيل', 'المبلغ عند الاستلام', 'الحالة', 'ملاحظة الزبون'], ',', '"', '');
                $safe = fn ($v) => preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', (string) $v) ? "'".$v : (string) $v;
                foreach ($query->select(array_merge($columns, ['comment']))->lazyByIdDesc(200) as $order) {
                    $addr = DB::table('mshop_order_address')->where('siteid', $siteId)->where('parentid', $order->id)
                        ->orderByRaw("case when type = 'delivery' then 0 else 1 end")->first();
                    $items = DB::table('mshop_order_product')->where('siteid', $siteId)->where('parentid', $order->id)->orderBy('pos')
                        ->get(['id', 'name', 'quantity'])->map(function ($p) use ($siteId) {
                            $opts = DB::table('mshop_order_product_attr')->where('siteid', $siteId)->where('parentid', $p->id)->where('type', 'config')->pluck('name')->implode('/');
                            return $p->name.($opts !== '' ? ' ('.$opts.')' : '').' × '.rtrim(rtrim(number_format((float) $p->quantity, 2, '.', ''), '0'), '.');
                        })->implode('، ');
                    $zone = (string) DB::table('mshop_order_service')->where('siteid', $siteId)->where('parentid', $order->id)->where('type', 'delivery')->value('name');
                    fputcsv($out, array_map($safe, [
                        $order->id, $order->ctime,
                        $addr ? trim($addr->firstname.' '.$addr->lastname) : '', $addr ? ($addr->mobile ?: $addr->telephone) : '',
                        $zone, $addr->city ?? '', $addr ? trim($addr->address1.' '.$addr->address2) : '', $items,
                        $order->price, $order->costs, number_format((float) $order->price + (float) $order->costs, 2, '.', ''),
                        OrderStatus::deliveryLabel((int) $order->statusdelivery, (int) $order->statuspayment), $order->comment,
                    ]), ',', '"', '');
                }
                fclose($out);
            }, 'mawkeb-orders-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }
        $rows = $query->orderByDesc('id')->paginate(25, $columns)->withQueryString();
        $customers = $this->orderCustomers($rows->pluck('id')->all(), (string) $site->siteid);
        $tabRows = DB::table('mshop_order')->where('siteid', $site->siteid)->where(OrderStatus::scope('mshop_order'))
            ->selectRaw('statusdelivery, statuspayment, count(*) as total')->groupBy('statusdelivery', 'statuspayment')->get();
        $tabs = collect();
        foreach ($tabRows as $row) {
            $key = OrderStatus::isCanceled((int) $row->statuspayment) ? 'canceled' : (string) $row->statusdelivery;
            $tabs[$key] = ($tabs[$key] ?? 0) + (int) $row->total;
        }
        $risks = \App\Support\OrderRisk::forOrders((string) $site->siteid, collect($customers)->map(fn ($c) => $c->mobile ?: $c->telephone)->all());
        return response()->view('mawkeb.orders', ['site'=>$site,'rows'=>$rows,'q'=>$q,'customers'=>$customers,'risks'=>$risks,'tabs'=>$tabs,'status'=>$status,'active'=>'orders',
            'states'=>[OrderStatus::FILTER_NEW=>'طلب جديد'] + OrderStatus::DELIVERY_LABELS])->header('Cache-Control','private, no-store');
    }
}
