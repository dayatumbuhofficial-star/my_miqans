<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class AcademicCalendarEvent extends Model
{
    use HasFactory;

    public const EVENT_TYPES = [
        'spp_reminder' => 'Pengingat & Jatuh Tempo Biaya Pendidikan (In-App)',
        'exam_uas' => 'Jadwal Ujian / UAS',
        'learning_session_extra' => 'Sesi Tambahan / Orientasi',
        'academic_holiday' => 'Hari Libur Akademik',
        'graduation' => 'Wisuda & Kelulusan',
        'other' => 'Agenda Akademik Lainnya',
    ];

    protected $fillable = [
        'batch_id',
        'title',
        'event_type',
        'event_date',
        'start_time',
        'end_time',
        'description',
        'auto_notify_in_app',
        'notify_days_before',
        'spp_month_number',
        'notified_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'auto_notify_in_app' => 'boolean',
            'notify_days_before' => 'integer',
            'spp_month_number' => 'integer',
            'notified_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::EVENT_TYPES[$this->event_type] ?? ucfirst(str_replace('_', ' ', (string) $this->event_type));
    }

    public function isDueForNotification(?Carbon $today = null): bool
    {
        if ($this->event_type !== 'spp_reminder' || ! $this->auto_notify_in_app || $this->notified_at !== null || ! $this->event_date) {
            return false;
        }

        $nowDate = ($today ?? Carbon::today())->copy()->startOfDay();
        $triggerDate = $this->event_date->copy()->subDays(max(0, (int) $this->notify_days_before))->startOfDay();

        return $nowDate->greaterThanOrEqualTo($triggerDate);
    }
}
