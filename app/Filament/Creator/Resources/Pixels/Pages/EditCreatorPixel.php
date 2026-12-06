<?php

namespace App\Filament\Creator\Resources\Pixels\Pages;

use App\Filament\Creator\Resources\Pixels\CreatorPixelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditCreatorPixel extends EditRecord
{
    protected static string $resource = CreatorPixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }
}
