<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_session_id',
        'uploaded_by',
        'mentor_id',
        'title',
        'type',
        'video_source',
        'content_url',
        'video_file_path',
        'video_embed_code',
        'body',
        'attendance_token',
        'is_attendance_open',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_attendance_open' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
