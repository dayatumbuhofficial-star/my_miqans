<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentChannel extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_gateway_id',
        'code',
        'name',
        'fee_flat',
        'fee_percent',
        'is_manual',
        'account_name',
        'account_number',
        'qris_image_path',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fee_flat' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'is_manual' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
