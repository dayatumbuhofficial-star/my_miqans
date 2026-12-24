<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningSessionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_session_id',
        'sort_order',
        'title',
        'mentor_id',
        'start_time',
        'duration_minutes',
        'meeting_url',
        'material_url',
        'attachment_path',
        'summary',
        'is_completed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'duration_minutes' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if ($item->sort_order === null || $item->sort_order < 1) {
                $item->sort_order = 1;
            }

            if ($item->is_completed) {
                if ($item->completed_at === null) {
                    $item->completed_at = now();
                }
            } else {
                $item->completed_at = null;
            }
        });
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }
}
