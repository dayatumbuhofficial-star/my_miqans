<?php

namespace App\Filament\Creator\Resources\Pixels\Pages;

use App\Filament\Creator\Resources\Pixels\CreatorPixelResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCreatorPixel extends CreateRecord
{
    protected static string $resource = CreatorPixelResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }
}
