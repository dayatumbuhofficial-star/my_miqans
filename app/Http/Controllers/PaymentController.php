<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Show payment method selection page for a monthly SPP BillingInvoice (/billing/{invoice}/pay).
     */
    public function showBillingPay(BillingInvoice $invoice): View|RedirectResponse
    {
        $invoice->load(['user', 'enrollment.product', 'enrollment.batch', 'latestPaymentTransaction']);

        if ($invoice->status === 'paid') {
            $tx = $invoice->latestPaymentTransaction;
            if ($tx) {
                return redirect()
                    ->route('payment.status', ['reference_code' => $tx->reference_code])
                    ->with('success', 'Tagihan Biaya Pendidikan ini sudah lunas.');
            }
        }

        $activeChannels = PaymentChannel::with('paymentGateway')
            ->where('is_active', true)
            ->whereHas('paymentGateway', fn ($q) => $q->where('is_active', true))
            ->get();

        return view('storefront.billing-pay', [
            'invoice' => $invoice,
            'automaticChannels' => $activeChannels->where('is_manual', false)->values(),
            'manualChannels' => $activeChannels->where('is_manual', true)->values(),
        ]);
    }

    /**
     * Initiate a PaymentTransaction for a BillingInvoice and redirect to the gateway simulator or manual transfer page.
     */
    public function processBillingPay(
        Request $request,
        BillingInvoice $invoice,
        PaymentGatewayManager $gatewayManager
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_channel_id' => ['required', 'integer', 'exists:payment_channels,id'],
        ]);

        if ($invoice->status === 'paid') {
            return redirect()->to('/miqans');
        }

        $channel = PaymentChannel::with('paymentGateway')
            ->where('id', $validated['payment_channel_id'])
            ->where('is_active', true)
            ->whereHas('paymentGateway', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();

        $transaction = $gatewayManager->createTransaction(
            payable: $invoice,
            channel: $channel,
            amount: (float) $invoice->amount
        );

        return redirect()->to($transaction->payment_url);
    }

    /**
     * Show internal sandbox payment simulator page for automatic gateways (Midtrans / iPaymu).
     */
    public function showSimulation(string $referenceCode): View
    {
        $transaction = PaymentTransaction::with([
            'payable',
            'paymentGateway',
            'paymentChannel',
        ])
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        $payable = $transaction->payable;

        return view('storefront.payment-simulate', [
            'transaction' => $transaction,
            'order' => $payable instanceof Order
                ? $payable->load('items.product', 'items.productVariant', 'items.batch')
                : null,
            'billingInvoice' => $payable instanceof BillingInvoice
                ? $payable->load('enrollment.product', 'enrollment.batch', 'user')
                : null,
        ]);
    }

    /**
     * Handle simulated payment outcome (Paid or Expired).
     */
    public function processSimulation(
        Request $request,
        string $referenceCode,
        OrderFulfillmentService $fulfillmentService
    ): RedirectResponse {
        $validated = $request->validate([
            'action' => ['required', 'in:paid,expired'],
        ]);

        $transaction = PaymentTransaction::with('payable')
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        if ($validated['action'] === 'paid') {
            $fulfillmentService->markAsPaid($transaction);

            return redirect()
                ->route('payment.status', ['reference_code' => $transaction->reference_code])
                ->with('success', 'Pembayaran berhasil disimulasikan LUNAS!');
        }

        $fulfillmentService->markAsExpired($transaction);

        return redirect()
            ->route('payment.status', ['reference_code' => $transaction->reference_code])
            ->with('error', 'Transaksi pembayaran telah disimulasikan EXPIRED.');
    }

    /**
     * Show manual bank transfer & static QRIS instruction page with proof upload form.
     */
    public function showManual(string $referenceCode): View
    {
        $transaction = PaymentTransaction::with([
            'payable',
            'paymentGateway',
            'paymentChannel',
            'verifier',
        ])
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        $payable = $transaction->payable;

        return view('storefront.payment-manual', [
            'transaction' => $transaction,
            'channel' => $transaction->paymentChannel,
            'order' => $payable instanceof Order
                ? $payable->load('items.product', 'items.productVariant', 'items.batch')
                : null,
            'billingInvoice' => $payable instanceof BillingInvoice
                ? $payable->load('enrollment.product', 'enrollment.batch', 'user')
                : null,
        ]);
    }

    /**
     * Upload proof of transfer for manual bank transfer or static QRIS payment (supports Order & BillingInvoice).
     */
    public function uploadManualProof(Request $request, string $referenceCode): RedirectResponse
    {
        $transaction = PaymentTransaction::with('payable')
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        if ($transaction->status === 'paid') {
            return redirect()
                ->route('payment.status', ['reference_code' => $transaction->reference_code])
                ->with('success', 'Pembayaran ini sudah diverifikasi lunas.');
        }

        $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $path = $request->file('proof_file')->store('payments/proofs', 'public');

        $transaction->update([
            'proof_image_path' => $path,
            'status' => 'waiting_verification',
            'rejection_reason' => null,
        ]);

        if ($transaction->payable instanceof Order) {
            $transaction->payable->update([
                'payment_status' => 'waiting_verification',
            ]);
            app(\App\Services\MiqansNotificationService::class)->notifyPaymentProofUploaded($transaction->payable);
        } elseif ($transaction->payable instanceof BillingInvoice) {
            $transaction->payable->update([
                'status' => 'waiting_verification',
            ]);
            app(\App\Services\MiqansNotificationService::class)->notifyBillingProofUploaded($transaction->payable);
        }

        return redirect()
            ->route('payment.manual', ['reference_code' => $transaction->reference_code])
            ->with('success', 'Bukti pembayaran berhasil diunggah! Tim Keuangan MIQA akan segera memverifikasi pembayaran Anda.');
    }

    /**
     * Display final payment & order/invoice status summary page.
     */
    public function showStatus(string $referenceCode): View
    {
        $transaction = PaymentTransaction::with([
            'payable',
            'paymentGateway',
            'paymentChannel',
        ])
            ->where('reference_code', $referenceCode)
            ->firstOrFail();

        $payable = $transaction->payable;

        return view('storefront.payment-status', [
            'transaction' => $transaction,
            'order' => $payable instanceof Order
                ? $payable->load(['items.product', 'items.productVariant', 'items.batch', 'enrollments.billingInvoices'])
                : null,
            'billingInvoice' => $payable instanceof BillingInvoice
                ? $payable->load(['enrollment.product', 'enrollment.batch', 'user'])
                : null,
        ]);
    }

    /**
     * Handle incoming webhook callbacks from automatic payment gateways (/webhooks/payments/{gateway}).
     */
    public function webhook(
        Request $request,
        string $gatewayCode,
        PaymentGatewayManager $gatewayManager,
        OrderFulfillmentService $fulfillmentService
    ): JsonResponse {
        $gateway = PaymentGateway::where('code', $gatewayCode)->firstOrFail();
        $driver = $gatewayManager->driver($gateway);

        $parsed = $driver->parseWebhook($request->all());
        $transaction = $parsed['transaction'];
        $status = $parsed['status'];

        if (! $transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaction not found.',
            ], 404);
        }

        if ($status === 'paid') {
            $fulfillmentService->markAsPaid($transaction);
        } elseif ($status === 'expired') {
            $fulfillmentService->markAsExpired($transaction);
        }

        return response()->json([
            'status' => 'ok',
            'reference_code' => $transaction->reference_code,
            'payment_status' => $transaction->fresh()->status,
        ]);
    }
}
