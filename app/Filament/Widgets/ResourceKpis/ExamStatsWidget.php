<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExamStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(
            Exam::query()->whereHas('product', fn ($q) => $q->where('type', 'batch_class')),
            'created_at',
            false,
            'exams'
        );

        $total = (clone $base)->count();
        $quiz = (clone $base)->where('type', 'quiz')->count();
        $assignment = (clone $base)->where('type', 'assignment')->count();
        $submissions = AdminDateFilter::applyCurrentToQuery(ExamSubmission::query(), 'created_at', false, 'exams')->count();

        return [
            Stat::make('Total Ujian & Tugas', number_format($total))
                ->description('Khusus Program Intensive / Full Stack')
                ->color('primary'),
            Stat::make('Kuis Interaktif', number_format($quiz))
                ->description('Penilaian otomatis real-time')
                ->color('info'),
            Stat::make('Tugas Upload', number_format($assignment))
                ->description('Penilaian & bonus nilai mentor')
                ->color('warning'),
            Stat::make('Total Pengumpulan', number_format($submissions))
                ->description('Jawaban & tugas dari MIQANS')
                ->color('success'),
        ];
    }
}
