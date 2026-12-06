<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\SiteSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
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
        $isInternalStaff = $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'marketing', 'general_affair']);

        if (! $isOwner && ! $isInternalStaff) {
            abort(403, 'Anda tidak memiliki izin mengakses invoice pesanan ini.');
        }
    }

    /**
     * Render interactive Digital Invoice web page with print/download PDF button.
     */
    public function view(Order $order, SiteSettingService $settings): View
    {
        $this->authorizeOrderAccess($order);

        $order->load(['user', 'coupon', 'items.product', 'items.batch', 'items.productVariant', 'latestPaymentTransaction.paymentChannel']);

        return view('storefront.order-invoice', [
            'order' => $order,
            'brandName' => (string) $settings->get('brand_name', 'My MIQANS'),
            'brandTagline' => (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna (MIQA)"),
            'contactEmail' => (string) $settings->get('contact_email', 'info@miqa.web.id'),
            'contactWhatsapp' => (string) $settings->get('contact_whatsapp', '6281234567890'),
            'contactAddress' => (string) $settings->get('contact_address', 'Indonesia'),
        ]);
    }

    /**
     * Download official MIQA PDF Invoice for an Order (owner or authorized internal staff only).
     */
    public function show(Order $order, SiteSettingService $settings): Response
    {
        $this->authorizeOrderAccess($order);

        $order->load(['user', 'coupon', 'items.product', 'items.batch', 'items.productVariant', 'latestPaymentTransaction.paymentChannel']);

        $pdf = Pdf::loadView('pdf.order-invoice', [
            'order' => $order,
            'brandName' => (string) $settings->get('brand_name', 'My MIQANS'),
            'brandTagline' => (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna (MIQA)"),
            'contactEmail' => (string) $settings->get('contact_email', 'info@miqa.web.id'),
            'contactWhatsapp' => (string) $settings->get('contact_whatsapp', '6281234567890'),
            'contactAddress' => (string) $settings->get('contact_address', 'Indonesia'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$order->order_number}.pdf");
    }
}
