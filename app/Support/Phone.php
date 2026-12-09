<?php
namespace App\Support;

/**
 * Customer mobile numbers for Palestine / the 48 interior. Cash on delivery needs a reachable
 * mobile, so only mobile numbers are accepted. Shoppers type the local form only (local());
 * normalize() also understands +970 / +972 for numbers stored elsewhere (merchant input, history).
 * Pure functions (no framework), covered by deploy/check-phone.php.
 */
final class Phone
{
    private const DIGITS = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];

    /** Normalised "05XXXXXXXX", or null when it is not a plausible mobile number. */
    public static function normalize(?string $raw): ?string
    {
        $n = strtr(trim((string) $raw), self::DIGITS);
        $n = preg_replace('/[\s\-().]+/', '', $n);
        if (preg_match('/^(?:\+|00)(970|972)(5\d{8})$/', $n, $m)) {
            $n = '0'.$m[2];
        } elseif (preg_match('/^(970|972)(5\d{8})$/', $n, $m)) {
            $n = '0'.$m[2];
        } elseif (preg_match('/^5\d{8}$/', $n)) {
            $n = '0'.$n;
        }
        if (!preg_match('/^05\d{8}$/', $n)) {
            return null;
        }
        // Obvious junk: the 7 digits after the prefix are all the same (0500000000, 0599999999).
        $tail = substr($n, 3);
        if (preg_match('/^(\d)\1{6}$/', $tail)) {
            return null;
        }
        return $n;
    }

    /**
     * Customer input: the local mobile number only, 05XXXXXXXX (10 digits). Spaces, dashes and
     * Arabic-Indic digits are tolerated; +970 / +972 / 00 prefixes are not (owner decision).
     */
    public static function local(?string $raw): ?string
    {
        $n = preg_replace('/[\s\-().]+/', '', strtr(trim((string) $raw), self::DIGITS));
        return preg_match('/^05\d{8}$/', $n) ? self::normalize($n) : null;
    }

    /** International digits for wa.me links: 059/056 are Palestinian (970), other 05x Israeli (972). */
    public static function international(?string $raw): ?string
    {
        $n = self::normalize($raw);
        if ($n === null) {
            $d = preg_replace('/\D+/', '', strtr((string) $raw, self::DIGITS));
            return strlen($d) >= 9 ? $d : null;
        }
        return (in_array(substr($n, 0, 3), ['059', '056'], true) ? '970' : '972').substr($n, 1);
    }
}
