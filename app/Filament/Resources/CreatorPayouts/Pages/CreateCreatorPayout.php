<?php

namespace App\Filament\Resources\CreatorPayouts\Pages;

use App\Filament\Resources\CreatorPayouts\CreatorPayoutResource;
use App\Models\CreatorPayout;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCreatorPayout extends CreateRecord
{
    protected static string $resource = CreatorPayoutResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $cashAccountId = $this->data['cash_account_id'] ?? null;
        unset($data['cash_account_id']);

        $record = new CreatorPayout($data);
        $record->selectedCashAccountId = filled($cashAccountId) ? (int) $cashAccountId : null;
        $record->save();

        return $record;
    }
}
