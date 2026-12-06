<?php

namespace App\Filament\Creator\Resources\Pixels\Pages;

use App\Filament\Creator\Resources\Pixels\CreatorPixelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCreatorPixels extends ListRecords
{
    protected static string $resource = CreatorPixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('+ Tambah Pixel'),
        ];
    }
}
