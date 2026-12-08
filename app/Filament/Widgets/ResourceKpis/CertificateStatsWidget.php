<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Certificate;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CertificateStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = Certificate::count();
        $thisMonth = Certificate::whereMonth('issued_at', now()->month)
            ->whereYear('issued_at', now()->year)
            ->count();
        $cumLaude = Certificate::where('predicate', 'like', '%Cum Laude%')
            ->orWhere('predicate', 'like', '%Istimewa%')
            ->orWhere('predicate', 'like', '%Mumtaz%')
            ->count();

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
