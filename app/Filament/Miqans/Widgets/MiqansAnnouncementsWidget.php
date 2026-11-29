<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\Announcement;
use App\Models\Enrollment;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansAnnouncementsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.miqans.widgets.miqans-announcements-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 3;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        $batchIds = $userId
            ? Enrollment::where('user_id', $userId)->whereNotNull('batch_id')->pluck('batch_id')->unique()->all()
            : [];

        $announcements = Announcement::with(['batch', 'creator'])
            ->where('is_published', true)
            ->where(function ($q) use ($batchIds) {
                $q->whereNull('batch_id');
                if (! empty($batchIds)) {
                    $q->orWhereIn('batch_id', $batchIds);
                }
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take(6)
            ->get();

        return [
            'announcements' => $announcements,
        ];
    }
}
