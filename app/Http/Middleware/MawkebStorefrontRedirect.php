<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Sends shoppers who reach Aimeos' generic catalogue/basket pages (old links, shared URLs)
 * to the MAWKEB storefront equivalents. Only GET requests are redirected; Aimeos APIs,
 * the confirmation page and admin routes are untouched.
 */
class MawkebStorefrontRedirect
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('GET')) {
            return $next($request);
        }
        if (!preg_match('#^([a-z]{2})/([A-Za-z0-9.\-]+)/shop/(.+)$#', $request->path(), $m)) {
            return $next($request);
        }
        [, $locale, $site, $rest] = $m;
        $base = url($locale.'/'.$site);
        if ($rest === 'basket' || str_starts_with($rest, 'checkout')) {
            return redirect($base.'/order', 301);
        }
        if ($rest === 'search') {
            $q = trim((string) $request->query('f_search', ''));
            return redirect($base.($q !== '' ? '?q='.rawurlencode(mb_substr($q, 0, 100)) : ''), 301);
        }
        if (preg_match('#^(?!confirm|count|pin|stock|suggest|search|basket|checkout)[^/]+/\d+/(\d+)$#u', $rest, $d)) {
            return redirect($base.'/product/'.$d[1], 301);
        }
        return $next($request);
    }
}
