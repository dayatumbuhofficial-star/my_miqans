<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class CashTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_number',
        'transaction_date',
        'cash_account_id',
        'financial_category_id',
        'type',
        'amount',
        'description',
        'receipt_path',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CashTransaction $tx): void {
            if (blank($tx->transaction_date)) {
                $tx->transaction_date = today()->toDateString();
            }

            if (blank($tx->transaction_number)) {
                $tx->transaction_number = static::generateTransactionNumber($tx->transaction_date);
            }

            if (blank($tx->created_by) && Auth::check()) {
                $tx->created_by = Auth::id();
            }
        });
    }

    public static function generateTransactionNumber(Carbon|string|null $date = null): string
    {
        $carbon = $date instanceof Carbon ? $date : ($date ? Carbon::parse($date) : now());
        $prefix = 'KAS-' . $carbon->format('Ym') . '-';

        $latest = static::where('transaction_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('transaction_number');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (static::where('transaction_number', $candidate)->exists());

        return $candidate;
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'financial_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
