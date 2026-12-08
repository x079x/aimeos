<?php
namespace App\Http\Middleware;

use App\Support\TeamRoles;
use Closure;
use Illuminate\Http\Request;

/** Route guard for merchant team permissions: ->middleware('mawkeb.can:orders.manage'). */
class MawkebCan
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        if ($user && !empty($user->mawkeb_disabled_at)) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            abort(403, 'تم إيقاف هذا الحساب من قبل صاحب المتجر.');
        }
        foreach ($permissions as $permission) {
            if (!TeamRoles::can($user, $permission)) {
                if ($request->expectsJson()) {
                    abort(403);
                }
                return redirect()->route('mawkeb.dashboard')->with('denied', 'ليس لديك صلاحية لفتح هذه الصفحة. تواصل مع صاحب المتجر.');
            }
        }
        return $next($request);
    }
}
