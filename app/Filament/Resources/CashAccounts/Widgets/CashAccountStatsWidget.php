<?php

namespace App\Filament\Resources\CashAccounts\Widgets;

use App\Models\CashAccount;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CashAccountStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $accounts = AdminDateFilter::applyCurrentToQuery(CashAccount::query(), 'created_at', false, 'cash-accounts')->get();

        $totalAccounts = $accounts->count();
        $activeAccounts = $accounts->where('is_active', true)->count();
        $totalOpening = (float) $accounts->sum('opening_balance');
        $totalCurrent = (float) $accounts->sum(fn (CashAccount $acc): float => $acc->current_balance);

        return [
            Stat::make('Total Saldo Kas & Bank', 'Rp ' . number_format($totalCurrent, 0, ',', '.'))
                ->description('Saldo aktual seluruh akun terpilih')
                ->color('success'),

            Stat::make('Akun Kas Aktif', "{$activeAccounts} / {$totalAccounts}")
                ->description('Rekening & kas operasional aktif')
                ->color('primary'),

            Stat::make('Total Saldo Awal', 'Rp ' . number_format($totalOpening, 0, ',', '.'))
                ->description('Saldo pembukaan tercatat')
                ->color('info'),
        ];
    }
}
