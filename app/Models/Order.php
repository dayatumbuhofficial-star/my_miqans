<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'referred_by_user_id',
        'referral_code',
        'coupon_id',
        'subtotal',
        'discount_amount',
        'shipping_cost',
        'grand_total',
        'payment_status',
        'fulfillment_status',
        'shipping_address',
        'courier',
        'tracking_number',
        'utm_source',
        'utm_campaign',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function affiliateCommission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    public function creatorEarnings(): HasMany
    {
        return $this->hasMany(CreatorEarning::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function paymentTransactions(): MorphMany
    {
        return $this->morphMany(PaymentTransaction::class, 'payable');
    }

    public function latestPaymentTransaction(): MorphOne
    {
        return $this->morphOne(PaymentTransaction::class, 'payable')->latestOfMany();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Build status-aware WhatsApp Follow Up URL for this order.
     */
    public function whatsappFollowUpUrl(): ?string
    {
        $this->loadMissing(['user', 'items.product', 'latestPaymentTransaction']);

        $phone = $this->user?->phone;
        if (blank($phone)) {
            return null;
        }

        $buyerName = $this->user?->name ?? 'Sahabat MIQANS';
        $productNames = $this->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Program MIQA';
        $amount = 'Rp ' . number_format((float) $this->grand_total, 0, ',', '.');
        $payUrl = $this->latestPaymentTransaction?->payment_url ?? url('/miqans/orders');

        $message = match ($this->payment_status) {
            'pending' => "Assalamu'alaikum {$buyerName}, kami dari Tim My MIQANS ingin mengingatkan pesanan Anda #{$this->order_number} ({$productNames}) senilai {$amount} yang masih menunggu pembayaran. Silakan selesaikan pembayaran melalui tautan berikut: {$payUrl}. Terima kasih.",
            'waiting_verification' => "Assalamu'alaikum {$buyerName}, terima kasih telah mengunggah bukti transfer untuk pesanan #{$this->order_number} ({$productNames}) senilai {$amount}. Saat ini pembayaran Anda sedang diverifikasi oleh Tim Keuangan MIQA. Mohon ditunggu ya.",
            'paid' => "Assalamu'alaikum {$buyerName}, terima kasih atas pembayaran pesanan #{$this->order_number} ({$productNames}) yang telah LUNAS. Anda dapat langsung mengakses kelas/materi melalui Panel MIQANS (" . url('/miqans') . ')' . ($this->fulfillment_status !== 'not_required' ? ' dan memantau status pengiriman merchandise Anda di menu Pesanan Saya.' : '.'),
            default => "Assalamu'alaikum {$buyerName}, kami dari Tim My MIQANS ingin menindaklanjuti pesanan Anda #{$this->order_number} ({$productNames}). Jika ada kendala silakan balas pesan ini.",
        };

        return \App\Support\PhoneNormalizer::whatsappUrl($phone, $message);
    }
}
