<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductCatalogStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = Product::count();
        $active = Product::where('is_active', true)->where('approval_status', 'approved')->count();
        $digital = Product::where('type', 'digital_product')->count();
        $classes = Product::whereIn('type', ['batch_class', 'short_class'])->count();

        return [
            Stat::make('Total Katalog Produk', number_format($total))
                ->description("{$active} produk aktif & tayang")
                ->color('primary'),
            Stat::make('Program Kelas', number_format($classes))
                ->description('Intensive / Full Stack & Short Class')
                ->color('info'),
            Stat::make('E-Learning & E-Book', number_format($digital))
                ->description('Produk digital resmi & kreator')
                ->color('success'),
            Stat::make('Menunggu Review', number_format(Product::where('approval_status', 'pending_review')->count()))
                ->description('Pengajuan produk kreator')
                ->color('warning'),
        ];
    }
}
