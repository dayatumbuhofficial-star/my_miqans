<?php

namespace App\Filament\Resources\Leads\Widgets;

use App\Models\Lead;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeadStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $total = Lead::count();
        $new = Lead::where('status', 'new')->count();
        $contacted = Lead::where('status', 'contacted')->count();
        $converted = Lead::where('status', 'converted')->count();

        return [
            Stat::make('Total Leads', number_format($total, 0, ',', '.'))
                ->description('Seluruh kiriman form publik')
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->color('primary'),

            Stat::make('Leads Baru', number_format($new, 0, ',', '.'))
                ->description('Menunggu follow-up tim')
                ->descriptionIcon(Heroicon::OutlinedSparkles)
                ->color('warning'),

            Stat::make('Sudah Dihubungi', number_format($contacted, 0, ',', '.'))
                ->description('Dalam proses komunikasi')
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('info'),

            Stat::make('Konversi', number_format($converted, 0, ',', '.'))
                ->description('Berhasil menjadi peserta/pembeli')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
        ];
    }
}
