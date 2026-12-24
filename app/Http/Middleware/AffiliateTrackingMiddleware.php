<?php

namespace App\Http\Middleware;

use App\Models\AffiliateProfile;
use App\Models\AffiliateVisit;
use App\Models\Product;
use App\Services\AffiliateCommissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class AffiliateTrackingMiddleware
{
    /**
     * Capture ?ref=KODE and 5 UTM params from any web URL, validate against active AffiliateProfile,
     * log debounced visits into affiliate_visits, and persist attribution in session + 30-day cookie.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookieMinutes = 60 * 24 * 30; // 30 days
        $hasSession = $request->hasSession();

        // 1. Capture all 5 UTM parameters whenever present in the URL query string
        $capturedUtms = [];
        foreach (AffiliateCommissionService::UTM_KEYS as $utmKey) {
            if ($request->filled($utmKey)) {
                $val = substr(trim((string) $request->query($utmKey)), 0, 250);
                if ($val !== '') {
                    $capturedUtms[$utmKey] = $val;
                    if ($hasSession) {
                        $request->session()->put(AffiliateCommissionService::UTM_SESSION_PREFIX . $utmKey, $val);
                        $request->session()->put($utmKey, $val);
                    }
                    Cookie::queue(AffiliateCommissionService::UTM_SESSION_PREFIX . $utmKey, $val, $cookieMinutes);
                }
            } elseif ($hasSession) {
                $sessionVal = $request->session()->get(AffiliateCommissionService::UTM_SESSION_PREFIX . $utmKey)
                    ?? $request->session()->get($utmKey);
                $capturedUtms[$utmKey] = is_string($sessionVal) && trim($sessionVal) !== '' ? trim($sessionVal) : null;
            } else {
                $capturedUtms[$utmKey] = null;
            }
        }

        // 2. Validate & persist active ?ref=KODE from affiliate_profiles
        if ($request->filled('ref') && Schema::hasTable('affiliate_profiles')) {
            $code = strtoupper(trim((string) $request->query('ref')));

            if ($code !== '') {
                $profile = AffiliateProfile::where('referral_code', $code)
                    ->where('status', 'active')
                    ->first();

                if ($profile) {
                    if ($hasSession) {
                        $request->session()->put(AffiliateCommissionService::SESSION_REF_KEY, $profile->referral_code);
                        $request->session()->put(AffiliateCommissionService::SESSION_PROFILE_ID_KEY, $profile->id);
                    }

                    Cookie::queue(AffiliateCommissionService::COOKIE_REF_KEY, $profile->referral_code, $cookieMinutes);
                    Cookie::queue(AffiliateCommissionService::COOKIE_PROFILE_ID_KEY, (string) $profile->id, $cookieMinutes);

                    // Resolve optional product ID if visiting a storefront product page
                    $productId = null;
                    $slug = $request->route('slug');
                    if (is_string($slug) && $slug !== '' && str_starts_with(trim($request->path(), '/'), 'products/')) {
                        $productId = Product::where('slug', $slug)->value('id');
                    }

                    // Debounce per profile + product for 30 minutes in the same session to avoid F5 inflation
                    $debounceKey = 'miqa_visit_debounced_' . $profile->id . '_' . ($productId ?? 0);
                    $lastLoggedAt = $hasSession ? (int) $request->session()->get($debounceKey, 0) : 0;

                    if (Schema::hasTable('affiliate_visits') && (now()->timestamp - $lastLoggedAt) >= 1800) {
                        AffiliateVisit::create([
                            'affiliate_profile_id' => $profile->id,
                            'referral_code' => $profile->referral_code,
                            'product_id' => $productId,
                            'ip_address' => $request->ip(),
                            'user_agent' => substr((string) $request->userAgent(), 0, 500),
                            'landing_url' => substr($request->fullUrl(), 0, 2000),
                            'utm_source' => $capturedUtms['utm_source'] ?? null,
                            'utm_medium' => $capturedUtms['utm_medium'] ?? null,
                            'utm_campaign' => $capturedUtms['utm_campaign'] ?? null,
                            'utm_content' => $capturedUtms['utm_content'] ?? null,
                            'utm_term' => $capturedUtms['utm_term'] ?? null,
                            'created_at' => now(),
                        ]);

                        if ($hasSession) {
                            $request->session()->put($debounceKey, now()->timestamp);
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}
