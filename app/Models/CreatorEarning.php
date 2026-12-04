<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorEarning extends Model
{
    use HasFactory;

    protected $fillable = [
        'creator_id',
        'product_id',
        'order_id',
        'buyer_user_id',
        'gross_amount',
        'platform_fee_percent',
        'platform_fee_amount',
        'net_creator_amount',
        'status',
        'payout_id',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee_percent' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'net_creator_amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function buyerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(CreatorPayout::class, 'payout_id');
    }
}
