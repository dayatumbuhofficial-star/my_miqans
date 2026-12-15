<?php

namespace App\Filament\Resources\Batches\Widgets;

use App\Models\Batch;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BatchStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(Batch::query(), 'start_date', true, 'batches');

        $totalBatches = (clone $base)->count();
        $openOrOngoing = (clone $base)->whereIn('status', ['open', 'ongoing'])->count();
        $completed = (clone $base)->where('status', 'completed')->count();
        $totalQuota = (int) (clone $base)->sum('quota');

        return [
            Stat::make('Total Batch Kelas', number_format($totalBatches, 0, ',', '.'))
                ->description('Seluruh angkatan program Intensive')
                ->color('primary'),

            Stat::make('Batch Aktif / Berjalan', number_format($openOrOngoing, 0, ',', '.'))
                ->description('Status Open & Ongoing')
                ->color('success'),

            Stat::make('Batch Selesai', number_format($completed, 0, ',', '.'))
                ->description('Angkatan telah lulus')
                ->color('info'),

            Stat::make('Total Kapasitas Kuota', number_format($totalQuota, 0, ',', '.'))
                ->description('Kursi peserta tersedia')
                ->color('warning'),
        ];
    }
}
