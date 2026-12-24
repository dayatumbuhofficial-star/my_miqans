<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\SiteSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class OrderInvoiceController extends Controller
{
    /**
     * Ensure current user owns the order or is authorized internal staff.
     */
    protected function authorizeOrderAccess(Order $order): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        $isOwner = (int) $order->user_id === (int) $user->id;
        $isInternalStaff = $user->hasAnyRole([
            'super_admin',
            'admin_internal',
            'admin',
            'manager',
            'tim_leader',
            'team_leader',
            'finance',
            'marketing',
            'cs',
            'crm',
            'sales',
            'general_affair',
        ]);

        if (! $isOwner && ! $isInternalStaff) {
            abort(403, 'Anda tidak memiliki izin mengakses invoice pesanan ini.');
        }
    }

    /**
     * Shared view data for both Digital Invoice web & PDF views.
     *
     * @return array<string, mixed>
     */
    protected function buildInvoiceViewData(Order $order, SiteSettingService $settings): array
    {
        $order->load([
            'user.crmPic',
            'referrer',
            'coupon',
            'items.product',
            'items.batch',
            'items.productVariant',
            'latestPaymentTransaction.paymentChannel',
            'latestPaymentTransaction.paymentGateway',
            'financeVerifier',
        ]);

        $tx = $order->latestPaymentTransaction;
        $isManual = $order->isManualPayment();
        $isPaid = $order->payment_status === 'paid';
        $verifierName = $order->financeVerifier?->name ?? $tx?->verifier?->name;

        if ($isPaid) {
            $verificationBadge = $isManual
                ? ('Terverifikasi Finance' . ($verifierName ? " ({$verifierName})" : ''))
                : 'Otomatis Payment Gateway';
        } else {
            $verificationBadge = $isManual
                ? 'Manual • Menunggu Verifikasi Finance'
                : 'Menunggu Konfirmasi Payment Gateway';
        }

        $canRenderRasterImages = extension_loaded('gd');

        return [
            'order' => $order,
            'brandName' => (string) $settings->get('brand_name', 'My MIQANS'),
            'brandTagline' => (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna (MIQA)"),
            'contactEmail' => (string) $settings->get('contact_email', 'info@miqa.web.id'),
            'contactWhatsapp' => (string) $settings->get('contact_whatsapp', '6281234567890'),
            'contactAddress' => (string) $settings->get('contact_address', 'Indonesia'),
            'logoWhiteUrl' => $settings->logoWhiteUrl(),
            'canRenderRasterImages' => $canRenderRasterImages,
            'logoDataUri' => $canRenderRasterImages ? $this->resolveLogoDataUri($settings) : null,
            'isManualPayment' => $isManual,
            'verificationBadge' => $verificationBadge,
            'paymentMethodName' => $tx?->paymentChannel?->name
                ?: ($tx?->paymentGateway?->name ?: 'Transfer Manual'),
        ];
    }

    protected function resolveLogoDataUri(SiteSettingService $settings): ?string
    {
        $candidates = [];

        foreach (['brand_logo_white', 'brand_logo'] as $key) {
            $val = $settings->get($key);
            if (is_string($val) && filled($val) && ! str_starts_with($val, 'http')) {
                $path = Storage::disk('public')->path(ltrim($val, '/'));
                if (is_file($path)) {
                    $candidates[] = $path;
                }
            }
        }

        $fallback = public_path('images/logo-miqa.png');
        if (is_file($fallback)) {
            $candidates[] = $fallback;
        }

        foreach ($candidates as $filePath) {
            $raw = @file_get_contents($filePath);
            if ($raw === false || $raw === '') {
                continue;
            }
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'svg' => 'image/svg+xml',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                default => 'image/png',
            };

            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }

        return null;
    }

    /**
     * Render interactive Digital Invoice web page with print/download PDF button.
     */
    public function view(Order $order, SiteSettingService $settings): View
    {
        $this->authorizeOrderAccess($order);

        return view('storefront.order-invoice', $this->buildInvoiceViewData($order, $settings));
    }

    /**
     * Download official MIQA PDF Invoice for an Order (owner or authorized internal staff only).
     */
    public function show(Order $order, SiteSettingService $settings): Response
    {
        $this->authorizeOrderAccess($order);

        $pdf = Pdf::loadView('pdf.order-invoice', $this->buildInvoiceViewData($order, $settings))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$order->order_number}.pdf");
    }
}
