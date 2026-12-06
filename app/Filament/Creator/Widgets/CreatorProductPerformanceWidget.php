<?php

namespace App\Filament\Creator\Widgets;

use App\Models\CreatorEarning;
use App\Models\Product;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class CreatorProductPerformanceWidget extends Widget
{
    protected string $view = 'filament.creator.widgets.creator-product-performance-widget';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return ['rows' => collect()];
        }

        $products = Product::with('category')
            ->withCount('learningSessions')
            ->where('creator_id', $userId)
            ->where('type', 'digital_product')
            ->orderByDesc('id')
            ->get();

        $earningsByProduct = CreatorEarning::where('creator_id', $userId)
            ->whereIn('status', ['approved', 'paid'])
            ->get()
            ->groupBy('product_id');

        $rows = $products->map(function (Product $product) use ($earningsByProduct): array {
            $items = $earningsByProduct->get($product->id, collect());

            return [
                'product' => $product,
                'buyers_count' => $items->count(),
                'gross_revenue' => (float) $items->sum('gross_amount'),
                'net_creator' => (float) $items->sum('net_creator_amount'),
                'edit_url' => url("/creator/products/{$product->id}/edit"),
            ];
        });

        return [
            'rows' => $rows,
        ];
    }
}
