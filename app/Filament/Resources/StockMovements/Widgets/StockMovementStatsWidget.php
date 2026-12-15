<?php

namespace App\Filament\Resources\StockMovements\Widgets;

use App\Models\StockMovement;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StockMovementStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(StockMovement::query(), 'created_at', false, 'stock-movements');

        $totalMovements = (clone $base)->count();
        $stockIn = (int) (clone $base)->where('type', 'in')->sum('quantity');
        $stockOut = abs((int) (clone $base)->where('type', 'out')->sum('quantity'));
        $adjustments = (clone $base)->where('type', 'adjustment')->count();

        return [
            Stat::make('Total Mutasi Stok', number_format($totalMovements, 0, ',', '.'))
                ->description('Catatan log pergerakan inventaris')
                ->color('primary'),

            Stat::make('Stok Masuk (In)', '+' . number_format($stockIn, 0, ',', '.'))
                ->description('Unit masuk / restock gudang')
                ->color('success'),

            Stat::make('Stok Keluar (Out)', '-' . number_format($stockOut, 0, ',', '.'))
                ->description('Unit terjual / terdistribusi')
                ->color('warning'),

            Stat::make('Penyesuaian (Adjustment)', number_format($adjustments, 0, ',', '.'))
                ->description('Koreksi stok oleh General Affair')
                ->color('info'),
        ];
    }
}
