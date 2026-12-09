<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Creates and deletes merchant stores (Aimeos site + locale + owner account in the admin group).
 *
 * Accounts are created by the MAWKEB team, who hand the password to the merchant directly,
 * so the owner account is created already verified (decision of the platform owner,
 * 2026-12-08: no e-mail flows; onboarding is manual).
 */
final class StoreProvisioner
{
    public const RESERVED = ['default', 'admin', 'merchant', 'api', 'www', 'mail', 'shop', 'team', 'platform'];

    public static function codeRules(): array
    {
        return ['required', 'string', 'min:3', 'max:50', 'unique:mshop_locale_site,code', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'not_in:'.implode(',', self::RESERVED)];
    }

    private static function context(?string $code = null)
    {
        $context = app('aimeos.context')->get(false);
        $context->setI18n(app('aimeos.i18n')->get(['ar', 'en']));
        if ($code !== null) {
            $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($code, 'ar', 'ILS'));
        }
        return $context;
    }

    /** @return array{site: object, user: User} */
    public static function create(string $storeName, string $code, string $ownerName, string $email, string $password, ?string $mobile = null): array
    {
        $siteItemId = null;
        $user = null;
        try {
            $context = self::context('default');
            $manager = \Aimeos\MShop::create($context, 'locale/site');
            $root = $manager->find('default');
            $site = $manager->insert($manager->create()->setCode($code)->setLabel(strip_tags($storeName))->setStatus(1), $root->getId());
            $siteItemId = (string) $site->getId();

            \Aimeos\Setup::use(new \Aimeos\Bootstrap())->context($context)->verbose('')->up($code);

            $siteId = $site->getSiteId();
            $locale = \Aimeos\MShop::create($context, 'locale');
            $context->setLocale($locale->create()->setSiteId($siteId));
            $target = null;
            foreach ($locale->search($locale->filter()->add('locale.siteid', '==', $siteId)) as $item) {
                if ($item->getLanguageId() === 'ar' && $item->getCurrencyId() === 'ILS') { $target = $item; break; }
            }
            $locale->save(($target ?? $locale->create())->setSiteId($siteId)->setLanguageId('ar')->setCurrencyId('ILS')->setStatus(1)->setPosition(0));

            $user = User::create(['name' => strip_tags($ownerName), 'email' => strtolower(trim($email)), 'password' => Hash::make($password), 'siteid' => $siteId]);
            $user->forceFill(['email_verified_at' => now(), 'mobile' => preg_replace('/[^0-9+]/', '', (string) $mobile)])->save();

            self::linkAdminGroup($user, $code);
            DeliveryZones::ensureDefaults(self::context($code), $siteId);
        } catch (\Throwable $e) {
            if ($user) { self::deleteUser($user->id); }
            if ($siteItemId) {
                try { \Aimeos\MShop::create(self::context('default'), 'locale/site')->delete($siteItemId); } catch (\Throwable $ignored) { report($ignored); }
            }
            throw $e;
        }
        return ['site' => DB::table('mshop_locale_site')->where('id', $siteItemId)->first(), 'user' => $user];
    }

    /** Puts an account into the store's Aimeos admin group (required by the merchant console). */
    public static function linkAdminGroup(User $user, string $code): void
    {
        $context = self::context($code);
        $group = \Aimeos\MShop::create($context, 'group')->find(config('app.shop_permission', 'admin'));
        $customers = \Aimeos\MShop::create($context, 'customer');
        $customers->save($customers->get($user->id, ['group'])->setGroups([$group->getId()]));
    }

    public static function deleteUser(int|string $id): void
    {
        DB::table('sessions')->where('user_id', $id)->delete();
        foreach (['users_list', 'users_address', 'users_property'] as $table) {
            if (Schema::hasTable($table)) { DB::table($table)->where('parentid', $id)->delete(); }
        }
        DB::table('users')->where('id', $id)->delete();
    }

    /**
     * Permanently deletes a store: the Aimeos site with all its data (products, orders, media
     * records), its accounts, and MAWKEB rows keyed by its site ID. Platform admins whose home
     * store this was are moved to $fallbackSiteId instead of being deleted.
     */
    public static function delete(object $site, ?string $fallbackSiteId): array
    {
        $siteId = (string) $site->siteid;
        $counts = ['users' => 0, 'orders' => DB::table('mshop_order')->where('siteid', $siteId)->count()];
        foreach (DB::table('users')->where('siteid', $siteId)->get(['id', 'superuser']) as $u) {
            if ($u->superuser) {
                DB::table('users')->where('id', $u->id)->update(['siteid' => $fallbackSiteId]);
                continue;
            }
            self::deleteUser($u->id);
            $counts['users']++;
        }
        foreach (['mawkeb_order_notes', 'mawkeb_invitations'] as $table) {
            if (Schema::hasTable($table)) { DB::table($table)->where('siteid', $siteId)->delete(); }
        }
        if (Schema::hasTable('mawkeb_shipments')) {
            $ids = DB::table('mawkeb_shipments')->where('siteid', $siteId)->pluck('id');
            if (Schema::hasTable('mawkeb_shipment_events')) { DB::table('mawkeb_shipment_events')->whereIn('shipment_id', $ids)->delete(); }
            DB::table('mawkeb_shipments')->whereIn('id', $ids)->delete();
        }
        $context = self::context('default');
        \Aimeos\MShop::create($context, 'locale/site')->delete((string) $site->id);
        $context->cache()->deleteByTags(['locale', 'site']);
        return $counts;
    }
}
