<?php

namespace App\Filament\Resources\CreatorPayouts\Widgets;

use App\Models\CreatorPayout;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CreatorPayoutStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(CreatorPayout::query(), 'created_at', false, 'creator-payouts');

        $totalCount = (clone $base)->count();
        $pendingCount = (clone $base)->where('status', 'pending')->count();
        $pendingAmount = (float) (clone $base)->where('status', 'pending')->sum('amount');
        $paidCount = (clone $base)->where('status', 'paid')->count();
        $paidAmount = (float) (clone $base)->where('status', 'paid')->sum('amount');
        $rejectedCount = (clone $base)->where('status', 'rejected')->count();

        return [
            Stat::make('Total Pengajuan', number_format($totalCount, 0, ',', '.'))
                ->description("{$paidCount} selesai ditransfer")
                ->color('primary'),

            Stat::make('Menunggu Pencairan', 'Rp ' . number_format($pendingAmount, 0, ',', '.'))
                ->description("{$pendingCount} pengajuan pending")
                ->color($pendingCount > 0 ? 'warning' : 'gray'),

            Stat::make('Total Sudah Ditransfer', 'Rp ' . number_format($paidAmount, 0, ',', '.'))
                ->description('Tersinkron ke Buku Kas')
                ->color('success'),

            Stat::make('Pengajuan Ditolak', number_format($rejectedCount, 0, ',', '.'))
                ->description('Ditolak oleh Tim Keuangan')
                ->color($rejectedCount > 0 ? 'danger' : 'gray'),
        ];
    }
}
