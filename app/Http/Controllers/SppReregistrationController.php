<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SppReregistrationController extends Controller
{
    /**
     * Lookup unpaid/overdue SPP billing invoices by NIM, WhatsApp phone, or Email (or logged-in user).
     */
    public function lookupSpp(Request $request): JsonResponse
    {
        $identifier = trim((string) $request->input('identifier', ''));

        /** @var User|null $user */
        $user = null;

        if ($identifier === '' && Auth::check()) {
            $user = Auth::user();
        } elseif ($identifier !== '') {
            $normalizedPhone = PhoneNormalizer::normalize($identifier);
            $lowerIdentifier = strtolower($identifier);

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$lowerIdentifier])
                ->orWhereRaw('LOWER(nim) = ?', [$lowerIdentifier])
                ->when(filled($normalizedPhone), function ($q) use ($normalizedPhone, $identifier): void {
                    $q->orWhere('phone', $normalizedPhone)
                        ->orWhere('phone', $identifier);
                })
                ->first();
        }

        if (! $user) {
            return response()->json([
                'found' => false,
                'message' => 'Data peserta tidak ditemukan. Periksa kembali NIM, No. WhatsApp, atau Email Anda.',
                'invoices' => [],
            ]);
        }

        $invoices = BillingInvoice::with(['enrollment.product', 'enrollment.batch'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->orderBy('due_date', 'asc')
            ->get()
            ->map(fn (BillingInvoice $inv): array => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'program' => $inv->enrollment?->product?->name ?? 'Program MIQA',
                'batch' => $inv->enrollment?->batch?->name ?? '-',
                'month_number' => $inv->month_number,
                'due_date' => $inv->due_date?->format('d M Y') ?? '-',
                'amount' => (float) $inv->amount,
                'amount_formatted' => 'Rp ' . number_format((float) $inv->amount, 0, ',', '.'),
                'status' => $inv->status,
                'pay_url' => route('billing.pay', $inv),
            ])
            ->values();

        return response()->json([
            'found' => true,
            'student_name' => $user->name,
            'student_nim' => $user->nim,
            'invoices' => $invoices,
            'message' => $invoices->isEmpty()
                ? 'Alhamdulillah, tidak ada tagihan Biaya Pendidikan yang belum lunas saat ini.'
                : 'Ditemukan ' . $invoices->count() . ' tagihan Biaya Pendidikan yang menunggu pembayaran.',
        ]);
    }

    /**
     * Submit quick re-registration from CMS widget -> stores Lead and optionally redirects to product/checkout.
     */
    public function submitReregistration(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160'],
            'nim' => ['nullable', 'string', 'max:60'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'source_page_slug' => ['nullable', 'string', 'max:160'],
            'source_page_title' => ['nullable', 'string', 'max:200'],
            'go_to_product' => ['nullable', 'boolean'],
        ]);

        $batch = filled($validated['batch_id'] ?? null) ? Batch::with('product')->find((int) $validated['batch_id']) : null;
        $product = filled($validated['product_id'] ?? null)
            ? Product::find((int) $validated['product_id'])
            : $batch?->product;

        $lead = Lead::create([
            'source_page_slug' => $validated['source_page_slug'] ?? null,
            'source_page_title' => $validated['source_page_title'] ?? 'Pendaftaran Ulang',
            'form_name' => 'Pendaftaran Ulang',
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'phone' => PhoneNormalizer::normalize((string) $validated['phone']) ?: trim((string) $validated['phone']),
            'payload' => array_filter([
                'nim' => $validated['nim'] ?? null,
                'batch_id' => $batch?->id,
                'batch_name' => $batch?->name,
                'product_id' => $product?->id,
                'product_name' => $product?->name,
            ], fn ($v) => $v !== null && $v !== ''),
            'status' => 'new',
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'lead_id' => $lead->id,
                'product_url' => $product ? route('storefront.show', $product->slug) : null,
                'message' => 'Data pendaftaran ulang berhasil dikirim!',
            ], 201);
        }

        if ($product && (bool) ($validated['go_to_product'] ?? false)) {
            return redirect()->route('storefront.show', $product->slug)
                ->with('success', 'Data pendaftaran ulang Anda tercatat! Silakan lanjutkan checkout program di bawah ini.');
        }

        return back()->with('cms_rereg_success', 'Terima kasih! Data pendaftaran ulang Anda telah kami terima dan tim MIQA akan segera menindaklanjuti.');
    }
}
