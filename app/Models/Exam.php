<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'learning_session_id',
        'product_id',
        'created_by',
        'title',
        'type',
        'description',
        'max_score',
        'duration_minutes',
        'passing_score',
        'available_from',
        'due_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'duration_minutes' => 'integer',
            'passing_score' => 'decimal:2',
            'available_from' => 'datetime',
            'due_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ExamSubmission::class);
    }

    public function studentGrades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }
}
