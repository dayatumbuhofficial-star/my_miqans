<?php

namespace App\Filament\Resources\LearningSessions\Widgets;

use App\Models\LearningSession;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LearningSessionStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $scoped = LearningSession::query()
            ->where(function ($q): void {
                $q->whereHas('product', fn ($pq) => $pq->where('type', 'batch_class'))
                    ->orWhereHas('batch.product', fn ($bpq) => $bpq->where('type', 'batch_class'));
            });

        $base = AdminDateFilter::applyCurrentToQuery($scoped, 'created_at', false, 'learning-sessions');

        $totalSessions = (clone $base)->count();
        $openAttendance = (clone $base)->where('is_attendance_open', true)->count();
        $upcoming = (clone $base)->where('scheduled_at', '>=', now())->count();
        $completed = (clone $base)->where('scheduled_at', '<', now())->count();

        return [
            Stat::make('Total Sesi Intensive', number_format($totalSessions, 0, ',', '.'))
                ->description('Khusus program Intensive / Full Stack')
                ->color('primary'),

            Stat::make('Absensi Sedang Dibuka', number_format($openAttendance, 0, ',', '.'))
                ->description('Sesi aktif menerima check-in')
                ->color($openAttendance > 0 ? 'success' : 'gray'),

            Stat::make('Sesi Mendatang', number_format($upcoming, 0, ',', '.'))
                ->description('Terjadwal di Kalender Akademik')
                ->color('info'),

            Stat::make('Sesi Terlaksana', number_format($completed, 0, ',', '.'))
                ->description('Sudah melewati jadwal pertemuan')
                ->color('warning'),
        ];
    }
}
