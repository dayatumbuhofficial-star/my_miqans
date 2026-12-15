<?php

namespace App\Filament\Resources\CreatorPayouts\Pages;

use App\Filament\Resources\CreatorPayouts\CreatorPayoutResource;
use App\Filament\Resources\CreatorPayouts\Widgets\CreatorPayoutStatsWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCreatorPayouts extends ListRecords
{
    protected static string $resource = CreatorPayoutResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CreatorPayoutStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat Pencairan Manual'),
        ];
    }
}
