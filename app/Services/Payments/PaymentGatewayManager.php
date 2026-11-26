<?php

namespace App\Services\Payments;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Drivers\IpaymuDriver;
use App\Services\Payments\Drivers\ManualTransferDriver;
use App\Services\Payments\Drivers\MidtransDriver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /**
     * Resolve a PaymentGatewayInterface driver dynamically from a PaymentGateway model.
     */
    public function driver(PaymentGateway $gateway): PaymentGatewayInterface
    {
        $driverClass = $gateway->driver_class;

        if (! class_exists($driverClass)) {
            $driverClass = match ($gateway->code) {
                'midtrans' => MidtransDriver::class,
                'ipaymu' => IpaymuDriver::class,
                'manual' => ManualTransferDriver::class,
                default => throw new InvalidArgumentException("Payment gateway driver [{$gateway->code}] is not supported."),
            };
        }

        /** @var PaymentGatewayInterface $driver */
        $driver = app($driverClass);

        return $driver->setGateway($gateway);
    }

    /**
     * Create a new PaymentTransaction for a payable model (Order or BillingInvoice) and initiate payment via its driver.
     */
    public function createTransaction(Model $payable, PaymentChannel $channel, float $amount): PaymentTransaction
    {
        $gateway = $channel->paymentGateway;

        $referenceCode = 'PAY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));

        $transaction = PaymentTransaction::create([
            'reference_code' => $referenceCode,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'payment_gateway_id' => $gateway->id,
            'payment_channel_id' => $channel->id,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        $driver = $this->driver($gateway);
        $result = $driver->createPayment($transaction, $payable, $channel);

        $transaction->update([
            'payment_url' => $result['payment_url'],
            'external_id' => $result['external_id'] ?? null,
            'payload' => $result['payload'] ?? [],
        ]);

        return $transaction->fresh();
    }
}
