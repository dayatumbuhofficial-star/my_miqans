<?php

namespace App\Http\Controllers;

use App\Models\NotificationCampaignRecipient;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PushNotificationController extends Controller
{
    /**
     * Track email / notification open via 1x1 transparent GIF pixel (/n/open/{token}).
     */
    public function trackOpen(string $token): Response
    {
        $recipient = NotificationCampaignRecipient::with('campaign')
            ->where('tracking_token', $token)
            ->first();

        if ($recipient && $recipient->read_at === null) {
            $recipient->update(['read_at' => now()]);
            $recipient->campaign?->refreshAnalyticsCounts();
        }

        // 1x1 transparent GIF binary
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Track CTA click (/n/click/{token}), mark read_at + clicked_at, and redirect to destination URL.
     */
    public function trackClick(string $token): RedirectResponse
    {
        $recipient = NotificationCampaignRecipient::with('campaign')
            ->where('tracking_token', $token)
            ->first();

        $targetUrl = url('/miqans');

        if ($recipient) {
            $updates = [];
            if ($recipient->read_at === null) {
                $updates['read_at'] = now();
            }
            if ($recipient->clicked_at === null) {
                $updates['clicked_at'] = now();
            }
            if ($updates !== []) {
                $recipient->update($updates);
                $recipient->campaign?->refreshAnalyticsCounts();
            }

            $ctaUrl = $recipient->campaign?->cta_url;
            if (filled($ctaUrl)) {
                $targetUrl = str_starts_with($ctaUrl, 'http://') || str_starts_with($ctaUrl, 'https://')
                    ? $ctaUrl
                    : url($ctaUrl);
            }
        }

        return redirect()->away($targetUrl);
    }

    /**
     * Save or update a browser/smartphone Web Push subscription for the authenticated user.
     */
    public function storeSubscription(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
            'public_key' => ['nullable', 'string', 'max:255'],
            'auth_token' => ['nullable', 'string', 'max:255'],
        ]);

        $subscription = PushSubscription::updateOrCreate(
            [
                'user_id' => $user->id,
                'endpoint' => $validated['endpoint'],
            ],
            [
                'public_key' => $validated['public_key'] ?? null,
                'auth_token' => $validated['auth_token'] ?? null,
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]
        );

        return response()->json([
            'status' => 'ok',
            'subscription_id' => $subscription->id,
            'message' => 'Notifikasi HP/Browser berhasil diaktifkan.',
        ], 201);
    }
}
