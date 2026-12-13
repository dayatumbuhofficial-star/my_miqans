<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Enrollment;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EnrollmentStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(Enrollment::query(), 'created_at', false, 'enrollments');

        $total = (clone $base)->count();
        $active = (clone $base)->where('status', 'active')->count();
        $graduated = (clone $base)->where('status', 'graduated')->count();

        return [
            Stat::make('Total Kepesertaan', number_format($total))
                ->description('Seluruh pendaftaran kelas & produk')
                ->color('primary'),
            Stat::make('Aktif Belajar', number_format($active))
                ->description('Peserta sedang berjalan')
                ->color('info'),
            Stat::make('Lulus / Graduated', number_format($graduated))
                ->description('Peserta telah menyelesaikan program')
                ->color('success'),
        ];
    }
}
