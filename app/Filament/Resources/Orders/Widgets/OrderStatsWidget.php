<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $paidTotal = (float) Order::where('payment_status', 'paid')->sum('grand_total');
        $paidCount = Order::where('payment_status', 'paid')->count();

        $waitingCount = Order::whereIn('payment_status', ['pending', 'waiting_verification'])->count();
        $waitingTotal = (float) Order::whereIn('payment_status', ['pending', 'waiting_verification'])->sum('grand_total');

        $expiredCancelledCount = Order::whereIn('payment_status', ['expired', 'cancelled'])->count();

        return [
            Stat::make('Total Pesanan', number_format($totalOrders, 0, ',', '.'))
                ->description("{$paidCount} pesanan berstatus Lunas")
                ->color('primary'),

            Stat::make('Total Omzet Lunas', 'Rp ' . number_format($paidTotal, 0, ',', '.'))
                ->description('Akumulasi pesanan berstatus Paid')
                ->color('success'),

            Stat::make('Menunggu Bayar / Verifikasi', "{$waitingCount} Pesanan")
                ->description('Nominal: Rp ' . number_format($waitingTotal, 0, ',', '.'))
                ->color($waitingCount > 0 ? 'warning' : 'gray'),

            Stat::make('Expired / Dibatalkan', "{$expiredCancelledCount} Pesanan")
                ->description('Pesanan kadaluarsa atau batal')
                ->color($expiredCancelledCount > 0 ? 'danger' : 'gray'),
        ];
    }
}
