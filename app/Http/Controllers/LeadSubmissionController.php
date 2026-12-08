<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\Cart\HybridCartService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'notes' => ['nullable', 'string', 'max:5000'],
            'utm_source' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:120'],
            'payload' => ['nullable', 'array'],
        ]);

        // Merge explicit payload array with any extra custom fields submitted in the form
        $reservedKeys = [
            '_token', '_method', 'name', 'email', 'phone',
            'source_page_slug', 'source_page_title', 'form_name',
            'notes', 'utm_source', 'utm_campaign', 'payload',
        ];
        $extraFields = collect($request->except($reservedKeys))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->all();

        $mergedPayload = array_merge(
            is_array($validated['payload'] ?? null) ? $validated['payload'] : [],
            $extraFields
        );

        $lead = Lead::create([
            'source_page_slug' => $validated['source_page_slug'] ?? null,
            'source_page_title' => $validated['source_page_title'] ?? null,
            'form_name' => filled($validated['form_name'] ?? null) ? trim((string) $validated['form_name']) : 'Form Umum',
            'name' => trim((string) $validated['name']),
            'email' => filled($validated['email'] ?? null) ? strtolower(trim((string) $validated['email'])) : null,
            'phone' => filled($validated['phone'] ?? null) ? PhoneNormalizer::normalize((string) $validated['phone']) : null,
            'payload' => $mergedPayload !== [] ? $mergedPayload : null,
            'status' => 'new',
            'notes' => $validated['notes'] ?? null,
            'utm_source' => $validated['utm_source'] ?? session(HybridCartService::SESSION_UTM_SOURCE_KEY),
            'utm_campaign' => $validated['utm_campaign'] ?? session(HybridCartService::SESSION_UTM_CAMPAIGN_KEY),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'lead_id' => $lead->id,
                'message' => 'Terima kasih! Data Anda telah kami terima.',
            ], 201);
        }

        return back()->with('success', 'Terima kasih! Data Anda telah kami terima dan tim MIQA akan segera menghubungi Anda.');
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
