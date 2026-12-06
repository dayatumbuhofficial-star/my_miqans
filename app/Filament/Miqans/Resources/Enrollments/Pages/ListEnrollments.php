<?php

namespace App\Filament\Miqans\Resources\Enrollments\Pages;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Models\Enrollment;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class ListEnrollments extends ListRecords
{
    protected static string $resource = EnrollmentResource::class;

    protected string $view = 'filament.miqans.pages.list-enrollments';

    public function getTitle(): string|Htmlable
    {
        return 'Kelas & Materi Pembelajaran Saya';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $enrollments = Enrollment::with(['product.category', 'product.creator', 'batch', 'certificate'])
            ->where('user_id', Auth::id())
            ->latest('id')
            ->get();

        $cards = $enrollments->map(function (Enrollment $enrollment): array {
            $product = $enrollment->product;
            $isIntensive = $enrollment->isIntensiveBatch();
            $isEbook = $enrollment->isEbookProduct();
            $isShortClass = $product?->type === 'short_class';

            if ($isIntensive) {
                $filterKey = 'intensive';
                $typeLabel = 'Intensive / Full Stack';
                $badgeClass = 'bg-[#D4AF37] text-[#041428]';
                $ctaLabel = 'Masuk Kelas →';
                $ctaUrl = url("/miqans/enrollments/{$enrollment->id}");
            } elseif ($isEbook) {
                $filterKey = 'ebook';
                $typeLabel = 'E-Book Digital';
                $badgeClass = 'bg-emerald-600 text-white';
                $ctaLabel = 'Baca & Unduh E-Book →';
                $ctaUrl = url("/miqans/enrollments/{$enrollment->id}");
            } elseif ($isShortClass) {
                $filterKey = 'short_class';
                $typeLabel = 'Short Class';
                $badgeClass = 'bg-amber-500 text-white';
                $ctaLabel = 'Masuk Kelas →';
                $ctaUrl = url("/miqans/enrollments/{$enrollment->id}");
            } else {
                $filterKey = 'elearning';
                $typeLabel = 'E-Learning';
                $badgeClass = 'bg-sky-600 text-white';
                $ctaLabel = $enrollment->getProgressPercentage() > 0 ? 'Lanjut Belajar →' : 'Mulai Belajar →';
                $ctaUrl = url("/miqans/enrollments/{$enrollment->id}");
            }

            $attendance = $isIntensive ? $enrollment->attendanceSummary() : null;
            $totalMaterials = (! $isIntensive && ! $isEbook) ? $enrollment->getTotalMaterialsCount() : 0;
            $completedMaterials = (! $isIntensive && ! $isEbook) ? $enrollment->getCompletedMaterialsCount() : 0;
            $progressPercent = (! $isIntensive && ! $isEbook) ? $enrollment->getProgressPercentage() : 0;

            return [
                'id' => $enrollment->id,
                'enrollment' => $enrollment,
                'product' => $product,
                'filter_key' => $filterKey,
                'type_label' => $typeLabel,
                'badge_class' => $badgeClass,
                'title' => $product?->name ?? 'Program MIQA',
                'subtitle' => $enrollment->batch
                    ? $enrollment->batch->name . ($enrollment->batch->code ? " ({$enrollment->batch->code})" : '')
                    : ($product?->creator ? 'Oleh ' . $product->creator->name : ($product?->category?->name ?? 'Resmi MIQA')),
                'thumbnail_url' => $product?->thumbnail ? asset('storage/' . ltrim($product->thumbnail, '/')) : null,
                'status' => $enrollment->status,
                'is_intensive' => $isIntensive,
                'is_ebook' => $isEbook,
                'is_elearning' => $filterKey === 'elearning',
                'attendance' => $attendance,
                'total_materials' => $totalMaterials,
                'completed_materials' => $completedMaterials,
                'progress_percent' => $progressPercent,
                'has_certificate' => $enrollment->certificate !== null,
                'cta_label' => $ctaLabel,
                'cta_url' => $ctaUrl,
                'search_text' => strtolower(trim(
                    ($product?->name ?? '') . ' ' .
                    ($enrollment->batch?->name ?? '') . ' ' .
                    ($product?->creator?->name ?? '') . ' ' .
                    ($product?->category?->name ?? '') . ' ' .
                    $typeLabel
                )),
            ];
        })->values();

        return [
            'cards' => $cards,
            'counts' => [
                'all' => $cards->count(),
                'intensive' => $cards->where('filter_key', 'intensive')->count(),
                'elearning' => $cards->where('filter_key', 'elearning')->count(),
                'ebook' => $cards->where('filter_key', 'ebook')->count(),
                'short_class' => $cards->where('filter_key', 'short_class')->count(),
            ],
        ];
    }
}
