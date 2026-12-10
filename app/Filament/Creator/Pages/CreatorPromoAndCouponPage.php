<?php

namespace App\Filament\Creator\Pages;

use App\Models\Coupon;
use App\Models\Product;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CreatorPromoAndCouponPage extends Page
{
    protected static ?string $slug = 'promos-and-coupons';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Promo & Kupon';

    protected static ?string $title = 'Promo Harga Coret & Kupon Diskon Kreator';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.creator.pages.creator-promo-and-coupon-page';

    /** @var array<int, array{price: string, compare_at_price: string}> */
    public array $productPromos = [];

    /** @var array<string, mixed> */
    public array $couponForm = [
        'code' => '',
        'discount_type' => 'percent',
        'discount_value' => '15',
        'max_uses' => '100',
        'valid_until' => '',
        'applicable_product_ids' => [],
    ];

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(): void
    {
        $this->loadProductPromos();
    }

    protected function loadProductPromos(): void
    {
        $products = Product::where('creator_id', Auth::id())
            ->where('type', 'digital_product')
            ->orderByDesc('id')
            ->get();

        $this->productPromos = [];
        foreach ($products as $p) {
            $this->productPromos[$p->id] = [
                'price' => (string) ((int) $p->price),
                'compare_at_price' => $p->compare_at_price ? (string) ((int) $p->compare_at_price) : '',
            ];
        }
    }

    public function saveProductPromo(int $productId): void
    {
        $product = Product::where('creator_id', Auth::id())->find($productId);
        if (! $product) {
            return;
        }

        $row = $this->productPromos[$productId] ?? [];
        $price = max(0, (float) ($row['price'] ?? $product->price));
        $compare = filled($row['compare_at_price'] ?? null) ? max(0, (float) $row['compare_at_price']) : null;

        if ($compare !== null && $compare <= $price) {
            Notification::make()
                ->title('Harga Coret harus lebih tinggi dari Harga Promo Aktif.')
                ->danger()
                ->send();

            return;
        }

        $product->update([
            'price' => $price,
            'compare_at_price' => $compare,
        ]);

        Notification::make()
            ->title("Promo harga produk \"{$product->name}\" berhasil disimpan!")
            ->success()
            ->send();
    }

    public function clearProductPromo(int $productId): void
    {
        $product = Product::where('creator_id', Auth::id())->find($productId);
        if (! $product) {
            return;
        }

        $product->update(['compare_at_price' => null]);
        $this->loadProductPromos();

        Notification::make()
            ->title("Harga coret pada \"{$product->name}\" dihapus.")
            ->info()
            ->send();
    }

    public function createCoupon(): void
    {
        $code = strtoupper(trim((string) ($this->couponForm['code'] ?? '')));
        $this->couponForm['code'] = $code;

        $this->validate([
            'couponForm.code' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', Rule::unique('coupons', 'code')],
            'couponForm.discount_type' => ['required', 'in:percent,fixed'],
            'couponForm.discount_value' => ['required', 'numeric', 'min:1'],
            'couponForm.max_uses' => ['nullable', 'integer', 'min:1'],
            'couponForm.valid_until' => ['nullable', 'date'],
        ], [
            'couponForm.code.unique' => 'Kode kupon sudah digunakan. Pilih kode lain.',
        ]);

        $myProductIds = Product::where('creator_id', Auth::id())->pluck('id')->all();
        $selectedIds = array_values(array_intersect(
            $myProductIds,
            array_map('intval', (array) ($this->couponForm['applicable_product_ids'] ?? []))
        ));

        Coupon::create([
            'creator_id' => Auth::id(),
            'code' => $code,
            'discount_type' => $this->couponForm['discount_type'],
            'discount_value' => (float) $this->couponForm['discount_value'],
            'max_uses' => filled($this->couponForm['max_uses'] ?? null) ? (int) $this->couponForm['max_uses'] : null,
            'valid_from' => now(),
            'valid_until' => filled($this->couponForm['valid_until'] ?? null) ? $this->couponForm['valid_until'] : null,
            'is_active' => true,
            'is_alumni_only' => false,
            'applicable_product_ids' => $selectedIds !== [] ? $selectedIds : null,
        ]);

        $this->couponForm = [
            'code' => '',
            'discount_type' => 'percent',
            'discount_value' => '15',
            'max_uses' => '100',
            'valid_until' => '',
            'applicable_product_ids' => [],
        ];

        Notification::make()
            ->title("Kupon promo \"{$code}\" berhasil dibuat!")
            ->success()
            ->send();
    }

    public function toggleCoupon(int $couponId): void
    {
        $coupon = Coupon::where('creator_id', Auth::id())->find($couponId);
        if (! $coupon) {
            return;
        }

        $coupon->update(['is_active' => ! $coupon->is_active]);

        Notification::make()
            ->title("Kupon {$coupon->code} " . ($coupon->is_active ? 'diaktifkan.' : 'dinonaktifkan.'))
            ->success()
            ->send();
    }

    public function deleteCoupon(int $couponId): void
    {
        $coupon = Coupon::where('creator_id', Auth::id())->find($couponId);
        if (! $coupon) {
            return;
        }

        $coupon->delete();

        Notification::make()
            ->title('Kupon promo dihapus.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $products = Product::where('creator_id', Auth::id())
            ->where('type', 'digital_product')
            ->orderByDesc('id')
            ->get();

        $coupons = Coupon::where('creator_id', Auth::id())
            ->orderByDesc('id')
            ->get();

        return [
            'products' => $products,
            'coupons' => $coupons,
        ];
    }
}
