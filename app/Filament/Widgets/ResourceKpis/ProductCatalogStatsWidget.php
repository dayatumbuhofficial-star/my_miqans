<?php

namespace App\Filament\Widgets\ResourceKpis;

use App\Models\Product;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductCatalogStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(
            Product::query()->where('type', '!=', 'batch_class'),
            'created_at',
            false,
            'products'
        );

        $total = (clone $base)->count();
        $active = (clone $base)->where('is_active', true)->where('approval_status', 'approved')->count();
        $digital = (clone $base)->where('type', 'digital_product')->count();
        $classes = (clone $base)->where('type', 'short_class')->count();
        $pendingReview = (clone $base)->where('approval_status', 'pending_review')->count();

        return [
            Stat::make('Total Katalog Produk', number_format($total))
                ->description("{$active} produk aktif & tayang")
                ->color('primary'),
            Stat::make('Program Kelas', number_format($classes))
                ->description('Short Class & Workshop')
                ->color('info'),
            Stat::make('E-Learning & E-Book', number_format($digital))
                ->description('Produk digital resmi & kreator')
                ->color('success'),
            Stat::make('Menunggu Review', number_format($pendingReview))
                ->description('Pengajuan produk kreator')
                ->color('warning'),
        ];
    }
}
