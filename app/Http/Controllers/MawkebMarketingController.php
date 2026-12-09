<?php
namespace App\Http\Controllers;

use App\Support\Coupons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Coupons and abandoned checkouts of the current store. Site-scoped. */
class MawkebMarketingController extends MawkebMerchantController
{
    private function context(object $site)
    {
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        return $context;
    }

    public function coupons(Request $request)
    {
        $site = $this->site($request);
        $raw = DB::table('mshop_locale_site')->where('siteid', $site->siteid)->value('config');
        $offers = \App\Support\AutoOffers::config((array) ((json_decode((string) $raw, true) ?: [])['mawkeb'] ?? []));
        return view('mawkeb.coupons', ['site' => $site, 'coupons' => Coupons::list((string) $site->siteid), 'types' => Coupons::TYPES, 'offers' => $offers, 'active' => 'coupons']);
    }

    public function autoOffers(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'free_shipping_min' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:90'],
            'discount_min' => ['nullable', 'numeric', 'min:0', 'max:99999'],
        ], ['discount_percent.max' => 'الخصم حتى 90٪.']);
        $context = \App\Support\Storefront::forStore($site->code);
        \App\Support\AutoOffers::save($context, $site, (float) ($data['free_shipping_min'] ?? 0), (float) ($data['discount_percent'] ?? 0), (float) ($data['discount_min'] ?? 0));
        return back()->with('success', 'تم حفظ العروض التلقائية.');
    }

    public function storeCoupon(Request $request)
    {
        $site = $this->site($request);
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/',
                \Illuminate\Validation\Rule::unique('mshop_coupon_code', 'code')->where('siteid', (string) $site->siteid)],
            'type' => ['required', 'in:percent,fixed,shipping'],
            'value' => ['required_unless:type,shipping', 'nullable', 'numeric', 'min:0.01', 'max:99999'],
            'min_total' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'ends_at' => ['nullable', 'date', 'after:now'],
        ], [
            'code.required' => 'اكتب الكود.', 'code.regex' => 'الكود بالإنجليزية والأرقام فقط، مثل SALE10.', 'code.unique' => 'هذا الكود موجود.',
            'code.min' => 'الكود 3 أحرف على الأقل.', 'value.required_unless' => 'اكتب قيمة الخصم.', 'ends_at.after' => 'تاريخ الانتهاء يجب أن يكون في المستقبل.',
        ]);
        if ($data['type'] === 'percent' && (float) $data['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'النسبة لا تتجاوز 100٪.']);
        }
        if (!empty($data['ends_at'])) { $data['ends_at'] = \Illuminate\Support\Carbon::parse($data['ends_at'])->format('Y-m-d H:i:s'); }
        Coupons::create($this->context($site), $data);
        return redirect()->route('mawkeb.coupons')->with('success', 'تم إنشاء الكود '.$data['code'].'.');
    }

    private function coupon(object $site, string $id)
    {
        $context = $this->context($site);
        $manager = \Aimeos\MShop::create($context, 'coupon');
        $item = $manager->get($id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 404);
        return [$manager, $item, $context];
    }

    public function toggleCoupon(Request $request, string $id)
    {
        $site = $this->site($request);
        [$manager, $item] = $this->coupon($site, $id);
        $manager->save($item->setStatus($item->getStatus() > 0 ? 0 : 1));
        return back()->with('success', $item->getStatus() > 0 ? 'تم تفعيل الكود.' : 'تم إيقاف الكود.');
    }

    public function deleteCoupon(Request $request, string $id)
    {
        $site = $this->site($request);
        [$manager, $item, $context] = $this->coupon($site, $id);
        $codes = \Aimeos\MShop::create($context, 'coupon/code');
        $codes->delete($codes->search($codes->filter()->add('coupon.code.parentid', '==', $item->getId()))->keys()->all());
        $manager->delete($item->getId());
        return back()->with('success', 'تم حذف الكود.');
    }

    public function abandoned(Request $request)
    {
        $site = $this->site($request);
        $rows = DB::table('mawkeb_leads')->where('siteid', (string) $site->siteid)->whereNull('order_id')
            ->where('updated_at', '<', now()->subMinutes(30))->where('updated_at', '>', now()->subDays(14))
            ->orderByDesc('updated_at')->paginate(30);
        $recovered = DB::table('mawkeb_leads')->where('siteid', (string) $site->siteid)->whereNotNull('order_id')->whereNotNull('contacted_at')->count();
        return view('mawkeb.abandoned', ['site' => $site, 'rows' => $rows, 'recovered' => $recovered, 'active' => 'abandoned']);
    }

    public function contacted(Request $request, string $id)
    {
        $site = $this->site($request);
        $n = DB::table('mawkeb_leads')->where('siteid', (string) $site->siteid)->where('id', (int) $id)->update(['contacted_at' => now()]);
        abort_unless($n, 404);
        return back()->with('success', 'تم تسجيل التواصل.');
    }
}
