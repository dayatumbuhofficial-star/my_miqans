<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\AlumniProfile;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AlumniDirectoryStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = AlumniProfile::count();
        $public = AlumniProfile::where('is_directory_visible', true)->count();
        $cities = AlumniProfile::whereNotNull('city')->where('city', '!=', '')->distinct('city')->count('city');

        return [
            Stat::make('Total Database Alumni', number_format($total))
                ->description('Lulusan terverifikasi MIQA')
                ->color('primary'),
            Stat::make('Tampil di Direktori', number_format($public))
                ->description('Terbuka untuk jejaring alumni')
                ->color('success'),
            Stat::make('Sebaran Kota', number_format($cities))
                ->description('Kota domisili alumni aktif')
                ->color('info'),
        ];
    }
}
