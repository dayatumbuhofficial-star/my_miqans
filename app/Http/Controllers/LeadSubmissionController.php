<?php

namespace App\Http\Controllers;

use App\Models\AffiliateProfile;
use App\Models\Lead;
use App\Models\User;
use App\Services\AffiliateCommissionService;
use App\Services\Cart\HybridCartService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadSubmissionController extends Controller
{
    /**
     * Public endpoint POST /leads/submit for capturing leads from any CMS landing page or custom form.
     */
    public function submit(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'source_page_slug' => ['nullable', 'string', 'max:160'],
            'source_page_title' => ['nullable', 'string', 'max:200'],
            'form_name' => ['nullable', 'string', 'max:160'],
            'success_message' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'utm_source' => ['nullable', 'string', 'max:120'],
            'utm_medium' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:120'],
            'utm_content' => ['nullable', 'string', 'max:160'],
            'utm_term' => ['nullable', 'string', 'max:160'],
            'payload' => ['nullable', 'array'],
        ]);

        // Merge explicit payload array with any extra custom fields submitted in the form
        $reservedKeys = [
            '_token', '_method', 'name', 'email', 'phone',
            'source_page_slug', 'source_page_title', 'form_name', 'success_message',
            'notes', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'payload',
        ];
        $extraFields = collect($request->except($reservedKeys))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->all();

        $mergedPayload = array_merge(
            is_array($validated['payload'] ?? null) ? $validated['payload'] : [],
            $extraFields
        );

        $attribution = app(AffiliateCommissionService::class)->resolveAttributionFromRequest($request);

        $lead = Lead::create([
            'affiliate_profile_id' => $attribution['affiliate_profile_id'],
            'referral_code' => $attribution['referral_code'],
            'source_page_slug' => $validated['source_page_slug'] ?? null,
            'source_page_title' => $validated['source_page_title'] ?? null,
            'form_name' => filled($validated['form_name'] ?? null) ? trim((string) $validated['form_name']) : 'Form Umum',
            'name' => trim((string) $validated['name']),
            'email' => filled($validated['email'] ?? null) ? strtolower(trim((string) $validated['email'])) : null,
            'phone' => filled($validated['phone'] ?? null) ? PhoneNormalizer::normalize((string) $validated['phone']) : null,
            'payload' => $mergedPayload !== [] ? $mergedPayload : null,
            'status' => 'new',
            'notes' => $validated['notes'] ?? null,
            'utm_source' => $validated['utm_source'] ?? $attribution['utm_source'],
            'utm_medium' => $validated['utm_medium'] ?? $attribution['utm_medium'],
            'utm_campaign' => $validated['utm_campaign'] ?? $attribution['utm_campaign'],
            'utm_content' => $validated['utm_content'] ?? $attribution['utm_content'],
            'utm_term' => $validated['utm_term'] ?? $attribution['utm_term'],
        ]);

        $successMsg = filled($validated['success_message'] ?? null)
            ? trim((string) $validated['success_message'])
            : 'Terima kasih! Data Anda telah kami terima dan tim MIQA akan segera menghubungi Anda.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'lead_id' => $lead->id,
                'message' => $successMsg,
            ], 201);
        }

        return back()->with('cms_lead_success', $successMsg)->with('success', $successMsg);
    }

    /**
     * Public endpoint POST /affiliate/register-cms for CMS Affiliate Registration widget.
     * Registers or updates the applicant in Daftar Affiliate (status: pending) AND logs a record in Leads Umum.
     */
    public function submitAffiliateRegistration(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'social_media' => ['nullable', 'string', 'max:255'],
            'promotion_channel' => ['nullable', 'string', 'max:255'],
            'bank_info' => ['nullable', 'string', 'max:255'],
            'motivation' => ['nullable', 'string', 'max:2000'],
            'source_page_slug' => ['nullable', 'string', 'max:160'],
            'source_page_title' => ['nullable', 'string', 'max:200'],
            'success_message' => ['nullable', 'string', 'max:500'],
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $normalizedPhone = PhoneNormalizer::normalize((string) $validated['phone']);

        /** @var User|null $user */
        $user = Auth::user() ?: User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => trim((string) $validated['name']),
                'email' => $email,
                'phone' => $normalizedPhone ?: trim((string) $validated['phone']),
                'password' => Hash::make(Str::random(24)),
                'affiliate_code' => $this->generateUniqueAffiliateCode($validated['name']),
                'affiliate_status' => 'pending',
            ]);

            if (method_exists($user, 'assignRole')) {
                try {
                    $user->assignRole('miqans');
                } catch (\Throwable) {
                    // Role table may not have seeded role in minimal tests
                }
            }
        } else {
            $updates = [];
            if (blank($user->affiliate_code)) {
                $updates['affiliate_code'] = $this->generateUniqueAffiliateCode($user->name ?: $validated['name']);
            }
            if (blank($user->phone) && filled($normalizedPhone)) {
                $updates['phone'] = $normalizedPhone;
            }
            if ($user->affiliate_status !== 'active') {
                $updates['affiliate_status'] = 'pending';
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        }

        $payload = array_filter([
            'user_id' => $user->id,
            'affiliate_code' => $user->affiliate_code,
            'affiliate_status' => $user->affiliate_status,
            'social_media' => $validated['social_media'] ?? null,
            'promotion_channel' => $validated['promotion_channel'] ?? null,
            'bank_info' => $validated['bank_info'] ?? null,
            'motivation' => $validated['motivation'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $attribution = app(AffiliateCommissionService::class)->resolveAttributionFromRequest($request);

        if (Schema::hasTable('affiliate_profiles')) {
            AffiliateProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => trim((string) $validated['name']),
                    'email' => $email,
                    'phone' => $normalizedPhone ?: trim((string) $validated['phone']),
                    'channel_type' => 'user_affiliate',
                    'is_manual' => false,
                    'referral_code' => $user->affiliate_code ?: AffiliateProfile::generateUniqueCode($validated['name']),
                    'status' => $user->affiliate_status === 'active' ? 'active' : 'pending',
                    'social_media_accounts' => array_filter([
                        'instagram' => $validated['social_media'] ?? null,
                        'other' => $validated['promotion_channel'] ?? null,
                    ]),
                    'notes' => $validated['motivation'] ?? null,
                ]
            );
        }

        $lead = Lead::create([
            'affiliate_profile_id' => $attribution['affiliate_profile_id'],
            'referral_code' => $attribution['referral_code'],
            'source_page_slug' => $validated['source_page_slug'] ?? null,
            'source_page_title' => $validated['source_page_title'] ?? null,
            'form_name' => 'Pendaftaran Affiliate',
            'name' => trim((string) $validated['name']),
            'email' => $email,
            'phone' => $normalizedPhone ?: trim((string) $validated['phone']),
            'payload' => $payload,
            'status' => 'new',
            'notes' => $validated['motivation'] ?? null,
            'utm_source' => $attribution['utm_source'],
            'utm_medium' => $attribution['utm_medium'],
            'utm_campaign' => $attribution['utm_campaign'],
            'utm_content' => $attribution['utm_content'],
            'utm_term' => $attribution['utm_term'],
        ]);

        $successMsg = filled($validated['success_message'] ?? null)
            ? trim((string) $validated['success_message'])
            : 'Pendaftaran Affiliate Anda berhasil dikirim (status Pending) dan sedang menunggu persetujuan Admin.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'user_id' => $user->id,
                'affiliate_status' => $user->affiliate_status,
                'affiliate_code' => $user->affiliate_code,
                'lead_id' => $lead->id,
                'message' => $successMsg,
            ], 201);
        }

        return back()->with('cms_affiliate_success', $successMsg)->with('success', $successMsg);
    }

    protected function generateUniqueAffiliateCode(string $name): string
    {
        $base = strtoupper(Str::slug(Str::limit($name, 8, ''), ''));
        $base = $base !== '' ? $base : 'MIQA';

        do {
            $code = 'AFF-' . $base . '-' . strtoupper(Str::random(4));
        } while (User::where('affiliate_code', $code)->exists());

        return $code;
    }

    /**
     * Export leads to CSV for authorized Marketing & Admin staff.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing']), 403);

        $leads = Lead::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('source_page_slug'), fn ($q) => $q->where('source_page_slug', $request->query('source_page_slug')))
            ->orderByDesc('id')
            ->get();

        $filename = 'leads-umum-miqans-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($leads): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Tanggal', 'Halaman Asal', 'Nama Form', 'Nama', 'Email', 'WhatsApp', 'Status', 'UTM Source', 'UTM Campaign', 'Catatan', 'Payload']);

            foreach ($leads as $lead) {
                fputcsv($out, [
                    $lead->id,
                    $lead->created_at?->format('Y-m-d H:i:s'),
                    $lead->source_page_title ?: ($lead->source_page_slug ?: '-'),
                    $lead->form_name,
                    $lead->name,
                    $lead->email,
                    $lead->phone,
                    $lead->status,
                    $lead->utm_source,
                    $lead->utm_campaign,
                    $lead->notes,
                    $lead->payload ? json_encode($lead->payload, JSON_UNESCAPED_UNICODE) : '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
