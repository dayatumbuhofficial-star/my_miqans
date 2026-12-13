<?php

namespace App\Filament\Resources\CreatorPayouts\Pages;

use App\Filament\Resources\CreatorPayouts\CreatorPayoutResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCreatorPayout extends EditRecord
{
    protected static string $resource = CreatorPayoutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $cashAccountId = $this->data['cash_account_id'] ?? null;
        unset($data['cash_account_id']);

        $record->selectedCashAccountId = filled($cashAccountId) ? (int) $cashAccountId : null;
        $record->update($data);

        return $record;
    }
}
