<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Models\Order;
use App\Support\AdminDateFilter;
use Filament\Widgets\Widget;

class OrderStatsWidget extends Widget
{
    protected string $view = 'filament.resources.orders.widgets.order-stats-widget';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /** @var array<string, string> */
    protected $listeners = ['order-updated' => '$refresh'];

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $base = AdminDateFilter::applyCurrentToQuery(Order::query(), 'created_at', false, 'orders');

        $totalOrders = (clone $base)->count();
        $paidTotal = (float) (clone $base)->where('payment_status', 'paid')->sum('grand_total');
        $paidCount = (clone $base)->where('payment_status', 'paid')->count();

        $waitingCount = (clone $base)->whereIn('payment_status', ['pending', 'waiting_verification'])->count();
        $waitingTotal = (float) (clone $base)->whereIn('payment_status', ['pending', 'waiting_verification'])->sum('grand_total');

        $expiredCancelledCount = (clone $base)->whereIn('payment_status', ['expired', 'cancelled'])->count();

        $paidRate = $totalOrders > 0 ? round(($paidCount / $totalOrders) * 100, 1) : 0.0;
        $waitingRate = $totalOrders > 0 ? round(($waitingCount / $totalOrders) * 100, 1) : 0.0;
        $aov = $paidCount > 0 ? ($paidTotal / $paidCount) : 0.0;

        if ($paidRate >= 70.0) {
            $convLabel = 'Sangat Efektif';
            $convAccent = '#059669';
            $convIconBg = '#ecfdf5';
            $convPillBg = '#ecfdf5';
            $convPillText = '#047857';
        } elseif ($paidRate >= 40.0) {
            $convLabel = 'Cukup Baik';
            $convAccent = '#2563EB';
            $convIconBg = '#eff6ff';
            $convPillBg = '#eff6ff';
            $convPillText = '#1d4ed8';
        } else {
            $convLabel = 'Perlu Follow Up';
            $convAccent = '#E11D48';
            $convIconBg = '#fff1f2';
            $convPillBg = '#fff1f2';
            $convPillText = '#be123c';
        }

        return [
            'cards' => [
                [
                    'key' => 'total_orders',
                    'label' => 'Total Transaksi',
                    'value' => number_format($totalOrders, 0, ',', '.'),
                    'pill' => number_format($paidRate, 1, ',', '.') . '% lunas',
                    'sub' => "{$paidCount} lunas • {$waitingCount} antrean • {$expiredCancelledCount} batal",
                    'percent' => min(100, max(0, $paidRate)),
                    'accent' => '#061E3A',
                    'iconBg' => '#eef2f7',
                    'pillBg' => '#f1f5f9',
                    'pillText' => '#061E3A',
                    'icon' => 'orders',
                    'isCurrency' => false,
                ],
                [
                    'key' => 'paid_revenue',
                    'label' => 'Total Omzet Lunas',
                    'value' => 'Rp ' . number_format($paidTotal, 0, ',', '.'),
                    'pill' => number_format($paidCount, 0, ',', '.') . ' transaksi',
                    'sub' => 'Rata-rata (AOV): Rp ' . number_format($aov, 0, ',', '.'),
                    'percent' => $paidTotal > 0 ? min(100, max(10, $paidRate > 0 ? $paidRate : 100)) : 0,
                    'accent' => '#059669',
                    'iconBg' => '#ecfdf5',
                    'pillBg' => '#ecfdf5',
                    'pillText' => '#047857',
                    'icon' => 'money',
                    'isCurrency' => true,
                ],
                [
                    'key' => 'waiting_payment',
                    'label' => 'Menunggu Bayar / Verifikasi',
                    'value' => number_format($waitingCount, 0, ',', '.'),
                    'pill' => number_format($waitingRate, 1, ',', '.') . '% antrean',
                    'sub' => 'Potensi tertahan: Rp ' . number_format($waitingTotal, 0, ',', '.'),
                    'percent' => min(100, max(0, $waitingRate)),
                    'accent' => '#D97706',
                    'iconBg' => '#fffbeb',
                    'pillBg' => '#fffbeb',
                    'pillText' => '#b45309',
                    'icon' => 'clock',
                    'isCurrency' => false,
                ],
                [
                    'key' => 'conversion_rate',
                    'label' => 'Rasio Konversi (Closing Rate)',
                    'value' => number_format($paidRate, 1, ',', '.') . '%',
                    'pill' => $convLabel,
                    'sub' => "{$paidCount} lunas dari {$totalOrders} transaksi ({$expiredCancelledCount} batal)",
                    'percent' => min(100, max(0, $paidRate)),
                    'accent' => $convAccent,
                    'iconBg' => $convIconBg,
                    'pillBg' => $convPillBg,
                    'pillText' => $convPillText,
                    'icon' => 'conversion',
                    'isCurrency' => false,
                ],
            ],
        ];
    }
}
