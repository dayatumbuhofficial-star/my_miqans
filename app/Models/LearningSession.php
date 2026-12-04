<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'product_id',
        'mentor_id',
        'title',
        'meeting_number',
        'month_number',
        'description',
        'scheduled_at',
        'attendance_token',
        'is_attendance_open',
        'attendance_mode',
        'duty_roster',
    ];

    protected function casts(): array
    {
        return [
            'meeting_number' => 'integer',
            'month_number' => 'integer',
            'scheduled_at' => 'datetime',
            'is_attendance_open' => 'boolean',
            'duty_roster' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
