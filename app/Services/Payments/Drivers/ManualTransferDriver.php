<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Database\Eloquent\Model;

class ManualTransferDriver implements PaymentGatewayInterface
{
    protected PaymentGateway $gateway;

    public function setGateway(PaymentGateway $gateway): static
    {
        $this->gateway = $gateway;

        return $this;
    }

    public function createPayment(PaymentTransaction $transaction, Model $payable, PaymentChannel $channel): array
    {
        $manualUrl = route('payment.manual', ['reference_code' => $transaction->reference_code]);

        return [
            'payment_url' => $manualUrl,
            'external_id' => 'MNL-' . $transaction->reference_code,
            'payload' => [
                'gateway' => 'manual',
                'channel' => $channel->code,
                'channel_name' => $channel->name,
                'account_name' => $channel->account_name,
                'account_number' => $channel->account_number,
                'amount' => (float) $transaction->amount,
            ],
        ];
    }

    public function parseWebhook(array $payload): array
    {
        return [
            'transaction' => null,
            'status' => 'pending',
        ];
    }
}
