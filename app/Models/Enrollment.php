<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'batch_id',
        'order_id',
        'status',
        'enrolled_at',
    ];

    protected function casts(): array
    {
        return [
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
        $avg = $this->studentGrades()->avg('score');

        return $avg !== null ? round((float) $avg, 2) : null;
    }
}
