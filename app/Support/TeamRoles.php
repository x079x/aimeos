<?php
namespace App\Support;

/**
 * Merchant team roles and their permissions. The only place that maps roles to rights;
 * routes check permissions through the `mawkeb.can` middleware, views through can().
 * A NULL role means the store owner (every merchant that existed before teams).
 */
final class TeamRoles
{
    public const OWNER = 'owner';

    /** Permission => Arabic label (shown on the team page). */
    public const PERMISSIONS = [
        'orders.view' => 'عرض الطلبات',
        'orders.manage' => 'تعديل الطلبات والشحن',
        'products.view' => 'عرض المنتجات',
        'products.manage' => 'إضافة وتعديل المنتجات والأقسام والتقييمات',
        'design' => 'تصميم المتجر',
        'marketing' => 'الكوبونات والسلات المتروكة',
        'settings' => 'إعدادات المتجر والتوصيل والدفع',
        'reports' => 'الإحصائيات وقيمة المبيعات',
        'team' => 'إدارة الفريق',
    ];

    /** Role => [Arabic label, short description, permissions]. */
    public const ROLES = [
        'owner' => ['صاحب المتجر', 'كل الصلاحيات، ولا يمكن حذفه.', ['*']],
        'manager' => ['مدير', 'كل شيء ما عدا إدارة الفريق.', ['orders.view', 'orders.manage', 'products.view', 'products.manage', 'design', 'marketing', 'settings', 'reports']],
        'orders' => ['موظف طلبات', 'يتابع الطلبات ويحدّث حالتها ويجهّز الشحن.', ['orders.view', 'orders.manage', 'products.view']],
        'products' => ['موظف منتجات', 'يضيف المنتجات ويعدّلها ويدير الأقسام والتقييمات.', ['products.view', 'products.manage']],
        'viewer' => ['مشاهد', 'يشاهد الطلبات والمنتجات بدون تعديل.', ['orders.view', 'products.view']],
    ];

    /** Roles an owner may hand out. */
    public static function assignable(): array
    {
        return array_diff_key(self::ROLES, [self::OWNER => true]);
    }

    public static function role($user): string
    {
        $role = $user->mawkeb_role ?? null;
        return $role && isset(self::ROLES[$role]) ? $role : self::OWNER;
    }

    public static function can($user, string $permission): bool
    {
        if (!$user || !empty($user->mawkeb_disabled_at)) {
            return false;
        }
        $perms = self::ROLES[self::role($user)][2];
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public static function label($user): string
    {
        return self::ROLES[self::role($user)][0];
    }
}
