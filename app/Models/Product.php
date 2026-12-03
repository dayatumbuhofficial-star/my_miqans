<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'thumbnail',
        'price',
        'has_monthly_billing',
        'monthly_fee',
        'billing_months',
        'is_active',
        'is_alumni_only',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'has_monthly_billing' => 'boolean',
            'monthly_fee' => 'decimal:2',
            'billing_months' => 'integer',
            'is_active' => 'boolean',
            'is_alumni_only' => 'boolean',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function activeBatches(): HasMany
    {
        return $this->batches()->whereIn('status', ['open', 'ongoing']);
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
