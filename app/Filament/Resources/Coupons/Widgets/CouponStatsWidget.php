<?php

namespace App\Filament\Resources\Coupons\Widgets;

use App\Models\Coupon;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CouponStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(Coupon::query(), 'created_at', false, 'coupons');

        $totalCoupons = (clone $base)->count();
        $activeCoupons = (clone $base)->where('is_active', true)->count();
        $totalUsed = (int) (clone $base)->sum('used_count');
        $alumniCoupons = (clone $base)->where('is_alumni_only', true)->count();

        return [
            Stat::make('Total Kupon Promo', number_format($totalCoupons, 0, ',', '.'))
                ->description("{$activeCoupons} kupon berstatus aktif")
                ->color('primary'),

            Stat::make('Kupon Aktif', number_format($activeCoupons, 0, ',', '.'))
                ->description('Siap digunakan saat checkout')
                ->color('success'),

            Stat::make('Total Pemakaian Kupon', number_format($totalUsed, 0, ',', '.'))
                ->description('Akumulasi klaim diskon')
                ->color('info'),

            Stat::make('Khusus Alumni', number_format($alumniCoupons, 0, ',', '.'))
                ->description('Privilege alumni MIQANS')
                ->color('warning'),
        ];
    }
}
