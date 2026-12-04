<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AffiliateCommissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class AffiliateTrackingMiddleware
{
    /**
     * Capture ?ref=KODE from any web URL and persist it in session + 30-day cookie.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->filled('ref') && Schema::hasColumn('users', 'affiliate_code')) {
            $code = strtoupper(trim((string) $request->query('ref')));

            if ($code !== '' && User::where('affiliate_code', $code)->exists()) {
                $request->session()->put(AffiliateCommissionService::SESSION_REF_KEY, $code);
                Cookie::queue(
                    AffiliateCommissionService::COOKIE_REF_KEY,
                    $code,
                    60 * 24 * 30 // 30 days
                );
            }
        }

        return $next($request);
    }
}
