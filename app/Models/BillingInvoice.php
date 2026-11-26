<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class BillingInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'enrollment_id',
        'user_id',
        'month_number',
        'amount',
        'due_date',
        'status',
        'reminded_h3_at',
        'reminded_h0_at',
        'reminded_hplus3_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'month_number' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'reminded_h3_at' => 'datetime',
            'reminded_h0_at' => 'datetime',
            'reminded_hplus3_at' => 'datetime',
            'paid_at' => 'datetime',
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

    public function paymentTransactions(): MorphMany
    {
        return $this->morphMany(PaymentTransaction::class, 'payable');
    }

    public function latestPaymentTransaction(): MorphOne
    {
        return $this->morphOne(PaymentTransaction::class, 'payable')->latestOfMany();
    }
}
