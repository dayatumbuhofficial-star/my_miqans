<?php

namespace App\Filament\Miqans\Widgets;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Models\Enrollment;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansElearningWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.miqans-elearning-widget';

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return ['courses' => collect()];
        }

        $enrollments = Enrollment::with(['product.category', 'product.creator', 'certificate'])
            ->where('user_id', $userId)
            ->whereIn('status', ['active', 'graduated'])
            ->whereHas('product', fn ($q) => $q->whereIn('type', ['digital_product', 'short_class']))
            ->orderByDesc('id')
            ->get();

        $courses = $enrollments->map(function (Enrollment $enrollment): array {
            $total = $enrollment->getTotalMaterialsCount();
            $completed = $enrollment->getCompletedMaterialsCount();
            $progress = $enrollment->getProgressPercentage();

            return [
                'enrollment' => $enrollment,
                'product' => $enrollment->product,
                'total' => $total,
                'completed' => $completed,
                'progress' => $progress,
                'has_certificate' => $enrollment->certificate !== null,
                'overview_url' => url("/miqans/enrollments/{$enrollment->id}"),
            ];
        });

        return [
            'courses' => $courses,
        ];
    }
}
