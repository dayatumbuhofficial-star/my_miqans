<?php

namespace App\Filament\Resources\AffiliatePayouts\Pages;

use App\Filament\Resources\AffiliatePayouts\AffiliatePayoutResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAffiliatePayout extends EditRecord
{
    protected static string $resource = AffiliatePayoutResource::class;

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
