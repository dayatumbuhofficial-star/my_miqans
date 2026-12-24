<?php

namespace App\Services;

use App\Models\AffiliatePayout;
use App\Models\BillingInvoice;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CreatorPayout;
use App\Models\FinancialCategory;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class FinanceLedgerService
{
    /**
     * Resolve or bootstrap the default active cash account.
     */
    public function defaultCashAccount(): CashAccount
    {
        $account = CashAccount::where('is_default', true)->where('is_active', true)->first()
            ?? CashAccount::where('is_active', true)->orderBy('id')->first();

        if ($account) {
            return $account;
        }

        return CashAccount::create([
            'name' => 'Bank BSI Operasional',
            'code' => 'BSI-OPS',
            'account_number' => '7123456789',
            'opening_balance' => 0,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Resolve or create a financial category by slug.
     */
    public function resolveCategory(string $slug, string $name, string $type = 'income'): FinancialCategory
    {
        return FinancialCategory::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'type' => $type,
                'is_active' => true,
            ]
        );
    }

    /**
     * Idempotently record paid Order income into cash_transactions.
     */
    public function recordOrderIncome(Order $order, ?int $cashAccountId = null): ?CashTransaction
    {
        if (! Schema::hasTable('cash_transactions') || ! Schema::hasTable('cash_accounts')) {
            return null;
        }

        if ($order->payment_status !== 'paid' || (float) $order->grand_total <= 0) {
            return null;
        }

        $existing = CashTransaction::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $order->loadMissing(['items.product', 'user']);

        $primaryItem = $order->items->sortByDesc('subtotal')->first();
        $primaryType = $primaryItem?->product?->type;

        [$slug, $name] = match ($primaryType) {
            'batch_class' => ['penjualan-kelas-full-stack', 'Penjualan Kelas Full Stack'],
            'short_class' => ['penjualan-short-class', 'Penjualan Short Class'],
            'digital_product' => ['penjualan-produk-digital', 'Penjualan Produk Digital'],
            'merchandise' => ['penjualan-produk-fisik', 'Penjualan Produk Fisik'],
            default => ['pemasukan-lainnya', 'Pemasukan Lainnya'],
        };

        $category = $this->resolveCategory($slug, $name, 'income');
        $account = $cashAccountId ? CashAccount::find($cashAccountId) : null;
        $account ??= $this->defaultCashAccount();

        $buyerName = $order->user?->name ?? 'Pembeli';
        $txDate = ($order->paid_at ?? now())->toDateString();

        return CashTransaction::create([
            'transaction_number' => CashTransaction::generateTransactionNumber($txDate),
            'transaction_date' => $txDate,
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'income',
            'amount' => (float) $order->grand_total,
            'description' => "Pemasukan otomatis Order #{$order->order_number} ({$buyerName})",
            'reference_type' => Order::class,
            'reference_id' => $order->id,
        ]);
    }

    /**
     * Idempotently record paid monthly SPP BillingInvoice income into cash_transactions.
     */
    public function recordBillingIncome(BillingInvoice $invoice, ?int $cashAccountId = null): ?CashTransaction
    {
        if (! Schema::hasTable('cash_transactions') || ! Schema::hasTable('cash_accounts')) {
            return null;
        }

        if ($invoice->status !== 'paid' || (float) $invoice->amount <= 0) {
            return null;
        }

        $existing = CashTransaction::where('reference_type', BillingInvoice::class)
            ->where('reference_id', $invoice->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $invoice->loadMissing(['user', 'enrollment.product', 'enrollment.batch']);

        $category = $this->resolveCategory('pembayaran-spp-bulanan', 'Pembayaran Biaya Pendidikan', 'income');
        $account = $cashAccountId ? CashAccount::find($cashAccountId) : null;
        $account ??= $this->defaultCashAccount();

        $studentName = $invoice->user?->name ?? 'Peserta';
        $programName = $invoice->enrollment?->product?->name ?? 'Program MIQA';
        $txDate = ($invoice->paid_at ?? now())->toDateString();

        return CashTransaction::create([
            'transaction_number' => CashTransaction::generateTransactionNumber($txDate),
            'transaction_date' => $txDate,
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'income',
            'amount' => (float) $invoice->amount,
            'description' => "Pembayaran Biaya Pendidikan Bulan ke-{$invoice->month_number} #{$invoice->invoice_number} — {$studentName} ({$programName})",
            'reference_type' => BillingInvoice::class,
            'reference_id' => $invoice->id,
        ]);
    }

    /**
     * Idempotently record paid AffiliatePayout as an expense ('Komisi Affiliate') in cash_transactions.
     */
    public function recordAffiliatePayoutExpense(AffiliatePayout $payout, ?int $cashAccountId = null): ?CashTransaction
    {
        if (! Schema::hasTable('cash_transactions') || ! Schema::hasTable('cash_accounts')) {
            return null;
        }

        if ($payout->status !== 'paid' || (float) $payout->amount <= 0) {
            return null;
        }

        $existing = CashTransaction::where(function ($q) use ($payout): void {
            $q->where('reference_type', AffiliatePayout::class)
                ->where('reference_id', $payout->id);
        })
            ->orWhere('description', 'like', "%#{$payout->payout_number}%")
            ->first();

        if ($existing) {
            return $existing;
        }

        $payout->loadMissing('user');

        $category = $this->resolveCategory('komisi-affiliate', 'Pencairan Komisi Affiliate', 'expense');
        $account = $cashAccountId ? CashAccount::find($cashAccountId) : null;
        $account ??= $this->defaultCashAccount();

        $affiliateName = $payout->user?->name ?? 'Affiliate MIQANS';
        $txDate = ($payout->processed_at ?? now())->toDateString();

        return CashTransaction::create([
            'transaction_number' => CashTransaction::generateTransactionNumber($txDate),
            'transaction_date' => $txDate,
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'expense',
            'amount' => (float) $payout->amount,
            'description' => "Pencairan Komisi Affiliate #{$payout->payout_number} — {$affiliateName} ({$payout->bank_name} {$payout->bank_account_number})",
            'reference_type' => AffiliatePayout::class,
            'reference_id' => $payout->id,
            'created_by' => $payout->processed_by,
        ]);
    }

    /**
     * Idempotently record paid CreatorPayout as an expense ('Bagi Hasil Kreator / Instructor') in cash_transactions.
     */
    public function recordCreatorPayoutExpense(CreatorPayout $payout, ?int $cashAccountId = null): ?CashTransaction
    {
        if (! Schema::hasTable('cash_transactions') || ! Schema::hasTable('cash_accounts')) {
            return null;
        }

        if ($payout->status !== 'paid' || (float) $payout->amount <= 0) {
            return null;
        }

        $existing = CashTransaction::where(function ($q) use ($payout): void {
            $q->where('reference_type', CreatorPayout::class)
                ->where('reference_id', $payout->id);
        })
            ->orWhere('description', 'like', "%#{$payout->payout_number}%")
            ->first();

        if ($existing) {
            return $existing;
        }

        $payout->loadMissing('creator');

        $category = $this->resolveCategory('bagi-hasil-kreator', 'Pencairan Bagi Hasil Kreator', 'expense');
        $account = $cashAccountId ? CashAccount::find($cashAccountId) : null;
        $account ??= $this->defaultCashAccount();

        $creatorName = $payout->creator?->name ?? 'Kreator MIQANS';
        $txDate = ($payout->processed_at ?? now())->toDateString();

        return CashTransaction::create([
            'transaction_number' => CashTransaction::generateTransactionNumber($txDate),
            'transaction_date' => $txDate,
            'cash_account_id' => $account->id,
            'financial_category_id' => $category->id,
            'type' => 'expense',
            'amount' => (float) $payout->amount,
            'description' => "Pencairan Bagi Hasil Kreator #{$payout->payout_number} — {$creatorName} ({$payout->bank_name} {$payout->bank_account_number})",
            'reference_type' => CreatorPayout::class,
            'reference_id' => $payout->id,
            'created_by' => $payout->processed_by,
        ]);
    }

    /**
     * Idempotently sync all existing paid Affiliate & Creator payouts that are not yet recorded in cash_transactions.
     */
    public function syncPaidPayoutsToCashBook(): int
    {
        $synced = 0;

        if (Schema::hasTable('affiliate_payouts')) {
            foreach (AffiliatePayout::where('status', 'paid')->get() as $payout) {
                $before = CashTransaction::where('reference_type', AffiliatePayout::class)->where('reference_id', $payout->id)->exists();
                $tx = $this->recordAffiliatePayoutExpense($payout);
                if ($tx && ! $before) {
                    $synced++;
                }
            }
        }

        if (Schema::hasTable('creator_payouts')) {
            foreach (CreatorPayout::where('status', 'paid')->get() as $payout) {
                $before = CashTransaction::where('reference_type', CreatorPayout::class)->where('reference_id', $payout->id)->exists();
                $tx = $this->recordCreatorPayoutExpense($payout);
                if ($tx && ! $before) {
                    $synced++;
                }
            }
        }

        return $synced;
    }

    /**
     * Build Profit & Loss (Laba Rugi) and Cash Flow summary for a given date range.
     *
     * @return array{
     *     start_date: Carbon,
     *     end_date: Carbon,
     *     income_by_category: array<int, array{category_name: string, total: float, count: int}>,
     *     expense_by_category: array<int, array{category_name: string, total: float, count: int}>,
     *     total_income: float,
     *     total_expense: float,
     *     net_profit: float,
     *     profit_margin_percent: float,
     *     account_summaries: array<int, array{id: int, name: string, code: string, opening_balance: float, period_income: float, period_expense: float, ending_balance: float}>,
     *     total_cash_balance: float
     * }
     */
    public function buildProfitAndLossReport(Carbon $startDate, Carbon $endDate): array
    {
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $periodTx = CashTransaction::with('category')
            ->whereDate('transaction_date', '>=', $startStr)
            ->whereDate('transaction_date', '<=', $endStr)
            ->get();

        $incomeByCategory = $periodTx
            ->where('type', 'income')
            ->groupBy('financial_category_id')
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'category_name' => $first?->category?->name ?? 'Pemasukan Lainnya',
                    'total' => (float) $group->sum('amount'),
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $expenseByCategory = $periodTx
            ->where('type', 'expense')
            ->groupBy('financial_category_id')
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'category_name' => $first?->category?->name ?? 'Pengeluaran Lainnya',
                    'total' => (float) $group->sum('amount'),
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $totalIncome = (float) $periodTx->where('type', 'income')->sum('amount');
        $totalExpense = (float) $periodTx->where('type', 'expense')->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $profitMarginPercent = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        $accounts = CashAccount::where('is_active', true)->orderBy('id')->get();
        $accountSummaries = [];
        $totalCashBalance = 0.0;

        foreach ($accounts as $account) {
            $periodIncome = (float) $periodTx
                ->where('cash_account_id', $account->id)
                ->where('type', 'income')
                ->sum('amount');

            $periodExpense = (float) $periodTx
                ->where('cash_account_id', $account->id)
                ->where('type', 'expense')
                ->sum('amount');

            $endingBalance = $account->current_balance;
            $totalCashBalance += $endingBalance;

            $accountSummaries[] = [
                'id' => $account->id,
                'name' => $account->name,
                'code' => $account->code,
                'opening_balance' => (float) $account->opening_balance,
                'period_income' => $periodIncome,
                'period_expense' => $periodExpense,
                'ending_balance' => $endingBalance,
            ];
        }

        return [
            'start_date' => $startDate->copy(),
            'end_date' => $endDate->copy(),
            'income_by_category' => $incomeByCategory,
            'expense_by_category' => $expenseByCategory,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit' => $netProfit,
            'profit_margin_percent' => $profitMarginPercent,
            'account_summaries' => $accountSummaries,
            'total_cash_balance' => $totalCashBalance,
        ];
    }
}
