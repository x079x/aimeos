<?php
namespace App\Support;

/**
 * Per-store branding and contact settings, stored in the Aimeos site config under "mawkeb".
 * Every value is validated on write (MawkebMerchantController::updateAppearance) and
 * sanitised again on read so templates can trust the shape.
 */
final class StoreBrand
{
    public const DEFAULT_PRIMARY = '#e8701a';

    public const FONTS = [
        'Tajawal' => 'تجوّل (عصري)', 'Cairo' => 'القاهرة (واضح)', 'Almarai' => 'المراعي (ناعم)',
        'IBM Plex Sans Arabic' => 'IBM بلكس (رسمي)', 'Noto Kufi Arabic' => 'نوتو كوفي (هندسي)', 'Readex Pro' => 'ريدكس (حديث)',
        'El Messiri' => 'المسيري (فاخر)', 'Reem Kufi' => 'ريم كوفي (أنيق)', 'Noto Naskh Arabic' => 'نسخ (كلاسيكي)', 'Amiri' => 'أميري (تراثي)',
    ];

    /**
     * Weights each Google font actually ships. Google Fonts rejects the whole stylesheet
     * request when one requested weight is missing, so every font gets its own list.
     */
    public const FONT_WEIGHTS = [
        'Tajawal' => '400;500;700;800', 'Cairo' => '400;500;700;800', 'Almarai' => '400;700;800',
        'IBM Plex Sans Arabic' => '400;500;700', 'Noto Kufi Arabic' => '400;500;700;800', 'Readex Pro' => '400;500;700',
        'El Messiri' => '400;500;700', 'Reem Kufi' => '400;500;700', 'Noto Naskh Arabic' => '400;500;700', 'Amiri' => '400;700',
    ];

    /** Home page sections a merchant can reorder or hide ("products" is always shown). */
    public const HOME_SECTIONS = [
        'hero' => 'البانر الرئيسي', 'usp' => 'شريط المزايا (الدفع عند الاستلام، التوصيل)', 'categories' => 'الأقسام بالصور',
        'offers' => 'العروض', 'story' => 'عن المتجر', 'products' => 'كل المنتجات', 'help' => 'السياسات والمساعدة',
    ];

    /** Ordered list of visible home sections. */
    public static function homeSections(array $brand): array
    {
        $saved = array_values(array_filter((array) ($brand['home_sections'] ?? []), fn ($k) => is_string($k) && isset(self::HOME_SECTIONS[$k])));
        if (!$saved) {
            return array_keys(self::HOME_SECTIONS);
        }
        if (!in_array('products', $saved, true)) { $saved[] = 'products'; }
        return array_values(array_unique($saved));
    }

    public static function fontUrl(string $font): string
    {
        $font = isset(self::FONTS[$font]) ? $font : 'Tajawal';
        return 'https://fonts.googleapis.com/css2?family='.str_replace(' ', '+', $font).':wght@'.self::FONT_WEIGHTS[$font].'&display=swap';
    }
    public const BUTTONS = ['rounded' => 'مستديرة قليلاً', 'pill' => 'دائرية بالكامل', 'square' => 'حادة'];
    public const CARDS = ['clean' => 'بسيطة', 'framed' => 'بإطار', 'shadow' => 'بظل'];

    /** Curated palette offered to merchants (hex => Arabic name). */
    public const PALETTE = [
        '#e8701a' => 'برتقالي موكب', '#c2410c' => 'قرميدي', '#b91c1c' => 'أحمر', '#be185d' => 'وردي',
        '#7c3aed' => 'بنفسجي', '#1d4ed8' => 'أزرق', '#0f766e' => 'فيروزي', '#15803d' => 'أخضر',
        '#a16207' => 'ذهبي', '#3f3a35' => 'فحمي',
    ];

