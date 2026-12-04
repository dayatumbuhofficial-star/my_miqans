<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
