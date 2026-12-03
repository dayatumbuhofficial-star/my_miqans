<?php

namespace Database\Seeders;

use App\Models\BillingInvoice;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\FinancialCategory;
use App\Models\Order;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Database\Seeder;

class DemoFinanceLedgerSeeder extends Seeder
{
    /**
     * Seed default Cash Accounts, Income/Expense Financial Categories, sample operational expenses,
     * and auto-sync existing paid Orders & SPP BillingInvoices into cash_transactions.
     */
    public function run(): void
    {
        // 1. Seed 3 Cash Accounts
        $bsi = CashAccount::updateOrCreate(
            ['code' => 'BSI-OPS'],
            [
                'name' => 'Bank BSI Operasional',
                'account_number' => '7123456789',
                'opening_balance' => 10000000,
                'is_default' => true,
                'is_active' => true,
            ]
        );

        CashAccount::updateOrCreate(
            ['code' => 'PG-WALLET'],
            [
                'name' => 'Saldo Payment Gateway',
                'account_number' => null,
                'opening_balance' => 0,
                'is_default' => false,
                'is_active' => true,
            ]
        );

        $pettyCash = CashAccount::updateOrCreate(
            ['code' => 'KAS-KECIL'],
            [
                'name' => 'Kas Kecil MIQA',
                'account_number' => null,
                'opening_balance' => 1500000,
                'is_default' => false,
                'is_active' => true,
            ]
        );

        // 2. Seed Standard Income & Expense Categories
        $categories = [
            // Income
            ['slug' => 'penjualan-kelas-full-stack', 'name' => 'Penjualan Kelas Full Stack', 'type' => 'income'],
            ['slug' => 'penjualan-short-class', 'name' => 'Penjualan Short Class', 'type' => 'income'],
            ['slug' => 'penjualan-produk-digital', 'name' => 'Penjualan Produk Digital', 'type' => 'income'],
            ['slug' => 'penjualan-produk-fisik', 'name' => 'Penjualan Produk Fisik', 'type' => 'income'],
            ['slug' => 'pembayaran-spp-bulanan', 'name' => 'Pembayaran SPP Bulanan', 'type' => 'income'],
            ['slug' => 'pemasukan-lainnya', 'name' => 'Pemasukan Lainnya', 'type' => 'income'],

            // Expense
            ['slug' => 'honor-mentor', 'name' => 'Honor Mentor', 'type' => 'expense'],
            ['slug' => 'honor-protokoler-tim', 'name' => 'Honor Protokoler & Tim', 'type' => 'expense'],
            ['slug' => 'iklan-marketing', 'name' => 'Iklan & Marketing', 'type' => 'expense'],
            ['slug' => 'produksi-hpp-merchandise', 'name' => 'Produksi / HPP Merchandise', 'type' => 'expense'],
            ['slug' => 'operasional-server', 'name' => 'Operasional & Server', 'type' => 'expense'],
            ['slug' => 'pengeluaran-lainnya', 'name' => 'Pengeluaran Lainnya', 'type' => 'expense'],
        ];

        $seededCategories = [];
        foreach ($categories as $cat) {
            $seededCategories[$cat['slug']] = FinancialCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'type' => $cat['type'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Auto-sync existing paid Orders & paid BillingInvoices idempotently
        /** @var FinanceLedgerService $ledger */
        $ledger = app(FinanceLedgerService::class);

        Order::where('payment_status', 'paid')->each(function (Order $order) use ($ledger): void {
            $ledger->recordOrderIncome($order);
        });

        BillingInvoice::where('status', 'paid')->each(function (BillingInvoice $invoice) use ($ledger): void {
            $ledger->recordBillingIncome($invoice);
        });

        // 4. Seed 3 sample operational expense transactions for the current month (idempotent by transaction_number)
        $superAdmin = User::where('email', 'admin@miqa.web.id')->first();
        $today = now();

        $sampleExpenses = [
            [
                'transaction_number' => 'KAS-DEMO-EXP-001',
                'transaction_date' => $today->copy()->startOfMonth()->addDays(1)->toDateString(),
                'cash_account_id' => $bsi->id,
                'financial_category_id' => $seededCategories['honor-mentor']->id,
                'type' => 'expense',
                'amount' => 750000,
                'description' => 'Honor Mentor Sesi Pembinaan Batch 9 (Contoh Operasional)',
                'created_by' => $superAdmin?->id,
            ],
            [
                'transaction_number' => 'KAS-DEMO-EXP-002',
                'transaction_date' => $today->copy()->startOfMonth()->addDays(2)->toDateString(),
                'cash_account_id' => $bsi->id,
                'financial_category_id' => $seededCategories['iklan-marketing']->id,
                'type' => 'expense',
                'amount' => 450000,
                'description' => 'Budget Meta Ads Promosi Pendaftaran Batch 9 & Short Class',
                'created_by' => $superAdmin?->id,
            ],
            [
                'transaction_number' => 'KAS-DEMO-EXP-003',
                'transaction_date' => $today->copy()->startOfMonth()->addDays(2)->toDateString(),
                'cash_account_id' => $pettyCash->id,
                'financial_category_id' => $seededCategories['operasional-server']->id,
                'type' => 'expense',
                'amount' => 250000,
                'description' => 'Biaya Cloud Hosting, Domain & Operasional Sekretariat',
                'created_by' => $superAdmin?->id,
            ],
        ];

        foreach ($sampleExpenses as $exp) {
            CashTransaction::firstOrCreate(
                ['transaction_number' => $exp['transaction_number']],
                $exp
            );
        }
    }
}
