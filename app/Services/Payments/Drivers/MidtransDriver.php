<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Database\Eloquent\Model;

class MidtransDriver implements PaymentGatewayInterface
{
    protected PaymentGateway $gateway;

    public function setGateway(PaymentGateway $gateway): static
    {
        $this->gateway = $gateway;

        return $this;
    }

    public function createPayment(PaymentTransaction $transaction, Model $payable, PaymentChannel $channel): array
    {
        $credentials = $this->gateway->credentials ?? [];
        $serverKey = (string) ($credentials['server_key'] ?? '');

        // In localhost / placeholder sandbox credentials, route to the internal payment simulator
        $isPlaceholder = blank($serverKey) || str_contains($serverKey, 'xxxx');

        $simulateUrl = route('payment.simulate', ['reference_code' => $transaction->reference_code]);

        return [
            'payment_url' => $simulateUrl,
            'external_id' => 'MID-' . $transaction->reference_code,
            'payload' => [
                'gateway' => 'midtrans',
                'mode' => $this->gateway->mode,
                'channel' => $channel->code,
                'is_simulation' => $isPlaceholder,
                'amount' => (float) $transaction->amount,
            ],
        ];
    }

    public function parseWebhook(array $payload): array
    {
        $referenceCode = (string) ($payload['order_id'] ?? $payload['reference_code'] ?? '');
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? $payload['status'] ?? ''));

        $transaction = PaymentTransaction::where('reference_code', $referenceCode)
            ->orWhere('external_id', $referenceCode)
            ->first();

        $normalizedStatus = match ($transactionStatus) {
            'capture', 'settlement', 'paid', 'success' => 'paid',
            'expire', 'expired' => 'expired',
            'cancel', 'deny', 'failed' => 'failed',
            default => 'pending',
        };

        return [
            'transaction' => $transaction,
            'status' => $normalizedStatus,
        ];
    }
}
