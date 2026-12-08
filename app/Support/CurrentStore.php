<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Which store the merchant console is working on. Merchants and their team always work on
 * their own store (users.siteid). Platform admins pick a store from the platform console
 * ("manage store"); without a choice they work on their home store (the default store).
 */
final class CurrentStore
{
    public const SESSION = 'mawkeb_manage_site';

    public static function siteId($user): ?string
    {
        if ($user && $user->superuser) {
            $chosen = session(self::SESSION);
            if ($chosen && DB::table('mshop_locale_site')->where('siteid', $chosen)->exists()) {
                return (string) $chosen;
            }
        }
        return $user?->siteid !== null ? (string) $user->siteid : null;
    }

    public static function managing($user): bool
    {
        return $user && $user->superuser && session()->has(self::SESSION);
    }

    public static function site($user): ?object
    {
        $id = self::siteId($user);
        return $id === null ? null : DB::table('mshop_locale_site')->where('siteid', $id)->first();
    }
}
