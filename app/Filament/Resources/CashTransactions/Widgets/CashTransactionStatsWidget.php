<?php

namespace App\Filament\Resources\CashTransactions\Widgets;

use App\Models\CashTransaction;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CashTransactionStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(CashTransaction::query(), 'transaction_date', true, 'cash-transactions');

        $totalTx = (clone $base)->count();
        $incomeTotal = (float) (clone $base)->where('type', 'income')->sum('amount');
        $expenseTotal = (float) (clone $base)->where('type', 'expense')->sum('amount');
        $netCashflow = $incomeTotal - $expenseTotal;

        return [
            Stat::make('Total Pemasukan Kas', 'Rp ' . number_format($incomeTotal, 0, ',', '.'))
                ->description('Akumulasi transaksi masuk')
                ->color('success'),

            Stat::make('Total Pengeluaran Kas', 'Rp ' . number_format($expenseTotal, 0, ',', '.'))
                ->description('Akumulasi biaya & pencairan')
                ->color('danger'),

            Stat::make('Arus Kas Bersih', 'Rp ' . number_format($netCashflow, 0, ',', '.'))
                ->description($netCashflow >= 0 ? 'Surplus periode terpilih' : 'Defisit periode terpilih')
                ->color($netCashflow >= 0 ? 'primary' : 'warning'),

            Stat::make('Jumlah Transaksi', number_format($totalTx, 0, ',', '.'))
                ->description('Tercatat di Buku Kas')
                ->color('info'),
        ];
    }
}
