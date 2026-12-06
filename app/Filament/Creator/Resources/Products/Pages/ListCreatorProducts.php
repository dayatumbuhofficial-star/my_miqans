<?php

namespace App\Filament\Creator\Resources\Products\Pages;

use App\Filament\Creator\Resources\Products\CreatorProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCreatorProducts extends ListRecords
{
    protected static string $resource = CreatorProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('+ Buat Produk Digital'),
        ];
    }
}
