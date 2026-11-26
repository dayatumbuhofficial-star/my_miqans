<?php

namespace App\Services\Payments\Contracts;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Model;

interface PaymentGatewayInterface
{
    /**
     * Set the gateway configuration model instance.
     */
    public function setGateway(PaymentGateway $gateway): static;

    /**
     * Initiate a payment session / instruction for the given transaction and payable model.
     *
     * @return array{payment_url: string, external_id: ?string, payload: array<string, mixed>}
     */
    public function createPayment(PaymentTransaction $transaction, Model $payable, PaymentChannel $channel): array;

    /**
     * Parse an incoming webhook payload and return the matched PaymentTransaction with normalized status.
     *
     * @param  array<string, mixed>  $payload
     * @return array{transaction: ?PaymentTransaction, status: string}
     */
    public function parseWebhook(array $payload): array;
}
