<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function categoryIndex(Request $request)
    {
        $site = $this->site($request);
        $categories = $this->categories($site);
        return view('mawkeb.categories',compact('site','categories'));
    }

    public function categoryStore(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate(['label'=>['required','string','max:100'],'parent'=>['required','integer']]);
        abort_unless(DB::table('mshop_catalog')->where('siteid',$site->siteid)->where('id',$data['parent'])->exists(),403);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $manager = \Aimeos\MShop::create($context,'catalog');
        $parent = $manager->get((string)$data['parent']);
        abort_unless($parent->getSiteId() === (string)$site->siteid,403);
        $item = $manager->create()->setCode('cat-'.bin2hex(random_bytes(8)))->setLabel($data['label'])->setStatus(1);
        $manager->insert($item,$parent->getId());
        return redirect()->route('mawkeb.categories')->with('success','تم إنشاء التصنيف.');
    }

    public function settings(Request $request)
    {
        $site = $this->site($request);
        return view('mawkeb.settings', ['site'=>$site]);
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

    private function image($context, $item, Request $request): ?string
    {
        if (!$request->hasFile('image')) { return null; }
        $file = $request->file('image');
        $folder = 'mawkeb/'.hash('sha256',$context->locale()->getSiteId());
        $name = bin2hex(random_bytes(20)).'.jpg';
        $dir = public_path('aimeos/'.$folder);
        if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) { throw new \RuntimeException('Media directory unavailable'); }
        $raw = file_get_contents($file->getRealPath());
        $source = imagecreatefromstring($raw);
        if (!$source) { throw \Illuminate\Validation\ValidationException::withMessages(['image'=>'الصورة غير صالحة']); }
        $w = imagesx($source); $h = imagesy($source);
        $scale = min(1,1600/max($w,$h));
        $output = imagecreatetruecolor(max(1,(int)($w*$scale)),max(1,(int)($h*$scale)));
        imagefill($output,0,0,imagecolorallocate($output,255,255,255));
        imagecopyresampled($output,$source,0,0,0,0,imagesx($output),imagesy($output),$w,$h);
        if (!imagejpeg($output,$dir.'/'.$name,88)) { throw new \RuntimeException('Image write failed'); }
        $path = $folder.'/'.$name;
        $media = \Aimeos\MShop::create($context,'media')->create()->setType('default')->setDomain('product')->setMimeType('image/jpeg')->setLabel($item->getLabel())->setUrl($path)->setPreview($path)->setStatus(1);
        $link = \Aimeos\MShop::create($context,'product/lists')->create()->setType('default')->setStatus(1)->setPosition($item->getListItems('media',null,null,false)->count());
        $item->addListItem('media',$link,$media);
        return $dir.'/'.$name;
    }

    private function categories($site)
    {
        return DB::table('mshop_catalog')->where('siteid',$site->siteid)->where('status',1)->orderBy('label')->get(['id','label']);
    }

    private function assignCategory($context, $site, $item, $categoryId): void
    {
        if (!$categoryId) { return; }
        abort_unless(DB::table('mshop_catalog')->where('siteid',$site->siteid)->where('id',$categoryId)->where('status',1)->exists(),403);
        $manager = \Aimeos\MShop::create($context,'catalog');
        $category = $manager->get((string)$categoryId,['product']);
        abort_unless($category->getSiteId() === (string)$site->siteid,403);
        if (!$category->getListItem('product','default',$item->getId(),false)) {
            $link = \Aimeos\MShop::create($context,'catalog/lists')->create()->setType('default')->setRefId($item->getId())->setStatus(1);
            $category->addListItem('product',$link);
            $manager->save($category);
        }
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
        $rows = $query->orderByDesc('id')->paginate(25, ['id','code','label','status','instock','type'])->withQueryString();
        return view('mawkeb.records', ['site'=>$site,'rows'=>$rows,'kind'=>'products','q'=>$q]);
    }

    public function createProduct(Request $request)
    {
        $site = $this->site($request);
        return view('mawkeb.product-create', ['site'=>$site,'categories'=>$this->categories($site)]);
    }

    public function storeProduct(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label'=>['required','string','max:255'],
            'code'=>['required','string','max:64','regex:/^[A-Za-z0-9_-]+$/', \Illuminate\Validation\Rule::unique('mshop_product','code')->where('siteid',$site->siteid)],
            'price'=>['required','numeric','min:0','max:999999','decimal:0,2'],
            'stock'=>['required','integer','min:0','max:1000000'],
            'description'=>['nullable','string','max:10000'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png','max:4096','dimensions:max_width=4096,max_height=4096'],
            'category'=>['nullable','integer'],
        ]);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $manager = \Aimeos\MShop::create($context,'product');
        $item = $manager->create()->setType('default')->setCode($data['code'])->setLabel($data['label'])->setStatus(0);
        $price = \Aimeos\MShop::create($context,'price')->create()->setType('default')->setDomain('product')->setCurrencyId('ILS')->setValue($data['price'])->setQuantity(1)->setStatus(1);
        $list = \Aimeos\MShop::create($context,'product/lists')->create()->setType('default')->setStatus(1);
        $item->addListItem('price',$list,$price);
        $stock = \Aimeos\MShop::create($context,'stock')->create()->setType('default')->setStockLevel((int)$data['stock']);
        $item->addStockItem($stock);
        $this->description($context,$item,(string)$site->siteid,$data['description'] ?? '');
        $this->image($context,$item,$request);
        $item = $manager->save($item);
        $this->assignCategory($context,$site,$item,$data['category'] ?? null);
        return redirect()->route('mawkeb.products')->with('success','تم إنشاء المنتج كمسودة. راجع التصنيف والصور قبل نشره.');
    }

    public function editProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $product = DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($product, 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $item = \Aimeos\MShop::create($context,'product')->get($id,['price','stock','text','media']);
        $prices = $item->getRefItems('price','default','default',false)->filter(fn($p) => $p->getSiteId() === (string)$site->siteid && $p->getCurrencyId() === 'ILS' && $p->getQuantity() === 1.0);
        $stocks = $item->getStockItems('default')->filter(fn($s) => $s->getSiteId() === (string)$site->siteid);
        $price = $prices->count() === 1 ? $prices->first()->getValue() : null;
        $stock = $stocks->count() === 1 ? $stocks->first()->getStockLevel() : null;
        $texts = $item->getRefItems('text','long','default',false)->filter(fn($t) => $t->getSiteId() === (string)$site->siteid && $t->getLanguageId() === 'ar');
        $description = $texts->count() === 1 ? html_entity_decode(strip_tags($texts->first()->getContent()),ENT_QUOTES | ENT_HTML5,'UTF-8') : '';
        $descriptionEditable = $texts->count() <= 1;
        $categories = $this->categories($site);
        $images = $item->getRefItems('media',null,'default',false)->filter(fn($m) => $m->getSiteId() === (string)$site->siteid);
        return view('mawkeb.product-edit', compact('site','product','price','stock','description','descriptionEditable','categories','images'));
    }

    public function updateProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label' => ['required','string','max:255'],
            'status' => ['required','in:0,1'],
            'price' => ['nullable','numeric','min:0','max:999999','decimal:0,2'],
            'stock' => ['nullable','integer','min:0','max:1000000'],
            'description' => ['nullable','string','max:10000'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png','max:4096','dimensions:max_width=4096,max_height=4096'],
            'category'=>['nullable','integer'],
        ]);
        abort_unless(DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'product');
        $item = $manager->get($id, ['price','stock','text','media']);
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
        $this->image($context,$item,$request);
        $item = $manager->save($item);
        $this->assignCategory($context,$site,$item,$data['category'] ?? null);
        return redirect()->route('mawkeb.products')->with('success', 'تم حفظ بيانات المنتج.');
    }

    public function orderDetails(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = DB::table('mshop_order')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($order, 404);
        $products = DB::table('mshop_order_product')->where('siteid',$site->siteid)->where('parentid',$order->id)->orderBy('pos')->get(['name','prodcode','quantity','price','currencyid']);
        $addresses = DB::table('mshop_order_address')->where('siteid',$site->siteid)->where('parentid',$order->id)->get(['type','firstname','lastname','mobile','telephone','city','state','address1','address2','address3']);
        return response()->view('mawkeb.order-details', compact('site','order','products','addresses'))->header('Cache-Control','private, no-store');
    }

    public function orders(Request $request)
    {
        $site = $this->site($request);
        $q = trim((string) $request->query('q', ''));
        $query = DB::table('mshop_order')->where('siteid', $site->siteid);
        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('invoiceno', 'ilike', '%'.$q.'%');
                if (ctype_digit($q) && strlen($q) < 18) { $query->orWhere('id', (int) $q); }
            });
        }
        $rows = $query->orderByDesc('id')->paginate(25, ['id','invoiceno','ctime','price','costs','currencyid','statuspayment','statusdelivery'])->withQueryString();
        return view('mawkeb.records', ['site'=>$site,'rows'=>$rows,'kind'=>'orders','q'=>$q]);
    }
}
