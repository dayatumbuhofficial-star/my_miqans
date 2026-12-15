<?php

namespace App\Filament\Resources\StaffProfiles\Widgets;

use App\Models\StaffProfile;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StaffProfileStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(StaffProfile::query(), 'created_at', false, 'staff-profiles');

        $totalStaff = (clone $base)->count();
        $activeStaff = (clone $base)->where('is_active', true)->count();
        $inactiveStaff = (clone $base)->where('is_active', false)->count();
        $divisionCount = (clone $base)->whereNotNull('division')->where('division', '!=', '')->distinct('division')->count('division');

        return [
            Stat::make('Total Staf & Pengurus', number_format($totalStaff, 0, ',', '.'))
                ->description('Terdaftar di Direktori HRD')
                ->color('primary'),

            Stat::make('Staf Aktif', number_format($activeStaff, 0, ',', '.'))
                ->description('Sedang bertugas aktif')
                ->color('success'),

            Stat::make('Total Divisi', number_format($divisionCount, 0, ',', '.'))
                ->description('Unit kerja & operasional MIQA')
                ->color('info'),

            Stat::make('Nonaktif / Cuti', number_format($inactiveStaff, 0, ',', '.'))
                ->description('Status tidak aktif')
                ->color($inactiveStaff > 0 ? 'warning' : 'gray'),
        ];
    }
}
