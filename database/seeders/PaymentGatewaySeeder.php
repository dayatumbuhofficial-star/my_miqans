<?php

namespace Database\Seeders;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class PaymentGatewaySeeder extends Seeder
{
    /**
     * Seed initial pluggable payment gateways (Midtrans & iPaymu) in sandbox mode.
     */
    public function run(): void
    {
        // 1. Midtrans Gateway (Sandbox)
        $midtrans = PaymentGateway::updateOrCreate(
            ['code' => 'midtrans'],
            [
                'name' => 'Midtrans Payment Gateway',
                'driver_class' => 'App\\Services\\Payments\\Drivers\\MidtransDriver',
                'mode' => 'sandbox',
                'credentials' => [
                    'merchant_id' => 'G-MIDTRANS-SANDBOX',
                    'client_key' => 'SB-Mid-client-xxxxxxxxxxxx',
                    'server_key' => 'SB-Mid-server-xxxxxxxxxxxx',
                ],
                'is_active' => true,
            ]
        );

        $midtransChannels = [
            [
                'code' => 'bca_va',
                'name' => 'VA BCA',
                'fee_flat' => 4000,
                'fee_percent' => 0,
                'is_active' => true,
            ],
            [
                'code' => 'qris',
                'name' => 'QRIS',
                'fee_flat' => 0,
                'fee_percent' => 0.70,
                'is_active' => true,
            ],
        ];

        foreach ($midtransChannels as $channel) {
            PaymentChannel::updateOrCreate(
                [
                    'payment_gateway_id' => $midtrans->id,
                    'code' => $channel['code'],
                ],
                $channel
            );
        }

        // 2. iPaymu Gateway (Sandbox)
        $ipaymu = PaymentGateway::updateOrCreate(
            ['code' => 'ipaymu'],
            [
                'name' => 'iPaymu Payment Gateway',
                'driver_class' => 'App\\Services\\Payments\\Drivers\\IpaymuDriver',
                'mode' => 'sandbox',
                'credentials' => [
                    'va_number' => '0000001234567890',
                    'api_key' => 'SANDBOX-IPAYMU-API-KEY-XXXX',
                ],
                'is_active' => true,
            ]
        );

        $ipaymuChannels = [
            [
                'code' => 'qris',
                'name' => 'QRIS',
                'fee_flat' => 0,
                'fee_percent' => 0.70,
                'is_active' => true,
            ],
            [
                'code' => 'shopeepay',
                'name' => 'ShopeePay',
                'fee_flat' => 0,
                'fee_percent' => 2.00,
                'is_active' => true,
            ],
        ];

        foreach ($ipaymuChannels as $channel) {
            PaymentChannel::updateOrCreate(
                [
                    'payment_gateway_id' => $ipaymu->id,
                    'code' => $channel['code'],
                ],
                $channel
            );
        }
    }
}
