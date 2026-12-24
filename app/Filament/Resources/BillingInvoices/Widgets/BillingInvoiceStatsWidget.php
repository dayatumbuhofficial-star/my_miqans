<?php

namespace App\Filament\Resources\BillingInvoices\Widgets;

use App\Models\BillingInvoice;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BillingInvoiceStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(BillingInvoice::query(), 'due_date', true, 'billing-invoices');

        $totalCount = (clone $base)->count();
        $paidCount = (clone $base)->where('status', 'paid')->count();
        $paidAmount = (float) (clone $base)->where('status', 'paid')->sum('amount');

        $unpaidCount = (clone $base)->whereIn('status', ['unpaid', 'overdue'])->count();
        $unpaidAmount = (float) (clone $base)->whereIn('status', ['unpaid', 'overdue'])->sum('amount');

        $waitingCount = (clone $base)->where('status', 'waiting_verification')->count();

        return [
            Stat::make('Total Tagihan Biaya Pendidikan', number_format($totalCount, 0, ',', '.'))
                ->description("{$paidCount} tagihan berstatus Lunas")
                ->color('primary'),

            Stat::make('Total Biaya Pendidikan Lunas', 'Rp ' . number_format($paidAmount, 0, ',', '.'))
                ->description('Pemasukan Biaya Pendidikan terverifikasi')
                ->color('success'),

            Stat::make('Belum Lunas / Overdue', 'Rp ' . number_format($unpaidAmount, 0, ',', '.'))
                ->description("{$unpaidCount} tagihan belum dibayar")
                ->color($unpaidCount > 0 ? 'warning' : 'gray'),

            Stat::make('Menunggu Verifikasi', number_format($waitingCount, 0, ',', '.'))
                ->description('Bukti transfer siap dicek Finance')
                ->color($waitingCount > 0 ? 'info' : 'gray'),
        ];
    }
}
