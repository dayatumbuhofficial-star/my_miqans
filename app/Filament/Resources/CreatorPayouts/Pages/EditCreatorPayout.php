<?php

namespace App\Filament\Resources\CreatorPayouts\Pages;

use App\Filament\Resources\CreatorPayouts\CreatorPayoutResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCreatorPayout extends EditRecord
{
    protected static string $resource = CreatorPayoutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
