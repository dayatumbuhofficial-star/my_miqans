<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Database\Eloquent\Model;

class IpaymuDriver implements PaymentGatewayInterface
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
        $apiKey = (string) ($credentials['api_key'] ?? '');

        $isPlaceholder = blank($apiKey) || str_contains($apiKey, 'XXXX');

        $simulateUrl = route('payment.simulate', ['reference_code' => $transaction->reference_code]);

        return [
            'payment_url' => $simulateUrl,
            'external_id' => 'IPY-' . $transaction->reference_code,
            'payload' => [
                'gateway' => 'ipaymu',
                'mode' => $this->gateway->mode,
                'channel' => $channel->code,
                'is_simulation' => $isPlaceholder,
                'amount' => (float) $transaction->amount,
            ],
        ];
    }

    public function parseWebhook(array $payload): array
    {
        $referenceCode = (string) ($payload['reference_id'] ?? $payload['reference_code'] ?? '');
        $status = strtolower((string) ($payload['status'] ?? ''));

        $transaction = PaymentTransaction::where('reference_code', $referenceCode)
            ->orWhere('external_id', $referenceCode)
            ->first();

        $normalizedStatus = match ($status) {
            'berhasil', '1', 'paid', 'settlement', 'success' => 'paid',
            'expired', '-2' => 'expired',
            'gagal', 'failed' => 'failed',
            default => 'pending',
        };

        return [
            'transaction' => $transaction,
            'status' => $normalizedStatus,
        ];
    }
}
