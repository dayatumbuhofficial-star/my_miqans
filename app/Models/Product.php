<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    public const PARENT_TYPES = [
        'batch_class' => 'Intensive Class',
        'short_class' => 'Short Class',
        'digital_product' => 'Produk Digital',
        'merchandise' => 'Produk Fisik',
    ];

    public const RETAIL_TYPES = [
        'short_class' => 'Short Class',
        'digital_product' => 'Produk Digital',
        'merchandise' => 'Produk Fisik',
    ];

    /**
     * @return array<string, string>
     */
    public static function retailTypeOptions(): array
    {
        return self::RETAIL_TYPES;
    }

    protected $fillable = [
        'creator_id',
        'name',
        'slug',
        'type',
        'product_category_id',
        'description',
        'thumbnail',
        'price',
        'compare_at_price',
        'has_monthly_billing',
        'monthly_fee',
        'billing_months',
        'duration_months',
        'allow_full_payment',
        'allow_installment',
        'digital_file_path',
        'digital_access_url',
        'is_active',
        'approval_status',
        'rejection_reason',
        'platform_fee_percent',
        'is_alumni_only',
        'affiliate_commission_type',
        'affiliate_commission_value',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'has_monthly_billing' => 'boolean',
            'monthly_fee' => 'decimal:2',
            'billing_months' => 'integer',
            'duration_months' => 'integer',
            'allow_full_payment' => 'boolean',
            'allow_installment' => 'boolean',
            'is_active' => 'boolean',
            'platform_fee_percent' => 'decimal:2',
            'is_alumni_only' => 'boolean',
            'affiliate_commission_value' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function parentTypeOptions(): array
    {
        return self::PARENT_TYPES;
    }

    public static function parentTypeLabel(?string $type): string
    {
        return self::PARENT_TYPES[$type] ?? Str::headline((string) $type);
    }

    /**
     * Labeled options for all learning-capable products (Full Stack, Short Class, E-Learning / Digital).
     *
     * @return array<int, string>
     */
    public static function learningProductOptions(): array
    {
        return static::whereIn('type', ['batch_class', 'short_class', 'digital_product'])
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'name', 'type'])
            ->mapWithKeys(function (Product $product): array {
                $prefix = match ($product->type) {
                    'batch_class' => '[Full Stack]',
                    'short_class' => '[Short Class]',
                    'digital_product' => '[E-Learning]',
                    default => '[Program]',
                };

                return [$product->id => "{$prefix} {$product->name}"];
            })
            ->all();
    }

    public static function isDigitalProductId(mixed $productId): bool
    {
        if (blank($productId)) {
            return false;
        }

        return static::where('id', (int) $productId)
            ->where('type', 'digital_product')
            ->exists();
    }

    public function getParentTypeLabelAttribute(): string
    {
        return static::parentTypeLabel($this->type);
    }

    /**
     * Discount percentage calculated from compare_at_price vs price (0 if no promo).
     */
    public function discountPercent(): int
    {
        $compare = (float) ($this->compare_at_price ?? 0);
        $price = (float) $this->price;

        if ($compare <= 0 || $compare <= $price) {
            return 0;
        }

        return (int) round((($compare - $price) / $compare) * 100);
    }

    /**
     * Whether installment/SPP payment is enabled for this product.
     */
    public function supportsInstallment(): bool
    {
        if (! in_array($this->type, ['batch_class', 'short_class'], true)) {
            return false;
        }

        $months = $this->effectiveBillingMonths();

        return ((bool) $this->allow_installment || (bool) $this->has_monthly_billing)
            && $months > 0
            && (float) $this->monthly_fee > 0;
    }

    /**
     * Effective billing months fallback (billing_months or duration_months).
     */
    public function effectiveBillingMonths(): int
    {
        return (int) ($this->billing_months ?: $this->duration_months ?: 0);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function creatorEarnings(): HasMany
    {
        return $this->hasMany(CreatorEarning::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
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

    public function communityGroups(): HasMany
    {
        return $this->hasMany(CommunityGroup::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopePublished($query)
    {
        return $query->where('is_active', true)->where('approval_status', 'approved');
    }
}
