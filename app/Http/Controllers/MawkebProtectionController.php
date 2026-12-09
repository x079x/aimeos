<?php
namespace App\Http\Controllers;

use App\Support\OrderRisk;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Fake-order protection: confirm orders, block numbers, per-hour limit. Site-scoped. */
class MawkebProtectionController extends MawkebMerchantController
{
    private function order(object $site, string $id): object
    {
        $order = DB::table('mshop_order')->where('id', (int) $id)->where('siteid', (string) $site->siteid)->first();
        abort_unless($order, 404);
        return $order;
    }

    private function orderPhone(object $site, object $order): ?string
    {
        $row = DB::table('mshop_order_address')->where('siteid', (string) $site->siteid)->where('parentid', $order->id)
            ->orderByRaw("case when type = 'delivery' then 0 else 1 end")->first(['mobile', 'telephone']);
        return $row ? Phone::normalize($row->mobile ?: $row->telephone) : null;
    }

    public function confirm(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = $this->order($site, $id);
        $undo = $request->boolean('undo');
        DB::table('mawkeb_order_flags')->updateOrInsert(
            ['siteid' => (string) $site->siteid, 'order_id' => $order->id],
            ['phone' => $this->orderPhone($site, $order), 'confirmed_at' => $undo ? null : now(), 'confirmed_by' => $undo ? null : $request->user()->id, 'updated_at' => now()]
        );
        return back()->with('success', $undo ? 'أُلغي تأكيد الطلب.' : 'تم تسجيل الطلب كمؤكَّد مع الزبون.');
    }

    public function block(Request $request, string $id)
    {
        $site = $this->site($request);
        $order = $this->order($site, $id);
        $phone = $this->orderPhone($site, $order);
        abort_unless($phone, 422);
        $this->insertBlock($request, $site, $phone, 'من الطلب رقم '.$order->id);
        return back()->with('success', 'تم حظر الرقم. لن يستطيع الطلب من متجرك.');
    }

    private function insertBlock(Request $request, object $site, string $phone, string $reason): void
    {
        DB::table('mawkeb_blocked_phones')->updateOrInsert(['siteid' => (string) $site->siteid, 'phone' => $phone],
            ['reason' => mb_substr(strip_tags($reason), 0, 200), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function index(Request $request)
    {
        $site = $this->site($request);
        $raw = DB::table('mshop_locale_site')->where('siteid', (string) $site->siteid)->value('config');
        $config = (array) ((json_decode((string) $raw, true) ?: [])['mawkeb'] ?? []);
        $blocked = DB::table('mawkeb_blocked_phones')->where('siteid', (string) $site->siteid)->orderByDesc('id')->get();
        return view('mawkeb.protection', ['site' => $site, 'blocked' => $blocked, 'maxPerHour' => OrderRisk::maxPerHour($config),
            'active' => 'settings', 'settingsTab' => 'protection']);
    }

    public function update(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'action' => ['required', 'in:limit,block,unblock'],
            'max_per_hour' => ['required_if:action,limit', 'nullable', 'integer', 'between:0,50'],
            'phone' => ['required_if:action,block', 'nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:200'],
            'id' => ['required_if:action,unblock', 'nullable', 'integer'],
        ], ['max_per_hour.between' => 'اختر رقماً من 0 إلى 50.', 'phone.required_if' => 'اكتب الرقم.']);
        if ($data['action'] === 'block') {
            $phone = Phone::normalize($data['phone']);
            if (!$phone) {
                return back()->withInput()->withErrors(['phone' => 'رقم الجوال غير صحيح. مثال: 0599123456']);
            }
            $this->insertBlock($request, $site, $phone, ($data['reason'] ?? '') ?: 'أضيف يدوياً');
            return back()->with('success', 'تم حظر الرقم.');
        }
        if ($data['action'] === 'unblock') {
            DB::table('mawkeb_blocked_phones')->where('siteid', (string) $site->siteid)->where('id', (int) $data['id'])->delete();
            return back()->with('success', 'أُلغي الحظر.');
        }
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'locale/site');
        $item = $manager->get((string) $site->id);
        $config = $item->getConfig();
        $config['mawkeb']['protect_max_hour'] = (int) $data['max_per_hour'];
        $manager->save($item->setConfig($config));
        $context->cache()->deleteByTags(['locale', 'site']);
        return back()->with('success', 'تم حفظ حد الطلبات.');
    }
}
