<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Filament\Resources\Batches\BatchResource;
use App\Services\CommunityMembershipService;
use Filament\Resources\Pages\CreateRecord;

class CreateBatch extends CreateRecord
{
    protected static string $resource = BatchResource::class;

    protected function afterCreate(): void
    {
        if ($this->record) {
            app(CommunityMembershipService::class)->syncBatchGroupAndModerators($this->record->fresh());
        }
    }
}
