<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'price',
        'compare_at_price',
        'description',
        'sku',
        'price_adjustment',
        'stock',
        'weight_grams',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'price_adjustment' => 'decimal:2',
            'stock' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Resolve effective price: explicit variant price if set, otherwise product base price + price_adjustment.
     */
    public function effectivePrice(?Product $product = null): float
    {
        if ($this->price !== null) {
            return (float) $this->price;
        }

        $base = (float) ($product?->price ?? $this->product?->price ?? 0);

        return max(0.0, $base + (float) ($this->price_adjustment ?? 0));
    }

    /**
     * Calculate discount percentage when compare_at_price is higher than effective price.
     */
    public function discountPercent(?Product $product = null): int
    {
        if ($this->compare_at_price === null) {
            return 0;
        }

        $compare = (float) $this->compare_at_price;
        $effective = $this->effectivePrice($product);

        if ($compare <= 0 || $compare <= $effective) {
            return 0;
        }

        return (int) round((($compare - $effective) / $compare) * 100);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
