<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\Enrollment;
use App\Models\LearningSession;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansUpcomingSessionsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.miqans.widgets.miqans-upcoming-sessions-widget';

    protected int | string | array $columnSpan = 1;

    protected static ?int $sort = 4;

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

        $sessions = collect();
        if (! empty($batchIds) || ! empty($productIds)) {
            $sessions = LearningSession::with([
                'batch',
                'product',
                'mentor',
                'attendances' => fn ($q) => $q->where('user_id', $userId),
            ])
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
                ->orderByDesc('is_attendance_open')
                ->orderBy('scheduled_at', 'desc')
                ->take(5)
                ->get();
        }

        return [
            'sessions' => $sessions,
            'enrollments' => $enrollments,
        ];
    }
}
