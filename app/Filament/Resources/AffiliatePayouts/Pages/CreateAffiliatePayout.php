<?php

namespace App\Filament\Resources\AffiliatePayouts\Pages;

use App\Filament\Resources\AffiliatePayouts\AffiliatePayoutResource;
use App\Models\AffiliatePayout;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAffiliatePayout extends CreateRecord
{
    protected static string $resource = AffiliatePayoutResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $cashAccountId = $this->data['cash_account_id'] ?? null;
        unset($data['cash_account_id']);

        $record = new AffiliatePayout($data);
        $record->selectedCashAccountId = filled($cashAccountId) ? (int) $cashAccountId : null;
        $record->save();

        return $record;
    }
}
