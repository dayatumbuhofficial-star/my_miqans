<?php

namespace App\Filament\Creator\Widgets;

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

        $service = app(CreatorMarketplaceService::class);
        $analytics = $service->getCreatorProductAnalytics($user);

        $publishedCount = $analytics
            ->filter(fn (array $row): bool => $row['product']->approval_status === 'approved' && (bool) $row['product']->is_active)
            ->count();

        $uniqueBuyerIds = $analytics
            ->flatMap(fn (array $row): array => $row['buyer_ids'])
            ->unique()
            ->values();

        $totalBuyers = $uniqueBuyerIds->isNotEmpty()
            ? $uniqueBuyerIds->count()
            : (int) $analytics->sum('buyers_count');

        $grossRevenue = (float) $analytics->sum('gross_revenue');
        $availableBalance = $service->getAvailableBalance($user);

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
