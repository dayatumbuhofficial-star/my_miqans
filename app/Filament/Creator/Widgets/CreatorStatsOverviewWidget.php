<?php

namespace App\Filament\Creator\Widgets;

use App\Models\CreatorEarning;
use App\Models\Product;
use App\Services\CreatorMarketplaceService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class CreatorStatsOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $publishedCount = Product::where('creator_id', $user->id)
            ->where('type', 'digital_product')
            ->where('approval_status', 'approved')
            ->where('is_active', true)
            ->count();

        $earnings = CreatorEarning::where('creator_id', $user->id)
            ->whereIn('status', ['approved', 'paid'])
            ->get();

        $totalBuyers = $earnings->pluck('buyer_user_id')->filter()->unique()->count();
        if ($totalBuyers === 0) {
            $totalBuyers = $earnings->count();
        }

        $grossRevenue = (float) $earnings->sum('gross_amount');
        $availableBalance = app(CreatorMarketplaceService::class)->getAvailableBalance($user);

        return [
            Stat::make('Total Produk Tayang', $publishedCount . ' Produk')
                ->description('E-Learning & E-Book aktif di Storefront')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),

            Stat::make('Total Pembeli / Siswa', number_format($totalBuyers, 0, ',', '.') . ' Siswa')
                ->description('Pembeli lunas produk digital Anda')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('info'),

            Stat::make('Omzet Bruto Produk Saya', 'Rp ' . number_format($grossRevenue, 0, ',', '.'))
                ->description('Total penjualan bruto seluruh produk Anda')
                ->descriptionIcon(Heroicon::OutlinedChartBar)
                ->color('primary'),

            Stat::make('Saldo Bersih Bisa Dicairkan', 'Rp ' . number_format($availableBalance, 0, ',', '.'))
                ->description('Siap diajukan Withdraw (min. Rp 50.000)')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('warning'),
        ];
    }
}
