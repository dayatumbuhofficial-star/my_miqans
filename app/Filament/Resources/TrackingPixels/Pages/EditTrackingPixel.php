<?php

namespace App\Filament\Resources\TrackingPixels\Pages;

use App\Filament\Resources\TrackingPixels\TrackingPixelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrackingPixel extends EditRecord
{
    protected static string $resource = TrackingPixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
