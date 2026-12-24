<?php

namespace App\Filament\Resources\MiqansCrm\Widgets;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Support\AdminDateFilter;
use Filament\Widgets\Widget;

class MiqansCrmStatsWidget extends Widget
{
    protected string $view = 'filament.resources.miqans-crm.widgets.miqans-crm-stats-widget';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $baseQuery = AdminDateFilter::applyCurrentToQuery(
            MiqansCrmResource::customerBaseQuery(),
            'created_at',
            false,
            'miqans-crms'
        );

        $totalCustomers = (clone $baseQuery)->count();
        $uniquePhones = (clone $baseQuery)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->distinct('phone')
            ->count('phone');

        $transactingPaid = (clone $baseQuery)
            ->whereHas('orders', fn ($q) => $q->where('payment_status', 'paid'))
            ->count();

        $repeatBuyers = (clone $baseQuery)
            ->whereHas('orders', fn ($q) => $q->where('payment_status', 'paid'), '>', 1)
            ->count();

        $alumniCount = (clone $baseQuery)
            ->where(function ($q): void {
                $q->whereHas('alumniProfile')
                    ->orWhereHas('enrollments', fn ($eq) => $eq->where('status', 'graduated'));
            })
            ->count();

        $waRatio = $totalCustomers > 0 ? round(($uniquePhones / $totalCustomers) * 100, 1) : 0.0;
        $conversionRatio = $totalCustomers > 0 ? round(($transactingPaid / $totalCustomers) * 100, 1) : 0.0;
        $repeatRatio = $transactingPaid > 0 ? round(($repeatBuyers / $transactingPaid) * 100, 1) : 0.0;
        $alumniRatio = $totalCustomers > 0 ? round(($alumniCount / $totalCustomers) * 100, 1) : 0.0;

        return [
            'cards' => [
                [
                    'key' => 'total_customer',
                    'label' => 'Total Customer',
                    'value' => number_format($totalCustomers, 0, ',', '.'),
                    'pill' => number_format($waRatio, 1, ',', '.') . '% kontak WA',
                    'sub' => number_format($uniquePhones, 0, ',', '.') . ' nomor WA/HP terdaftar',
                    'percent' => min(100, max(0, $waRatio)),
                    'accent' => '#061E3A',
                    'iconBg' => '#eef2f7',
                    'pillBg' => '#f1f5f9',
                    'pillText' => '#061E3A',
                    'icon' => 'users',
                ],
                [
                    'key' => 'transacting',
                    'label' => 'Customer Bertransaksi',
                    'value' => number_format($transactingPaid, 0, ',', '.'),
                    'pill' => number_format($conversionRatio, 1, ',', '.') . '% konversi',
                    'sub' => 'Customer dengan order lunas',
                    'percent' => min(100, max(0, $conversionRatio)),
                    'accent' => '#059669',
                    'iconBg' => '#ecfdf5',
                    'pillBg' => '#ecfdf5',
                    'pillText' => '#047857',
                    'icon' => 'bag',
                ],
                [
                    'key' => 'repeat_buyer',
                    'label' => 'Repeat Buyer',
                    'value' => number_format($repeatBuyers, 0, ',', '.'),
                    'pill' => number_format($repeatRatio, 1, ',', '.') . '% repeat',
                    'sub' => 'Pelanggan dengan > 1 order lunas',
                    'percent' => min(100, max(0, $repeatRatio)),
                    'accent' => '#2563EB',
                    'iconBg' => '#eff6ff',
                    'pillBg' => '#eff6ff',
                    'pillText' => '#1d4ed8',
                    'icon' => 'repeat',
                ],
                [
                    'key' => 'alumni',
                    'label' => 'Alumni MIQANS',
                    'value' => number_format($alumniCount, 0, ',', '.'),
                    'pill' => number_format($alumniRatio, 1, ',', '.') . '% dari total',
                    'sub' => 'Lulusan terverifikasi MIQA',
                    'percent' => min(100, max(0, $alumniRatio)),
                    'accent' => '#D97706',
                    'iconBg' => '#fffbeb',
                    'pillBg' => '#fffbeb',
                    'pillText' => '#b45309',
                    'icon' => 'cap',
                ],
            ],
        ];
    }
}
