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
        return view('mawkeb.product-create', ['site'=>$this->site($request)]);
    }

    public function storeProduct(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label'=>['required','string','max:255'],
            'code'=>['required','string','max:64','regex:/^[A-Za-z0-9_-]+$/', \Illuminate\Validation\Rule::unique('mshop_product','code')->where('siteid',$site->siteid)],
            'price'=>['required','numeric','min:0','max:999999','decimal:0,2'],
            'stock'=>['required','integer','min:0','max:1000000'],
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
        $manager->save($item);
        return redirect()->route('mawkeb.products')->with('success','تم إنشاء المنتج كمسودة. راجع التصنيف والصور قبل نشره.');
    }

    public function editProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $product = DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->first();
        abort_unless($product, 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context,'locale')->bootstrap($site->code,'ar','ILS'));
        $item = \Aimeos\MShop::create($context,'product')->get($id,['price','stock']);
        $prices = $item->getRefItems('price','default','default',false)->filter(fn($p) => $p->getSiteId() === (string)$site->siteid && $p->getCurrencyId() === 'ILS' && $p->getQuantity() === 1.0);
        $stocks = $item->getStockItems('default')->filter(fn($s) => $s->getSiteId() === (string)$site->siteid);
        $price = $prices->count() === 1 ? $prices->first()->getValue() : null;
        $stock = $stocks->count() === 1 ? $stocks->first()->getStockLevel() : null;
        return view('mawkeb.product-edit', compact('site','product','price','stock'));
    }

    public function updateProduct(Request $request, string $id)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'label' => ['required','string','max:255'],
            'status' => ['required','in:0,1'],
            'price' => ['nullable','numeric','min:0','max:999999','decimal:0,2'],
            'stock' => ['nullable','integer','min:0','max:1000000'],
        ]);
        abort_unless(DB::table('mshop_product')->where('siteid', $site->siteid)->where('id', $id)->exists(), 404);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'product');
        $item = $manager->get($id, ['price','stock']);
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
        $manager->save($item->setLabel($data['label'])->setStatus((int) $data['status']));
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