    public static function from($site): array
    {
        $config = [];
        if (is_object($site) && method_exists($site, 'getConfigValue')) {
            $config = (array) $site->getConfigValue('mawkeb', []);
        } elseif (is_object($site) && isset($site->config)) {
            $config = (array) ((json_decode((string) $site->config, true) ?: [])['mawkeb'] ?? []);
        }
        $primary = self::color($config['primary'] ?? null) ?? self::DEFAULT_PRIMARY;
        $text = fn ($key, $max) => mb_substr(trim(strip_tags((string) ($config[$key] ?? ''))), 0, $max);
        return [
            'primary' => $primary,
            'primary_dark' => self::shade($primary, -0.22),
            'primary_soft' => self::mix($primary, '#ffffff', 0.9),
            'on_primary' => self::contrast($primary),
            'tagline' => $text('tagline', 120),
            'about' => $text('about', 1200),
            'announcement' => $text('announcement', 140),
            'whatsapp' => self::phone($config['whatsapp'] ?? ''),
            'phone' => self::phone($config['phone'] ?? ''),
            'instagram' => self::handle($config['instagram'] ?? ''),
            'facebook' => self::handle($config['facebook'] ?? ''),
            'tiktok' => self::handle($config['tiktok'] ?? ''),
            'shipping_policy' => $text('shipping_policy', 3000),
            'return_policy' => $text('return_policy', 3000),
            'privacy_policy' => $text('privacy_policy', 5000),
            'size_guide' => $text('size_guide', 2000),
            'home_sections' => array_values(array_filter((array) ($config['home_sections'] ?? []), 'is_string')),
            'contact_email' => filter_var($config['contact_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
            'meta_pixel' => preg_match('/^\d{8,20}$/', (string) ($config['meta_pixel'] ?? '')) ? (string) $config['meta_pixel'] : '',
            'tiktok_pixel' => preg_match('/^[A-Z0-9]{10,30}$/', (string) ($config['tiktok_pixel'] ?? '')) ? (string) $config['tiktok_pixel'] : '',
            'ga4_id' => preg_match('/^G-[A-Z0-9]{4,16}$/', (string) ($config['ga4_id'] ?? '')) ? (string) $config['ga4_id'] : '',
            'seo_title' => $text('seo_title', 70),
            'seo_description' => $text('seo_description', 160),
            'banner' => self::path($config['banner'] ?? ''),
            'layout' => in_array($config['layout'] ?? '', ['grid', 'large'], true) ? $config['layout'] : 'grid',
            'font' => isset(self::FONTS[$config['font'] ?? '']) ? $config['font'] : 'Tajawal',
            'buttons' => isset(self::BUTTONS[$config['buttons'] ?? '']) ? $config['buttons'] : 'rounded',
            'cards' => isset(self::CARDS[$config['cards'] ?? '']) ? $config['cards'] : 'clean',
            'mobile_cols' => in_array((int) ($config['mobile_cols'] ?? 2), [1, 2], true) ? (int) ($config['mobile_cols'] ?? 2) : 2,
            'order_form' => in_array($config['order_form'] ?? '', ['inline', 'checkout'], true) ? $config['order_form'] : 'inline',
            'show_trust' => (bool) ($config['show_trust'] ?? true),
            'show_reviews' => (bool) ($config['show_reviews'] ?? true),
            'show_categories' => (bool) ($config['show_categories'] ?? true),
            'slides' => array_values(array_filter(array_map(function ($slide) {
                $image = self::path(is_array($slide) ? ($slide['image'] ?? '') : '');
                if ($image === '') { return null; }
                $link = trim((string) ($slide['link'] ?? ''));
                return [
                    'image' => $image,
                    'title' => mb_substr(trim(strip_tags((string) ($slide['title'] ?? ''))), 0, 80),
                    'subtitle' => mb_substr(trim(strip_tags((string) ($slide['subtitle'] ?? ''))), 0, 140),
                    'link' => preg_match('#^(https://|/)#', $link) ? mb_substr($link, 0, 300) : '',
                ];
            }, array_slice((array) ($config['slides'] ?? []), 0, 5)))),
        ];
    }

    /** Display name of a store; the demo "default" site gets a readable Arabic name. */
    public static function name($site): string
    {
        $label = trim((string) $site->getLabel());
        if ($site->getCode() === 'default' && in_array(strtolower($label), ['', 'default'], true)) {
            return 'متجر موكب التجريبي';
        }
        return $label !== '' ? $label : $site->getCode();
    }

    public static function color($value): ?string
    {
        $value = strtolower(trim((string) $value));
        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : null;
    }

    public static function phone($value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : '';
    }

    /** International form for wa.me links: local 05X numbers are assumed Palestinian (+970). */
    public static function whatsappLink(string $digits, string $text = ''): string
    {
        if ($digits === '') { return ''; }
        $intl = str_starts_with($digits, '0') ? '970'.substr($digits, 1) : $digits;
        return 'https://wa.me/'.$intl.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    public static function handle($value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('#^https?://(www\.)?(instagram\.com|facebook\.com|fb\.com|tiktok\.com)/@?#i', '', $value);
        $value = ltrim(trim($value, '/'), '@');
        return preg_match('/^[A-Za-z0-9._-]{1,60}$/', $value) ? $value : '';
    }

    public static function path($value): string
    {
        $value = (string) $value;
        return preg_match('#^[0-9A-Za-z._/-]{1,255}$#', $value) && !str_contains($value, '..') ? $value : '';
    }

    public static function mediaUrl(string $path): string
    {
        if ($path === '') { return ''; }
        return preg_match('#^(https?:)?//#', $path) ? $path : url('aimeos/'.ltrim($path, '/'));
    }

    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    private static function hex(array $rgb): string
    {
        return '#'.implode('', array_map(fn ($c) => str_pad(dechex((int) max(0, min(255, round($c)))), 2, '0', STR_PAD_LEFT), $rgb));
    }

    public static function mix(string $a, string $b, float $weight): string
    {
        [$r1, $g1, $b1] = self::rgb($a); [$r2, $g2, $b2] = self::rgb($b);
        return self::hex([$r1 + ($r2 - $r1) * $weight, $g1 + ($g2 - $g1) * $weight, $b1 + ($b2 - $b1) * $weight]);
    }

    public static function shade(string $hex, float $amount): string
    {
        return $amount < 0 ? self::mix($hex, '#000000', -$amount) : self::mix($hex, '#ffffff', $amount);
    }

    /** White or near-black text, whichever has more contrast on the colour (WCAG luminance). */
    public static function contrast(string $hex): string
    {
        $lum = array_map(function ($c) { $c /= 255; return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4; }, self::rgb($hex));
        $l = 0.2126 * $lum[0] + 0.7152 * $lum[1] + 0.0722 * $lum[2];
        return (1.05 / ($l + 0.05)) >= (($l + 0.05) / 0.05) ? '#ffffff' : '#1c1a18';
    }
}
