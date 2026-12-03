<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'account_number',
        'opening_balance',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CashAccount $account): void {
            if ($account->is_default) {
                static::where('id', '!=', $account->id ?? 0)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function totalIncome(): float
    {
        return (float) $this->transactions()->where('type', 'income')->sum('amount');
    }

    public function totalExpense(): float
    {
        return (float) $this->transactions()->where('type', 'expense')->sum('amount');
    }

    /**
     * Real-time running balance: opening_balance + sum(income) - sum(expense).
     */
    public function getCurrentBalanceAttribute(): float
    {
        return (float) $this->opening_balance + $this->totalIncome() - $this->totalExpense();
    }
}
