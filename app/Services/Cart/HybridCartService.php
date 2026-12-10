<?php

namespace App\Services\Cart;

use App\Models\Batch;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HybridCartService
{
    public const SESSION_CART_KEY = 'miqa_hybrid_cart';

    public const SESSION_COUPON_KEY = 'miqa_coupon_code';

    public const SESSION_UTM_SOURCE_KEY = 'miqa_utm_source';

    public const SESSION_UTM_CAMPAIGN_KEY = 'miqa_utm_campaign';

    /**
     * Capture UTM parameters from request query string into session.
     */
    public function captureUtm(Request $request): void
    {
        if ($request->filled('utm_source')) {
            session([self::SESSION_UTM_SOURCE_KEY => (string) $request->query('utm_source')]);
        }

        if ($request->filled('utm_campaign')) {
            session([self::SESSION_UTM_CAMPAIGN_KEY => (string) $request->query('utm_campaign')]);
        }
    }

    /**
     * Get all cart items keyed by rowId.
     *
     * @return array<string, array{
     *     row_id: string,
     *     product_id: int,
     *     product_name: string,
     *     product_slug: string,
     *     product_type: string,
     *     thumbnail: ?string,
     *     batch_id: ?int,
     *     batch_name: ?string,
     *     product_variant_id: ?int,
     *     variant_name: ?string,
     *     quantity: int,
     *     unit_price: float,
     *     subtotal: float,
     *     has_monthly_billing: bool,
     *     monthly_fee: ?float,
     *     billing_months: ?int
     * }>
     */
    public function items(): array
    {
        return session(self::SESSION_CART_KEY, []);
    }

    /**
     * Total quantity of items in cart.
     */
    public function count(): int
    {
        return (int) collect($this->items())->sum('quantity');
    }

    /**
     * Total subtotal before discount and shipping.
     */
    public function subtotal(): float
    {
        return (float) collect($this->items())->sum('subtotal');
    }

    /**
     * Determine whether the cart contains any physical merchandise items.
     */
    public function hasMerchandise(): bool
    {
        return collect($this->items())->contains(
            fn (array $item): bool => $item['product_type'] === 'merchandise'
        );
    }

    /**
     * Total weight in grams for all physical merchandise items in the cart.
     */
    public function totalWeightGrams(): int
    {
        $total = 0;

        foreach ($this->items() as $item) {
            if (($item['product_type'] ?? '') !== 'merchandise') {
                continue;
            }

            $weightPerUnit = (int) ($item['weight_grams'] ?? 0);
            if ($weightPerUnit <= 0 && ! empty($item['product_variant_id'])) {
                $variant = ProductVariant::find($item['product_variant_id']);
                $weightPerUnit = (int) ($variant?->weight_grams ?? 250);
            }

            $total += max(1, $weightPerUnit) * max(1, (int) ($item['quantity'] ?? 1));
        }

        return $total;
    }

    /**
     * Add a product (Kelas Full Stack, Short Class, Produk Digital, or Produk Fisik) to the hybrid cart.
     */
    public function add(
        Product $product,
        int $quantity = 1,
        ?int $batchId = null,
        ?int $variantId = null,
        ?string $paymentScheme = null
    ): string {
        $quantity = max(1, $quantity);
        $batch = null;
        $variant = null;
        $unitPrice = (float) $product->price;
        $resolvedScheme = 'full';

        if ($product->type === 'batch_class') {
            if (! $batchId) {
                throw ValidationException::withMessages([
                    'batch_id' => 'Silakan pilih Batch kelas yang tersedia.',
                ]);
            }

            $batch = Batch::where('id', $batchId)
                ->where('product_id', $product->id)
                ->whereIn('status', ['open', 'ongoing'])
                ->first();

            if (! $batch) {
                throw ValidationException::withMessages([
                    'batch_id' => 'Batch yang dipilih tidak tersedia untuk pendaftaran.',
                ]);
            }

            $quantity = 1; // Class enrollment is 1 per student order item
            $resolvedScheme = $this->resolvePaymentScheme($product, $paymentScheme);
        } elseif ($product->type === 'short_class') {
            $quantity = 1;
            $resolvedScheme = $this->resolvePaymentScheme($product, $paymentScheme);
        } elseif ($product->type === 'digital_product') {
            $quantity = 1;
            $resolvedScheme = 'full';
        } elseif ($product->type === 'merchandise') {
            if (! $variantId) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Silakan pilih ukuran / varian produk fisik.',
                ]);
            }

            $variant = ProductVariant::where('id', $variantId)
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Varian produk fisik tidak ditemukan.',
                ]);
            }

            if ($variant->stock !== null && $variant->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok varian {$variant->name} hanya tersisa {$variant->stock} pcs.",
                ]);
            }

            $unitPrice = $variant->effectivePrice($product);
        }

        // Optional package/variant pricing for non-merchandise products (batch_class, short_class, digital_product)
        if ($product->type !== 'merchandise') {
            if ($variantId) {
                $variant = ProductVariant::where('id', $variantId)
                    ->where('product_id', $product->id)
                    ->where('is_active', true)
                    ->first();

                if (! $variant) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Paket / varian produk tidak ditemukan atau tidak aktif.',
                    ]);
                }
            } else {
                $variant = $product->activeVariants()->first();
            }

            if ($variant) {
                if ($variant->stock !== null && $variant->stock <= 0) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => "Kuota untuk paket {$variant->name} sudah habis.",
                    ]);
                }

                $unitPrice = $variant->effectivePrice($product);
            }
        }

        $rowId = sprintf(
            'p%d_b%d_v%d_%s',
            $product->id,
            $batch?->id ?? 0,
            $variant?->id ?? 0,
            $resolvedScheme
        );

        $items = $this->items();

        if (isset($items[$rowId]) && $product->type === 'merchandise') {
            $newQty = $items[$rowId]['quantity'] + $quantity;
            if ($variant && $variant->stock !== null && $variant->stock < $newQty) {
                $newQty = $variant->stock;
            }
            $items[$rowId]['quantity'] = $newQty;
            $items[$rowId]['subtotal'] = $newQty * $unitPrice;
        } else {
            $items[$rowId] = [
                'row_id' => $rowId,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_slug' => $product->slug,
                'product_type' => $product->type,
                'category_name' => $product->category?->name,
                'thumbnail' => $product->thumbnail,
                'batch_id' => $batch?->id,
                'batch_name' => $batch?->name,
                'product_variant_id' => $variant?->id,
                'variant_name' => $variant?->name,
                'weight_grams' => $variant ? (int) ($variant->weight_grams ?: 250) : 0,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $quantity * $unitPrice,
                'payment_scheme' => $resolvedScheme,
                'duration_months' => $product->duration_months ? (int) $product->duration_months : null,
                'has_monthly_billing' => $product->supportsInstallment(),
                'monthly_fee' => $product->monthly_fee ? (float) $product->monthly_fee : null,
                'billing_months' => $product->effectiveBillingMonths() ?: null,
                'is_alumni_only' => (bool) $product->is_alumni_only,
            ];
        }

        session([self::SESSION_CART_KEY => $items]);

        return $rowId;
    }

    /**
     * Resolve effective payment_scheme ('full' or 'installment') for class products.
     */
    protected function resolvePaymentScheme(Product $product, ?string $requested): string
    {
        $supportsInstallment = $product->supportsInstallment();
        $allowsFull = (bool) $product->allow_full_payment;

        if ($requested === 'installment' && $supportsInstallment) {
            return 'installment';
        }

        if ($requested === 'full' && $allowsFull) {
            return 'full';
        }

        // Default when not explicitly specified:
        // If product only allows installment or is a legacy batch_class with monthly SPP enabled, default to installment.
        if ($supportsInstallment && (! $allowsFull || ($product->type === 'batch_class' && $product->has_monthly_billing))) {
            return 'installment';
        }

        return 'full';
    }

    /**
     * Update quantity of an item in the cart.
     */
    public function updateQuantity(string $rowId, int $quantity): void
    {
        $items = $this->items();

        if (! isset($items[$rowId])) {
            return;
        }

        if ($quantity <= 0) {
            $this->remove($rowId);

            return;
        }

        if ($items[$rowId]['product_type'] !== 'merchandise') {
            $quantity = 1;
        } elseif ($items[$rowId]['product_variant_id']) {
            $variant = ProductVariant::find($items[$rowId]['product_variant_id']);
            if ($variant && $quantity > $variant->stock) {
                $quantity = max(1, $variant->stock);
            }
        }

        $items[$rowId]['quantity'] = $quantity;
        $items[$rowId]['subtotal'] = $quantity * (float) $items[$rowId]['unit_price'];

        session([self::SESSION_CART_KEY => $items]);
    }

    /**
     * Remove a specific item row from the cart.
     */
    public function remove(string $rowId): void
    {
        $items = $this->items();
        unset($items[$rowId]);
        session([self::SESSION_CART_KEY => $items]);
    }

    /**
     * Clear cart and applied coupon.
     */
    public function clear(): void
    {
        session()->forget([
            self::SESSION_CART_KEY,
            self::SESSION_COUPON_KEY,
        ]);
    }

    /**
     * Validate and return a Coupon model by code.
     */
    public function findValidCoupon(?string $code): ?Coupon
    {
        if (blank($code)) {
            return null;
        }

        $normalized = strtoupper(trim($code));

        $coupon = Coupon::where('code', $normalized)
            ->where('is_active', true)
            ->first();

        if (! $coupon) {
            return null;
        }

        if ($coupon->valid_from && now()->lt($coupon->valid_from)) {
            return null;
        }

        if ($coupon->valid_until && now()->gt($coupon->valid_until)) {
            return null;
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return null;
        }

        return $coupon;
    }

    /**
     * Calculate eligible subtotal in the current cart for a creator-scoped or product-scoped coupon.
     */
    public function eligibleSubtotalForCoupon(Coupon $coupon): float
    {
        $hasCreatorScope = filled($coupon->creator_id);
        $allowedIds = is_array($coupon->applicable_product_ids)
            ? array_values(array_filter(array_map('intval', $coupon->applicable_product_ids)))
            : [];

        if (! $hasCreatorScope && $allowedIds === []) {
            return $this->subtotal();
        }

        $items = $this->items();
        if ($items === []) {
            return 0.0;
        }

        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values()->all();
        $productsById = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $eligible = 0.0;
        foreach ($items as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $prod = $productsById->get($pid);
            if (! $prod) {
                continue;
            }
            if ($hasCreatorScope && (int) $prod->creator_id !== (int) $coupon->creator_id) {
                continue;
            }
            if ($allowedIds !== [] && ! in_array($pid, $allowedIds, true)) {
                continue;
            }
            $eligible += (float) ($item['unit_price'] ?? 0) * max(1, (int) ($item['quantity'] ?? 1));
        }

        return round($eligible, 2);
    }

    public function isCouponEligibleForCart(Coupon $coupon): bool
    {
        $hasScope = filled($coupon->creator_id) || (is_array($coupon->applicable_product_ids) && count($coupon->applicable_product_ids) > 0);
        if (! $hasScope) {
            return true;
        }

        return $this->eligibleSubtotalForCoupon($coupon) > 0;
    }

    /**
     * Calculate discount amount for a given subtotal and coupon.
     */
    public function calculateDiscount(float $subtotal, ?Coupon $coupon): float
    {
        if (! $coupon || $subtotal <= 0) {
            return 0.0;
        }

        $hasScope = filled($coupon->creator_id) || (is_array($coupon->applicable_product_ids) && count($coupon->applicable_product_ids) > 0);
        $base = $hasScope ? min($subtotal, $this->eligibleSubtotalForCoupon($coupon)) : $subtotal;

        if ($base <= 0) {
            return 0.0;
        }

        if ($coupon->discount_type === 'percent') {
            $discount = round($base * ((float) $coupon->discount_value / 100), 2);
        } else {
            $discount = (float) $coupon->discount_value;
        }

        return min($base, max(0.0, $discount));
    }

    /**
     * Determine whether the given user is eligible to use the coupon.
     */
    public function isCouponEligibleForUser(Coupon $coupon, ?User $user): bool
    {
        if (! $coupon->is_alumni_only) {
            return true;
        }

        return $user !== null && $user->isAlumni();
    }

    /**
     * Determine whether the given user is eligible to purchase the product.
     */
    public function canUserPurchaseProduct(Product $product, ?User $user): bool
    {
        if (! $product->is_alumni_only) {
            return true;
        }

        return $user !== null && $user->isAlumni();
    }
}
