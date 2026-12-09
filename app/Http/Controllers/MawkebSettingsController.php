<?php
namespace App\Http\Controllers;

use App\Support\StoreBrand;
use App\Support\TeamRoles;
use Illuminate\Http\Request;

/**
 * Store settings that are not visual design: general/contact, policies, SEO.
 * Values live in the Aimeos site config under "mawkeb" (read back through StoreBrand).
 */
class MawkebSettingsController extends MawkebMerchantController
{
    public const SECTIONS = [
        'general' => ['معلومات المتجر', 'الاسم، نبذة، وطرق التواصل'],
        'policies' => ['السياسات', 'التوصيل والاستبدال والخصوصية'],
        'seo' => ['جوجل والمشاركة', 'كيف يظهر متجرك في البحث والروابط'],
    ];

    public function index(Request $request)
    {
        return redirect()->route('mawkeb.settings.section', 'general');
    }

    private function siteItem(Request $request): array
    {
        $site = $this->site($request);
        $context = app('aimeos.context')->get(false);
        $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($site->code, 'ar', 'ILS'));
        $manager = \Aimeos\MShop::create($context, 'locale/site');
        $item = $manager->get((string) $site->id);
        abort_unless($item->getSiteId() === (string) $site->siteid, 403);
        return [$site, $item, $manager, $context];
    }

    public function show(Request $request, string $section)
    {
        [$site, $item] = $this->siteItem($request);
        $raw = (array) ($item->getConfig()['mawkeb'] ?? []);
        return view('mawkeb.settings-section', [
            'site' => $site, 'item' => $item, 'brand' => StoreBrand::from($item),
            'section' => $section, 'active' => 'settings', 'settingsTab' => $section,
        ]);
    }

    public function update(Request $request, string $section)
    {
        [$site, $item, $manager, $context] = $this->siteItem($request);
        $rules = [
            'general' => [
                'label' => ['required', 'string', 'max:100'],
                'tagline' => ['nullable', 'string', 'max:120'],
                'about' => ['nullable', 'string', 'max:1200'],
                'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
                'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
                'contact_email' => ['nullable', 'email', 'max:120'],
                'instagram' => ['nullable', 'string', 'max:120'],
                'facebook' => ['nullable', 'string', 'max:120'],
                'tiktok' => ['nullable', 'string', 'max:120'],
            ],
            'policies' => [
                'shipping_policy' => ['nullable', 'string', 'max:3000'],
                'return_policy' => ['nullable', 'string', 'max:3000'],
                'privacy_policy' => ['nullable', 'string', 'max:5000'],
            ],
            'seo' => [
                'seo_title' => ['nullable', 'string', 'max:70'],
                'seo_description' => ['nullable', 'string', 'max:160'],
            ],
        ][$section];
        $data = $request->validate($rules, [
            'label.required' => 'اكتب اسم المتجر.',
            'whatsapp.regex' => 'رقم واتساب غير صحيح.', 'phone.regex' => 'رقم الهاتف غير صحيح.',
            'contact_email.email' => 'البريد الإلكتروني غير صحيح.',
            'seo_title.max' => 'العنوان أطول من 70 حرفاً.', 'seo_description.max' => 'الوصف أطول من 160 حرفاً.',
        ]);
        foreach (['instagram', 'facebook', 'tiktok'] as $key) {
            if (!empty($data[$key]) && StoreBrand::handle($data[$key]) === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([$key => 'اكتب اسم الحساب فقط، مثل: mystore']);
            }
        }
        $config = $item->getConfig();
        $brand = (array) ($config['mawkeb'] ?? []);
        foreach ($data as $key => $value) {
            if ($key === 'label') { continue; }
            $value = (string) ($value ?? '');
            $brand[$key] = match ($key) {
                'whatsapp', 'phone' => StoreBrand::phone($value),
                'instagram', 'facebook', 'tiktok' => StoreBrand::handle($value),
                default => trim(strip_tags($value)),
            };
        }
        if (isset($data['label'])) { $item->setLabel(trim(strip_tags($data['label']))); }
        $config['mawkeb'] = $brand;
        $manager->save($item->setConfig($config));
        $context->cache()->deleteByTags(['locale', 'site']);
        return redirect()->route('mawkeb.settings.section', $section)->with('success', 'تم حفظ '.self::SECTIONS[$section][0].'.');
    }

    /** Settings navigation entries the given user may open. */
    public static function nav($user): array
    {
        $items = [];
        if (TeamRoles::can($user, 'settings')) {
            foreach (self::SECTIONS as $key => [$label, $hint]) {
                $items[$key] = [$label, $hint, route('mawkeb.settings.section', $key)];
            }
            $items['delivery'] = ['التوصيل والدفع', 'المناطق ورسوم التوصيل والدفع عند الاستلام', route('mawkeb.settings')];
            $items['protection'] = ['الحماية من الطلبات الوهمية', 'الأرقام المحظورة وحد الطلبات', route('mawkeb.protection')];
        }
        if (TeamRoles::can($user, 'design')) {
            $items['design'] = ['تصميم المتجر', 'الشعار والألوان والبانرات', route('mawkeb.appearance')];
        }
        if (TeamRoles::can($user, 'team')) {
            $items['team'] = ['الفريق والصلاحيات', 'أضف موظفين وحدد ما يمكنهم فعله', route('mawkeb.team')];
        }
        $items['account'] = ['حسابي', 'الاسم وكلمة المرور والجلسات', route('mawkeb.account')];
        return $items;
    }
}
