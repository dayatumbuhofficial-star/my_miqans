<?php

namespace Database\Seeders;

use App\Models\PaymentChannel;
use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class PaymentGatewaySeeder extends Seeder
{
    /**
     * Seed initial pluggable payment gateways (Midtrans, iPaymu, and Manual Transfer & Static QRIS).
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
                'is_manual' => false,
                'is_active' => true,
            ],
            [
                'code' => 'qris',
                'name' => 'QRIS',
                'fee_flat' => 0,
                'fee_percent' => 0.70,
                'is_manual' => false,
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
                'is_manual' => false,
                'is_active' => true,
            ],
            [
                'code' => 'shopeepay',
                'name' => 'ShopeePay',
                'fee_flat' => 0,
                'fee_percent' => 2.00,
                'is_manual' => false,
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

        // 3. Manual Transfer & Static QRIS Gateway
        $manual = PaymentGateway::updateOrCreate(
            ['code' => 'manual'],
            [
                'name' => 'Transfer Manual & QRIS Statis',
                'driver_class' => 'App\\Services\\Payments\\Drivers\\ManualTransferDriver',
                'mode' => 'production',
                'credentials' => [
                    'verification_sla' => '1x24 Jam Kerja',
                ],
                'is_active' => true,
            ]
        );

        $manualChannels = [
            [
                'code' => 'bsi_manual',
                'name' => 'Transfer Bank BSI Manual',
                'fee_flat' => 0,
                'fee_percent' => 0,
                'is_manual' => true,
                'account_name' => 'Yayasan Muslim Quranic Academy (MIQA)',
                'account_number' => '7188990011',
                'qris_image_path' => null,
                'instructions' => 'Silakan transfer tepat sesuai nominal Total Tagihan ke rekening Bank Syariah Indonesia (BSI) 7188990011 a.n. Yayasan Muslim Quranic Academy (MIQA), kemudian unggah foto/screenshot bukti transfer pada halaman pembayaran.',
                'is_active' => true,
            ],
            [
                'code' => 'qris_manual',
                'name' => 'QRIS Statis MIQA',
                'fee_flat' => 0,
                'fee_percent' => 0,
                'is_manual' => true,
                'account_name' => 'MIQA Official QRIS',
                'account_number' => 'NMID: ID1026000012345',
                'qris_image_path' => null,
                'instructions' => 'Scan gambar QRIS Statis MIQA menggunakan aplikasi M-Banking atau E-Wallet Anda, masukkan nominal sesuai Total Tagihan, lalu unggah bukti pembayaran.',
                'is_active' => true,
            ],
        ];

        foreach ($manualChannels as $channel) {
            PaymentChannel::updateOrCreate(
                [
                    'payment_gateway_id' => $manual->id,
                    'code' => $channel['code'],
                ],
                $channel
            );
        }
    }
}
