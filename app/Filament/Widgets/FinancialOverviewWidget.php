<?php

namespace App\Filament\Widgets;

use App\Models\BillingInvoice;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class FinancialOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'finance']);
    }

    protected function getStats(): array
    {
        $paidOrdersTotal = (float) Order::where('payment_status', 'paid')->sum('grand_total');
        $paidSppTotal = (float) BillingInvoice::where('status', 'paid')->sum('amount');
        $totalRevenue = $paidOrdersTotal + $paidSppTotal;

        $waitingOrdersCount = Order::where('payment_status', 'waiting_verification')->count();
        $waitingSppCount = BillingInvoice::where('status', 'waiting_verification')->count();
        $totalWaitingVerification = $waitingOrdersCount + $waitingSppCount;

        $unpaidSppTotal = (float) BillingInvoice::whereIn('status', ['unpaid', 'overdue'])->sum('amount');
        $overdueSppCount = BillingInvoice::where('status', 'overdue')->count();

        return [
            Stat::make('Total Pemasukan Lunas (Order + Biaya Pendidikan)', 'Rp ' . number_format($totalRevenue, 0, ',', '.'))
                ->description('Order: Rp ' . number_format($paidOrdersTotal, 0, ',', '.') . ' • Biaya Pendidikan: Rp ' . number_format($paidSppTotal, 0, ',', '.'))
                ->color('success'),

            Stat::make('Menunggu Verifikasi Manual', $totalWaitingVerification . ' Transaksi')
                ->description("Order: {$waitingOrdersCount} • Tagihan Biaya Pendidikan: {$waitingSppCount}")
                ->color($totalWaitingVerification > 0 ? 'warning' : 'gray'),

            Stat::make('Tagihan Biaya Pendidikan Belum Lunas', 'Rp ' . number_format($unpaidSppTotal, 0, ',', '.'))
                ->description("{$overdueSppCount} tagihan berstatus Overdue")
                ->color($overdueSppCount > 0 ? 'danger' : 'info'),
        ];
    }
}
