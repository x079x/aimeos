<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Starting designs for new stores: colours, font, layout, home sections, category names and
 * draft help pages. No products are created (merchants add their own real products).
 */
final class StoreTemplates
{
    public const TEMPLATES = [
        'fashion' => [
            'label' => 'أزياء وإكسسوارات', 'hint' => 'ألوان هادئة، خط فاخر، صور كبيرة',
            'brand' => ['primary' => '#1c1917', 'font' => 'El Messiri', 'buttons' => 'square', 'cards' => 'clean', 'mobile_cols' => 2,
                'tagline' => 'أزياء مختارة بعناية، توصل لباب بيتك', 'announcement' => 'توصيل لكل المناطق · الدفع عند الاستلام · استبدال سهل'],
            'categories' => ['نسائي', 'رجالي', 'أطفال', 'إكسسوارات'],
            'sections' => ['hero', 'categories', 'offers', 'products', 'usp', 'story', 'help'],
        ],
        'electronics' => [
            'label' => 'إلكترونيات وإكسسوارات جوال', 'hint' => 'أزرق تقني، بطاقات بإطار، تركيز على الأسعار',
            'brand' => ['primary' => '#1d4ed8', 'font' => 'IBM Plex Sans Arabic', 'buttons' => 'rounded', 'cards' => 'framed', 'mobile_cols' => 2,
                'tagline' => 'أجهزة وإكسسوارات أصلية بأفضل الأسعار', 'announcement' => 'كفالة على المنتجات · الدفع عند الاستلام'],
            'categories' => ['سماعات', 'شواحن وكوابل', 'إكسسوارات جوال', 'ساعات ذكية'],
            'sections' => ['hero', 'usp', 'offers', 'categories', 'products', 'help'],
        ],
        'beauty' => [
            'label' => 'تجميل وعناية', 'hint' => 'وردي ناعم، أزرار دائرية',
            'brand' => ['primary' => '#be185d', 'font' => 'Almarai', 'buttons' => 'pill', 'cards' => 'shadow', 'mobile_cols' => 2,
                'tagline' => 'منتجات عناية أصلية لبشرتك وشعرك', 'announcement' => 'منتجات أصلية · الدفع عند الاستلام'],
            'categories' => ['العناية بالبشرة', 'العناية بالشعر', 'مكياج', 'عطور'],
            'sections' => ['hero', 'categories', 'offers', 'products', 'story', 'usp', 'help'],
        ],
        'home' => [
            'label' => 'أدوات منزلية', 'hint' => 'أخضر طبيعي، خط واضح',
            'brand' => ['primary' => '#15803d', 'font' => 'Cairo', 'buttons' => 'rounded', 'cards' => 'framed', 'mobile_cols' => 2,
                'tagline' => 'كل ما يحتاجه بيتك في مكان واحد', 'announcement' => 'توصيل لكل المناطق · الدفع عند الاستلام'],
            'categories' => ['المطبخ', 'التنظيم والتخزين', 'الديكور', 'أدوات التنظيف'],
            'sections' => ['hero', 'usp', 'categories', 'products', 'offers', 'help'],
        ],
        'blank' => [
            'label' => 'بداية فارغة', 'hint' => 'التصميم الافتراضي بدون أقسام',
            'brand' => [], 'categories' => [], 'sections' => [],
        ],
    ];

    private const FAQ = "## كيف أطلب؟\nاختر المنتج واضغط «اطلب الآن»، اكتب اسمك ورقمك وعنوانك، وسنتواصل معك لتأكيد الطلب.\n\n## كيف أدفع؟\nنقداً لمندوب التوصيل عند استلام طلبك.\n\n## كم يستغرق التوصيل؟\nعادةً من يوم إلى ثلاثة أيام عمل حسب منطقتك.\n\n## هل أستطيع استبدال المنتج؟\nنعم، حسب سياسة الاستبدال المذكورة في المتجر.";

    /** Applies a template to a freshly created store. */
    public static function apply(string $key, object $site): void
    {
        $tpl = self::TEMPLATES[$key] ?? null;
        if (!$tpl || $key === 'blank') { return; }
        $context = Storefront::forStore($site->code);
        $sites = \Aimeos\MShop::create($context, 'locale/site');
        $item = $sites->get((string) $site->id);
        $config = $item->getConfig();
        $config['mawkeb'] = array_merge((array) ($config['mawkeb'] ?? []), $tpl['brand'], ['home_sections' => $tpl['sections'], 'template' => $key]);
        $sites->save($item->setConfig($config));

        $root = DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', 0)->value('id');
        if ($root) {
            $catalog = \Aimeos\MShop::create($context, 'catalog');
            foreach ($tpl['categories'] as $label) {
                if (!DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('label', $label)->exists()) {
                    $catalog->insert($catalog->create()->setCode('cat-'.strtolower(\Illuminate\Support\Str::random(8)))->setLabel($label)->setStatus(1), (string) $root);
                }
            }
        }
        if (!DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('slug', 'faq')->exists()) {
            DB::table('mawkeb_pages')->insert(['siteid' => (string) $site->siteid, 'slug' => 'faq', 'title' => 'الأسئلة الشائعة', 'body' => self::FAQ,
                'place' => 'footer', 'position' => 0, 'status' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $context->cache()->deleteByTags(['locale', 'site', 'catalog']);
    }
}
