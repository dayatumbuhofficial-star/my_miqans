<?php

namespace Tests\Feature;

use App\Models\BillingInvoice;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Enrollment;
use App\Models\FinancialCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\FinanceLedgerService;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payments\PaymentGatewayManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceLedgerAndProfitLossTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_paid_order_and_spp_auto_sync_idempotently_to_cash_transactions_and_update_account_balance(): void
    {
        $defaultAccount = CashAccount::where('is_default', true)->firstOrFail();
        $initialBalance = $defaultAccount->current_balance;

        $buyer = User::factory()->create();
        $buyer->assignRole('miqans');

        $product = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();
        $channel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-FINANCE-001',
            'user_id' => $buyer->id,
            'subtotal' => 149000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 149000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'not_required',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 149000,
            'subtotal' => 149000,
            'payment_scheme' => 'full',
        ]);

        $orderTx = app(PaymentGatewayManager::class)->createTransaction($order, $channel, 149000);
        app(OrderFulfillmentService::class)->markAsPaid($orderTx);

        // Call recordOrderIncome a second time to assert idempotency (must stay 1 record!)
        app(FinanceLedgerService::class)->recordOrderIncome($order->fresh());

        $this->assertSame(
            1,
            CashTransaction::where('reference_type', Order::class)->where('reference_id', $order->id)->count()
        );

        // Also test paid BillingInvoice auto-sync idempotently
        $enrollment = Enrollment::where('order_id', $order->id)->firstOrFail();
        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-FINANCE-SPP-01',
            'enrollment_id' => $enrollment->id,
            'user_id' => $buyer->id,
            'month_number' => 1,
            'amount' => 250000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'unpaid',
        ]);

        $sppTx = app(PaymentGatewayManager::class)->createTransaction($invoice, $channel, 250000);
        app(OrderFulfillmentService::class)->markAsPaid($sppTx);
        app(FinanceLedgerService::class)->recordBillingIncome($invoice->fresh());

        $this->assertSame(
            1,
            CashTransaction::where('reference_type', BillingInvoice::class)->where('reference_id', $invoice->id)->count()
        );

        // Account running balance increased by 149,000 + 250,000 = 399,000
        $defaultAccount->refresh();
        $this->assertEquals($initialBalance + 149000 + 250000, $defaultAccount->current_balance);
    }

    public function test_operational_expense_reduces_cash_balance_and_updates_profit_and_loss_report(): void
    {
        $ledger = app(FinanceLedgerService::class);
        $account = CashAccount::where('is_default', true)->firstOrFail();
        $expenseCategory = FinancialCategory::where('slug', 'honor-mentor')->firstOrFail();

        $balanceBefore = $account->current_balance;
        $reportBefore = $ledger->buildProfitAndLossReport(now()->startOfMonth(), now()->endOfMonth());

        CashTransaction::create([
            'transaction_date' => today()->toDateString(),
            'cash_account_id' => $account->id,
            'financial_category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 500000,
            'description' => 'Honor Mentor Tambahan Pengujian',
        ]);

        $account->refresh();
        $reportAfter = $ledger->buildProfitAndLossReport(now()->startOfMonth(), now()->endOfMonth());

        $this->assertEquals($balanceBefore - 500000, $account->current_balance);
        $this->assertEquals($reportBefore['total_expense'] + 500000, $reportAfter['total_expense']);
        $this->assertEquals($reportBefore['net_profit'] - 500000, $reportAfter['net_profit']);
    }

    public function test_finance_pages_and_pdf_csv_exports_respond_200_ok_for_super_admin_and_finance(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $finance = User::where('email', 'finance@miqa.web.id')->firstOrFail();
        $protokoler = User::where('email', 'protokoler@miqa.web.id')->firstOrFail();

        // Super Admin: pages + PDF + CSV
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('cash-accounts'))
            ->assertStatus(200)
            ->assertSee('Bank BSI Operasional');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('cash-transactions'))
            ->assertStatus(200)
            ->assertSee('Buku Kas & Arus Kas');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('financial-report'))
            ->assertStatus(200)
            ->assertSee('Laporan Laba Rugi (Profit & Loss)');

        $pdfResponse = $this->actingAs($superAdmin)
            ->get(route('admin.finance.profit-loss.pdf', [
                'start' => now()->startOfMonth()->toDateString(),
                'end' => now()->endOfMonth()->toDateString(),
            ]));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        $csvLedgerResponse = $this->actingAs($superAdmin)
            ->get(route('admin.finance.cash-ledger.csv'));
        $csvLedgerResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvLedgerResponse->headers->get('content-type'));

        $csvPnlResponse = $this->actingAs($superAdmin)
            ->get(route('admin.finance.profit-loss.csv'));
        $csvPnlResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvPnlResponse->headers->get('content-type'));

        // Finance role: allowed (200 OK)
        $this->flushSession();
        $this->actingAs($finance)
            ->get($this->adminUrl('cash-accounts'))
            ->assertStatus(200);

        $this->actingAs($finance)
            ->get($this->adminUrl('cash-transactions'))
            ->assertStatus(200);

        $this->actingAs($finance)
            ->get($this->adminUrl('financial-report'))
            ->assertStatus(200);

        $this->actingAs($finance)
            ->get(route('admin.finance.profit-loss.pdf'))
            ->assertStatus(200);

        // Protokoler role: forbidden (403)
        $this->flushSession();
        $this->actingAs($protokoler)
            ->get($this->adminUrl('cash-accounts'))
            ->assertStatus(403);

        $this->actingAs($protokoler)
            ->get($this->adminUrl('financial-report'))
            ->assertStatus(403);

        $this->actingAs($protokoler)
            ->get(route('admin.finance.profit-loss.pdf'))
            ->assertStatus(403);
    }
}
