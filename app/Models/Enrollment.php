<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'batch_id',
        'order_id',
        'status',
        'bonus_score',
        'bonus_notes',
        'enrolled_at',
    ];

    protected function casts(): array
    {
        return [
            'bonus_score' => 'decimal:2',
            'enrolled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function billingInvoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function studentGrades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    public function examSubmissions(): HasMany
    {
        return $this->hasMany(ExamSubmission::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function materialCompletions(): HasMany
    {
        return $this->hasMany(LearningMaterialCompletion::class);
    }

    /**
     * Attendance is ONLY applicable to Intensive Batch Classes (batch_class).
     */
    public function isIntensiveBatch(): bool
    {
        $this->loadMissing('product');

        return $this->product?->type === 'batch_class';
    }

    /**
     * Determine whether this enrollment is an E-Book (digital download product without video/curriculum modules).
     */
    public function isEbookProduct(): bool
    {
        $this->loadMissing(['product.category']);

        if ($this->product?->type !== 'digital_product') {
            return false;
        }

        $categoryName = strtolower((string) ($this->product->category?->name ?? ''));
        $productName = strtolower((string) ($this->product->name ?? ''));

        $looksLikeEbook = str_contains($categoryName, 'e-book')
            || str_contains($categoryName, 'ebook')
            || str_contains($productName, 'e-book')
            || str_contains($productName, 'ebook');

        $hasDigitalFile = filled($this->product->digital_file_path);
        $hasModules = $this->getTotalMaterialsCount() > 0;

        return ! $hasModules && ($looksLikeEbook || $hasDigitalFile);
    }

    /**
     * Get ordered learning sessions (modules) for this enrollment.
     *
     * @return Collection<int, LearningSession>
     */
    public function orderedLearningSessions(): Collection
    {
        return LearningSession::with(['mentor', 'materials.mentor'])
            ->when(
                $this->batch_id,
                fn ($q) => $q->where('batch_id', $this->batch_id),
                fn ($q) => $q->where('product_id', $this->product_id)->whereNull('batch_id')
            )
            ->orderByRaw('COALESCE(meeting_number, 999999) ASC')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Flatten all curriculum materials in sequential order across modules.
     *
     * @return Collection<int, LearningMaterial>
     */
    public function orderedCurriculumMaterials(): Collection
    {
        return $this->orderedLearningSessions()
            ->flatMap(fn (LearningSession $session) => $session->materials)
            ->values();
    }

    public function getTotalMaterialsCount(): int
    {
        return $this->orderedCurriculumMaterials()->count();
    }

    public function getCompletedMaterialsCount(): int
    {
        if (! Schema::hasTable('learning_material_completions')) {
            return 0;
        }

        $materialIds = $this->orderedCurriculumMaterials()->pluck('id');
        if ($materialIds->isEmpty()) {
            return 0;
        }

        return $this->materialCompletions()
            ->whereIn('learning_material_id', $materialIds)
            ->count();
    }

    public function getProgressPercentage(): int
    {
        $total = $this->getTotalMaterialsCount();
        if ($total <= 0) {
            return 0;
        }

        $completed = $this->getCompletedMaterialsCount();

        return (int) min(100, round(($completed / $total) * 100));
    }

    public function getNextMaterial(): ?LearningMaterial
    {
        $materials = $this->orderedCurriculumMaterials();
        if ($materials->isEmpty()) {
            return null;
        }

        $completedIds = Schema::hasTable('learning_material_completions')
            ? $this->materialCompletions()->pluck('learning_material_id')->all()
            : [];

        $next = $materials->first(fn (LearningMaterial $mat): bool => ! in_array($mat->id, $completedIds, true));

        return $next ?? $materials->first();
    }

    /**
     * Determine whether this E-Learning enrollment qualifies for an automatic E-Certificate:
     * - Must have at least 1 material and 100% materials completed.
     * - If the product has published exams/quizzes, student must pass KKM (score >= passing_score) for all of them.
     * - If the product has NO published quizzes, 100% material completion alone qualifies!
     */
    public function isEligibleForElearningCertificate(): bool
    {
        if ($this->getTotalMaterialsCount() <= 0 || $this->getProgressPercentage() < 100) {
            return false;
        }

        $publishedExams = Exam::query()
            ->where('is_published', true)
            ->when(
                $this->batch_id,
                fn ($q) => $q->where('batch_id', $this->batch_id),
                fn ($q) => $q->where('product_id', $this->product_id)
            )
            ->get();

        if ($publishedExams->isEmpty()) {
            return true;
        }

        $gradesByExam = StudentGrade::where('user_id', $this->user_id)
            ->whereIn('exam_id', $publishedExams->pluck('id'))
            ->get()
            ->keyBy('exam_id');

        foreach ($publishedExams as $exam) {
            $grade = $gradesByExam->get($exam->id);
            $passingScore = (float) ($exam->passing_score ?? 70);

            if (! $grade || (float) $grade->score < $passingScore) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get attendance statistics for this enrollment's student across the batch/product learning sessions.
     *
     * @return array{hadir: int, izin: int, sakit: int, alpha: int, total: int, percentage: float}
     */
    public function attendanceSummary(): array
    {
        $sessionIds = LearningSession::query()
            ->when(
                $this->batch_id,
                fn ($q) => $q->where('batch_id', $this->batch_id),
                fn ($q) => $q->where('product_id', $this->product_id)
            )
            ->pluck('id');

        if ($sessionIds->isEmpty()) {
            return [
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alpha' => 0,
                'total' => 0,
                'percentage' => 0.0,
            ];
        }

        $attendances = Attendance::whereIn('learning_session_id', $sessionIds)
            ->where('user_id', $this->user_id)
            ->get();

        $hadir = $attendances->where('status', 'hadir')->count();
        $izin = $attendances->where('status', 'izin')->count();
        $sakit = $attendances->where('status', 'sakit')->count();
        $alpha = $attendances->where('status', 'alpha')->count();
        $total = $attendances->count();

        $percentage = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,
            'total' => $total,
            'percentage' => $percentage,
        ];
    }

    /**
     * Calculate average exam score for this enrollment.
     */
    public function averageScore(): ?float
    {
        $grades = $this->studentGrades()->get(['score', 'bonus_score']);
        if ($grades->isEmpty()) {
            return null;
        }

        $avg = $grades->avg(fn (StudentGrade $g): float => min(100.0, (float) $g->score + (float) ($g->bonus_score ?? 0)));

        return $avg !== null ? round((float) $avg, 2) : null;
    }

    public function finalScoreWithBonus(?float $overrideBonus = null): float
    {
        $avg = $this->averageScore() ?? 0.0;
        $bonus = $overrideBonus !== null ? $overrideBonus : (float) ($this->bonus_score ?? 0.0);

        return min(100.0, round($avg + $bonus, 2));
    }
}
