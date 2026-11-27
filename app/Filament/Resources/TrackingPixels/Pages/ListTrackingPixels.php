<?php

namespace App\Filament\Resources\TrackingPixels\Pages;

use App\Filament\Resources\TrackingPixels\TrackingPixelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTrackingPixels extends ListRecords
{
    protected static string $resource = TrackingPixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Pixel Baru'),
        ];
    }
}
