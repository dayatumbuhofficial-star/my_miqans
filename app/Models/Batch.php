<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'code',
        'ketua_protokoler_id',
        'quota',
        'start_date',
        'end_date',
        'status',
        'is_open_registration',
        'duration_months',
        'registration_fee',
        'monthly_tuition_fee',
        'tuition_due_day',
        'tuition_schedule',
        'community_group_id',
        'meeting_frequency_label',
        'meetings_per_week',
    ];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'meetings_per_week' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_open_registration' => 'boolean',
            'duration_months' => 'integer',
            'registration_fee' => 'decimal:2',
            'monthly_tuition_fee' => 'decimal:2',
            'tuition_due_day' => 'integer',
            'tuition_schedule' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function ketuaProtokoler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_protokoler_id');
    }

    public function communityGroup(): BelongsTo
    {
        return $this->belongsTo(CommunityGroup::class, 'community_group_id');
    }

    public function mentors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_mentors')->withTimestamps();
    }

    public function protokolers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_protokolers')->withTimestamps();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function learningSessions(): HasMany
    {
        return $this->hasMany(LearningSession::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function communityGroups(): HasMany
    {
        return $this->hasMany(CommunityGroup::class);
    }

    public function academicCalendarEvents(): HasMany
    {
        return $this->hasMany(AcademicCalendarEvent::class);
    }

    /**
     * Effective registration fee (batch registration_fee or fallback to product price).
     */
    public function effectiveRegistrationFee(): float
    {
        if ((float) $this->registration_fee > 0) {
            return (float) $this->registration_fee;
        }

        return (float) ($this->product?->price ?? 0);
    }

    /**
     * Effective monthly tuition fee (batch monthly_tuition_fee or fallback to product monthly_fee).
     */
    public function effectiveMonthlyTuitionFee(): float
    {
        if ((float) $this->monthly_tuition_fee > 0) {
            return (float) $this->monthly_tuition_fee;
        }

        return (float) ($this->product?->monthly_fee ?? 0);
    }

    /**
     * Effective duration in months.
     */
    public function effectiveDurationMonths(): int
    {
        if ((int) $this->duration_months > 0) {
            return (int) $this->duration_months;
        }

        return max(1, (int) ($this->product?->billing_months ?? 6));
    }

    /**
     * Ensure a dedicated CommunityGroup exists and is linked to this Batch.
     */
    public function ensureCommunityGroup(): CommunityGroup
    {
        if ($this->community_group_id && $this->communityGroup) {
            return $this->communityGroup;
        }

        $existing = CommunityGroup::where('batch_id', $this->id)
            ->where('type', 'batch')
            ->first();

        if (! $existing) {
            $slugBase = Str::slug('grup-' . ($this->code ?: $this->name));
            $slug = $slugBase ?: ('grup-batch-' . $this->id);
            $counter = 1;
            while (CommunityGroup::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . (++$counter);
            }

            $existing = CommunityGroup::create([
                'name' => 'Grup ' . $this->name,
                'slug' => $slug,
                'type' => 'batch',
                'product_id' => $this->product_id,
                'batch_id' => $this->id,
                'description' => "Grup diskusi & pengumuman resmi peserta Intensive Class {$this->name}.",
                'is_active' => true,
                'is_locked' => false,
                'created_by' => Auth::id(),
            ]);
        }

        if (Schema::hasColumn('batches', 'community_group_id') && (int) $this->community_group_id !== (int) $existing->id) {
            $this->update(['community_group_id' => $existing->id]);
        }

        return $existing;
    }

    /**
     * Ensure all active enrollments of this batch are registered members of the linked CommunityGroup.
     */
    public function syncCommunityMembers(): int
    {
        $group = $this->ensureCommunityGroup();
        $userIds = $this->enrollments()
            ->where('status', 'active')
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $added = 0;
        foreach ($userIds as $uid) {
            $member = CommunityGroupMember::firstOrCreate(
                [
                    'community_group_id' => $group->id,
                    'user_id' => $uid,
                ],
                [
                    'role' => 'member',
                    'joined_at' => now(),
                ]
            );
            if ($member->wasRecentlyCreated) {
                $added++;
            }
        }

        return $added;
    }

    /**
     * Build a default locked monthly tuition schedule array based on start_date, duration_months, tuition_due_day, and monthly_tuition_fee.
     *
     * @return list<array{month: int, label: string, due_date: string, amount: float, locked: bool}>
     */
    public function buildTuitionSchedule(
        ?int $durationMonths = null,
        ?float $monthlyFee = null,
        ?int $dueDay = null,
        ?Carbon $startDate = null,
        bool $locked = true
    ): array {
        $months = max(1, min(36, $durationMonths ?? $this->effectiveDurationMonths()));
        $amount = max(0.0, $monthlyFee ?? $this->effectiveMonthlyTuitionFee());
        $day = max(1, min(28, $dueDay ?? (int) ($this->tuition_due_day ?: 5)));
        $anchor = ($startDate ?? $this->start_date ?? now())->copy()->startOfMonth();

        $schedule = [];
        for ($m = 1; $m <= $months; $m++) {
            $monthDate = $anchor->copy()->addMonthsNoOverflow($m - 1);
            $dueDate = $monthDate->copy()->day(min($day, $monthDate->daysInMonth));

            $schedule[] = [
                'month' => $m,
                'label' => "Bulan {$m} - " . $dueDate->translatedFormat('M Y'),
                'due_date' => $dueDate->toDateString(),
                'amount' => $amount,
                'locked' => $locked,
            ];
        }

        return $schedule;
    }
}
