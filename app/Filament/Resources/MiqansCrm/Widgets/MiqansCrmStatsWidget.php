<?php

namespace App\Filament\Resources\MiqansCrm\Widgets;

use App\Models\User;
use App\Support\AdminDateFilter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MiqansCrmStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $baseQuery = AdminDateFilter::applyCurrentToQuery(
            User::query()->where(function ($query): void {
                $query->whereHas('roles', fn ($rq) => $rq->where('name', 'miqans'))
                    ->orWhereHas('orders')
                    ->orWhereHas('enrollments');
            }),
            'created_at',
            false,
            'miqans-crms'
        );

        $totalUniqueMiqans = (clone $baseQuery)->count();
        $uniquePhones = (clone $baseQuery)->whereNotNull('phone')->where('phone', '!=', '')->distinct('phone')->count('phone');

        $activeFullStack = (clone $baseQuery)
            ->whereHas('enrollments', fn ($eq) => $eq->where('status', 'active')->whereHas('product', fn ($pq) => $pq->where('type', 'batch_class')))
            ->count();

        $shortAndDigital = (clone $baseQuery)
            ->where(function ($q): void {
                $q->whereHas('enrollments.product', fn ($pq) => $pq->whereIn('type', ['short_class', 'digital_product']))
                    ->orWhereHas('orders.items.product', fn ($pq) => $pq->whereIn('type', ['short_class', 'digital_product']));
            })
            ->count();

        $repeatBuyers = (clone $baseQuery)->has('orders', '>', 1)->count();
        $alumniCount = (clone $baseQuery)
            ->where(function ($q): void {
                $q->whereHas('alumniProfile')
                    ->orWhereHas('enrollments', fn ($eq) => $eq->where('status', 'graduated'));
            })
            ->count();

        return [
            Stat::make('Total Database MIQANS Unik', number_format($totalUniqueMiqans, 0, ',', '.'))
                ->description("{$uniquePhones} nomor WA/HP unik terdaftar")
                ->color('primary'),

            Stat::make('MIQANS Full Stack Aktif', number_format($activeFullStack, 0, ',', '.'))
                ->description('Peserta aktif Kelas Full Stack')
                ->color('success'),

            Stat::make('Pembeli Short Class & Digital', number_format($shortAndDigital, 0, ',', '.'))
                ->description('Short Class, E-Book & E-Learning')
                ->color('info'),

            Stat::make('Repeat Buyer / Alumni', "{$repeatBuyers} Repeat • {$alumniCount} Alumni")
                ->description('Pembeli >1 transaksi & lulusan MIQA')
                ->color('warning'),
        ];
    }
}
