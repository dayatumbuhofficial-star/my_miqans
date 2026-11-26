<?php

namespace App\Http\Controllers;

use App\Models\Order;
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

        return view('storefront.payment-simulate', [
            'transaction' => $transaction,
            'order' => $transaction->payable instanceof Order ? $transaction->payable->load('items.product', 'items.productVariant', 'items.batch') : null,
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
                ->with('success', 'Pembayaran berhasil disimulasikan LUNAS! Akses kelas, jadwal SPP, dan pesanan Anda telah diproses otomatis.');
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

        return view('storefront.payment-manual', [
            'transaction' => $transaction,
            'channel' => $transaction->paymentChannel,
            'order' => $transaction->payable instanceof Order ? $transaction->payable->load('items.product', 'items.productVariant', 'items.batch') : null,
        ]);
    }

    /**
     * Upload proof of transfer for manual bank transfer or static QRIS payment.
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
        }

        return redirect()
            ->route('payment.manual', ['reference_code' => $transaction->reference_code])
            ->with('success', 'Bukti pembayaran berhasil diunggah! Tim Keuangan MIQA akan segera memverifikasi pembayaran Anda.');
    }

    /**
     * Display final payment & order status summary page.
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

        return view('storefront.payment-status', [
            'transaction' => $transaction,
            'order' => $transaction->payable instanceof Order
                ? $transaction->payable->load(['items.product', 'items.productVariant', 'items.batch', 'enrollments.billingInvoices'])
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
