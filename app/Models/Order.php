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
        'affiliate_profile_id',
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
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'paid_at',
        'follow_up_history',
        'followed_up_by_id',
        'followed_up_by_name',
        'followed_up_at',
        'finance_verified_by',
        'finance_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_at' => 'datetime',
            'follow_up_history' => 'array',
            'followed_up_at' => 'datetime',
            'finance_verified_at' => 'datetime',
        ];
    }

    public function followedUpBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'followed_up_by_id');
    }

    public function financeVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_verified_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function affiliateProfile(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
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

    /**
     * Whether this order uses Manual payment (Bank Transfer / Static QRIS) requiring Finance verification.
     */
    public function isManualPayment(): bool
    {
        $this->loadMissing(['latestPaymentTransaction.paymentChannel', 'latestPaymentTransaction.paymentGateway']);
        $tx = $this->latestPaymentTransaction;

        if (! $tx) {
            return true;
        }

        if ($tx->paymentChannel) {
            return (bool) $tx->paymentChannel->is_manual;
        }

        $gatewayCode = strtolower((string) ($tx->paymentGateway?->code ?? ''));
        if ($gatewayCode !== '') {
            return str_contains($gatewayCode, 'manual');
        }

        return true;
    }

    /**
     * Human-readable referral owner label (AffiliateProfile -> Affiliate User -> CRM PIC -> Referral Code -> Direct).
     */
    public function referralDisplayLabel(): string
    {
        $this->loadMissing(['affiliateProfile', 'referrer', 'user.crmPic']);

        if ($this->affiliateProfile) {
            return $this->affiliateProfile->channelShortPrefix() . ': ' . $this->affiliateProfile->name;
        }

        if ($this->referrer) {
            return 'Affiliate: ' . $this->referrer->name;
        }

        if ($this->user?->crmPic) {
            return 'PIC: ' . $this->user->crmPic->name;
        }

        if (filled($this->referral_code)) {
            return 'Ref: ' . $this->referral_code;
        }

        return 'Direct';
    }

    /**
     * Structured referral badge label & color palette for Orders table.
     *
     * @return array{label: string, bg: string, color: string, border: string}
     */
    public function referralBadgeMeta(): array
    {
        $this->loadMissing(['affiliateProfile', 'referrer', 'user.crmPic']);

        if ($this->affiliateProfile) {
            $colors = $this->affiliateProfile->channelBadgeColors();

            return [
                'label' => $this->affiliateProfile->channelShortPrefix() . ': ' . $this->affiliateProfile->name,
                'bg' => $colors['bg'],
                'color' => $colors['color'],
                'border' => $colors['border'],
            ];
        }

        if ($this->referrer) {
            return [
                'label' => 'Affiliate: ' . $this->referrer->name,
                'bg' => '#f5f3ff',
                'color' => '#6d28d9',
                'border' => '#ddd6fe',
            ];
        }

        if ($this->user?->crmPic) {
            return [
                'label' => 'PIC: ' . $this->user->crmPic->name,
                'bg' => '#061E3A',
                'color' => '#F4D57B',
                'border' => '#061E3A',
            ];
        }

        if (filled($this->referral_code)) {
            return [
                'label' => 'Ref: ' . $this->referral_code,
                'bg' => '#eff6ff',
                'color' => '#1d4ed8',
                'border' => '#bfdbfe',
            ];
        }

        return [
            'label' => 'Direct',
            'bg' => '#f8fafc',
            'color' => '#64748b',
            'border' => '#e2e8f0',
        ];
    }

    /**
     * Deduplicated product/program names for this order.
     *
     * @return list<string>
     */
    public function productTitles(): array
    {
        $this->loadMissing(['items.product', 'items.productVariant']);
        $names = [];
        foreach ($this->items as $item) {
            if (! $item->product) {
                continue;
            }
            $variant = $item->displayVariantName();
            $label = $variant
                ? "{$item->product->name} ({$variant})"
                : (string) $item->product->name;
            $names[$label] = $label;
        }

        return array_values($names);
    }

    /**
     * Build WhatsApp Follow-Up URL using configurable stage template (1..5).
     */
    public function whatsappFollowUpStageUrl(int $stage): ?string
    {
        $this->loadMissing(['user', 'items.product', 'items.productVariant', 'latestPaymentTransaction']);

        $phone = $this->user?->phone;
        if (blank($phone)) {
            return null;
        }

        $stage = max(1, min(5, $stage));
        $settings = app(\App\Services\SiteSettingService::class);
        $defaults = \App\Services\SiteSettingService::defaultOrderFollowUpTemplates();
        $template = (string) $settings->get("order_followup_template_{$stage}", $defaults[$stage] ?? '');

        $buyerName = $this->user?->name ?? 'Sahabat MIQANS';
        $productNames = implode(', ', $this->productTitles()) ?: 'Program MIQA';
        $amount = 'Rp ' . number_format((float) $this->grand_total, 0, ',', '.');
        $payUrl = $this->latestPaymentTransaction?->payment_url ?: route('orders.invoice.view', $this);

        $message = str_replace(
            ['{nama}', '{no_order}', '{program}', '{total}', '{link_bayar}'],
            [$buyerName, (string) $this->order_number, $productNames, $amount, $payUrl],
            $template
        );

        return \App\Support\PhoneNormalizer::whatsappUrl($phone, $message);
    }
}
