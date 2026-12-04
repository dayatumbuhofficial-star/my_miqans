<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreatorPayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'payout_number',
        'creator_id',
        'amount',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'status',
        'transfer_proof_path',
        'notes',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public static function generatePayoutNumber(): string
    {
        $prefix = 'WD-KREATOR-' . now()->format('Ym') . '-';

        $latest = static::query()
            ->where('payout_number', 'like', "{$prefix}%")
            ->orderByDesc('payout_number')
            ->value('payout_number');

        $next = 1;
        if (is_string($latest) && preg_match('/^WD-KREATOR-\d{6}-(\d+)$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $next);
            $exists = static::where('payout_number', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(CreatorEarning::class, 'payout_id');
    }
}
