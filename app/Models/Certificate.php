<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_number',
        'enrollment_id',
        'user_id',
        'product_id',
        'batch_id',
        'final_score',
        'bonus_score',
        'attendance_rate',
        'predicate',
        'notes',
        'issued_at',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'bonus_score' => 'decimal:2',
            'attendance_rate' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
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

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
