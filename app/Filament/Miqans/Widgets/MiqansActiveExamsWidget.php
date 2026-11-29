<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\Enrollment;
use App\Models\Exam;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansActiveExamsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.miqans.widgets.miqans-active-exams-widget';

    protected int | string | array $columnSpan = 1;

    protected static ?int $sort = 5;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        $enrollments = $userId
            ? Enrollment::where('user_id', $userId)->whereIn('status', ['active', 'graduated'])->get()
            : collect();

        $batchIds = $enrollments->pluck('batch_id')->filter()->unique()->values()->all();
        $productIds = $enrollments->pluck('product_id')->filter()->unique()->values()->all();

        $exams = collect();
        if (! empty($batchIds) || ! empty($productIds)) {
            $exams = Exam::with([
                'batch',
                'product',
                'submissions' => fn ($q) => $q->where('user_id', $userId),
                'studentGrades' => fn ($q) => $q->where('user_id', $userId),
            ])
                ->where('is_published', true)
                ->where(function ($q) use ($batchIds, $productIds) {
                    if (! empty($batchIds)) {
                        $q->orWhereIn('batch_id', $batchIds);
                    }
                    if (! empty($productIds)) {
                        $q->orWhere(function ($sq) use ($productIds) {
                            $sq->whereNull('batch_id')->whereIn('product_id', $productIds);
                        });
                    }
                })
                ->orderBy('due_at', 'asc')
                ->orderByDesc('id')
                ->take(6)
                ->get();
        }

        return [
            'exams' => $exams,
            'enrollments' => $enrollments,
        ];
    }
}
