<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Certificate;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CertificateStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(
            Certificate::query()->whereHas('product', fn ($q) => $q->where('type', 'batch_class')),
            'issued_at',
            false,
            'certificates'
        );

        $total = (clone $base)->count();
        $thisMonth = (clone $base)->whereMonth('issued_at', now()->month)
            ->whereYear('issued_at', now()->year)
            ->count();
        $cumLaude = (clone $base)->where(function ($q): void {
            $q->where('predicate', 'like', '%Cum Laude%')
                ->orWhere('predicate', 'like', '%Istimewa%')
                ->orWhere('predicate', 'like', '%Mumtaz%');
        })->count();

        return [
            Stat::make('Total E-Sertifikat', number_format($total))
                ->description('Terverifikasi QR Code MIQA')
                ->color('primary'),
            Stat::make('Predikat Tertinggi', number_format($cumLaude))
                ->description('Cum Laude / Istimewa / Mumtaz')
                ->color('success'),
            Stat::make('Terbit Bulan Ini', number_format($thisMonth))
                ->description(now()->translatedFormat('F Y'))
                ->color('info'),
        ];
    }
}
